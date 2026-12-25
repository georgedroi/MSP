<?php

namespace App\Support;

use App\Exceptions\ShipmentRefusedException;
use App\Models\EasyParcelExtraBooking;
use App\Repositories\EasyParcelBookingRepository;
use App\Repositories\EasyParcelExtraBookingRepository;
use App\Repositories\OrderQueueRepository;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Throwable;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderCommentRepository;

/**
 * A parcel's menu on the Manage Parcel page: rebook it, rebook it as an on-demand delivery, book its return to the
 * store, or report it. EasyParcel's API has no rebook, return or report call, so a rebooking and a return are new
 * bookings made from the store order's address, and a report is a message for EasyParcel's support. Rebooking a
 * cancelled parcel gives its order a new shipment; rebooking any other parcel books an additional one and leaves the
 * order as it is. Every booking is charged to the EasyParcel credit, so it is never sent twice and never costs more than
 * the price the admin saw.
 */
class ParcelActions
{
    /**
     * The menu's actions that have a page.
     */
    public const ACTIONS = ['rebook', 'on-demand', 'return', 'report', 'cancel'];

    /**
     * What can be reported about a parcel.
     */
    public const REPORT_TYPES = ['not-collected', 'delayed', 'lost', 'damaged', 'wrong-status', 'overcharged', 'other'];

    /**
     * Days ahead a collection can be booked.
     */
    public const DATE_DAYS = 14;

    /**
     * Seconds a submission is left to finish before it may be sent again.
     */
    protected const RETRY_AFTER = 120;

    /**
     * Hours a submission may be sent again with its idempotency key; EasyParcel remembers a key for 24 hours.
     */
    protected const KEY_HOURS = 23;

    /**
     * Create the actions.
     */
    public function __construct(
        protected EasyParcelClient $easyParcelClient,
        protected ToShipQueue $toShipQueue,
        protected ParcelManager $parcelManager,
        protected EasyParcelBookingRepository $easyParcelBookingRepository,
        protected EasyParcelExtraBookingRepository $easyParcelExtraBookingRepository,
        protected OrderQueueRepository $orderQueueRepository,
        protected OrderCommentRepository $orderCommentRepository
    ) {}

    /**
     * The parcel as EasyParcel has it now, the store order it belongs to, and whether rebooking it replaces that order's
     * shipment: the parcel is cancelled and the order has no other one.
     *
     * @return array{parcel: array, order: ?OrderContract, booking: mixed, replaces: bool}
     */
    public function context(string $parcelNo): array
    {
        $parcel = $this->easyParcelClient->shipment($parcelNo);

        $booking = $this->easyParcelBookingRepository->forParcels([$parcelNo])->get($parcelNo);

        $extra = $this->easyParcelExtraBookingRepository->forParcels([$parcelNo])->get($parcelNo);

        $order = $this->order($booking?->order_id ?? $extra?->order_id, $parcel);

        $replaces = $order
            && ! $extra
            && $parcel['status_code'] === 0
            && ! $this->closed($order)
            && $this->parcelManager->releasable($order)
            && ($booking || ($order->shipments->isEmpty() && ! $this->easyParcelBookingRepository->forOrder($order->id)));

        return ['parcel' => $parcel, 'order' => $order, 'booking' => $booking, 'replaces' => $replaces];
    }

    /**
     * Why the action cannot be done for the parcel, or null when it can.
     */
    public function refusal(array $context, string $action): ?string
    {
        ['parcel' => $parcel, 'order' => $order] = $context;

        $names = ['parcel' => $parcel['shipment_no'], 'order' => $order?->increment_id];

        return match (true) {
            $action === 'report' => null,
            $action === 'cancel' => match (true) {
                ! in_array($parcel['status_code'], EasyParcelClient::CANCELLABLE, true) => trans('admin::seller-workspace.manage-parcel.errors.not-open', $names),
                $context['booking'] && ! $this->parcelManager->releasable($order) => trans('admin::seller-workspace.manage-parcel.errors.handed-over', $names),
                default => null,
            },
            ! $order => trans('admin::seller-workspace.manage-parcel.errors.no-order', $names),
            ! $order->shipping_address => trans('admin::seller-workspace.to-ship.errors.no-address', $names),
            $action === 'return' => $parcel['status_code'] === 0 ? trans('admin::seller-workspace.manage-parcel.errors.return-cancelled', $names) : null,
            $this->closed($order) => trans('admin::seller-workspace.manage-parcel.errors.order-closed', $names),
            default => null,
        };
    }

