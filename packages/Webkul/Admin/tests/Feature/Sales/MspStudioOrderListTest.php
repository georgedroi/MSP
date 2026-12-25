<?php

use App\Models\EasyParcelBooking;
use App\Repositories\OrderQueueRepository;
use App\Repositories\TngPaymentAmountRepository;
use App\Support\OrderWorkflow;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use MSP\AdminTheme\Database\Seeders\MspStaffRolesSeeder;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Sales\Models\Refund;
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

    Cache::forget('msp-admin-theme.menu-badges');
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
 * One cancellable simple-product line on the given order.
 */
function mspListItem(Order $order): OrderItem
{
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    return OrderItem::factory()->create([
        'order_id' => $order->id, 'product_id' => $product->id, 'sku' => $product->sku, 'type' => 'simple', 'qty_ordered' => 1,
        'qty_canceled' => 0, 'qty_invoiced' => 0, 'qty_shipped' => 0, 'qty_refunded' => 0, 'price' => 10, 'base_price' => 10, 'total' => 10, 'base_total' => 10,
    ]);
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

    expect($tabs)->toBe(['awaiting_payment', 'to_verify', 'to_ship', 'shipping', 'delivered', 'returns', 'failed_delivery', 'void', 'all'])
        ->and(trim($xpath->query('//a[@data-tab="shipping"]')->item(0)->firstChild->textContent))->toBe('Shipping')
        ->and(trim($xpath->query('//a[@data-tab="to_verify"]/span')->item(0)->textContent))->toBe('1')
        ->and($xpath->query('//article[@data-order="'.$verify->increment_id.'"]//a[@data-action="verify"]')->length)->toBe(1)
        ->and($xpath->query('//article[@data-order="'.$ship->increment_id.'"]//button[@data-action="packed"]')->length)->toBe(1)
        ->and($html)->toContain('Kuala Lumpur')
        ->toContain('Tngewallet');
});

