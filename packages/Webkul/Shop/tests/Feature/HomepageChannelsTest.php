<?php

use App\Repositories\ProductTagRepository;
use App\Support\HomepageChannels;
use Illuminate\Http\Request;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Customer\Models\CustomerGroup;
use Webkul\Faker\Helpers\Category as CategoryFaker;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\FPC\Hasher\DefaultHasher;
use Webkul\Product\Models\ProductPriceIndex;
use Webkul\Product\Repositories\ProductRepository;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';
});

/**
 * Give a product the same price index for every customer group: a sale price below the regular one, or none.
 */
function channelsPriceIndex(int $productId, float $price, float $regular): void
{
    ProductPriceIndex::query()->where('product_id', $productId)->delete();

    CustomerGroup::all()->each(fn ($group) => ProductPriceIndex::query()->create([
        'product_id' => $productId,
        'customer_group_id' => $group->id,
        'channel_id' => core()->getCurrentChannel()->id,
        'min_price' => $price,
        'regular_min_price' => $regular,
        'max_price' => $price,
        'regular_max_price' => $regular,
    ]));
}

/**
 * Give a product the built-in tags with the given codes, replacing any tags it had.
 */
function channelsTag(object $product, string ...$codes): void
{
    $repository = app(ProductTagRepository::class);

    $repository->syncProduct($product->id, $repository->findWhereIn('code', $codes)->pluck('id')->all());
}

it('shows New arrivals, Featured picks, On sale and Hot products instead of the category cards', function () {
    $category = (new CategoryFaker)->factory()->create(['parent_id' => core()->getCurrentChannel()->root_category_id]);

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    preg_match('/:cards="([^"]*)"/', $html, $match);

    $cards = json_decode(html_entity_decode($match[1]), true);

    expect(collect($cards)->pluck('key')->all())->toBe(['new', 'featured', 'sale', 'hot'])
        ->and(collect($cards)->pluck('tall')->unique()->all())->toBe([true])
        ->and(collect($cards)->pluck('url')->all())->toBe([
            route('shop.search.index', ['new' => 1]),
            route('shop.search.index', ['featured' => 1]),
            route('shop.search.index', ['on_sale' => 1]),
            route('shop.search.index', ['best_sellers' => 1]),
        ])
        ->and(collect($cards)->pluck('title')->all())->toBe([
            trans('manpleasure.market.new-title'),
            trans('manpleasure.market.featured-title'),
            trans('manpleasure.market.sale-title'),
            trans('manpleasure.market.hot-title'),
        ])
        ->and(collect($cards)->pluck('params')->all())->not->toContain(['category_id' => (string) $category->id]);
});

it('pictures the chosen product on Featured picks but still opens the Featured picks page, and pictures featured products when the choice cannot be shown', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    app(CoreConfigRepository::class)->create(['channel' => core()->getCurrentChannelCode(), 'locale' => 'en', 'general' => ['content' => ['manpleasure_home' => ['featured_product' => $product->sku]]]]);

    $cards = app(HomepageChannels::class)->cards();

    expect($cards[1]['url'])->toBe(route('shop.search.index', ['featured' => 1]))
        ->and($cards[1]['product']['id'])->toBe($product->id)
        ->and($cards[1]['params'])->toBe([]);

    app(CoreConfigRepository::class)->create(['channel' => core()->getCurrentChannelCode(), 'locale' => 'en', 'general' => ['content' => ['manpleasure_home' => ['featured_product' => 'no-such-product']]]]);

    $fallback = app(HomepageChannels::class)->cards();

    expect($fallback[1]['url'])->toBe(route('shop.search.index', ['featured' => 1]))
        ->and($fallback[1])->not->toHaveKey('product');
});

it('links every card picture to the card collection page, not to the pictured product', function () {
    $html = get(route('shop.home.index'))->assertOk()->getContent();

    preg_match('/<script\s+type="text\/x-template"\s+id="v-home-channels-template"\s*>(.*?)<\/script>/s', $html, $template);

    preg_match('/<a\s+v-for="product in products\[card\.key\]".*?>/s', $template[1], $pictureLink);

    expect($pictureLink[0])->toContain(':href="card.url"')
        ->toContain(':title="card.title"')
        ->not->toContain('productUrl')
        ->and($template[1])->toMatch('/<a class="mp-channel-head" :href="card.url">/')
        ->toMatch('/<a class="mp-channel-empty" :href="card.url"/');
});

