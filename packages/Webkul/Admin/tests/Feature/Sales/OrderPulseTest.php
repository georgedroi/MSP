<?php

use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderPayment;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

/**
 * An order at the given workflow stage, paid by DuitNow.
 */
function pulseOrder(string $status, ?string $workflow): Order
{
    $order = Order::factory()->create(['status' => $status]);

    $order->forceFill(['workflow_status' => $workflow])->save();

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => 'duitnowqr_manual', 'method_title' => 'DuitNow QR']);

    return $order;
}

it('does not tell a signed-out visitor about orders', function () {
    get(route('admin.seller_workspace.pulse'))->assertRedirect();
});

it('reports the newest order, how many came in after the one the page saw, and the orders waiting for payment verification', function () {
    $this->loginAsAdmin();

    $seen = pulseOrder('pending', 'awaiting_payment');

    $paid = pulseOrder('pending', 'awaiting_verification');

    $placed = pulseOrder('pending', 'awaiting_payment');

    $pulse = getJson(route('admin.seller_workspace.pulse', ['since' => $seen->id]))->assertOk()->json();

    expect($pulse['latest'])->toBe($placed->id)
        ->and($pulse['new_orders'])->toBe(2)
        ->and($pulse['to_verify'])->toContain($paid->id)
        ->not->toContain($placed->id)
        ->not->toContain($seen->id);

    expect(getJson(route('admin.seller_workspace.pulse', ['since' => $placed->id]))->json('new_orders'))->toBe(0)
        ->and(getJson(route('admin.seller_workspace.pulse'))->json('new_orders'))->toBe(0);
});

it('refuses a since value that is not an order number', function () {
    $this->loginAsAdmin();

    getJson(route('admin.seller_workspace.pulse', ['since' => 'abc']))->assertUnprocessable();
});

it('watches for order, payment and shipment changes every 15 seconds on every order, payment and shipment page only', function () {
    $this->loginAsAdmin();

    foreach (['overview', 'orders', 'shipping', 'returns', 'refunds', 'income', 'to_ship', 'tng_payments'] as $page) {
        expect(get(route('admin.seller_workspace.'.$page))->assertOk()->getContent())
            ->toContain('data-msw-pulse')
            ->toContain('const every = 15000;');
    }

    foreach (['products', 'customers', 'reviews', 'settings'] as $page) {
        expect(get(route('admin.seller_workspace.'.$page))->assertOk()->getContent())->not->toContain('data-msw-pulse');
    }
});

it('reports the newest event of the order an order page watches', function () {
    $this->loginAsAdmin();

    $order = pulseOrder('pending', 'awaiting_payment');

    $other = pulseOrder('pending', 'awaiting_payment');

    $before = getJson(route('admin.seller_workspace.pulse', ['order' => $order->id]))->assertOk()->json('order_event');

    expect(getJson(route('admin.seller_workspace.pulse'))->json('order_event'))->toBeNull();

    $other->forceFill(['workflow_status' => 'awaiting_verification'])->save();

    expect(getJson(route('admin.seller_workspace.pulse', ['order' => $order->id]))->json('order_event'))->toBe($before);

    $order->forceFill(['workflow_status' => 'awaiting_verification'])->save();

    expect(getJson(route('admin.seller_workspace.pulse', ['order' => $order->id]))->json('order_event'))->toBeGreaterThan($before);

    getJson(route('admin.seller_workspace.pulse', ['order' => 'abc']))->assertUnprocessable();
});

it('updates the numbers in place instead of showing a popup when orders or payments change', function () {
    config(['msp-admin-theme.theme' => 'studio']);

    $this->loginAsAdmin();

    $overview = get(route('admin.seller_workspace.overview'))->assertOk()->getContent();
    $orders = get(route('admin.seller_workspace.orders'))->assertOk()->getContent();

    expect($overview)
        ->toContain('data-msw-pulse')
        ->not->toContain('data-msw-pulse-show')
        ->not->toContain('class="msw-pulse"')
        ->toContain('data-msw-live="tasks"')
        ->toContain('data-msw-live="figures"')
        ->toContain('data-msw-live="recent"')
        ->toContain('data-msw-live="menu-orders"')
        ->toContain("querySelectorAll('[data-msw-live]')")
        ->and($orders)
        ->toContain('data-msw-pulse')
        ->toContain('data-msw-live="tabs"')
        ->toContain('data-msw-live="menu-orders"')
        ->not->toContain('data-msw-pulse-show');
});
