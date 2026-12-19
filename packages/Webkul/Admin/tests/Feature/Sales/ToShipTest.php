<?php

use App\Exceptions\ShipmentRefusedException;
use App\Models\EasyParcelBooking;
use App\Models\EasyParcelConnection;
use App\Repositories\EasyParcelConnectionRepository;
use App\Support\JntClient;
use App\Support\ToShipQueue;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

    config(['responsecache.enabled' => false, 'manpleasure-jnt.driver' => 'manual', 'manpleasure-easyparcel.enabled' => false]);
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

/**
 * Turn EasyParcel on with a Developer Hub app and a sender address, and connect the given kind of account unless told
 * not to.
 */
function useEasyParcel(?string $environment = 'sandbox', array $connection = []): void
{
    config([
        'manpleasure-easyparcel.enabled' => true,
        'manpleasure-easyparcel.client_id' => 'ep-client',
        'manpleasure-easyparcel.client_secret' => 'ep-secret',
        'manpleasure-jnt.sender' => [
            'name' => 'MSP Store',
            'phone' => '0311112222',
            'address' => "Lot 1\nJalan Gudang",
            'postcode' => '47300',
            'city' => 'Petaling Jaya',
            'state' => 'SGR',
        ],
        'manpleasure-jnt.parcel_description' => 'Personal care items',
    ]);

    if ($environment) {
        app(EasyParcelConnectionRepository::class)->replace(array_merge([
            'environment' => $environment,
            'account_name' => 'MSP Test',
            'access_token' => 'token-1',
            'refresh_token' => 'refresh-1',
            'expires_at' => now()->addHour(),
            'refresh_expires_at' => now()->addDays(30),
            'redirect_uri' => 'http://localhost/admin/easyparcel/callback',
        ], $connection));
    }
}

/**
 * A quotation of one EasyParcel service.
 */
function epQuotation(string $serviceId, string $courier, bool $pickup, float $price): array
{
    return [
        'courier' => ['service_id' => $serviceId, 'service_name' => $courier, 'courier_name' => $courier, 'is_pickup' => $pickup, 'is_dropoff' => ! $pickup],
        'pricing' => ['currency' => 'MYR', 'total_amount' => $price],
    ];
}

/**
 * EasyParcel's answer to a booked shipment, with or without its AWB.
 */
function epBooked(?string $awb = '630012345678'): array
{
    return ['status_code' => 200, 'message' => '1 request success, 0 request error.', 'data' => [[
        'order_details' => ['order_number' => 'EI-2612-AB12C', 'account_id' => 1],
        'pricing_breakdown' => ['currency_code' => 'MYR', 'total_paid_amount' => '7.50'],
        'shipments' => [[
            'status' => 'success',
            'shipment_number' => 'ES-2612-XY34Z',
            'courier' => 'J&T Express',
            'awb_number' => $awb,
            'awb_url' => $awb ? 'https://app.easyparcel.com/portal/v2/public/label/ES-2612-XY34Z/1?format=A4' : null,
            'tracking_url' => $awb ? 'https://app.easyparcel.com/tools/easytrack/details?courier=JT&awb='.$awb : null,
            'pricing_breakdown' => ['currency_code' => 'MYR', 'total_paid_amount' => '7.50'],
        ]],
    ]]];
}

/**
 * Fake EasyParcel's Open API: J&T pickup is quoted among other services, the wallet holds the given balance, and
 * submissions and shipment details answer with the given answers in turn. An answer that is null drops the connection.
 */
