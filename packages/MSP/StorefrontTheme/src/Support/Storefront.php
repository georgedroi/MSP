<?php

namespace MSP\StorefrontTheme\Support;

use App\Support\NavigationMenu;
use App\Support\StoreTopbar;
use Illuminate\Support\HtmlString;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\CMS\Repositories\PageRepository;
use Webkul\Payment\Facades\Payment;
use Webkul\Theme\Enums\SectionTypeEnum;
use Webkul\Theme\Repositories\SectionRepository;

/**
 * Store data the MSP header, footer and product page show: the WhatsApp link, the category menu,
 * the payment methods customers can use, the store's promises and the policy pages that exist.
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
        protected PageRepository $pageRepository,
        protected CategoryRepository $categoryRepository,
        protected SectionRepository $sectionRepository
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
     * Logo files, under public/themes/shop/msp/payments, for the payment methods that have one.
     */
    protected const PAYMENT_LOGOS = [
        'duitnowqr' => 'duitnow-qr.svg',
        'duitnowqr_auto' => 'duitnow-qr.svg',
        'duitnowqr_manual' => 'duitnow-qr.svg',
        'tngewallet' => 'tng-ewallet.svg',
        'banktransfer' => 'bank-transfer.svg',
    ];

    /**
     * Payment methods that have a brand logo, so the footer shows the logo instead of the name.
     */
    protected const BRAND_LOGOS = ['duitnowqr', 'duitnowqr_auto', 'duitnowqr_manual', 'tngewallet'];

    /**
     * The switched-on payment methods for the footer: each with its title, a logo URL when MSP has one, and
     * whether that logo is a brand mark (shown alone) or an icon (shown beside the title).
     *
     * @return array<int, array{title: string, logo: string|null, brand: bool}>
     */
    public function paymentLogos(): array
    {
        return collect(Payment::getPaymentMethods())
            ->filter(fn (array $method) => filled($method['method_title'] ?? null))
            ->unique(fn (array $method) => self::PAYMENT_LOGOS[$method['method']] ?? 'title:'.$method['method_title'])
            ->map(fn (array $method) => [
                'title' => (string) $method['method_title'],
                'logo' => isset(self::PAYMENT_LOGOS[$method['method']]) ? asset('themes/shop/msp/payments/'.self::PAYMENT_LOGOS[$method['method']]) : null,
                'brand' => in_array($method['method'], self::BRAND_LOGOS, true),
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
     * The titles of the home page promise strip, shown as the Service line on every product page.
     *
     * @return array<int, string>
     */
    public function servicePromises(): array
    {
        $channel = core()->getCurrentChannel();

        $section = $this->sectionRepository->findOneOfType(
            SectionTypeEnum::SERVICES_CONTENT->value,
            $channel->id,
            (string) $channel->theme,
            app()->getLocale()
        );

        $options = $section?->getTypeInstance()?->sanitize((array) $section->options) ?? [];

        return collect($options['services'] ?? [])
            ->map(fn ($service) => trim((string) ($service['title'] ?? '')))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Escape a heading and set the words written between asterisks in the gold italic, so
     * "Find *your* pleasure" shows "your" emphasised.
     */
    public function emphasis(?string $text): HtmlString
    {
        $escaped = e((string) $text);

        return new HtmlString(preg_replace('/\*([^*]+)\*/u', '<em>$1</em>', $escaped));
    }

    /**
     * The categories a home page category section points at, numbered in display order.
     *
     * @return array<int, array{number: string, name: string, url: string}>
     */
    public function homeCategories(array $filters): array
    {
        $categories = $this->categoryRepository->getAll([
            'status' => 1,
            'locale' => app()->getLocale(),
            'parent_id' => $filters['parent_id'] ?? core()->getCurrentChannel()->root_category_id,
            'sort' => $filters['sort'] ?? 'asc',
            'limit' => (int) ($filters['limit'] ?? 8),
        ]);

        return collect($categories->items())
            ->values()
            ->map(fn ($category, $index) => [
                'number' => str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'name' => (string) $category->name,
                'url' => (string) $category->url,
            ])
            ->all();
    }

    /**
     * Where a category sits in the catalog: its number among the top-level collections, its
     * sub-collections and the other top-level collections.
     *
     * @return array{number: ?string, children: array<int, array{name: string, url: string}>, others: array<int, array{name: string, url: string}>}
     */
    public function collection($category): array
    {
        $rootId = (int) core()->getCurrentChannel()->root_category_id;

        $top = $category;

        while ($top->parent_id && (int) $top->parent_id !== $rootId && $top->parent) {
            $top = $top->parent;
        }

        $collections = collect($this->homeCategories(['parent_id' => $rootId, 'limit' => 50]));

        $children = $this->categoryRepository->getAll([
            'status' => 1,
            'locale' => app()->getLocale(),
            'parent_id' => $category->id,
            'sort' => 'asc',
            'limit' => 50,
        ]);

        return [
            'number' => $collections->firstWhere('url', (string) $top->url)['number'] ?? null,
            'children' => collect($children->items())
                ->map(fn ($child) => ['name' => (string) $child->name, 'url' => (string) $child->url])
                ->values()
                ->all(),
            'others' => $collections
                ->reject(fn ($item) => $item['url'] === (string) $top->url)
                ->map(fn ($item) => ['name' => $item['name'], 'url' => $item['url']])
                ->values()
                ->all(),
        ];
    }

    /**
     * A category name with its ampersand set in the accent style, the rest escaped.
     */
    public function collectionTitle(?string $name): HtmlString
    {
        return new HtmlString(str_replace(' &amp; ', ' <em>&amp;</em> ', e((string) $name)));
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
