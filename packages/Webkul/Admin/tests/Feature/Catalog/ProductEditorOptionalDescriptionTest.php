<?php

use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Models\ProductFlat;

use function Pest\Laravel\putJson;

/**
 * Run the migration that makes the product descriptions optional, up or down.
 */
function runOptionalDescriptionMigration(string $direction): void
{
    $migration = require base_path('database/migrations/2026_12_14_000001_make_product_descriptions_optional.php');

    $migration->{$direction}();
}

/**
 * Whether each description attribute is required, keyed by code.
 */
function descriptionRequirements(): array
{
    return app(AttributeRepository::class)
        ->findWhereIn('code', ['short_description', 'description'])
        ->mapWithKeys(fn ($attribute) => [$attribute->code => (bool) $attribute->is_required])
        ->sortKeys()
        ->all();
}

/**
 * Save a simple product in the product editor with the given descriptions.
 */
function saveInProductEditor($product, array $descriptions)
{
    return putJson(route('admin.catalog.products.update', $product->id), array_merge([
        'sku' => $product->sku,
        'url_key' => $product->url_key,
        'name' => 'Editor Saved Product',
        'price' => 25,
        'weight' => 1,
        'channel' => core()->getDefaultChannelCode(),
        'locale' => app()->getLocale(),
        'rma_rule_id' => 1,
    ], $descriptions));
}

it('lets the product editor save a product without a description or short description', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $this->loginAsAdmin();

    runOptionalDescriptionMigration('up');

    expect(descriptionRequirements())->toBe(['description' => false, 'short_description' => false]);

    saveInProductEditor($product, ['short_description' => '', 'description' => ''])
        ->assertRedirect(route('admin.catalog.products.index'));

    $flat = ProductFlat::query()->where('product_id', $product->id)->where('locale', app()->getLocale())->firstOrFail();

    expect($flat->name)->toBe('Editor Saved Product')
        ->and((string) $flat->short_description)->toBe('')
        ->and((string) $flat->description)->toBe('');
});

it('makes both descriptions required again when the change is undone', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $this->loginAsAdmin();

    runOptionalDescriptionMigration('up');
    runOptionalDescriptionMigration('down');

    expect(descriptionRequirements())->toBe(['description' => true, 'short_description' => true]);

    saveInProductEditor($product, [])
        ->assertJsonValidationErrorFor('short_description')
        ->assertJsonValidationErrorFor('description')
        ->assertUnprocessable();
});
