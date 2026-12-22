<?php

use App\Repositories\TngPaymentAmountRepository;
use Illuminate\Support\Facades\Cache;
use MSP\AdminTheme\Database\Seeders\MspStaffRolesSeeder;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Sales\Models\Shipment;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Switches the studio admin theme on for this test.
 */
function mspListStudio(): void
{
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();

    Cache::forget('msp-admin-theme.orders-badge');
}

/**
 * An order at a workflow stage, paid with the given method, shipped to the given phone and city.
 */
function mspListOrder(string $status, ?string $workflow, string $method, string $phone, string $city = 'Kuala Lumpur', int $daysAgo = 0): Order
{
    $order = Order::factory()->create(['status' => $status, 'customer_first_name' => 'Aiman', 'customer_last_name' => 'Rahman']);

    $order->forceFill(['workflow_status' => $workflow, 'created_at' => now()->subDays($daysAgo)])->save();

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => $method, 'method_title' => ucfirst($method)]);

    OrderAddress::query()->create([
        'order_id' => $order->id,
        'address_type' => OrderAddress::ADDRESS_TYPE_SHIPPING,
        'first_name' => 'Aiman',
        'last_name' => 'Rahman',
        'address' => "12 Jalan Ampang\nLevel 3",
        'city' => $city,
        'state' => 'Wilayah Persekutuan',
        'country' => 'MY',
        'postcode' => '50450',
        'phone' => $phone,
    ]);

    return $order;
}

/**
 * Order numbers listed on the studio order page for the given query.
 */
function mspListNumbers(array $query = []): array
{
    $document = new DOMDocument;
    @$document->loadHTML(get(route('admin.seller_workspace.orders', $query))->assertOk()->getContent());

    return collect(iterator_to_array((new DOMXPath($document))->query('//article[@data-order]')))
        ->map(fn (DOMElement $row) => (int) $row->getAttribute('data-order'))
        ->sort()->values()->all();
}

it('keeps the classic order list while the studio theme is off', function () {
    $this->loginAsAdmin();

    expect(get(route('admin.seller_workspace.orders'))->assertOk()->getContent())
        ->not->toContain('class="msp-orders"');
});

it('shows the status tabs in working order with counts and one action per row', function () {
    mspListStudio();
    $this->loginAsAdmin();

    $verify = mspListOrder(Order::STATUS_PENDING, 'awaiting_verification', 'tngewallet', '0121111111');
    $ship = mspListOrder(Order::STATUS_PROCESSING, 'confirmed', 'banktransfer', '0122222222');

    $html = get(route('admin.seller_workspace.orders'))->assertOk()->getContent();
    $document = new DOMDocument;
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);

    $tabs = collect(iterator_to_array($xpath->query('//nav[contains(@class, "msp-orders-tabs")]/a')))->map(fn (DOMElement $tab) => $tab->getAttribute('data-tab'))->all();

    expect($tabs)->toBe(['awaiting_payment', 'to_verify', 'to_ship', 'shipping', 'delivered', 'returns', 'failed_delivery', 'all'])
        ->and(trim($xpath->query('//a[@data-tab="shipping"]')->item(0)->firstChild->textContent))->toBe('Shipping')
        ->and(trim($xpath->query('//a[@data-tab="to_verify"]/span')->item(0)->textContent))->toBe('1')
        ->and($xpath->query('//article[@data-order="'.$verify->increment_id.'"]//a[@data-action="verify"]')->length)->toBe(1)
        ->and($xpath->query('//article[@data-order="'.$ship->increment_id.'"]//a[@data-action="ship"]')->length)->toBe(1)
        ->and($html)->toContain('Kuala Lumpur')
        ->toContain('Tngewallet');
});

