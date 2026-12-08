<?php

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
