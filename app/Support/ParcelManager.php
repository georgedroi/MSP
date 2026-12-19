<?php

namespace App\Support;

use App\Exceptions\ShipmentRefusedException;
use App\Models\EasyParcelBooking;
use App\Repositories\EasyParcelBookingRepository;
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

        $bookings = $this->easyParcelBookingRepository->forParcels(array_column($list['shipments'], 'shipment_no'));

        $parcels = collect($list['shipments'])->map(function (array $parcel) use ($bookings, $tracking) {
            $booking = $bookings->get($parcel['shipment_no']);

            return $parcel + [
                'booking' => $booking,
                'order' => $booking?->order,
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
    protected function release(EasyParcelBooking $booking, string $parcelNo, string $remark): void
    {
        DB::transaction(function () use ($booking, $parcelNo, $remark) {
            $order = $this->orderQueueRepository->resetScope()
                ->scopeQuery(fn ($query) => $query->lockForUpdate())
                ->with(['shipments', 'channel'])
                ->find($booking->order_id);

            $note = trans('admin::seller-workspace.manage-parcel.history-note', [
                'parcel' => $parcelNo,
                'awb' => $booking->awb ?: '—',
                'reason' => $remark,
            ]);

            if ($order && $this->releasable($order)) {
                $shipment = $booking->awb ? $order->shipments->firstWhere('track_number', $booking->awb) : null;

                if ($shipment) {
                    $this->shipmentReversal->reverse($shipment);
                }

                $comment = $note;

                if (OrderWorkflow::supports($order) && ! in_array($order->status, [Order::STATUS_CANCELED, Order::STATUS_CLOSED], true)) {
                    $from = OrderWorkflow::current($order);

                    $this->orderQueueRepository->update(['workflow_status' => self::RELEASE_STAGE], $order->id);

                    $comment = trans('admin::order-status.history-entry', [
                        'from' => trans('admin::order-status.'.$from),
                        'to' => trans('admin::order-status.'.self::RELEASE_STAGE),
                    ]).' — '.$note;
                }

                $this->orderCommentRepository->create([
                    'order_id' => $order->id,
                    'comment' => $comment,
                    'customer_notified' => false,
                ]);
            }

            $this->easyParcelBookingRepository->delete($booking->id);
        });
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
