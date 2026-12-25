<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Contracts\Shipment as ShipmentContract;
use Webkul\Sales\Repositories\OrderCommentRepository;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * Moves an order on by itself as EasyParcel's tracking reports its parcels: handed over, in transit, delivered. It
 * only ever moves an order forward, and an order with several parcels waits for the slowest one.
 */
class DeliveryStage
{
    /**
     * The stages tracking can move an order through, in order. A parcel can be collected before staff pressed Packed.
     */
    protected const ORDER = [
        'confirmed' => 0,
        'packing' => 1,
        'ready_to_ship' => 2,
        'handed_to_courier' => 3,
        'in_transit' => 4,
        'out_for_delivery' => 5,
        'failed_to_deliver' => 5,
        'delivered' => 6,
    ];

    /**
     * Create the mover.
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected OrderCommentRepository $orderCommentRepository
    ) {}

    /**
     * Move the order to the stage its parcels have reached, given each reported AWB's stage. Gives back whether it moved.
     *
     * @param  array<string, string>  $stages
     */
    public function advance(int $orderId, array $stages): bool
    {
        return DB::transaction(function () use ($orderId, $stages) {
            $order = $this->orderRepository->scopeQuery(fn ($query) => $query->lockForUpdate())
                ->with(['payment', 'shipments', 'items'])
                ->findOrFail($orderId);
            $current = OrderWorkflow::current($order);
            $reached = $this->reached($order, $stages);

            if (! $reached || ! OrderWorkflow::supports($order) || ! isset(self::ORDER[$current]) || self::ORDER[$reached] <= self::ORDER[$current]) {
                return false;
            }

            $this->orderRepository->update(['workflow_status' => $reached], $order->id);
            $this->orderCommentRepository->create([
                'order_id' => $order->id,
                'comment' => trans('admin::order-status.history-tracking', [
                    'from' => trans('admin::order-status.'.$current),
                    'to' => trans('admin::order-status.'.$reached),
                ]),
                'customer_notified' => false,
            ]);

            return true;
        });
    }

    /**
     * The stage every parcel of the order has reached, or null while items are unshipped or a parcel is not reported.
     */
    protected function reached(OrderContract $order, array $stages): ?string
    {
        if ($order->canShip() || $order->shipments->isEmpty()) {
            return null;
        }

        $reached = $order->shipments->map(fn (ShipmentContract $shipment) => $stages[strtoupper(trim((string) $shipment->track_number))] ?? null);

        return $reached->contains(null) ? null : $reached->sortBy(fn (string $stage) => self::ORDER[$stage])->first();
    }
}