    /**
     * The J&T pickup a rebooking or a return would be booked with, and the credit left.
     *
     * @return array{courier: string, price: float, balance: float}
     */
    public function quote(OrderContract $order, bool $return): array
    {
        $this->toShipQueue->easyParcelEnvironment();

        return $this->easyParcelClient->quote($order, true, $return) + ['balance' => $this->easyParcelClient->balance($order)];
    }

    /**
     * The on-demand vehicles between the two points, and the credit left.
     *
     * @return array{quotes: array, balance: float}
     */
    public function onDemandQuotes(OrderContract $order, string $pickup, string $dropoff): array
    {
        $this->toShipQueue->easyParcelEnvironment();

        $quotes = $this->easyParcelClient->onDemandQuotes($order, $this->point($pickup), $this->point($dropoff));

        if (! $quotes) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.no-vehicle'));
        }

        return ['quotes' => $quotes, 'balance' => $this->easyParcelClient->balance($order)];
    }

    /**
     * The pickup point of the last on-demand delivery, offered for the next one.
     */
    public function lastPickup(): ?string
    {
        $point = $this->easyParcelExtraBookingRepository->lastOnDemand()?->request_body['waypoint'][0]['coordinates'] ?? null;

        return $point ? $point['latitude'].', '.$point['longitude'] : null;
    }

    /**
     * The order's earlier submission of this kind that EasyParcel never clearly answered, when an admin has to check it
     * before another one is sent.
     */
    public function toCheck(OrderContract $order, string $kind): ?EasyParcelExtraBooking
    {
        $pending = $this->easyParcelExtraBookingRepository->unanswered($order->id, $kind);

        return $pending && $pending->request_body && ! $this->resendable($pending) ? $pending : null;
    }

    /**
     * Book the parcel again with the J&T pickup: in place of a cancelled one, or as an additional parcel.
     */
    public function rebook(string $parcelNo, array $data): string
    {
        return $this->once($parcelNo, 'rebook', $data, function (array $context) use ($parcelNo, $data) {
            $order = $context['order'];

            if (! $context['replaces']) {
                return $this->bookExtra($order, EasyParcelExtraBooking::REBOOK, $parcelNo, $data);
            }

            $this->affordable($order, $this->easyParcelClient->quote($order, true)['price'], (float) $data['price']);

            $this->releaseCancelled($context, $parcelNo);

            $this->toShipQueue->shipWithEasyParcel($order->id);

            $booking = $this->easyParcelBookingRepository->forOrder($order->id);

            return $this->done($booking->parcel_no, (float) $booking->price, $order);
        });
    }

    /**
     * Book the order's parcel from the customer back to the store.
     */
    public function bookReturn(string $parcelNo, array $data): string
    {
        return $this->once($parcelNo, 'return', $data, fn (array $context) => $this->bookExtra($context['order'], EasyParcelExtraBooking::RETURN, $parcelNo, $data));
    }

    /**
     * Book an on-demand delivery with the vehicle chosen. In place of a cancelled parcel it becomes the order's shipment,
     * with its booking number as the tracking number.
     */
    public function bookOnDemand(string $parcelNo, array $data): string
    {
        return $this->once($parcelNo, 'on-demand', $data, function (array $context) use ($parcelNo, $data) {
            $order = $context['order'];

            $environment = $this->settlePending($order, EasyParcelExtraBooking::ON_DEMAND, $data);

            $pickup = $this->point($data['pickup']);

            $dropoff = $this->point($data['dropoff']);

            $quote = collect($this->easyParcelClient->onDemandQuotes($order, $pickup, $dropoff))->firstWhere('service_id', $data['service_id']);

            if (! $quote) {
                throw new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.no-vehicle'));
            }

            $this->affordable($order, $quote['price'], (float) $data['price']);

            if ($context['replaces']) {
                $this->releaseCancelled($context, $parcelNo);

                $this->toShipQueue->ensureShippable($order->id);
            }

            $booking = $this->reserve($order, EasyParcelExtraBooking::ON_DEMAND, $parcelNo, $environment, $data['submission_key'], $quote, mb_substr(trim($quote['courier'].' '.$quote['vehicle']), 0, 100));

            $payload = $this->easyParcelClient->onDemandPayload($order, $quote, $pickup, $dropoff, $data['remark'] ?? null);

            $booking = $this->easyParcelExtraBookingRepository->update(['request_body' => $payload], $booking->id);

            $booking = $this->settle($order, $booking, $this->easyParcelClient->submitOnDemand($order, $payload), [
                'request_body' => ['waypoint' => [['coordinates' => $pickup]]],
            ]);

            if ($context['replaces']) {
                $this->shipWithDelivery($order, $booking);
            }

            return $this->done($booking->parcel_no, (float) $booking->price, $order);
        });
    }

    /**
     * Write the report of a parcel for EasyParcel's support, note it in the order's history, and give back the message
     * and the WhatsApp number to send it to. The message names the parcel, never the customer.
     *
     * @return array{message: string, number: ?string}
     */
    public function report(string $parcelNo, string $type, string $details): array
    {
        $context = $this->context($parcelNo);

        $message = trans('admin::seller-workspace.manage-parcel.report.message', [
            'parcel' => $parcelNo,
            'awb' => $context['parcel']['awb'] ?: '-',
            'courier' => $context['parcel']['courier'] ?: '-',
            'status' => $context['parcel']['status'] ?: '-',
            'type' => trans('admin::seller-workspace.manage-parcel.report.types.'.$type, [], 'en'),
            'details' => $details,
        ], 'en');

        if ($context['order']) {
            $this->note($context['order'], trans('admin::seller-workspace.manage-parcel.report.history-note', [
                'parcel' => $parcelNo,
                'type' => trans('admin::seller-workspace.manage-parcel.report.types.'.$type),
                'details' => $details,
            ]));
        }

        return [
            'message' => $message,
            'number' => WhatsAppMessage::format(preg_replace('/\D+/', '', (string) config('manpleasure-easyparcel.support_whatsapp'))),
        ];
    }

    /**
     * Run one booking of a parcel at a time, with the parcel read afresh, and refuse when it is no longer what the admin
     * was shown.
     */
    protected function once(string $parcelNo, string $action, array $data, Closure $book): string
    {
        $lock = Cache::lock('msp-easyparcel-action:'.$parcelNo, 300);

        if (! $lock->get()) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.in-progress', ['parcel' => $parcelNo]));
        }

        try {
            $this->toShipQueue->easyParcelEnvironment();

            $context = $this->context($parcelNo);

            if ($reason = $this->refusal($context, $action)) {
                throw new ShipmentRefusedException($reason);
            }

            if ($action !== 'return' && $context['replaces'] !== (bool) $data['replaces']) {
                throw new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.changed', ['parcel' => $parcelNo]));
            }

            return $book($context);
        } finally {
            $this->parcelManager->refresh();

            $lock->release();
        }
    }

    /**
     * Book an additional J&T parcel for the order, to the customer or back to the store. An earlier one whose answer was
     * lost is sent again with the same body and key instead.
     */
    protected function bookExtra(OrderContract $order, string $kind, string $parcelNo, array $data): string
    {
        $pending = $this->easyParcelExtraBookingRepository->unanswered($order->id, $kind);

        $environment = $this->settlePending($order, $kind, $data);

        if ($pending && $this->resendable($pending)) {
            return $this->submitExtra($order, $pending);
        }

        $return = $kind === EasyParcelExtraBooking::RETURN;

        $quote = $this->easyParcelClient->quote($order, true, $return);

        $this->affordable($order, $quote['price'], (float) $data['price']);

        $booking = $this->reserve($order, $kind, $parcelNo, $environment, $data['submission_key'], $quote, $quote['courier']);

        $booking = $this->easyParcelExtraBookingRepository->update([
            'request_body' => $this->easyParcelClient->payload($order, $quote, true, $return, $this->easyParcelClient->reference($order).'-X'.$booking->id, $data['date']),
        ], $booking->id);

        return $this->submitExtra($order, $booking);
    }

    /**
     * Submit the remembered request of an additional parcel with its idempotency key.
     */
    protected function submitExtra(OrderContract $order, EasyParcelExtraBooking $booking): string
    {
        $result = $this->easyParcelClient->submit($order, (array) $booking->request_body, 'MSP-X-'.$booking->submission_key);

        $booking = $this->settle($order, $booking, $result, [
            'awb' => $result['awb'],
            'label_url' => $result['label_url'],
            'request_body' => null,
        ]);

        return $this->done($booking->parcel_no, (float) $booking->price, $order);
    }

    /**
     * Keep a submission's outcome. Booked: EasyParcel's numbers, noted in the order's history. Rejected: nothing was
     * created, so the row is dropped. No clear answer: the row stays, so nothing is booked twice.
     */
    protected function settle(OrderContract $order, EasyParcelExtraBooking $booking, array $result, array $booked): EasyParcelExtraBooking
    {
        if ($result['state'] === 'rejected') {
            $this->easyParcelExtraBookingRepository->delete($booking->id);

            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.easyparcel', [
                'order' => $order->increment_id,
                'message' => mb_substr($result['message'], 0, 200),
            ]));
        }

        if ($result['state'] !== 'booked') {
            $this->easyParcelExtraBookingRepository->update(['message' => mb_substr($result['message'], 0, 255) ?: null], $booking->id);

            $booking->touch();

            throw new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.unknown', ['order' => $order->increment_id]));
        }

        $booking = $this->easyParcelExtraBookingRepository->update($booked + [
            'status' => EasyParcelExtraBooking::BOOKED,
            'parcel_no' => $result['shipment_no'],
            'price' => $result['price'] ?: $booking->price,
            'tracking_url' => $result['tracking_url'],
            'message' => null,
        ], $booking->id);

        $this->note($order, trans('admin::seller-workspace.manage-parcel.action.history-note', [
            'kind' => trans('admin::seller-workspace.manage-parcel.kinds.'.$booking->kind),
            'parcel' => $booking->parcel_no,
            'price' => core()->formatBasePrice((float) $booking->price),
        ]));

        return $booking;
    }

    /**
     * Deal with an earlier submission of this kind without a clear answer: wait for one still running, drop one that
     * never left, leave one that can be sent again, and refuse until the admin has checked any other at EasyParcel.
     * Gives back the kind of account in use.
     */
    protected function settlePending(OrderContract $order, string $kind, array $data): string
    {
        $environment = $this->toShipQueue->easyParcelEnvironment();

        $pending = $this->easyParcelExtraBookingRepository->unanswered($order->id, $kind);

        if (! $pending) {
            return $environment;
        }

        if ($pending->updated_at?->gt(now()->subSeconds(self::RETRY_AFTER))) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-in-progress', ['order' => $order->increment_id]));
        }

        if (! $pending->request_body) {
            $this->easyParcelExtraBookingRepository->delete($pending->id);
        } elseif (! $this->resendable($pending)) {
            if (empty($data['checked'])) {
                throw new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.check-first', ['order' => $order->increment_id]));
            }

            $this->easyParcelExtraBookingRepository->update(['status' => EasyParcelExtraBooking::DROPPED], $pending->id);
        }

        return $environment;
    }

    /**
     * Whether an unanswered submission can be sent again safely: EasyParcel still remembers its idempotency key, which
     * on-demand deliveries do not have, and the same kind of account is connected.
     */
    protected function resendable(EasyParcelExtraBooking $booking): bool
    {
        return $booking->kind !== EasyParcelExtraBooking::ON_DEMAND
            && $booking->request_body
            && $booking->mode === $this->easyParcelClient->environment()
            && $booking->created_at?->gt(now()->subHours(self::KEY_HOURS));
    }

    /**
     * Write the row of a booking before it is sent, refusing a form that was already sent.
     */
    protected function reserve(OrderContract $order, string $kind, string $parcelNo, string $environment, string $key, array $quote, string $courier): EasyParcelExtraBooking
    {
        try {
            return $this->easyParcelExtraBookingRepository->create([
                'order_id' => $order->id,
                'kind' => $kind,
                'source_parcel_no' => $parcelNo,
                'submission_key' => $key,
                'mode' => $environment,
                'status' => EasyParcelExtraBooking::SUBMITTING,
                'service_id' => $quote['service_id'],
                'courier' => $courier,
                'price' => $quote['price'],
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.changed', ['parcel' => $parcelNo]));
        }
    }

    /**
     * Refuse a booking that costs more than the admin was shown or than the EasyParcel credit covers.
     */
    protected function affordable(OrderContract $order, float $price, float $shown): void
    {
        if ($price > $shown + 0.004) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.price-changed', [
                'shown' => core()->formatBasePrice($shown),
                'price' => core()->formatBasePrice($price),
            ]));
        }

        $balance = $this->easyParcelClient->balance($order);

        if ($balance < $price) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-no-credit', [
                'order' => $order->increment_id,
                'price' => core()->formatBasePrice($price),
                'balance' => core()->formatBasePrice($balance),
            ]));
        }
    }

    /**
     * Undo the shipment of a parcel cancelled on EasyParcel's own site, so its order can be shipped again.
     */
    protected function releaseCancelled(array $context, string $parcelNo): void
    {
        if ($context['booking']) {
            $this->parcelManager->release($context['booking'], $parcelNo, trans('admin::seller-workspace.manage-parcel.action.rebooked'));
        }
    }

    /**
     * Ship the order with its on-demand delivery, which is already booked and paid by now.
     */
    protected function shipWithDelivery(OrderContract $order, EasyParcelExtraBooking $booking): void
    {
        try {
            $this->toShipQueue->shipWithAwb($order->id, (string) $booking->parcel_no, 'history-note-ep', $booking->courier);
        } catch (Throwable $exception) {
            report($exception);

            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-awb-orphan', [
                'order' => $order->increment_id,
                'awb' => $booking->parcel_no,
                'reason' => $exception instanceof ShipmentRefusedException ? $exception->getMessage() : trans('admin::seller-workspace.to-ship.errors.see-log'),
            ]), 0, $exception);
        }
    }

    /**
     * The order a parcel belongs to: the one it was booked for here, or the one its EasyParcel reference names when the
     * postcode agrees, so a reference from another store is not taken for ours.
     */
    protected function order(?int $orderId, array $parcel): ?OrderContract
    {
        $orders = $this->orderQueueRepository->resetScope()->with(['items', 'addresses', 'payment', 'shipments', 'channel.inventory_sources']);

        if ($orderId) {
            return $orders->find($orderId);
        }

        $numbers = ParcelReference::orderNumbers((string) $parcel['reference']);

        if (! $numbers) {
            return null;
        }

        $order = $orders->findWhereIn('increment_id', $numbers)->sortBy(fn ($order) => array_search($order->increment_id, $numbers))->first();

        return $order && $parcel['receiver_postcode'] !== '' && (string) $order->shipping_address?->postcode === $parcel['receiver_postcode'] ? $order : null;
    }

    /**
     * Whether the order was cancelled or closed, so nothing more is sent for it.
     */
    protected function closed(OrderContract $order): bool
    {
        return in_array($order->status, [Order::STATUS_CANCELED, Order::STATUS_CLOSED, Order::STATUS_FRAUD], true);
    }

    /**
     * The coordinates in a text: "latitude, longitude" as Google Maps copies them, or a Google Maps link, in Malaysia.
     *
     * @return array{latitude: float, longitude: float}
     */
    protected function point(string $text): array
    {
        $number = '(-?\d{1,3}\.\d+)';

        foreach (['/^\s*\(?'.$number.'\s*,\s*'.$number.'\)?\s*$/', '/!3d'.$number.'!4d'.$number.'/', '/@'.$number.','.$number.'/'] as $pattern) {
            if (preg_match($pattern, $text, $match) && $match[1] >= 0.8 && $match[1] <= 7.6 && $match[2] >= 99.5 && $match[2] <= 119.5) {
                return ['latitude' => (float) $match[1], 'longitude' => (float) $match[2]];
            }
        }

        throw new ShipmentRefusedException(trans('admin::seller-workspace.manage-parcel.errors.bad-point', ['text' => mb_substr($text, 0, 80)]));
    }

    /**
     * Add a note to the order's history without telling the customer.
     */
    protected function note(OrderContract $order, string $comment): void
    {
        $this->orderCommentRepository->create(['order_id' => $order->id, 'comment' => $comment, 'customer_notified' => false]);
    }

    /**
     * The message after a booking.
     */
    protected function done(?string $parcelNo, float $price, OrderContract $order): string
    {
        return trans('admin::seller-workspace.manage-parcel.action.booked', [
            'parcel' => $parcelNo,
            'price' => core()->formatBasePrice($price),
            'order' => $order->increment_id,
        ]);
    }
}
