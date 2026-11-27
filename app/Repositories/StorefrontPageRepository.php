<?php

namespace App\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Webkul\CMS\Repositories\PageRepository;

class StorefrontPageRepository extends PageRepository
{
    /**
     * List journal pages assigned to the current storefront and locale.
     */
    public function getJournalPages(int $channelId, string $locale): LengthAwarePaginator
    {
        return $this->model
            ->whereHas('channels', fn ($query) => $query->where('channels.id', $channelId))
            ->whereHas('translations', fn ($query) => $query
                ->where('locale', $locale)
                ->where('url_key', 'like', 'blog-%'))
            ->latest('created_at')
            ->paginate(9);
    }

    /**
     * The newest journal pages of the current storefront and locale, for the homepage news list.
     */
    public function getLatestJournalPages(int $channelId, string $locale, int $limit): Collection
    {
        return $this->model
            ->whereHas('channels', fn ($query) => $query->where('channels.id', $channelId))
            ->whereHas('translations', fn ($query) => $query
                ->where('locale', $locale)
                ->where('url_key', 'like', 'blog-%'))
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * The pages of the current storefront whose address is one of the given keys, keyed by that address.
     */
    public function getPagesByUrlKeys(int $channelId, string $locale, array $urlKeys): Collection
    {
        return $this->model
            ->whereHas('channels', fn ($query) => $query->where('channels.id', $channelId))
            ->whereHas('translations', fn ($query) => $query
                ->where('locale', $locale)
                ->whereIn('url_key', $urlKeys))
            ->get()
            ->keyBy(fn ($page) => $page->translate($locale)?->url_key);
    }
}
