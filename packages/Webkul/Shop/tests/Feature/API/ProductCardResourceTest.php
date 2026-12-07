<?php

use Webkul\Faker\Helpers\Product as ProductFaker;

use function Pest\Laravel\getJson;

it('omits the heavy description and gallery fields from the products listing', function () {
    (new ProductFaker)->getSimpleProductFactory()->create();

    $product = getJson(route('shop.api.products.index'))
        ->assertOk()
        ->json('data.0');

    expect($product)
        ->not->toHaveKey('description')
        ->not->toHaveKey('images');
});

it('keeps the fields the product card needs in the listing', function () {
    (new ProductFaker)->getSimpleProductFactory()->create();

    $product = getJson(route('shop.api.products.index'))
        ->assertOk()
        ->json('data.0');

    expect($product)
        ->toHaveKeys([
            'id',
            'name',
            'url_key',
            'base_image',
            'is_new',
            'is_saleable',
            'is_wishlist',
            'price_html',
            'ratings',
            'reviews',
        ]);
});

it('tells the product card which products need options chosen on their page before adding to cart', function () {
    $simple = (new ProductFaker)->getSimpleProductFactory()->create();
    $configurable = (new ProductFaker)->getConfigurableProductFactory()->create();

    $products = collect(getJson(route('shop.api.products.index', ['limit' => 50]))->assertOk()->json('data'))->keyBy('id');

    expect($products[$simple->id]['needs_options'])->toBeFalse()
        ->and($products[$configurable->id]['needs_options'])->toBeTrue();

    $this->postJson(route('shop.api.checkout.cart.store'), ['product_id' => $configurable->id, 'quantity' => 1])
        ->assertStatus(400)
        ->assertJsonPath('redirect_uri', route('shop.product_or_category.index', $configurable->url_key));
});

it('sends a card whose product needs options to the product page instead of adding it to the cart', function () {
    $html = $this->get(route('shop.search.index', ['query' => 'anything']))->assertOk()->getContent();

    expect($html)
        ->toContain('product.needs_options')
        ->toContain(trans('shop::app.components.products.card.select-options'));
});
