<?php

use Illuminate\Support\Facades\Cache;
use MSP\AdminTheme\Database\Seeders\MspStaffRolesSeeder;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\RMA\Enums\DefaultRMAStatusEnum;
use Webkul\RMA\Repositories\RMARepository;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderPayment;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;

/**
 * Switches the studio admin theme on for this test.
 */
function mspTodayStudio(): void
{
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();

    Cache::forget('msp-admin-theme.orders-badge');
}

/**
 * An order with the given status, workflow stage, invoiced total and age in days.
 */
function mspTodayOrder(string $status, ?string $workflow, float $invoiced, int $daysAgo = 0): Order
{
    $order = Order::factory()->create(['status' => $status]);

    $order->forceFill([
        'workflow_status' => $workflow,
        'base_grand_total_invoiced' => $invoiced,
        'created_at' => now()->subDays($daysAgo),
    ])->save();

    return $order;
}

/**
 * Parses the Today page and returns an XPath over it.
 */
function mspTodayXpath(string $html): DOMXPath
{
    $document = new DOMDocument;
    @$document->loadHTML($html);

    return new DOMXPath($document);
}

/**
 * The trimmed text of the first node the query finds.
 */
function mspTodayText(DOMXPath $xpath, string $query): string
{
    return trim((string) $xpath->query($query)->item(0)?->textContent);
}

it('keeps the classic overview while the studio theme is off', function () {
    $this->loginAsAdmin();

    $html = get(route('admin.dashboard.index'))->assertOk()->getContent();

    expect($html)->not->toContain('class="msp-today"')
        ->toContain(trans('admin::seller-workspace.titles.overview'));
});

it('shows the attention cards with real counts, paid-only sales and the latest orders', function () {
    mspTodayStudio();
    $this->loginAsAdmin();

    mspTodayOrder(Order::STATUS_PENDING, 'awaiting_payment', 0);
    mspTodayOrder(Order::STATUS_PENDING, 'awaiting_verification', 0);
    mspTodayOrder(Order::STATUS_PENDING, 'awaiting_verification', 0);
    $paid = mspTodayOrder(Order::STATUS_PROCESSING, 'confirmed', 100);
    mspTodayOrder(Order::STATUS_PROCESSING, 'handed_to_courier', 50);
    mspTodayOrder(Order::STATUS_CANCELED, null, 999);
    mspTodayOrder(Order::STATUS_COMPLETED, 'delivered', 70, 10);

    app(RMARepository::class)->create(['order_id' => $paid->id, 'rma_status_id' => DefaultRMAStatusEnum::PENDING->value]);

    $xpath = mspTodayXpath(get(route('admin.dashboard.index'))->assertOk()->getContent());
    $tasks = collect(iterator_to_array($xpath->query('//a[@data-task]')))
        ->mapWithKeys(fn (DOMElement $task) => [$task->getAttribute('data-task') => trim($xpath->query('.//span[contains(@class, "msp-today-task-count")]', $task)->item(0)->textContent)])
        ->all();

    expect($tasks)->toBe(['unpaid' => '1', 'verify' => '2', 'ship' => '1', 'stock' => $tasks['stock'], 'returns' => '1', 'reviews' => '0'])
        ->and(mspTodayText($xpath, '//strong[@data-figure="sales"]'))->toBe(core()->formatBasePrice(150))
        ->and(mspTodayText($xpath, '//strong[@data-figure="orders"]'))->toBe('2')
        ->and(mspTodayText($xpath, '//strong[@data-figure="average"]'))->toBe(core()->formatBasePrice(75))
        ->and($xpath->query('//a[@data-order="'.$paid->increment_id.'"]')->length)->toBe(1)
        ->and($xpath->query('//a[@data-task="verify"][contains(@class, "is-urgent")]')->length)->toBe(1)
        ->and($xpath->query('//a[@data-task="unpaid"][@href="'.route('admin.seller_workspace.orders', ['queue' => 'awaiting_payment']).'"]')->length)->toBe(1)
        ->and($xpath->query('//a[@data-task="reviews"][contains(@class, "is-urgent")]')->length)->toBe(0);

    $month = mspTodayXpath(get(route('admin.dashboard.index', ['range' => '30d']))->assertOk()->getContent());

    expect(mspTodayText($month, '//strong[@data-figure="sales"]'))->toBe(core()->formatBasePrice(220))
        ->and(mspTodayText($month, '//strong[@data-figure="orders"]'))->toBe('3')
        ->and($month->query('//nav[contains(@class, "msp-today-ranges")]//a[@aria-current="true"]')->item(0)->textContent)->toBe(trans('msp-admin-theme::app.today.ranges.30d'));

    $odd = mspTodayXpath(get(route('admin.dashboard.index', ['range' => 'forever']))->assertOk()->getContent());

    expect(mspTodayText($odd, '//strong[@data-figure="sales"]'))->toBe(core()->formatBasePrice(150));
});

it('shows each role only the cards and buttons it may use', function (string $role, array $cards, bool $addProduct, bool $newVoucher) {
    mspTodayStudio();
    app(MspStaffRolesSeeder::class)->run();
    $this->loginAsAdmin(Admin::factory()->create(['role_id' => Role::query()->where('name', $role)->value('id')]));

    $html = get(route('admin.seller_workspace.overview'))->assertOk()->getContent();
    $xpath = mspTodayXpath($html);
    $shown = collect(iterator_to_array($xpath->query('//a[@data-task]')))->map(fn (DOMElement $task) => $task->getAttribute('data-task'))->all();

    expect($shown)->toBe($cards)
        ->and(str_contains($html, 'href="'.route('admin.seller_workspace.add_product').'"'))->toBe($addProduct)
        ->and(str_contains($html, 'href="'.route('admin.marketing.promotions.cart_rules.create').'"'))->toBe($newVoucher)
        ->and($xpath->query('//strong[@data-figure="sales"]')->length)->toBe(1);
})->with([
    ['Orders & packing', ['unpaid', 'verify', 'ship', 'returns'], false, false],
    ['Manager', ['unpaid', 'verify', 'ship', 'returns'], false, true],
    ['Super Admin', ['unpaid', 'verify', 'ship', 'stock', 'returns', 'reviews'], true, true],
]);

