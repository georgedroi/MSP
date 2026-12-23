<?php

use App\Repositories\OrderQueueRepository;
use App\Support\OrderWorkflow;
use App\Support\WhatsAppMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Webkul\Admin\Mail\Order\ReceiptUploadedNotification;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Sales\Models\Shipment;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

beforeEach(function () {
    Storage::fake('local');
    Mail::fake();
});

/**
 * Create an unpaid physical DuitNow order with invoiceable items.
 */
function createDuitNowWorkflowOrder(): Order
{
    $customer = Customer::factory()->create();
    $product = (new ProductFaker)->getSimpleProductFactory()->create();
    $order = Order::factory()->create([
        'customer_id' => $customer->id,
        'customer_email' => $customer->email,
        'customer_first_name' => $customer->first_name,
        'customer_last_name' => $customer->last_name,
        'grand_total' => 10,
        'base_grand_total' => 10,
        'grand_total_invoiced' => 0,
        'base_grand_total_invoiced' => 0,
        'grand_total_refunded' => 0,
        'base_grand_total_refunded' => 0,
        'sub_total' => 10,
        'base_sub_total' => 10,
        'sub_total_invoiced' => 0,
        'base_sub_total_invoiced' => 0,
        'base_currency_code' => core()->getBaseCurrencyCode(),
        'channel_currency_code' => core()->getCurrentCurrencyCode(),
        'order_currency_code' => core()->getCurrentCurrencyCode(),
    ]);
    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => 'duitnowqr_manual']);

    foreach ([OrderAddress::ADDRESS_TYPE_BILLING, OrderAddress::ADDRESS_TYPE_SHIPPING] as $type) {
        OrderAddress::factory()->create([
            'order_id' => $order->id,
            'address_type' => $type,
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'address' => 'Test address',
            'country' => 'US',
            'state' => 'CA',
            'city' => 'Test city',
            'postcode' => '10000',
            'phone' => '0123456789',
        ]);
    }

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'name' => $product->name,
        'sku' => $product->sku,
        'type' => 'simple',
        'price' => 10,
        'base_price' => 10,
        'total' => 10,
        'base_total' => 10,
    ]);

    return $order;
}

it('verifies a receipt, invoices once, prints an AWB and progresses through delivery', function (string $method) {
    $order = createDuitNowWorkflowOrder();
    $order->payment->update(['method' => $method]);

    $receipt = app(PaymentReceiptRepository::class)->uploadReceipt($order->id, UploadedFile::fake()->image('proof.png'));
    expect($order->fresh()->workflow_status)->toBe('awaiting_verification');

    $this->loginAsAdmin();
    post(route('admin.sales.receipts.approve', $receipt->id))->assertRedirect();
    expect($order->fresh()->workflow_status)->toBe('confirmed')
        ->and($order->invoices()->count())->toBe(1)
        ->and($order->items()->first()->qty_invoiced)->toEqual(1);
    post(route('admin.sales.receipts.approve', $receipt->id))->assertUnprocessable();
    expect($order->invoices()->count())->toBe(1);
    expect(fn () => app(InvoiceRepository::class)->create(['order_id' => $order->id, 'invoice' => ['items' => [$order->items->first()->id => 1]]]))->toThrow(ValidationException::class);
    expect($order->invoices()->count())->toBe(1);

    post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'confirmed', 'workflow_status' => 'packing', 'note' => 'Items checked'])->assertRedirect();
    post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'packing', 'workflow_status' => 'ready_to_ship'])->assertUnprocessable();
    post(route('admin.sales.orders.awb.upload', $order->id), ['awb' => UploadedFile::fake()->image('courier.png')])->assertRedirect();
    post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'packing', 'workflow_status' => 'ready_to_ship'])->assertRedirect();
    post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'ready_to_ship', 'workflow_status' => 'handed_to_courier'])->assertUnprocessable();

    Shipment::factory()->create(['order_id' => $order->id, 'carrier_title' => 'Test Courier', 'track_number' => 'QA123']);
    $order->items()->update(['qty_shipped' => 1]);

    foreach (['ready_to_ship' => 'handed_to_courier', 'handed_to_courier' => 'in_transit', 'in_transit' => 'out_for_delivery', 'out_for_delivery' => 'delivered'] as $from => $to) {
        post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => $from, 'workflow_status' => $to])->assertRedirect();
    }

    expect($order->fresh()->workflow_status)->toBe('delivered')
        ->and($order->comments()->count())->toBe(6);
    get(route('admin.sales.orders.awb.print', $order->id))->assertOk()->assertSee(route('admin.sales.orders.awb.image', $order->id), false);
    get(route('admin.sales.orders.awb.image', $order->id))->assertOk();
    get(route('admin.sales.orders.view', $order->id))->assertOk()->assertSeeText(trans('admin::order-status.delivered'));
    getJson(route('admin.sales.orders.index', ['workflow' => 'delivered']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonCount(1, 'records');
})->with(['duitnowqr_manual', 'banktransfer']);

