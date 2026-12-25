<?php

namespace Webkul\RMA\Repositories;

use Carbon\Carbon;
use Webkul\Core\Eloquent\Repository;
use Webkul\RMA\Contracts\RMA;
use Webkul\RMA\Enums\DefaultRMAStatusEnum;
use Webkul\Sales\Models\Order;

class RMARepository extends Repository
{
    /**
     * Staff decided to pay the customer back.
     */
    public const OUTCOME_REFUND = 'refund';

    /**
     * Staff decided to send a replacement.
     */
    public const OUTCOME_REPLACEMENT = 'replacement';

    /**
     * Statuses of a return that needs nothing more.
     */
    public const CLOSED_STATUSES = [
        DefaultRMAStatusEnum::RECEIVED_PACKAGE->value,
        DefaultRMAStatusEnum::SOLVED->value,
        DefaultRMAStatusEnum::DECLINED->value,
        DefaultRMAStatusEnum::ITEM_CANCELED->value,
        DefaultRMAStatusEnum::CANCELED->value,
    ];

    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return RMA::class;
    }

    /**
     * Keep the returns of a tab: to review (open, a replacement still to send included) or done. An open return whose
     * refund is due is in neither: it is listed with the refunds.
     */
    public function constrainTab($query, string $tab)
    {
        if ($tab === 'done') {
            return $query->whereIn('rma_status_id', self::CLOSED_STATUSES);
        }

        return $query
            ->where(fn ($query) => $query->whereNull('rma_status_id')->orWhereNotIn('rma_status_id', self::CLOSED_STATUSES))
            ->where(fn ($query) => $query->whereNull('outcome')->orWhere('outcome', self::OUTCOME_REPLACEMENT));
    }

    /**
     * Count the returns waiting for a decision or a replacement.
     */
    public function countToReview(): int
    {
        return $this->constrainTab($this->model->newQuery(), 'review')->count();
    }

    /**
     * Lock an open return that is at the given outcome, or null when it moved on.
     */
    public function lockOpen(int $id, ?string $outcome): ?RMA
    {
        return $this->model->newQuery()
            ->whereKey($id)
            ->whereNotIn('rma_status_id', self::CLOSED_STATUSES)
            ->where('outcome', $outcome)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Check if RMA can be closed. Not once staff approved a refund or replacement: that is owed to the customer.
     */
    public function canCloseRma($rma): bool
    {
        if (empty($rma->rma_status_id) || $rma->outcome) {
            return false;
        }

        $nonCloseableStatuses = [
            DefaultRMAStatusEnum::RECEIVED_PACKAGE->value,
            DefaultRMAStatusEnum::SOLVED->value,
            DefaultRMAStatusEnum::ITEM_CANCELED->value,
            DefaultRMAStatusEnum::DECLINED->value,
            DefaultRMAStatusEnum::CANCELED->value,
        ];

        if (in_array((int) $rma->rma_status_id, $nonCloseableStatuses, true)) {
            return false;
        }

        $nonCloseableOrderStatuses = [Order::STATUS_CANCELED, Order::STATUS_CLOSED];

        return ! in_array($rma->order->status, $nonCloseableOrderStatuses, true);
    }

    /**
     * Check if RMA can be reopened.
     */
    public function canReopenRma($rma): bool
    {
        if (
            (int) $rma->rma_status_id === DefaultRMAStatusEnum::CANCELED->value
            && core()->getConfigData('sales.rma.setting.allowed_new_rma_request_for_cancelled_request') === 'yes'
        ) {
            return true;
        }

        if (
            (int) $rma->rma_status_id === DefaultRMAStatusEnum::DECLINED->value
            && core()->getConfigData('sales.rma.setting.allowed_new_rma_request_for_declined_request') === 'yes'
        ) {
            return true;
        }

        return false;
    }

    /**
     * Check if RMA can be canceled by the customer, which ends once staff approved a refund or replacement.
     */
    public function canCancelRma($rma): bool
    {
        if (empty($rma->rma_status_id) || $rma->outcome) {
            return false;
        }

        $nonCancelableStatuses = [
            DefaultRMAStatusEnum::RECEIVED_PACKAGE->value,
            DefaultRMAStatusEnum::SOLVED->value,
            DefaultRMAStatusEnum::ITEM_CANCELED->value,
            DefaultRMAStatusEnum::DECLINED->value,
            DefaultRMAStatusEnum::CANCELED->value,
        ];

        return ! in_array((int) $rma->rma_status_id, $nonCancelableStatuses, true);
    }

    /**
     * Check if the RMA is past its return window.
     *
     * The window is the same one that governs whether an item is returnable in
     * the first place - the order item's snapshotted return period from its
     * order date. This keeps "can I still act on this RMA" consistent with "was
     * this item returnable", instead of an unrelated countdown. When the
     * originating order item / snapshot is unavailable it falls back to the
     * configured default window measured from the RMA's own creation date.
     */
    public function isRmaExpired($rma): bool
    {
        $orderItem = $rma->item?->orderItem;

        if (! $orderItem || is_null($orderItem->rma_return_period)) {
            $expireDays = (int) core()->getConfigData('sales.rma.setting.default_allow_days');

            return Carbon::parse($rma->created_at)->addDays($expireDays)->isPast();
        }

        return Carbon::parse($orderItem->created_at)
            ->addDays((int) $orderItem->rma_return_period)
            ->isPast();
    }
}
