<?php

namespace App\Repositories;

use App\Models\ProductTag;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Webkul\Core\Eloquent\Repository;

/**
 * Internal product tags and the products carrying them. The built-in tags pick the products of the storefront's
 * New arrivals, Featured picks, On sale and Hot products pages; tags the owner adds are for the admin only.
 */
class ProductTagRepository extends Repository
{
    /**
     * Storefront collection filters and the code of the built-in tag that picks each one's products.
     */
    public const COLLECTIONS = [
        'new' => 'new_arrivals',
        'featured' => 'featured',
        'on_sale' => 'on_sale',
        'best_sellers' => 'hot',
    ];

    /**
     * The storefront title of the page each built-in tag picks, by tag code.
     */
    public const PAGE_TITLES = [
        'new_arrivals' => 'manpleasure.market.new-title',
        'featured' => 'manpleasure.market.featured-title',
        'on_sale' => 'manpleasure.market.sale-title',
        'hot' => 'manpleasure.market.hot-title',
    ];

    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return ProductTag::class;
    }

    /**
     * Every tag, built-in tags first in their order, then the others by name, each with its product count.
     */
    public function listed(): Collection
    {
        return $this->model->newQuery()
            ->withCount('products')
            ->orderByRaw('CASE WHEN code IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * The ids of the products carrying the built-in tag with the given code.
     *
     * @return array<int, int>
     */
    public function productIds(string $code): array
    {
        return DB::table('product_tag_products')
            ->join('product_tags', 'product_tags.id', '=', 'product_tag_products.product_tag_id')
            ->where('product_tags.code', $code)
            ->pluck('product_tag_products.product_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * The products for a storefront listing filtered by the given collection parameters, or null when none is given.
     * A product must carry the tag of every collection asked for.
     *
     * @return array<int, int>|null
     */
    public function collectionProductIds(array $params): ?array
    {
        $ids = null;

        foreach (self::COLLECTIONS as $param => $code) {
            if (empty($params[$param])) {
                continue;
            }

            $tagged = $this->productIds($code);

            $ids = $ids === null ? $tagged : array_values(array_intersect($ids, $tagged));
        }

        return $ids;
    }

    /**
     * The ids of the tags a product carries.
     *
     * @return array<int, int>
     */
    public function productTagIds(int $productId): array
    {
        return DB::table('product_tag_products')
            ->where('product_id', $productId)
            ->orderBy('product_tag_id')
            ->pluck('product_tag_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Replace the tags a product carries with the given ones.
     */
    public function syncProduct(int $productId, array $tagIds): void
    {
        DB::transaction(function () use ($productId, $tagIds): void {
            DB::table('product_tag_products')->where('product_id', $productId)->delete();

            DB::table('product_tag_products')->insert(array_map(fn (int $tagId) => [
                'product_id' => $productId,
                'product_tag_id' => $tagId,
            ], array_values(array_unique(array_map('intval', $tagIds)))));
        });
    }

    /**
     * Delete a tag the owner added; built-in tags are kept and false is given back.
     */
    public function remove(int $id): bool
    {
        $tag = $this->findOrFail($id);

        if ($tag->code !== null) {
            return false;
        }

        return (bool) $tag->delete();
    }
}
