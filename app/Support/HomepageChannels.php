<?php

namespace App\Support;

use Webkul\Product\Contracts\Product;
use Webkul\Product\Repositories\ProductRepository;

/**
 * The homepage "Shop by channel" cards: New arrivals, Featured picks, On sale and Hot products. Every card, its
 * title and its pictures, opens its own collection page, which lists the products carrying that collection's internal
 * tag. Featured picks pictures the product chosen in the admin configuration, or products tagged Featured picks when
 * none is chosen or the chosen product cannot be shown.
 */
class HomepageChannels
{
    /**
     * The configuration field holding the Featured picks product's URL key, SKU or page link.
     */
    public const FEATURED_PRODUCT = 'general.content.manpleasure_home.featured_product';

    /**
     * Create a new instance.
     */
    public function __construct(protected ProductRepository $productRepository) {}

    /**
     * The four cards, each with the collection page it opens and the product-list filter for its pictures; the
     * Featured picks card carries the chosen product as its picture instead of a filter.
     *
     * @return array<int, array{key: string, tall: bool, title: string, subtitle: string, url: string, params: array, product?: array}>
     */
    public function cards(): array
    {
        $featured = $this->featuredProduct();

        return [
            $this->collection('new', 'new', ['new' => 1]),
            $featured
                ? [
                    'key' => 'featured',
                    'tall' => true,
                    'title' => trans('manpleasure.market.featured-title'),
                    'subtitle' => trans('manpleasure.market.featured-subtitle'),
                    'url' => route('shop.search.index', ['featured' => 1]),
                    'params' => [],
                    'product' => [
                        'id' => $featured->id,
                        'name' => $featured->name,
                        'url_key' => $featured->url_key,
                        'base_image' => product_image()->getProductBaseImage($featured),
                    ],
                ]
                : $this->collection('featured', 'featured', ['featured' => 1]),
            $this->collection('sale', 'sale', ['on_sale' => 1]),
            $this->collection('hot', 'hot', ['best_sellers' => 1]),
        ];
    }

    /**
     * The product chosen for Featured picks when it exists, is enabled, shown on its own and sold in this channel.
     */
    public function featuredProduct(): ?Product
    {
        $value = trim((string) core()->getConfigData(self::FEATURED_PRODUCT));

        if ($value === '') {
            return null;
        }

        if (str_contains($value, '/')) {
            $value = basename((string) parse_url($value, PHP_URL_PATH));
        }

        $product = $this->productRepository->findBySlug($value)
            ?? $this->productRepository->findOneByField('sku', $value);

        if (
            ! $product
            || ! $product->url_key
            || ! $product->status
            || ! $product->visible_individually
            || ! $product->channels->contains('id', core()->getCurrentChannel()->id)
        ) {
            return null;
        }

        return $product;
    }

    /**
     * A card that opens a collection page, the catalog listing filtered by the given parameters.
     */
    protected function collection(string $key, string $label, array $params): array
    {
        return [
            'key' => $key,
            'tall' => true,
            'title' => trans("manpleasure.market.{$label}-title"),
            'subtitle' => trans("manpleasure.market.{$label}-subtitle"),
            'url' => route('shop.search.index', $params),
            'params' => $params,
        ];
    }
}
