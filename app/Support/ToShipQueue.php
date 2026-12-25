<?php

namespace App\Support;

use App\Exceptions\ShipmentRefusedException;
use App\Models\EasyParcelBooking;
use App\Models\EasyParcelConnection;
use App\Repositories\EasyParcelBookingRepository;
use App\Repositories\OrderQueueRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;
use Webkul\Product\Repositories\ProductInventoryRepository;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderCommentRepository;
use Webkul\Sales\Repositories\ShipmentRepository;

/**
 * The To ship page's orders: paid orders still waiting to be shipped, oldest first, and the J&T shipment that ships
 * one with its AWB number, typed by hand or generated through EasyParcel or the J&T API. Shipping creates a normal
 * Bagisto shipment, so stock is deducted, and moves a manual-payment order on to Packing, where Packed and then
 * Handover give it to the courier. The customer's e-mail with the tracking number waits for the pickup (PickupEmail).
 */
class ToShipQueue
{
    /**
     * Workflow stages of a paid order that has not been handed to the courier yet.
     */
    public const STAGES = ['confirmed', 'packing', 'ready_to_ship'];

    /**
     * The stage an order moves to once it has its AWB: waiting for an admin to pack it and press Packed.
     */
    public const AWB_STAGE = 'packing';

    /**
     * Seconds an EasyParcel submission is left to finish before Generate may send it again.
     */
    protected const EP_RETRY_AFTER = 120;

    /**
     * Hours a submission may be sent again with its idempotency key; EasyParcel remembers a key for 24 hours.
     */
    protected const EP_KEY_HOURS = 23;

    /**
     * Create the queue.
     */
    public function __construct(
        protected OrderQueueRepository $orderQueueRepository,
        protected ShipmentRepository $shipmentRepository,
        protected ProductInventoryRepository $productInventoryRepository,
        protected OrderCommentRepository $orderCommentRepository,
        protected JntClient $jntClient,
        protected EasyParcelClient $easyParcelClient,
        protected EasyParcelBookingRepository $easyParcelBookingRepository
    ) {}

    /**
     * Whether the order has its AWB: a shipment with a tracking number, or an AWB picture an admin uploaded.
     */
    public function hasAwb($order): bool
    {
        return (bool) $order->workflow_awb_path || $order->shipments->contains(fn ($shipment) => filled(trim((string) $shipment->track_number)));
    }

    /**
     * Where to print the AWB of an order that has one: the courier's own label from EasyParcel, the AWB picture an admin
     * uploaded, or else the store's plain shipping label.
     */
    public function awbUrl($order): string
    {
        return $this->easyParcelBookingRepository->forOrder($order->id)?->label_url
            ?: ($order->workflow_awb_path
                ? route('admin.sales.orders.awb.print', $order->id)
                : route('admin.msp_studio.orders.labels', ['ids' => [$order->id]]));
    }

    /**
     * Which service Generate AWB uses: easyparcel, jnt, or null when AWBs are only typed by hand.
     */
    public function generator(): ?string
    {
        return match (true) {
            $this->easyParcelClient->enabled() => 'easyparcel',
            $this->jntClient->enabled() => 'jnt',
            default => null,
        };
    }

    /**
     * Get an AWB for an order from the service that is set up, EasyParcel or the J&T API, and ship it with it. An
     * automatic booking, made when a phone payment confirmed the order, says so in the order's history.
     */
    public function generate(int $orderId, bool $automatic = false): string
    {
        return match ($this->generator()) {
            'easyparcel' => $this->shipWithEasyParcel($orderId, $automatic ? 'history-note-ep-auto' : 'history-note-ep'),
            'jnt' => $this->shipWithJnt($orderId, $automatic ? 'history-note-auto' : 'history-note'),
            default => throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.api-off')),
        };
    }

    /**
     * The latest EasyParcel bookings, for their labels.
     */
    public function easyParcelBookings(int $limit): Collection
    {
        return $this->easyParcelBookingRepository->recent($limit);
    }

    /**
     * The connected EasyParcel account, if any.
     */
    public function easyParcelConnection(): ?EasyParcelConnection
    {
        return $this->easyParcelClient->connection();
    }

