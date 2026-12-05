<?php

namespace App\Support;

use Webkul\Product\Contracts\Product;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Shop\Http\Resources\ProductCardResource;

/**
 * The data behind the product detail page's buy panel and its information sections: the badges beside the
 * name, the delivery and dispatch lines set in the admin configuration (Configure > General > Content >
 * Product page), the review summary and the related products listed at the end of the page.
 */
class ProductPage
{
    /**
     * The configuration field holding the delivery line shown in the buy panel.
     */
    public const DELIVERY_NOTE = 'general.content.manpleasure_product.delivery_note';

    /**
     * The configuration field holding the dispatch time line shown under the delivery line.
     */
    public const DISPATCH_NOTE = 'general.content.manpleasure_product.dispatch_note';

    /**
     * The most products listed in the Related products area.
     */
    public const MAX_RELATED = 8;

    /**
     * Create a new instance.
     */
    public function __construct(protected ProductRepository $productRepository) {}

    /**
     * The badges for the product: on sale when its price is discounted, then New and Featured as set on the
     * product in the admin panel.
     *
     * @return array<int, array{key: string, label: string}>
     */
    public function badges(Product $product): array
    {
        $badges = [];

        if ($product->getTypeInstance()->haveDiscount()) {
            $badges[] = ['key' => 'sale', 'label' => trans('manpleasure.product-page.badge-sale')];
        }

        if ($product->new) {
            $badges[] = ['key' => 'new', 'label' => trans('manpleasure.product-page.badge-new')];
        }

        if ($product->featured) {
            $badges[] = ['key' => 'featured', 'label' => trans('manpleasure.product-page.badge-featured')];
        }

        return $badges;
    }

    /**
     * Whether the product has related or up-sell products set in its admin page, so the Recommended section
     * has something to show.
     */
    public function hasRecommendations(Product $product): bool
    {
        return $product->related_products()->exists() || $product->up_sells()->exists();
    }

    /**
     * Other storefront products from the same categories as the product (the channel's root category left
     * out), as product card data for the Related products area at the end of the page.
     *
     * @return array<int, array<string, mixed>>
     */
    public function relatedProducts(Product $product): array
    {
        $channel = core()->getCurrentChannel();

        $categoryIds = $product->categories
            ->pluck('id')
            ->reject(fn ($id) => (int) $id === (int) $channel->root_category_id);

        if ($categoryIds->isEmpty()) {
            return [];
        }

        $products = $this->productRepository
            ->setSearchEngine('database')
            ->getAll([
                'category_id' => $categoryIds->implode(','),
                'channel_id' => $channel->id,
                'status' => 1,
                'visible_individually' => 1,
            ])
            ->getCollection()
            ->reject(fn ($item) => (int) $item->id === (int) $product->id)
            ->take(self::MAX_RELATED)
            ->values();

        return ProductCardResource::collection($products)->resolve();
    }

    /**
     * The delivery line, or the default one when the admin configuration leaves it empty.
     */
    public function deliveryNote(): string
    {
        return $this->text(self::DELIVERY_NOTE) ?: trans('manpleasure.product-page.delivery-default');
    }

    /**
     * The dispatch time line, or the default one when the admin configuration leaves it empty.
     */
    public function dispatchNote(): string
    {
        return $this->text(self::DISPATCH_NOTE) ?: trans('manpleasure.product-page.dispatch-default');
    }

    /**
     * The share of reviews rated four or five stars.
     *
     * @param  array<int, int|float>  $percentageRatings
     */
    public function recommendPercent(array $percentageRatings): int
    {
        return (int) min(100, round(($percentageRatings[5] ?? 0) + ($percentageRatings[4] ?? 0)));
    }

    /**
     * A trimmed configuration text value.
     */
    protected function text(string $field): string
    {
        return trim((string) core()->getConfigData($field));
    }
}
