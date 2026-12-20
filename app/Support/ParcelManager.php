<?php

namespace App\Support;

use App\Exceptions\ShipmentRefusedException;
use App\Models\EasyParcelBooking;
use App\Models\EasyParcelExtraBooking;
use App\Repositories\EasyParcelBookingRepository;
use App\Repositories\EasyParcelExtraBookingRepository;
use App\Repositories\OrderQueueRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderCommentRepository;

/**
 * The Manage Parcel page's EasyParcel side: the parcels in the connected EasyParcel account, filtered by status as
 * EasyParcel's own Manage Parcel page files them, with the courier's tracking, the label and the store order each one
 * was booked for; the credit left; and cancelling parcels the courier has not collected. A cancelled parcel is
 * refunded to the EasyParcel credit by EasyParcel, and its order is put back to Packing with its shipment undone, so it
 * is listed under Orders to ship again. Answers from EasyParcel are kept for a minute, so the page's 15-second check
 * does not call EasyParcel each time; Refresh and every cancellation fetch them afresh.
 */
class ParcelManager
{
    /**
     * Parcels listed on one page.
     */
    public const PER_PAGE = 30;

    /**
     * The stage a cancelled parcel's order goes back to.
     */
    public const RELEASE_STAGE = 'packing';

    /**
     * Seconds EasyParcel's answers are kept.
     */
    protected const CACHE_SECONDS = 60;

    /**
     * The cache key counting refreshes, so a refresh drops every kept answer at once.
     */
    protected const GENERATION_KEY = 'msp-easyparcel-parcels-generation';

    /**
     * Create the manager.
     */
    public function __construct(
        protected EasyParcelClient $easyParcelClient,
        protected EasyParcelBookingRepository $easyParcelBookingRepository,
        protected EasyParcelExtraBookingRepository $easyParcelExtraBookingRepository,
        protected OrderQueueRepository $orderQueueRepository,
        protected OrderCommentRepository $orderCommentRepository,
        protected ShipmentReversal $shipmentReversal
    ) {}

    /**
     * One page of parcels with the given status, starting before the given parcel, with the credit left; or the
     * reason EasyParcel could not be read.
     *
     * @return array{parcels: Collection, next: ?string, balance: ?float, error: ?string}
     */
    public function page(?int $status, ?string $before): array
    {
        $result = ['parcels' => collect(), 'next' => null, 'balance' => null, 'error' => null];

        if (! $this->easyParcelClient->connection()) {
            return ['error' => trans('admin::seller-workspace.to-ship.errors.ep-not-connected')] + $result;
        }

        try {
            $list = $this->remember('list:'.($status ?? 'all').':'.($before ?? ''), fn () => $this->easyParcelClient->shipments($status, $before, self::PER_PAGE));

            $awbs = array_values(array_filter(array_column($list['shipments'], 'awb')));

            $tracking = $awbs ? $this->remember('track:'.md5(implode(',', $awbs)), fn () => $this->easyParcelClient->tracking($awbs)) : [];
        } catch (ShipmentRefusedException $exception) {
            return ['error' => $exception->getMessage()] + $result;
        }

        $parcelNos = array_column($list['shipments'], 'shipment_no');

        $bookings = $this->easyParcelBookingRepository->forParcels($parcelNos);

        $extras = $this->easyParcelExtraBookingRepository->forParcels($parcelNos);

        $parcels = collect($list['shipments'])->map(function (array $parcel) use ($bookings, $extras, $tracking) {
            $booking = $bookings->get($parcel['shipment_no']);

            $extra = $extras->get($parcel['shipment_no']);

            return $parcel + [
                'booking' => $booking,
                'order' => $booking?->order ?? $extra?->order,
                'kind' => $extra?->kind,
                'labels' => $this->easyParcelClient->labelFormats($parcel['label_url']),
                'tracking' => $parcel['awb'] ? ($tracking[$parcel['awb']] ?? null) : null,
                'cancellable' => in_array($parcel['status_code'], EasyParcelClient::CANCELLABLE, true) && $this->releasable($booking?->order),
            ];
        });

        return [
            'parcels' => $parcels,
            'next' => $list['next'],
            'balance' => $this->balance(),
            'error' => null,
        ];
    }

