<?php

use App\Support\JntClient;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Models\ProductInventory;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Sales\Models\Shipment;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    Mail::fake();

    config(['responsecache.enabled' => false, 'manpleasure-jnt.driver' => 'manual']);
});

/**
 * A DuitNow order at the given workflow stage, paid unless it is still awaiting payment, with a product in stock.
 */
function toShipOrder(string $stage = 'confirmed', int $stock = 5, array $attributes = []): Order
{
    $customer = Customer::factory()->create();
    $product = (new ProductFaker)->getSimpleProductFactory()->create();
    $paid = $stage !== 'awaiting_payment';

    $order = Order::factory()->create(array_merge([
        'status' => $paid ? Order::STATUS_PROCESSING : Order::STATUS_PENDING,
        'workflow_status' => $stage,
        'customer_id' => $customer->id,
        'customer_email' => $customer->email,
        'customer_first_name' => $customer->first_name,
        'customer_last_name' => $customer->last_name,
        'grand_total' => 10,
        'base_grand_total' => 10,
        'grand_total_invoiced' => $paid ? 10 : 0,
        'base_grand_total_invoiced' => $paid ? 10 : 0,
        'grand_total_refunded' => 0,
        'base_grand_total_refunded' => 0,
        'base_currency_code' => core()->getBaseCurrencyCode(),
        'channel_currency_code' => core()->getCurrentCurrencyCode(),
        'order_currency_code' => core()->getCurrentCurrencyCode(),
    ], $attributes));

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => 'duitnowqr_manual']);

    foreach ([OrderAddress::ADDRESS_TYPE_BILLING, OrderAddress::ADDRESS_TYPE_SHIPPING] as $type) {
        OrderAddress::factory()->create([
            'order_id' => $order->id,
            'address_type' => $type,
            'first_name' => 'Aiman',
            'last_name' => 'Rahman',
            'address' => '12 Jalan Test',
            'country' => 'MY',
            'state' => 'Selangor',
            'city' => 'Petaling Jaya',
            'postcode' => '46000',
            'phone' => '0123456789',
        ]);
    }

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'name' => $product->name,
        'sku' => $product->sku,
        'type' => 'simple',
        'weight' => 0.5,
        'qty_ordered' => 1,
        'qty_invoiced' => $paid ? 1 : 0,
        'qty_shipped' => 0,
        'qty_refunded' => 0,
        'qty_canceled' => 0,
        'price' => 10,
        'base_price' => 10,
        'total' => 10,
        'base_total' => 10,
    ]);

    $source = $order->channel->inventory_sources->first();

    ProductInventory::query()->updateOrCreate(
        ['product_id' => $product->id, 'inventory_source_id' => $source->id, 'vendor_id' => 0],
        ['qty' => $stock]
    );

    return $order->fresh();
}

it('lists paid orders still to ship, oldest first, and leaves unpaid and shipped ones out', function () {
    $newer = toShipOrder('packing');
    $older = toShipOrder('confirmed', 5, ['created_at' => now()->subDays(2)]);
    $unpaid = toShipOrder('awaiting_payment');
    $handed = toShipOrder('handed_to_courier');

    $this->loginAsAdmin();

    $html = get(route('admin.seller_workspace.to_ship'))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.titles.to_ship'))
        ->assertSeeText(trans('admin::seller-workspace.to-ship.manual-help'))
        ->assertSee('name="awb['.$older->id.']"', false)
        ->assertSee('name="awb['.$newer->id.']"', false)
        ->assertDontSee('name="awb['.$unpaid->id.']"', false)
        ->assertDontSee('name="awb['.$handed->id.']"', false)
        ->assertDontSee(trans('admin::seller-workspace.to-ship.generate'))
        ->assertSee('href="'.route('admin.seller_workspace.to_ship').'"', false)
        ->getContent();

    expect(strpos($html, 'awb['.$older->id.']'))->toBeLessThan(strpos($html, 'awb['.$newer->id.']'));
});

