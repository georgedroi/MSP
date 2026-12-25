<?php

use Illuminate\Support\Facades\Cache;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use MSP\AdminTheme\Support\StudioMenu;
use Webkul\Sales\Models\Order;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;

/**
 * Parses an admin page and returns an XPath over it.
 */
function mspStudioXpath(string $html): DOMXPath
{
    $document = new DOMDocument;
    @$document->loadHTML($html);

    return new DOMXPath($document);
}

/**
 * Switches the studio admin theme on for this test.
 */
function mspUseStudio(): void
{
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();

    Cache::forget('msp-admin-theme.orders-badge');
}

it('keeps the classic menu while MSP_ADMIN_THEME is not studio', function () {
    $this->loginAsAdmin();

    $html = get(route('admin.dashboard.index'))->assertOk()->getContent();

    expect(config('msp-admin-theme.theme'))->not->toBe('studio')
        ->and($html)->not->toContain('msp-studio-menu')
        ->and($html)->toContain('class="msw-menu"');
});

it('shows the task menu in design order with the active item marked on workspace and native pages', function (string $route, string $active) {
    mspUseStudio();
    $this->loginAsAdmin();

    $xpath = mspStudioXpath(get(route($route))->assertOk()->getContent());
    $items = collect(iterator_to_array($xpath->query('//aside[contains(@class, "msp-studio-menu")]//details[@data-msw-menu-group]')))
        ->map(fn (DOMElement $item) => $item->getAttribute('data-msw-menu-group'))->all();
    $current = $xpath->query('//details[contains(@class, "is-current")]');

    expect($items)->toBe(['today', 'orders', 'products', 'customers', 'promotions', 'finance', 'settings'])
        ->and($current->length)->toBe(1)
        ->and($current->item(0)->getAttribute('data-msw-menu-group'))->toBe($active)
        ->and($xpath->query('//aside[contains(@class, "msp-studio-menu")]//summary[not(@aria-label)]')->length)->toBe(0);
})->with([
    ['admin.dashboard.index', 'today'],
    ['admin.seller_workspace.orders', 'orders'],
    ['admin.sales.orders.index', 'orders'],
    ['admin.seller_workspace.tng_payments', 'orders'],
    ['admin.seller_workspace.to_ship', 'orders'],
    ['admin.reporting.sales.index', 'finance'],
    ['admin.catalog.products.index', 'products'],
    ['admin.seller_workspace.add_product', 'products'],
    ['admin.customers.customers.review.index', 'customers'],
    ['admin.marketing.promotions.catalog_rules.index', 'promotions'],
    ['admin.seller_workspace.income', 'finance'],
    ['admin.settings.roles.index', 'settings'],
    ['admin.settings.channels.index', 'settings'],
]);

it('names the links as the owner listed them, with the sales reports first under Finance & Reports', function () {
    mspUseStudio();
    $this->loginAsAdmin();

    $xpath = mspStudioXpath(get(route('admin.dashboard.index'))->assertOk()->getContent());
    $texts = fn (string $path) => collect(iterator_to_array($xpath->query($path)))->map(fn (DOMElement $node) => trim($node->textContent))->all();
    $links = fn (string $item) => $texts('//details[@data-msw-menu-group="'.$item.'"]//div[contains(@class, "msw-menu-links")]/a');

    expect($texts('//aside//span[@class="msp-studio-label"]'))->toBe(['Today', 'Orders', 'Products', 'Customers', 'Promotions', 'Finance & Reports', 'Settings'])
        ->and($links('orders'))->toBe(['Manage Orders', 'Payment Verification', 'Parcels', 'Shipping', 'Returns & Refunds'])
        ->and($links('products'))->toBe(['All Products', 'Add Product', 'Categories', 'Tags'])
        ->and($links('customers'))->toBe(['All Customers', 'Reviews'])
        ->and($links('promotions'))->toBe(['Vouchers', 'Discounts'])
        ->and($links('finance'))->toBe(['Sales Reports', 'Income', 'Refunds', 'Shipping Fees'])
        ->and($links('settings'))->toBe(['Store Settings', 'Team', 'Roles & Permissions']);
});

it('keeps every page of the classic menu reachable from the studio menu', function () {
    mspUseStudio();
    $this->loginAsAdmin();

    $html = get(route('admin.dashboard.index'))->assertOk()->getContent();

    foreach (['orders', 'tng_payments', 'to_ship', 'shipping', 'returns', 'reviews', 'customers', 'products', 'add_product', 'tags', 'promotions', 'income', 'refunds', 'fees', 'settings'] as $page) {
        expect($html)->toContain('href="'.route('admin.seller_workspace.'.$page).'"');
    }

    expect($html)->toContain('href="'.route('admin.dashboard.index').'"')
        ->toContain('href="'.route('admin.reporting.sales.index').'"')
        ->toContain('href="'.route('admin.marketing.promotions.catalog_rules.index').'"')
        ->toContain('href="'.route('admin.msp_studio.team').'"')
        ->toContain('href="'.route('admin.msp_studio.roles').'"')
        ->toContain('href="'.route('shop.home.index').'"')
        ->toContain('action="'.route('admin.session.destroy').'"');
});

it('shows a restricted role only the menu items it may open', function () {
    mspUseStudio();
    $role = Role::factory()->create(['name' => 'Orders & packing', 'permission_type' => 'custom', 'permissions' => ['sales', 'sales.workspace', 'sales.to_ship']]);
    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    $html = get(route('admin.seller_workspace.overview'))->assertOk()->getContent();
    $items = collect(iterator_to_array(mspStudioXpath($html)->query('//details[@data-msw-menu-group]')))
        ->map(fn (DOMElement $item) => $item->getAttribute('data-msw-menu-group'))->all();

    expect($items)->toBe(['today', 'orders'])
        ->and($html)->toContain('Orders &amp; packing')
        ->not->toContain('href="'.route('admin.seller_workspace.products').'"')
        ->not->toContain('href="'.route('admin.settings.users.index').'"')
        ->not->toContain('href="'.route('admin.seller_workspace.tng_payments').'"')
        ->not->toContain('href="'.route('admin.seller_workspace.fees').'"');

    get(route('admin.settings.users.index'))->assertUnauthorized();
});

it('counts payments to verify and orders to ship on the Orders badge', function () {
    mspUseStudio();
    $this->loginAsAdmin();

    $order = Order::factory()->create(['status' => Order::STATUS_PENDING]);
    $order->forceFill(['workflow_status' => 'awaiting_verification'])->save();
    $paid = Order::factory()->create(['status' => Order::STATUS_PROCESSING]);
    $paid->forceFill(['workflow_status' => 'confirmed'])->save();

    $badge = app(StudioMenu::class)->ordersBadge();

    expect($badge)->toBe(2);

    $count = mspStudioXpath(get(route('admin.dashboard.index'))->assertOk()->getContent())
        ->query('//details[@data-msw-menu-group="orders"]//span[contains(@class, "msp-studio-count")]');

    expect($count->length)->toBe(1)
        ->and(trim($count->item(0)->firstChild->nodeValue))->toBe('2');
});

it('shows an icon for every menu item and none twice', function () {
    mspUseStudio();
    $this->loginAsAdmin();

    preg_match_all('#<span class="msp-studio-glyph" aria-hidden="true">(.*?)</span>#s', get(route('admin.seller_workspace.overview'))->assertOk()->getContent(), $icons);

    expect($icons[1])->toHaveCount(count(StudioMenu::ITEMS))
        ->and(array_unique($icons[1]))->toHaveCount(count(StudioMenu::ITEMS));
});
