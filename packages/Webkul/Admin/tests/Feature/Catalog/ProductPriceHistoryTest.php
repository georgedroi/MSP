<?php

use App\Models\ProductPriceHistory;
use App\Repositories\ProductPriceHistoryRepository;
use App\Support\ProductCurrency;
use Illuminate\Support\Facades\Event;
use Webkul\Product\Models\Product as ProductModel;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderItem;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\getJson;
use function Pest\Laravel\putJson;

/**
 * A product's recorded price points as [price, special price, from, to, source], oldest first.
 */
function mspPricePoints(int $productId): array
{
    return ProductPriceHistory::query()->where('product_id', $productId)->orderBy('created_at')->orderBy('id')->get()
        ->map(fn ($point) => [
            $point->price === null ? null : number_format((float) $point->price, 2, '.', ''),
            $point->special_price === null ? null : number_format((float) $point->special_price, 2, '.', ''),
            $point->special_price_from?->toDateString(),
            $point->special_price_to?->toDateString(),
            $point->source,
        ])
        ->all();
}

/**
 * Set a product's price without any save event, as pricing stored before price history existed.
 */
function mspQuietPrice(int $productId, float $price): void
{
    app(ProductRepository::class)->update(['price' => $price, 'channel' => core()->getDefaultChannelCode(), 'locale' => 'en'], $productId, ['price']);
}

/**
 * One order line for the product, placed at the given moment.
 */
function mspSold(ProductModel $product, int $qty, $at, int $canceled = 0, int $refunded = 0): void
{
    $order = Order::factory()->create(['status' => 'processing', 'created_at' => $at]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_type' => $product::class,
        'type' => 'simple',
        'sku' => $product->sku,
        'qty_ordered' => $qty,
        'qty_canceled' => $canceled,
        'qty_refunded' => $refunded,
        'created_at' => $at,
    ]);
}

it('records a price point for each save that changes pricing, keeping the pricing from before the first change', function () {
    $product = ProductModel::factory()->simple()->create();
    $admin = $this->loginAsAdmin();
    $url = route('admin.catalog.product_pricing.update', $product->id);

    mspQuietPrice($product->id, 400);

    putJson($url, ['price' => '349.00', 'special_price' => '279.20', 'special_price_from' => '2026-12-12', 'special_price_to' => '2026-12-22'])->assertOk();
    putJson($url, ['price' => '349.00', 'special_price' => '279.20', 'special_price_from' => '2026-12-12', 'special_price_to' => '2026-12-22'])->assertOk();
    putJson($url, ['price' => '349.00', 'special_price' => ''])->assertOk();

    expect(mspPricePoints($product->id))->toBe([
        ['400.00', null, null, null, ProductPriceHistoryRepository::BASELINE],
        ['349.00', '279.20', '2026-12-12', '2026-12-22', 'admin.catalog.product_pricing.update'],
        ['349.00', null, null, null, 'admin.catalog.product_pricing.update'],
    ]);

    $points = ProductPriceHistory::query()->where('product_id', $product->id)->orderBy('id')->get();

    expect($points[0]->admin_id)->toBeNull()
        ->and($points[0]->created_at->equalTo($product->fresh()->created_at))->toBeTrue()
        ->and($points[1]->admin_id)->toBe($admin->id);
});

it('records nothing when a save is refused or only stock changes', function () {
    $product = ProductModel::factory()->simple()->create();
    $this->loginAsAdmin();

    putJson(route('admin.catalog.product_pricing.update', $product->id), ['price' => '10.00', 'special_price' => '12.00'])->assertUnprocessable();

    putJson(route('admin.catalog.product_stock.update', $product->id), ['inventories' => []]);

    expect(mspPricePoints($product->id))->toBe([]);
});

it('counts the units sold while each price point applied, less cancelled and refunded units', function () {
    $product = ProductModel::factory()->simple()->create();
    $product->forceFill(['created_at' => now()->subDays(10)])->save();
    $this->loginAsAdmin();

    mspQuietPrice($product->id, 100);
    mspSold($product, 2, now()->subDays(5));

    $this->travelTo(now()->subDays(3));
    putJson(route('admin.catalog.product_pricing.update', $product->id), ['price' => '90.00'])->assertOk();
    $this->travelBack();

    mspSold($product, 3, now()->subDays(2), canceled: 1);
    mspSold($product, 1, now()->subDays(2), refunded: 1);

    $this->travelTo(now()->subDay());
    putJson(route('admin.catalog.product_pricing.update', $product->id), ['price' => '80.00'])->assertOk();
    $this->travelBack();

    mspSold($product, 4, now());

    $latest = app(ProductPriceHistoryRepository::class)->latest($product->id);

    expect(array_map(fn ($entry) => [(float) $entry['point']->price, $entry['sold'], $entry['until'] === null], $latest))->toBe([
        [80.0, 4, true],
        [90.0, 2, false],
        [100.0, 2, false],
    ]);
});

it('shows each price point with its dates, units sold and who saved it, and keeps it from roles without pricing', function () {
    $product = ProductModel::factory()->simple()->create();
    $admin = $this->loginAsAdmin();
    $money = app(ProductCurrency::class);

    mspQuietPrice($product->id, 50);

    putJson(route('admin.catalog.product_pricing.update', $product->id), ['price' => '45.00', 'special_price' => '40.00', 'special_price_to' => '2026-12-31'])->assertOk();

    mspSold($product, 3, now()->addSecond());

    $history = getJson(route('admin.catalog.product_pricing.show', $product->id))->assertOk()->json('data.history');

    expect($history)->toHaveCount(2)
        ->and($history[0]['when'])->toEndWith(' – '.trans('admin::seller-workspace.editor.history-now'))
        ->and($history[0]['text'])->toBe(implode(' · ', [
            trans('admin::seller-workspace.editor.history-price', ['price' => $money->format(45.0)]),
            trans('admin::seller-workspace.editor.history-discount', ['price' => $money->format(40.0)]).' ('.trans('admin::seller-workspace.editor.history-dates', ['from' => '…', 'to' => '31 Dec 2026']).')',
            trans('admin::seller-workspace.editor.history-sold', ['count' => 3]),
        ]))
        ->and($history[0]['sold'])->toBe(3)
        ->and($history[0]['by'])->toBe($admin->name)
        ->and($history[1]['note'])->toBe(trans('admin::seller-workspace.editor.history-baseline'));

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['catalog', 'catalog.products']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    getJson(route('admin.catalog.product_pricing.show', $product->id))->assertUnauthorized();
});

it('records the pricing a copied product starts with', function () {
    $product = ProductModel::factory()->simple()->create();
    $this->loginAsAdmin();

    putJson(route('admin.catalog.product_pricing.update', $product->id), ['price' => '80.00', 'special_price' => '60.00'])->assertOk();

    $copy = app(ProductRepository::class)->copy($product->id);

    Event::dispatch('catalog.product.create.after', $copy);

    expect(array_map(fn ($point) => array_slice($point, 0, 4), mspPricePoints($copy->id)))->toBe([
        ['80.00', '60.00', null, null],
    ]);
});
