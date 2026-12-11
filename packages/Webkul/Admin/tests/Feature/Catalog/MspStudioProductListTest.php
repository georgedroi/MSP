<?php

use App\Support\ProductCurrency;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Category\Models\Category;
use Webkul\Category\Models\CategoryTranslation;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Inventory\Models\InventorySource;
use Webkul\Product\Models\ProductFlat;
use Webkul\Product\Models\ProductInventory;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\putJson;

/**
 * Switches the studio admin theme on for this test.
 */
function mspProductsStudio(): void
{
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();

    Cache::forget('msp-admin-theme.orders-badge');
}

/**
 * A simple product with the given status and stock in the store's warehouse.
 */
function mspProductsMake(int $status = 1, int $stock = 50)
{
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    ProductFlat::query()->where('product_id', $product->id)->update(['status' => $status, 'quantity' => $stock]);

    ProductInventory::query()->updateOrCreate(
        ['product_id' => $product->id, 'inventory_source_id' => InventorySource::query()->where('status', 1)->value('id'), 'vendor_id' => 0],
        ['qty' => $stock]
    );

    return $product->fresh();
}

/**
 * A category with an English name under the given parent.
 */
function mspProductsCategory(string $name, int $parentId = 1): Category
{
    $category = Category::factory()->create(['parent_id' => $parentId]);

    CategoryTranslation::factory()->create(['category_id' => $category->id, 'name' => $name, 'locale' => 'en']);

    return $category;
}

/**
 * Product ids listed on the studio product page for the given query.
 */
function mspProductsListed(array $query = []): array
{
    $document = new DOMDocument;
    @$document->loadHTML(get(route('admin.seller_workspace.products', $query))->assertOk()->getContent());

    return collect(iterator_to_array((new DOMXPath($document))->query('//tr[@data-product]')))
        ->map(fn (DOMElement $row) => (int) $row->getAttribute('data-product'))
        ->sort()->values()->all();
}

it('keeps the classic product list while the studio theme is off', function () {
    $this->loginAsAdmin();

    expect(get(route('admin.seller_workspace.products'))->assertOk()->getContent())->not->toContain('data-msp-products');
});

it('filters by chip and by category, the category including its subcategories', function () {
    mspProductsStudio();
    $this->loginAsAdmin();

    $shown = mspProductsMake(1, 50);
    $hidden = mspProductsMake(0, 50);
    $low = mspProductsMake(1, 3);
    $out = mspProductsMake(1, 0);

    $parent = mspProductsCategory('Studio Parent');
    $child = mspProductsCategory('Studio Child', $parent->id);

    $shown->categories()->attach($child->id);

    expect(mspProductsListed(['tab' => 'hidden']))->toContain($hidden->id)->not->toContain($shown->id)
        ->and(mspProductsListed(['tab' => 'active']))->toContain($shown->id)->not->toContain($hidden->id)
        ->and(mspProductsListed(['stock' => 'low']))->toContain($low->id)->not->toContain($out->id)
        ->and(mspProductsListed(['stock' => 'out']))->toContain($out->id)->not->toContain($low->id)
        ->and(mspProductsListed(['category' => $parent->id]))->toBe([$shown->id]);

    $html = get(route('admin.seller_workspace.products', ['search' => $shown->sku]))->assertOk()->getContent();

    expect($html)->toContain('Studio Child · SKU '.$shown->sku)
        ->toContain('data-chip="hidden"');
});

it('saves a price typed in the list, logs it and refuses one at or under the sale price', function () {
    mspProductsStudio();
    $this->loginAsAdmin();

    Log::spy();

    $product = mspProductsMake();
    $url = route('admin.msp_studio.products.price', $product->id);

    putJson($url, ['price' => '25.50'])->assertOk()->assertJson(['value' => '25.50']);

    expect((float) app(ProductRepository::class)->find($product->id)->price)->toBe(25.5);

    Log::shouldHaveReceived('info')->withArgs(fn ($message, $context) => $message === 'Product quick edit' && $context['field'] === 'price' && $context['to'] === '25.50')->once();

    putJson($url, ['price' => '-1'])->assertUnprocessable();
    putJson($url, ['price' => 'abc'])->assertUnprocessable();

    app(ProductRepository::class)->update(['special_price' => 20, 'channel' => core()->getDefaultChannelCode(), 'locale' => 'en'], $product->id, ['special_price']);

    putJson($url, ['price' => '19.00'])->assertUnprocessable();

    expect((float) app(ProductRepository::class)->find($product->id)->price)->toBe(25.5);
});