function fakeEasyParcel(array $submits = [], ?array $quotations = null, float $balance = 100, array $details = [], ?Closure $more = null): void
{
    $quotations ??= [
        epQuotation('EP-CS0A1', 'Ninja Van', true, 5.00),
        epQuotation('EP-CS0J2', 'J&T Express', false, 6.00),
        epQuotation('EP-CS0J3', 'J&T Express', true, 9.00),
        epQuotation('EP-CS0J1', 'J&T Express', true, 7.50),
    ];

    Http::fake(function (HttpRequest $request) use (&$submits, &$details, $quotations, $balance, $more) {
        $path = (string) parse_url($request->url(), PHP_URL_PATH);

        return match (true) {
            str_ends_with($path, '/oauth/token') => Http::response(['token_type' => 'Bearer', 'expires_in' => 36000, 'access_token' => 'token-2', 'refresh_token' => 'refresh-2', 'refresh_token_expires_in' => 31557600]),
            str_ends_with($path, '/account/get_account_information') => Http::response(['status_code' => 200, 'data' => ['account' => ['name' => 'Man Secret Pleasure', 'account_type' => 'Business']]]),
            str_ends_with($path, '/shipment/quotations') => Http::response(['status_code' => 200, 'message' => '1 request success, 0 request error.', 'data' => [['status' => 'success', 'quotations' => $quotations]]]),
            str_ends_with($path, '/wallet') => Http::response(['status_code' => 200, 'data' => ['wallet' => [['balance' => $balance, 'currency' => 'MYR']], 'free_credit_wallet' => [['balance' => 0, 'currency' => 'MYR']]]]),
            str_ends_with($path, '/shipment/submit_orders') => ($answer = array_shift($submits)) === null ? Http::failedConnection() : Http::response($answer),
            str_ends_with($path, '/shipment/details') => Http::response(['status_code' => 200, 'message' => 'success', 'data' => [['shipment_number' => 'ES-2612-XY34Z', 'shipment_details' => array_shift($details) ?? ['awb_number' => null]]]]),
            default => ($more ? $more($path, $request) : null) ?? Http::response([], 404),
        };
    });
}

/**
 * One parcel as EasyParcel's shipment list gives it.
 */
function epParcel(string $number, ?string $awb, int $status, string $receiver = 'Aiman Rahman'): array
{
    return [
        'shipment_number' => $number,
        'awb_number' => $awb,
        'awb_url' => $awb ? 'https://app.easyparcel.com/portal/v2/public/label/'.$number.'/1?format=A4' : null,
        'tracking_url' => $awb ? 'https://app.easyparcel.com/tools/easytrack/details?courier=JT&awb='.$awb : null,
        'shipment_status_code' => $status,
        'shipment_status' => 'Status '.$status,
        'coll_date' => '2026-12-20 00:00:00',
        'courier' => ['service_type' => 'J&T Express (Pick-Up)', 'courier_short_name' => 'J&T Express'],
        'receiver_details' => ['name' => $receiver, 'postal_code' => '46000'],
        'pricing' => ['currency_code' => 'MYR', 'price' => 7.5],
    ];
}

/**
 * Fake EasyParcel's Manage Parcel calls on top of the booking calls: the shipment list, the courier's tracking, and
 * cancellation answering each parcel with the given answers, success by default.
 */
function fakeEasyParcelParcels(array $parcels, array $cancelAnswers = [], ?string $next = null, array $submits = []): void
{
    fakeEasyParcel($submits, null, 42.5, [], function (string $path, HttpRequest $request) use ($parcels, $cancelAnswers, $next) {
        return match (true) {
            str_ends_with($path, '/shipment/list') => Http::response(['status_code' => 200, 'message' => 'success', 'data' => $parcels, 'pagination' => ['has_more' => $next !== null, 'next_shipment_number' => $next]]),
            str_ends_with($path, '/shipment/tracking_status') => Http::response(['status_code' => 200, 'data' => ['results' => collect($request['awb_numbers'])->map(fn ($awb) => [
                'status' => 'success',
                'awb_number' => $awb,
                'latest_tracking_status' => 'Parcel picked up by courier',
                'latest_event_date' => '2026-12-20 15:10:00',
                'status_log' => [
                    ['event_date' => '2026-12-20 15:10:00', 'shipment_status_code' => 3, 'tracking_status' => 'Parcel picked up by courier', 'location' => 'Ipoh Hub'],
                    ['event_date' => '2026-12-20 09:00:00', 'shipment_status_code' => 7, 'tracking_status' => 'Schedule In Arrangement', 'location' => null],
                ],
            ])->all()]]),
            str_ends_with($path, '/shipment/cancel') => Http::response(['status_code' => 200, 'message' => 'done', 'data' => collect($request['cancel_list'])->map(fn ($item) => [
                'status' => ($cancelAnswers[$item['shipment_number']] ?? null) ? 'error' : 'success',
                'message' => $cancelAnswers[$item['shipment_number']] ?? 'Shipment Cancelled',
                'shipment_number' => $item['shipment_number'],
            ])->all()]),
            default => null,
        };
    });
}

/**
 * The requests sent to an EasyParcel endpoint.
 */
