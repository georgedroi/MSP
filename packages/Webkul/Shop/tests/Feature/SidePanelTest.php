<?php

use Webkul\Category\Models\Category;

use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';
});

/**
 * A visible top category with one sub-category, both under the channel's root.
 *
 * @return array{0: Category, 1: Category}
 */
function sidePanelCategories(array $parent = []): array
{
    $main = Category::factory()->create(array_merge([
        'parent_id' => core()->getCurrentChannel()->root_category_id,
        'en' => ['name' => 'Night Kit', 'slug' => 'night-kit', 'description' => 'Night Kit'],
    ], $parent));

    $sub = Category::factory()->create([
        'parent_id' => $main->id,
        'en' => ['name' => 'Night Kit Minis', 'slug' => 'night-kit-minis', 'description' => 'Night Kit Minis'],
    ]);

    return [$main, $sub];
}

it('shows the side panel on pages other than the homepage', function () {
    sidePanelCategories();

    foreach ([route('shop.search.index'), route('shop.product_or_category.index', 'night-kit')] as $url) {
        $html = get($url)->assertOk()->getContent();

        expect($html)->toMatch('/<div class="mp-side-rail" v-pre>\s*<nav class="mp-market-categories"/')
            ->toContain('<span class="mp-side-label">Night Kit</span>')
            ->and(strpos($html, 'class="mp-side-rail"'))->toBeLessThan(strpos($html, 'id="main"'));
    }
});

it('marks the current category and opens its parent on a sub-category page', function () {
    sidePanelCategories();

    $main = get(route('shop.product_or_category.index', 'night-kit'))->assertOk()->getContent();

    expect($main)->toMatch('/<a\s+href="[^"]*night-kit"\s+class="mp-side-link is-active"\s+aria-current="page"/');

    $sub = get(route('shop.product_or_category.index', 'night-kit-minis'))->assertOk()->getContent();

    expect($sub)->toMatch('/aria-expanded="true"\s+aria-controls="mp-side-menu-\d+"/')
        ->toMatch('/<ul class="mp-side-submenu" id="mp-side-menu-\d+"\s*>/')
        ->toMatch('/<a href="[^"]*night-kit-minis" class="is-active"\s+aria-current="page"\s*>Night Kit Minis<\/a>/')
        ->not->toMatch('/<a\s+href="[^"]*night-kit"\s+class="mp-side-link is-active"/');
});

it('shows a category picture in the circle, and the first letter when there is none', function () {
    sidePanelCategories(['logo_path' => 'category/1/night-kit.webp']);

    Category::factory()->create([
        'parent_id' => core()->getCurrentChannel()->root_category_id,
        'en' => ['name' => 'quiet care', 'slug' => 'quiet-care', 'description' => 'Quiet Care'],
    ]);

    $html = get(route('shop.search.index'))->assertOk()->getContent();

    expect($html)->toMatch('/<span class="mp-side-icon" aria-hidden="true">\s*<img src="[^"]*category\/1\/night-kit\.webp" alt=""/')
        ->toMatch('/<span class="mp-side-icon" aria-hidden="true">\s*Q\s*<\/span>\s*<span class="mp-side-label">quiet care<\/span>/');
});

it('keeps a category name that looks like a Vue template from running', function () {
    sidePanelCategories(['en' => ['name' => '{{ 7*7 }} Kit', 'slug' => 'night-kit', 'description' => 'Night Kit']]);

    $html = get(route('shop.search.index'))->assertOk()->getContent();

    expect($html)->toContain('<span class="mp-side-label">{{ 7*7 }} Kit</span>')
        ->toMatch('/<div class="mp-side-rail" v-pre>/');
});

it('shows the header and the side panel on the sign-in and sign-up pages', function () {
    sidePanelCategories();

    foreach ([route('shop.customer.session.index'), route('shop.customers.register.index'), route('shop.customers.forgot_password.create')] as $url) {
        $html = get($url)->assertOk()->getContent();

        expect($html)->toContain('<header')
            ->toMatch('/<div class="mp-side-rail" v-pre>/')
            ->toContain('<span class="mp-side-label">Night Kit</span>');
    }
});

it('shows the header and the side panel on a not found page, but not on a server error or maintenance page', function () {
    sidePanelCategories();

    themes()->set('manpleasure');

    $render = fn (int $code) => view('shop::errors.index', [
        'errorCode' => $code,
        'errorTitle' => 'Title',
        'errorDescription' => 'Description',
    ])->render();

    expect($render(404))->toContain('<header')
        ->toMatch('/<div class="mp-side-rail" v-pre>/')
        ->toContain('mp-error-page');

    foreach ([500, 503] as $code) {
        expect($render($code))->not->toContain('<header')
            ->not->toContain('class="mp-side-rail"')
            ->not->toContain('mp-error-page');
    }
});