it('names each step and offers its one action: remind, verify, packed, then mark shipped', function () {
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
        ->and($row($unpaid, '//*[@data-action="contact"]')->item(0)->textContent)->toContain('+60 12-111 1111')
        ->and($row($unpaid, '//a[contains(@href, "wa.me")]')->length)->toBe(0)
        ->and(trim($row($paid, '//span[@data-stage]')->item(0)->textContent))->toBe(trans('msp-admin-theme::app.orders.status.awaiting-verification'))
        ->and($row($paid, '//a[@data-action="verify"]')->length)->toBe(1)
        ->and(trim($row($verified, '//span[@data-stage]')->item(0)->textContent))->toBe(trans('msp-admin-theme::app.orders.status.awaiting-packing'))
        ->and(trim($row($verified, '//button[@data-action="packed"]')->item(0)->textContent))->toBe(trans('msp-admin-theme::app.orders.actions.packed'))
        ->and($row($verified, '//button[@data-action="packed"]')->item(0)->hasAttribute('disabled'))->toBeTrue()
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
        ->assertSee('class="msp-orders-btn is-light" data-msp-print title=', false)
        ->assertSee('name="order_ids[]"', false);

    get(route('admin.msp_studio.orders.labels', ['ids' => [$order->id]]))->assertOk();
    get(route('admin.msp_studio.orders.packing_list', ['ids' => [$order->id]]))->assertOk();

    $viewer = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales', 'sales.workspace']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $viewer->id]));

    get(route('admin.seller_workspace.orders'))->assertOk()
        ->assertDontSee('class="msp-orders-btn is-light" data-msp-print title=', false)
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

it('gives an unpaid order a More menu with unmatched incoming payments, prints and Void Order instead of View', function () {
    mspListStudio();
    $this->loginAsAdmin();

    $unpaid = mspListOrder(Order::STATUS_PENDING, 'awaiting_payment', 'duitnowqr_manual', '0121231234');
    $bank = mspListOrder(Order::STATUS_PENDING, 'awaiting_payment', 'banktransfer', '0121231235');
    $paid = mspListOrder(Order::STATUS_PROCESSING, 'confirmed', 'banktransfer', '0121231236');
    $checking = mspListOrder(Order::STATUS_PENDING, 'awaiting_verification', 'banktransfer', '0121231238');

    foreach ([$unpaid, $bank] as $order) {
        mspListItem($order);
    }

    app(TngPaymentAmountRepository::class)->create(['order_id' => $unpaid->id, 'amount' => '12.34', 'extra_sen' => 0]);

    $document = new DOMDocument;
    @$document->loadHTML(get(route('admin.seller_workspace.orders'))->assertOk()->getContent());
    $xpath = new DOMXPath($document);
    $row = fn (Order $order, string $path) => $xpath->query('//article[@data-order="'.$order->increment_id.'"]'.$path);
    $more = '//details[@data-msp-more]';

    $items = fn (Order $order) => collect(iterator_to_array($row($order, $more.'//*[@data-more]')))->map(fn (DOMElement $item) => $item->getAttribute('data-more'))->all();

    expect($row($unpaid, '//a[@data-action="view"]')->length)->toBe(0)
        ->and($row($unpaid, '//a[contains(@class, "is-light")][.="'.trans('msp-admin-theme::app.orders.actions.view').'"]')->length)->toBe(0)
        ->and(trim($row($unpaid, $more.'/summary')->item(0)?->textContent))->toBe(trans('msp-admin-theme::app.orders.actions.more'))
        ->and($row($unpaid, $more.'//a[@data-more="verify"]')->item(0)?->getAttribute('href'))->toBe(route('admin.seller_workspace.tng_payments').'#unmatched')
        ->and(trim($row($unpaid, $more.'//a[@data-more="verify"]')->item(0)?->textContent))->toBe(trans('msp-admin-theme::app.menu.links.verify-payments'))
        ->and($row($unpaid, $more.'//button[@data-more="cancel"]')->item(0)?->getAttribute('form'))->toBe('msp-cancel-'.$unpaid->id)
        ->and($row($unpaid, $more.'//button[@data-more="cancel"]')->item(0)?->getAttribute('data-confirm'))->toBe(trans('msp-admin-theme::app.orders.cancel-confirm', ['order' => $unpaid->increment_id]))
        ->and($xpath->query('//form[@id="msp-cancel-'.$unpaid->id.'"]')->item(0)?->getAttribute('action'))->toBe(route('admin.sales.orders.void_unpaid', $unpaid->id))
        ->and($xpath->query('//form[@id="msp-cancel-'.$unpaid->id.'"]/ancestor::form')->length)->toBe(0)
        ->and($row($bank, $more.'//a[@data-more="verify"]')->item(0)?->getAttribute('href'))->toBe(route('admin.seller_workspace.tng_payments').'#unmatched')
        ->and(trim($row($unpaid, $more.'//button[@data-more="cancel"]')->item(0)?->textContent))->toBe('Void Order')
        ->and($items($unpaid))->toBe(['verify', 'awb', 'pl', 'cancel'])
        ->and($items($checking))->toBe(['verify', 'awb', 'pl'])
        ->and($row($unpaid, '//button[@data-print="awb"]')->item(0)?->hasAttribute('disabled'))->toBeTrue()
        ->and($row($unpaid, '//a[@data-print="pl"]')->length)->toBe(1)
        ->and($row($paid, $more.'//*[@data-more="verify" or @data-more="cancel"]')->length)->toBe(0);

    Mail::fake();

    $unpaid->forceFill(['customer_email' => 'aiman@example.test'])->save();

    post(route('admin.sales.orders.void_unpaid', $checking->id))->assertSessionHas('error');

    expect($checking->fresh()->workflow_status)->toBe('awaiting_verification');

    $this->from(route('admin.seller_workspace.orders'))
        ->post(route('admin.sales.orders.void_unpaid', $unpaid->id))
        ->assertRedirect(route('admin.seller_workspace.orders'))
        ->assertSessionHas('success');

    expect($unpaid->fresh()->status)->toBe(Order::STATUS_CANCELED)
        ->and(OrderWorkflow::current($unpaid->fresh()))->toBe('void')
        ->and($unpaid->items()->first()->qty_canceled)->toBeGreaterThan(0)
        ->and(app(OrderQueueRepository::class)->queueIds('returns'))->not->toContain($unpaid->id);

    post(route('admin.sales.orders.void_unpaid', $unpaid->id))->assertSessionHas('error');

    @$document->loadHTML(get(route('admin.seller_workspace.orders'))->assertOk()->getContent());
    $xpath = new DOMXPath($document);

    expect(trim($xpath->query('//article[@data-order="'.$unpaid->increment_id.'"]//span[@data-stage]')->item(0)?->textContent))->toBe('Void');
});

it('shows each More menu item only to roles allowed to use it, and View when none is allowed', function () {
    mspListStudio();

    $unpaid = mspListOrder(Order::STATUS_PENDING, 'awaiting_payment', 'banktransfer', '0121231237');

    mspListItem($unpaid);
    $roles = [
        'prints' => ['sales', 'sales.workspace', 'sales.orders', 'sales.orders.view', 'sales.orders.workflow'],
        'verify' => ['sales', 'sales.workspace', 'sales.orders', 'sales.orders.view', 'sales.tng_payments'],
        'cancel' => ['sales', 'sales.workspace', 'sales.orders', 'sales.orders.view', 'sales.orders.cancel'],
        'none' => ['sales', 'sales.workspace', 'sales.orders', 'sales.orders.view'],
    ];

    foreach ($roles as $item => $permissions) {
        $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => $permissions]);

        $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

        $document = new DOMDocument;
        @$document->loadHTML(get(route('admin.seller_workspace.orders'))->assertOk()->getContent());
        $xpath = new DOMXPath($document);
        $base = '//article[@data-order="'.$unpaid->increment_id.'"]';
        $shown = collect(iterator_to_array($xpath->query($base.'//details[@data-msp-more]//*[@data-more]')))->map(fn (DOMElement $node) => $node->getAttribute('data-more'))->all();

        expect($shown)->toBe(['none' => [], 'prints' => ['awb', 'pl']][$item] ?? [$item])
            ->and($xpath->query($base.'//a[contains(@class, "is-light")][.="'.trans('msp-admin-theme::app.orders.actions.view').'"]')->length)->toBe($item === 'none' ? 1 : 0)
            ->and($xpath->query('//form[@id="msp-cancel-'.$unpaid->id.'"]')->length)->toBe($item === 'cancel' ? 1 : 0);

        if ($item === 'none') {
            post(route('admin.sales.orders.void_unpaid', $unpaid->id))->assertUnauthorized();
        }
    }
});