it('shows the signed order page in the storefront theme with the WhatsApp number and no slip upload', function () {
    $order = createDuitNowWorkflowOrder();
    core()->getCurrentChannel()->theme = 'msp';
    config(['manpleasure-contact.whatsapp' => '601130731060', 'responsecache.enabled' => false]);

    expect(app('router')->getRoutes()->getByName('payment.orders.receipt.show')->gatherMiddleware())->toContain('shop')
        ->and(app('router')->getRoutes()->hasNamedRoute('payment.orders.receipt.upload'))->toBeFalse()
        ->and(app('router')->getRoutes()->hasNamedRoute('customer.orders.receipt.upload'))->toBeFalse();

    get(URL::temporarySignedRoute('payment.orders.receipt.show', now()->addDay(), ['id' => $order->id]))
        ->assertOk()
        ->assertSee('msp-theme', false)
        ->assertSee('class="msp-header"', false)
        ->assertSee('data-whatsapp-proof-number', false)
        ->assertSee('+60 11-3073 1060')
        ->assertDontSee('name="receipt"', false)
        ->assertDontSee('wa.me', false)
        ->assertDontSee('data:image/svg+xml', false);
});

it('requires signed guest order links and shows a rejected earlier slip with the WhatsApp step again', function (string $method) {
    $order = createDuitNowWorkflowOrder();
    $order->payment->update(['method' => $method]);
    $order->update(['is_guest' => 1, 'customer_id' => null]);
    config(['manpleasure-contact.whatsapp' => '601130731060']);
    $link = URL::temporarySignedRoute('payment.orders.receipt.show', now()->addDay(), ['id' => $order->id]);

    get(route('payment.orders.receipt.show', $order->id))->assertForbidden();
    get(URL::temporarySignedRoute('payment.orders.receipt.show', now()->subMinute(), ['id' => $order->id]))->assertForbidden();
    $this->withSession(['order_id' => $order->id])->get(route('shop.checkout.onepage.success'))->assertOk()
        ->assertDontSeeText(trans('payment::app.upload-receipt'));
    get($link)->assertOk()->assertSee('data-whatsapp-proof-number', false)->assertDontSee('name="receipt"', false);
    $first = app(PaymentReceiptRepository::class)->uploadReceipt($order->id, UploadedFile::fake()->image('first.png'));

    $this->loginAsAdmin();
    post(route('admin.sales.receipts.reject', $first->id), ['notes' => 'Reference does not match'])->assertRedirect();
    expect($order->fresh()->workflow_status)->toBe('payment_clarification');
    get($link)->assertOk()->assertSeeText('Reference does not match')->assertSee('data-whatsapp-proof-number', false);
    post(route('admin.sales.receipts.approve', $first->id))->assertUnprocessable();
    expect($order->fresh()->workflow_status)->toBe('payment_clarification');

    $other = createDuitNowWorkflowOrder();
    get(str_replace('/'.$order->id.'/receipt', '/'.$other->id.'/receipt', $link))->assertForbidden();
})->with(['duitnowqr_manual', 'banktransfer']);

