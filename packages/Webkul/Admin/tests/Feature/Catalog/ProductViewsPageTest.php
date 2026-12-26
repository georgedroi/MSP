<?php

use App\Models\ProductView;
use App\Repositories\ProductViewRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderItem;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;

/**
 * A product opened the given number of times, the given number of days ago.
 */
function viewedProduct(int $views, int $daysAgo = 0)
{
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    ProductView::query()->create(['product_id' => $product->id, 'viewed_on' => now()->subDays($daysAgo)->toDateString(), 'views' => $views]);

    return $product->fresh();
}

it('lists viewed products with their views and the units ordered less cancelled ones, most viewed first', function () {
    $this->loginAsAdmin();

    $popular = viewedProduct(200);
    $sold = viewedProduct(50, 3);
    $old = viewedProduct(900, 40);

    $order = Order::factory()->create();

    foreach ([[3, 0], [2, 2]] as [$ordered, $cancelled]) {
        OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $sold->id, 'sku' => $sold->sku, 'type' => 'simple', 'name' => $sold->name, 'qty_ordered' => $ordered, 'qty_canceled' => $cancelled, 'qty_refunded' => 0]);
    }

    $rows = app(ProductViewRepository::class)->report(30, false, 50);

    expect($rows->pluck('product_id')->all())->toBe([$popular->id, $sold->id])
        ->and((int) $rows[1]->total_views)->toBe(50)
        ->and((int) $rows[1]->units)->toBe(3);

    expect(app(ProductViewRepository::class)->report(30, true, 50)->pluck('product_id')->all())->toBe([$popular->id])
        ->and(app(ProductViewRepository::class)->report(90, false, 50)->pluck('product_id')->all())->toBe([$old->id, $popular->id, $sold->id]);

    get(route('admin.seller_workspace.product_views'))
        ->assertOk()
        ->assertSee($popular->name)
        ->assertSee($sold->name)
        ->assertDontSee($old->name)
        ->assertSee(trans('admin::seller-workspace.views.off'));

    get(route('admin.seller_workspace.product_views', ['show' => 'not_ordered']))->assertOk()->assertSee($popular->name)->assertDontSee($sold->name);
});

it('is open only to staff who may see the products', function () {
    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['sales', 'sales.workspace']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    get(route('admin.seller_workspace.product_views'))->assertUnauthorized();
});
