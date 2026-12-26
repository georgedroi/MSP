<?php

namespace App\Support;

use App\Repositories\ProductSuggestionRepository;
use Illuminate\Support\Collection;
use Webkul\Product\Contracts\Product;
use Webkul\Shop\Http\Resources\ProductCardResource;

/**
 * Chooses the products suggested on the storefront. The products a visitor looked at are sent by their own browser
 * with each request and are used for that answer only; they are never stored.
 */
class ProductSuggestions
{
    /**
     * The configuration switch for remembering viewed products and counting product views; off until the owner has
     * updated the privacy policy.
     */
    public const SWITCH = 'general.content.manpleasure_product.browsing_suggestions';

    /**
     * The most products in one suggestion row.
     */
    public const LIMIT = 8;

    /**
     * The most places on a product page given to what the visitor looked at before, so the row stays about the product.
     */
    public const INTEREST_LIMIT = 4;

    /**
     * The most products in the Recently viewed row, two rows on a phone.
     */
    public const VIEWED_LIMIT = 4;

    /**
     * The most viewed products a browser remembers and sends.
     */
    public const HISTORY_LIMIT = 20;

    /**
     * The days a browser remembers a viewed product.
     */
    public const HISTORY_DAYS = 30;

    /**
     * Create the chooser.
     */
    public function __construct(protected ProductSuggestionRepository $productSuggestionRepository) {}

    /**
     * Whether viewed products may be remembered in the browser and counted.
     */
    public function historyEnabled(): bool
    {
        return (bool) core()->getConfigData(self::SWITCH);
    }

    /**
     * "You may also like" for a product: the related and up-sell products set in the admin, then products from the other
     * categories the visitor looked at, then the same sub-category, then the same main category. Sold-out products are left out
     * and, apart from the ones set in the admin, the order changes every day.
     *
     * @param  array<int, int>  $viewedIds
     * @return array<int, array<string, mixed>>
     */
    public function forProduct(Product $product, array $viewedIds = []): array
    {
        $productId = (int) $product->id;
        $rootId = (int) core()->getCurrentChannel()->root_category_id;
        $categories = $product->categories
            ->mapWithKeys(fn ($category) => [(int) $category->id => (int) $category->parent_id])
            ->except($rootId);

        [$main, $sub] = $categories->partition(fn (int $parentId) => $parentId === $rootId);

        $chosen = $this->fill([
            [$product->related_products->concat($product->up_sells)->pluck('id')->map(fn ($id) => (int) $id)->all(), self::LIMIT],
            [$this->interestIds($viewedIds, $categories->keys()->all()), self::INTEREST_LIMIT],
            [$this->shuffledToday($this->productSuggestionRepository->idsInCategories($sub->keys()->all())), self::LIMIT],
            [$this->shuffledToday($this->productSuggestionRepository->idsInCategories($main->keys()->all())), self::LIMIT],
        ], [$productId]);

        return $this->cards($chosen);
    }

    /**
     * "Picked for you" for a visitor: products like the ones they looked at, without those themselves.
     *
     * @param  array<int, int>  $viewedIds
     * @return array<int, array<string, mixed>>
     */
    public function forVisitor(array $viewedIds): array
    {
        return $this->cards($this->fill([[$this->interestIds($viewedIds), self::LIMIT]]));
    }

    /**
     * The viewed products a customer can still open, latest first as the browser sent them.
     *
     * @param  array<int, int>  $viewedIds
     * @return array<int, array<string, mixed>>
     */
    public function viewed(array $viewedIds, ?int $exceptId = null): array
    {
        return $this->cards($this->productSuggestionRepository->visible(array_values(array_diff($viewedIds, [$exceptId])))->take(self::VIEWED_LIMIT));
    }

    /**
     * Ids of products in the categories the visitor looked at, the categories looked at most first. A viewed product
     * counts for its sub-categories, or for its main category when it has none. Categories already shown for another
     * reason can be left out.
     *
     * @param  array<int, int>  $viewedIds
     * @param  array<int, int>  $exceptCategoryIds
     * @return array<int, int>
     */
    protected function interestIds(array $viewedIds, array $exceptCategoryIds = []): array
    {
        $rootId = (int) core()->getCurrentChannel()->root_category_id;
        $scores = [];

        foreach ($this->productSuggestionRepository->categoriesOf($viewedIds) as $categories) {
            $categories = collect($categories)->except($rootId);
            $sub = $categories->reject(fn (int $parentId) => $parentId === $rootId);

            foreach (($sub->isNotEmpty() ? $sub : $categories)->keys() as $categoryId) {
                $scores[$categoryId] = ($scores[$categoryId] ?? 0) + 1;
            }
        }

        arsort($scores);

        return collect($scores)->except($exceptCategoryIds)->keys()
            ->flatMap(fn (int $categoryId) => $this->shuffledToday($this->productSuggestionRepository->idsInCategories([$categoryId])))
            ->unique()
            ->diff($viewedIds)
            ->values()
            ->all();
    }

    /**
     * Take products a customer can buy now from each list in turn, up to that list's own limit and the row's limit.
     *
     * @param  array<int, array{0: array<int, int>, 1: int}>  $lists
     * @param  array<int, int>  $exceptIds
     */
    protected function fill(array $lists, array $exceptIds = []): Collection
    {
        $chosen = collect();

        foreach ($lists as [$ids, $limit]) {
            $ids = array_values(array_diff(array_unique($ids), $exceptIds, $chosen->pluck('id')->all()));
            $room = min($limit, self::LIMIT - $chosen->count());

            foreach (array_chunk($ids, self::LIMIT * 2) as $chunk) {
                if ($room <= 0) {
                    break;
                }

                $found = $this->productSuggestionRepository->visible($chunk)
                    ->filter(fn ($product) => $product->getTypeInstance()->isSaleable())
                    ->take($room);

                $chosen = $chosen->concat($found);
                $room -= $found->count();
            }
        }

        return $chosen;
    }

    /**
     * The ids in an order that is the same all day and different tomorrow.
     *
     * @param  array<int, int>  $ids
     * @return array<int, int>
     */
    protected function shuffledToday(array $ids): array
    {
        $day = now()->toDateString();

        return collect($ids)->sortBy(fn (int $id) => md5($day.'-'.$id))->values()->all();
    }

    /**
     * Product card data for the storefront.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function cards(Collection $products): array
    {
        return ProductCardResource::collection($products->values())->resolve();
    }
}
