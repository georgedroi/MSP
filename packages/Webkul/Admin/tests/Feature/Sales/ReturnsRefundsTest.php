<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Customer\Models\Customer;
use Webkul\RMA\Enums\DefaultRMAStatusEnum;
use Webkul\RMA\Models\RMA;
use Webkul\RMA\Models\RMAItem;
use Webkul\RMA\Repositories\RMARepository;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Sales\Repositories\RefundRepository;
use Webkul\Shop\Mail\Customer\RMA\AdminToCustomerConversationNotification;
use Webkul\Shop\Mail\Order\RefundedNotification;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

beforeEach(fn () => Mail::fake());

/**
 * A pending return of 2 delivered items at RM20 each, from an order that also paid RM8 shipping.
 */
function returnRequest(): RMA
{
    $customer = Customer::factory()->create();

    $order = Order::factory()->create([
        'customer_id' => $customer->id,
        'customer_email' => $customer->email,
        'customer_first_name' => 'Aiman',
        'customer_last_name' => 'Rahman',
        'status' => Order::STATUS_COMPLETED,
        'workflow_status' => 'delivered',
        'base_currency_code' => 'MYR',
        'channel_currency_code' => 'MYR',
        'order_currency_code' => 'MYR',
        'grand_total' => 48, 'base_grand_total' => 48,
        'grand_total_invoiced' => 48, 'base_grand_total_invoiced' => 48,
        'sub_total' => 40, 'base_sub_total' => 40,
        'sub_total_invoiced' => 40, 'base_sub_total_invoiced' => 40,
        'shipping_amount' => 8, 'base_shipping_amount' => 8,
        'shipping_invoiced' => 8, 'base_shipping_invoiced' => 8,
    ]);

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => 'duitnowqr_manual']);

    $item = OrderItem::factory()->create([
        'order_id' => $order->id, 'type' => 'simple', 'name' => 'Sample Pouch', 'qty_ordered' => 2, 'qty_invoiced' => 2, 'qty_shipped' => 2,
        'price' => 20, 'base_price' => 20, 'total' => 40, 'base_total' => 40, 'total_invoiced' => 40, 'base_total_invoiced' => 40,
        'tax_amount' => 0, 'base_tax_amount' => 0, 'discount_amount' => 0, 'base_discount_amount' => 0,
    ]);

    $rma = RMA::create(['order_id' => $order->id, 'rma_status_id' => DefaultRMAStatusEnum::PENDING->value, 'information' => 'Arrived broken']);

    RMAItem::create(['rma_id' => $rma->id, 'order_item_id' => $item->id, 'quantity' => 2, 'resolution' => 'return', 'rma_reason_id' => DB::table('rma_reasons')->value('id')]);

    return $rma;
}

/**
 * Whether a tab of the studio Returns & Refunds page lists the return.
 */
function returnListed(string $tab, RMA $rma): bool
{
    return str_contains(get(route('admin.seller_workspace.returns', ['tab' => $tab]))->assertOk()->getContent(), 'data-return="'.$rma->id.'"');
}

it('leaves an approved refund due and closes the return and e-mails the refund only once it is recorded as sent', function () {
    config(['msp-admin-theme.theme' => 'studio']);
    AdminThemeServiceProvider::useStudioViews();

    $this->loginAsAdmin();

    $rma = returnRequest();

    get(route('admin.seller_workspace.returns'))->assertOk()->assertSeeText(['Returns & Refunds', 'Sample Pouch × 2', 'Aiman Rahman', core()->formatBasePrice(40)]);

    expect(returnListed('review', $rma))->toBeTrue()->and(returnListed('refund', $rma))->toBeFalse()->and(returnListed('done', $rma))->toBeFalse();

    post(route('admin.returns.refund', $rma->id), ['with_shipping' => 1])->assertSessionHas('success');
    post(route('admin.returns.refund', $rma->id))->assertSessionHas('error', trans('admin::order-status.returns.handled'));

    $refund = DB::table('refunds')->where('rma_id', $rma->id)->get()->sole();

    expect((float) $refund->base_grand_total)->toBe(48.0)
        ->and($refund->payback_status)->toBe('due')
        ->and($rma->refresh()->outcome)->toBe('refund')
        ->and($rma->rma_status_id)->toBe(DefaultRMAStatusEnum::ACCEPT->value)
        ->and(app(RefundRepository::class)->countPaybacksDue(true))->toBe(0)
        ->and(app(RMARepository::class)->canCancelRma($rma))->toBeFalse()
        ->and(returnListed('review', $rma))->toBeFalse()
        ->and(returnListed('refund', $rma))->toBeTrue();

    Mail::assertQueued(AdminToCustomerConversationNotification::class, 1);
    Mail::assertNotQueued(RefundedNotification::class);

    post(route('admin.sales.orders.refund_sent', $rma->order_id), ['payback_date' => now()->format('Y-m-d'), 'payback_reference' => 'TNG-9', 'refund_id' => $refund->id])->assertSessionHas('success');

    Mail::assertQueued(RefundedNotification::class, 1);

    expect($rma->refresh()->rma_status_id)->toBe(DefaultRMAStatusEnum::RECEIVED_PACKAGE->value)
        ->and(returnListed('refund', $rma))->toBeFalse()
        ->and(returnListed('done', $rma))->toBeTrue();
});

