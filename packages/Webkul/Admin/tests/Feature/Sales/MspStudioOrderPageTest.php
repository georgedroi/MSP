<?php

use App\Repositories\EasyParcelBookingRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use MSP\AdminTheme\Database\Seeders\MspStaffRolesSeeder;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Customer\Models\Customer;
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
    Mail::fake();
    Storage::fake('local');

    config(['responsecache.enabled' => false, 'manpleasure-jnt.driver' => 'manual', 'manpleasure-easyparcel.enabled' => false]);
});

/**
 * Switches the studio admin theme on for this test.
 */
function mspPageStudio(): void
{
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();

    Cache::forget('msp-admin-theme.orders-badge');
}

/**
 * An order at a workflow stage, paid unless it still waits for payment, with one product in stock.
 */
function mspPageOrder(string $stage, string $method = 'duitnowqr_manual'): Order
{
    $customer = Customer::factory()->create();
    $product = (new ProductFaker)->getSimpleProductFactory()->create();
    $paid = ! in_array($stage, ['awaiting_payment', 'awaiting_verification', 'payment_clarification'], true);

    $order = Order::factory()->create([
        'status' => $paid ? Order::STATUS_PROCESSING : Order::STATUS_PENDING,
        'workflow_status' => $stage,
        'customer_id' => $customer->id,
        'customer_email' => $customer->email,
        'customer_first_name' => 'Aiman',
        'customer_last_name' => 'Rahman',
        'grand_total' => 10,
        'base_grand_total' => 10,
        'sub_total' => 10,
        'base_sub_total' => 10,
        'grand_total_invoiced' => $paid ? 10 : 0,
        'base_grand_total_invoiced' => $paid ? 10 : 0,
        'grand_total_refunded' => 0,
        'base_grand_total_refunded' => 0,
        'base_currency_code' => core()->getBaseCurrencyCode(),
        'channel_currency_code' => core()->getCurrentCurrencyCode(),
        'order_currency_code' => core()->getCurrentCurrencyCode(),
    ]);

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
        'name' => 'Studio Test Item',
        'sku' => $product->sku,
        'type' => 'simple',
        'weight' => 0.5,
        'qty_ordered' => 2,
        'qty_invoiced' => $paid ? 2 : 0,
        'qty_shipped' => 0,
        'qty_refunded' => 0,
        'qty_canceled' => 0,
        'price' => 5,
        'base_price' => 5,
        'total' => 10,
        'base_total' => 10,
    ]);

    ProductInventory::query()->updateOrCreate(
        ['product_id' => $product->id, 'inventory_source_id' => $order->channel->inventory_sources->first()->id, 'vendor_id' => 0],
        ['qty' => 5]
    );

    return $order->fresh();
}

/**
 * The studio order page as an XPath over its HTML.
 */
function mspPageXpath(Order $order, array $query = []): DOMXPath
{
    $document = new DOMDocument;
    @$document->loadHTML(get(route('admin.sales.orders.view', [$order->id] + $query))->assertOk()->getContent());

    return new DOMXPath($document);
}

it('keeps the classic order page while the studio theme is off, and behind Full details when it is on', function () {
    $order = mspPageOrder('confirmed');

    $this->loginAsAdmin();

    expect(get(route('admin.sales.orders.view', $order->id))->assertOk()->getContent())->not->toContain('class="msp-op"');

    mspPageStudio();

    expect(get(route('admin.sales.orders.view', $order->id))->assertOk()->getContent())->toContain('class="msp-op"');

    expect(get(route('admin.sales.orders.view', ['id' => $order->id, 'classic' => 1]))->assertOk()->getContent())
        ->not->toContain('class="msp-op"')
        ->toContain(route('admin.sales.orders.comment', $order->id));
});

it('asks to verify a sent slip and accepts it from the order page', function () {
    mspPageStudio();
    $this->loginAsAdmin();

    $order = mspPageOrder('awaiting_payment', 'banktransfer');
    $receipt = app(PaymentReceiptRepository::class)->uploadReceipt($order->id, UploadedFile::fake()->image('proof.png'), null, 'awaiting_payment');

    $xpath = mspPageXpath($order->fresh());

    expect($xpath->query('//section[@data-next="verify"]')->length)->toBe(1)
        ->and($xpath->query('//li[@data-progress="verified"][@aria-current="step"]')->length)->toBe(1)
        ->and($xpath->query('//form[@id="msp-op-primary"][@action="'.route('admin.sales.receipts.approve', $receipt->id).'"]')->length)->toBe(1)
        ->and($xpath->query('//a[@data-slip]')->length)->toBe(1);

    $this->from(route('admin.sales.orders.view', $order->id))
        ->post(route('admin.sales.receipts.approve', $receipt->id))
        ->assertRedirect(route('admin.sales.orders.view', $order->id));

    expect(mspPageXpath($order->fresh())->query('//section[@data-next="ship"]')->length)->toBe(1);
});

