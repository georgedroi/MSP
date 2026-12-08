<?php

use App\Support\ProductPage;
use MSP\StorefrontTheme\Support\HomeSections;
use MSP\StorefrontTheme\Support\Storefront;
use Webkul\Category\Models\Category;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Theme\Repositories\SectionRepository;

use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => false]);
});

it('installs the msp theme on top of the current storefront theme', function () {
    expect(config('themes.shop.msp.parent'))->toBe('manpleasure')
        ->and(themes()->find('msp')->getViewPaths())->toBe([
            'packages/MSP/StorefrontTheme/src/Resources/views',
            'resources/themes/manpleasure/views',
        ]);
});

it('shows the msp header and footer and no side rail on a channel running the msp theme', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('msp-theme')
        ->toContain('class="msp-header"')
        ->toContain('class="msp-wordmark"')
        ->toContain('id="msp-search-input"')
        ->toContain('class="msp-footer"')
        ->toContain(trans('msp-storefront::app.footer.adults'))
        ->toContain('themes/shop/msp/msp.css')
        ->not->toContain('class="mp-side-rail"')
        ->not->toContain('class="mp-footer');
});

it('keeps the current header and footer on a channel running the manpleasure theme', function () {
    core()->getCurrentChannel()->theme = 'manpleasure';

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('class="mp-footer')
        ->not->toContain('class="msp-header"')
        ->not->toContain('themes/shop/msp/msp.css');
});

it('gives the msp theme its starting home page and footer sections once per channel', function () {
    app(HomeSections::class)->install();
    app(HomeSections::class)->install();

    $sections = app(SectionRepository::class)->findWhere([
        'channel_id' => core()->getCurrentChannel()->id,
        'theme_code' => 'msp',
    ])->sortBy('sort_order');

    expect($sections->pluck('name')->all())->toBe([
        'Hero',
        'Promise strip',
        'Promo tiles',
        'Find your pleasure',
        'New arrivals',
        'Featured picks',
        'On sale',
        'Hot products',
        'Nobody needs to know',
        'WhatsApp banner',
        'Footer links',
    ])->and($sections->every(fn ($section) => (int) $section->status === 1))->toBeTrue();
});

it('renders the msp home page from its sections, with the product sections as one set of tabs', function () {
    app(HomeSections::class)->install();

    core()->getCurrentChannel()->theme = 'msp';

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('class="msp-hero"')
        ->toContain('Explore your <em>darker</em> side.')
        ->toContain('class="msp-promises"')
        ->toContain('Discreet packaging')
        ->toContain('class="msp-wrap msp-tiles"')
        ->toContain('class="msp-discreet"')
        ->toContain('class="msp-help-banner"')
        ->toContain('Shipping</a>')
        ->and(substr_count($html, '<v-msp-product-tabs'))->toBe(1)
        ->and($html)->toContain('New arrivals')
        ->toContain('Hot products');
});

it('hides a home page section the owner switched off', function () {
    app(HomeSections::class)->install();

    core()->getCurrentChannel()->theme = 'msp';

    $hero = app(SectionRepository::class)->findOneWhere([
        'channel_id' => core()->getCurrentChannel()->id,
        'theme_code' => 'msp',
        'name' => 'Hero',
    ]);

    app(SectionRepository::class)->massUpdateStatus(['status' => 0], [$hero->id]);

    expect(get(route('shop.home.index'))->assertOk()->getContent())
        ->not->toContain('class="msp-hero"')
        ->toContain('class="msp-promises"');
});

it('escapes admin-written headings and only turns words between asterisks into emphasis', function () {
    expect((string) app(Storefront::class)->emphasis('<b>Find *your* pleasure</b>'))
        ->toBe('&lt;b&gt;Find <em>your</em> pleasure&lt;/b&gt;');
});

it('removes only the msp sections when the theme sections are rolled back', function () {
    app(HomeSections::class)->install();

    $others = app(SectionRepository::class)->findWhere([['theme_code', '!=', 'msp']])->count();

    app(HomeSections::class)->remove();

    expect(app(SectionRepository::class)->findWhere(['theme_code' => 'msp'])->count())->toBe(0)
        ->and(app(SectionRepository::class)->findWhere([['theme_code', '!=', 'msp']])->count())->toBe($others);
});

it('renders a category page in the msp style with its number, sub-collections and other collections', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $rootId = core()->getCurrentChannel()->root_category_id;

    $parent = Category::factory()->create(['parent_id' => $rootId, 'position' => 1, 'status' => 1]);
    $parent->translateOrNew(app()->getLocale())->fill(['name' => 'Rings & Delay', 'slug' => 'msp-rings-delay'])->save();

    $child = Category::factory()->create(['parent_id' => $parent->id, 'status' => 1]);
    $child->translateOrNew(app()->getLocale())->fill(['name' => 'Cock Rings', 'slug' => 'msp-cock-rings'])->save();

    $html = get(route('shop.product_or_category.index', 'msp-rings-delay'))->assertOk()->getContent();

    expect($html)
        ->toContain('<v-msp-catalog')
        ->toContain('Rings <em>&amp;</em> Delay')
        ->toContain(trans('msp-storefront::app.catalog.in-collection'))
        ->toContain('Cock Rings')
        ->toContain(":base='{\"category_id\":{$parent->id}}'")
        ->toContain('class="msp-card-product"')
        ->not->toContain('class="mp-catalog');
});