function epSent(string $path): Collection
{
    return collect(Http::recorded())->map(fn ($pair) => $pair[0])->filter(fn (HttpRequest $request) => str_ends_with((string) parse_url($request->url(), PHP_URL_PATH), $path))->values();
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
        ->and($order->fresh()->workflow_status)->toBe('ready_to_ship')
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
    post(route('admin.seller_workspace.to_ship.parcels.cancel'), ['parcels' => ['ES-2612-XY34Z'], 'remark' => 'Test'])->assertUnauthorized();
    post(route('admin.seller_workspace.to_ship.parcels.refresh'))->assertUnauthorized();
    post(route('admin.seller_workspace.easyparcel.connect'), ['environment' => 'sandbox'])->assertUnauthorized();
    get(route('admin.seller_workspace.easyparcel.callback', ['code' => 'abc', 'state' => 'x']))->assertUnauthorized();
    post(route('admin.seller_workspace.easyparcel.disconnect'))->assertUnauthorized();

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

it('connects an EasyParcel account through its sign-in page, keeps the tokens encrypted and disconnects it', function () {
    useEasyParcel(null);
    fakeEasyParcel();

    $admin = $this->loginAsAdmin();

    config(['manpleasure-updates.owner_ids' => [(int) $admin->id]]);

    get(route('admin.seller_workspace.to_ship'))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.to-ship.ep-connect'));

    post(route('admin.seller_workspace.easyparcel.connect'), ['environment' => 'sandbox']);

    get(route('admin.seller_workspace.easyparcel.callback', ['code' => 'abc', 'state' => 'forged']))
        ->assertSessionHas('to-ship-error', trans('admin::seller-workspace.to-ship.errors.ep-state'));

    expect(EasyParcelConnection::query()->exists())->toBeFalse();

    $response = post(route('admin.seller_workspace.easyparcel.connect'), ['environment' => 'sandbox']);

    $state = session('easyparcel_oauth.state');

    expect($state)->toHaveLength(40)
        ->and($response->headers->get('Location'))->toBe('https://api.easyparcel.com/oauth/login?'.http_build_query([
            'client_id' => 'ep-client',
            'redirect_uri' => route('admin.seller_workspace.easyparcel.callback'),
            'state' => $state,
        ]));

    get(route('admin.seller_workspace.easyparcel.callback', ['code' => 'abc', 'state' => $state]))
        ->assertSessionHas('to-ship-status', trans('admin::seller-workspace.to-ship.ep-connected', [
            'account' => 'Man Secret Pleasure',
            'environment' => trans('admin::seller-workspace.to-ship.ep-environments.sandbox'),
        ]));

    $connection = EasyParcelConnection::query()->sole();

    expect($connection->environment)->toBe('sandbox')
        ->and($connection->access_token)->toBe('token-2')
        ->and($connection->refresh_token)->toBe('refresh-2')
        ->and(DB::table('easyparcel_connections')->value('access_token'))->not->toContain('token-2');

    Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://api.easyparcel.com/oauth/token'
        && $request->header('Authorization')[0] === 'Basic '.base64_encode('ep-client:ep-secret')
        && $request['grant_type'] === 'authorization_code'
        && $request['code'] === 'abc'
        && $request['redirect_uri'] === route('admin.seller_workspace.easyparcel.callback'));

    Http::assertSent(fn (HttpRequest $request) => $request->method() === 'GET'
        && $request->url() === 'https://api.easyparcel.com/open_api/2026-09/account/get_account_information'
        && $request->header('Authorization')[0] === 'Bearer token-2');

    get(route('admin.seller_workspace.to_ship'))
        ->assertOk()
        ->assertSeeText('Man Secret Pleasure')
        ->assertSeeText(trans('admin::seller-workspace.to-ship.ep-sandbox'));

    post(route('admin.seller_workspace.easyparcel.disconnect'))
        ->assertSessionHas('to-ship-status', trans('admin::seller-workspace.to-ship.ep-disconnected'));

    expect(EasyParcelConnection::query()->exists())->toBeFalse();
});

