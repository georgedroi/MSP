<?php

namespace App\Support;

use App\Exceptions\ShipmentRefusedException;
use App\Repositories\OrderQueueRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Webkul\Product\Repositories\ProductInventoryRepository;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderCommentRepository;
use Webkul\Sales\Repositories\ShipmentRepository;

/**
 * The To ship page's orders: paid orders still waiting to be shipped, oldest first, and the J&T shipment that ships
 * one with its AWB number. Shipping creates a normal Bagisto shipment, so stock is deducted and the customer gets
 * the shipping e-mail with the tracking number, and moves a manual-payment order on to Handed over to courier.
 */
class ToShipQueue
{
    /**
     * Workflow stages of a paid order that has not been handed to the courier yet.
     */
    public const STAGES = ['confirmed', 'packing', 'ready_to_ship'];

    /**
     * Create the queue.
     */
    public function __construct(
        protected OrderQueueRepository $orderQueueRepository,
        protected ShipmentRepository $shipmentRepository,
        protected ProductInventoryRepository $productInventoryRepository,
        protected OrderCommentRepository $orderCommentRepository,
        protected JntClient $jntClient
    ) {}

    /**
     * One page of the orders waiting to be shipped, oldest first.
     */
    public function orders(int $perPage): LengthAwarePaginator
    {
        return $this->orderQueueRepository->resetScope()
            ->with(['items', 'addresses', 'payment'])
            ->scopeQuery(fn ($query) => $this->orderQueueRepository->constrainQueue($query, 'to_ship')
                ->orderBy('orders.created_at')
                ->orderBy('orders.id'))
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Ship an order with the J&T AWB typed by hand and give back its order number.
     */
    public function shipWithAwb(int $orderId, string $awb): string
    {
        return DB::transaction(function () use ($orderId, $awb) {
            $order = $this->lockedOrder($orderId);

            $plan = $this->plan($order);

            if ($this->shipmentRepository->findOneByField('track_number', $awb)) {
                throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.awb-used', ['order' => $order->increment_id, 'awb' => $awb]));
            }

            $this->shipmentRepository->create([
                'order_id' => $order->id,
                'shipment' => [
                    'carrier_title' => config('manpleasure-jnt.carrier_title', 'J&T Express'),
                    'track_number' => $awb,
                    'source' => $plan['source'],
                    'items' => $plan['items'],
                ],
            ]);

            if (OrderWorkflow::supports($order)) {
                $from = OrderWorkflow::current($order);

                $this->orderQueueRepository->update(['workflow_status' => 'handed_to_courier'], $order->id);

                $this->orderCommentRepository->create([
                    'order_id' => $order->id,
                    'comment' => trans('admin::order-status.history-entry', [
                        'from' => trans('admin::order-status.'.$from),
                        'to' => trans('admin::order-status.handed_to_courier'),
                    ]).' — '.trans('admin::seller-workspace.to-ship.history-note', ['awb' => $awb]),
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
    public function shipWithJnt(int $orderId): string
    {
        $order = $this->orderQueueRepository->resetScope()->with(['payment', 'items', 'addresses', 'channel.inventory_sources'])->findOrFail($orderId);

        $this->plan($order);

        $awb = $this->jntClient->createOrder($order);

        try {
            return $this->shipWithAwb($order->id, $awb);
        } catch (\Throwable $exception) {
            report($exception);

            throw new ShipmentRefusedException(trans('admin::seller-workspace.to-ship.errors.awb-orphan', [
                'order' => $order->increment_id,
                'awb' => $awb,
            ]), 0, $exception);
        }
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
