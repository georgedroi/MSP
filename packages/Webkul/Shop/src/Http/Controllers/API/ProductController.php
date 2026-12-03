<?php

namespace Webkul\Shop\Http\Controllers\API;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Marketing\Jobs\UpdateCreateSearchTerm as UpdateCreateSearchTermJob;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Sales\Repositories\OrderItemRepository;
use Webkul\Shop\Helpers\CatalogApiCache;
use Webkul\Shop\Http\Resources\ProductCardResource;

class ProductController extends APIController
{
    /**
     * Create a controller instance.
     *
     * @return void
     */
    public function __construct(
        protected CategoryRepository $categoryRepository,
        protected ProductRepository $productRepository,
        protected CatalogApiCache $catalogApiCache,
        protected OrderItemRepository $orderItemRepository
    ) {}

    /**
     * Product listings.
     */
    public function index(): JsonResource|JsonResponse
    {
        $searchEngine = 'database';

        if (core()->getConfigData('catalog.products.search.engine') == 'elastic') {
            $searchEngine = core()->getConfigData('catalog.products.search.storefront_mode');
        }

        $searchData = $this->resolveSearchQueryData($searchEngine);

        $query = $searchData['effective_query'] ?? $searchData['original_query'];

        /**
         * Search results are never cached: the search-term space is unbounded
         * and the search-term job must run on every request.
         */
        if (! empty($query)) {
            $products = $this->getProducts($searchEngine, $query);

            /**
             * Update or create search term only if
             * there is only one filter that is query param
             */
            if (count(request()->except(['mode', 'sort', 'limit'])) == 1) {
                UpdateCreateSearchTermJob::dispatch([
                    'term' => $query,
                    'results' => $products->total(),
                    'channel_id' => core()->getCurrentChannel()->id,
                    'locale' => app()->getLocale(),
                ]);
            }

            return ProductCardResource::collection($products);
        }

        /**
         * Listing/carousel responses (no search term) are cached per catalog
         * version, so repeated homepage visits skip the database entirely.
         */
        $data = $this->catalogApiCache->remember('products', request()->query(), function () use ($searchEngine) {
            return ProductCardResource::collection($this->getProducts($searchEngine, ''))
                ->response()
                ->getData(true);
        });

        return response()->json($data)->withHeaders($this->catalogCacheHeaders());
    }

    /**
     * Fetch the storefront product listing for the given search engine and query. "on_sale" keeps discounted
     * products and "best_sellers" the channel's top 10 sellers, most sold first; both always use the database.
     */
    protected function getProducts(string $searchEngine, string $query)
    {
        $params = array_merge(Arr::except(request()->query(), 'best_seller_ids'), [
            'query' => $query,
            'channel_id' => core()->getCurrentChannel()->id,
            'status' => 1,
            'visible_individually' => 1,
        ]);

        if (! empty($params['best_sellers'])) {
            $params['best_seller_ids'] = $this->orderItemRepository->bestSellingProductIds(core()->getCurrentChannel()->id, 10);
        }

        if (! empty($params['on_sale']) || ! empty($params['best_sellers'])) {
            $searchEngine = 'database';
        }

        return $this->productRepository
            ->setSearchEngine($searchEngine)
            ->getAll($params);
    }

    /**
     * Resolve search query data.
     */
    protected function resolveSearchQueryData($searchEngine): array
    {
        if (request()->query('suggest', '') === '0') {
            return [
                'original_query' => request()->query('query', ''),
                'effective_query' => null,
            ];
        }

        $originalQuery = request()->query('query', '');

        return [
            'original_query' => $originalQuery,
            'effective_query' => $this->getEffectiveQuery($originalQuery, $searchEngine),
        ];
    }

    /**
     * It will return the effective query based on the search engine.
     */
    protected function getEffectiveQuery(string $originalQuery, string $searchEngine): ?string
    {
        $effectiveQuery = $this->productRepository->setSearchEngine($searchEngine)->getSuggestions($originalQuery);

        return $effectiveQuery;
    }

    /**
     * Related product listings.
     *
     * @param  int  $id
     */
    public function relatedProducts($id): JsonResource
    {
        $product = $this->productRepository->findOrFail($id);

        $relatedProducts = $product->related_products()
            ->take(core()->getConfigData('catalog.products.product_view_page.no_of_related_products'))
            ->get();

        return ProductCardResource::collection($relatedProducts);
    }

    /**
     * Up-sell product listings.
     *
     * @param  int  $id
     */
    public function upSellProducts($id): JsonResource
    {
        $product = $this->productRepository->findOrFail($id);

        $upSellProducts = $product->up_sells()
            ->take(core()->getConfigData('catalog.products.product_view_page.no_of_up_sells_products'))
            ->get();

        return ProductCardResource::collection($upSellProducts);
    }
}
