<?php

namespace MSP\AdminTheme\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Webkul\Core\Rules\Decimal;
use Webkul\Inventory\Repositories\InventorySourceRepository;
use Webkul\Product\Repositories\ProductInventoryRepository;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Saves the price or stock typed straight into a row of the studio product list, touching no other field, and logs
 * who changed what from and to.
 */
class ProductQuickEditController extends Controller
{
    /**
     * Product types whose own price and stock the list may change.
     */
    public const EDITABLE_TYPES = ['simple', 'virtual'];

    /**
     * Create the controller.
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected ProductInventoryRepository $productInventoryRepository,
        protected InventorySourceRepository $inventorySourceRepository
    ) {}

    /**
     * Save a new price. A sale price must stay below it, so a price at or under the sale price is refused.
     */
    public function price(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['price' => ['required', new Decimal, 'numeric', 'gt:0', 'max:99999999']]);

        $product = $this->editable($id);

        $old = (float) $product->price;
        $new = round((float) $data['price'], 2);

        if ($product->special_price !== null && (float) $product->special_price > 0 && (float) $product->special_price >= $new) {
            return new JsonResponse(['message' => trans('msp-admin-theme::app.products.errors.below-sale', ['sale' => number_format((float) $product->special_price, 2)])], 422);
        }

        DB::transaction(function () use ($id, $new): void {
            Event::dispatch('catalog.product.update.before', $id);

            $updated = $this->productRepository->update([
                'price' => $new,
                'channel' => core()->getDefaultChannelCode(),
                'locale' => core()->getDefaultLocaleCodeFromDefaultChannel(),
            ], $id, ['price']);

            Event::dispatch('catalog.product.update.after', $updated);
        });

        $this->log($product, 'price', number_format($old, 2, '.', ''), number_format($new, 2, '.', ''));

        return new JsonResponse(['message' => trans('msp-admin-theme::app.products.saved'), 'value' => number_format($new, 2, '.', '')]);
    }

    /**
     * Save a new stock count. Only a store with one active warehouse can set it from the list.
     */
    public function stock(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['stock' => ['required', 'integer', 'min:0', 'max:2147483647']]);

        $product = $this->editable($id);

        $sources = $this->inventorySourceRepository->findWhere(['status' => 1]);

        if ($sources->count() !== 1) {
            return new JsonResponse(['message' => trans('msp-admin-theme::app.products.errors.many-warehouses')], 422);
        }

        $source = $sources->first();
        $old = (int) $product->inventories()->where('inventory_source_id', $source->id)->sum('qty');
        $new = (int) $data['stock'];

        DB::transaction(function () use ($product, $id, $source, $new): void {
            Event::dispatch('catalog.product.update.before', $id);

            $this->productInventoryRepository->saveInventories(['inventories' => [$source->id => $new]], $product);

            Event::dispatch('catalog.product.update.after', $product);
        });

        $this->log($product, 'stock', (string) $old, (string) $new);

        return new JsonResponse(['message' => trans('msp-admin-theme::app.products.saved'), 'value' => $new]);
    }

    /**
     * Find a product the list may edit, or refuse it.
     */
    protected function editable(int $id)
    {
        $product = $this->productRepository->findOrFail($id);

        abort_unless(in_array($product->type, self::EDITABLE_TYPES, true), 422, trans('msp-admin-theme::app.products.errors.not-simple'));

        return $product;
    }

    /**
     * Record who changed which field of which product, from and to.
     */
    protected function log($product, string $field, string $from, string $to): void
    {
        $admin = auth()->guard('admin')->user();

        Log::info('Product quick edit', [
            'product_id' => $product->id,
            'sku' => $product->sku,
            'field' => $field,
            'from' => $from,
            'to' => $to,
            'admin_id' => $admin?->id,
        ]);
    }
}