it('shows a paid order as Packing with Packed greyed until its AWB, then Packed sends it to To ship', function () {
    mspListStudio();
    $this->loginAsAdmin();

    $paid = mspListOrder(Order::STATUS_PROCESSING, 'confirmed', 'banktransfer', '0121231240');
    $booked = mspListOrder(Order::STATUS_PROCESSING, 'packing', 'banktransfer', '0121231241');

    Shipment::factory()->create(['order_id' => $booked->id])->forceFill(['track_number' => 'JT880011', 'carrier_title' => 'J&T Express'])->save();

    $document = new DOMDocument;
    @$document->loadHTML(get(route('admin.seller_workspace.orders'))->assertOk()->getContent());
    $xpath = new DOMXPath($document);
    $row = fn (Order $order, string $path) => $xpath->query('//article[@data-order="'.$order->increment_id.'"]'.$path);
    $more = '//details[@data-msp-more]';
    $packingList = fn (Order $order) => route('admin.msp_studio.orders.packing_list', ['ids' => [$order->id]]);

    foreach ([$paid, $booked] as $order) {
        expect(trim($row($order, '//span[@data-stage]')->item(0)->textContent))->toBe(trans('msp-admin-theme::app.orders.status.awaiting-packing'))
            ->and($row($order, '//span[@data-stage]')->item(0)->getAttribute('class'))->toBe('msp-orders-pill is-ok')
            ->and($row($order, '//a[contains(@class, "is-light")][.="'.trans('msp-admin-theme::app.orders.actions.view').'"]')->length)->toBe(0)
            ->and(trim($row($order, $more.'/summary')->item(0)?->textContent))->toBe(trans('msp-admin-theme::app.orders.actions.more'))
            ->and($row($order, $more.'//a[@data-more="pl"]')->item(0)?->getAttribute('href'))->toBe($packingList($order))
            ->and(trim($row($order, $more.'//a[@data-more="pl"]')->item(0)?->textContent))->toBe('P/L')
            ->and(collect(iterator_to_array($row($order, $more.'//*[@data-more]')))->map(fn (DOMElement $item) => $item->getAttribute('data-more'))->all())->toBe(['awb', 'pl', 'awb-pl', 'rebook', 'booking', 'void'])
            ->and(trim($row($order, $more.'//button[@data-more="void"]')->item(0)?->textContent))->toBe('Void Order')
            ->and($xpath->query('//form[@id="msp-void-'.$order->id.'"]')->length)->toBe(1)
            ->and(trim($row($order, $more.'//*[@data-more="rebook"]')->item(0)?->textContent))->toBe('Rebook');
    }

    $prints = '//div[contains(@class, "msp-orders-c-status")]//*[@data-print="%s"]';

    expect($row($paid, sprintf($prints, 'awb'))->item(0)?->hasAttribute('disabled'))->toBeTrue()
        ->and($row($booked, sprintf($prints, 'awb'))->item(0)?->getAttribute('href'))->toBe(route('admin.msp_studio.orders.labels', ['ids' => [$booked->id]]))
        ->and($row($paid, sprintf($prints, 'pl'))->item(0)?->getAttribute('href'))->toBe($packingList($paid))
        ->and($row($booked, sprintf($prints, 'pl'))->item(0)?->getAttribute('href'))->toBe($packingList($booked));

    expect(trans('msp-admin-theme::app.orders.status.awaiting-packing', [], 'en'))->toBe('Packing')
        ->and(trim($row($paid, '//div[contains(@class, "msp-orders-c-delivery")]//span[contains(@class, "msp-orders-awb")]')->item(0)?->textContent))->toBe('No AWB yet')
        ->and(trim($row($booked, '//div[contains(@class, "msp-orders-c-delivery")]//span[contains(@class, "is-done")]')->item(0)?->textContent))->toBe('AWB: JT880011')
        ->and($row($paid, '//div[contains(@class, "msp-orders-c-status")]//span[contains(@class, "msp-orders-awb")]')->length)->toBe(0)
        ->and($row($paid, $more.'//a[@data-more="rebook"]')->item(0)?->getAttribute('href'))->toBe(route('admin.sales.orders.view', $paid->id))
        ->and($row($booked, $more.'//button[@data-more="rebook"]')->item(0)?->hasAttribute('disabled'))->toBeTrue()
        ->and($row($booked, $more.'//button[@data-more="booking"]')->item(0)?->hasAttribute('disabled'))->toBeTrue();

    expect($row($paid, '//button[@data-action="packed"]')->item(0)?->hasAttribute('disabled'))->toBeTrue()
        ->and($row($paid, '//button[@data-action="packed"]')->item(0)?->getAttribute('title'))->toBe('Book the AWB first')
        ->and($row($paid, $more.'//button[@data-more="awb"]')->item(0)?->hasAttribute('disabled'))->toBeTrue()
        ->and($row($paid, $more.'//button[@data-more="awb-pl"]')->item(0)?->hasAttribute('disabled'))->toBeTrue()
        ->and($xpath->query('//form[@id="msp-pack-'.$paid->id.'"]')->length)->toBe(0)
        ->and(trim($row($booked, '//button[@data-action="packed"]')->item(0)?->textContent))->toBe('Packed')
        ->and($row($booked, '//button[@data-action="packed"]')->item(0)?->hasAttribute('disabled'))->toBeFalse()
        ->and($row($booked, '//button[@data-action="packed"]')->item(0)?->getAttribute('form'))->toBe('msp-pack-'.$booked->id)
        ->and($xpath->query('//form[@id="msp-pack-'.$booked->id.'"]//input[@name="workflow_status"][@value="ready_to_ship"]')->length)->toBe(1)
        ->and($xpath->query('//form[@id="msp-pack-'.$booked->id.'"]//input[@name="expected_status"][@value="packing"]')->length)->toBe(1)
        ->and($xpath->query('//form[@id="msp-pack-'.$booked->id.'"]/ancestor::form')->length)->toBe(0)
        ->and($row($booked, $more.'//a[@data-more="awb"]')->item(0)?->getAttribute('href'))->toBe(route('admin.msp_studio.orders.labels', ['ids' => [$booked->id]]))
        ->and($row($booked, $more.'//button[@data-more="awb-pl"]')->item(0)?->getAttribute('data-awb'))->toBe(route('admin.msp_studio.orders.labels', ['ids' => [$booked->id]]))
        ->and($row($booked, $more.'//button[@data-more="awb-pl"]')->item(0)?->getAttribute('data-pl'))->toBe($packingList($booked));

    $this->from(route('admin.seller_workspace.orders'))
        ->post(route('admin.sales.orders.workflow.update', $booked->id), ['workflow_status' => 'ready_to_ship', 'expected_status' => 'packing', 'return_list' => 1])
        ->assertRedirect(route('admin.seller_workspace.orders'));

    expect($booked->fresh()->workflow_status)->toBe('ready_to_ship');

    $unbooked = mspListOrder(Order::STATUS_PROCESSING, 'packing', 'banktransfer', '0121231242');

    post(route('admin.sales.orders.workflow.update', $unbooked->id), ['workflow_status' => 'ready_to_ship', 'expected_status' => 'packing', 'return_list' => 1])->assertStatus(422);
    post(route('admin.sales.orders.workflow.update', $paid->id), ['workflow_status' => 'ready_to_ship', 'expected_status' => 'confirmed', 'return_list' => 1])->assertStatus(422);

    expect($unbooked->fresh()->workflow_status)->toBe('packing')
        ->and($paid->fresh()->workflow_status)->toBe('confirmed');
});

