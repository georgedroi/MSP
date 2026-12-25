<?php

namespace App\Support;

use App\Exceptions\ShipmentRefusedException;
use App\Models\EasyParcelExtraBooking;
use App\Repositories\EasyParcelBookingRepository;
use App\Repositories\EasyParcelExtraBookingRepository;
use App\Repositories\OrderQueueRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderCommentRepository;
use Webkul\Sales\Repositories\RefundRepository;

/**
 * Void a paid order the courier has not collected: its courier booking is cancelled at EasyParcel first, then
 * its shipment is undone, everything still refundable is recorded as refunded, and the order closes as Void. The
 * store's payment methods are all manual, so the refund stays due until staff send the money
 * back themselves and record it (RefundPayback).
 */
class OrderVoid
{
    /**
     * The stages an order can be voided from: paid and not yet handed to the courier.
     */
    public const FROM = ['confirmed', 'packing', 'ready_to_ship'];

    /**
     * Create the action.
     */
    public function __construct(
        protected OrderQueueRepository $orderQueueRepository,
        protected OrderCommentRepository $orderCommentRepository,
        protected RefundRepository $refundRepository,
        protected EasyParcelBookingRepository $easyParcelBookingRepository,
        protected EasyParcelExtraBookingRepository $easyParcelExtraBookingRepository,
        protected ParcelManager $parcelManager,
        protected ShipmentReversal $shipmentReversal
    ) {}

    /**
     * Void the order and give back the amount recorded as refunded, with the AWB numbers that were not booked through
     * EasyParcel and so have to be cancelled with the courier by hand.
     *
     * @return array{order: string, amount: float, awbs: array<int, string>}
     */
    public function void(int $orderId): array
    {
        $order = $this->orderQueueRepository->resetScope()->with(['payment', 'shipments', 'items'])->findOrFail($orderId);

        $this->ensureVoidable($order, self::FROM);

        $booked = $this->cancelBooking($order);

        $awbs = $order->shipments->pluck('track_number')->filter()->reject(fn ($awb) => in_array($awb, $booked, true))->values()->all();

        $amount = DB::transaction(fn () => $this->close($orderId));

        return ['order' => (string) $order->increment_id, 'amount' => $amount, 'awbs' => $awbs];
    }

    /**
     * Refuse an order that is not at one of the stages, or that has nothing left to refund in full.
     */
    protected function ensureVoidable(OrderContract $order, array $stages): void
    {
        $open = OrderWorkflow::supports($order)
            && ! in_array($order->status, [Order::STATUS_CANCELED, Order::STATUS_CLOSED, Order::STATUS_FRAUD], true)
            && in_array(OrderWorkflow::current($order), $stages, true);

        if (! $open || $order->items->contains(fn ($item) => $item->qty_to_invoice > 0) || $this->refundRepository->getRefundableAmount($order) <= 0) {
            throw new ShipmentRefusedException(trans('admin::order-status.void-refused', ['order' => $order->increment_id]));
        }
    }

    /**
     * Cancel the order's parcel at EasyParcel and give back the AWB numbers it covered. The order is not voided while
     * its parcel is still booked, or the courier would collect it.
     *
     * @return array<int, string>
     */
    protected function cancelBooking(OrderContract $order): array
    {
        $remark = trans('admin::order-status.void-remark', ['order' => $order->increment_id], 'en');

        $booking = $this->easyParcelBookingRepository->forOrder($order->id);

        $delivery = $this->easyParcelExtraBookingRepository
            ->forParcels($order->shipments->pluck('track_number')->filter()->all())
            ->first(fn ($extra) => $extra->kind === EasyParcelExtraBooking::ON_DEMAND && $extra->status === EasyParcelExtraBooking::BOOKED && $extra->order_id === $order->id);

        try {
            if ($booking) {
                $result = $this->parcelManager->cancel([(string) $booking->parcel_no], $remark);

                if ($result['errors'] || ! $result['cancelled']) {
                    throw new ShipmentRefusedException(implode(' ', $result['errors']) ?: trans('admin::seller-workspace.manage-parcel.errors.not-open', ['parcel' => $booking->parcel_no ?: '—']));
                }
            }

            if ($delivery) {
                $this->parcelManager->cancelOnDemand($delivery->id, $remark);
            }
        } catch (ShipmentRefusedException $exception) {
            throw new ShipmentRefusedException(trans('admin::order-status.void-booking', [
                'order' => $order->increment_id,
                'reason' => $exception->getMessage(),
            ]), 0, $exception);
        }

        return array_filter([$booking?->awb, $delivery?->parcel_no]);
    }

    /**
     * Undo any shipment left, close the order as Void and record the refund. Runs inside a transaction with the order
     * locked, after checking it again, so two clicks cannot refund it twice.
     */
    protected function close(int $orderId): float
    {
        $order = $this->lockedOrder($orderId);

        $this->ensureVoidable($order, self::FROM);

        foreach ($order->shipments as $shipment) {
            $this->shipmentReversal->reverse($shipment);
        }

        $order = $this->lockedOrder($orderId);

        $amount = $this->refundRepository->getRefundableAmount($order);

        $this->orderQueueRepository->update(['workflow_status' => OrderWorkflow::VOID], $orderId);

        $this->orderCommentRepository->create([
            'order_id' => $orderId,
            'comment' => trans('admin::order-status.void-note', ['amount' => core()->formatBasePrice($amount)]),
            'customer_notified' => false,
        ]);

        try {
            $refund = $this->refundRepository->create(['order_id' => $orderId, 'refund' => $this->refundData($order, $amount)]);
        } catch (ValidationException $exception) {
            throw new ShipmentRefusedException(trans('admin::order-status.void-refused', ['order' => $order->increment_id]), 0, $exception);
        }

        $this->refundRepository->update(['payback_status' => RefundRepository::PAYBACK_DUE], $refund->id);

        return $amount;
    }

    /**
     * A refund of every item and all the shipping, with any rounding difference adjusted so it comes to exactly the
     * amount given.
     */
    protected function refundData(OrderContract $order, float $amount): array
    {
        $refund = [
            'items' => $order->items->mapWithKeys(fn ($item) => [$item->id => $item->qty_to_refund])->all(),
            'shipping' => $this->refundRepository->getRefundableShippingAmount($order),
            'adjustment_refund' => 0,
            'adjustment_fee' => 0,
        ];

        $difference = round($amount - $this->refundRepository->getOrderItemsRefundSummary($refund, $order->id)['grand_total']['price'], 4);

        return array_merge($refund, [
            'adjustment_refund' => max(0, $difference),
            'adjustment_fee' => max(0, -$difference),
        ]);
    }

    /**
     * The order as it is now, locked for this transaction.
     */
    protected function lockedOrder(int $orderId): OrderContract
    {
        return $this->orderQueueRepository->resetScope()
            ->scopeQuery(fn ($query) => $query->lockForUpdate())
            ->with(['payment', 'shipments', 'items', 'channel'])
            ->findOrFail($orderId);
    }
}
