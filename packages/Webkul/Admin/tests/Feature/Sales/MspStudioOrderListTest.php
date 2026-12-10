<?php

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

    return collect(iterator_to_array((new DOMXPath($document))->query('//tr[@data-order]')))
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

    expect($tabs)->toBe(['to_verify', 'to_ship', 'shipping', 'delivered', 'returns', 'awaiting_payment', 'failed_delivery', 'all'])
        ->and(trim($xpath->query('//a[@data-tab="to_verify"]/span')->item(0)->textContent))->toBe('1')
        ->and($xpath->query('//tr[@data-order="'.$verify->increment_id.'"]//a[@data-action="verify"]')->length)->toBe(1)
        ->and($xpath->query('//tr[@data-order="'.$ship->increment_id.'"]//a[@data-action="ship"]')->length)->toBe(1)
        ->and($html)->toContain('Kuala Lumpur')
        ->toContain('Tngewallet');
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

it('gives the bulk bar only to roles that may use it and refuses labels to the rest', function () {
    mspListStudio();
    app(MspStaffRolesSeeder::class)->run();

    $order = mspListOrder(Order::STATUS_PROCESSING, 'confirmed', 'banktransfer', '0125556666');

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => Role::query()->where('name', 'Orders & packing')->value('id')]));

    get(route('admin.seller_workspace.orders'))->assertOk()
        ->assertSee('class="msp-orders-btn is-light" data-msp-print>', false)
        ->assertSee('name="order_ids[]"', false);

    get(route('admin.msp_studio.orders.labels', ['ids' => [$order->id]]))->assertOk();

    $viewer = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales', 'sales.workspace']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $viewer->id]));

    get(route('admin.seller_workspace.orders'))->assertOk()
        ->assertDontSee('class="msp-orders-btn is-light" data-msp-print>', false)
        ->assertDontSee('name="order_ids[]"', false);

    get(route('admin.msp_studio.orders.labels', ['ids' => [$order->id]]))->assertUnauthorized();
});
