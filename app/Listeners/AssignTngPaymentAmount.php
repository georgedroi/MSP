<?php

namespace App\Listeners;

use App\Repositories\TngPaymentAmountRepository;
use Throwable;
use Webkul\Sales\Contracts\Order;

/**
 * Gives a new Touch 'n Go, DuitNow QR or bank transfer order the exact amount the customer pays. It runs inside the
 * order transaction, so it never throws: an order left without one is paid with its total and matched by hand.
 */
class AssignTngPaymentAmount
{
    /**
     * Create a new listener instance.
     */
    public function __construct(protected TngPaymentAmountRepository $tngPaymentAmountRepository) {}

    /**
     * Reserve the order's exact amount.
     */
    public function handle(Order $order): void
    {
        try {
            $this->tngPaymentAmountRepository->assign($order);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
