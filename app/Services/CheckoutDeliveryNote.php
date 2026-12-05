<?php

namespace App\Services;

use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Checkout\Repositories\CartAddressRepository;

/**
 * The optional delivery note from the checkout ("Leave with guardhouse"). It is kept on the cart's shipping
 * address, or on the billing address when nothing is shipped, and copied to the order address with it. It is
 * shown to staff on the admin order page and never in customer emails.
 */
class CheckoutDeliveryNote
{
    /**
     * Longest note accepted.
     */
    public const MAX_LENGTH = 255;

    /**
     * Create a new instance.
     */
    public function __construct(protected CartAddressRepository $cartAddressRepository) {}

    /**
     * Save the note on the cart's delivery address, or clear it when the note is empty.
     */
    public function save(CartContract $cart, ?string $note): void
    {
        $address = $cart->shipping_address ?: $cart->billing_address;

        if (! $address) {
            return;
        }

        $note = trim((string) preg_replace('/\s+/u', ' ', (string) $note));

        $this->cartAddressRepository->update([
            'delivery_note' => $note === '' ? null : mb_substr($note, 0, self::MAX_LENGTH),
        ], $address->id);
    }
}
