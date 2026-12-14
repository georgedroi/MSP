<?php

use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';
});

it('titles the unfiltered search page as the full product catalog', function () {
    $html = get(route('shop.search.index'))->assertOk()->getContent();

    expect($html)->toContain(trans('manpleasure.all-products'))
        ->not->toContain(trans('shop::app.search.results'));
});

it('keeps the search title when the customer searched for something', function () {
    $html = get(route('shop.search.index', ['query' => 'lube']))->assertOk()->getContent();

    expect($html)->toContain(trans('shop::app.search.title', ['query' => 'lube']))
        ->not->toContain(trans('manpleasure.all-products'));
});

it('does not call a category-filtered list the full catalog', function () {
    $html = get(route('shop.search.index', ['category_id' => core()->getCurrentChannel()->root_category_id]))->assertOk()->getContent();

    expect($html)->toContain(trans('shop::app.search.results'))
        ->not->toContain(trans('manpleasure.all-products'));
});

it('shows no filter panel on the product list', function () {
    core()->getCurrentChannel()->theme = 'msp';

    get(route('shop.search.index'))
        ->assertOk()
        ->assertSee('v-msp-catalog', false)
        ->assertDontSee('msp-chip-toggle', false)
        ->assertDontSee('msp-price-range', false)
        ->assertDontSee('applyPrice', false);
});