it('ships an order with the typed AWB, deducts stock and moves it to handed over to courier', function () {
    $order = toShipOrder('ready_to_ship');
    $productId = $order->items->first()->product_id;

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.awb'), ['awb' => [$order->id => ' jt0001234567 ']])
        ->assertRedirect(route('admin.seller_workspace.to_ship'))
        ->assertSessionHas('to-ship-status', trans_choice('admin::seller-workspace.to-ship.shipped', 1, ['count' => 1]))
        ->assertSessionMissing('to-ship-errors');

    $shipment = Shipment::query()->where('order_id', $order->id)->sole();

    expect($shipment->track_number)->toBe('JT0001234567')
        ->and($shipment->carrier_title)->toBe('J&T Express')
        ->and((int) $shipment->total_qty)->toBe(1)
        ->and($order->fresh()->workflow_status)->toBe('handed_to_courier')
        ->and((int) $order->fresh()->items->first()->qty_shipped)->toBe(1)
        ->and((int) ProductInventory::query()->where('product_id', $productId)->sum('qty'))->toBe(4)
        ->and($order->comments()->latest('id')->first()->comment)->toContain('JT0001234567');

    get(route('admin.seller_workspace.to_ship'))->assertOk()->assertDontSee('name="awb['.$order->id.']"', false);
});

it('refuses an unpaid order, a used AWB and an order without stock, and saves nothing for them', function () {
    $unpaid = toShipOrder('awaiting_payment');
    $noStock = toShipOrder('confirmed', 0);
    $shipped = toShipOrder('confirmed');
    $second = toShipOrder('confirmed');

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.awb'), ['awb' => [$shipped->id => 'JT555']])->assertSessionHas('to-ship-status');

    post(route('admin.seller_workspace.to_ship.awb'), ['awb' => [$unpaid->id => 'JT100', $noStock->id => 'JT101', $second->id => 'jt555']])
        ->assertRedirect(route('admin.seller_workspace.to_ship'))
        ->assertSessionMissing('to-ship-status')
        ->assertSessionHas('to-ship-errors', [
            trans('admin::seller-workspace.to-ship.errors.not-paid', ['order' => $unpaid->increment_id]),
            trans('admin::seller-workspace.to-ship.errors.no-stock', ['order' => $noStock->increment_id, 'sku' => $noStock->items->first()->sku]),
            trans('admin::seller-workspace.to-ship.errors.awb-used', ['order' => $second->increment_id, 'awb' => 'JT555']),
        ]);

    expect(Shipment::query()->whereIn('order_id', [$unpaid->id, $noStock->id, $second->id])->count())->toBe(0)
        ->and($unpaid->fresh()->workflow_status)->toBe('awaiting_payment')
        ->and($noStock->fresh()->workflow_status)->toBe('confirmed')
        ->and($second->fresh()->workflow_status)->toBe('confirmed');
});

it('asks for an AWB first and rejects one with characters J&T never uses', function () {
    $order = toShipOrder();

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.awb'), ['awb' => [$order->id => '']])
        ->assertSessionHas('to-ship-warning', trans('admin::seller-workspace.to-ship.nothing-entered'));

    post(route('admin.seller_workspace.to_ship.awb'), ['awb' => [$order->id => 'JT1<script>']])
        ->assertSessionHasErrors('awb.'.$order->id);

    expect(Shipment::query()->where('order_id', $order->id)->exists())->toBeFalse();
});

it('refuses every To ship action to an admin without the To ship permission', function () {
    $order = toShipOrder();

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales', 'sales.orders', 'sales.workspace']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    get(route('admin.seller_workspace.to_ship'))->assertUnauthorized();
    post(route('admin.seller_workspace.to_ship.awb'), ['awb' => [$order->id => 'JT900']])->assertUnauthorized();
    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])->assertUnauthorized();

    expect(Shipment::query()->where('order_id', $order->id)->exists())->toBeFalse();
});

it('only generates J&T AWBs when the API driver is on', function () {
    $order = toShipOrder();

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])
        ->assertSessionHas('to-ship-error', trans('admin::seller-workspace.to-ship.errors.api-off'));

    expect(Shipment::query()->where('order_id', $order->id)->exists())->toBeFalse();
});

