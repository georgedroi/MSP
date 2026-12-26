<?php

namespace MSP\AdminTheme\Support;

use App\Repositories\OrderQueueRepository;
use App\Repositories\TngPaymentNotificationRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Webkul\RMA\Repositories\RMARepository;
use Webkul\Sales\Repositories\RefundRepository;

/**
 * The studio admin menu: existing admin pages regrouped by task (Today, Orders, Products, Customers, Promotions,
 * Finance & Reports, Settings). Each link lists the pages that can serve it, the MSP workspace page first, and the
 * signed-in admin sees the first one their role may open; an item with no page they may open is left out.
 */
class StudioMenu
{
    /**
     * Menu items in order, each with its links; a link is a list of [route name, permission] choices.
     */
    public const ITEMS = [
        'today' => [
            'today' => [['admin.dashboard.index', 'dashboard'], ['admin.seller_workspace.overview', 'sales.workspace']],
        ],
        'orders' => [
            'all-orders' => [['admin.seller_workspace.orders', 'sales.workspace'], ['admin.sales.orders.index', 'sales.orders']],
            'verify-payments' => [['admin.seller_workspace.tng_payments', 'sales.tng_payments']],
            'to-ship' => [['admin.seller_workspace.to_ship', 'sales.to_ship']],
            'shipping' => [['admin.seller_workspace.shipping', 'sales.workspace'], ['admin.sales.shipments.index', 'sales.shipments']],
            'returns' => [['admin.seller_workspace.returns', 'sales.rma.workspace'], ['admin.sales.rma.requests.index', 'sales.rma']],
        ],
        'products' => [
            'all-products' => [['admin.seller_workspace.products', 'catalog.products.workspace'], ['admin.catalog.products.index', 'catalog.products']],
            'add-product' => [['admin.seller_workspace.add_product', 'catalog.product_entry']],
            'tags' => [['admin.seller_workspace.tags', 'catalog.product_tags']],
            'product-views' => [['admin.seller_workspace.product_views', 'catalog.products.workspace']],
        ],
        'customers' => [
            'all-customers' => [['admin.seller_workspace.customers', 'customers.customers.workspace'], ['admin.customers.customers.index', 'customers.customers']],
            'reviews' => [['admin.seller_workspace.reviews', 'customers.reviews.workspace'], ['admin.customers.customers.review.index', 'customers.reviews']],
        ],
        'promotions' => [
            'vouchers' => [['admin.seller_workspace.promotions', 'marketing.promotions.workspace'], ['admin.marketing.promotions.cart_rules.index', 'marketing.promotions.cart_rules']],
            'sale-prices' => [['admin.marketing.promotions.catalog_rules.index', 'marketing.promotions.catalog_rules']],
        ],
        'finance' => [
            'sales-figures' => [['admin.reporting.sales.index', 'reporting.sales']],
            'income' => [['admin.seller_workspace.income', 'sales.invoices.workspace'], ['admin.sales.invoices.index', 'sales.invoices']],
            'refunds' => [['admin.seller_workspace.refunds', 'sales.refunds.workspace'], ['admin.sales.refunds.index', 'sales.refunds']],
            'fees' => [['admin.seller_workspace.fees', 'sales.invoices.workspace']],
        ],
        'settings' => [
            'store-settings' => [['admin.seller_workspace.settings', 'settings.workspace'], ['admin.configuration.index', 'configuration']],
            'team' => [['admin.msp_studio.team', 'settings.users'], ['admin.settings.users.index', 'settings.users']],
            'roles' => [['admin.msp_studio.roles', 'settings.roles'], ['admin.settings.roles.index', 'settings.roles']],
        ],
    ];

    /**
     * Route name prefixes of pages that are not menu links, and the item they belong to; the longest match wins and
     * any other admin page sits under Settings.
     */
    public const SECTIONS = [
        'admin.dashboard.' => 'today',
        'admin.seller_workspace.overview' => 'today',
        'admin.seller_workspace.home' => 'today',
        'admin.sales.orders.' => 'orders',
        'admin.sales.shipments.' => 'orders',
        'admin.sales.rma.' => 'orders',
        'admin.seller_workspace.orders' => 'orders',
        'admin.seller_workspace.tng_payments' => 'orders',
        'admin.seller_workspace.to_ship' => 'orders',
        'admin.seller_workspace.shipping' => 'orders',
        'admin.seller_workspace.returns' => 'orders',
        'admin.msp_studio.payments' => 'orders',
        'admin.msp_studio.orders.' => 'orders',
        'admin.msp_studio.customers.' => 'customers',
        'admin.reporting.' => 'finance',
        'admin.catalog.products.' => 'products',
        'admin.catalog.categories.' => 'products',
        'admin.seller_workspace.products' => 'products',
        'admin.seller_workspace.add_product' => 'products',
        'admin.seller_workspace.edit_product' => 'products',
        'admin.seller_workspace.product_lifecycle' => 'products',
        'admin.seller_workspace.tags' => 'products',
        'admin.seller_workspace.product_views' => 'products',
        'admin.customers.' => 'customers',
        'admin.seller_workspace.customers' => 'customers',
        'admin.seller_workspace.reviews' => 'customers',
        'admin.marketing.promotions.' => 'promotions',
        'admin.seller_workspace.promotions' => 'promotions',
        'admin.sales.invoices.' => 'finance',
        'admin.sales.refunds.' => 'finance',
        'admin.sales.transactions.' => 'finance',
        'admin.seller_workspace.income' => 'finance',
        'admin.seller_workspace.refunds' => 'finance',
        'admin.seller_workspace.fees' => 'finance',
    ];