it('shows a packed order as To Handover in green with Handover and a menu to print, void and cancel its booking', function () {
    mspListStudio();
    $this->loginAsAdmin();

    $typed = mspListOrder(Order::STATUS_PROCESSING, 'ready_to_ship', 'banktransfer', '0121231250');
    $booked = mspListOrder(Order::STATUS_PROCESSING, 'ready_to_ship', 'banktransfer', '0121231251');

    foreach ([[$typed, 'JT770011'], [$booked, 'JT770012']] as [$order, $awb]) {
        Shipment::factory()->create(['order_id' => $order->id])->forceFill(['track_number' => $awb, 'carrier_title' => 'J&T Express'])->save();
    }

    EasyParcelBooking::query()->create(['order_id' => $booked->id, 'mode' => 'sandbox', 'status' => EasyParcelBooking::SHIPPED, 'parcel_no' => 'ES-2612-AB12C', 'awb' => 'JT770012', 'label_url' => 'https://label.example.test/a4']);

    $html = get(route('admin.seller_workspace.orders'))->assertOk()->getContent();
    $document = new DOMDocument;
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);
    $row = fn (Order $order, string $path) => $xpath->query('//article[@data-order="'.$order->increment_id.'"]'.$path);
    $more = '//details[@data-msp-more]';

    foreach ([$typed, $booked] as $order) {
        expect(trim($row($order, '//span[@data-stage]')->item(0)->textContent))->toBe('To Handover')
            ->and($row($order, '//span[@data-stage]')->item(0)->getAttribute('class'))->toBe('msp-orders-pill is-ok')
            ->and(trim($row($order, '//button[@data-action="mark-shipped"]')->item(0)->textContent))->toBe('Handover')
            ->and(collect(iterator_to_array($row($order, $more.'//*[@data-more]')))->map(fn (DOMElement $item) => $item->getAttribute('data-more'))->all())->toBe(['awb', 'pl', 'awb-pl', 'rebook', 'booking', 'void'])
            ->and(trim($row($order, $more.'//*[@data-more="void"]')->item(0)->textContent))->toBe('Void Order')
            ->and($xpath->query('//form[@id="msp-void-'.$order->id.'"][@action="'.route('admin.sales.orders.void', $order->id).'"]')->length)->toBe(1)
            ->and($xpath->query('//form[@id="msp-void-'.$order->id.'"]/ancestor::form')->length)->toBe(0);
    }

    expect($row($booked, $more.'//a[@data-more="booking"]')->item(0)?->getAttribute('href'))->toBe(route('admin.seller_workspace.to_ship.parcels.action', ['ES-2612-AB12C', 'cancel']))
        ->and($row($booked, $more.'//a[@data-more="rebook"]')->item(0)?->getAttribute('href'))->toBe(route('admin.seller_workspace.to_ship.parcels.action', ['ES-2612-AB12C', 'rebook']))
        ->and($row($typed, $more.'//button[@data-more="rebook"]')->item(0)?->hasAttribute('disabled'))->toBeTrue()
        ->and($row($booked, $more.'//a[@data-more="awb"]')->item(0)?->getAttribute('href'))->toBe('https://label.example.test/a4')
        ->and($row($booked, '//a[@data-print="awb"]')->item(0)?->getAttribute('href'))->toBe('https://label.example.test/a4')
        ->and($row($typed, $more.'//button[@data-more="booking"]')->item(0)?->hasAttribute('disabled'))->toBeTrue()
        ->and(trim($xpath->query('//a[@data-tab="to_ship"]')->item(0)->firstChild->textContent))->toBe('To Handover')
        ->and($html)->toContain('.msp-orders-c-status .msp-orders-pill[data-stage="ready_to_ship"]');
});

