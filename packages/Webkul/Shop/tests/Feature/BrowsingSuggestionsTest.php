<?php

use App\Models\ProductView;
use App\Support\ProductSuggestions;
use Illuminate\Support\Carbon;
use Webkul\Category\Models\Category;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Models\Product;
use Webkul\User\Models\Admin;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'msp';
});

/**
 * Turn remembering viewed products on.
 */
function browsingOn(): void
{
    app(CoreConfigRepository::class)->create([
        'channel' => core()->getCurrentChannelCode(),
        'locale' => app()->getLocale(),
        'general' => ['content' => ['manpleasure_product' => ['browsing_suggestions' => 1]]],
    ]);
}

/**
 * A category under the given parent, or a main category.
 */
function browsingCategory(string $name, ?Category $parent = null): Category
{
    return app(CategoryRepository::class)->create([
        'locale' => 'all',
        'name' => $name,
        'slug' => str($name)->slug()->value(),
        'parent_id' => $parent?->id ?? core()->getDefaultChannel()->root_category_id,
        'position' => 1,
        'status' => 1,
        'display_mode' => 'products_only',
    ]);
}

/**
 * Products in the given categories.
 *
 * @return array<int, Product>
 */
function browsingProducts(int $count, Category ...$categories): array
{
    return collect(range(1, $count))->map(function () use ($categories) {
        $product = (new ProductFaker)->getSimpleProductFactory()->create();

        $product->categories()->attach(collect($categories)->pluck('id'));

        return $product->fresh();
    })->all();
}

/**
 * Ids in one row of the suggestions answer.
 *
 * @return array<int, int>
 */
function browsingIds(array $data, string $row = 'suggested'): array
{
    return array_column(postJson(route('manpleasure.browsing.suggestions'), $data)->assertOk()->json($row), 'id');
}

it('suggests the products set in the admin first, then the same sub-category, then the same main category', function () {
    $toys = browsingCategory('Browsing Toys');
    $rings = browsingCategory('Browsing Rings', $toys);
    $care = browsingCategory('Browsing Care');

    [$product, $sameSub] = browsingProducts(2, $toys, $rings);
    [$sameMain] = browsingProducts(1, $toys);
    [$related, $upSell, $other] = browsingProducts(3, $care);

    $product->related_products()->attach($related->id);
    $product->up_sells()->attach($upSell->id);

    expect(browsingIds(['product' => $product->id]))->toBe([$related->id, $upSell->id, $sameSub->id, $sameMain->id])
        ->not->toContain($other->id);
});

it('leaves sold-out and hidden products out, even when they are set in the admin', function () {
    $toys = browsingCategory('Browsing Toys');

    [$product, $soldOut, $available] = browsingProducts(3, $toys);

    $product->related_products()->attach($soldOut->id);

    $soldOut->inventories()->update(['qty' => 0]);
    $soldOut->inventory_indices()->update(['qty' => 0]);

    expect($soldOut->fresh()->getTypeInstance()->isSaleable())->toBeFalse()
        ->and(browsingIds(['product' => $product->id]))->toBe([$available->id]);
});

it('keeps the order all day and changes it over the days, so every product gets its turn', function () {
    $toys = browsingCategory('Browsing Toys');

    [$product] = $products = browsingProducts(12, $toys);

    Carbon::setTestNow('2026-12-26 09:00:00');
    $morning = browsingIds(['product' => $product->id]);

    Carbon::setTestNow('2026-12-26 21:00:00');
    expect(browsingIds(['product' => $product->id]))->toBe($morning)->toHaveCount(ProductSuggestions::LIMIT);

    $seen = collect(range(1, 14))->flatMap(function (int $day) use ($product) {
        Carbon::setTestNow(Carbon::parse('2026-12-26 09:00:00')->addDays($day));

        return browsingIds(['product' => $product->id]);
    })->unique();

    Carbon::setTestNow();

    expect($seen)->toHaveCount(count($products) - 1);
});

