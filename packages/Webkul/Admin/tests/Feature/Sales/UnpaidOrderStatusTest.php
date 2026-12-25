<?php

use App\Models\OrderEvent;
use App\Repositories\OrderQueueRepository;
use App\Repositories\TngPaymentAmountRepository;
use App\Support\OrderWorkflow;
use App\Support\UnpaidOrderStatus;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ViewErrorBag;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;

use function Pest\Laravel\artisan;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    Mail::fake();

    config(['responsecache.enabled' => false, 'msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();

    Cache::forget('msp-admin-theme.menu-badges');

    $this->travelTo(Carbon::parse('2026-12-26 21:00:00'));
});

/**
 * A one-item order placed the given minutes ago, at the given stage and paid with the given method.
 */
function unpaidOrder(int $minutesAgo, ?string $workflow = 'awaiting_payment', string $method = 'duitnowqr_manual', float $total = 10): Order
{
    $product = (new ProductFaker)->getSimpleProductFactory()->create();
    $totals = ['grand_total' => $total, 'base_grand_total' => $total, 'sub_total' => $total, 'base_sub_total' => $total, 'grand_total_invoiced' => 0, 'base_grand_total_invoiced' => 0, 'order_currency_code' => core()->getBaseCurrencyCode()];
    $order = Order::factory()->create(['status' => Order::STATUS_PENDING] + $totals);

    $order->forceFill(['workflow_status' => $workflow, 'created_at' => now()->subMinutes($minutesAgo)])->save();

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => $method]);

    foreach ([OrderAddress::ADDRESS_TYPE_BILLING, OrderAddress::ADDRESS_TYPE_SHIPPING] as $type) {
        OrderAddress::factory()->create(['order_id' => $order->id, 'address_type' => $type]);
    }

    OrderItem::factory()->create([
        'order_id' => $order->id, 'product_id' => $product->id, 'sku' => $product->sku, 'type' => 'simple', 'qty_ordered' => 1,
        'qty_canceled' => 0, 'qty_invoiced' => 0, 'qty_shipped' => 0, 'price' => $total, 'base_price' => $total, 'total' => $total, 'base_total' => $total,
    ]);

    $product->ordered_inventories()->updateOrCreate(['channel_id' => $order->channel_id], ['qty' => 1]);

    return $order->fresh();
}

/**
 * The trimmed text of the first node the query finds on a page.
 */
function unpaidText(string $html, string $query): string
{
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8">'.$html);

    return trim((string) (new DOMXPath($document))->query($query)->item(0)?->textContent);
}

it('names an unpaid order by its age on the dashboard, and as Unpaid coloured by its age on the order list and its own page', function (int $minutes, string $label, string $age, string $tone) {
    $this->loginAsAdmin();
    $order = unpaidOrder($minutes);

    $today = get(route('admin.dashboard.index'))->assertOk()->getContent();
    $list = get(route('admin.seller_workspace.orders'))->assertOk()->getContent();
    $page = get(route('admin.sales.orders.view', $order->id))->assertOk()->getContent();
    $listPill = '//article[@data-order="'.$order->increment_id.'"]//span[@data-stage="awaiting_payment"]';
    $pagePill = '//h1/span[contains(@class, "msp-orders-pill")]';

    expect(unpaidText($today, '//a[@data-order="'.$order->increment_id.'"]/span[contains(@class, "msp-today-pill")]'))->toBe($label);

    foreach ([[$list, $listPill], [$page, $pagePill]] as [$html, $pill]) {
        expect(unpaidText($html, $pill))->toBe('Unpaid')
            ->and(unpaidText($html, $pill.'/@data-unpaid-age'))->toBe($age)
            ->and(unpaidText($html, $pill.'/@title'))->toBe($label)
            ->and(unpaidText($html, $pill.'/@class'))->toBe('msp-orders-pill is-'.$tone);
    }
})->with([
    'new' => [0, 'Just in', UnpaidOrderStatus::JUST_IN, 'ok'],
    'before 2 hours' => [119, 'Just in', UnpaidOrderStatus::JUST_IN, 'ok'],
    'at 2 hours' => [120, 'Still Thinking', UnpaidOrderStatus::STILL_THINKING, 'gold'],
    'placed at 6pm, due tomorrow' => [180, 'Still Thinking', UnpaidOrderStatus::STILL_THINKING, 'gold'],
    'placed just before 6pm, due tonight' => [181, 'Cold', UnpaidOrderStatus::COLD, 'wine'],
    'placed at 6pm yesterday, due tonight' => [1620, 'Cold', UnpaidOrderStatus::COLD, 'wine'],
]);

