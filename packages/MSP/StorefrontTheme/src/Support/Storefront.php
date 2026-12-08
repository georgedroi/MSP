<?php

namespace MSP\StorefrontTheme\Support;

use App\Support\NavigationMenu;
use App\Support\StoreTopbar;
use Webkul\CMS\Repositories\PageRepository;
use Webkul\Payment\Facades\Payment;

/**
 * Store data the MSP header and footer show: the WhatsApp link, the category menu, the payment
 * methods customers can use and the policy pages that exist.
 */
class Storefront
{
    /**
     * URL keys of the policy pages linked at the bottom of every page, in display order.
     */
    public const POLICY_PAGES = [
        'discreet-shopping',
        'privacy-policy',
        'terms-conditions',
    ];

    /**
     * Create a new instance.
     */
    public function __construct(
        protected StoreTopbar $topbar,
        protected NavigationMenu $navigationMenu,
        protected PageRepository $pageRepository
    ) {}

    /**
     * The WhatsApp chat link: the number set for the top bar in the admin, else the store's contact number.
     */
    public function whatsappUrl(): ?string
    {
        $topbarLink = $this->topbar->links()['whatsapp']['url'] ?? null;

        if ($topbarLink) {
            return $topbarLink;
        }

        $number = preg_replace('/\D+/', '', (string) config('manpleasure-contact.whatsapp'));

        return $number ? 'https://wa.me/'.$number : null;
    }

    /**
     * The announcement messages: the ones set for the top bar in the admin, else the default line.
     *
     * @return array<int, string>
     */
    public function announcements(): array
    {
        $messages = $this->topbar->enabled() ? array_values(array_filter($this->topbar->messages())) : [];

        return $messages ?: [trans('msp-storefront::app.header.announcement')];
    }

    /**
     * The top-level entries of the storefront menu edited in the admin, for the category row,
     * leaving out the link to the home page.
     *
     * @return array<int, array{name: string, url: string, active: bool}>
     */
    public function categoryMenu(string $currentUrl): array
    {
        $homeUrl = rtrim(route('shop.home.index'), '/');

        return collect($this->navigationMenu->sidePanelItems($currentUrl))
            ->reject(fn ($item) => rtrim(url((string) $item['url']), '/') === $homeUrl)
            ->map(fn ($item) => [
                'name' => (string) $item['name'],
                'url' => (string) $item['url'],
                'active' => (bool) $item['active'],
            ])
            ->values()
            ->all();
    }

    /**
     * Titles of the payment methods that are switched on.
     *
     * @return array<int, string>
     */
    public function paymentMethods(): array
    {
        return collect(Payment::getPaymentMethods())
            ->pluck('method_title')
            ->filter()
            ->values()
            ->all();
    }

    /**
     * The policy pages that exist, with their titles and links.
     *
     * @return array<int, array{title: string, url: string}>
     */
    public function policyLinks(): array
    {
        return collect(self::POLICY_PAGES)
            ->map(fn ($urlKey) => $this->pageRepository->findByUrlKey($urlKey))
            ->filter()
            ->map(fn ($page) => [
                'title' => (string) $page->page_title,
                'url' => route('shop.cms.page', $page->url_key),
            ])
            ->values()
            ->all();
    }
}
