<?php

namespace App\Listeners;

use App\Models\OrderEvent;
use App\Models\TngPaymentNotification;
use App\Repositories\OrderEventRepository;
use App\Support\OrderWorkflow;
use App\Support\UnpaidOrderStatus;
use Throwable;
use Webkul\Payment\Contracts\PaymentReceipt;
use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Models\Order as OrderModel;

/**
 * Writes the timed order history: every stage change and cancellation, each Touch 'n Go payment notification matched
 * to an order, and each receipt upload. It runs inside the transactions that make those changes, so it never throws:
 * a missing history line must not undo a payment or a stage change.
 */
class RecordOrderEvents
{
    /**
     * Order statuses that end the workflow, with the stage they show as.
     */
    public const CLOSING_STATUSES = [
        OrderModel::STATUS_CANCELED => 'cancelled',
        OrderModel::STATUS_CLOSED => 'to-return-refund',
    ];

    /**
     * Create a new listener instance.
     */
    public function __construct(protected OrderEventRepository $orderEventRepository) {}

    /**
     * Record a new workflow stage, or a cancellation or closing, after an order is saved. An order the store cancels
     * for not being paid already has its Expired (auto_cancelled) stage recorded, and a voided order its Void stage, so
     * their closing is not recorded twice.
     */
    public function orderUpdated(Order $order): void
    {
        if ($order->wasChanged('workflow_status') && $order->workflow_status) {
            $this->record((int) $order->id, OrderEvent::TYPE_STAGE, $order->workflow_status);
        }

        if ($order->wasChanged('status') && isset(self::CLOSING_STATUSES[$order->status]) && ! in_array($order->workflow_status, [UnpaidOrderStatus::AUTO_CANCELLED, OrderWorkflow::VOID], true)) {
            $this->record((int) $order->id, OrderEvent::TYPE_STAGE, self::CLOSING_STATUSES[$order->status]);
        }
    }

    /**
     * Record a payment notification matched to an order, and the match itself.
     */
    public function notificationCreated(TngPaymentNotification $notification): void
    {
        if (! $notification->order_id) {
            return;
        }

        $amount = 'RM'.number_format((float) $notification->amount, 2);

        $this->record((int) $notification->order_id, OrderEvent::TYPE_NOTIFICATION, $amount);

        $this->record((int) $notification->order_id, OrderEvent::TYPE_MATCHED, $amount);
    }

    /**
     * Record a payment receipt uploaded for an order.
     */
    public function receiptCreated(PaymentReceipt $receipt): void
    {
        $this->record((int) $receipt->order_id, OrderEvent::TYPE_RECEIPT);
    }

    /**
     * Write one history line, reporting a failure instead of throwing it.
     */
    protected function record(int $orderId, string $type, ?string $detail = null): void
    {
        try {
            $this->orderEventRepository->record($orderId, $type, $detail);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
