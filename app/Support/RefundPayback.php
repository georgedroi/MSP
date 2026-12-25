<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Webkul\Sales\Contracts\Refund as RefundContract;
use Webkul\Sales\Repositories\OrderCommentRepository;
use Webkul\Sales\Repositories\RefundRepository;
use Webkul\Shop\Listeners\Refund as RefundMailer;

/**
 * Records that staff sent back the money of a voided order or a return. The store's payments are manual, so both only
 * leave the refund due; the customer is e-mailed about it once the money has been sent.
 */
class RefundPayback
{
    /**
     * Create the action.
     */
    public function __construct(
        protected RefundRepository $refundRepository,
        protected OrderCommentRepository $orderCommentRepository,
        protected RefundMailer $refundMailer,
        protected ReturnDecision $returnDecision
    ) {}

    /**
     * Record the order's due refund, or the given one, as sent, close its return and e-mail the customer. Gives back
     * the refund, or null when none is due, so two clicks cannot record it twice.
     */
    public function record(int $orderId, string $date, string $reference, ?int $adminId, ?int $refundId = null): ?RefundContract
    {
        $refund = DB::transaction(function () use ($orderId, $date, $reference, $adminId, $refundId) {
            $refund = $this->refundRepository->paybackDue($orderId, $refundId);

            if (! $refund || ! $this->refundRepository->recordPayback($refund->id, $date, $reference, $adminId)) {
                return null;
            }

            $this->orderCommentRepository->create([
                'order_id' => $orderId,
                'comment' => trans('admin::order-status.refund-note', [
                    'amount' => core()->formatBasePrice($refund->base_grand_total),
                    'date' => $date,
                    'reference' => $reference,
                ]),
                'customer_notified' => false,
            ]);

            if ($refund->rma_id) {
                $this->returnDecision->refunded($refund->rma_id, core()->formatBasePrice($refund->base_grand_total));
            }

            return $refund;
        });

        if ($refund) {
            $this->refundMailer->notify($refund);
        }

        return $refund;
    }
}