    /**
     * The latest on-demand deliveries booked here, with the status EasyParcel gives them when it can be read, and
     * whether they can still be cancelled.
     */
    public function onDemand(int $limit): Collection
    {
        $environment = $this->easyParcelClient->environment();

        $deliveries = $environment ? $this->easyParcelExtraBookingRepository->recentOnDemand($environment, $limit) : collect();

        if ($deliveries->isEmpty()) {
            return collect();
        }

        try {
            $statuses = $this->remember('on-demand', fn () => $this->easyParcelClient->onDemandStatuses());
        } catch (ShipmentRefusedException) {
            $statuses = [];
        }

        return $deliveries->toBase()->map(function (EasyParcelExtraBooking $delivery) use ($statuses) {
            $status = $statuses[$delivery->parcel_no] ?? ['code' => null, 'text' => ''];

            return [
                'booking' => $delivery,
                'status' => $status['text'],
                'cancellable' => $delivery->status === EasyParcelExtraBooking::BOOKED
                    && ($status['code'] === null || in_array($status['code'], EasyParcelClient::ON_DEMAND_CANCELLABLE, true)),
            ];
        });
    }

    /**
     * Cancel an on-demand delivery at EasyParcel and give back its number. When it was the order's own shipment, the
     * order is put back to Packing with its shipment undone.
     */
    public function cancelOnDemand(int $bookingId, string $remark): string
    {
        $delivery = $this->easyParcelExtraBookingRepository->with(['order.shipments'])->findOrFail($bookingId);

        $number = (string) $delivery->parcel_no;

        if ($delivery->kind !== EasyParcelExtraBooking::ON_DEMAND || $delivery->status !== EasyParcelExtraBooking::BOOKED || $delivery->mode !== $this->easyParcelClient->environment()) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.not-open', ['parcel' => $number]));
        }

        $shipsOrder = $delivery->order->shipments->contains('track_number', $number);