    /**
     * One page of the orders still waiting for an AWB, oldest first.
     */
    public function orders(int $perPage): LengthAwarePaginator
    {
        return $this->orderQueueRepository->resetScope()
            ->with(['items', 'addresses', 'payment'])
            ->scopeQuery(fn ($query) => $this->orderQueueRepository->constrainQueue($query, 'to_ship')
                ->whereDoesntHave('shipments')
                ->orderBy('orders.created_at')
                ->orderBy('orders.id'))
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Give an order its AWB, typed by hand or issued by J&T or EasyParcel, and give back its order number. The order then
     * waits in To ship for an admin to pack it and press Packed, and then for the courier and Mark shipped. The carrier is
     * J&T unless another one is named.
     */
    public function shipWithAwb(int $orderId, string $awb, string $noteKey = 'history-note', ?string $carrier = null): string
    {
        return DB::transaction(function () use ($orderId, $awb, $noteKey, $carrier) {
            $order = $this->lockedOrder($orderId);

            $plan = $this->plan($order);

            if ($this->shipmentRepository->findOneByField('track_number', $awb)) {
                throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.awb-used', ['order' => $order->increment_id, 'awb' => $awb]));
            }

            $this->shipmentRepository->create([
                'order_id' => $order->id,
                'shipment' => [
                    'carrier_title' => $carrier ?: config('manpleasure-jnt.carrier_title', 'J&T Express'),
                    'track_number' => $awb,
                    'source' => $plan['source'],
                    'items' => $plan['items'],
                ],
            ]);

            if (OrderWorkflow::supports($order) && ($from = OrderWorkflow::current($order)) !== self::AWB_STAGE) {
                $this->orderQueueRepository->update(['workflow_status' => self::AWB_STAGE], $order->id);

                $this->orderCommentRepository->create([
                    'order_id' => $order->id,
                    'comment' => trans('admin::order-status.history-entry', [
                        'from' => trans('admin::order-status.'.$from),
                        'to' => trans('admin::order-status.'.self::AWB_STAGE),
                    ]).' — '.trans('admin::seller-workspace.to-ship.'.$noteKey, ['awb' => $awb]),
                    'customer_notified' => false,
                ]);
            }

            return (string) $order->increment_id;
        });
    }

    /**
     * Ask J&T for an AWB and ship the order with it, checking first that it can be shipped so J&T never issues an AWB
     * for an order that is then refused.
     */
    public function shipWithJnt(int $orderId, string $noteKey = 'history-note'): string
    {
        $order = $this->orderQueueRepository->resetScope()->with(['payment', 'items', 'addresses', 'channel.inventory_sources'])->findOrFail($orderId);

        $this->plan($order);

        $awb = $this->jntClient->createOrder($order);

        try {
            return $this->shipWithAwb($order->id, $awb, $noteKey);
        } catch (Throwable $exception) {
            report($exception);

            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.awb-orphan', [
                'order' => $order->increment_id,
                'awb' => $awb,
            ]), 0, $exception);
        }
    }

    /**
     * The kind of EasyParcel account parcels are booked with, refused when none is connected or when it is a sandbox
     * account on the live store.
     */
    public function easyParcelEnvironment(): string
    {
        $environment = $this->easyParcelClient->environment();

        if (! $environment) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-not-connected'));
        }

        if ($environment !== 'live' && app()->isProduction()) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-sandbox-live'));
        }

        return $environment;
    }

    /**
     * Refuse with the reason when the order cannot be shipped now.
     */
    public function ensureShippable(int $orderId): void
    {
        $this->plan($this->orderQueueRepository->resetScope()->with(['payment', 'items', 'addresses', 'channel.inventory_sources'])->findOrFail($orderId));
    }

    /**
     * Book and ship an order through EasyParcel. EasyParcel charges its wallet when the parcel is submitted, so a
     * booking is never submitted twice: a submission whose answer was lost is sent again with the same body and
     * idempotency key, and a booking still waiting for its AWB only asks for the AWB. A sandbox account is refused on
     * the live store, where its fake AWB numbers would be e-mailed to customers.
     */
    public function shipWithEasyParcel(int $orderId, string $noteKey = 'history-note-ep'): string
    {
        $order = $this->orderQueueRepository->resetScope()->with(['payment', 'items', 'addresses', 'channel.inventory_sources'])->findOrFail($orderId);

        $environment = $this->easyParcelEnvironment();

        $this->plan($order);

        $booking = $this->easyParcelBookingRepository->forOrder($order->id);

        if ($booking && $booking->status !== EasyParcelBooking::SHIPPED && $booking->mode !== $environment) {
            if ($booking->mode === 'live') {
                throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-other-account', ['order' => $order->increment_id]));
            }

            $this->easyParcelBookingRepository->delete($booking->id);

            $booking = null;
        }

        $booking = match (true) {
            ! $booking => $this->bookEasyParcel($order, $environment),
            $booking->status === EasyParcelBooking::SUBMITTING => $this->resubmitEasyParcel($order, $booking, $environment),
            default => $booking,
        };

        if (! $booking->awb) {
            $booking = $this->awbFromEasyParcel($order, $booking);
        }

        try {
            $incrementId = $this->shipWithAwb($order->id, $booking->awb, $noteKey);
        } catch (Throwable $exception) {
            report($exception);

            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-awb-orphan', [
                'order' => $order->increment_id,
                'awb' => $booking->awb,
                'reason' => $exception instanceof ShipmentRefusedException ? $exception->getMessage() : trans('admin::seller-workspace.to-ship.errors.see-log'),
            ]), 0, $exception);
        }

        $this->easyParcelBookingRepository->update(['status' => EasyParcelBooking::SHIPPED], $booking->id);

        return $incrementId;
    }

    /**
     * Quote the order's parcel, check the wallet covers it, remember the exact submission and submit it. A placeholder
     * row is written first, so a second Generate for the same order at the same time is refused instead of booking
     * twice.
     */
    protected function bookEasyParcel(OrderContract $order, string $environment): EasyParcelBooking
    {
        try {
            $booking = $this->easyParcelBookingRepository->create([
                'order_id' => $order->id,
                'mode' => $environment,
                'status' => EasyParcelBooking::SUBMITTING,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-in-progress', ['order' => $order->increment_id]));
        }

        try {
            $quote = $this->easyParcelClient->quote($order);

            $balance = $this->easyParcelClient->balance($order);

            if ($balance < $quote['price']) {
                throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-no-credit', [
                    'order' => $order->increment_id,
                    'price' => core()->formatBasePrice($quote['price']),
                    'balance' => core()->formatBasePrice($balance),
                ]));
            }

            $booking = $this->easyParcelBookingRepository->update([
                'service_id' => $quote['service_id'],
                'courier' => $quote['courier'],
                'price' => $quote['price'],
                'request_body' => $this->easyParcelClient->payload($order, $quote),
            ], $booking->id);
        } catch (Throwable $exception) {
            $this->easyParcelBookingRepository->delete($booking->id);

            throw $exception;
        }

        return $this->submitEasyParcel($order, $booking);
    }

    /**
     * Send a submission again whose answer was lost, once the first attempt has had time to finish. A placeholder that
     * never got as far as EasyParcel is dropped and booked afresh; one older than EasyParcel remembers its idempotency
     * key is refused, so it can be checked in the EasyParcel account instead of risking a second charge.
     */
    protected function resubmitEasyParcel(OrderContract $order, EasyParcelBooking $booking, string $environment): EasyParcelBooking
    {
        if ($booking->updated_at?->gt(now()->subSeconds(self::EP_RETRY_AFTER))) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-in-progress', ['order' => $order->increment_id]));
        }

        if (! $booking->request_body) {
            $this->easyParcelBookingRepository->delete($booking->id);

            return $this->bookEasyParcel($order, $environment);
        }

        if ($booking->created_at?->lt(now()->subHours(self::EP_KEY_HOURS))) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-submit-stale', [
                'order' => $order->increment_id,
                'reference' => ParcelReference::for($order),
            ]));
        }

        return $this->submitEasyParcel($order, $booking);
    }

    /**
     * Submit the remembered request. Booked: keep EasyParcel's numbers. Rejected: nothing was created, so the booking
     * is dropped. No clear answer: keep the booking, so the next Generate sends the same request with the same key.
     */
    protected function submitEasyParcel(OrderContract $order, EasyParcelBooking $booking): EasyParcelBooking
    {
        $result = $this->easyParcelClient->submit($order, (array) $booking->request_body, 'MSP-'.$booking->mode.'-'.$order->increment_id.'-'.$booking->id);

        if ($result['state'] === 'booked') {
            return $this->easyParcelBookingRepository->update([
                'status' => EasyParcelBooking::PAID,
                'ep_order_no' => $result['order_no'],
                'parcel_no' => $result['shipment_no'],
                'price' => $result['price'] ?: $booking->price,
                'awb' => $result['awb'],
                'label_url' => $result['label_url'],
                'tracking_url' => $result['tracking_url'],
                'message' => null,
                'request_body' => null,
            ], $booking->id);
        }

        if ($result['state'] === 'rejected') {
            $this->easyParcelBookingRepository->delete($booking->id);

            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.easyparcel', [
                'order' => $order->increment_id,
                'message' => mb_substr($result['message'], 0, 200),
            ]));
        }

        $this->easyParcelBookingRepository->noteAttempt($booking->id, mb_substr($result['message'], 0, 255) ?: null);

        throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-submit-unknown', [
            'order' => $order->increment_id,
            'minutes' => (int) ceil(self::EP_RETRY_AFTER / 60),
        ]));
    }

    /**
     * Ask EasyParcel for the AWB of a paid booking, or refuse until it is issued.
     */
    protected function awbFromEasyParcel(OrderContract $order, EasyParcelBooking $booking): EasyParcelBooking
    {
        $details = $this->easyParcelClient->details($order, (string) $booking->parcel_no);

        if (! $details['awb']) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.ep-awb-pending', [
                'order' => $order->increment_id,
                'booking' => $booking->parcel_no,
            ]));
        }

        return $this->easyParcelBookingRepository->update([
            'awb' => $details['awb'],
            'label_url' => $details['label_url'] ?: $booking->label_url,
            'tracking_url' => $details['tracking_url'] ?: $booking->tracking_url,
        ], $booking->id);
    }

    /**
     * The order, locked while it is shipped.
     */
    protected function lockedOrder(int $orderId): OrderContract
    {
        return $this->orderQueueRepository->resetScope()
            ->scopeQuery(fn ($query) => $query->lockForUpdate())
            ->with(['payment', 'items', 'shipments', 'addresses', 'channel.inventory_sources'])
            ->findOrFail($orderId);
    }

    /**
     * The inventory source and the quantity of every item still to ship, or a refusal the admin can read.
     *
     * @return array{source: int, items: array<int, array<int, int>>}
     */
    protected function plan(OrderContract $order): array
    {
        if (! $this->paidAndWaiting($order)) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.not-paid', ['order' => $order->increment_id]));
        }

        if (! $order->canShip()) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.cannot-ship', ['order' => $order->increment_id]));
        }

        if (! $order->shipping_address) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.no-address', ['order' => $order->increment_id]));
        }

        $source = $order->channel?->inventory_sources->first();

        if (! $source) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.no-source', ['order' => $order->increment_id]));
        }

        $items = [];

        foreach ($order->items as $item) {
            $qty = (int) $item->qty_to_ship;

            if ($qty <= 0) {
                continue;
            }

            if (! $this->inStock($item, (int) $source->id, $qty)) {
                throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.no-stock', ['order' => $order->increment_id, 'sku' => $item->sku]));
            }

            $items[$item->id] = [$source->id => $qty];
        }

        if (! $items) {
            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.cannot-ship', ['order' => $order->increment_id]));
        }

        return ['source' => (int) $source->id, 'items' => $items];
    }

    /**
     * Whether the order is paid and has not been handed to the courier, as the To ship queue counts it.
     */
    protected function paidAndWaiting(OrderContract $order): bool
    {
        if (in_array($order->status, [Order::STATUS_CANCELED, Order::STATUS_CLOSED, Order::STATUS_FRAUD], true)) {
            return false;
        }

        if (OrderWorkflow::supports($order)) {
            return in_array(OrderWorkflow::current($order), self::STAGES, true);
        }

        return $order->status === Order::STATUS_PROCESSING;
    }

    /**
     * Whether the inventory source holds enough stock for the item, by the same rule as Bagisto's shipment form.
     */
    protected function inStock($item, int $sourceId, int $qty): bool
    {
        if (! $item->getTypeInstance()->isComposite()) {
            return $this->available($item->product_id, $sourceId) >= $qty;
        }

        foreach ($item->children as $child) {
            if (! $child->qty_ordered) {
                continue;
            }

            $childQty = ($child->qty_ordered / $item->qty_ordered) * $qty;

            if ($child->qty_to_ship < $childQty || $this->available($child->product_id, $sourceId) < $childQty) {
                return false;
            }
        }

        return true;
    }

    /**
     * Stock of a product in an inventory source.
     */
    protected function available(?int $productId, int $sourceId): int
    {
        if (! $productId) {
            return 0;
        }

        return (int) $this->productInventoryRepository
            ->findWhere(['product_id' => $productId, 'inventory_source_id' => $sourceId])
            ->sum('qty');
    }
}
