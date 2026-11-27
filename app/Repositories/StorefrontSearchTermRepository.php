<?php

namespace App\Repositories;

use Illuminate\Support\Collection;
use Webkul\Marketing\Repositories\SearchTermRepository;

class StorefrontSearchTermRepository extends SearchTermRepository
{
    /**
     * The search terms the admin marked to suggest under the search box, most searched first.
     */
    public function getSuggestedTerms(int $channelId, string $locale, int $limit): Collection
    {
        return $this->model
            ->where('channel_id', $channelId)
            ->where('locale', $locale)
            ->where('display_in_suggested_terms', 1)
            ->orderByDesc('uses')
            ->limit($limit)
            ->pluck('term');
    }
}
