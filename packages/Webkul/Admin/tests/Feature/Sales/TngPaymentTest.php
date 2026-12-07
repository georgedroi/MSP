<?php

use App\Models\TngPaymentAmount;
use App\Repositories\TngPaymentAmountRepository;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderComment;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    Mail::fake();

    config(['responsecache.enabled' => false]);
});

/**
 * An unpaid order with the given payment method and total, placed by a new customer.
 */
function tngOrder(float $total = 10, string $method = 'tngewallet', array $attributes = []): Order
{
    $customer = Customer::factory()->create();
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $order = Order::factory()->create(array_merge([
        'status' => Order::STATUS_PENDING,
        'workflow_status' => 'awaiting_payment',
        'customer_id' => $customer->id,
        'customer_email' => $customer->email,
        'customer_first_name' => $customer->first_name,
        'customer_last_name' => $customer->last_name,
        'grand_total' => $total,
        'base_grand_total' => $total,
        'sub_total' => $total,
        'base_sub_total' => $total,
        'grand_total_invoiced' => 0,
        'base_grand_total_invoiced' => 0,
        'grand_total_refunded' => 0,
        'base_grand_total_refunded' => 0,
        'base_currency_code' => core()->getBaseCurrencyCode(),
        'channel_currency_code' => core()->getCurrentCurrencyCode(),
        'order_currency_code' => core()->getCurrentCurrencyCode(),
    ], $attributes));

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => $method]);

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
        'qty_invoiced' => 0,
        'qty_shipped' => 0,
        'qty_refunded' => 0,
        'qty_canceled' => 0,
        'price' => $total,
        'base_price' => $total,
        'total' => $total,
        'base_total' => $total,
    ]);

    return $order->fresh();
}

/**
 * Place a TnG order the way checkout does, so it gets its exact amount, and return that amount.
 */
function placeTngOrder(float $total = 10, array $attributes = []): TngPaymentAmount
{
    $order = tngOrder($total, 'tngewallet', $attributes);

    Event::dispatch('checkout.order.save.after', $order);

    return app(TngPaymentAmountRepository::class)->forOrder($order->id);
}

it('gives each new TnG order an amount no other waiting TnG order has, and none to other payment methods', function () {
    $first = placeTngOrder(10);
    $second = placeTngOrder(10);
    $third = placeTngOrder(10);
    $other = placeTngOrder(25.5);

    $duitNow = tngOrder(10, 'duitnowqr_manual');
    Event::dispatch('checkout.order.save.after', $duitNow);

    expect([$first->amount, $first->extra_sen])->toBe(['10.00', 0])
        ->and([$second->amount, $second->extra_sen])->toBe(['10.01', 1])
        ->and([$third->amount, $third->extra_sen])->toBe(['10.02', 2])
        ->and([$other->amount, $other->extra_sen])->toBe(['25.50', 0])
        ->and(app(TngPaymentAmountRepository::class)->forOrder($duitNow->id))->toBeNull();

    Event::dispatch('checkout.order.save.after', $first->order);

    expect(TngPaymentAmount::query()->where('order_id', $first->order_id)->count())->toBe(1);
});

it('frees the amount of a paid, cancelled or week-old unpaid order for a new order', function () {
    $paid = placeTngOrder(10);
    $paid->order->update(['workflow_status' => 'confirmed', 'status' => Order::STATUS_PROCESSING]);

    $cancelled = placeTngOrder(10);
    $cancelled->order->update(['status' => Order::STATUS_CANCELED]);

    $old = placeTngOrder(10);
    Order::query()->whereKey($old->order_id)->update(['created_at' => now()->subDays(8)]);

    expect($cancelled->amount)->toBe('10.00')
        ->and($old->amount)->toBe('10.00')
        ->and(placeTngOrder(10)->amount)->toBe('10.00');
});

