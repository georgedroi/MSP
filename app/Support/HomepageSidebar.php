<?php

namespace App\Support;

use App\Repositories\StorefrontPageRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The homepage's right-hand panel content: the newest journal pages, the store's service pages and the
 * payment methods the admin switched on. Everything comes from the CMS and the payment settings, so
 * a page or method the admin removes disappears from the panel too.
 */
class HomepageSidebar
{
    public const NEWS_LIMIT = 3;

    public const SERVICE_PAGES = [
        'shipping-policy' => 'shipping',
        'customer-service' => 'support',
        'return-policy' => 'returns',
    ];

    public const SERVICE_ICONS = [
        'shipping' => 'M1 3h14v12H1z M15 7h4l4 4v4h-8 M5 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4 M19 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4',
        'support' => 'M3 14v-3a9 9 0 0 1 18 0v3 M3 12H1v7h4v-7z M21 12h2v7h-4v-7z M21 19c0 2-4 3-8 3',
        'returns' => 'M3 12a9 9 0 1 0 3-6.7 M3 3v6h6',
    ];

    /**
     * Create the homepage panel content reader.
     */
    public function __construct(protected StorefrontPageRepository $pageRepository) {}

    /**
     * The newest journal pages, as title and address.
     *
     * @return Collection<int, array{title: string, url: string}>
     */
    public function news(): Collection
    {
        $locale = app()->getLocale();

        return $this->pageRepository
            ->getLatestJournalPages(core()->getCurrentChannel()->id, $locale, self::NEWS_LIMIT)
            ->map(fn ($page) => [
                'title' => (string) $page->translate($locale)?->page_title,
                'url' => route('shop.cms.page', $page->translate($locale)?->url_key),
            ])
            ->filter(fn ($page) => $page['title'] !== '')
            ->values();
    }

    /**
     * The shipping, customer service and returns pages that exist, in that order.
     *
     * @return Collection<int, array{key: string, title: string, url: string, icon: string}>
     */
    public function services(): Collection
    {
        $pages = $this->pageRepository->getPagesByUrlKeys(
            core()->getCurrentChannel()->id,
            app()->getLocale(),
            array_keys(self::SERVICE_PAGES)
        );

        return collect(self::SERVICE_PAGES)
            ->filter(fn ($key, $urlKey) => $pages->has($urlKey))
            ->map(fn ($key, $urlKey) => [
                'key' => $key,
                'title' => trans('manpleasure.market.service-'.$key),
                'url' => route('shop.cms.page', $urlKey),
                'icon' => self::SERVICE_ICONS[$key],
            ])
            ->values();
    }

    /**
     * The payment methods switched on for checkout, as title and picture.
     *
     * The label drops a bracketed explanation, so "DuitNow QR (Manual Bank Transfer / QR)" shows as
     * "DuitNow QR" while the full title stays available as a tooltip.
     *
     * @return Collection<int, array{code: string, title: string, label: string, image: ?string}>
     */
    public function paymentMethods(): Collection
    {
        return collect(config('payment_methods'))
            ->map(fn ($method, $code) => ['code' => $code, 'instance' => app($method['class'])])
            ->filter(fn ($method) => (bool) $method['instance']->getConfigData('active'))
            ->sortBy(fn ($method) => (int) $method['instance']->getConfigData('sort'))
            ->map(fn ($method) => [
                'code' => $method['code'],
                'title' => (string) $method['instance']->getTitle(),
                'label' => trim(Str::before((string) $method['instance']->getTitle(), '(')),
                'image' => $method['instance']->getImage() ?: null,
            ])
            ->values();
    }
}
