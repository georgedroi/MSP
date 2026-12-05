<?php

namespace App\Services;

use App\Support\MobileNumber;
use Illuminate\Support\Facades\Hash;
use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Customer\Contracts\Customer;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * The "Create an account with these details" box on the guest checkout. The address step remembers the
 * request with the password already hashed; the account is made from the billing address when the order is
 * placed, the order is filed under it, and the new customer is signed in. A guest who did not tick the box can
 * still save their details from the success page, which files the placed order under the new account.
 */
class CheckoutAccount
{
    /**
     * Session key holding the account request until the order is placed.
     */
    public const SESSION_KEY = 'manpleasure.checkout_account';

    /**
     * Session key holding the guest order the success page may save an account for.
     */
    public const ORDER_SESSION_KEY = 'manpleasure.success_guest_order';

    /**
     * Shortest password accepted, the same as the register page.
     */
    public const MIN_PASSWORD = 6;

    /**
     * Create a new instance.
     */
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected CartRepository $cartRepository,
        protected PhoneVerificationService $phoneVerification,
        protected OrderRepository $orderRepository
    ) {}

    /**
     * Whether an email already belongs to an account.
     */
    public function emailTaken(?string $email): bool
    {
        $email = $this->email($email);

        return $email !== '' && (bool) $this->customerRepository->findOneByField('email', $email);
    }

    /**
     * Whether a mobile number already belongs to an account.
     */
    public function phoneTaken(?string $phone): bool
    {
        $phone = MobileNumber::normalize($phone);

        return $phone !== null && (bool) $this->customerRepository->findOneWhere(['phone' => $phone]);
    }

    /**
     * Remember the account request for the cart, or forget it when the box is not ticked.
     */
    public function remember(CartContract $cart, bool $create, ?string $password): void
    {
        if (! $create || ! $password) {
            session()->forget(self::SESSION_KEY);

            return;
        }

        session()->put(self::SESSION_KEY, [
            'cart_id' => $cart->id,
            'password' => Hash::make($password),
        ]);
    }

    /**
     * Create the requested account from the cart's billing address and move the cart under it, so the order
     * is placed as the customer's. Returns null when nothing was requested, false when the email or mobile
     * number was taken in the meantime, or the new customer.
     */
    public function createFor(CartContract $cart): Customer|false|null
    {
        $pending = session()->pull(self::SESSION_KEY);

        if (
            ! $pending
            || (int) ($pending['cart_id'] ?? 0) !== (int) $cart->id
            || auth()->guard('customer')->check()
            || ! $address = $cart->billing_address
        ) {
            return null;
        }

        $email = $this->email($address->email);

        $phone = MobileNumber::normalize($address->phone);

        if (! $phone || $email === '' || $this->emailTaken($email) || $this->phoneTaken($phone)) {
            return false;
        }

        $customer = $this->phoneVerification->register([
            'first_name' => $address->first_name,
            'last_name' => $address->last_name,
            'email' => $email,
            'password' => $pending['password'],
            'address' => explode(PHP_EOL, (string) $address->address),
            'postcode' => $address->postcode,
            'city' => $address->city,
            'state' => $address->state,
            'country' => $address->country,
            'channel_id' => $cart->channel_id,
        ], $phone, null);

        $this->cartRepository->update([
            'customer_id' => $customer->id,
            'is_guest' => 0,
            'customer_first_name' => $customer->first_name,
            'customer_last_name' => $customer->last_name,
            'customer_email' => $customer->email,
        ], $cart->id);

        return $customer;
    }

    /**
     * Create an account for a guest order from the success page, from the order's billing address and the given
     * password, and file the order under it. Returns false when the order is not a guest order or when its email
     * or mobile number already has an account.
     */
    public function createForOrder(OrderContract $order, string $password): Customer|false
    {
        $address = $order->billing_address;

        if (! $order->is_guest || $order->customer_id || ! $address || auth()->guard('customer')->check()) {
            return false;
        }

        $email = $this->email($address->email);

        $phone = MobileNumber::normalize($address->phone);

        if (! $phone || $email === '' || $this->emailTaken($email) || $this->phoneTaken($phone)) {
            return false;
        }

        $customer = $this->phoneVerification->register([
            'first_name' => $address->first_name,
            'last_name' => $address->last_name,
            'email' => $email,
            'password' => Hash::make($password),
            'address' => explode(PHP_EOL, (string) $address->address),
            'postcode' => $address->postcode,
            'city' => $address->city,
            'state' => $address->state,
            'country' => $address->country,
            'channel_id' => $order->channel_id,
        ], $phone, null);

        $this->orderRepository->update([
            'customer_id' => $customer->id,
            'customer_type' => get_class($customer),
            'is_guest' => 0,
        ], $order->id);

        if ($customer->is_verified) {
            $this->phoneVerification->signIn($customer->id);
        }

        return $customer;
    }

    /**
     * Sign the new customer in once the order is placed and leave the message the success page shows. The
     * guest cart key is dropped first, because the cart already belongs to the customer and merging it into
     * itself on sign-in would double its items.
     */
    public function finish(Customer|false|null $customer): void
    {
        if ($customer === null) {
            return;
        }

        if ($customer === false) {
            session()->flash('warning', trans('manpleasure.checkout-account.not-created'));

            return;
        }

        if (! $customer->is_verified) {
            session()->flash('success', trans('manpleasure.checkout-account.created-verify'));

            return;
        }

        session()->forget('cart');

        $this->phoneVerification->signIn($customer->id);

        session()->flash('success', trans('manpleasure.checkout-account.created'));
    }

    /**
     * An email compared without letter case or surrounding spaces, as the register page does.
     */
    protected function email(?string $email): string
    {
        return mb_strtolower(trim((string) $email));
    }
}