it('refuses payment bypass, skipped steps, stale changes and terminal order updates', function (string $method) {
    $order = createDuitNowWorkflowOrder();
    $order->payment->update(['method' => $method]);

    expect(fn () => Event::dispatch('sales.shipment.save.before', ['order_id' => $order->id]))->toThrow(ValidationException::class);

    $this->loginAsAdmin();
    post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'awaiting_payment', 'workflow_status' => 'packing'])->assertUnprocessable();
    $order->update(['workflow_status' => 'confirmed']);
    post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'confirmed', 'workflow_status' => 'delivered'])->assertUnprocessable();
    post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'packing', 'workflow_status' => 'ready_to_ship'])->assertConflict();
    $order->update(['status' => Order::STATUS_CANCELED]);
    post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'cancelled', 'workflow_status' => 'packing'])->assertUnprocessable();
    expect($order->fresh()->workflow_status)->toBe('confirmed');
})->with(['duitnowqr_manual', 'banktransfer']);

it('refuses every customer slip upload and stores nothing', function (string $method) {
    $order = createDuitNowWorkflowOrder();
    $order->payment->update(['method' => $method]);
    $link = URL::temporarySignedRoute('payment.orders.receipt.show', now()->addDay(), ['id' => $order->id]);
    postJson($link, ['receipt' => UploadedFile::fake()->image('proof.png')])->assertMethodNotAllowed();
    $this->actingAs($order->customer, 'customer');
    postJson('/customer/account/orders/'.$order->id.'/receipt', ['receipt' => UploadedFile::fake()->image('proof.png')])->assertStatus(405);
    $this->actingAs(Customer::factory()->create(), 'customer');
    postJson('/customer/account/orders/'.$order->id.'/receipt', ['receipt' => UploadedFile::fake()->image('proof.png')])->assertStatus(405);
    expect(app(PaymentReceiptRepository::class)->findWhere(['order_id' => $order->id]))->toHaveCount(0)
        ->and(Storage::disk('local')->allFiles('receipts'))->toBe([])
        ->and($order->fresh()->workflow_status)->toBeNull();
})->with(['duitnowqr_manual', 'banktransfer']);

it('denies a read-only administrator payment and workflow mutations', function () {
    $order = createDuitNowWorkflowOrder();
    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales', 'sales.orders', 'sales.orders.view']]);
    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'awaiting_payment', 'workflow_status' => 'packing'])->assertClientError();
    post(route('admin.sales.receipts.approve', 1))->assertClientError();
    get(route('admin.sales.orders.awb.print', $order->id))->assertClientError();
    expect($order->fresh()->workflow_status)->toBeNull();
});

it('requires a reason for failed delivery and permits a recorded delivery retry', function () {
    $order = createDuitNowWorkflowOrder();
    $order->update(['status' => Order::STATUS_PROCESSING, 'workflow_status' => 'in_transit']);
    $this->loginAsAdmin();

    postJson(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'in_transit', 'workflow_status' => 'failed_to_deliver'])->assertUnprocessable();
    post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'in_transit', 'workflow_status' => 'failed_to_deliver', 'note' => 'Courier could not reach recipient'])->assertRedirect();
    post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'failed_to_deliver', 'workflow_status' => 'out_for_delivery'])->assertRedirect();

    expect($order->fresh()->workflow_status)->toBe('out_for_delivery')
        ->and($order->comments()->count())->toBe(2);
});

