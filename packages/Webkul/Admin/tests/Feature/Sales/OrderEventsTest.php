<?php

use App\Models\OrderEvent;
use App\Models\TngPaymentNotification;
use App\Repositories\OrderEventRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Sales\Repositories\OrderRepository;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function () {
    Mail::fake();

    config(['responsecache.enabled' => false]);
});

/**
 * A DuitNow order waiting for payment, with addresses and one item so the order page renders.
 */
function eventsOrder(): Order
{
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $order = Order::factory()->create([
        'status' => Order::STATUS_PENDING,
        'workflow_status' => 'awaiting_payment',
        'grand_total' => 10,
        'base_grand_total' => 10,
        'sub_total' => 10,
        'base_sub_total' => 10,
    ]);

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => 'duitnowqr_manual', 'method_title' => 'DuitNow QR']);

    foreach ([OrderAddress::ADDRESS_TYPE_BILLING, OrderAddress::ADDRESS_TYPE_SHIPPING] as $type) {
        OrderAddress::factory()->create([
            'order_id' => $order->id,
            'address_type' => $type,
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
        'name' => 'Events Test Item',
        'sku' => $product->sku,
        'type' => 'simple',
        'qty_ordered' => 1,
        'price' => 10,
        'base_price' => 10,
        'total' => 10,
        'base_total' => 10,
    ]);

    return $order->fresh();
}

/**
 * The type and detail of each recorded event of an order, oldest first.
 */
function eventsOf(Order $order): array
{
    return app(OrderEventRepository::class)->forOrder($order->id)
        ->map(fn (OrderEvent $event) => [$event->type, $event->detail])
        ->all();
}

it('records each stage change and a cancellation with the time it happened', function () {
    $order = eventsOrder();

    expect(eventsOf($order))->toBe([]);

    app(OrderRepository::class)->update(['workflow_status' => 'awaiting_verification'], $order->id);
    app(OrderRepository::class)->update(['workflow_status' => 'awaiting_verification'], $order->id);
    app(OrderRepository::class)->update(['status' => Order::STATUS_CANCELED], $order->id);

    expect(eventsOf($order))->toBe([
        [OrderEvent::TYPE_STAGE, 'awaiting_verification'],
        [OrderEvent::TYPE_STAGE, 'cancelled'],
    ]);

    $event = app(OrderEventRepository::class)->forOrder($order->id)->first();

    expect($event->created_at)->not->toBeNull()
        ->and($event->label())->toBe(trans('admin::order-status.awaiting_verification'));
});

it('records a payment notification and its match for the matched order only', function () {
    $order = eventsOrder();

    TngPaymentNotification::query()->create(['text' => 'Received RM10.03', 'amount' => '10.03', 'order_id' => $order->id, 'status' => TngPaymentNotification::STATUS_MATCHED, 'fingerprint' => str_repeat('a', 64)]);
    TngPaymentNotification::query()->create(['text' => 'Received RM99.00', 'amount' => '99.00', 'order_id' => null, 'status' => TngPaymentNotification::STATUS_UNMATCHED, 'fingerprint' => str_repeat('b', 64)]);

    expect(eventsOf($order))->toBe([
        [OrderEvent::TYPE_NOTIFICATION, 'RM10.03'],
        [OrderEvent::TYPE_MATCHED, 'RM10.03'],
    ])
        ->and(OrderEvent::query()->count())->toBe(2)
        ->and(app(OrderEventRepository::class)->forOrder($order->id)->last()->label())->toBe(trans('manpleasure.order-events.payment_matched', ['amount' => 'RM10.03']));
});

it('records a receipt upload', function () {
    $order = eventsOrder();

    app(PaymentReceiptRepository::class)->create(['order_id' => $order->id, 'receipt_path' => 'receipts/test.png', 'original_name' => 'test.png', 'status' => 'pending']);

    expect(eventsOf($order))->toBe([[OrderEvent::TYPE_RECEIPT, null]]);
});

it('tells the open dashboard and order list about the newest order event so they refresh on a payment or stage change', function () {
    $this->loginAsAdmin();

    $order = eventsOrder();

    $before = getJson(route('admin.seller_workspace.pulse'))->assertOk()->json('latest_event');

    app(OrderRepository::class)->update(['workflow_status' => 'awaiting_verification'], $order->id);

    expect(getJson(route('admin.seller_workspace.pulse'))->json('latest_event'))->toBeGreaterThan($before);
});

it('lists the timed order history on the studio order page and refreshes the order list in place', function () {
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();

    Cache::forget('msp-admin-theme.orders-badge');

    $this->loginAsAdmin();

    $order = eventsOrder();

    app(OrderRepository::class)->update(['workflow_status' => 'awaiting_verification'], $order->id);

    $event = app(OrderEventRepository::class)->forOrder($order->id)->first();

    expect(get(route('admin.sales.orders.view', $order->id))->assertOk()->getContent())
        ->toContain('data-msp-order-events')
        ->toContain('data-order="'.$order->id.'"')
        ->toContain(trans('manpleasure.order-events.placed'))
        ->toContain(e(trans('admin::order-status.awaiting_verification')))
        ->toContain(core()->formatDate($event->created_at, 'd M Y, h:i:s A'));

    expect(get(route('admin.seller_workspace.orders'))->assertOk()->getContent())
        ->toContain('data-msw-live="list"')
        ->toContain('data-msw-live="kpis"')
        ->toContain('data-msw-live="handovers"')
        ->toContain('latest_event');
});

it('watches a customer order page and the customer order list for a new event, with the timed history on the order page', function () {
    $customer = Customer::factory()->create();

    $order = eventsOrder();

    $order->forceFill(['customer_id' => $customer->id, 'is_guest' => 0])->save();

    app(OrderRepository::class)->update(['workflow_status' => 'awaiting_verification'], $order->id);

    $latest = app(OrderEventRepository::class)->latestIdFor($order->id);

    $html = view('manpleasure-admin::customer-order-receipt', ['order' => $order->fresh('payment'), 'receipts' => collect()])->render();

    expect($html)
        ->toContain(trans('manpleasure.order-events.title'))
        ->toContain(trans('manpleasure.order-events.placed'))
        ->toContain('data-msp-live-version="awaiting_verification:'.$latest.'"');

    $this->actingAs($customer, 'customer');

    expect(get(route('shop.customers.account.orders.index'))->assertOk()->getContent())
        ->toContain('data-msp-live-version="'.$latest.'"')
        ->toContain('const every = 15000;');
});
