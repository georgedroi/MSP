<?php

use App\Repositories\StorefrontPageRepository;
use Webkul\Category\Models\Category;
use Webkul\CMS\Models\Page;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Marketing\Models\SearchTerm;

use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';
});

/**
 * Create a CMS page on the current channel the way the admin does.
 */
function homepageCmsPage(string $urlKey, string $title): Page
{
    return app(StorefrontPageRepository::class)->create([
        'url_key' => $urlKey,
        'page_title' => $title,
        'html_content' => '<p>'.$title.'</p>',
        'meta_title' => $title,
        'meta_description' => '',
        'meta_keywords' => '',
        'channels' => [core()->getCurrentChannel()->id],
    ]);
}

/**
 * Switch a payment method on or off for checkout.
 */
function homepagePaymentMethod(string $code, bool $active): void
{
    app(CoreConfigRepository::class)->create([
        'channel' => core()->getCurrentChannelCode(),
        'locale' => 'en',
        'sales' => ['payment_methods' => [$code => ['active' => $active ? '1' : '0']]],
    ]);
}

it('lays out the channel square with new arrivals, featured picks, on sale and hot products, and no category cards', function () {
    $category = Category::factory()->create([
        'parent_id' => core()->getCurrentChannel()->root_category_id,
        'en' => ['name' => 'Night Kit', 'slug' => 'night-kit', 'description' => 'Night Kit'],
    ]);

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toContain('<v-home-channels')
        ->toContain(e(json_encode(route('shop.search.index', ['new' => 1]))))
        ->toContain(e(json_encode(route('shop.search.index', ['featured' => 1]))))
        ->toContain(e(json_encode(route('shop.search.index', ['on_sale' => 1]))))
        ->toContain(e(json_encode(route('shop.search.index', ['best_sellers' => 1]))))
        ->toContain(e(json_encode(['new' => 1])))
        ->toContain(e(json_encode(['featured' => 1])))
        ->not->toContain('&quot;title&quot;:&quot;Night Kit&quot;')
        ->not->toContain(e(json_encode(['category_id' => (string) $category->id])));
});

it('lists the newest journal pages as store news, and says so when there are none', function () {
    get(route('shop.home.index'))->assertOk()->assertSeeText(trans('manpleasure.market.news-empty'));

    foreach (['Older note', 'Middle note', 'Newest note', 'Fourth note'] as $index => $title) {
        homepageCmsPage('blog-note-'.$index, $title)->forceFill(['created_at' => now()->addMinutes($index)])->save();
    }

    homepageCmsPage('not-journal', 'Plain page');

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    preg_match('/<ul class="mp-news">.*?<\/ul>/s', $html, $news);

    expect($news[0])->toContain('Fourth note')
        ->toContain('Newest note')
        ->toContain('Middle note')
        ->not->toContain('Older note')
        ->not->toContain('Plain page')
        ->toContain(route('shop.cms.page', 'blog-note-3'))
        ->and($html)->not->toContain(trans('manpleasure.market.news-empty'));
});

it('links only the service pages that exist', function () {
    Page::query()->whereHas('translations', fn ($query) => $query->whereIn('url_key', ['shipping-policy', 'customer-service', 'return-policy']))->delete();

    expect(get(route('shop.home.index'))->getContent())->not->toContain('class="mp-panel-services"');

    homepageCmsPage('shipping-policy', 'Shipping Policy');

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    preg_match('/<nav class="mp-panel-services".*?<\/nav>/s', $html, $services);

    expect($services[0])->toContain(route('shop.cms.page', 'shipping-policy'))
        ->toContain(trans('manpleasure.market.service-shipping'))
        ->not->toContain(trans('manpleasure.market.service-returns'));
});

it('shows only the payment methods switched on for checkout', function () {
    homepagePaymentMethod('banktransfer', true);
    homepagePaymentMethod('cashondelivery', false);

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    preg_match('/<ul class="mp-payments">.*?<\/ul>/s', $html, $payments);

    expect($payments[0])->toContain('title="'.e(core()->getConfigData('sales.payment_methods.banktransfer.title')).'"')
        ->not->toContain('title="'.e(core()->getConfigData('sales.payment_methods.cashondelivery.title')).'"');
});

it('suggests the admin-marked search terms under the search box without running them as Vue templates', function () {
    SearchTerm::factory()->create(['term' => '{{ 7*7 }} lube', 'uses' => 50, 'display_in_suggested_terms' => 1]);
    SearchTerm::factory()->create(['term' => 'hidden term', 'uses' => 99, 'display_in_suggested_terms' => 0]);

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    preg_match('/<nav\s+class="mp-hot-searches".*?<\/nav>/s', $html, $terms);

    expect($terms[0])->toMatch('/class="mp-hot-searches"[^>]*v-pre/')
        ->toContain(e(route('shop.search.index', ['query' => '{{ 7*7 }} lube'])))
        ->toContain('{{ 7*7 }} lube')
        ->not->toContain('hidden term');
});

it('keeps journal titles and payment names inside the v-pre panel', function () {
    homepageCmsPage('blog-vue', '{{ 7*7 }} news');

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toMatch('/<aside class="mp-market-account"[^>]*v-pre/')
        ->toContain('{{ 7*7 }} news');
});