it('lists the TnG orders waiting for payment and finds the one with the amount received', function () {
    $first = placeTngOrder(10);
    $second = placeTngOrder(10);
    $paid = placeTngOrder(42);
    $paid->order->update(['workflow_status' => 'confirmed', 'status' => Order::STATUS_PROCESSING]);

    $this->loginAsAdmin();

    get(route('admin.seller_workspace.tng_payments'))
        ->assertOk()
        ->assertSeeText('RM10.00')
        ->assertSeeText('RM10.01')
        ->assertSee(route('admin.sales.orders.view', $first->order_id).'"', false)
        ->assertDontSee(route('admin.sales.orders.view', $paid->order_id).'"', false)
        ->assertSeeText(trans('admin::seller-workspace.pages.tng_payments'));

    get(route('admin.seller_workspace.tng_payments', ['amount' => 'RM 10.01']))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.tng-payments.one-match'))
        ->assertSee(route('admin.sales.orders.view', $second->order_id).'"', false)
        ->assertDontSee(route('admin.sales.orders.view', $first->order_id).'"', false);

    get(route('admin.seller_workspace.tng_payments', ['amount' => '42']))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.tng-payments.no-match', ['amount' => 'RM42.00']));

    get(route('admin.seller_workspace.tng_payments', ['amount' => 'abc']))->assertRedirect();
});

it('confirms a matched payment: approves the pending receipt, invoices the order and notes who matched it', function () {
    $amount = placeTngOrder(10);
    $order = $amount->order;

    $receipt = app(PaymentReceiptRepository::class)->create(['order_id' => $order->id, 'receipt_path' => 'receipts/tng.png', 'original_name' => 'tng.png', 'status' => 'pending']);
    $order->update(['workflow_status' => 'awaiting_verification']);

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_verification', 'amount' => '10.00'])
        ->assertRedirect(route('admin.seller_workspace.tng_payments'))
        ->assertSessionHas('tng-status');

    expect($order->fresh()->workflow_status)->toBe('confirmed')
        ->and($receipt->fresh()->status)->toBe('approved')
        ->and(Invoice::query()->where('order_id', $order->id)->count())->toBe(1)
        ->and(OrderComment::query()->where('order_id', $order->id)->where('comment', 'like', '%RM10.00 matched in the TnG app%')->exists())->toBeTrue();

    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_verification', 'amount' => '10.00'])
        ->assertSessionHas('tng-error');

    expect(Invoice::query()->where('order_id', $order->id)->count())->toBe(1);
});

it('confirms a matched payment without a receipt, and refuses a stale stage or a different amount', function () {
    $amount = placeTngOrder(10);
    $order = $amount->order;

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_verification', 'amount' => '10.00'])
        ->assertSessionHas('tng-error');

    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_payment', 'amount' => '10.01'])
        ->assertSessionHas('tng-error');

    expect($order->fresh()->workflow_status)->toBe('awaiting_payment')
        ->and(Invoice::query()->where('order_id', $order->id)->exists())->toBeFalse();

    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_payment', 'amount' => '10.00'])
        ->assertSessionHas('tng-status');

    expect($order->fresh()->workflow_status)->toBe('confirmed')
        ->and(Invoice::query()->where('order_id', $order->id)->count())->toBe(1);
});

it('refuses the TnG payments page without its permission and confirming without the workflow permission', function () {
    $order = placeTngOrder(10)->order;

    $none = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales', 'sales.orders', 'sales.workspace']]);
    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $none->id]));

    get(route('admin.seller_workspace.tng_payments'))->assertUnauthorized();
    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_payment', 'amount' => '10.00'])->assertUnauthorized();

    $viewOnly = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales', 'sales.orders', 'sales.tng_payments']]);
    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $viewOnly->id]));

    get(route('admin.seller_workspace.tng_payments'))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.tng-payments.no-permission'))
        ->assertDontSeeText(trans('admin::seller-workspace.tng-payments.confirm'));

    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_payment', 'amount' => '10.00'])->assertForbidden();

    expect($order->fresh()->workflow_status)->toBe('awaiting_payment');
});

it('shows the customer the exact amount to pay on their order page', function () {
    placeTngOrder(10);
    $amount = placeTngOrder(10);
    $order = $amount->order;

    $this->actingAs(Customer::query()->findOrFail($order->customer_id), 'customer');

    get(route('shop.customers.account.orders.view', $order->id))
        ->assertOk()
        ->assertSeeText(trans('payment::app.tng-pay-exactly', ['amount' => 'RM10.01']))
        ->assertSeeText(trans('payment::app.tng-extra-sen', ['sen' => 1]));
});