it('books the cheapest J&T pickup through EasyParcel, ships the order and lists its label', function () {
    useEasyParcel();
    fakeEasyParcel([epBooked()]);

    $order = toShipOrder();

    $this->loginAsAdmin();

    get(route('admin.seller_workspace.to_ship'))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.to-ship.generate-ep'));

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])
        ->assertSessionHas('to-ship-status', trans_choice('admin::seller-workspace.to-ship.shipped', 1, ['count' => 1]))
        ->assertSessionMissing('to-ship-errors');

    $shipment = Shipment::query()->where('order_id', $order->id)->sole();
    $booking = EasyParcelBooking::query()->where('order_id', $order->id)->sole();

    expect($shipment->track_number)->toBe('630012345678')
        ->and($order->fresh()->workflow_status)->toBe('ready_to_ship')
        ->and($booking->status)->toBe(EasyParcelBooking::SHIPPED)
        ->and($booking->mode)->toBe('sandbox')
        ->and($booking->ep_order_no)->toBe('EI-2612-AB12C')
        ->and($booking->parcel_no)->toBe('ES-2612-XY34Z')
        ->and($booking->service_id)->toBe('EP-CS0J1')
        ->and((float) $booking->price)->toBe(7.5)
        ->and($booking->request_body)->toBeNull()
        ->and($booking->label_url)->toBe('https://app.easyparcel.com/portal/v2/public/label/ES-2612-XY34Z/1?format=A4');

    expect(collect(Http::recorded())->reject(fn ($pair) => str_ends_with((string) parse_url($pair[0]->url(), PHP_URL_PATH), '/shipment/list')))->toHaveCount(3);

    $submit = epSent('/shipment/submit_orders')->sole();
    $shipmentRequest = $submit['shipment'][0];

    expect($submit->header('Authorization')[0])->toBe('Bearer token-1')
        ->and($submit->header('Idempotency-Key')[0])->toBe('MSP-sandbox-'.$order->increment_id.'-'.$booking->id)
        ->and($shipmentRequest['service_id'])->toBe('EP-CS0J1')
        ->and($shipmentRequest['reference'])->toBe('MSP'.$order->increment_id)
        ->and($shipmentRequest['collection_date'])->toBe(now()->toDateString())
        ->and($shipmentRequest['item'][0]['content'])->toBe('Personal care items')
        ->and($shipmentRequest['sender'])->toMatchArray(['phone_number' => '311112222', 'address_1' => 'Lot 1', 'address_2' => 'Jalan Gudang', 'subdivision_code' => 'MY-10'])
        ->and($shipmentRequest['receiver'])->toMatchArray(['name' => 'Aiman Rahman', 'phone_number' => '123456789', 'postcode' => '46000', 'subdivision_code' => 'MY-10'])
        ->and($shipmentRequest['feature'])->toBe(['sms_tracking' => false, 'email_tracking' => false, 'whatsapp_tracking' => false])
        ->and($submit->body())->not->toContain($order->items->first()->name);

    get(route('admin.seller_workspace.to_ship'))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.to-ship.ep-bookings'))
        ->assertSee('href="https://app.easyparcel.com/portal/v2/public/label/ES-2612-XY34Z/1?format=A4"', false)
        ->assertSeeText('ES-2612-XY34Z');
});

it('books nothing when the EasyParcel credit does not cover the J&T pickup', function () {
    useEasyParcel();
    fakeEasyParcel([epBooked()], null, 5);

    $order = toShipOrder();

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])
        ->assertSessionMissing('to-ship-status')
        ->assertSessionHas('to-ship-errors', [trans('admin::seller-workspace.to-ship.errors.ep-no-credit', [
            'order' => $order->increment_id,
            'price' => core()->formatBasePrice(7.5),
            'balance' => core()->formatBasePrice(5),
        ])]);

    expect(EasyParcelBooking::query()->where('order_id', $order->id)->exists())->toBeFalse()
        ->and(Shipment::query()->where('order_id', $order->id)->exists())->toBeFalse()
        ->and(epSent('/shipment/submit_orders'))->toBeEmpty();
});

