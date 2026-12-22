<?php

use App\Jobs\GenerateAwbForPaidOrder;
use App\Models\TngPaymentAmount;
use App\Models\TngPaymentNotification;
use App\Repositories\TngForwarderRepository;
use App\Repositories\TngPaymentAmountRepository;
use App\Repositories\TngPaymentNotificationRepository;
use App\Support\JntClient;
use App\Support\OrderWorkflow;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Product\Models\ProductInventory;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderComment;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Sales\Models\Shipment;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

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

it('gives each new TnG, DuitNow QR or bank transfer order an amount no other waiting order has, a sen less each time', function () {
    $first = placeTngOrder(10);
    $second = placeTngOrder(10);
    $third = placeTngOrder(10);
    $other = placeTngOrder(25.5);

    $duitNow = tngOrder(10, 'duitnowqr_manual');
    Event::dispatch('checkout.order.save.after', $duitNow);

    $bank = tngOrder(10, 'banktransfer');
    Event::dispatch('checkout.order.save.after', $bank);

    $duitNowAmount = app(TngPaymentAmountRepository::class)->forOrder($duitNow->id);

    $bankAmount = app(TngPaymentAmountRepository::class)->forOrder($bank->id);

    expect([$first->amount, $first->extra_sen])->toBe(['10.00', 0])
        ->and([$second->amount, $second->extra_sen])->toBe(['9.99', -1])
        ->and([$third->amount, $third->extra_sen])->toBe(['9.98', -2])
        ->and([$other->amount, $other->extra_sen])->toBe(['25.50', 0])
        ->and([$duitNowAmount?->amount, $duitNowAmount?->extra_sen])->toBe(['9.97', -3])
        ->and([$bankAmount?->amount, $bankAmount?->extra_sen])->toBe(['9.96', -4]);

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
        ->assertSeeText('RM9.99')
        ->assertSeeText(trans('admin::seller-workspace.tng-payments.less', ['sen' => 1]))
        ->assertSee(route('admin.sales.orders.view', $first->order_id).'"', false)
        ->assertDontSee(route('admin.sales.orders.view', $paid->order_id).'"', false)
        ->assertSeeText(trans('admin::seller-workspace.pages.tng_payments'));

    get(route('admin.seller_workspace.tng_payments', ['amount' => 'RM 9.99']))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.tng-payments.one-match'))
        ->assertSee(route('admin.sales.orders.view', $second->order_id).'"', false)
        ->assertDontSee(route('admin.sales.orders.view', $first->order_id).'"', false);

    get(route('admin.seller_workspace.tng_payments', ['amount' => '42']))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.tng-payments.no-match', ['amount' => 'RM42.00']));

    get(route('admin.seller_workspace.tng_payments', ['amount' => 'abc']))->assertRedirect();
});

it('confirms a matched payment: approves the pending receipt, invoices the order, notes who matched it and opens it to pack', function () {
    $amount = placeTngOrder(10);
    $order = $amount->order;

    $receipt = app(PaymentReceiptRepository::class)->create(['order_id' => $order->id, 'receipt_path' => 'receipts/tng.png', 'original_name' => 'tng.png', 'status' => 'pending']);
    $order->update(['workflow_status' => 'awaiting_verification']);

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_verification', 'amount' => '10.00'])
        ->assertRedirect(route('admin.sales.orders.view', $order->id))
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
        ->assertSeeText(trans('payment::app.tng-pay-exactly', ['amount' => 'RM9.99']))
        ->assertSeeText(trans('payment::app.tng-less-sen', ['sen' => 1]));
});

it('reads the one RM amount of a phone notification and nothing when there is none or more than one', function () {
    $repository = app(TngPaymentNotificationRepository::class);

    expect($repository->readAmount('You have received RM10.01 from ALI BIN ABU'))->toBe('10.01')
        ->and($repository->readAmount('Received rm 1,234.50 via DuitNow QR'))->toBe('1234.50')
        ->and($repository->readAmount('RM5.00 received. Your balance is RM5.00'))->toBe('5.00')
        ->and($repository->readAmount('RM5.00 received. Your balance is RM80.20'))->toBeNull()
        ->and($repository->readAmount('Your reload of 10.00 is successful'))->toBeNull()
        ->and($repository->readAmount('Received RM10.011'))->toBeNull();
});