it('names each step and offers its one action: remind, verify, ship, then mark shipped', function () {
    mspListStudio();
    $this->loginAsAdmin();

    $unpaid = mspListOrder(Order::STATUS_PENDING, 'awaiting_payment', 'banktransfer', '0121111111');
    $paid = mspListOrder(Order::STATUS_PENDING, 'awaiting_verification', 'tngewallet', '0122222222');
    $verified = mspListOrder(Order::STATUS_PROCESSING, 'confirmed', 'banktransfer', '0123333333');
    $packed = mspListOrder(Order::STATUS_PROCESSING, 'ready_to_ship', 'banktransfer', '0124444444');
    $noAwb = mspListOrder(Order::STATUS_PROCESSING, 'ready_to_ship', 'banktransfer', '0125555555');

    Shipment::factory()->create(['order_id' => $packed->id])->forceFill(['track_number' => 'JT630055', 'carrier_title' => 'J&T Express'])->save();

    $document = new DOMDocument;
    @$document->loadHTML(get(route('admin.seller_workspace.orders'))->assertOk()->getContent());
    $xpath = new DOMXPath($document);
    $row = fn (Order $order, string $path) => $xpath->query('//article[@data-order="'.$order->increment_id.'"]'.$path);

    expect(trim($row($unpaid, '//span[@data-stage]')->item(0)->textContent))->toBe(trans('msp-admin-theme::app.orders.tabs.awaiting_payment'))
        ->and($row($unpaid, '//span[@data-stage]')->item(0)->getAttribute('title'))->toBe(trans('admin::order-status.unpaid_just_in'))
        ->and($row($unpaid, '//a[@data-action="remind"]')->item(0)->getAttribute('href'))->toStartWith('https://wa.me/60121111111?text=')
        ->and($row($unpaid, '//a[@data-action="remind"]')->item(0)->getAttribute('target'))->toBe('_blank')
        ->and(trim($row($paid, '//span[@data-stage]')->item(0)->textContent))->toBe(trans('msp-admin-theme::app.orders.status.awaiting-verification'))
        ->and($row($paid, '//a[@data-action="verify"]')->length)->toBe(1)
        ->and(trim($row($verified, '//span[@data-stage]')->item(0)->textContent))->toBe(trans('msp-admin-theme::app.orders.status.awaiting-packing'))
        ->and(trim($row($verified, '//a[@data-action="ship"]')->item(0)->textContent))->toBe(trans('msp-admin-theme::app.orders.actions.ship'))
        ->and(trim($row($packed, '//span[@data-stage]')->item(0)->textContent))->toBe(trans('msp-admin-theme::app.orders.status.to-ship'))
        ->and($row($packed, '//button[@data-action="mark-shipped"]')->item(0)->getAttribute('form'))->toBe('msp-ship-'.$packed->id)
        ->and($xpath->query('//form[@id="msp-ship-'.$packed->id.'"]//input[@name="workflow_status"][@value="handed_to_courier"]')->length)->toBe(1)
        ->and($xpath->query('//form[@id="msp-ship-'.$packed->id.'"]/ancestor::form')->length)->toBe(0)
        ->and($row($noAwb, '//a[@data-action="ship"]')->length)->toBe(1)
        ->and($row($noAwb, '//button[@data-action="mark-shipped"]')->length)->toBe(0);

    $this->from(route('admin.seller_workspace.orders', ['queue' => 'to_ship']))
        ->post(route('admin.sales.orders.workflow.update', $packed->id), ['workflow_status' => 'handed_to_courier', 'expected_status' => 'ready_to_ship', 'return_list' => 1])
        ->assertRedirect(route('admin.seller_workspace.orders', ['queue' => 'to_ship']));

    expect($packed->fresh()->workflow_status)->toBe('handed_to_courier');

    post(route('admin.sales.orders.workflow.update', $noAwb->id), ['workflow_status' => 'handed_to_courier', 'expected_status' => 'ready_to_ship', 'return_list' => 1])
        ->assertStatus(422);
});