it('opens the shared price window and shows a discount on now struck through, one to come and one over without it', function () {
    mspProductsStudio();
    $this->loginAsAdmin();

    $product = mspProductsMake();
    $money = app(ProductCurrency::class);
    $listed = fn () => get(route('admin.seller_workspace.products', ['search' => $product->sku]))->assertOk()->getContent();

    putJson(route('admin.catalog.product_pricing.update', $product->id), [
        'price' => '349.00',
        'special_price' => '279.20',
        'special_price_from' => now()->subDay()->toDateString(),
        'special_price_to' => now()->addDays(5)->toDateString(),
    ])->assertOk();

    expect($listed())
        ->toContain('data-msw-open="msw-price-'.$product->id.'"')
        ->toContain('id="msw-price-'.$product->id.'"')
        ->toContain('action="'.route('admin.catalog.product_pricing.update', $product->id).'"')
        ->toContain('<strong class="is-deal">'.$money->format(279.2).'</strong>')
        ->toContain('<s class="msp-pl-was">'.$money->format(349.0).'</s>')
        ->toContain('data-msp-deal="on">'.e(trans('msp-admin-theme::app.products.deal.until', ['percent' => 20, 'to' => now()->addDays(5)->translatedFormat('j M Y')])).'<');

    ProductFlat::query()->where('product_id', $product->id)->update(['special_price_from' => now()->addDays(3)->toDateString()]);

    expect($listed())
        ->toContain('data-msp-deal="soon"')
        ->toContain('<strong class="">'.$money->format(349.0).'</strong>')
        ->not->toContain('<s class="msp-pl-was">');

    ProductFlat::query()->where('product_id', $product->id)->update(['special_price_from' => now()->subDays(10)->toDateString(), 'special_price_to' => now()->subDays(2)->toDateString()]);

    expect($listed())
        ->toContain('data-msp-deal="ended"')
        ->not->toContain('<s class="msp-pl-was">');
});

it('saves stock typed in the list and shows it as low', function () {
    mspProductsStudio();
    $this->loginAsAdmin();

    $product = mspProductsMake();
    $source = InventorySource::query()->where('status', 1)->value('id');

    putJson(route('admin.msp_studio.products.stock', $product->id), ['stock' => -1])->assertUnprocessable();
    putJson(route('admin.msp_studio.products.stock', $product->id), ['stock' => 7])->assertOk()->assertJson(['value' => 7]);

    expect((int) ProductInventory::query()->where(['product_id' => $product->id, 'inventory_source_id' => $source])->value('qty'))->toBe(7)
        ->and(mspProductsListed(['stock' => 'low']))->toContain($product->id);
});

it('gives inline edits only to roles that may make them and refuses the rest', function () {
    mspProductsStudio();

    $product = mspProductsMake();

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['catalog', 'catalog.products', 'catalog.products.workspace']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    expect(get(route('admin.seller_workspace.products', ['search' => $product->sku]))->assertOk()->getContent())
        ->not->toContain('data-msw-open="msw-price-')
        ->not->toContain('id="msw-price-')
        ->not->toContain('data-msp-quick="stock"')
        ->not->toContain('role="switch"');

    putJson(route('admin.msp_studio.products.price', $product->id), ['price' => '30.00'])->assertUnauthorized();
    putJson(route('admin.msp_studio.products.stock', $product->id), ['stock' => 1])->assertUnauthorized();

    expect((int) ProductInventory::query()->where('product_id', $product->id)->sum('qty'))->toBe(50);
});