it('counts the unpaid orders by age in the Unpaid box, without the old phrase', function () {
    $this->loginAsAdmin();

    foreach ([5, 60, 180, 600] as $minutes) {
        unpaidOrder($minutes);
    }

    unpaidOrder(600, 'awaiting_verification');

    $html = get(route('admin.dashboard.index'))->assertOk()->getContent();
    $count = fn (string $age) => unpaidText($html, '//*[@data-task-card="unpaid"]//a[@data-age="'.$age.'"]/b');

    expect($html)->not->toContain('Waiting for the customer to pay')
        ->and(unpaidText($html, '//a[@data-task="unpaid"]//span[contains(@class, "msp-today-task-count")]'))->toBe('4')
        ->and($count(UnpaidOrderStatus::JUST_IN))->toBe('2')
        ->and($count(UnpaidOrderStatus::STILL_THINKING))->toBe('1')
        ->and($count(UnpaidOrderStatus::COLD))->toBe('1');
});

it('links each unpaid age on the dashboard to the order list shortlisted to that age', function () {
    $this->loginAsAdmin();

    $orders = [
        UnpaidOrderStatus::JUST_IN => unpaidOrder(5),
        UnpaidOrderStatus::STILL_THINKING => unpaidOrder(180),
        UnpaidOrderStatus::COLD => unpaidOrder(600),
    ];
    $verify = unpaidOrder(600, 'awaiting_verification');

    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="utf-8">'.get(route('admin.dashboard.index'))->assertOk()->getContent());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//a[@data-task="unpaid"]//a')->length)->toBe(0);

    foreach ($orders as $age => $order) {
        $href = $xpath->query('//*[@data-task-card="unpaid"]//a[@data-age="'.$age.'"]')->item(0)?->getAttribute('href');

        expect($href)->toBe(route('admin.seller_workspace.orders', ['age' => $age]));

        $list = get($href)->assertOk()->getContent();
        $shown = [];

        foreach ($orders + ['verify' => $verify] as $key => $other) {
            if (str_contains($list, 'data-order="'.$other->increment_id.'"')) {
                $shown[] = $key;
            }
        }

        expect($shown)->toBe([$age])
            ->and(unpaidText($list, '//nav[contains(@class, "msp-orders-tabs")]//a[@aria-current="page"]/@data-tab'))->toBe('awaiting_payment')
            ->and(unpaidText($list, '//a[@data-age="'.$age.'"][@aria-current="true"]'))->toBe(trans('admin::order-status.'.$age));
    }

    get(route('admin.seller_workspace.orders', ['age' => 'lukewarm']))->assertSessionHasErrors('age');
});

it('cancels an order past its deadline and grace period, frees its stock and shows Expired', function () {
    $this->loginAsAdmin();
    $late = unpaidOrder(1621);
    $legacy = unpaidOrder(3000, null);
    $recent = unpaidOrder(1620);

    artisan('manpleasure:cancel-unpaid-orders')->assertSuccessful();

    expect($late->fresh()->status)->toBe(Order::STATUS_CANCELED)
        ->and($late->fresh()->workflow_status)->toBe(UnpaidOrderStatus::AUTO_CANCELLED)
        ->and(OrderWorkflow::current($late->fresh()))->toBe('cancelled')
        ->and($late->items()->first()->qty_canceled)->toEqual(1)
        ->and((int) $late->items()->first()->product->ordered_inventories()->first()->qty)->toBe(0)
        ->and(OrderEvent::query()->where('order_id', $late->id)->pluck('detail')->all())->toBe(['awaiting_payment', UnpaidOrderStatus::AUTO_CANCELLED])
        ->and($legacy->fresh()->status)->toBe(Order::STATUS_CANCELED)
        ->and($recent->fresh()->status)->toBe(Order::STATUS_PENDING);

    $list = get(route('admin.seller_workspace.orders'))->assertOk()->getContent();
    $page = get(route('admin.sales.orders.view', $late->id))->assertOk()->getContent();

    expect(unpaidText($list, '//article[@data-order="'.$late->increment_id.'"]//span[@data-stage]'))->toBe('Expired')
        ->and(unpaidText($page, '//h1/span[contains(@class, "msp-orders-pill")]'))->toBe('Expired');
});

