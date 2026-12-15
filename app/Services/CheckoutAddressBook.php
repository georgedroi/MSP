<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Webkul\Customer\Contracts\Customer as CustomerContract;
use Webkul\Customer\Contracts\CustomerAddress as CustomerAddressContract;
use Webkul\Customer\Repositories\CustomerAddressRepository;

/**
 * Keeps the addresses a signed-in customer checks out with in their address book, so pressing Proceed saves a new
 * address, or the changes made to a saved one, to their profile. An address the customer already has is reused, not
 * copied, and an address id that belongs to someone else is never linked.
 */
class CheckoutAddressBook
{
    /**
     * The fields copied from the checkout address to the address book.
     */
    public const FIELDS = ['company_name', 'first_name', 'last_name', 'vat_id', 'email', 'address', 'country', 'state', 'city', 'postcode', 'phone'];

    /**
     * The fields that decide whether two addresses are the same.
     */
    public const MATCH_FIELDS = ['first_name', 'last_name', 'address', 'country', 'state', 'city', 'postcode', 'phone'];

    /**
     * Create a new instance.
     */
    public function __construct(protected CustomerAddressRepository $customerAddressRepository) {}

    /**
     * Save the checkout addresses to the customer's address book and point the checkout params at the saved ones.
     */
    public function remember(?CustomerContract $customer, array $params): array
    {
        if (! $customer) {
            return $params;
        }

        foreach (['billing', 'shipping'] as $type) {
            if (empty($params[$type]) || ! is_array($params[$type])) {
                continue;
            }

            if ($type === 'shipping' && filter_var($params['billing']['use_for_shipping'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }

            $address = $this->keep($customer, $params[$type]);

            $params[$type] = array_merge($params[$type], [
                'address_type' => 'customer',
                'id' => $address->id,
            ]);
        }

        return $params;
    }

    /**
     * Return the customer's saved address for these details, updating or creating it as needed.
     */
    protected function keep(CustomerContract $customer, array $params): CustomerAddressContract
    {
        $saved = $this->customerAddressRepository->findWhere(['customer_id' => $customer->id]);

        $data = $this->details($params);

        $chosen = ($params['address_type'] ?? null) === 'customer'
            ? $saved->firstWhere('id', (int) ($params['id'] ?? 0))
            : null;

        if ($chosen) {
            if ($this->key($chosen->toArray()) !== $this->key($data)) {
                return $this->customerAddressRepository->update($data, $chosen->id);
            }

            return $chosen;
        }

        if ($same = $this->find($saved, $data)) {
            return $same;
        }

        return $this->customerAddressRepository->create(array_merge($data, [
            'customer_id' => $customer->id,
            'default_address' => $saved->isEmpty(),
        ]));
    }

    /**
     * The saved address with the same details, if any.
     */
    protected function find(Collection $saved, array $data): ?CustomerAddressContract
    {
        $key = $this->key($data);

        return $saved->first(fn ($address) => $this->key($address->toArray()) === $key);
    }

    /**
     * The address book fields of a checkout address, with its lines joined the way the address book stores them.
     */
    protected function details(array $params): array
    {
        $data = array_intersect_key($params, array_flip(self::FIELDS));

        $data['address'] = implode(PHP_EOL, $this->lines($params['address'] ?? []));

        return $data;
    }

    /**
     * A comparable fingerprint of an address, ignoring case, spacing and empty lines.
     */
    protected function key(array $address): string
    {
        return collect(self::MATCH_FIELDS)
            ->map(fn ($field) => $field === 'address'
                ? implode('|', array_map('mb_strtolower', $this->lines($address['address'] ?? [])))
                : mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) ($address[$field] ?? '')))))
            ->implode("\n");
    }

    /**
     * The non-empty, trimmed lines of an address given as a list or as stored text.
     */
    protected function lines(array|string|null $address): array
    {
        $lines = is_array($address) ? $address : preg_split('/\R/u', (string) $address);

        return array_values(array_filter(array_map(
            fn ($line) => trim((string) preg_replace('/\s+/u', ' ', (string) $line)),
            $lines
        ), fn ($line) => $line !== ''));
    }
}
