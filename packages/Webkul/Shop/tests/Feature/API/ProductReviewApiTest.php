<?php

use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Models\ProductReview;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

it('refuses a review api url with an id that is not a number instead of failing with a server error', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $review = ProductReview::factory()->create(['product_id' => $product->id, 'status' => 'approved']);

    get('api/product/'.$product->id.'/reviews/abc/translate')->assertNotFound();
    get('api/product/abc/reviews/'.$review->id.'/translate')->assertNotFound();
    get('api/product/abc/reviews')->assertNotFound();
    postJson('api/product/abc/review')->assertClientError();
});

it('still refuses to translate a review that is not approved', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $review = ProductReview::factory()->create(['product_id' => $product->id, 'status' => 'pending']);

    get(route('shop.api.products.reviews.translate', ['id' => $product->id, 'review_id' => $review->id]))
        ->assertStatus(400)
        ->assertJsonPath('message', trans('shop::app.products.view.reviews.empty-review'));
});