it('never cancels an order with a payment to check, a paid one, or one outside the manual payment steps', function () {
    $verify = unpaidOrder(3000, 'awaiting_verification');
    $query = unpaidOrder(3000, 'payment_clarification');
    $paid = unpaidOrder(3000, 'confirmed');
    $other = unpaidOrder(3000, null, 'cashondelivery');
    $slip = unpaidOrder(3000, null);

    app(PaymentReceiptRepository::class)->create(['order_id' => $slip->id, 'receipt_path' => 'receipts/x.jpg', 'status' => 'pending']);

    artisan('manpleasure:cancel-unpaid-orders')->assertSuccessful();

    foreach ([$verify, $query, $paid, $other, $slip] as $order) {
        expect($order->fresh()->status)->toBe(Order::STATUS_PENDING);
    }
});

it('checks the order again before cancelling, so a payment that just arrived wins', function () {
    $order = unpaidOrder(1700);
    $queue = app(OrderQueueRepository::class);

    expect($queue->unpaidIdsPlacedUntil(UnpaidOrderStatus::cancelUntil()))->toContain($order->id);

    $order->forceFill(['workflow_status' => 'confirmed'])->save();

    expect($queue->cancelUnpaid($order->id, UnpaidOrderStatus::cancelUntil()))->toBeFalse()
        ->and($order->fresh()->status)->toBe(Order::STATUS_PENDING);
});

it('keeps an order its customer cancelled as Cancelled and, unlike an auto-cancelled one, under Returns', function () {
    $order = unpaidOrder(60);
    $late = unpaidOrder(1700);

    app(OrderQueueRepository::class)->cancel($order);
    app(OrderQueueRepository::class)->cancelUnpaid($late->id, UnpaidOrderStatus::cancelUntil());

    expect(UnpaidOrderStatus::key($order->fresh(), OrderWorkflow::current($order->fresh())))->toBe('cancelled')
        ->and(OrderEvent::query()->where('order_id', $order->id)->pluck('detail')->all())->toBe(['awaiting_payment', 'cancelled'])
        ->and(app(OrderQueueRepository::class)->queueIds('returns'))->toContain($order->id)->not->toContain($late->id);
});

it('lists expired orders and orders cancelled by staff under the Void tab only', function () {
    $this->loginAsAdmin();

    $expired = unpaidOrder(1700);
    $void = unpaidOrder(60);
    $customer = unpaidOrder(60);
    $open = unpaidOrder(60);

    artisan('manpleasure:cancel-unpaid-orders')->assertSuccessful();
    post(route('admin.sales.orders.cancel', $void->id))->assertSessionHas('success');
    app(OrderQueueRepository::class)->cancel($customer);

    $list = get(route('admin.seller_workspace.orders', ['queue' => 'void']))->assertOk()->getContent();
    $pill = fn (Order $order) => unpaidText($list, '//article[@data-order="'.$order->increment_id.'"]//span[@data-stage]');

    expect(app(OrderQueueRepository::class)->queueIds('void'))->toBe([$void->id, $expired->id])
        ->and(app(OrderQueueRepository::class)->queueIds('returns'))->toBe([$customer->id])
        ->and(app(OrderQueueRepository::class)->queueIds('awaiting_payment'))->toBe([$open->id])
        ->and($pill($expired))->toBe('Expired')
        ->and($pill($void))->toBe('Void')
        ->and($pill($customer))->toBe('')
        ->and(unpaidText($list, '//nav[contains(@class, "msp-orders-tabs")]//a[@aria-current="page"]/@data-tab'))->toBe('void')
        ->and(unpaidText($list, '//a[@data-tab="void"]/span'))->toBe('2')
        ->and($list)->toContain('Manage Orders')
        ->and((int) $void->items()->first()->qty_canceled)->toBe(1)
        ->and(OrderEvent::query()->where('order_id', $void->id)->pluck('detail')->all())->toBe(['awaiting_payment', 'void']);
});

