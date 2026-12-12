<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\ProductPricingRequest;
use App\Repositories\ProductPriceHistoryRepository;
use App\Support\ProductCurrency;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Webkul\Product\Facades\ProductImage;
use Webkul\Product\Repositories\ProductInventoryRepository;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Shows and saves one product's price, discount price with its dates and cost for the price window of the product
 * lists, with the product's recent price history.
 */
class ProductPricingController
{
    /**
     * Product types whose price is stored on the product itself, so it can be edited from the list.
     */
    protected const PRICED_TYPES = ['simple', 'virtual'];

    /**
     * How many recent price points the window lists.
     */
    protected const HISTORY_LIMIT = 20;

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected ProductInventoryRepository $productInventoryRepository,
        protected ProductPriceHistoryRepository $productPriceHistoryRepository
    ) {}

    /**
     * Give the pricing of one product, with what the pricing window shows beside it and its recent price history.
     */
    public function show(int $id): JsonResponse
    {
        $product = $this->productRepository->findOrFail($id);

        if (! in_array($product->type, self::PRICED_TYPES, true)) {
            return new JsonResponse(['message' => trans('admin::product-pricing.not-simple')], 422);
        }

        return new JsonResponse(['data' => $this->summary($product)]);
    }

    /**
     * Save the price, special price with its dates and cost, touching no other field of the product.
     */
    public function update(ProductPricingRequest $request, int $id): JsonResponse
    {
        $product = $this->productRepository->findOrFail($id);

        if (! in_array($product->type, self::PRICED_TYPES, true)) {
            return new JsonResponse(['message' => trans('admin::product-pricing.not-simple')], 422);
        }

        $attributes = ['price', 'special_price', 'special_price_from', 'special_price_to'];

        $data = [
            'price' => $request->input('price'),
            'special_price' => $request->input('special_price') ?? '',
            'special_price_from' => $request->input('special_price_from') ?? '',
            'special_price_to' => $request->input('special_price_to') ?? '',
            'channel' => core()->getDefaultChannelCode(),
            'locale' => core()->getDefaultLocaleCodeFromDefaultChannel(),
        ];

        if ($request->has('cost') && $this->hasCostField($product)) {
            $attributes[] = 'cost';

            $data['cost'] = $request->input('cost') ?? '';
        }

        DB::transaction(function () use ($data, $id, $attributes): void {
            Event::dispatch('catalog.product.update.before', $id);

            $updated = $this->productRepository->update($data, $id, $attributes);

            Event::dispatch('catalog.product.update.after', $updated);
        });

        return new JsonResponse([
            'message' => trans('admin::product-pricing.saved'),
            'data' => $this->summary($this->productRepository->findOrFail($id)),
        ]);
    }

    /**
     * What the pricing window needs to draw itself for a product.
     */
    protected function summary($product): array
    {
        return [
            'id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'image' => ProductImage::getProductBaseImage($product)['small_image_url'] ?? null,
            'stock' => (int) $this->productInventoryRepository->findWhere(['product_id' => $product->id])->sum('qty'),
            'price' => $product->price !== null ? (float) $product->price : null,
            'special_price' => $product->special_price !== null ? (float) $product->special_price : null,
            'special_price_from' => $product->special_price_from,
            'special_price_to' => $product->special_price_to,
            'cost' => $product->cost !== null ? (float) $product->cost : null,
            'has_cost_field' => $this->hasCostField($product),
            'status' => (bool) $product->status,
            'currency' => app(ProductCurrency::class)->symbol(),
            'storefront_url' => $product->url_key ? route('shop.product_or_category.index', $product->url_key) : null,
            'history' => $this->history($product->id),
        ];
    }

    /**
     * The product's recent price points, newest first, worded for the pricing window: from when to when each applied,
     * its price and discount, the units sold meanwhile and who saved it.
     */
    protected function history(int $productId): array
    {
        return array_map(fn (array $entry) => [
            'when' => $this->moment($entry['point']->created_at).' – '.($entry['until'] ? $this->moment($entry['until']) : trans('admin::seller-workspace.editor.history-now')),
            'text' => implode(' · ', array_filter([
                trans('admin::seller-workspace.editor.history-price', ['price' => $this->money($entry['point']->price)]),
                $this->discount($entry['point']),
                trans('admin::seller-workspace.editor.history-sold', ['count' => $entry['sold']]),
            ])),
            'sold' => $entry['sold'],
            'by' => $entry['point']->admin?->name,
            'note' => $entry['point']->source === ProductPriceHistoryRepository::BASELINE ? trans('admin::seller-workspace.editor.history-baseline') : null,
        ], $this->productPriceHistoryRepository->latest($productId, self::HISTORY_LIMIT));
    }

    /**
     * A price point's discount as the window shows it, with its dates when it has any, or null without a discount.
     */
    protected function discount($point): ?string
    {
        if ($point->special_price === null) {
            return null;
        }

        $text = trans('admin::seller-workspace.editor.history-discount', ['price' => $this->money($point->special_price)]);

        if (! $point->special_price_from && ! $point->special_price_to) {
            return $text;
        }

        return $text.' ('.trans('admin::seller-workspace.editor.history-dates', [
            'from' => $point->special_price_from?->translatedFormat('j M Y') ?? '…',
            'to' => $point->special_price_to?->translatedFormat('j M Y') ?? '…',
        ]).')';
    }

    /**
     * A stored price as money, or "none" when it is empty.
     */
    protected function money(mixed $value): string
    {
        return $value === null ? trans('admin::seller-workspace.editor.history-none') : app(ProductCurrency::class)->format((float) $value);
    }

    /**
     * A moment as the window shows it.
     */
    protected function moment(Carbon $moment): string
    {
        return $moment->translatedFormat('j M Y, H:i');
    }

    /**
     * Whether the product's family has the Cost field.
     */
    protected function hasCostField($product): bool
    {
        return $product->attribute_family->custom_attributes->contains('code', 'cost');
    }
}
