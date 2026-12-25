<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Webkul\RMA\Contracts\RMA as RMAContract;
use Webkul\RMA\Enums\DefaultRMAResolution;
use Webkul\RMA\Enums\DefaultRMAStatusEnum;
use Webkul\RMA\Repositories\RMAMessageRepository;
use Webkul\RMA\Repositories\RMARepository;
use Webkul\Sales\Exceptions\InvalidRefundQuantityException;
use Webkul\Sales\Repositories\RefundRepository;
use Webkul\Shop\Mail\Customer\RMA\AdminToCustomerConversationNotification;

/**
 * Settles a return request: pay the customer back, send a replacement or decline. A refund only becomes due here; staff
 * send the money themselves and record it (RefundPayback). Each step tells the customer once, in the order's language.
 */
class ReturnDecision
{
    /**
     * Create the action.
     */
    public function __construct(
        protected RMARepository $rmaRepository,
        protected RMAMessageRepository $rmaMessageRepository,
        protected RefundRepository $refundRepository
    ) {}

    /**
     * What refunding the returned item comes to, without shipping, or null when it cannot be refunded.
     */
    public function amount(RMAContract $rma): ?float
    {
        $item = $rma->item;

        if (! $item || ! $rma->order || $item->resolution === DefaultRMAResolution::CANCEL_ITEMS->value || ! $rma->order->canRefund()) {
            return null;
        }

        try {
            $amount = (float) $this->refundRepository->getOrderItemsRefundSummary($this->refundData($rma, 0), $rma->order_id)['grand_total']['price'];
        } catch (InvalidRefundQuantityException) {
            return null;
        }

        return $amount > 0 ? $amount : null;
    }

    /**
     * Approve the return as a refund and leave that refund due. False when the return was already settled.
     *
     * @throws ValidationException when the order has not enough left to refund
     */
    public function refund(int $id, float $shipping): bool
    {
        return $this->settle($id, null, function (RMAContract $rma) use ($shipping) {
            if ($this->amount($rma) === null) {
                throw ValidationException::withMessages(['refund' => trans('admin::order-status.returns.no-amount')]);
            }

            $refund = $this->refundRepository->create([
                'order_id' => $rma->order_id,
                'rma_id' => $rma->id,
                'payback_status' => RefundRepository::PAYBACK_DUE,
                'refund' => $this->refundData($rma, $shipping),
            ]);

            return [$this->approved($rma, RMARepository::OUTCOME_REFUND), 'msg-refund', ['amount' => core()->formatBasePrice($refund->base_grand_total)]];
        });
    }

    /**
     * Approve the return as a replacement, still to be sent.
     */
    public function replace(int $id): bool
    {
        return $this->settle($id, null, fn (RMAContract $rma) => [$this->approved($rma, RMARepository::OUTCOME_REPLACEMENT), 'msg-replace', []]);
    }

    /**
     * Record that the replacement was sent, which closes the return.
     */
    public function replacementSent(int $id, string $reference): bool
    {
        return $this->settle($id, RMARepository::OUTCOME_REPLACEMENT, fn () => [
            ['rma_status_id' => DefaultRMAStatusEnum::SOLVED->value, 'replacement_reference' => $reference],
            'msg-sent',
            ['reference' => $reference],
        ]);
    }

    /**
     * Decline the return with a reason for the customer.
     */
    public function decline(int $id, string $reason): bool
    {
        return $this->settle($id, null, fn () => [
            ['rma_status_id' => DefaultRMAStatusEnum::DECLINED->value],
            'msg-decline',
            ['reason' => $reason],
        ]);
    }

    /**
     * Close the return whose refund was recorded as sent. The refund e-mail itself tells the customer.
     */
    public function refunded(int $id, string $amount): void
    {
        $rma = $this->rmaRepository->find($id);

        if (! $rma) {
            return;
        }

        $rma->update(['rma_status_id' => DefaultRMAStatusEnum::RECEIVED_PACKAGE->value]);

        $this->message($rma, 'msg-refunded', ['amount' => $amount]);
    }

    /**
     * Apply a step to an open return that is at the expected outcome, locked so two clicks cannot settle it twice, and
     * e-mail the customer afterwards.
     *
     * @param  callable(RMAContract): array{0: array, 1: string, 2: array}  $step
     */
    protected function settle(int $id, ?string $outcome, callable $step): bool
    {
        $message = DB::transaction(function () use ($id, $outcome, $step) {
            $rma = $this->rmaRepository->lockOpen($id, $outcome);

            if (! $rma) {
                return null;
            }

            [$changes, $key, $replace] = $step($rma);

            $rma->update($changes);

            return $this->message($rma, $key, $replace);
        });

        if (! $message) {
            return false;
        }

        if ($message->rma->order->customer?->email) {
            try {
                Mail::queue(new AdminToCustomerConversationNotification($message));
            } catch (\Exception $exception) {
                report($exception);
            }
        }

        return true;
    }

    /**
     * The changes that approve a return with an outcome, keeping a later step such as Awaiting Return.
     */
    protected function approved(RMAContract $rma, string $outcome): array
    {
        return array_filter([
            'outcome' => $outcome,
            'rma_status_id' => $rma->rma_status_id === DefaultRMAStatusEnum::PENDING->value ? DefaultRMAStatusEnum::ACCEPT->value : null,
        ]);
    }

    /**
     * Add a message to the return's conversation, in the language the customer ordered in.
     */
    protected function message(RMAContract $rma, string $key, array $replace)
    {
        return $this->rmaMessageRepository->create([
            'rma_id' => $rma->id,
            'is_admin' => 1,
            'message' => trans('admin::order-status.returns.'.$key, $replace, $rma->order->items->first()?->additional['locale'] ?? 'en'),
        ]);
    }

    /**
     * A refund of the returned quantity with the given shipping.
     */
    protected function refundData(RMAContract $rma, float $shipping): array
    {
        return [
            'items' => [$rma->item->order_item_id => $rma->item->quantity],
            'shipping' => $shipping,
            'adjustment_refund' => 0,
            'adjustment_fee' => 0,
        ];
    }
}
