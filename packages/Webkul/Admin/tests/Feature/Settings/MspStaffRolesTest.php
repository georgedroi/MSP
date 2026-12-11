<?php

use MSP\AdminTheme\Database\Seeders\MspStaffRolesSeeder;
use Webkul\Sales\Models\Order;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Runs the MSP staff roles seeder and signs in a new admin with the named role.
 */
function mspSignInWithStaffRole(string $name): Admin
{
    app(MspStaffRolesSeeder::class)->run();

    $admin = Admin::factory()->create(['role_id' => Role::query()->where('name', $name)->value('id')]);

    test()->loginAsAdmin($admin);

    return $admin;
}

it('only grants permission keys that exist', function () {
    $known = collect(config('acl'))->pluck('key')->all();

    foreach (MspStaffRolesSeeder::roles() as $role) {
        expect(array_diff($role['permissions'], $known))->toBe([]);
    }
});

it('creates the three roles once, updates them on a second run and leaves admin accounts on their role', function () {
    $owner = $this->loginAsAdmin();
    $ownerRole = $owner->role_id;

    app(MspStaffRolesSeeder::class)->run();

    Role::query()->where('name', 'Manager')->update(['description' => 'changed by hand']);

    app(MspStaffRolesSeeder::class)->run();

    $roles = Role::query()->whereIn('name', ['Orders & packing', 'Manager', 'Super Admin'])->get()->keyBy('name');

    expect($roles)->toHaveCount(3)
        ->and(Role::query()->where('name', 'Manager')->count())->toBe(1)
        ->and($roles['Manager']->description)->not->toBe('changed by hand')
        ->and($roles['Super Admin']->permission_type)->toBe('all')
        ->and($roles['Orders & packing']->permissions)->not->toContain('sales.refunds.create')
        ->and($roles['Manager']->permissions)->toContain('sales.refunds.create', 'sales.orders.cancel', 'marketing.promotions.cart_rules.create')
        ->and($roles['Manager']->permissions)->not->toContain('catalog.products', 'customers.customers', 'sales.orders.edit')
        ->and($owner->fresh()->role_id)->toBe($ownerRole);
});

it('lets Orders & packing work orders but refuses finance, refunds, promotions, products and customers', function () {
    mspSignInWithStaffRole('Orders & packing');

    foreach (['admin.seller_workspace.overview', 'admin.seller_workspace.orders', 'admin.seller_workspace.tng_payments', 'admin.seller_workspace.to_ship', 'admin.seller_workspace.shipping', 'admin.seller_workspace.returns', 'admin.sales.orders.index', 'admin.sales.refunds.index', 'admin.reporting.sales.index'] as $route) {
        get(route($route))->assertOk();
    }

    foreach (['admin.seller_workspace.fees', 'admin.seller_workspace.income', 'admin.seller_workspace.refunds', 'admin.marketing.promotions.cart_rules.index', 'admin.catalog.products.index', 'admin.customers.customers.index', 'admin.settings.users.index'] as $route) {
        get(route($route))->assertUnauthorized();
    }

    $order = Order::factory()->create();

    post(route('admin.sales.refunds.store', $order->id))->assertUnauthorized();
    post(route('admin.sales.orders.cancel', $order->id))->assertUnauthorized();
    post(route('admin.seller_workspace.easyparcel.connect'), ['environment' => 'sandbox'])->assertForbidden();
});

it('lets a Manager run promotions and cancel orders but keeps products, customers and finance out', function () {
    mspSignInWithStaffRole('Manager');

    foreach (['admin.marketing.promotions.cart_rules.index', 'admin.marketing.promotions.catalog_rules.index', 'admin.seller_workspace.promotions', 'admin.seller_workspace.to_ship'] as $route) {
        get(route($route))->assertOk();
    }

    foreach (['admin.catalog.products.index', 'admin.customers.customers.index', 'admin.seller_workspace.fees', 'admin.seller_workspace.income', 'admin.settings.roles.index'] as $route) {
        get(route($route))->assertUnauthorized();
    }
});