it('confirms a TnG payment by its exact amount and comes back to the order page', function () {
    mspPageStudio();
    $this->loginAsAdmin();

    $order = mspPageOrder('awaiting_payment', 'tngewallet');

    Event::dispatch('checkout.order.save.after', $order);

    $xpath = mspPageXpath($order->fresh());
    $amount = $xpath->query('//form[@id="msp-op-primary"]//input[@name="amount"]')->item(0)?->getAttribute('value');

    expect($amount)->toMatch('/^\d+\.\d{2}$/')
        ->and($xpath->query('//form[@id="msp-op-primary"][@action="'.route('admin.seller_workspace.tng_payments.confirm', $order->id).'"]')->length)->toBe(1);

    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_payment', 'amount' => $amount, 'return_order' => 1])
        ->assertRedirect(route('admin.sales.orders.view', $order->id))
        ->assertSessionHas('tng-status');

    expect($order->fresh()->workflow_status)->toBe('confirmed');
});

it('goes from a paid order to the AWB with its packing list, then Packed, waits in To ship, then marks it shipped', function () {
    mspPageStudio();
    $this->loginAsAdmin();

    $order = mspPageOrder('confirmed');
    $xpath = mspPageXpath($order);

    expect($xpath->query('//section[@data-next="ship"]')->length)->toBe(1)
        ->and($xpath->query('//ul[@data-msp-pack]')->length)->toBe(0)
        ->and($xpath->query('//section[@data-next="ship"]//a[@data-packing-list]')->item(0)->getAttribute('href'))->toBe(route('admin.msp_studio.orders.packing_list', ['ids' => [$order->id]]))
        ->and(trim($xpath->query('//dd[@data-weight]')->item(0)->textContent))->toBe('1.00 kg')
        ->and($xpath->query('//input[@name="awb['.$order->id.']"]')->length)->toBe(1);

    post(route('admin.seller_workspace.to_ship.awb'), ['awb' => [$order->id => 'jt630099'], 'return_order' => $order->id])
        ->assertRedirect(route('admin.sales.orders.view', $order->id))
        ->assertSessionHas('to-ship-status');

    $xpath = mspPageXpath($order->fresh());

    expect($order->fresh()->workflow_status)->toBe('packing')
        ->and($xpath->query('//section[@data-next="pack"]')->length)->toBe(1)
        ->and($xpath->query('//ul[@data-msp-pack]')->length)->toBe(1)
        ->and(trim($xpath->query('//strong[@data-awb]')->item(0)->textContent))->toBe('JT630099')
        ->and($xpath->query('//a[@data-print-awb]')->item(0)->getAttribute('href'))->toBe(route('admin.msp_studio.orders.labels', ['ids' => [$order->id]]))
        ->and($xpath->query('//a[@data-packing-list]')->item(0)->getAttribute('href'))->toBe(route('admin.msp_studio.orders.packing_list', ['ids' => [$order->id]]))
        ->and($xpath->query('//form[@id="msp-op-primary"]//input[@name="workflow_status"][@value="ready_to_ship"]')->length)->toBe(1)
        ->and(trim($xpath->query('//button[@data-primary]')->item(0)->textContent))->toBe(trans('msp-admin-theme::app.orders.actions.packed'));

    app(EasyParcelBookingRepository::class)->create(['order_id' => $order->id, 'mode' => 'demo', 'status' => 'shipped', 'awb' => 'JT630099', 'label_url' => 'https://connect.easyparcel.my/awb/JT630099.pdf']);

    expect(mspPageXpath($order->fresh())->query('//a[@data-print-awb]')->item(0)->getAttribute('href'))->toBe('https://connect.easyparcel.my/awb/JT630099.pdf');

    post(route('admin.sales.orders.workflow.update', $order->id), ['workflow_status' => 'ready_to_ship', 'expected_status' => 'packing'])
        ->assertRedirect(route('admin.sales.orders.view', $order->id));

    $xpath = mspPageXpath($order->fresh());

    expect($order->fresh()->workflow_status)->toBe('ready_to_ship')
        ->and($xpath->query('//section[@data-next="handover"]')->length)->toBe(1)
        ->and($xpath->query('//a[@data-print-awb]')->item(0)->getAttribute('href'))->toBe('https://connect.easyparcel.my/awb/JT630099.pdf')
        ->and($xpath->query('//form[@id="msp-op-primary"]//input[@name="workflow_status"][@value="handed_to_courier"]')->length)->toBe(1)
        ->and(trim($xpath->query('//button[@data-primary]')->item(0)->textContent))->toBe(trans('msp-admin-theme::app.order.handover.mark'));

    post(route('admin.sales.orders.workflow.update', $order->id), ['workflow_status' => 'handed_to_courier', 'expected_status' => 'ready_to_ship'])
        ->assertRedirect(route('admin.sales.orders.view', $order->id));

    $xpath = mspPageXpath($order->fresh());
    $print = $xpath->query('//a[@data-primary]')->item(0);

    expect($order->fresh()->workflow_status)->toBe('handed_to_courier')
        ->and($xpath->query('//section[@data-next="shipped"]')->length)->toBe(1)
        ->and(trim($print->textContent))->toBe(trans('msp-admin-theme::app.order.shipped.print'))
        ->and($print->getAttribute('href'))->toBe('https://connect.easyparcel.my/awb/JT630099.pdf');
});

