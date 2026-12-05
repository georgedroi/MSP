<?php

namespace Webkul\Shop\Http\Requests;

use App\Services\CheckoutAccount;
use App\Services\CheckoutDeliveryNote;
use App\Support\DeliveryCountries;
use App\Support\MobileNumber;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Webkul\Checkout\Facades\Cart;
use Webkul\Core\Rules\PhoneNumber;
use Webkul\Core\Rules\PostCode;
use Webkul\Core\Rules\StateBelongsToCountry;
use Webkul\Customer\Rules\VatIdRule;

/**
 * The checkout address step: the billing address, the shipping address unless the billing one is used for
 * shipping, and for a guest who ticks "Create an account with these details" a password, an unregistered
 * email and an unregistered Malaysian mobile number.
 */
class CartAddressRequest extends FormRequest
{
    /**
     * Rules.
     *
     * @var array
     */
    protected $rules = [];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Drop the spaces, dashes, dots and brackets the phone number field shows, so "012-345 6789" is saved as
     * "0123456789".
     */
    protected function prepareForValidation(): void
    {
        foreach (['billing', 'shipping'] as $addressType) {
            $phone = $this->input("{$addressType}.phone");

            if (is_string($phone)) {
                $this->merge([$addressType => array_merge((array) $this->input($addressType), [
                    'phone' => preg_replace('/[\s\-\.\(\)]/', '', $phone),
                ])]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        if ($this->has('billing')) {
            $this->mergeAddressRules('billing');
        }

        if (
            ! $this->input('billing.use_for_shipping')
            && Cart::getCart()?->haveStockableItems()
        ) {
            $this->mergeAddressRules('shipping');
        }

        if ($this->wantsAccount()) {
            $this->mergeAccountRules();
        }

        $this->mergeWithRules([
            'delivery_note' => ['nullable', 'string', 'max:'.CheckoutDeliveryNote::MAX_LENGTH],
        ]);

        return $this->rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'account_password.confirmed' => trans('manpleasure.checkout-account.password-mismatch'),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'account_password' => trans('manpleasure.checkout-account.password'),
            'billing.phone' => trans('manpleasure.checkout-address.phone'),
            'shipping.phone' => trans('manpleasure.checkout-address.phone'),
            'delivery_note' => trans('manpleasure.checkout-page.delivery-note'),
        ];
    }

    /**
     * Whether a guest asked for an account to be created with the order.
     */
    public function wantsAccount(): bool
    {
        return ! auth()->guard('customer')->check() && $this->boolean('create_account');
    }

    /**
     * Merge new address rules.
     */
    private function mergeAddressRules(string $addressType): void
    {
        $this->mergeWithRules([
            "{$addressType}.company_name" => ['nullable'],
            "{$addressType}.first_name" => ['required'],
            "{$addressType}.last_name" => ['required'],
            "{$addressType}.email" => ['required'],
            "{$addressType}.address" => ['required', 'array', 'min:1'],
            "{$addressType}.city" => ['required'],
            "{$addressType}.country" => [core()->isCountryRequired() ? 'required' : 'nullable', Rule::in(DeliveryCountries::CODES)],
            "{$addressType}.state" => [
                core()->isStateRequired() ? 'required' : 'nullable',
                new StateBelongsToCountry($this->input("{$addressType}.country")),
            ],
            "{$addressType}.postcode" => core()->isPostCodeRequired() ? ['required', new PostCode] : [new PostCode],
            "{$addressType}.phone" => ['required', new PhoneNumber],
        ]);

        if ($addressType == 'billing') {
            $this->mergeWithRules([
                "{$addressType}.vat_id" => [(new VatIdRule)->setCountry($this->input('billing.country'))],
            ]);
        }
    }

    /**
     * Merge the rules for the account a guest asked for: a password, and a billing email and mobile number no
     * other account uses.
     */
    private function mergeAccountRules(): void
    {
        $account = app(CheckoutAccount::class);

        $this->rules['account_password'] = ['required', 'string', 'min:'.CheckoutAccount::MIN_PASSWORD, 'max:191', 'confirmed'];

        $this->rules['billing.email'] = array_merge($this->rules['billing.email'] ?? ['required'], [
            'email',
            'max:191',
            function (string $attribute, mixed $value, Closure $fail) use ($account) {
                if ($account->emailTaken((string) $value)) {
                    $fail(trans('manpleasure.checkout-account.email-taken'));
                }
            },
        ]);

        $this->rules['billing.phone'] = array_merge($this->rules['billing.phone'] ?? ['required'], [
            function (string $attribute, mixed $value, Closure $fail) use ($account) {
                if (! MobileNumber::normalize((string) $value)) {
                    $fail(trans('manpleasure.checkout-account.phone-invalid'));
                } elseif ($account->phoneTaken((string) $value)) {
                    $fail(trans('manpleasure.checkout-account.phone-taken'));
                }
            },
        ]);
    }

    /**
     * Merge additional rules.
     */
    private function mergeWithRules(array $rules): void
    {
        $this->rules = array_merge($this->rules, $rules);
    }
}