it('ignores the viewed products and counts nothing until the owner turns the switch on', function () {
    $toys = browsingCategory('Browsing Toys');
    $care = browsingCategory('Browsing Care');

    [$product] = browsingProducts(1, $toys);
    [$viewed, $like] = browsingProducts(2, $care);

    expect(app(ProductSuggestions::class)->historyEnabled())->toBeFalse()
        ->and(browsingIds(['product' => $product->id, 'viewed' => [$viewed->id]]))->toBe([])
        ->and(browsingIds(['viewed' => [$viewed->id]]))->toBe([])
        ->and(browsingIds(['viewed' => [$viewed->id]], 'viewed'))->toBe([]);

    postJson(route('manpleasure.browsing.view', $product->id))->assertNotFound();

    expect(ProductView::query()->count())->toBe(0)
        ->and(get(route('shop.home.index'))->assertOk()->getContent())->not->toContain('v-msp-suggestions');

    browsingOn();

    expect(browsingIds(['viewed' => [$viewed->id]]))->toBe([$like->id])
        ->and(browsingIds(['viewed' => [$viewed->id]], 'viewed'))->toBe([$viewed->id])
        ->and(get(route('shop.home.index'))->assertOk()->getContent())->toContain('v-msp-suggestions');
});

it('gives what the visitor looked at at most four places on a product page and never repeats a product', function () {
    browsingOn();

    $toys = browsingCategory('Browsing Toys');
    $care = browsingCategory('Browsing Care');

    [$product] = $sameCategory = browsingProducts(4, $toys);
    [$viewed] = $liked = browsingProducts(7, $care);

    $suggested = browsingIds(['product' => $product->id, 'viewed' => [$product->id, $viewed->id]]);
    $likedIds = collect($liked)->pluck('id');

    expect(collect($suggested)->unique()->all())->toBe($suggested)
        ->and(collect($suggested)->intersect($likedIds))->toHaveCount(ProductSuggestions::INTEREST_LIMIT)
        ->and($suggested)->toContain($sameCategory[1]->id, $sameCategory[2]->id, $sameCategory[3]->id)
        ->not->toContain($product->id)
        ->not->toContain($viewed->id)
        ->and(browsingIds(['product' => $product->id, 'viewed' => [$product->id, $viewed->id]], 'viewed'))->toBe([$viewed->id]);
});

it('counts a product view as a daily total with nothing about the visitor, and not for a signed-in admin', function () {
    browsingOn();

    [$product] = browsingProducts(1, browsingCategory('Browsing Toys'));

    postJson(route('manpleasure.browsing.view', $product->id))->assertNoContent();
    postJson(route('manpleasure.browsing.view', $product->id))->assertNoContent();

    $rows = ProductView::query()->get();

    expect($rows)->toHaveCount(1)
        ->and($rows[0]->views)->toBe(2)
        ->and(array_keys($rows[0]->getAttributes()))->toBe(['id', 'product_id', 'viewed_on', 'views']);

    $this->actingAs(Admin::factory()->create(), 'admin');

    postJson(route('manpleasure.browsing.view', $product->id))->assertNoContent();

    expect(ProductView::query()->sum('views'))->toEqual(2);

    postJson(route('manpleasure.browsing.view', 999999))->assertNotFound();
});

it('refuses a history that is too long or not made of product ids', function () {
    postJson(route('manpleasure.browsing.suggestions'), ['viewed' => range(1, ProductSuggestions::HISTORY_LIMIT + 1)])->assertUnprocessable();
    postJson(route('manpleasure.browsing.suggestions'), ['viewed' => ['abc']])->assertUnprocessable();
    postJson(route('manpleasure.browsing.suggestions'), ['product' => 999999])->assertNotFound();
});

it('puts one suggestions block on the product page in place of the separate related and up-sell rows', function () {
    [$product, $related] = browsingProducts(2, browsingCategory('Browsing Toys'));

    $product->related_products()->attach($related->id);

    expect(get(route('shop.product_or_category.index', $product->url_key))->assertOk()->getContent())
        ->toContain('<v-msp-suggestions></v-msp-suggestions>')
        ->toContain('productId: '.$product->id)
        ->toContain('enabled: false')
        ->not->toContain('v-product-associations');
});