it('keeps the stage of a partly invoiced order when staff cancel the rest of it', function () {
    $this->loginAsAdmin();

    $order = unpaidOrder(60, 'confirmed');
    $order->items()->first()->forceFill(['qty_ordered' => 2, 'qty_invoiced' => 1])->save();

    post(route('admin.sales.orders.cancel', $order->id));

    expect($order->fresh()->workflow_status)->toBe('confirmed')
        ->and(app(OrderQueueRepository::class)->queueIds('void'))->not->toContain($order->id);
});

it('keeps the exact amount of an auto-cancelled order reserved, so its late payment matches no other order', function () {
    $amounts = app(TngPaymentAmountRepository::class);
    $late = unpaidOrder(1700, 'awaiting_payment', 'tngewallet', 12.34);

    expect((string) $amounts->assign($late)->amount)->toBe('12.34');

    artisan('manpleasure:cancel-unpaid-orders')->assertSuccessful();

    expect((string) $amounts->assign(unpaidOrder(0, 'awaiting_payment', 'tngewallet', 12.34))->amount)->toBe('12.33')
        ->and($amounts->waiting('12.34'))->toHaveCount(0);
});

it('runs every five minutes, and cancels nothing when turned off', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'manpleasure:cancel-unpaid-orders'));

    expect($event?->expression)->toBe('*/5 * * * *');

    config(['manpleasure-orders.payment_deadline.cancel' => false]);
    $order = unpaidOrder(5000);

    artisan('manpleasure:cancel-unpaid-orders')->assertSuccessful();

    expect($order->fresh()->status)->toBe(Order::STATUS_PENDING);
});

it('gives an order until 11pm the same day, or the next day when placed from 6pm, and cancels it at midnight', function (string $placed, string $payBy, string $cancelled) {
    $this->travelTo(Carbon::parse($placed));
    $order = unpaidOrder(0);

    expect(UnpaidOrderStatus::payBy($order)->toDateTimeString())->toBe($payBy);

    $this->travelTo(Carbon::parse($cancelled)->subSecond());
    artisan('manpleasure:cancel-unpaid-orders')->assertSuccessful();
    expect($order->fresh()->status)->toBe(Order::STATUS_PENDING);

    $this->travelTo(Carbon::parse($cancelled));
    artisan('manpleasure:cancel-unpaid-orders')->assertSuccessful();
    expect($order->fresh()->workflow_status)->toBe(UnpaidOrderStatus::AUTO_CANCELLED);
})->with([
    'just after midnight' => ['2026-12-26 00:00:00', '2026-12-26 23:00:00', '2026-12-27 00:00:00'],
    'morning' => ['2026-12-26 10:00:00', '2026-12-26 23:00:00', '2026-12-27 00:00:00'],
    'just before 6pm' => ['2026-12-26 17:59:59', '2026-12-26 23:00:00', '2026-12-27 00:00:00'],
    'at 6pm' => ['2026-12-26 18:00:00', '2026-12-27 23:00:00', '2026-12-28 00:00:00'],
    'late on New Year\'s Eve' => ['2026-12-31 23:50:00', '2027-01-01 23:00:00', '2027-01-02 00:00:00'],
]);

it('tells the customer the deadline on the order page and in the order email only while the order waits for payment', function () {
    $order = unpaidOrder(600);
    $text = trans('manpleasure.pay-by', ['deadline' => '11:00 PM, Sat 26 Dec']);
    $page = fn () => get(URL::temporarySignedRoute('payment.orders.receipt.show', now()->addDay(), ['id' => $order->link_key]))->assertOk();
    $email = fn () => view('shop::emails.orders.created', ['order' => $order->fresh()])->render();

    $page()->assertSeeText($text);
    expect($email())->toContain($text);

    themes()->set('manpleasure');
    expect(view('shop::checkout.success', ['order' => $order->fresh(), 'errors' => new ViewErrorBag])->render())->toContain($text);

    config(['manpleasure-orders.payment_deadline.cancel' => false]);
    $page()->assertDontSee('data-pay-by', false);

    config(['manpleasure-orders.payment_deadline.cancel' => true]);
    $order->forceFill(['workflow_status' => 'confirmed'])->save();
    $page()->assertDontSee('data-pay-by', false);
    expect($email())->not->toContain('data-pay-by');
});