it('keeps the search title, the did-you-mean link and the image search results on the msp search page', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $collection = Category::factory()->create(['parent_id' => core()->getCurrentChannel()->root_category_id, 'status' => 1]);
    $collection->translateOrNew(app()->getLocale())->fill(['name' => 'Lubricants & Care', 'slug' => 'msp-lubricants-care'])->save();

    expect(get(route('shop.search.index', ['query' => 'lube']))->assertOk()->getContent())
        ->toContain(trans('shop::app.search.title', ['query' => 'lube']))
        ->toContain('<v-msp-catalog')
        ->toContain(trans('msp-storefront::app.catalog.collections'))
        ->toContain('Lubricants &amp; Care');

    expect(get(route('shop.search.index'))->assertOk()->getContent())
        ->toContain(trans('manpleasure.all-products'));
});

it('escapes a category name and only sets its ampersand in the accent style', function () {
    expect((string) app(Storefront::class)->collectionTitle('<i>Lube</i> & Care'))
        ->toBe('&lt;i&gt;Lube&lt;/i&gt; <em>&amp;</em> Care');
});

it('renders the msp product page with the buy box, fold-out panels and the delivery notes', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $html = get(route('shop.product_or_category.index', $product->fresh()->url_key))->assertOk()->getContent();

    expect($html)
        ->toContain('class="msp-wrap msp-pdp-layout"')
        ->toContain('class="msp-heading msp-pdp-title"')
        ->toContain('class="msp-btn msp-pdp-add"')
        ->toContain('class="msp-pdp-notes"')
        ->toContain(e(app(ProductPage::class)->deliveryNote()))
        ->toContain('id="msp-pdp-panel-description"')
        ->toContain('id="msp-pdp-panel-reviews"')
        ->toContain('id="msp-pdp-panel-delivery"')
        ->not->toContain('class="mp-pdp-tabs"');
});

it('shows the msp wordmark in the checkout header and keeps the secure and help variants', function () {
    themes()->set('msp');

    expect(view('shop::checkout.header', ['mode' => 'secure'])->render())
        ->toContain('class="msp-wordmark"')
        ->toContain(trans('manpleasure.checkout-page.secure'))
        ->not->toContain('msp-co-logo');

    expect(view('shop::checkout.header', ['mode' => 'help'])->render())
        ->toContain(route('shop.home.contact_us'));

    themes()->set('manpleasure');

    expect(view('shop::checkout.header', ['mode' => 'secure'])->render())
        ->toContain('msp-co-logo');
});

it('frames the sign in and sign up pages with the msp panel, the tabs and the guest checkout link', function () {
    core()->getCurrentChannel()->theme = 'msp';

    expect(get(route('shop.customer.session.index'))->assertOk()->getContent())
        ->toContain('class="msp-wrap msp-auth"')
        ->toContain('Your account. <em>Your secret.</em>')
        ->toMatch('/href="'.preg_quote(route('shop.customer.session.index'), '/').'"\s+aria-current="page"/')
        ->toContain('action="'.route('shop.customer.session.create').'"')
        ->toContain('name="password"')
        ->toContain(route('shop.customers.forgot_password.create'))
        ->toContain(trans('msp-storefront::app.auth.guest-link'))
        ->not->toContain('class="m-auto w-full max-w-[870px]');

    expect(get(route('shop.customers.register.index'))->assertOk()->getContent())
        ->toContain('class="msp-wrap msp-auth"')
        ->toMatch('/href="'.preg_quote(route('shop.customers.register.index'), '/').'"\s+aria-current="page"/')
        ->toContain('action="'.route('shop.customers.register.phone').'"')
        ->toContain('id="phone"');
});

it('shows the msp account frame with the welcome line, the flat side menu and a sign out button', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $customer = $this->loginAsCustomer();

    expect(get(route('shop.customers.account.orders.index'))->assertOk()->getContent())
        ->toContain(trans('msp-storefront::app.account.eyebrow'))
        ->toContain('Welcome back, <em>'.e($customer->first_name).'</em>')
        ->toContain('class="msp-account-nav"')
        ->toMatch('/href="'.preg_quote(route('shop.customers.account.orders.index'), '/').'"\s+aria-current="page"/')
        ->toContain('action="'.route('shop.customer.session.destroy').'"')
        ->toContain(trans('msp-storefront::app.account.sign-out'))
        ->not->toContain('Hello!');
});

it('lays the msp wishlist out as cards with a heart to remove and move to cart', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $this->loginAsCustomer();

    expect(get(route('shop.customers.account.wishlist.index'))->assertOk()->getContent())
        ->toContain('class="msp-wish-grid"')
        ->toContain('class="msp-wish-remove"')
        ->toContain('aria-label="'.trans('shop::app.customers.account.wishlist.remove').'"')
        ->toContain(trans('shop::app.customers.account.wishlist.move-to-cart'))
        ->toContain('Nothing saved <em>yet.</em>');
});

it('escapes the customer name in the account welcome line', function () {
    core()->getCurrentChannel()->theme = 'msp';

    $customer = $this->loginAsCustomer();

    $customer->update(['first_name' => '<b>Bold</b>']);

    expect(get(route('shop.customers.account.index'))->assertOk()->getContent())
        ->toContain('<em>&lt;b&gt;Bold&lt;/b&gt;</em>')
        ->not->toContain('<em><b>Bold</b></em>');
});
