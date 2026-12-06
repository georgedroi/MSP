<?php

use App\Repositories\ProductTagRepository;
use Spatie\ResponseCache\Facades\ResponseCache;
use Webkul\Faker\Helpers\Product as ProductFaker;

use function Pest\Laravel\getJson;

beforeEach(function () {
    ResponseCache::clear();
});

it('returns a new products listing', function () {
    // Arrange.
    $newProductOptions = [
        'attributes' => [
            5 => 'new',
        ],

        'attribute_value' => [
            'new' => [
                'boolean_value' => true,
            ],
        ],
    ];

    $product = (new ProductFaker($newProductOptions))
        ->getSimpleProductFactory()
        ->create();

    $untagged = (new ProductFaker($newProductOptions))
        ->getSimpleProductFactory()
        ->create();

    $tags = app(ProductTagRepository::class);

    $tags->syncProduct($product->id, [$tags->findOneByField('code', 'new_arrivals')->id]);

    // Act
    $response = getJson(route('shop.api.products.index', ['new' => 1]))
        ->assertOk()
        ->collect();

    // Assert
    expect(collect($response['data'])->pluck('id')->all())->toBe([$product->id])
        ->not->toContain($untagged->id);
});

it('returns a featured products listing', function () {
    // Arrange.
    $featuredProductOptions = [
        'attributes' => [
            6 => 'featured',
        ],

        'attribute_value' => [
            'featured' => [
                'boolean_value' => true,
            ],
        ],
    ];

    $product = (new ProductFaker($featuredProductOptions))
        ->getSimpleProductFactory()
        ->create();

    $untagged = (new ProductFaker($featuredProductOptions))
        ->getSimpleProductFactory()
        ->create();

    $tags = app(ProductTagRepository::class);

    $tags->syncProduct($product->id, [$tags->findOneByField('code', 'featured')->id]);

    // Act
    $response = getJson(route('shop.api.products.index', ['featured' => 1]))
        ->assertOk()
        ->collect();

    // Assert
    expect(collect($response['data'])->pluck('id')->all())->toBe([$product->id])
        ->not->toContain($untagged->id);
});

it('returns all products listing', function () {
    // Arrange.
    $product = (new ProductFaker)
        ->getSimpleProductFactory()
        ->create();

    // Act and Assert.
    getJson(route('shop.api.products.index'))
        ->assertOk()
        ->assertJsonIsArray('data')
        ->assertJsonFragment([
            'id' => $product->id,
        ]);
});
