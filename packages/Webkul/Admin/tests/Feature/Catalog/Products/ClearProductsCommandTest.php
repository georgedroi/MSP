<?php

use Illuminate\Support\Facades\Storage;
use Webkul\Category\Models\Category;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartItem;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductReview;
use Webkul\RMA\Repositories\RMAItemRepository;

use function Pest\Laravel\artisan;

/**
 * Build a catalog with a simple product, a configurable product with variants, a review, an open cart
 * holding a product and a closed cart.
 */
function clearProductsCatalog(): array
{
    $simple = (new ProductFaker)->getSimpleProductFactory()->create();

    $configurable = (new ProductFaker)->getConfigurableProductFactory()->create();

    $customer = Customer::factory()->create();

    ProductReview::factory()->create([
        'product_id' => $simple->id,
        'customer_id' => $customer->id,
        'name' => $customer->name,
    ]);

    $openCart = Cart::factory()->create(['customer_id' => $customer->id, 'is_guest' => 0, 'is_active' => 1]);

    CartItem::factory()->create([
        'cart_id' => $openCart->id,
        'product_id' => $simple->id,
        'sku' => $simple->sku,
        'type' => $simple->type,
        'name' => 'Kept neutral',
        'quantity' => 1,
    ]);

    $closedCart = Cart::factory()->create(['customer_id' => $customer->id, 'is_guest' => 0, 'is_active' => 0]);

    return compact('simple', 'configurable', 'openCart', 'closedCart');
}

beforeEach(function () {
    Storage::fake();
});

it('only reports without --force', function () {
    clearProductsCatalog();

    $products = Product::query()->count();

    artisan('manpleasure:clear-products')
        ->expectsOutputToContain('Nothing was deleted')
        ->assertSuccessful();

    expect(Product::query()->count())->toBe($products)
        ->and(ProductReview::query()->count())->toBeGreaterThan(0)
        ->and(Cart::query()->where('is_active', 1)->count())->toBeGreaterThan(0);
});

it('deletes every product, review and open cart and keeps categories and closed carts', function () {
    $catalog = clearProductsCatalog();

    Storage::put('product/'.$catalog['simple']->id.'/picture.webp', 'image');

    $categories = Category::query()->count();

    expect($catalog['configurable']->variants()->count())->toBeGreaterThan(0);

    artisan('manpleasure:clear-products', ['--force' => true])->assertSuccessful();

    expect(Product::query()->count())->toBe(0)
        ->and(ProductReview::query()->count())->toBe(0)
        ->and(CartItem::query()->count())->toBe(0)
        ->and(Cart::query()->where('is_active', 1)->count())->toBe(0)
        ->and(Cart::query()->whereKey($catalog['closedCart']->id)->exists())->toBeTrue()
        ->and(Category::query()->count())->toBe($categories);

    Storage::assertMissing('product/'.$catalog['simple']->id.'/picture.webp');
});

it('refuses and deletes nothing while a return item points at a product', function () {
    $catalog = clearProductsCatalog();

    app(RMAItemRepository::class)->create([
        'variant_id' => $catalog['simple']->id,
        'quantity' => 1,
    ]);

    $products = Product::query()->count();

    artisan('manpleasure:clear-products', ['--force' => true])
        ->expectsOutputToContain('Nothing was deleted')
        ->assertFailed();

    expect(Product::query()->count())->toBe($products)
        ->and(Cart::query()->whereKey($catalog['openCart']->id)->exists())->toBeTrue();
});