it('sends Verify on a TnG order to the TnG payments page at its exact amount, and other orders to the order page', function () {
    mspListStudio();
    $this->loginAsAdmin();

    $tng = mspListOrder(Order::STATUS_PENDING, 'awaiting_verification', 'tngewallet', '0121111111');
    $bank = mspListOrder(Order::STATUS_PENDING, 'awaiting_verification', 'banktransfer', '0122222222');

    app(TngPaymentAmountRepository::class)->create(['order_id' => $tng->id, 'amount' => '3.60', 'extra_sen' => 0]);

    $document = new DOMDocument;
    @$document->loadHTML(get(route('admin.seller_workspace.orders'))->assertOk()->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//article[@data-order="'.$tng->increment_id.'"]//a[@data-action="verify"]')->item(0)->getAttribute('href'))->toBe(route('admin.seller_workspace.tng_payments', ['amount' => '3.60']))
        ->and($xpath->query('//article[@data-order="'.$bank->increment_id.'"]//a[@data-action="verify"]')->item(0)->getAttribute('href'))->toBe(route('admin.sales.orders.view', $bank->id));
});

it('finds orders by phone and AWB and filters by payment method and date', function () {
    mspListStudio();
    $this->loginAsAdmin();

    $tng = mspListOrder(Order::STATUS_PENDING, 'awaiting_verification', 'tngewallet', '0123456789');
    $bank = mspListOrder(Order::STATUS_PROCESSING, 'handed_to_courier', 'banktransfer', '0198765432');
    $old = mspListOrder(Order::STATUS_PROCESSING, 'confirmed', 'banktransfer', '0170000000', 'Ipoh', 40);

    Shipment::factory()->create(['order_id' => $bank->id])->forceFill(['track_number' => 'JT630012345678'])->save();

    expect(mspListNumbers(['search' => '3456789']))->toBe([$tng->increment_id])
        ->and(mspListNumbers(['search' => 'JT63001']))->toBe([$bank->increment_id])
        ->and(mspListNumbers(['payment' => 'banktransfer']))->toBe(collect([$bank->increment_id, $old->increment_id])->sort()->values()->all())
        ->and(mspListNumbers(['payment' => 'banktransfer', 'period' => '30d']))->toBe([$bank->increment_id]);

    get(route('admin.seller_workspace.orders', ['payment' => 'stripe']))->assertSessionHasErrors('payment');
    get(route('admin.seller_workspace.orders', ['period' => 'forever']))->assertSessionHasErrors('period');
});

it('prints neutral plain labels for the ticked orders, without product names', function () {
    mspListStudio();
    $this->loginAsAdmin();

    config(['manpleasure-jnt.sender.name' => 'MSP Store', 'manpleasure-jnt.parcel_description' => 'Personal care items']);

    $order = mspListOrder(Order::STATUS_PROCESSING, 'confirmed', 'banktransfer', '0123334444');

    OrderItem::factory()->create(['order_id' => $order->id, 'name' => 'Secret Product Name']);

    get(route('admin.msp_studio.orders.labels', ['ids' => [$order->id]]))
        ->assertOk()
        ->assertSee('Aiman Rahman')
        ->assertSee('12 Jalan Ampang')
        ->assertSee('0123334444')
        ->assertSee('MSP Store')
        ->assertSee('Personal care items')
        ->assertDontSee('Secret Product Name');

    get(route('admin.msp_studio.orders.labels'))->assertSessionHasErrors('ids');
    get(route('admin.msp_studio.orders.labels', ['ids' => range(1, 51)]))->assertSessionHasErrors('ids');
});

it('prints a packing list per order with each item, SKU and quantity to tick off', function () {
    mspListStudio();
    $this->loginAsAdmin();

    $order = mspListOrder(Order::STATUS_PROCESSING, 'confirmed', 'banktransfer', '0123334444', 'Ipoh');

    OrderItem::factory()->create(['order_id' => $order->id, 'name' => 'Grooming Kit', 'sku' => 'MSP-GK-01', 'qty_ordered' => 2]);

    $html = get(route('admin.msp_studio.orders.packing_list', ['ids' => [$order->id]]))->assertOk()->getContent();

    expect($html)->toContain('data-order="'.$order->increment_id.'"')
        ->toContain('Grooming Kit')
        ->toContain('data-sku="MSP-GK-01"')
        ->toContain('× 2')
        ->toContain('Ipoh')
        ->toContain(trans('msp-admin-theme::app.orders.packing.keep'));

    get(route('admin.msp_studio.orders.packing_list'))->assertSessionHasErrors('ids');
});

it('gives the bulk bar only to roles that may use it and refuses labels to the rest', function () {
    mspListStudio();
    app(MspStaffRolesSeeder::class)->run();

    $order = mspListOrder(Order::STATUS_PROCESSING, 'confirmed', 'banktransfer', '0125556666');

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => Role::query()->where('name', 'Orders & packing')->value('id')]));

    get(route('admin.seller_workspace.orders'))->assertOk()
        ->assertSee('class="msp-orders-btn is-light" data-msp-print>', false)
        ->assertSee('name="order_ids[]"', false);

    get(route('admin.msp_studio.orders.labels', ['ids' => [$order->id]]))->assertOk();
    get(route('admin.msp_studio.orders.packing_list', ['ids' => [$order->id]]))->assertOk();

    $viewer = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales', 'sales.workspace']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $viewer->id]));

    get(route('admin.seller_workspace.orders'))->assertOk()
        ->assertDontSee('class="msp-orders-btn is-light" data-msp-print>', false)
        ->assertDontSee('name="order_ids[]"', false);

    get(route('admin.msp_studio.orders.labels', ['ids' => [$order->id]]))->assertUnauthorized();
    get(route('admin.msp_studio.orders.packing_list', ['ids' => [$order->id]]))->assertUnauthorized();
});

it('shows a J&T delivery as J&T and names the shipping queue To ship', function () {
    mspListStudio();

    $order = mspListOrder(Order::STATUS_PENDING, 'awaiting_payment', 'tngewallet', '0123456789');
    $order->forceFill(['shipping_title' => 'Delivery (J&T Express) - Delivery (J&T Express)'])->save();

    $this->loginAsAdmin();

    $delivery = function (): array {
        $html = get(route('admin.seller_workspace.orders'))->assertOk()->getContent();
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $span = (new DOMXPath($document))->query('//div[contains(@class, "msp-orders-c-delivery")]/span[1]')->item(0);

        return [trim($span?->textContent ?? ''), $html];
    };

    [$text, $html] = $delivery();

    expect($text)->toBe('J&T')
        ->and($html)->not->toContain('Delivery (J&amp;T Express)')
        ->not->toContain('To ship (J&amp;T)')
        ->toContain(trans('msp-admin-theme::app.menu.links.to-ship'));

    $order->forceFill(['shipping_title' => 'Self pickup - Self pickup'])->save();

    expect($delivery()[0])->toBe('Self pickup - Self pickup');

    get(route('admin.seller_workspace.to_ship'))->assertOk()->assertDontSee('To ship (J&amp;T)', false)->assertSeeText(trans('admin::seller-workspace.titles.to_ship'));
});