it('opens the TnG payments page from a TnG or DuitNow QR order awaiting payment verification in Latest orders', function () {
    mspTodayStudio();
    $this->loginAsAdmin();

    $duitnow = mspTodayOrder(Order::STATUS_PENDING, 'awaiting_verification', 0);
    $bank = mspTodayOrder(Order::STATUS_PENDING, 'awaiting_verification', 0);
    $paid = mspTodayOrder(Order::STATUS_PROCESSING, 'confirmed', 10);

    OrderPayment::factory()->create(['order_id' => $duitnow->id, 'method' => 'duitnowqr_manual']);
    OrderPayment::factory()->create(['order_id' => $bank->id, 'method' => 'banktransfer']);
    OrderPayment::factory()->create(['order_id' => $paid->id, 'method' => 'duitnowqr_manual']);

    $xpath = mspTodayXpath(get(route('admin.dashboard.index'))->assertOk()->getContent());
    $href = fn (Order $order) => $xpath->query('//a[@data-order="'.$order->increment_id.'"]')->item(0)?->getAttribute('href');

    expect($href($duitnow))->toBe(route('admin.seller_workspace.tng_payments'))
        ->and($href($bank))->toBe(route('admin.sales.orders.view', $bank->id))
        ->and($href($paid))->toBe(route('admin.sales.orders.view', $paid->id));
});

it('shows no action on an empty task and lists the unpaid statuses one per line', function () {
    mspTodayStudio();
    $this->loginAsAdmin();

    mspTodayOrder('pending', 'awaiting_payment', 0);

    $html = get(route('admin.dashboard.index'))->assertOk()->getContent();
    $xpath = mspTodayXpath($html);

    expect($html)->not->toContain('All clear')
        ->and($xpath->query('//*[@data-task-card="unpaid"]//*[contains(@class, "msp-today-task-action")]')->length)->toBe(1);

    foreach ($xpath->query('//*[contains(concat(" ", @class, " "), " msp-today-task ")]') as $task) {
        $count = (int) str_replace(',', '', trim($xpath->query('.//*[contains(@class, "msp-today-task-count")]', $task)->item(0)->textContent));

        expect($xpath->query('.//*[contains(@class, "msp-today-task-action")]', $task)->length)->toBe($count > 0 ? 1 : 0);
    }

    expect($xpath->query('//*[@data-task-card="unpaid"]//*[contains(@class, "msp-today-task-ages")]/a[@data-age]')->length)->toBe(3);

    $styles = view('msp-admin-theme::today-styles')->render();

    expect($styles)->toContain('.msp-today-task-ages { display: flex; flex-direction: column; gap: 0;')
        ->toContain('[data-age="unpaid_just_in"] { color: #15803d; }')
        ->toContain('[data-age="unpaid_still_thinking"] { color: #dc2626; }')
        ->toContain('[data-age="unpaid_cold"] { color: #555555; }');
});

it('leaves the action off an empty Needs attention tile on the classic dashboard', function () {
    $this->loginAsAdmin();

    $html = get(route('admin.seller_workspace.overview'))->assertOk()->getContent();

    expect($html)->not->toContain('All clear');

    $xpath = mspTodayXpath($html);

    foreach ($xpath->query('//a[contains(@class, "msp-tile ")]') as $tile) {
        $count = (int) str_replace(',', '', trim($xpath->query('.//*[contains(@class, "msp-tile__count")]', $tile)->item(0)->textContent));

        expect($xpath->query('.//*[contains(@class, "msp-tile__action")]', $tile)->length)->toBe($count > 0 ? 1 : 0);
    }

    expect($xpath->query('//a[contains(@class, "msp-tile ")]')->length)->toBeGreaterThan(0);
});

it('asks the dashboard and the order pages to redraw on every check', function () {
    mspTodayStudio();
    $this->loginAsAdmin();

    $dashboard = get(route('admin.dashboard.index'))->assertOk()->getContent();
    $orders = get(route('admin.seller_workspace.orders'))->assertOk()->getContent();

    expect($dashboard)->toMatch('/data-msw-pulse[^>]*data-always="1"/s')
        ->toContain('const every = 15000;')
        ->and($orders)->toMatch('/data-msw-pulse[^>]*data-always="1"/s');

    $order = mspTodayOrder('pending', 'awaiting_payment', 0);

    foreach ([
        route('admin.seller_workspace.to_ship'),
        route('admin.seller_workspace.tng_payments'),
        route('admin.seller_workspace.shipping'),
        route('admin.seller_workspace.returns'),
        route('admin.seller_workspace.refunds'),
        route('admin.seller_workspace.income'),
        route('admin.sales.orders.view', $order->id),
    ] as $url) {
        expect(get($url)->assertOk()->getContent())->toMatch('/data-msw-pulse[^>]*data-always="1"/s');
    }

    expect(get(route('admin.seller_workspace.products'))->assertOk()->getContent())->not->toContain('data-msw-pulse');
});