it('sends a submission EasyParcel did not answer again with the same body and key, and books it once', function () {
    useEasyParcel();
    fakeEasyParcel([null, epBooked()]);

    $order = toShipOrder();

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])
        ->assertSessionHas('to-ship-errors', [trans('admin::seller-workspace.to-ship.errors.ep-submit-unknown', ['order' => $order->increment_id, 'minutes' => 2])]);

    $booking = EasyParcelBooking::query()->where('order_id', $order->id)->sole();

    expect($booking->status)->toBe(EasyParcelBooking::SUBMITTING)
        ->and($booking->request_body['shipment'][0]['service_id'])->toBe('EP-CS0J1');

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])
        ->assertSessionHas('to-ship-errors', [trans('admin::seller-workspace.to-ship.errors.ep-in-progress', ['order' => $order->increment_id])]);

    expect(epSent('/shipment/submit_orders'))->toHaveCount(1);

    $this->travel(3)->minutes();

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])
        ->assertSessionHas('to-ship-status');

    $submits = epSent('/shipment/submit_orders');

    expect(Shipment::query()->where('order_id', $order->id)->sole()->track_number)->toBe('630012345678')
        ->and($submits)->toHaveCount(2)
        ->and($submits[1]->body())->toBe($submits[0]->body())
        ->and($submits[1]->header('Idempotency-Key'))->toBe($submits[0]->header('Idempotency-Key'))
        ->and(epSent('/shipment/quotations'))->toHaveCount(1);
});

it('drops a booking EasyParcel rejected, so the order can be booked again', function () {
    useEasyParcel();
    fakeEasyParcel([['status_code' => 200, 'message' => '0 requests success, 1 request error.', 'data' => [[
        'order_details' => ['account_id' => 1],
        'shipments' => [['status' => 'error', 'errors' => ['The receiver postcode is invalid']]],
    ]]]]);

    $order = toShipOrder();

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])
        ->assertSessionHas('to-ship-errors', [trans('admin::seller-workspace.to-ship.errors.easyparcel', [
            'order' => $order->increment_id,
            'message' => 'The receiver postcode is invalid',
        ])]);

    expect(EasyParcelBooking::query()->where('order_id', $order->id)->exists())->toBeFalse()
        ->and(Shipment::query()->where('order_id', $order->id)->exists())->toBeFalse();
});

it('waits for the AWB of a paid EasyParcel booking without booking it again', function () {
    useEasyParcel();
    fakeEasyParcel([epBooked(null)], null, 100, [['awb_number' => null], [
        'awb_number' => '630099998888',
        'awb_url' => 'https://app.easyparcel.com/portal/v2/public/label/ES-2612-XY34Z/1?format=A4',
        'tracking_url' => 'https://app.easyparcel.com/tools/easytrack/details?courier=JT&awb=630099998888',
    ]]);

    $order = toShipOrder();

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])
        ->assertSessionHas('to-ship-errors', [trans('admin::seller-workspace.to-ship.errors.ep-awb-pending', ['order' => $order->increment_id, 'booking' => 'ES-2612-XY34Z'])]);

    expect(EasyParcelBooking::query()->where('order_id', $order->id)->sole()->status)->toBe(EasyParcelBooking::PAID);

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])
        ->assertSessionHas('to-ship-status');

    expect(Shipment::query()->where('order_id', $order->id)->sole()->track_number)->toBe('630099998888')
        ->and(epSent('/shipment/submit_orders'))->toHaveCount(1)
        ->and(epSent('/shipment/details'))->toHaveCount(2);
});

it('renews an expired EasyParcel access token with the refresh token before booking', function () {
    useEasyParcel('sandbox', ['expires_at' => now()->subMinute()]);
    fakeEasyParcel([epBooked()]);

    $order = toShipOrder();

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])
        ->assertSessionHas('to-ship-status');

    $token = epSent('/oauth/token')->sole();

    expect($token['grant_type'])->toBe('refresh_token')
        ->and($token['refresh_token'])->toBe('refresh-1')
        ->and(epSent('/shipment/quotations')->sole()->header('Authorization')[0])->toBe('Bearer token-2')
        ->and(EasyParcelConnection::query()->sole()->access_token)->toBe('token-2');
});

it('refuses an order EasyParcel quotes no J&T pickup for and keeps no booking', function () {
    useEasyParcel();
    fakeEasyParcel([], [epQuotation('EP-CS0A1', 'Ninja Van', true, 5.00), epQuotation('EP-CS0J2', 'J&T Express', false, 6.00)]);

    $order = toShipOrder();

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])
        ->assertSessionHas('to-ship-errors', [trans('admin::seller-workspace.to-ship.errors.ep-no-service', [
            'order' => $order->increment_id,
            'courier' => 'J&T',
            'postcode' => '46000',
        ])]);

    expect(EasyParcelBooking::query()->where('order_id', $order->id)->exists())->toBeFalse()
        ->and(Shipment::query()->where('order_id', $order->id)->exists())->toBeFalse();

    Http::assertSentCount(1);
});

