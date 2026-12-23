<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Product\Models\ProductInventory;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    Storage::fake();
    Storage::fake('local');
    Mail::fake();
});

/**
 * Switches the studio admin theme on for this test.
 */
function mspQueueStudio(): void
{
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();
}

/**
 * An unpaid order with a payment method and a shipping phone, and, when asked, a slip sent for it.
 */
function mspQueueOrder(string $method = 'banktransfer', bool $slip = true): array
{
    $order = Order::factory()->create([
        'status' => Order::STATUS_PENDING,
        'workflow_status' => 'awaiting_payment',
        'customer_email' => 'aiman@example.test',
        'customer_first_name' => 'Aiman',
        'customer_last_name' => 'Rahman',
        'base_grand_total' => 89.9,
        'grand_total' => 89.9,
        'base_grand_total_invoiced' => 0,
        'grand_total_invoiced' => 0,
        'sub_total' => 89.9,
        'base_sub_total' => 89.9,
        'grand_total_refunded' => 0,
        'base_grand_total_refunded' => 0,
        'base_currency_code' => core()->getBaseCurrencyCode(),
        'channel_currency_code' => core()->getCurrentCurrencyCode(),
        'order_currency_code' => core()->getCurrentCurrencyCode(),
    ]);

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => $method]);

    foreach ([OrderAddress::ADDRESS_TYPE_BILLING, OrderAddress::ADDRESS_TYPE_SHIPPING] as $type) {
        OrderAddress::factory()->create(['order_id' => $order->id, 'address_type' => $type, 'phone' => '0123456789', 'country' => 'MY']);
    }

    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id, 'sku' => $product->sku, 'type' => 'simple', 'qty_ordered' => 1, 'qty_invoiced' => 0, 'qty_shipped' => 0, 'qty_refunded' => 0, 'qty_canceled' => 0, 'price' => 89.9, 'base_price' => 89.9, 'total' => 89.9, 'base_total' => 89.9]);

    ProductInventory::query()->updateOrCreate(
        ['product_id' => $product->id, 'inventory_source_id' => $order->channel->inventory_sources->first()->id, 'vendor_id' => 0],
        ['qty' => 5]
    );

    $receipt = $slip ? app(PaymentReceiptRepository::class)->uploadReceipt($order->id, UploadedFile::fake()->image('proof.png'), null, 'awaiting_payment') : null;

    return [$order->fresh(), $receipt];
}

it('is only there with the studio theme', function () {
    $this->loginAsAdmin();

    get(route('admin.msp_studio.payments'))->assertNotFound();
});

it('lists orders waiting for a payment check and opens the first with its amount and slip', function () {
    mspQueueStudio();
    $this->loginAsAdmin();

    [$first, $receipt] = mspQueueOrder();
    [$second] = mspQueueOrder();
    [$unpaid] = mspQueueOrder('banktransfer', false);

    $html = get(route('admin.msp_studio.payments'))->assertOk()->getContent();

    expect($html)->toContain('data-queue-order="'.$first->id.'"')
        ->toContain('data-queue-order="'.$second->id.'"')
        ->not->toContain('data-queue-order="'.$unpaid->id.'"')
        ->toContain('data-current="'.$second->id.'"')
        ->toContain(core()->formatBasePrice(89.9))
        ->toContain('data-skip');

    $picked = get(route('admin.msp_studio.payments', ['order' => $first->id]))->getContent();

    expect($picked)->toContain('data-current="'.$first->id.'"')
        ->toContain('action="'.route('admin.sales.receipts.approve', $receipt->id).'"')
        ->toContain('action="'.route('admin.sales.receipts.reject', $receipt->id).'"')
        ->toContain('src="'.route('admin.sales.receipts.view', $receipt->id).'"')
        ->toContain('data-customer-whatsapp')
        ->not->toContain('wa.me');
});

it('approves a slip from the queue and comes back to the next order', function () {
    mspQueueStudio();
    $this->loginAsAdmin();

    [$order, $receipt] = mspQueueOrder();

    $this->from(route('admin.msp_studio.payments', ['order' => $order->id]))
        ->post(route('admin.sales.receipts.approve', $receipt->id))
        ->assertRedirect(route('admin.msp_studio.payments', ['order' => $order->id]));

    expect($order->fresh()->workflow_status)->toBe('confirmed');

    $html = get(route('admin.msp_studio.payments', ['order' => $order->id]))->assertOk()->getContent();

    expect($html)->not->toContain('data-queue-order="'.$order->id.'"');
});

it('goes on to the order page to pack it after a slip is approved from the queue', function () {
    mspQueueStudio();
    $this->loginAsAdmin();

    [$order, $receipt] = mspQueueOrder();

    expect(get(route('admin.msp_studio.payments', ['order' => $order->id]))->assertOk()->getContent())
        ->toContain('<input type="hidden" name="pack_next" value="1">');

    $this->from(route('admin.msp_studio.payments', ['order' => $order->id]))
        ->post(route('admin.sales.receipts.approve', $receipt->id), ['pack_next' => 1])
        ->assertRedirect(route('admin.sales.orders.view', $order->id));

    expect($order->fresh()->workflow_status)->toBe('confirmed');
});

it('rejects a slip with the chosen reason as the note', function () {
    mspQueueStudio();
    $this->loginAsAdmin();

    [$order, $receipt] = mspQueueOrder();

    $this->from(route('admin.msp_studio.payments'))
        ->post(route('admin.sales.receipts.reject', $receipt->id), ['notes' => trans('msp-admin-theme::app.payments.notes.wrong-amount')])
        ->assertRedirect(route('admin.msp_studio.payments'));

    expect($receipt->fresh()->status)->toBe('rejected')
        ->and($receipt->fresh()->admin_notes)->toBe(trans('msp-admin-theme::app.payments.notes.wrong-amount'));
});

it('sends a TnG confirmation back to the queue when asked', function () {
    mspQueueStudio();
    $this->loginAsAdmin();

    [$order] = mspQueueOrder('tngewallet', false);

    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_payment', 'amount' => '1.00', 'return_payments' => 1])
        ->assertRedirect(route('admin.msp_studio.payments'))
        ->assertSessionHas('tng-error');
});

it('refuses the queue to a role without order workflow permission', function () {
    mspQueueStudio();

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales', 'sales.workspace']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    get(route('admin.msp_studio.payments'))->assertUnauthorized();
});