it('refuses a phone notification without the current key and never names the order in its reply', function () {
    placeTngOrder(10);
    $second = placeTngOrder(10);

    postJson(route('tng.payment_notifications.store'), ['text' => 'Ka-ching! You just got paid RM9.99 received for CLICKBIZ ENTERPRISE.'])->assertUnauthorized();
    postJson(route('tng.payment_notifications.store'), ['text' => 'Ka-ching! You just got paid RM9.99 received for CLICKBIZ ENTERPRISE.'], ['Authorization' => 'Bearer tng_wrong'])->assertUnauthorized();

    $key = app(TngForwarderRepository::class)->issue(null);
    $headers = ['Authorization' => 'Bearer '.$key];

    post(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet'], $headers)->assertStatus(422);

    $reply = postJson(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet', 'text' => 'Ka-ching! You just got paid RM9.99 received for CLICKBIZ ENTERPRISE.', 'posted_at' => '1765000000000'], $headers)
        ->assertCreated()
        ->assertJson(['matched' => true, 'amount' => '9.99']);

    expect($reply->getContent())->not->toContain((string) $second->order->increment_id);

    postJson(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet', 'text' => 'Ka-ching! You just got paid RM9.99 received for CLICKBIZ ENTERPRISE.', 'posted_at' => '1765000000000'], $headers)->assertOk();

    expect(TngPaymentNotification::query()->count())->toBe(1)
        ->and(TngPaymentNotification::query()->first()->order_id)->toBe($second->order_id);

    $newKey = app(TngForwarderRepository::class)->issue(null);

    postJson(route('tng.payment_notifications.store'), ['text' => 'Ka-ching! You just got paid RM10.00 received for CLICKBIZ ENTERPRISE.'], $headers)->assertUnauthorized();
    postJson(route('tng.payment_notifications.store'), ['text' => 'Ka-ching! You just got paid RM10.00 received for CLICKBIZ ENTERPRISE.'], ['X-Forwarder-Key' => $newKey])->assertCreated();
});

it('puts the order a phone notification matched at the top for a one-tap confirm and lists the rest to check by hand', function () {
    config(['manpleasure-tng.auto_confirm' => false]);

    $first = placeTngOrder(10);
    $second = placeTngOrder(10);
    $forwarder = app(TngForwarderRepository::class);
    $forwarder->issue(null);
    $notifications = app(TngPaymentNotificationRepository::class);

    $matched = $notifications->record($forwarder->current(), 'TNG eWallet', 'You have received RM10.00 from AIMAN', '1');
    $unknown = $notifications->record($forwarder->current(), 'TNG eWallet', 'You have received RM77.70 from SOMEONE', '2');

    expect($matched->status)->toBe(TngPaymentNotification::STATUS_MATCHED)
        ->and($unknown->status)->toBe(TngPaymentNotification::STATUS_UNMATCHED);

    $this->loginAsAdmin();

    $html = get(route('admin.seller_workspace.tng_payments'))
        ->assertOk()
        ->assertSeeText('You have received RM10.00 from AIMAN')
        ->assertSeeText(trans('admin::seller-workspace.tng-payments.unmatched-title'))
        ->assertSeeText('RM77.70')
        ->getContent();

    expect(strpos($html, route('admin.sales.orders.view', $first->order_id).'"'))
        ->toBeLessThan(strpos($html, route('admin.sales.orders.view', $second->order_id).'"'));

    post(route('admin.seller_workspace.tng_payments.confirm', $first->order_id), ['expected_status' => 'awaiting_verification', 'amount' => '10.00'])
        ->assertSessionHas('tng-status');

    post(route('admin.seller_workspace.tng_payments.dismiss', $unknown->id))->assertSessionHas('tng-status');
    post(route('admin.seller_workspace.tng_payments.dismiss', $unknown->id))->assertSessionHas('tng-error');

    expect($matched->fresh()->status)->toBe(TngPaymentNotification::STATUS_CONFIRMED)
        ->and($unknown->fresh()->status)->toBe(TngPaymentNotification::STATUS_DISMISSED)
        ->and(Invoice::query()->where('order_id', $first->order_id)->count())->toBe(1);

    get(route('admin.seller_workspace.tng_payments'))
        ->assertOk()
        ->assertDontSeeText(trans('admin::seller-workspace.tng-payments.unmatched-title'));
});

it('lets only the store owner create or turn off the phone key, and shows the key once', function () {
    $admin = $this->loginAsAdmin();

    config(['manpleasure-updates.owner_ids' => []]);

    post(route('admin.seller_workspace.tng_payments.forwarder'))->assertForbidden();
    delete(route('admin.seller_workspace.tng_payments.forwarder.revoke'))->assertForbidden();

    get(route('admin.seller_workspace.tng_payments'))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.tng-payments.forwarder-owner-only'));

    config(['manpleasure-updates.owner_ids' => [(int) $admin->id]]);

    post(route('admin.seller_workspace.tng_payments.forwarder'))->assertSessionHas('tng-forwarder-key');

    $key = session('tng-forwarder-key');

    expect(app(TngForwarderRepository::class)->findByToken($key))->not->toBeNull();

    get(route('admin.seller_workspace.tng_payments'))->assertOk()->assertSee($key)->assertSee(route('tng.payment_notifications.store'));
    get(route('admin.seller_workspace.tng_payments'))->assertOk()->assertDontSee($key);

    delete(route('admin.seller_workspace.tng_payments.forwarder.revoke'))->assertSessionHas('tng-status');

    expect(app(TngForwarderRepository::class)->current())->toBeNull();

    postJson(route('tng.payment_notifications.store'), ['text' => 'You have received RM10.00'], ['Authorization' => 'Bearer '.$key])->assertUnauthorized();
});

it('keeps only payments received for the store payees and ignores every other phone notification', function () {
    Queue::fake();

    $order = placeTngOrder(10);
    $otherOrder = placeTngOrder(11);
    $headers = ['Authorization' => 'Bearer '.app(TngForwarderRepository::class)->issue(null)];

    foreach ([
        ['TNG eWallet', 'DuitNow Transfer is successful! You have successfully transferred RM100.00 to ALI.'],
        ['TNG eWallet', 'Ka-ching! You just got paid RM10.00 received for OTHER SHOP.'],
        ['TNG eWallet', 'Your eWallet balance is low. Reload now for CLICKBIZ ENTERPRISE.'],
        ['TNG eWallet', 'Your eWallet balance is low. Reload now for Four Gems Marketplace.'],
        ['TNG eWallet', 'Four Gems Marketplace received RM11.00. Balance RM100.00.'],
    ] as [$title, $text]) {
        postJson(route('tng.payment_notifications.store'), ['title' => $title, 'text' => $text], $headers)
            ->assertOk()
            ->assertExactJson(['ignored' => true]);
    }

    expect(TngPaymentNotification::query()->count())->toBe(0)
        ->and(OrderWorkflow::current($order->order->fresh()))->toBe('awaiting_payment')
        ->and(OrderWorkflow::current($otherOrder->order->fresh()))->toBe('awaiting_payment');

    postJson(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet', 'text' => 'Ka-ching! You just got paid RM'.$order->amount.' received for clickbiz   enterprise.'], $headers)
        ->assertCreated()
        ->assertJson(['matched' => true]);

    postJson(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet', 'text' => 'Ka-ching! You just got paid RM'.$otherOrder->amount.' received for FOUR  GEMS marketplace.'], $headers)
        ->assertCreated()
        ->assertJson(['matched' => true]);

    config(['manpleasure-tng.payee_aliases' => [' ', '']]);

    postJson(route('tng.payment_notifications.store'), ['text' => 'Ka-ching! You just got paid RM12.00 received for Four Gems Marketplace.'], $headers)
        ->assertOk()
        ->assertExactJson(['ignored' => true]);

    config(['manpleasure-tng.payee' => '']);

    postJson(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet', 'text' => 'You have received RM55.55 from AIMAN'], $headers)->assertCreated();

    expect(TngPaymentNotification::query()->count())->toBe(3);
});

it('moves the order a phone payment matched into payment verification when automatic confirmation is off', function () {
    Queue::fake();

    config(['msp-admin-theme.theme' => 'studio', 'manpleasure-tng.auto_confirm' => false]);
    AdminThemeServiceProvider::useStudioViews();

    $matched = placeTngOrder(10);
    $other = placeTngOrder(10);
    $headers = ['Authorization' => 'Bearer '.app(TngForwarderRepository::class)->issue(null)];
    $text = 'Ka-ching! You just got paid RM'.$matched->amount.' received for CLICKBIZ ENTERPRISE.';

    postJson(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet', 'text' => $text], $headers)->assertCreated();

    $order = $matched->order->fresh();

    expect(OrderWorkflow::current($order))->toBe('awaiting_verification')
        ->and(OrderWorkflow::current($other->order->fresh()))->toBe('awaiting_payment')
        ->and(OrderComment::query()->where('order_id', $order->id)->pluck('comment')->all())->toContain(trans('admin::seller-workspace.tng-payments.phone-note', ['amount' => 'RM'.$matched->amount]));

    $this->loginAsAdmin();

    get(route('admin.msp_studio.payments'))
        ->assertOk()
        ->assertSee('#'.$order->increment_id)
        ->assertSeeText($text)
        ->assertDontSee('#'.$other->order->increment_id.'</a>', false);

    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_verification', 'amount' => $matched->amount, 'return_payments' => 1])
        ->assertSessionHas('tng-status');

    expect(OrderWorkflow::paymentVerified($order->fresh()))->toBeTrue()
        ->and(Invoice::query()->where('order_id', $order->id)->count())->toBe(1);

    postJson(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet', 'text' => $text, 'posted_at' => 'again'], $headers)->assertCreated();

    expect(OrderWorkflow::paymentVerified($order->fresh()))->toBeTrue();

    Queue::assertNotPushed(GenerateAwbForPaidOrder::class);
});

it('matches a phone payment to a DuitNow QR order by its exact amount and confirms it in one tap', function () {
    config(['msp-admin-theme.theme' => 'studio', 'manpleasure-tng.auto_confirm' => false]);
    AdminThemeServiceProvider::useStudioViews();

    placeTngOrder(10);
    $duitNow = tngOrder(10, 'duitnowqr_manual');
    Event::dispatch('checkout.order.save.after', $duitNow);
    $amount = app(TngPaymentAmountRepository::class)->forOrder($duitNow->id);
    $headers = ['Authorization' => 'Bearer '.app(TngForwarderRepository::class)->issue(null)];
    $text = 'Ka-ching! You just got paid RM'.$amount->amount.' received for CLICKBIZ ENTERPRISE.';

    expect($amount->amount)->toBe('9.99');

    postJson(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet', 'text' => $text], $headers)->assertCreated();

    expect(OrderWorkflow::current($duitNow->fresh()))->toBe('awaiting_verification');

    $this->loginAsAdmin();

    get(route('admin.msp_studio.payments'))
        ->assertOk()
        ->assertSee('#'.$duitNow->increment_id)
        ->assertSee('name="amount" value="9.99"', false);

    get(route('admin.sales.orders.view', $duitNow->id))
        ->assertOk()
        ->assertSee(route('admin.seller_workspace.tng_payments.confirm', $duitNow->id), false)
        ->assertSeeText(trans('msp-admin-theme::app.order.verify.received', ['amount' => 'RM9.99']));

    post(route('admin.seller_workspace.tng_payments.confirm', $duitNow->id), ['expected_status' => 'awaiting_verification', 'amount' => '9.99', 'return_payments' => 1])
        ->assertSessionHas('tng-status');

    expect(OrderWorkflow::paymentVerified($duitNow->fresh()))->toBeTrue()
        ->and(Invoice::query()->where('order_id', $duitNow->id)->count())->toBe(1);
});

it('shows a DuitNow QR customer the exact amount to pay on their order page', function () {
    placeTngOrder(10);
    $duitNow = tngOrder(10, 'duitnowqr_manual');
    Event::dispatch('checkout.order.save.after', $duitNow);

    $this->actingAs(Customer::query()->findOrFail($duitNow->customer_id), 'customer');

    get(route('shop.customers.account.orders.view', $duitNow->id))
        ->assertOk()
        ->assertSeeText(trans('payment::app.tng-pay-exactly', ['amount' => 'RM9.99']))
        ->assertSeeText(trans('payment::app.tng-less-sen', ['sen' => 1]))
        ->assertDontSeeText('TnG app');
});

it('follows the owner\'s scenes: a sen less for each waiting order with the same total, and a paid order frees its amount', function () {
    $first = placeTngOrder(19.90);
    $second = placeTngOrder(19.90);
    $third = placeTngOrder(19.90);

    expect([$first->amount, $second->amount, $third->amount])->toBe(['19.90', '19.89', '19.88']);

    $first->order->update(['workflow_status' => 'confirmed', 'status' => Order::STATUS_PROCESSING]);

    expect(placeTngOrder(19.90)->amount)->toBe('19.90')
        ->and(placeTngOrder(19.90)->amount)->toBe('19.87');
});

it('never asks for less than RM0.01 and keeps the total when no lower amount is free', function () {
    $first = placeTngOrder(0.02);
    $second = placeTngOrder(0.02);
    $third = placeTngOrder(0.02);

    expect([$first->amount, $second->amount, $third->amount])->toBe(['0.02', '0.01', '0.02'])
        ->and($third->extra_sen)->toBe(0);
});

it('shows the owner a bank transfer order\'s exact amount, but keeps it off the TnG payments page and phone matching', function () {
    config(['msp-admin-theme.theme' => 'studio']);
    AdminThemeServiceProvider::useStudioViews();

    $tng = placeTngOrder(10);
    $bank = tngOrder(10, 'banktransfer');
    Event::dispatch('checkout.order.save.after', $bank);

    expect(app(TngPaymentAmountRepository::class)->forOrder($bank->id)?->amount)->toBe('9.99')
        ->and(app(TngPaymentAmountRepository::class)->waiting()->pluck('order_id')->all())->toBe([$tng->order_id])
        ->and(app(TngPaymentAmountRepository::class)->waiting('9.99'))->toBeEmpty();

    $this->loginAsAdmin();

    get(route('admin.seller_workspace.tng_payments'))
        ->assertOk()
        ->assertDontSee(route('admin.sales.orders.view', $bank->id).'"', false);

    get(route('admin.sales.orders.view', $bank->id))
        ->assertOk()
        ->assertSeeText(trans('msp-admin-theme::app.order.verify.title', ['amount' => 'RM9.99']))
        ->assertDontSee(route('admin.seller_workspace.tng_payments.confirm', $bank->id), false);
});

it('shows a bank transfer customer the exact amount to pay on their order page', function () {
    placeTngOrder(10);
    $bank = tngOrder(10, 'banktransfer');
    Event::dispatch('checkout.order.save.after', $bank);

    $this->actingAs(Customer::query()->findOrFail($bank->customer_id), 'customer');

    get(route('shop.customers.account.orders.view', $bank->id))
        ->assertOk()
        ->assertSeeText(trans('payment::app.tng-pay-exactly', ['amount' => 'RM9.99']))
        ->assertSeeText(trans('payment::app.tng-less-sen', ['sen' => 1]));
});

/**
 * Put the products of an order in stock in its channel's inventory source.
 */
function stockTngOrder(Order $order, int $qty = 5): void
{
    $source = $order->channel->inventory_sources->first();

    foreach ($order->items as $item) {
        ProductInventory::query()->updateOrCreate(
            ['product_id' => $item->product_id, 'inventory_source_id' => $source->id, 'vendor_id' => 0],
            ['qty' => $qty]
        );
    }
}

/**
 * Turn on the J&T API with a fake account, so Generate AWB asks J&T.
 */
function useFakeJnt(): void
{
    config([
        'manpleasure-easyparcel.enabled' => false,
        'manpleasure-jnt' => array_merge(config('manpleasure-jnt'), [
            'driver' => 'api',
            'base_url' => 'https://jnt.example.test',
            'create_order_path' => '/api/order/create',
            'api_account' => 'ACC1',
            'private_key' => 'secret-key',
            'customer_code' => 'CUST1',
        ]),
    ]);

    app()->forgetInstance(JntClient::class);
}

it('marks the order a phone payment matched as paid and invoiced at once and books its AWB in the background', function () {
    Queue::fake();

    $matched = placeTngOrder(10);
    $other = placeTngOrder(10);
    $headers = ['Authorization' => 'Bearer '.app(TngForwarderRepository::class)->issue(null)];
    $text = 'Ka-ching! You just got paid RM'.$matched->amount.' received for CLICKBIZ ENTERPRISE.';

    postJson(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet', 'text' => $text, 'posted_at' => '1'], $headers)
        ->assertCreated()
        ->assertExactJson(['matched' => true, 'paid' => true, 'amount' => $matched->amount]);

    $order = $matched->order->fresh();

    expect(OrderWorkflow::current($order))->toBe('confirmed')
        ->and($order->status)->toBe(Order::STATUS_PROCESSING)
        ->and(Invoice::query()->where('order_id', $order->id)->count())->toBe(1)
        ->and(OrderComment::query()->where('order_id', $order->id)->pluck('comment')->all())->toContain(trans('admin::seller-workspace.tng-payments.auto-note', ['amount' => 'RM'.$matched->amount]))
        ->and(TngPaymentNotification::query()->sole()->status)->toBe(TngPaymentNotification::STATUS_CONFIRMED)
        ->and(OrderWorkflow::current($other->order->fresh()))->toBe('awaiting_payment');

    Queue::assertPushed(GenerateAwbForPaidOrder::class, fn (GenerateAwbForPaidOrder $job) => $job->orderId === $order->id);

    postJson(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet', 'text' => $text, 'posted_at' => '1'], $headers)->assertOk();
    postJson(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet', 'text' => $text, 'posted_at' => '2'], $headers)
        ->assertCreated()
        ->assertJson(['matched' => false, 'paid' => false]);

    expect(Invoice::query()->where('order_id', $order->id)->count())->toBe(1);

    Queue::assertPushed(GenerateAwbForPaidOrder::class, 1);
});

it('marks a matched order paid but books no AWB when automatic AWB is off', function () {
    Queue::fake();

    config(['manpleasure-tng.auto_awb' => false]);

    $matched = placeTngOrder(10);
    $forwarder = app(TngForwarderRepository::class);
    $forwarder->issue(null);

    app(TngPaymentNotificationRepository::class)->record($forwarder->current(), 'TNG eWallet', 'Ka-ching! You just got paid RM'.$matched->amount.' received for CLICKBIZ ENTERPRISE.', '1');

    expect(OrderWorkflow::current($matched->order->fresh()))->toBe('confirmed');

    Queue::assertNotPushed(GenerateAwbForPaidOrder::class);
});

it('ships a phone-paid order with the AWB J&T issues, waiting in To ship to be packed', function () {
    useFakeJnt();

    Http::fake(['jnt.example.test/*' => Http::response(['code' => '1', 'msg' => 'success', 'data' => ['billCode' => 'jtauto123']])]);

    $matched = placeTngOrder(10);
    stockTngOrder($matched->order);
    $headers = ['Authorization' => 'Bearer '.app(TngForwarderRepository::class)->issue(null)];

    postJson(route('tng.payment_notifications.store'), ['title' => 'TNG eWallet', 'text' => 'Ka-ching! You just got paid RM'.$matched->amount.' received for CLICKBIZ ENTERPRISE.'], $headers)
        ->assertCreated()
        ->assertJson(['paid' => true]);

    $order = $matched->order->fresh();

    expect(Shipment::query()->where('order_id', $order->id)->sole()->track_number)->toBe('JTAUTO123')
        ->and(OrderWorkflow::current($order))->toBe('packing')
        ->and(OrderComment::query()->where('order_id', $order->id)->pluck('comment')->implode("\n"))->toContain(trans('admin::seller-workspace.to-ship.history-note-auto', ['awb' => 'JTAUTO123']));

    Http::assertSentCount(1);
});

it('notes on the order why its AWB was not made and leaves it paid on To ship', function () {
    useFakeJnt();

    Http::fake();

    $noStock = placeTngOrder(10);
    stockTngOrder($noStock->order, 0);
    $forwarder = app(TngForwarderRepository::class);
    $forwarder->issue(null);

    app(TngPaymentNotificationRepository::class)->record($forwarder->current(), 'TNG eWallet', 'Ka-ching! You just got paid RM'.$noStock->amount.' received for CLICKBIZ ENTERPRISE.', '1');

    $order = $noStock->order->fresh();
    $sku = $order->items->first()->sku;

    expect(OrderWorkflow::current($order))->toBe('confirmed')
        ->and(Shipment::query()->where('order_id', $order->id)->exists())->toBeFalse()
        ->and(OrderComment::query()->where('order_id', $order->id)->pluck('comment')->all())->toContain(trans('admin::seller-workspace.to-ship.auto-failed', [
            'reason' => trans('admin::seller-workspace.to-ship.errors.no-stock', ['order' => $order->increment_id, 'sku' => $sku]),
        ]));

    Http::assertNothingSent();

    config(['manpleasure-jnt.driver' => 'manual']);
    app()->forgetInstance(JntClient::class);

    $manual = placeTngOrder(20);
    stockTngOrder($manual->order);

    app(TngPaymentNotificationRepository::class)->record($forwarder->current(), 'TNG eWallet', 'Ka-ching! You just got paid RM'.$manual->amount.' received for CLICKBIZ ENTERPRISE.', '2');

    expect(OrderWorkflow::current($manual->order->fresh()))->toBe('confirmed')
        ->and(OrderComment::query()->where('order_id', $manual->order_id)->pluck('comment')->all())->toContain(trans('admin::seller-workspace.to-ship.auto-manual'));
});

it('gives the sen taken off as a payment code discount, so the order and its invoice total the amount paid', function () {
    placeTngOrder(19.90);
    $second = placeTngOrder(19.90);
    $order = $second->order->fresh(['items']);
    $item = $order->items->first();

    expect($second->amount)->toBe('19.89')
        ->and((float) $order->grand_total)->toBe(19.89)
        ->and((float) $order->base_grand_total)->toBe(19.89)
        ->and((float) $order->discount_amount)->toBe(0.01)
        ->and((float) $item->discount_amount)->toBe(0.01)
        ->and((float) $item->base_discount_amount)->toBe(0.01);

    $this->loginAsAdmin();

    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_payment', 'amount' => '19.89'])
        ->assertSessionHas('tng-status');

    $invoice = Invoice::query()->where('order_id', $order->id)->sole();

    expect((float) $invoice->grand_total)->toBe(19.89)
        ->and((float) $invoice->discount_amount)->toBe(0.01)
        ->and((float) $order->fresh()->grand_total_invoiced)->toBe(19.89)
        ->and((float) $order->fresh()->base_total_due)->toBeLessThanOrEqual(0.0);
});

it('takes the sen off the shipping when the items are fully discounted', function () {
    $attributes = [
        'shipping_amount' => 5, 'base_shipping_amount' => 5,
        'shipping_discount_amount' => 0, 'base_shipping_discount_amount' => 0,
        'discount_amount' => 10, 'base_discount_amount' => 10,
    ];

    foreach ([1, 2] as $copy) {
        $order = tngOrder(10, 'tngewallet', $attributes + ['grand_total' => 5, 'base_grand_total' => 5]);
        OrderItem::query()->where('order_id', $order->id)->update(['discount_amount' => 10, 'base_discount_amount' => 10]);
        Event::dispatch('checkout.order.save.after', $order->fresh());
    }

    $order = $order->fresh(['items']);

    expect(app(TngPaymentAmountRepository::class)->forOrder($order->id)->amount)->toBe('4.99')
        ->and((float) $order->grand_total)->toBe(4.99)
        ->and((float) $order->shipping_discount_amount)->toBe(0.01)
        ->and((float) $order->discount_amount)->toBe(10.01)
        ->and((float) $order->items->first()->discount_amount)->toBe(10.0);

    expect(app(PaymentReceiptRepository::class)->confirmMatchedPayment($order->id, 'awaiting_payment', 'paid'))->toBeTrue();

    expect((float) Invoice::query()->where('order_id', $order->id)->sole()->grand_total)->toBe(4.99);
});

it('leaves a total that no other waiting order has without any discount', function () {
    $only = placeTngOrder(12.30);
    $order = $only->order->fresh(['items']);

    expect($only->amount)->toBe('12.30')
        ->and((float) $order->grand_total)->toBe(12.30)
        ->and((float) $order->discount_amount)->toBe(0.0)
        ->and((float) $order->items->first()->discount_amount)->toBe(0.0);
});