it('refuses a sandbox EasyParcel account on the live store and calls nothing', function () {
    useEasyParcel();
    fakeEasyParcel([epBooked()]);

    $order = toShipOrder();

    app()->detectEnvironment(fn () => 'production');

    try {
        expect(fn () => app(ToShipQueue::class)->shipWithEasyParcel($order->id))
            ->toThrow(ShipmentRefusedException::class, trans('admin::seller-workspace.to-ship.errors.ep-sandbox-live'));
    } finally {
        app()->detectEnvironment(fn () => 'testing');
    }

    Http::assertNothingSent();

    expect(Shipment::query()->where('order_id', $order->id)->exists())->toBeFalse();
});

it('lets only the store owner connect or disconnect EasyParcel, even among full admins', function () {
    useEasyParcel(null);
    fakeEasyParcel();

    $this->loginAsAdmin();

    config(['manpleasure-updates.owner_ids' => []]);

    get(route('admin.seller_workspace.to_ship'))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.to-ship.ep-owner-only'))
        ->assertDontSee('action="'.route('admin.seller_workspace.easyparcel.connect').'"', false);

    post(route('admin.seller_workspace.easyparcel.connect'), ['environment' => 'sandbox'])->assertForbidden();
    get(route('admin.seller_workspace.easyparcel.callback', ['code' => 'abc', 'state' => 'x']))->assertForbidden();
    post(route('admin.seller_workspace.easyparcel.disconnect'))->assertForbidden();

    Http::assertNothingSent();
});

it('names the page Manage Parcel and lists the EasyParcel parcels by status with their order, tracking, label and the credit left', function () {
    useEasyParcel();
    fakeEasyParcelParcels([epParcel('ES-2612-XY34Z', '630012345678', 7), epParcel('ES-2612-OUT01', '630099999999', 4, 'Walk In')], [], 'ES-2612-OUT01', [epBooked()]);

    $order = toShipOrder();

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])->assertSessionMissing('to-ship-errors');

    $html = get(route('admin.seller_workspace.to_ship'))->assertOk()->getContent();

    expect($html)
        ->toContain(e(trans('admin::seller-workspace.titles.to_ship')))
        ->toContain('Manage Parcel')
        ->toContain(e(trans('admin::seller-workspace.manage-parcel.parcels')))
        ->toContain('data-msp-parcel="ES-2612-XY34Z"')
        ->toContain('#'.$order->increment_id)
        ->toContain(e(trans('admin::seller-workspace.manage-parcel.outside')))
        ->toContain('Parcel picked up by courier')
        ->toContain('Ipoh Hub')
        ->toContain('href="https://app.easyparcel.com/portal/v2/public/label/ES-2612-XY34Z/1?format=A4"')
        ->toContain(core()->formatBasePrice(42.5))
        ->toContain('name="parcels[]" value="ES-2612-XY34Z"')
        ->not->toContain('name="parcels[]" value="ES-2612-OUT01"')
        ->toContain('parcel_before=ES-2612-OUT01')
        ->not->toContain(e(trans('admin::seller-workspace.to-ship.ep-bookings')));

    get(route('admin.seller_workspace.to_ship', ['parcel_status' => 4]))->assertOk();

    expect(epSent('/shipment/list')->last()['shipment_status_code'])->toBe('4')
        ->and(epSent('/shipment/tracking_status')->first()['awb_numbers'])->toBe(['630012345678', '630099999999']);

    get(route('admin.seller_workspace.to_ship', ['parcel_status' => 9]))->assertSessionHasErrors('parcel_status');
});

it('keeps EasyParcel answers for a minute and reads them again on Refresh', function () {
    useEasyParcel();
    fakeEasyParcelParcels([epParcel('ES-2612-OUT01', null, 7)]);

    $this->loginAsAdmin();

    get(route('admin.seller_workspace.to_ship'))->assertOk();
    get(route('admin.seller_workspace.to_ship'))->assertOk();

    expect(epSent('/shipment/list'))->toHaveCount(1);

    post(route('admin.seller_workspace.to_ship.parcels.refresh'))->assertRedirect(route('admin.seller_workspace.to_ship'));

    get(route('admin.seller_workspace.to_ship'))->assertOk();

    expect(epSent('/shipment/list'))->toHaveCount(2);
});