it('lists only products tagged On sale that have a discount', function () {
    $category = (new CategoryFaker)->factory()->create();

    [$tagged, $fullPrice, $untagged] = (new ProductFaker)->getSimpleProductFactory()->hasAttached($category)->count(3)->create();

    channelsPriceIndex($tagged->id, 80, 100);
    channelsPriceIndex($fullPrice->id, 100, 100);
    channelsPriceIndex($untagged->id, 80, 100);

    channelsTag($tagged, 'on_sale');
    channelsTag($fullPrice, 'on_sale');

    getJson(route('shop.api.products.index', ['category_id' => $category->id, 'on_sale' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $tagged->id);

    getJson(route('shop.api.products.index', ['category_id' => $category->id]))
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('lists the products carrying each collection tag, and not products that only had the old switches or sales', function (array $params, string $code) {
    $category = (new CategoryFaker)->factory()->create();

    [$tagged, $other] = (new ProductFaker)->getSimpleProductFactory()->hasAttached($category)->count(2)->create();

    channelsTag($tagged, $code);

    $ids = collect(getJson(route('shop.api.products.index', $params + ['category_id' => $category->id]))->assertOk()->json('data'))->pluck('id')->all();

    expect($ids)->toBe([$tagged->id]);
})->with([
    'new arrivals' => [['new' => 1], 'new_arrivals'],
    'featured picks' => [['featured' => 1], 'featured'],
    'hot products' => [['best_sellers' => 1], 'hot'],
]);

it('ignores the New and Featured switches for the collection pages', function () {
    $category = (new CategoryFaker)->factory()->create();

    $product = (new ProductFaker)->getSimpleProductFactory()->hasAttached($category)->create();

    app(ProductRepository::class)->update([
        'channel' => core()->getDefaultChannelCode(),
        'locale' => core()->getDefaultLocaleCodeFromDefaultChannel(),
        'new' => 1,
        'featured' => 1,
    ], $product->id, ['new', 'featured']);

    foreach (['new', 'featured'] as $param) {
        getJson(route('shop.api.products.index', [$param => 1, 'category_id' => $category->id]))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
});

it('lists nothing for a collection no product is tagged for', function () {
    (new ProductFaker)->getSimpleProductFactory()->create();

    app(ProductTagRepository::class)->findOneByField('code', 'hot')->products()->detach();

    getJson(route('shop.api.products.index', ['best_sellers' => 1]))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('does not let the address choose the products of a collection', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    app(ProductTagRepository::class)->findOneByField('code', 'hot')->products()->detach();

    getJson(route('shop.api.products.index', ['best_sellers' => 1, 'product_ids' => [$product->id]]))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('titles each collection page', function (array $params, string $key) {
    $html = get(route('shop.search.index', $params))->assertOk()->getContent();

    expect($html)->toMatch('/<title>\s*'.preg_quote(trans($key), '/').'\s*<\/title>/');
})->with([
    'new arrivals' => [['new' => 1], 'manpleasure.market.new-title'],
    'featured picks' => [['featured' => 1], 'manpleasure.market.featured-title'],
    'on sale' => [['on_sale' => 1], 'manpleasure.market.sale-title'],
    'hot products' => [['best_sellers' => 1], 'manpleasure.market.hot-title'],
    'all products' => [[], 'manpleasure.all-products'],
]);

it('caches each collection page apart, so one page title is never served for another', function () {
    $hasher = app(DefaultHasher::class);

    $hash = function (string $uri) use ($hasher) {
        $request = Request::create($uri);
        $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));

        return $hasher->getHashFor($request);
    };

    $hashes = collect(['/search', '/search?new=1', '/search?featured=1', '/search?on_sale=1', '/search?best_sellers=1', '/search?query=ring'])
        ->map($hash);

    expect($hashes->unique()->count())->toBe(6)
        ->and($hash('/search?on_sale=1&sort=price-asc'))->toBe($hash('/search?on_sale=1'))
        ->and($hash('/search?page=2'))->toBe($hash('/search'));
});
