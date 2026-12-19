<?php

namespace App\Support;

use App\Repositories\ProductOrderedInventoryRepository;
use Illuminate\Support\Facades\Event;
use Webkul\Product\Repositories\ProductInventoryRepository;
use Webkul\Sales\Contracts\Shipment;
use Webkul\Sales\Repositories\OrderItemRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\ShipmentRepository;

/**
 * Undo a shipment whose parcel was cancelled before the courier collected it: the stock goes back to the inventory
 * source it left and is held for the order again, the items are no longer shipped, and the shipment is removed, so
 * the order can be shipped again. It is the exact reverse of Bagisto's ShipmentRepository::create(). The caller runs
 * it inside a transaction with the order locked.
 */
class ShipmentReversal
{
    /**
     * Create the reversal.
     */
    public function __construct(
        protected ShipmentRepository $shipmentRepository,
        protected OrderItemRepository $orderItemRepository,
        protected OrderRepository $orderRepository,
        protected ProductInventoryRepository $productInventoryRepository,
        protected ProductOrderedInventoryRepository $productOrderedInventoryRepository
    ) {}

    /**
     * Undo the shipment and work out the order's status again.
     */
    public function reverse(Shipment $shipment): void
    {
        $shipment->loadMissing(['items.order_item.children.product', 'items.order_item.product', 'order.channel']);

        $channelId = (int) $shipment->order->channel_id;

        foreach ($shipment->items as $shipmentItem) {
            $orderItem = $shipmentItem->order_item;

            if (! $orderItem) {
                continue;
            }

            $qty = (float) $shipmentItem->qty;

            if ($orderItem->getTypeInstance()->isComposite()) {
                foreach ($orderItem->children as $child) {
                    $childQty = $child->qty_ordered ? ($child->qty_ordered / $orderItem->qty_ordered) * $qty : $qty;

                    $this->restock($child->product, (int) $shipment->inventory_source_id, $channelId, $childQty);

                    $this->orderItemRepository->update(['qty_shipped' => max(0, $child->qty_shipped - $childQty)], $child->id);
                }
            } else {
                $this->restock($orderItem->product, (int) $shipment->inventory_source_id, $channelId, $qty);
            }

            $this->orderItemRepository->update(['qty_shipped' => max(0, $orderItem->qty_shipped - $qty)], $orderItem->id);
        }

        $order = $shipment->order;

        $this->shipmentRepository->delete($shipment->id);

        $this->orderRepository->updateOrderStatus($order->fresh());
    }

    /**
     * Put the quantity back into the inventory source and hold it for the order again, for a product whose stock is
     * managed.
     */
    protected function restock($product, int $sourceId, int $channelId, float $qty): void
    {
        if (! $product || ! $product->manage_stock || $qty <= 0) {
            return;
        }

        $this->productOrderedInventoryRepository->holdBack((int) $product->id, $channelId, $qty);

        $inventory = $this->productInventoryRepository->findOneWhere([
            'product_id' => $product->id,
            'inventory_source_id' => $sourceId,
            'vendor_id' => 0,
        ]);

        if ($inventory) {
            $this->productInventoryRepository->update(['qty' => $inventory->qty + $qty], $inventory->id);
        }

        Event::dispatch('catalog.product.update.after', $product);
    }
}
