<?php

use App\Support\ProductEntryCatalog;
use Database\Seeders\ManPleasureAttributeSeeder;
use Database\Seeders\ManPleasureCategorySeeder;
use Database\Seeders\ManPleasureFamilySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Models\Product as ProductModel;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function () {
    Storage::fake();

    app(ManPleasureAttributeSeeder::class)->run();

    app(ManPleasureCategorySeeder::class)->run();

    app(ManPleasureFamilySeeder::class)->run();

    $root = core()->getCurrentChannel()->root_category_id;

    $glassware = liveCategory($root, 'Glassware', 'glassware');

    liveCategory($glassware->id, 'Bongs', 'bongs');

    liveCategory($glassware->id, 'Bowls', 'bowls');

    liveCategory($root, 'Supplements', 'supplements');

    $this->loginAsAdmin();
});

/**
 * Create a category the way the admin category form does.
 */
function liveCategory(int $parentId, string $name, string $slug)
{
    return app(CategoryRepository::class)->create([
        'parent_id' => $parentId,
        'position' => 1,
        'status' => 1,
        'display_mode' => 'products_and_description',
        'en' => ['name' => $name, 'slug' => $slug, 'description' => $name, 'meta_title' => $name, 'meta_description' => '', 'meta_keywords' => ''],
    ]);
}

function liveCategoryId(string $slug): int
{
    return app(CategoryRepository::class)->findBySlugOrFail($slug)->id;
}

function liveOptionId(string $label): int
{
    return (int) DB::table('attribute_options')
        ->join('attributes', 'attributes.id', '=', 'attribute_options.attribute_id')
        ->where('attributes.code', 'mp_product_type')
        ->where('attribute_options.admin_name', $label)
        ->value('attribute_options.id');
}

/**
 * A complete product the Add product page could submit for the given category.
 */
function livePayload(string $slug, string $sku, string $type): array
{
    return [
        'category_id' => liveCategoryId($slug),
        'mp_product_type' => liveOptionId($type),
        'name' => 'QA '.$slug.' product',
        'sku' => $sku,
        'url_key' => 'qa-'.$slug.'-product',
        'price' => '49.90',
        'stock' => '5',
        'weight' => '0.30',
        'short_description' => 'A QA product.',
        'description' => '<p>A QA product.</p>',
        'status' => '1',
        'images' => ['files' => ['image_0' => UploadedFile::fake()->image('main.png', 400, 400)]],
    ];
}

it('gives Glassware the core family with GLS SKUs and Supplements the consumable family with SUP SKUs', function () {
    $catalog = app(ProductEntryCatalog::class);

    expect($catalog->resolve(liveCategoryId('bowls')))->toMatchArray(['family' => 'manpleasure_core', 'prefix' => 'GLS'])
        ->and($catalog->resolve(liveCategoryId('bowls'))['main']->id)->toBe(liveCategoryId('glassware'))
        ->and($catalog->resolve(liveCategoryId('supplements')))->toMatchArray(['family' => 'manpleasure_consumable', 'prefix' => 'SUP'])
        ->and($catalog->resolve(liveCategoryId('supplements'))['main']->id)->toBe(liveCategoryId('supplements'))
        ->and($catalog->resolve(liveCategoryId('glassware')))->toBeNull();

    getJson(route('admin.catalog.product_entry.suggest_sku', ['category_id' => liveCategoryId('bongs')]))->assertOk()->assertJsonPath('sku', 'MP-GLS-001');

    getJson(route('admin.catalog.product_entry.suggest_sku', ['category_id' => liveCategoryId('supplements')]))->assertOk()->assertJsonPath('sku', 'MP-SUP-001');
});

it('offers Supplements as its own choice and pre-fills the product type', function () {
    $supplements = collect(app(ProductEntryCatalog::class)->categories())->firstWhere('id', liveCategoryId('supplements'));

    $glassware = collect(app(ProductEntryCatalog::class)->categories())->firstWhere('id', liveCategoryId('glassware'));

    expect($supplements['family'])->toBe('manpleasure_consumable')
        ->and($supplements['children'])->toBe([['id' => liveCategoryId('supplements'), 'name' => 'Supplements', 'type' => 'Personal Care']])
        ->and(collect($glassware['children'])->pluck('type', 'name')->all())->toBe(['Bongs' => 'Accessory', 'Bowls' => 'Accessory']);

    get(route('admin.seller_workspace.add_product'))->assertOk()->assertSee('"family":"manpleasure_consumable"', false);
});

it('saves a bowl into Glassware and Bowls, and a supplement into Supplements', function () {
    $this->post(route('admin.catalog.product_entry.store'), livePayload('bowls', 'MP-GLS-001', 'Accessory'), ['Accept' => 'application/json'])->assertOk();

    $this->post(route('admin.catalog.product_entry.store'), livePayload('supplements', 'MP-SUP-001', 'Personal Care'), ['Accept' => 'application/json'])->assertOk();

    $bowl = ProductModel::query()->where('sku', 'MP-GLS-001')->firstOrFail();

    $supplement = ProductModel::query()->where('sku', 'MP-SUP-001')->firstOrFail();

    expect($bowl->attribute_family->code)->toBe('manpleasure_core')
        ->and($bowl->categories()->pluck('categories.id')->sort()->values()->all())->toBe(collect([liveCategoryId('glassware'), liveCategoryId('bowls')])->sort()->values()->all())
        ->and($supplement->attribute_family->code)->toBe('manpleasure_consumable')
        ->and($supplement->categories()->pluck('categories.id')->all())->toBe([liveCategoryId('supplements')]);
});

it('keeps Supplements as an extra category of another product', function () {
    $payload = livePayload('bowls', 'MP-GLS-002', 'Accessory');

    $this->post(route('admin.catalog.product_entry.store'), $payload + ['extra_category_ids' => [liveCategoryId('supplements')]], ['Accept' => 'application/json'])->assertOk();

    $bowl = ProductModel::query()->where('sku', 'MP-GLS-002')->firstOrFail();

    expect($bowl->categories()->pluck('categories.id')->contains(liveCategoryId('supplements')))->toBeTrue()
        ->and(app(ProductEntryCatalog::class)->extraCategoryIds($bowl->categories()->pluck('categories.id'), liveCategoryId('bowls')))->toBe([liveCategoryId('supplements')]);
});
