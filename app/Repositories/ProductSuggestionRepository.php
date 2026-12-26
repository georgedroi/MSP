<?php

namespace App\Repositories;

use Illuminate\Support\Collection;
use Webkul\Product\Repositories\ProductRepository;

/**
 * The product lookups behind the storefront's suggestions: which categories products are in, which products are in
 * categories, and the storefront products for a list of ids, in the order of that list.
 */
class ProductSuggestionRepository extends ProductRepository
{
    /**
     * The categories of each product as [category id => parent category id], keyed by product id; products that do not
     * exist are left out.
     *
     * @param  array<int, int>  $productIds
     * @return array<int, array<int, int>>
     */
    public function categoriesOf(array $productIds): array
    {
        if (! $productIds) {
            return [];
        }

        return $this->model->newQuery()
            ->with('categories')
            ->whereIn('id', $productIds)
            ->get()
            ->mapWithKeys(fn ($product) => [(int) $product->id => $product->categories->mapWithKeys(fn ($category) => [(int) $category->id => (int) $category->parent_id])->all()])
            ->all();
    }

    /**
     * Ids of the products in any of the categories.
     *
     * @param  array<int, int>  $categoryIds
     * @return array<int, int>
     */
    public function idsInCategories(array $categoryIds): array
    {
        if (! $categoryIds) {
            return [];
        }

        return $this->model->newQuery()
            ->whereHas('categories', fn ($query) => $query->whereIn('categories.id', $categoryIds))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * The products a customer can open in the current channel among the ids, in the order of the ids.
     *
     * @param  array<int, int>  $productIds
     */
    public function visible(array $productIds): Collection
    {
        if (! $productIds) {
            return collect();
        }

        $positions = array_flip(array_values($productIds));

        return $this->setSearchEngine('database')
            ->getAll([
                'product_ids' => $productIds,
                'channel_id' => core()->getCurrentChannel()->id,
                'status' => 1,
                'visible_individually' => 1,
                'limit' => count($productIds),
            ])
            ->getCollection()
            ->sortBy(fn ($product) => $positions[$product->id])
            ->values();
    }

    /**
     * Take the limit as given, so one page always holds every product asked for.
     */
    public function getPerPageLimit(array $params): int
    {
        return (int) $params['limit'];
    }
}