it('shows a voided order\'s refund as due with a form to record it, then as sent, on the list and the order page', function () {
    mspListStudio();
    $this->loginAsAdmin();

    $order = mspListOrder(Order::STATUS_CLOSED, 'void', 'tngewallet', '0121111111');
    $expired = mspListOrder(Order::STATUS_CANCELED, 'auto_cancelled', 'tngewallet', '0122222222');
    $refund = Refund::factory()->create(['order_id' => $order->id, 'state' => 'refunded', 'grand_total' => 45.5, 'base_grand_total' => 45.5, 'payback_status' => 'due']);

    $list = function () {
        $document = new DOMDocument;
        @$document->loadHTML(get(route('admin.seller_workspace.orders', ['queue' => 'void']))->assertOk()->getContent());

        return new DOMXPath($document);
    };

    $xpath = $list();
    $row = '//article[@data-order="'.$order->increment_id.'"]';
    $due = trans('admin::order-status.refund-due', ['amount' => core()->formatBasePrice(45.5)]);

    expect(trim($xpath->query($row.'//*[@data-refund="due"]')->item(0)?->textContent ?? ''))->toBe($due)
        ->and($xpath->query('//a[@data-tab="void"]//*[@data-refunds-due]')->length)->toBe(1)
        ->and($xpath->query($row.'//input[@form="msp-refund-'.$order->id.'"]')->length)->toBe(2)
        ->and($xpath->query('//form[@id="msp-refund-'.$order->id.'"]')->item(0)?->getAttribute('action'))->toBe(route('admin.sales.orders.refund_sent', $order->id))
        ->and($xpath->query('//article[@data-order="'.$expired->increment_id.'"]//*[@data-refund or @data-refund-form]')->length)->toBe(0);

    get(route('admin.sales.orders.view', $order->id))->assertOk()->assertSeeText($due)->assertSee('name="payback_reference"', false);

    post(route('admin.sales.orders.refund_sent', $order->id), ['payback_date' => now()->format('Y-m-d'), 'payback_reference' => 'TNG-1'])->assertSessionHas('success');

    $xpath = $list();

    expect($xpath->query($row.'//*[@data-refund="due" or @data-refund-form]')->length)->toBe(0)
        ->and($xpath->query('//*[@data-refunds-due]')->length)->toBe(0)
        ->and($xpath->query($row.'//*[@data-refund="sent"]')->item(0)?->textContent)->toContain('TNG-1');

    get(route('admin.sales.orders.view', $order->id))->assertOk()->assertSeeText('TNG-1')->assertDontSee('name="payback_reference"', false);
});