it('treats a fully invoiced order saved before the workflow as confirmed and lets it ship', function () {
    $order = createDuitNowWorkflowOrder();
    $order->update(['status' => Order::STATUS_PROCESSING, 'grand_total_invoiced' => 10, 'base_grand_total_invoiced' => 10]);
    $order->items()->update(['qty_invoiced' => 1]);

    expect($order->fresh()->workflow_status)->toBeNull()
        ->and(OrderWorkflow::current($order->fresh()))->toBe('confirmed');
    Event::dispatch('sales.shipment.save.before', ['order_id' => $order->id]);

    $this->loginAsAdmin();
    getJson(route('admin.sales.orders.index', ['workflow' => 'awaiting_payment']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonCount(0, 'records');
    expect(getJson(route('admin.sales.orders.index'), ['X-Requested-With' => 'XMLHttpRequest'])->json('records.0.status'))->toContain(trans('admin::order-status.order-confirmed'));
    post(route('admin.sales.orders.workflow.update', $order->id), ['expected_status' => 'confirmed', 'workflow_status' => 'packing'])->assertRedirect();
    expect($order->fresh()->workflow_status)->toBe('packing');
});

it('treats a shipped order saved before the workflow as handed to the courier', function () {
    $order = createDuitNowWorkflowOrder();
    $order->update(['status' => Order::STATUS_COMPLETED, 'grand_total_invoiced' => 10, 'base_grand_total_invoiced' => 10]);
    Shipment::factory()->create(['order_id' => $order->id, 'carrier_title' => 'Test Courier', 'track_number' => 'QA123']);

    expect(OrderWorkflow::current($order->fresh()))->toBe('handed_to_courier');
});

it('lets an administrator review a pending receipt saved before the workflow', function () {
    $order = createDuitNowWorkflowOrder();
    $receipt = app(PaymentReceiptRepository::class)->create(['order_id' => $order->id, 'receipt_path' => 'receipts/old.png', 'original_name' => 'old.png', 'status' => 'pending']);

    expect(OrderWorkflow::current($order->fresh()))->toBe('awaiting_verification');

    $this->loginAsAdmin();
    post(route('admin.sales.receipts.approve', $receipt->id))->assertRedirect();
    expect($order->fresh()->workflow_status)->toBe('confirmed')
        ->and($order->invoices()->count())->toBe(1);
});

it('keeps legacy receipt stages consistent across order details, filters and dashboard tasks', function (string $receiptStatus, string $stage, string $label, string $method) {
    $order = createDuitNowWorkflowOrder();
    $order->payment->update(['method' => $method]);
    app(PaymentReceiptRepository::class)->create(['order_id' => $order->id, 'receipt_path' => 'receipts/legacy.png', 'original_name' => 'legacy.png', 'status' => $receiptStatus]);
    $this->loginAsAdmin();

    expect(OrderWorkflow::current($order->fresh()))->toBe($stage);

    $records = collect(getJson(route('admin.sales.orders.index', ['workflow' => $stage]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->json('records'));
    expect($records->pluck('id')->all())->toContain($order->id)
        ->and(strip_tags($records->firstWhere('id', $order->id)['status']))->toBe(trans('admin::order-status.'.$label));

    getJson(route('admin.sales.orders.index', ['workflow' => 'awaiting_payment']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonCount(0, 'records');
    getJson(route('admin.sales.orders.index', ['queue' => 'awaiting_payment']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonCount(0, 'records');
    expect(app(OrderQueueRepository::class)->workflowCounts()[$stage])->toBe(1);
    get(route('admin.seller_workspace.orders', ['workflow' => $stage]))->assertOk()->assertViewHas('rows', fn ($rows) => $rows->firstWhere('id', $order->id)?->workspace_status === $stage);
})->with([
    'pending receipt' => ['pending', 'awaiting_verification', 'awaiting-verification'],
    'rejected receipt' => ['rejected', 'payment_clarification', 'payment-clarification'],
    'approved receipt' => ['approved', 'confirmed', 'order-confirmed'],
])->with(['duitnowqr_manual', 'banktransfer']);

it('counts a fully paid legacy order in fulfillment even when its last receipt was pending', function () {
    $order = createDuitNowWorkflowOrder();
    $order->update(['status' => Order::STATUS_PROCESSING, 'grand_total_invoiced' => 10, 'base_grand_total_invoiced' => 10]);
    app(PaymentReceiptRepository::class)->create(['order_id' => $order->id, 'receipt_path' => 'receipts/legacy.png', 'status' => 'pending']);
    $this->loginAsAdmin();

    expect(app(OrderQueueRepository::class)->workflowCounts()['confirmed'])->toBe(1)
        ->and(app(OrderQueueRepository::class)->workflowCounts()['awaiting_verification'])->toBe(0);
    getJson(route('admin.sales.orders.index', ['workflow' => 'confirmed']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonCount(1, 'records');
    getJson(route('admin.sales.orders.index', ['queue' => 'to_ship']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonCount(1, 'records');
});

it('uses the latest legacy receipt and preserves a saved or terminal workflow stage in every list', function () {
    $order = createDuitNowWorkflowOrder();
    $receipts = app(PaymentReceiptRepository::class);
    $receipts->create(['order_id' => $order->id, 'receipt_path' => 'receipts/old.png', 'status' => 'pending']);
    $receipts->create(['order_id' => $order->id, 'receipt_path' => 'receipts/latest.png', 'status' => 'rejected']);
    $this->loginAsAdmin();

    getJson(route('admin.sales.orders.index', ['workflow' => 'awaiting_verification']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonCount(0, 'records');
    getJson(route('admin.sales.orders.index', ['workflow' => 'payment_clarification']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonCount(1, 'records');

    $order->update(['workflow_status' => 'packing']);
    getJson(route('admin.sales.orders.index', ['workflow' => 'payment_clarification']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonCount(0, 'records');
    getJson(route('admin.sales.orders.index', ['workflow' => 'packing']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonCount(1, 'records');

    $order->update(['status' => Order::STATUS_CANCELED]);
    getJson(route('admin.sales.orders.index', ['workflow' => 'packing']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonCount(0, 'records');
    expect(app(OrderQueueRepository::class)->workflowCounts()['packing'])->toBe(0);
});

it('confirms from WhatsApp an order whose slip saved before the workflow was rejected', function () {
    $order = createDuitNowWorkflowOrder();
    app(PaymentReceiptRepository::class)->create(['order_id' => $order->id, 'receipt_path' => 'receipts/old.png', 'original_name' => 'old.png', 'status' => 'rejected']);

    expect(OrderWorkflow::current($order->fresh()))->toBe('payment_clarification');
    $this->loginAsAdmin();
    post(route('admin.sales.orders.receipt.whatsapp', $order->id), ['expected_status' => 'payment_clarification'])->assertRedirect(route('admin.sales.orders.view', $order->id));
    expect($order->fresh()->workflow_status)->toBe('confirmed')
        ->and($order->fresh()->invoices)->toHaveCount(1);
});

it('keeps an unpaid order saved before the workflow awaiting payment and refuses its shipment', function () {
    $order = createDuitNowWorkflowOrder();

    expect(OrderWorkflow::current($order))->toBe('awaiting_payment')
        ->and(fn () => Event::dispatch('sales.shipment.save.before', ['order_id' => $order->id]))->toThrow(ValidationException::class);
});

it('confirms a payment from a WhatsApp slip without storing any file and keeps a private audit trail', function (string $method) {
    $order = createDuitNowWorkflowOrder();
    $order->payment->update(['method' => $method]);
    $this->loginAsAdmin();
    get(route('admin.sales.orders.view', $order->id))->assertOk()
        ->assertSee(route('admin.sales.orders.receipt.whatsapp', $order->id), false)
        ->assertDontSee('name="receipt"', false)
        ->assertDontSee('we%20have%20received%20your%20payment', false);
    post(route('admin.sales.orders.receipt.whatsapp', $order->id), [
        'expected_status' => 'awaiting_payment',
        'receipt' => UploadedFile::fake()->image('whatsapp-proof.png'),
    ])->assertRedirect(route('admin.sales.orders.view', $order->id))->assertSessionHas('success', trans('payment::workflow.whatsapp-confirmed'));

    expect(app(PaymentReceiptRepository::class)->findWhere(['order_id' => $order->id]))->toHaveCount(0)
        ->and(Storage::disk('local')->allFiles())->toBe([])
        ->and($order->fresh()->workflow_status)->toBe('confirmed')
        ->and($order->fresh()->invoices)->toHaveCount(1)
        ->and($order->fresh()->comments)->toHaveCount(1)
        ->and($order->fresh()->comments->first()->comment)->toContain('WhatsApp')
        ->and((bool) $order->fresh()->comments->first()->customer_notified)->toBeFalse();
    post(route('admin.sales.orders.receipt.whatsapp', $order->id), ['expected_status' => 'awaiting_payment'])->assertSessionHas('error', trans('payment::workflow.whatsapp-not-confirmed'));
    expect($order->fresh()->invoices)->toHaveCount(1)
        ->and(WhatsAppMessage::paymentReceived($order->fresh()))->toBeTrue();
})->with(['duitnowqr_manual', 'banktransfer']);

it('refuses unauthorized, stale and terminal WhatsApp payment confirmation', function (string $method) {
    $order = createDuitNowWorkflowOrder();
    $order->payment->update(['method' => $method]);
    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales.orders.view']]);
    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));
    post(route('admin.sales.orders.receipt.whatsapp', $order->id), ['expected_status' => 'awaiting_payment'])->assertUnauthorized();
    $this->loginAsAdmin();
    postJson(route('admin.sales.orders.receipt.whatsapp', $order->id), ['expected_status' => 'confirmed'])->assertUnprocessable();
    post(route('admin.sales.orders.receipt.whatsapp', $order->id), ['expected_status' => 'payment_clarification'])->assertSessionHas('error', trans('payment::workflow.whatsapp-not-confirmed'));
    $order->update(['status' => Order::STATUS_CANCELED]);
    post(route('admin.sales.orders.receipt.whatsapp', $order->id), ['expected_status' => 'awaiting_payment'])->assertSessionHas('error', trans('payment::workflow.whatsapp-not-confirmed'));
    expect($order->fresh()->invoices)->toHaveCount(0)
        ->and(app(PaymentReceiptRepository::class)->findWhere(['order_id' => $order->id]))->toHaveCount(0);
})->with(['duitnowqr_manual', 'banktransfer']);

it('refuses receipt workflow access for unsupported payment methods', function (string $method) {
    $order = createDuitNowWorkflowOrder();
    $order->payment->update(['method' => $method]);
    $link = URL::temporarySignedRoute('payment.orders.receipt.show', now()->addDay(), ['id' => $order->id]);
    get($link)->assertNotFound();
    postJson($link, ['receipt' => UploadedFile::fake()->image('proof.png')])->assertMethodNotAllowed();
    expect(app(PaymentReceiptRepository::class)->findWhere(['order_id' => $order->id]))->toHaveCount(0);
})->with(['cryptotransfer', 'stripe']);

it('refuses direct invoicing before receipt verification', function (string $method) {
    $order = createDuitNowWorkflowOrder();
    $order->payment->update(['method' => $method]);
    $this->loginAsAdmin();
    $payload = ['invoice' => ['items' => [$order->items->first()->id => 1]]];
    postJson(route('admin.sales.invoices.store', $order->id), $payload)->assertUnprocessable();
    expect($order->fresh()->invoices)->toHaveCount(0);
    get(route('admin.sales.orders.view', $order->id))->assertOk()->assertDontSee('<v-create-invoices>', false)->assertDontSee('<v-create-shipment>', false);
    app(PaymentReceiptRepository::class)->uploadReceipt($order->id, UploadedFile::fake()->image('proof.png'));
    postJson(route('admin.sales.invoices.store', $order->id), $payload)->assertUnprocessable();
    expect($order->fresh()->invoices)->toHaveCount(0);
})->with(['duitnowqr_manual', 'banktransfer']);

it('rolls back receipt approval when invoice creation fails', function (string $method) {
    $order = createDuitNowWorkflowOrder();
    $order->payment->update(['method' => $method]);
    $receipt = app(PaymentReceiptRepository::class)->uploadReceipt($order->id, UploadedFile::fake()->image('proof.png'));
    Event::listen('sales.invoice.save.before', fn () => throw new RuntimeException('QA invoice creation failure'));
    expect(fn () => app(PaymentReceiptRepository::class)->approveReceipt($receipt->id))->toThrow(RuntimeException::class, 'QA invoice creation failure');
    expect($receipt->fresh()->status)->toBe('pending')
        ->and($order->fresh()->workflow_status)->toBe('awaiting_verification')
        ->and($order->fresh()->invoices)->toHaveCount(0);
})->with(['duitnowqr_manual', 'banktransfer']);

it('counts no payment as received until verification and shows the store WhatsApp number without a link for the proof', function () {
    $order = createDuitNowWorkflowOrder();
    core()->getCurrentChannel()->theme = 'manpleasure';
    app(CoreConfigRepository::class)->create(['channel' => core()->getCurrentChannelCode(), 'locale' => 'en', 'sales' => ['payment_methods' => ['duitnowqr_manual' => ['instructions' => 'QA payment details']]]]);
    expect(WhatsAppMessage::paymentReceived($order))->toBeFalse();
    config(['manpleasure-contact.whatsapp' => '601130731060']);
    expect(WhatsAppMessage::displayNumber())->toBe('+60 11-3073 1060');
    $this->withSession(['order_id' => $order->id])->get(route('shop.checkout.onepage.success'))->assertOk()
        ->assertSee('data-whatsapp-proof-number', false)
        ->assertSee('+60 11-3073 1060')
        ->assertDontSee('wa.me', false)
        ->assertDontSee('data:image/svg+xml', false);
});

it('counts no payment as received for partial or terminal manual orders', function (string $method) {
    $order = createDuitNowWorkflowOrder();
    $order->payment->update(['method' => $method]);
    expect(WhatsAppMessage::paymentReceived($order->fresh()))->toBeFalse();
    $order->update(['grand_total_invoiced' => 5, 'base_grand_total_invoiced' => 5]);
    expect(WhatsAppMessage::paymentReceived($order->fresh()))->toBeFalse();
    $order->update(['grand_total_invoiced' => 10, 'base_grand_total_invoiced' => 10]);
    expect(WhatsAppMessage::paymentReceived($order->fresh()))->toBeTrue();
    $order->update(['status' => Order::STATUS_CANCELED]);
    expect(WhatsAppMessage::paymentReceived($order->fresh()))->toBeFalse();
})->with(['duitnowqr_manual', 'banktransfer', 'cryptotransfer']);

it('counts an order whose earlier slip waits for the owner under To verify', function (string $method) {
    $order = createDuitNowWorkflowOrder();
    $order->payment->update(['method' => $method]);

    app(PaymentReceiptRepository::class)->uploadReceipt($order->id, UploadedFile::fake()->image('proof.png'));

    expect(app(OrderQueueRepository::class)->queueCounts())->toMatchArray(['awaiting_payment' => 0, 'to_verify' => 1]);

    $this->loginAsAdmin();
    get(route('admin.dashboard.index'))->assertOk()->assertSee('data-field="order.count.to_verify"', false)->assertSeeText(trans('admin::order-status.to-verify'));
    get(route('admin.seller_workspace.overview'))->assertOk()->assertSee(route('admin.seller_workspace.orders', ['queue' => 'to_verify']), false);
    getJson(route('admin.sales.orders.index', ['queue' => 'to_verify']), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonCount(1, 'records');
})->with(['duitnowqr_manual', 'banktransfer']);

it('moves an order confirmed from a WhatsApp slip straight from Unpaid to To ship without emailing the admin', function () {
    $order = createDuitNowWorkflowOrder();
    $this->loginAsAdmin();

    expect(app(OrderQueueRepository::class)->queueCounts())->toMatchArray(['awaiting_payment' => 1, 'to_verify' => 0]);

    post(route('admin.sales.orders.receipt.whatsapp', $order->id), ['expected_status' => 'awaiting_payment'])->assertRedirect();

    Mail::assertNotQueued(ReceiptUploadedNotification::class);
    expect(app(OrderQueueRepository::class)->queueCounts())->toMatchArray(['awaiting_payment' => 0, 'to_verify' => 0, 'to_ship' => 1]);
});

it('shows the payment QR on the customer order page only while the order waits for payment', function () {
    $order = createDuitNowWorkflowOrder();
    $customer = Customer::factory()->create();
    $order->update(['customer_id' => $customer->id, 'customer_type' => Customer::class, 'is_guest' => 0]);
    core()->getCurrentChannel()->theme = 'msp';
    app(CoreConfigRepository::class)->getModel()->newInstance()->forceFill([
        'code' => 'sales.payment_methods.duitnowqr_manual.qr_image',
        'value' => 'configuration/qa-order-qr.png',
        'channel_code' => 'default',
    ])->save();
    $page = fn () => $this->actingAs($customer, 'customer')->get(route('shop.customers.account.orders.view', $order->id))->assertOk();

    $page()->assertSee('data-order-pay-qr', false)
        ->assertSee('configuration/qa-order-qr.png', false)
        ->assertSee('data-whatsapp-proof-number', false)
        ->assertDontSee('wa.me', false);

    $order->update(['workflow_status' => 'confirmed']);

    $page()->assertDontSee('data-order-pay-qr', false);
});