it('sends a replacement without refunding, and declines with a reason', function () {
    config(['msp-admin-theme.theme' => 'studio']);
    AdminThemeServiceProvider::useStudioViews();

    $this->loginAsAdmin();

    [$swap, $refused] = [returnRequest(), returnRequest()];

    post(route('admin.returns.replacement_sent', $swap->id), ['reference' => 'JT1'])->assertSessionHas('error');
    post(route('admin.returns.replace', $swap->id))->assertSessionHas('success');
    post(route('admin.returns.refund', $swap->id))->assertSessionHas('error');

    expect(returnListed('review', $swap))->toBeTrue();

    post(route('admin.returns.replacement_sent', $swap->id), [])->assertSessionHasErrors('reference');
    post(route('admin.returns.replacement_sent', $swap->id), ['reference' => 'J&T 123'])->assertSessionHas('success');

    post(route('admin.returns.decline', $refused->id), [])->assertSessionHasErrors('reason');
    post(route('admin.returns.decline', $refused->id), ['reason' => 'Opened item'])->assertSessionHas('success');

    expect($swap->refresh()->rma_status_id)->toBe(DefaultRMAStatusEnum::SOLVED->value)
        ->and($swap->replacement_reference)->toBe('J&T 123')
        ->and($refused->refresh()->rma_status_id)->toBe(DefaultRMAStatusEnum::DECLINED->value)
        ->and($refused->messages()->latest('id')->value('message'))->toContain('Opened item')
        ->and(DB::table('refunds')->whereIn('order_id', [$swap->order_id, $refused->order_id])->count())->toBe(0)
        ->and(returnListed('done', $swap))->toBeTrue();
});

it('leaves the refund due when it is made from the full return page', function () {
    $this->loginAsAdmin();

    $rma = returnRequest();

    post(route('admin.sales.rma.requests.update-status', $rma->id), ['rma_status_id' => DefaultRMAStatusEnum::ACCEPT->value])->assertOk();

    get(route('admin.sales.rma.requests.view', $rma->id))->assertOk()->assertSee('refundItemModal', false);

    postJson(route('admin.sales.rma.requests.update-status', $rma->id), ['rma_status_id' => DefaultRMAStatusEnum::RECEIVED_PACKAGE->value, 'shipping' => 0])
        ->assertOk()
        ->assertJsonMissingPath('error');

    expect(DB::table('refunds')->where('rma_id', $rma->id)->value('payback_status'))->toBe('due')
        ->and($rma->refresh()->rma_status_id)->toBe(DefaultRMAStatusEnum::ACCEPT->value);

    get(route('admin.sales.rma.requests.view', $rma->id))->assertOk()->assertDontSee('refundItemModal', false);
});

it('refuses a refund by staff who may only handle returns', function () {
    $rma = returnRequest();
    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales', 'sales.rma', 'sales.rma.requests', 'sales.rma.workspace']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    post(route('admin.returns.refund', $rma->id))->assertForbidden();
    postJson(route('admin.sales.rma.requests.update-status', $rma->id), ['rma_status_id' => DefaultRMAStatusEnum::RECEIVED_PACKAGE->value])->assertForbidden();
    post(route('admin.returns.replace', $rma->id))->assertSessionHas('success');

    expect(DB::table('refunds')->where('rma_id', $rma->id)->count())->toBe(0);
});