    /**
     * Order queues counted on the Manage Orders badge: payments to verify and paid orders to ship.
     */
    public const BADGE_QUEUES = ['to_verify', 'to_ship'];

    /**
     * Cache key of the badge counts.
     */
    public const BADGE_CACHE = 'msp-admin-theme.menu-badges';

    /**
     * Create the menu.
     */
    public function __construct(
        protected OrderQueueRepository $orderQueueRepository,
        protected TngPaymentNotificationRepository $tngPaymentNotificationRepository,
        protected RMARepository $rmaRepository,
        protected RefundRepository $refundRepository
    ) {}

    /**
     * The menu items with their links, including the links other packages add through msp-admin-theme.extra_links.
     *
     * @return array<string, array<string, array<int, array{0: string, 1: string}>>>
     */
    public function links(): array
    {
        $items = self::ITEMS;

        foreach (config('msp-admin-theme.extra_links', []) as $extra) {
            if (! isset($items[$extra['item']]) || isset($items[$extra['item']][$extra['link']])) {
                continue;
            }

            $links = $items[$extra['item']];
            $position = array_search($extra['after'] ?? null, array_keys($links), true);
            $position = $position === false ? count($links) : $position + 1;

            $items[$extra['item']] = array_slice($links, 0, $position, true)
                + [$extra['link'] => [[$extra['route'], $extra['permission']]]]
                + array_slice($links, $position, null, true);
        }

        return $items;
    }

    /**
     * The items the signed-in admin may open, each with its main address and its links; a link added by another
     * package also carries its own label.
     *
     * @return array<string, array{url: string, links: array<string, array{url: string, route: string, label?: string}>}>
     */
    public function items(): array
    {
        $items = [];
        $labels = collect(config('msp-admin-theme.extra_links', []))->pluck('label', 'link')->all();

        foreach ($this->links() as $item => $links) {
            $allowed = [];

            foreach ($links as $link => $choices) {
                foreach ($choices as [$route, $permission]) {
                    if (Route::has($route) && bouncer()->hasPermission($permission)) {
                        $allowed[$link] = ['url' => route($route), 'route' => $route] + (isset($labels[$link]) ? ['label' => $labels[$link]] : []);

                        break;
                    }
                }
            }

            if ($allowed) {
                $items[$item] = ['url' => reset($allowed)['url'], 'links' => $allowed];
            }
        }

        return $items;
    }

    /**
     * The menu item that holds the given route.
     */
    public function activeItem(?string $route = null): string
    {
        $route ??= (string) Route::currentRouteName();

        foreach ($this->links() as $item => $links) {
            foreach ($links as $choices) {
                if (in_array($route, array_column($choices, 0), true)) {
                    return $item;
                }
            }
        }

        $section = collect(self::SECTIONS)
            ->filter(fn (string $item, string $prefix) => str_starts_with($route, $prefix))
            ->sortByDesc(fn (string $item, string $prefix) => strlen($prefix))
            ->first();

        return $section ?? 'settings';
    }

    /**
     * What waits for staff behind the given links, by link and without the zeros: orders to verify or ship, payments
     * that matched no order, and returns to settle plus refunds to send. No order is counted on two links, so the
     * numbers add up to the item's own badge. Counted at most once a minute, and again right after staff saved something.
     *
     * @return array<string, int>
     */
    public function badges(array $links): array
    {
        if (session()->has('success')) {
            Cache::forget(self::BADGE_CACHE);
        }

        $counts = Cache::remember(self::BADGE_CACHE, (int) config('msp-admin-theme.badge_ttl', 60), fn () => [
            'all-orders' => array_sum(array_intersect_key($this->orderQueueRepository->queueCounts(), array_flip(self::BADGE_QUEUES))),
            'verify-payments' => $this->tngPaymentNotificationRepository->unmatched()->count(),
            'returns' => $this->rmaRepository->countToReview() + $this->refundRepository->countPaybacksDue(),
        ]);

        return array_filter(array_intersect_key($counts, $links));
    }
}