it('generates the AWB through J&T with a signed request and a neutral parcel description', function () {
    config(['manpleasure-jnt' => array_merge(config('manpleasure-jnt'), [
        'driver' => 'api',
        'base_url' => 'https://jnt.example.test',
        'create_order_path' => '/api/order/create',
        'api_account' => 'ACC1',
        'private_key' => 'secret-key',
        'customer_code' => 'CUST1',
        'parcel_description' => 'Personal care items',
    ])]);

    app()->forgetInstance(JntClient::class);

    Http::fake(['jnt.example.test/*' => Http::response(['code' => '1', 'msg' => 'success', 'data' => ['billCode' => 'jtapi777']])]);

    $order = toShipOrder();
    $unpaid = toShipOrder('awaiting_payment');

    $this->loginAsAdmin();

    get(route('admin.seller_workspace.to_ship'))->assertOk()->assertSeeText(trans('admin::seller-workspace.to-ship.generate'));

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id, $unpaid->id]])
        ->assertSessionHas('to-ship-status', trans_choice('admin::seller-workspace.to-ship.shipped', 1, ['count' => 1]))
        ->assertSessionHas('to-ship-errors', [trans('admin::seller-workspace.to-ship.errors.not-paid', ['order' => $unpaid->increment_id])]);

    expect(Shipment::query()->where('order_id', $order->id)->sole()->track_number)->toBe('JTAPI777')
        ->and(Shipment::query()->where('order_id', $unpaid->id)->exists())->toBeFalse();

    Http::assertSentCount(1);

    Http::assertSent(function (HttpRequest $request) use ($order) {
        $bizContent = $request['bizContent'];
        $payload = json_decode($bizContent, true);

        return $request->url() === 'https://jnt.example.test/api/order/create'
            && $request->header('apiAccount')[0] === 'ACC1'
            && $request->header('digest')[0] === base64_encode(md5($bizContent.'secret-key', true))
            && $payload['goodsName'] === 'Personal care items'
            && $payload['txlogisticId'] === 'MSP'.$order->increment_id
            && ! str_contains($bizContent, $order->items->first()->name);
    });
});

it('creates no shipment when J&T refuses the request', function () {
    config(['manpleasure-jnt' => array_merge(config('manpleasure-jnt'), [
        'driver' => 'api',
        'base_url' => 'https://jnt.example.test',
        'create_order_path' => '/api/order/create',
        'api_account' => 'ACC1',
        'private_key' => 'secret-key',
        'customer_code' => 'CUST1',
    ])]);

    app()->forgetInstance(JntClient::class);

    Http::fake(['jnt.example.test/*' => Http::response(['code' => '0', 'msg' => 'Invalid postcode'], 200)]);

    $order = toShipOrder();

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])
        ->assertSessionHas('to-ship-errors', [trans('admin::seller-workspace.to-ship.errors.jnt', ['order' => $order->increment_id, 'message' => 'Invalid postcode'])]);

    expect(Shipment::query()->where('order_id', $order->id)->exists())->toBeFalse()
        ->and($order->fresh()->workflow_status)->toBe('confirmed');
});

it('shows the Needs attention tiles with what is waiting and where to deal with it', function () {
    toShipOrder('confirmed');
    toShipOrder('awaiting_payment', 5, ['created_at' => now()->subHours(30)]);
    toShipOrder('awaiting_payment');

    $this->loginAsAdmin();

    $html = get(route('admin.seller_workspace.overview'))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.side.attention'))
        ->assertSeeText(trans('admin::seller-workspace.attention.to-ship'))
        ->assertSeeText(trans('admin::seller-workspace.attention.unpaid', ['hours' => 24]))
        ->assertSee('href="'.route('admin.seller_workspace.to_ship').'"', false)
        ->assertSee('href="'.route('admin.seller_workspace.reviews', ['status' => 'pending']).'"', false)
        ->getContent();

    expect($html)->toMatch('/data-field="attention\.to-ship">\s*<span class="msp-tile__count">[1-9]/')
        ->toMatch('/data-field="attention\.unpaid">\s*<span class="msp-tile__count">[1-9]/');
});

it('renders the admin in the light ivory theme with the self-hosted Inter font', function () {
    $this->loginAsAdmin();

    $html = get(route('admin.sales.orders.index'))->assertOk()->getContent();

    expect($html)->not->toMatch('/<html[^>]*class="dark"/')
        ->toContain('--msp-ground: #f5f2ec')
        ->toContain('themes/shop/manpleasure/fonts/inter-latin.woff2')
        ->not->toContain('--lux-navy');
});
