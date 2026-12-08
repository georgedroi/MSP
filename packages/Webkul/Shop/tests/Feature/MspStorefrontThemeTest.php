<?php

use MSP\StorefrontTheme\Support\HomeSections;
use MSP\StorefrontTheme\Support\Storefront;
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