it('cancels a parcel at EasyParcel and puts its order back to packing with its shipment undone and stock returned, ready to book again', function () {
    useEasyParcel();
    fakeEasyParcelParcels([epParcel('ES-2612-XY34Z', '630012345678', 7)], [], null, [epBooked(), epBooked('630055555555')]);

    $order = toShipOrder();
    $productId = $order->items->first()->product_id;

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])->assertSessionMissing('to-ship-errors');

    expect((int) ProductInventory::query()->where('product_id', $productId)->sum('qty'))->toBe(4)
        ->and($order->fresh()->workflow_status)->toBe('ready_to_ship');

    post(route('admin.seller_workspace.to_ship.parcels.cancel'), ['parcels' => ['ES-2612-XY34Z'], 'remark' => 'Customer changed the address'])
        ->assertRedirect(route('admin.seller_workspace.to_ship'))
        ->assertSessionHas('to-ship-status', trans_choice('admin::seller-workspace.manage-parcel.cancelled', 1, ['count' => 1, 'parcels' => 'ES-2612-XY34Z']))
        ->assertSessionMissing('to-ship-errors');

    $cancel = epSent('/shipment/cancel')->sole();

    expect($cancel['cancel_list'])->toBe([['shipment_number' => 'ES-2612-XY34Z', 'remark' => 'Customer changed the address']])
        ->and($cancel->header('Authorization')[0])->toBe('Bearer token-1')
        ->and(Shipment::query()->where('order_id', $order->id)->exists())->toBeFalse()
        ->and(EasyParcelBooking::query()->where('order_id', $order->id)->exists())->toBeFalse()
        ->and($order->fresh()->workflow_status)->toBe('packing')
        ->and($order->fresh()->status)->toBe(Order::STATUS_PROCESSING)
        ->and((int) $order->fresh()->items->first()->qty_shipped)->toBe(0)
        ->and((int) ProductInventory::query()->where('product_id', $productId)->sum('qty'))->toBe(5)
        ->and($order->comments()->latest('id')->first()->comment)->toContain('ES-2612-XY34Z')->toContain('Customer changed the address');

    get(route('admin.seller_workspace.to_ship'))->assertOk()->assertSee('name="awb['.$order->id.']"', false);

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])->assertSessionMissing('to-ship-errors');

    expect(Shipment::query()->where('order_id', $order->id)->sole()->track_number)->toBe('630055555555')
        ->and(epSent('/shipment/submit_orders'))->toHaveCount(2);
});

it('cancels nothing for an order already handed to the courier and leaves the order as it is when EasyParcel refuses', function () {
    useEasyParcel();
    fakeEasyParcelParcels([epParcel('ES-2612-XY34Z', '630012345678', 7)], ['ES-2612-XY34Z' => 'The shipment cancellation period is over'], null, [epBooked()]);

    $order = toShipOrder();

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.to_ship.generate'), ['order_ids' => [$order->id]])->assertSessionMissing('to-ship-errors');

    post(route('admin.seller_workspace.to_ship.parcels.cancel'), ['parcels' => ['ES-2612-XY34Z'], 'remark' => 'Wrong parcel'])
        ->assertSessionHas('to-ship-errors', [trans('admin::seller-workspace.manage-parcel.errors.refused', ['parcel' => 'ES-2612-XY34Z', 'message' => 'The shipment cancellation period is over'])])
        ->assertSessionMissing('to-ship-status');

    expect(Shipment::query()->where('order_id', $order->id)->exists())->toBeTrue()
        ->and($order->fresh()->workflow_status)->toBe('ready_to_ship');

    $order->forceFill(['workflow_status' => 'shipping'])->save();

    post(route('admin.seller_workspace.to_ship.parcels.cancel'), ['parcels' => ['ES-2612-XY34Z'], 'remark' => 'Wrong parcel'])
        ->assertSessionHas('to-ship-errors', [trans('admin::seller-workspace.manage-parcel.errors.handed-over', ['parcel' => 'ES-2612-XY34Z', 'order' => $order->increment_id])]);

    expect(epSent('/shipment/cancel'))->toHaveCount(1)
        ->and(Shipment::query()->where('order_id', $order->id)->exists())->toBeTrue();

    post(route('admin.seller_workspace.to_ship.parcels.cancel'), ['parcels' => ['not-a-parcel'], 'remark' => 'x'])->assertSessionHasErrors(['parcels.0', 'remark']);
});