        if ($shipsOrder && ! $this->releasable($delivery->order)) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.handed-over', ['parcel' => $number, 'order' => $delivery->order->increment_id]));
        }

        try {
            $this->easyParcelClient->cancelOnDemand($number);
        } finally {
            $this->refresh();
        }

        $this->easyParcelExtraBookingRepository->update(['status' => EasyParcelExtraBooking::CANCELLED], $delivery->id);

        if (! $shipsOrder) {
            $this->noteCancelled($delivery, $remark);

            return $number;
        }

        try {
            DB::transaction(fn () => $this->releaseOrder($delivery->order_id, $number, $number, $remark));
        } catch (Throwable $exception) {
            report($exception);

            throw new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.release-failed', [
                'parcel' => $number,
                'order' => $delivery->order->increment_id,
            ]), 0, $exception);
        }

        return $number;
    }

    /**
     * The credit left in the connected EasyParcel account, or null when it cannot be read.
     */
    public function balance(): ?float
    {
        try {
            return $this->remember('balance', fn () => $this->easyParcelClient->balance());
        } catch (ShipmentRefusedException) {
            return null;
        }
    }

    /**
     * Fetch everything from EasyParcel again on the next read.
     */
    public function refresh(): void
    {
        Cache::forever(self::GENERATION_KEY, (int) Cache::get(self::GENERATION_KEY, 0) + 1);
    }

    /**
     * Cancel the parcels at EasyParcel with the reason given, then put the order of each cancelled one back to Packing
     * with its shipment undone. A parcel whose order has been handed to the courier is not sent to EasyParcel.
     *
     * @return array{cancelled: array<int, string>, errors: array<int, string>}
     */
    public function cancel(array $parcelNos, string $remark): array
    {
        $parcelNos = array_values(array_unique(array_filter($parcelNos, fn ($number) => is_string($number) && $this->easyParcelClient->shipmentNumber($number))));

        $bookings = $this->easyParcelBookingRepository->forParcels($parcelNos);

        $extras = $this->easyParcelExtraBookingRepository->forParcels($parcelNos);

        $errors = [];

        $allowed = [];

        foreach ($parcelNos as $number) {
            $order = $bookings->get($number)?->order;

            if ($this->releasable($order)) {
                $allowed[] = $number;

                continue;
            }

            $errors[] = trans('admin::seller-workspace.manage-parcel.errors.handed-over', ['parcel' => $number, 'order' => $order->increment_id]);
        }

        $cancelled = [];

        try {
            $answers = $this->easyParcelClient->cancel($allowed, $remark);
        } finally {
            $this->refresh();
        }

        foreach ($answers as $number => $answer) {
            if (! $answer['cancelled']) {
                $errors[] = trans('admin::seller-workspace.manage-parcel.errors.refused', ['parcel' => $number, 'message' => $answer['message']]);

                continue;
            }

            $cancelled[] = $number;

            $booking = $bookings->get($number);

            if (! $booking) {
                if ($extra = $extras->get($number)) {
                    $this->easyParcelExtraBookingRepository->update(['status' => EasyParcelExtraBooking::CANCELLED], $extra->id);

                    $this->noteCancelled($extra, $remark);
                }

                continue;
            }

            try {
                $this->release($booking, $number, $remark);
            } catch (Throwable $exception) {
                report($exception);

                $errors[] = trans('admin::seller-workspace.manage-parcel.errors.release-failed', [
                    'parcel' => $number,
                    'order' => $booking->order?->increment_id ?? $booking->order_id,
                ]);
            }
        }

        return ['cancelled' => $cancelled, 'errors' => $errors];
    }

    /**
     * Whether a parcel's order still allows the parcel to be cancelled: it has not been handed to the courier. A
     * parcel booked outside the store, with no order here, is left to EasyParcel to decide.
     */
    public function releasable(?OrderContract $order): bool
    {
        if (! $order || in_array($order->status, [Order::STATUS_CANCELED, Order::STATUS_CLOSED], true)) {
            return true;
        }

        if (OrderWorkflow::supports($order)) {
            return in_array(OrderWorkflow::current($order), ToShipQueue::STAGES, true);
        }

        return $order->status === Order::STATUS_PROCESSING;
    }

    /**
     * Undo the cancelled parcel's shipment, put its order back to Packing with a note in its history, and drop the
     * booking, so Generate AWB books the order afresh.
     */
    public function release(EasyParcelBooking $booking, string $parcelNo, string $remark): void
    {
        DB::transaction(function () use ($booking, $parcelNo, $remark) {
            $this->releaseOrder($booking->order_id, $booking->awb, $parcelNo, $remark);

            $this->easyParcelBookingRepository->delete($booking->id);
        });
    }

    /**
     * Undo the shipment with the given tracking number and put its order back to Packing with a note in its history,
     * unless the order has been handed to the courier. Runs inside the caller's transaction.
     */
    protected function releaseOrder(int $orderId, ?string $awb, string $parcelNo, string $remark): void
    {
        $order = $this->orderQueueRepository->resetScope()
            ->scopeQuery(fn ($query) => $query->lockForUpdate())
            ->with(['shipments', 'channel'])
            ->find($orderId);

        if (! $order || ! $this->releasable($order)) {
            return;
        }

        $shipment = $awb ? $order->shipments->firstWhere('track_number', $awb) : null;

        if ($shipment) {
            $this->shipmentReversal->reverse($shipment);
        }

        $comment = trans('admin::seller-workspace.manage-parcel.history-note', [
            'parcel' => $parcelNo,
            'awb' => $awb ?: '—',
            'reason' => $remark,
        ]);

        if (OrderWorkflow::supports($order) && ! in_array($order->status, [Order::STATUS_CANCELED, Order::STATUS_CLOSED], true)) {
            $from = OrderWorkflow::current($order);

            $this->orderQueueRepository->update(['workflow_status' => self::RELEASE_STAGE], $order->id);

            $comment = trans('admin::order-status.history-entry', [
                'from' => trans('admin::order-status.'.$from),
                'to' => trans('admin::order-status.'.self::RELEASE_STAGE),
            ]).' — '.$comment;
        }

        $this->orderCommentRepository->create([
            'order_id' => $order->id,
            'comment' => $comment,
            'customer_notified' => false,
        ]);
    }

    /**
     * Note in the order's history that an extra parcel was cancelled; the order itself stays as it is.
     */
    protected function noteCancelled(EasyParcelExtraBooking $extra, string $remark): void
    {
        $this->orderCommentRepository->create([
            'order_id' => $extra->order_id,
            'comment' => trans('admin::seller-workspace.manage-parcel.history-note', [
                'parcel' => $extra->parcel_no,
                'awb' => $extra->awb ?: '—',
                'reason' => $remark,
            ]),
            'customer_notified' => false,
        ]);
    }

    /**
     * An answer from EasyParcel, kept for a minute per connected account.
     */
    protected function remember(string $key, callable $fetch): mixed
    {
        $connection = $this->easyParcelClient->connection();

        $prefix = 'msp-easyparcel:'.$connection?->id.':'.(int) Cache::get(self::GENERATION_KEY, 0).':';

        return Cache::remember($prefix.$key, self::CACHE_SECONDS, $fetch);
    }
}
