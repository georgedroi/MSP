<?php

use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerGroup;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Models\ProductReview;
use Webkul\Sales\Models\Order;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;

/**
 * Switches the studio admin theme on for this test.
 */
function mspCustomersStudio(): void
{
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();
}

/**
 * An order for a customer, or for a guest when no customer is given.
 */
function mspCustomersOrder(?Customer $customer, float $total, string $status = 'completed', array $guest = []): Order
{
    return Order::factory()->create(array_merge([
        'status' => $status,
        'base_grand_total' => $total,
        'grand_total' => $total,
        'base_grand_total_refunded' => 0,
        'customer_id' => $customer?->id,
        'customer_email' => $customer?->email,
        'customer_first_name' => $customer?->first_name,
        'customer_last_name' => $customer?->last_name,
        'is_guest' => $customer ? 0 : 1,
    ], $guest));
}

/**
 * The studio customer page for a query.
 */
function mspCustomersPage(array $query = []): string
{
    return get(route('admin.seller_workspace.customers', $query))->assertOk()->getContent();
}

it('keeps the classic customer list while the studio theme is off', function () {
    $this->loginAsAdmin();

    expect(mspCustomersPage())->not->toContain('data-msp-customers');
});

it('shows each customer with orders, spend after refunds and last order, leaving out cancelled orders', function () {
    mspCustomersStudio();
    $this->loginAsAdmin();

    $buyer = Customer::factory()->create(['first_name' => 'Studio', 'last_name' => 'Buyer']);

    mspCustomersOrder($buyer, 100);
    mspCustomersOrder($buyer, 50)->forceFill(['base_grand_total_refunded' => 20])->save();
    mspCustomersOrder($buyer, 999, 'canceled');

    $html = mspCustomersPage(['search' => $buyer->email]);

    preg_match('/<tr data-customer="'.$buyer->id.'">.*?<\/tr>/s', $html, $row);

    expect($row[0])->toContain('>2</td>')
        ->toContain(core()->formatBasePrice(130))
        ->toContain('Studio Buyer')
        ->toContain(route('admin.msp_studio.customers.edit', $buyer->id));
});

it('filters by customer group and lists guest buyers by email', function () {
    mspCustomersStudio();
    $this->loginAsAdmin();

    $wholesale = CustomerGroup::query()->where('code', 'wholesale')->firstOrFail();
    $general = Customer::factory()->create(['customer_group_id' => CustomerGroup::query()->where('code', 'general')->value('id')]);
    $trade = Customer::factory()->create(['customer_group_id' => $wholesale->id]);

    mspCustomersOrder(null, 40, 'completed', ['customer_email' => 'guest.buyer@example.test', 'customer_first_name' => 'Guest', 'customer_last_name' => 'Buyer']);
    mspCustomersOrder(null, 60, 'completed', ['customer_email' => 'guest.buyer@example.test', 'customer_first_name' => 'Guest', 'customer_last_name' => 'Buyer']);

    expect(mspCustomersPage(['group' => 'wholesale']))->toContain('data-customer="'.$trade->id.'"')->not->toContain('data-customer="'.$general->id.'"');

    $guests = mspCustomersPage(['group' => 'guest']);

    preg_match('/<tr data-customer="guest.buyer@example.test">.*?<\/tr>/s', $guests, $row);

    expect($row[0])->toContain('>2</td>')
        ->toContain(core()->formatBasePrice(100))
        ->toContain(e(route('admin.seller_workspace.orders', ['search' => 'guest.buyer@example.test'])))
        ->and($guests)->not->toContain('data-customer="'.$trade->id.'"');

    get(route('admin.seller_workspace.customers', ['group' => 'no-such-group']))->assertNotFound();
});

it('lists reviews waiting for approval with approve and hide buttons only for roles that may edit them', function () {
    mspCustomersStudio();
    $this->loginAsAdmin();

    $product = (new ProductFaker)->getSimpleProductFactory()->create();
    $pending = ProductReview::factory()->create(['product_id' => $product->id, 'status' => 'pending', 'rating' => 4, 'comment' => 'Discreet parcel, works well.']);
    $approved = ProductReview::factory()->create(['product_id' => $product->id, 'status' => 'approved', 'rating' => 5]);

    $html = mspCustomersPage();

    expect($html)->toContain('data-review="'.$pending->id.'"')
        ->not->toContain('data-review="'.$approved->id.'"')
        ->toContain('Discreet parcel, works well.')
        ->toContain('action="'.route('admin.customers.customers.review.update', $pending->id).'"');

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['customers', 'customers.customers', 'customers.customers.workspace', 'customers.reviews']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    expect(mspCustomersPage())->toContain('data-review="'.$pending->id.'"')
        ->not->toContain('action="'.route('admin.customers.customers.review.update', $pending->id).'"');
});
