<?php

namespace App\Listeners;

use Throwable;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Sales\Contracts\Order;

/**
 * Customers register with a mobile number only. The email they give at checkout becomes their account
 * email, unless another account already uses it. It runs inside the order transaction, so it never throws.
 */
class SaveCheckoutEmail
{
    /**
     * Create a new listener instance.
     */
    public function __construct(protected CustomerRepository $customerRepository) {}

    /**
     * Copy the order email onto a customer that has none.
     */
    public function handle(Order $order): void
    {
        $email = strtolower(trim((string) $order->customer_email));

        if (! $order->customer_id || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $customer = $this->customerRepository->find($order->customer_id);

        if (
            ! $customer
            || $customer->email
            || $this->customerRepository->findOneByField('email', $email)
        ) {
            return;
        }

        try {
            $this->customerRepository->update(['email' => $email], $customer->id);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
