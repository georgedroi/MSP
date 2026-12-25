<?php

namespace Webkul\Shop\Listeners;

use App\Support\OrderWorkflow;
use Webkul\Sales\Contracts\Refund as RefundContract;
use Webkul\Sales\Repositories\RefundRepository;
use Webkul\Shop\Mail\Order\RefundedNotification;

class Refund extends Base
{
    /**
     * Create a new listener instance.
     */
    public function __construct(protected RefundRepository $refundRepository) {}

    /**
     * After a refund is created. The refund of an order staff voided is only due: its customer is e-mailed once the
     * money is recorded as sent (App\Support\RefundPayback).
     *
     * @param  RefundContract  $refund
     * @return void
     */
    public function afterCreated($refund)
    {
        if ($refund->order->workflow_status === OrderWorkflow::VOID) {
            return;
        }

        $this->notify($refund);
    }

    /**
     * Send the customer the refund e-mail, once per refund. A mail problem is reported and never stops the caller.
     */
    public function notify(RefundContract $refund): void
    {
        try {
            if ($refund->email_sent || ! $refund->order->customer_email || ! core()->getConfigData('emails.general.notifications.emails.general.notifications.new_refund')) {
                return;
            }

            $this->prepareMail($refund, new RefundedNotification($refund));

            $this->refundRepository->update(['email_sent' => 1], $refund->id);
        } catch (\Exception $e) {
            report($e);
        }
    }
}