it('sends a confirmed payment straight on to the AWB step with the packing list', function () {
    mspPageStudio();
    $this->loginAsAdmin();

    $order = mspPageOrder('awaiting_payment', 'tngewallet');

    Event::dispatch('checkout.order.save.after', $order);

    $amount = mspPageXpath($order->fresh())->query('//form[@id="msp-op-primary"]//input[@name="amount"]')->item(0)->getAttribute('value');

    post(route('admin.seller_workspace.tng_payments.confirm', $order->id), ['expected_status' => 'awaiting_payment', 'amount' => $amount, 'return_payments' => 1])
        ->assertRedirect(route('admin.sales.orders.view', $order->id));

    $xpath = mspPageXpath($order->fresh());

    expect($xpath->query('//section[@data-next="ship"]')->length)->toBe(1)
        ->and($xpath->query('//section[@data-next="ship"]//a[@data-packing-list]')->length)->toBe(1)
        ->and($xpath->query('//input[@name="awb['.$order->id.']"]')->length)->toBe(1);
});

it('steps through the same list with previous, next and Next order', function () {
    mspPageStudio();
    $this->loginAsAdmin();

    [$oldest, $middle, $newest] = [mspPageOrder('confirmed'), mspPageOrder('confirmed'), mspPageOrder('confirmed')];

    $xpath = mspPageXpath($middle, ['queue' => 'to_ship']);

    expect(trim($xpath->query('//span[@data-position]')->item(0)->textContent))->toBe('Order 2 of 3 in this list')
        ->and($xpath->query('//a[@data-next-order][@href="'.route('admin.sales.orders.view', [$oldest->id, 'queue' => 'to_ship']).'"]')->length)->toBe(1)
        ->and($xpath->query('//a[contains(@class, "msp-op-arrow")][@href="'.route('admin.sales.orders.view', [$newest->id, 'queue' => 'to_ship']).'"]')->length)->toBe(1);

    expect(mspPageXpath($newest)->query('//a[contains(@class, "msp-op-back")][@href="'.route('admin.seller_workspace.orders', ['queue' => 'to_ship']).'"]')->length)->toBe(1);
});

it('gives the packing role the steps but tells it refunds and cancelling need a manager', function () {
    mspPageStudio();
    app(MspStaffRolesSeeder::class)->run();

    $order = mspPageOrder('confirmed');

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => Role::query()->where('name', 'Orders & packing')->value('id')]));

    $html = get(route('admin.sales.orders.view', $order->id))->assertOk()->getContent();

    expect($html)->toContain('data-packing-list')
        ->toContain('name="awb['.$order->id.']"')
        ->toContain(trans('msp-admin-theme::app.order.more.need-manager'));

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => Role::query()->where('name', 'Manager')->value('id')]));

    expect(get(route('admin.sales.orders.view', $order->id))->assertOk()->getContent())
        ->toContain(trans('msp-admin-theme::app.order.more.manager-help'));
});

it('puts its styles outside the admin Vue app and keeps the AWB pattern valid in current browsers', function () {
    mspPageStudio();
    $this->loginAsAdmin();

    $order = mspPageOrder('packing');
    $html = get(route('admin.sales.orders.view', $order->id))->assertOk()->getContent();

    expect(strpos($html, '.msp-op-card {'))->toBeLessThan(strpos($html, 'id="app"'))
        ->and($html)->toContain('class="msp-op" v-pre')
        ->and($html)->toContain('pattern="[A-Za-z0-9\-]+"')
        ->and($html)->not->toContain('pattern="[A-Za-z0-9-]+"');
});