it('links the customer to their order history, matched by account or e-mail', function () {
    mspListStudio();
    $this->loginAsAdmin();

    $first = mspListOrder(Order::STATUS_COMPLETED, 'delivered', 'duitnowqr_manual', '0111');
    $guest = mspListOrder(Order::STATUS_CANCELED, OrderWorkflow::VOID, 'duitnowqr_manual', '0111');
    $other = mspListOrder(Order::STATUS_PROCESSING, 'confirmed', 'duitnowqr_manual', '0222');

    $first->forceFill(['customer_email' => 'buyer@example.com', 'base_grand_total_invoiced' => 50, 'base_grand_total_refunded' => 10])->save();
    $guest->forceFill(['customer_id' => null, 'customer_email' => 'buyer@example.com', 'base_grand_total_invoiced' => 0, 'base_grand_total_refunded' => 0])->save();
    $other->forceFill(['customer_id' => null, 'customer_email' => 'someone@example.com'])->save();

    $url = route('admin.seller_workspace.orders', ['buyer' => $first->id]);

    expect(get(route('admin.seller_workspace.orders'))->assertOk()->getContent())
        ->toContain('href="'.$url.'"')
        ->not->toContain('data-msp-history');

    $html = get($url)->assertOk()->assertSeeText('Orders: 2 · Paid: '.core()->formatBasePrice(40))->getContent();

    expect($html)->toContain('Order history: Aiman Rahman')
        ->toContain('data-order="'.$first->increment_id.'"')
        ->toContain('data-order="'.$guest->increment_id.'"')
        ->not->toContain('data-order="'.$other->increment_id.'"')
        ->not->toContain('buyer@example.com');

    get(route('admin.seller_workspace.orders', ['buyer' => 99999999]))->assertNotFound();

    $panel = get(route('admin.seller_workspace.buyer_orders', $first->id))->assertOk()->assertSeeText('Orders: 2 · Paid: '.core()->formatBasePrice(40))->getContent();

    expect($panel)->toContain('data-history-order="'.$first->increment_id.'"')
        ->toContain('data-history-order="'.$guest->increment_id.'"')
        ->not->toContain('data-history-order="'.$other->increment_id.'"')
        ->not->toContain('<html');

    get(route('admin.seller_workspace.buyer_orders', 99999999))->assertNotFound();

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['dashboard']])->id]));

    get(route('admin.seller_workspace.buyer_orders', $first->id))->assertUnauthorized();
});
