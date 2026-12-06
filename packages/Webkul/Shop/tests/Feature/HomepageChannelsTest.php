<?php

use App\Support\HomepageChannels;
use Illuminate\Http\Request;
use Webkul\Core\Models\Channel;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Customer\Models\CustomerGroup;
use Webkul\Faker\Helpers\Category as CategoryFaker;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\FPC\Hasher\DefaultHasher;
use Webkul\Product\Models\ProductPriceIndex;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderItem;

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
 * Record a sale of a product in the current channel: the quantity invoiced and the quantity refunded.
 */
function channelsSale(object $product, int $invoiced, int $refunded = 0, ?int $channelId = null): void
{
    $order = Order::factory()->create(['channel_id' => $channelId ?? core()->getCurrentChannel()->id, 'status' => 'processing']);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'type' => $product->type,
        'name' => $product->name,
        'qty_ordered' => $invoiced,
        'qty_invoiced' => $invoiced,
        'qty_refunded' => $refunded,
    ]);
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

it('lists only discounted products for On sale', function () {
    $category = (new CategoryFaker)->factory()->create();

    [$sale, $full] = (new ProductFaker)->getSimpleProductFactory()->hasAttached($category)->count(2)->create();

    channelsPriceIndex($sale->id, 80, 100);
    channelsPriceIndex($full->id, 100, 100);

    getJson(route('shop.api.products.index', ['category_id' => $category->id, 'on_sale' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $sale->id);

    getJson(route('shop.api.products.index', ['category_id' => $category->id]))
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('lists the top 10 sellers for Hot products, most sold first, counting paid less refunded in this channel', function () {
    $products = (new ProductFaker)->getSimpleProductFactory()->count(13)->create()->values();

    foreach ($products->take(11) as $index => $product) {
        channelsSale($product, 20 + $index);
    }

    channelsSale($products[0], 30, 30);
    channelsSale($products[11], 5, 5);
    channelsSale($products[12], 500, 0, Channel::factory()->create()->id);

    $ids = collect(getJson(route('shop.api.products.index', ['best_sellers' => 1, 'limit' => 48]))->assertOk()->json('data'))->pluck('id')->all();

    expect($ids)->toBe($products->slice(1, 10)->reverse()->pluck('id')->values()->all());
});

it('does not let the address choose the Hot products list', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    getJson(route('shop.api.products.index', ['best_sellers' => 1, 'best_seller_ids' => [$product->id]]))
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
