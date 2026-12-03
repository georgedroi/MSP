<?php

namespace Webkul\FPC\Hasher;

use Illuminate\Http\Request;
use Spatie\ResponseCache\Hasher\DefaultHasher as BaseDefaultHasher;

class DefaultHasher extends BaseDefaultHasher
{
    /**
     * The search page parameters that change the page itself (its title, heading and suggestion), so each
     * combination is cached on its own; other parameters only change the product list, which loads separately.
     */
    public const SEARCH_PAGE_PARAMS = ['query', 'suggest', 'new', 'featured', 'on_sale', 'best_sellers', 'category_id', 'image-search'];

    /**
     * Keep cached HTML within its code release so updated inline menus reach visitors.
     */
    public function getHashFor(Request $request): string
    {
        $releasePath = realpath(base_path()) ?: base_path();

        return parent::getHashFor($request).'-'.substr(hash('sha256', $releasePath), 0, 16);
    }

    /**
     * The request address the cache key is built from: the path alone, plus the page-changing parameters on the
     * search page.
     */
    protected function getNormalizedRequestUri(Request $request): string
    {
        $uri = $request->getBaseUrl().$request->getPathInfo();

        if (! $request->routeIs('shop.search.index')) {
            return $uri;
        }

        $params = collect(self::SEARCH_PAGE_PARAMS)
            ->filter(fn (string $key) => is_string($request->query($key)))
            ->mapWithKeys(fn (string $key) => [$key => $request->query($key)])
            ->all();

        return $params ? $uri.'?'.http_build_query($params) : $uri;
    }

    /**
     * Get the cache name suffix for the given request.
     */
    protected function getCacheNameSuffix(Request $request): string
    {
        if ($request->attributes->has('responsecache.cacheNameSuffix')) {
            return $request->attributes->get('responsecache.cacheNameSuffix');
        }

        $cacheNameSuffix = core()->getCurrentChannel()->code
            .'-'.core()->getCurrentLocale()->code
            .'-'.core()->getCurrentCurrency()->code
            .'-'.$this->cacheProfile->useCacheNameSuffix($request);

        return $cacheNameSuffix;
    }
}
