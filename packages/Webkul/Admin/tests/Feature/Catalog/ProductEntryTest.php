<?php

use App\Repositories\ProductTagRepository;
use App\Support\ProductCurrency;
use App\Support\ProductEntryCatalog;
use Database\Seeders\ManPleasureAttributeSeeder;
use Database\Seeders\ManPleasureCategorySeeder;
use Database\Seeders\ManPleasureFamilySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Webkul\Category\Models\Category;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Models\Product as ProductModel;
use Webkul\Product\Models\ProductFlat;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function () {
    Storage::fake();
});

/**
 * Seed the categories, fields and families the Add product page works from.
 */
function seedProductEntryCatalog(): void
{
    app(ManPleasureAttributeSeeder::class)->run();

    app(ManPleasureCategorySeeder::class)->run();

    app(ManPleasureFamilySeeder::class)->run();
}

function entryCategoryId(string $slug): int
{
    return app(CategoryRepository::class)->findBySlugOrFail($slug)->id;
}

function entryOptionId(string $attributeCode, string $label): int
{
    return (int) DB::table('attribute_options')
        ->join('attributes', 'attributes.id', '=', 'attribute_options.attribute_id')
        ->where('attributes.code', $attributeCode)
        ->where('attribute_options.admin_name', $label)
        ->value('attribute_options.id');
}

/**
 * A complete, valid lubricant the page could submit.
 */
function entryPayload(array $overrides = []): array
{
    return array_merge([
        'category_id' => entryCategoryId('water-based-lubricants'),
        'mp_product_type' => entryOptionId('mp_product_type', 'Lubricant'),
        'name' => 'Water-Based Lubricant 100 ml',
        'sku' => 'MP-LUB-901',
        'url_key' => 'water-based-lubricant-100-ml',
        'price' => '39.90',
        'special_price' => '34.90',
        'cost' => '18.00',
        'stock' => '40',
        'weight' => '0.14',
        'short_description' => 'A smooth, long-lasting water-based lubricant.',
        'description' => '<p>Compatible with latex condoms and silicone toys. Non-staining and easy to rinse.</p>',
        'status' => '1',
        'new' => '1',
        'mp_volume_ml' => '100',
        'mp_lubricant_base' => entryOptionId('mp_lubricant_base', 'Water-Based'),
        'mp_condom_compatible' => '1',
        'images' => ['files' => ['image_0' => UploadedFile::fake()->image('main.png', 400, 400)]],
    ], $overrides);
}

function submitEntry(array $payload, array $files = []): TestResponse
{
    return test()->post(route('admin.catalog.product_entry.store'), array_merge($payload, $files), ['Accept' => 'application/json']);
}

it('should show the add product page with the category tree and the family fields', function () {
    // Arrange.
    seedProductEntryCatalog();

    // Act and Assert.
    $this->loginAsAdmin();

    $html = get(route('admin.catalog.product_entry.index'))->assertOk()->getContent();

    expect(strpos($html, '.mpe-layout {'))->toBeLessThan(strpos($html, '<body'));

    get(route('admin.catalog.product_entry.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::product-entry.title'))
        ->assertSee('manpleasure_condoms', false)
        ->assertSee('Thin Condoms', false)
        ->assertSee('Width (mm)', false)
        ->assertSee('"has_cost":true', false)
        ->assertSeeText(trans('admin::product-entry.section-pricing'))
        ->assertSeeText(trans('admin::product-entry.section-audit'));
});

it('should suggest the next free SKU for a category', function () {
    // Arrange.
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    // Act and Assert.
    getJson(route('admin.catalog.product_entry.suggest_sku', ['category_id' => entryCategoryId('water-based-lubricants')]))
        ->assertOk()
        ->assertJsonPath('sku', 'MP-LUB-001');

    ProductModel::factory()->create(['sku' => 'MP-LUB-003']);

    getJson(route('admin.catalog.product_entry.suggest_sku', ['category_id' => entryCategoryId('water-based-lubricants')]))
        ->assertJsonPath('sku', 'MP-LUB-004');
});

it('should create a product in the family of its category with its fields, stock and picture', function () {
    // Arrange.
    seedProductEntryCatalog();

    Storage::fake();

    $this->loginAsAdmin();

    // Act.
    $response = submitEntry(entryPayload(), ['images' => ['files' => ['image_0' => UploadedFile::fake()->image('front.png', 800, 800)]]]);

    // Assert.
    $response->assertOk()->assertJsonStructure(['data' => ['redirect_url']]);

    $product = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail();

    expect($product->attribute_family->code)->toBe('manpleasure_lubricants')
        ->and((float) $product->price)->toBe(39.9)
        ->and((float) $product->special_price)->toBe(34.9)
        ->and((float) $product->cost)->toBe(18.0)
        ->and((bool) $product->status)->toBeTrue()
        ->and((bool) $product->new)->toBeTrue()
        ->and((string) $product->mp_volume_ml)->toBe('100')
        ->and($product->categories()->count())->toBe(2)
        ->and((int) $product->inventories()->sum('qty'))->toBe(40)
        ->and($product->images()->count())->toBe(1);
});

it('should save a draft that stays hidden from the storefront', function () {
    // Arrange.
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    // Act.
    submitEntry(entryPayload(['status' => '0']))->assertOk();

    // Assert.
    expect((bool) ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail()->status)->toBeFalse();
});

it('should save a product that leaves the fields of its family empty', function () {
    // Arrange.
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    // Act and Assert.
    submitEntry(entryPayload([
        'category_id' => entryCategoryId('thin-condoms'),
        'mp_product_type' => entryOptionId('mp_product_type', 'Condom'),
        'sku' => 'MP-CON-901',
        'url_key' => 'thin-condoms-10-pack',
    ]))->assertOk();

    $product = ProductModel::query()->where('sku', 'MP-CON-901')->firstOrFail();

    expect($product->attribute_family->code)->toBe('manpleasure_condoms')
        ->and($product->mp_width_mm)->toBeNull();

    $this->put(route('admin.catalog.product_entry.update', $product->id), entryPayload([
        'category_id' => entryCategoryId('thin-condoms'),
        'mp_product_type' => entryOptionId('mp_product_type', 'Condom'),
        'sku' => 'MP-CON-901',
        'url_key' => 'thin-condoms-10-pack',
        'name' => 'Thin Condoms',
    ]), ['Accept' => 'application/json'])->assertOk();

    expect(ProductModel::query()->findOrFail($product->id)->name)->toBe('Thin Condoms');
});

it('should still refuse a family field with an invalid value', function () {
    // Arrange.
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    // Act and Assert.
    submitEntry(entryPayload([
        'category_id' => entryCategoryId('thin-condoms'),
        'mp_product_type' => entryOptionId('mp_product_type', 'Condom'),
        'sku' => 'MP-CON-902',
        'url_key' => 'thin-condoms-20-pack',
        'mp_width_mm' => 'wide',
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['mp_width_mm']);
});

it('should refuse a duplicate SKU and a special price that is not lower than the price', function () {
    // Arrange.
    seedProductEntryCatalog();

    ProductModel::factory()->create(['sku' => 'MP-LUB-901']);

    $this->loginAsAdmin();

    // Act and Assert.
    submitEntry(entryPayload(['special_price' => '39.90']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['sku', 'special_price']);
});

it('should refuse a negative cost and a special price of zero', function () {
    // Arrange.
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    // Act and Assert.
    submitEntry(entryPayload(['cost' => '-1', 'special_price' => '0']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['cost', 'special_price']);
});

it('should refuse a category that has no product family', function () {
    // Arrange.
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    // Act and Assert.
    submitEntry(entryPayload(['category_id' => entryCategoryId('lubricants-care')]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['category_id']);
});

it('should ignore fields that belong to another family', function () {
    // Arrange.
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    // Act.
    submitEntry(entryPayload(['mp_width_mm' => '52']))->assertOk();

    // Assert.
    expect(ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail()->mp_width_mm)->toBeNull();
});

it('should leave no product behind when saving fails halfway', function () {
    // Arrange.
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    Event::listen('catalog.product.update.before', fn () => throw new RuntimeException('forced failure'));

    // Act and Assert.
    submitEntry(entryPayload())->assertServerError();

    expect(ProductModel::query()->where('sku', 'MP-LUB-901')->exists())->toBeFalse();
});

it('saves the promotion image as the first product image', function () {
    seedProductEntryCatalog();

    Storage::fake();

    $this->loginAsAdmin();

    submitEntry(entryPayload(), ['images' => ['files' => [
        'image_promotion' => UploadedFile::fake()->image('promotion.png', 800, 800),
        'image_0' => UploadedFile::fake()->image('front.png', 800, 800),
    ]]])->assertOk();

    $images = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail()->images()->orderBy('position')->get();

    expect($images)->toHaveCount(2)
        ->and($images->first()->position)->toBeLessThan($images->last()->position);
});

it('opens a saved product on the Add Product page and keeps what the page does not show', function () {
    seedProductEntryCatalog();

    Storage::fake();

    $this->loginAsAdmin();

    $this->post(route('admin.catalog.product_entry.store'), entryPayload(['images' => ['files' => ['image_0' => UploadedFile::fake()->image('one.png', 800, 800)]]]))->assertOk();

    $product = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail();
    $image = $product->images()->firstOrFail();

    $product->up_sells()->attach((new ProductFaker)->getSimpleProductFactory()->create()->id);

    get(route('admin.seller_workspace.edit_product', $product->id))
        ->assertOk()
        ->assertSee('Edit Product')
        ->assertSee('MP-LUB-901', false);

    $this->put(route('admin.catalog.product_entry.update', $product->id), entryPayload([
        'name' => 'Renamed Lubricant',
        'price' => '19.90',
        'special_price' => '',
        'stock' => '7',
        'images' => ['files' => [$image->id => '']],
    ]), ['Accept' => 'application/json'])->assertOk();

    $fresh = ProductModel::query()->findOrFail($product->id);

    expect($fresh->name)->toBe('Renamed Lubricant')
        ->and((float) $fresh->price)->toBe(19.9)
        ->and($fresh->special_price)->toBeNull()
        ->and((int) $fresh->inventories()->sum('qty'))->toBe(7)
        ->and($fresh->images()->pluck('id')->all())->toBe([$image->id])
        ->and($fresh->up_sells()->count())->toBe(1)
        ->and($fresh->categories()->count())->toBeGreaterThan(0);
});

it('moves a product to a category of another family, with that family\'s fields', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(entryPayload())->assertOk();

    $product = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail();
    $catalog = app(ProductEntryCatalog::class);
    $main = collect($catalog->categories())->first(fn (array $main) => $main['family'] && $main['family'] !== $product->attribute_family->code && $main['children']);
    $sub = $main['children'][0];

    $this->put(route('admin.catalog.product_entry.update', $product->id), entryPayload(['category_id' => $sub['id'], 'name' => 'Moved Product']), ['Accept' => 'application/json'])
        ->assertOk();

    $fresh = ProductModel::query()->findOrFail($product->id);

    expect($fresh->attribute_family->code)->toBe($main['family'])
        ->and($fresh->name)->toBe('Moved Product')
        ->and($fresh->categories()->pluck('categories.id')->sort()->values()->all())->toBe(collect([$main['id'], $sub['id']])->sort()->values()->all())
        ->and(ProductFlat::query()->where('product_id', $product->id)->value('name'))->toBe('Moved Product');

    expect($catalog->productData($product->id)['category_id'])->toBe($sub['id']);
});

it('refuses an edit without permission', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(entryPayload())->assertOk();

    $product = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail();

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['catalog', 'catalog.product_entry']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    $this->put(route('admin.catalog.product_entry.update', $product->id), entryPayload(), ['Accept' => 'application/json'])->assertForbidden();
    get(route('admin.seller_workspace.edit_product', $product->id))->assertForbidden();
});

it('sends other product types to the product editor', function () {
    $this->loginAsAdmin();

    $bundle = ProductModel::factory()->create(['type' => 'bundle']);

    expect(app(ProductEntryCatalog::class)->editUrl($bundle->id, 'bundle'))->toBe(route('admin.catalog.products.edit', $bundle->id));

    get(route('admin.seller_workspace.edit_product', $bundle->id))->assertRedirect(route('admin.catalog.products.edit', $bundle->id));
});

it('stores a description picture in the Media Bank and gives its site address', function () {
    Storage::fake('public');

    $this->loginAsAdmin();

    $url = $this->post(route('admin.catalog.product_entry.description_image'), ['image' => UploadedFile::fake()->image('detail.jpg', 1200, 900)], ['Accept' => 'application/json'])
        ->assertCreated()
        ->json('url');

    $asset = DB::table('media_assets')->where('collection', 'product-description')->first();

    expect($url)->toStartWith('/storage/media-library/')
        ->and($url)->toEndWith($asset->path)
        ->and($asset->width)->toBe(1200);

    Storage::disk('public')->assertExists($asset->path);
});

it('refuses a description picture that is not a JPG, PNG or WEBP image', function () {
    Storage::fake('public');

    $this->loginAsAdmin();

    foreach ([
        UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
        UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>'),
        UploadedFile::fake()->createWithContent('fake.jpg', 'not really a picture'),
        UploadedFile::fake()->image('huge.png', 100, 100)->size(6000),
    ] as $file) {
        $this->post(route('admin.catalog.product_entry.description_image'), ['image' => $file], ['Accept' => 'application/json'])->assertUnprocessable();
    }

    expect(DB::table('media_assets')->where('collection', 'product-description')->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('refuses a description picture from an admin who cannot add products', function () {
    Storage::fake('public');

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['catalog', 'catalog.products']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    $response = $this->post(route('admin.catalog.product_entry.description_image'), ['image' => UploadedFile::fake()->image('detail.jpg', 400, 400)], ['Accept' => 'application/json']);

    expect($response->status())->toBeIn([401, 403])
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('saves a description with pictures and drops scripts, handlers and pictures from other sites', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(entryPayload(['description' => '<div style="text-align: center;">Smooth and long lasting, easy to rinse off.</div>'
        .'<img src="/storage/media-library/2026/11/detail.jpg" alt="Lubricant" style="max-width: 100%; height: auto;" onerror="alert(1)">'
        .'<img src="https://tracker.example.com/pixel.jpg"><script>alert(2)</script><a href="javascript:alert(3)">link</a>']))->assertOk();

    $description = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail()->description;

    expect($description)->toContain('src="/storage/media-library/2026/11/detail.jpg"')
        ->and($description)->toContain('text-align:center;')
        ->and($description)->toContain('max-width:100%;')
        ->and($description)->not->toContain('onerror')
        ->and($description)->not->toContain('tracker.example.com')
        ->and($description)->not->toContain('<script')
        ->and($description)->not->toContain('javascript:');
});

it('saves a product with a description and a short description of any length', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(entryPayload(['description' => 'Smooth.', 'short_description' => 'Gel']))->assertOk();

    $product = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail();

    expect($product->short_description)->toBe('Gel')
        ->and($product->description)->toContain('Smooth.');
});

it('saves a product without a description or a short description and shows its page', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    $payload = entryPayload();
    unset($payload['description'], $payload['short_description']);

    submitEntry($payload)->assertOk();

    $product = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail();

    expect((string) $product->description)->toBe('')
        ->and((string) $product->short_description)->toBe('');

    auth('admin')->logout();

    get(route('shop.product_or_category.index', $product->url_key))->assertOk();
});

it('saves a description made only of pictures', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(entryPayload(['description' => '<img src="/storage/media-library/2026/11/9b2f0d8e-detail-one.jpg" alt="" style="max-width: 100%; height: auto;">']))->assertOk();

    expect(ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail()->description)->toContain('9b2f0d8e-detail-one.jpg');
});

it('puts a new product in its extra categories too, each sub-category with its main category', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(entryPayload(['extra_category_ids' => [entryCategoryId('cleaners-care'), entryCategoryId('accessories-storage')]]))->assertOk();

    $product = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail();

    expect($product->categories()->pluck('categories.id')->sort()->values()->all())->toBe(collect([
        entryCategoryId('lubricants-care'),
        entryCategoryId('water-based-lubricants'),
        entryCategoryId('cleaners-care'),
        entryCategoryId('accessories-storage'),
    ])->sort()->values()->all())
        ->and($product->attribute_family->code)->toBe('manpleasure_lubricants')
        ->and(app(ProductEntryCatalog::class)->productData($product->id)['extra_category_ids'])->toEqualCanonicalizing([entryCategoryId('cleaners-care'), entryCategoryId('accessories-storage')]);
});

it('replaces the extra categories on save and keeps a category the page cannot show', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(entryPayload(['extra_category_ids' => [entryCategoryId('thin-condoms')]]))->assertOk();

    $product = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail();

    $deep = Category::factory()->create(['parent_id' => entryCategoryId('cleaners-care')]);

    $product->categories()->attach($deep->id);

    $update = fn (array $overrides) => $this->put(route('admin.catalog.product_entry.update', $product->id), entryPayload($overrides), ['Accept' => 'application/json'])->assertOk();

    $ids = fn () => ProductModel::query()->findOrFail($product->id)->categories()->pluck('categories.id')->sort()->values()->all();

    $update(['extra_category_ids' => [entryCategoryId('storage-travel')]]);

    expect($ids())->toBe(collect([
        entryCategoryId('lubricants-care'),
        entryCategoryId('water-based-lubricants'),
        entryCategoryId('accessories-storage'),
        entryCategoryId('storage-travel'),
        $deep->id,
    ])->sort()->values()->all());

    $update(['extra_category_ids' => '']);

    expect($ids())->toBe(collect([entryCategoryId('lubricants-care'), entryCategoryId('water-based-lubricants'), $deep->id])->sort()->values()->all());
});

it('refuses an extra category the page does not offer', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    $thirdLevel = Category::factory()->create(['parent_id' => entryCategoryId('cleaners-care')]);

    submitEntry(entryPayload(['extra_category_ids' => [core()->getCurrentChannel()->root_category_id]]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('extra_category_ids.0');

    submitEntry(entryPayload(['extra_category_ids' => [$thirdLevel->id]]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('extra_category_ids.0');

    expect(ProductModel::query()->where('sku', 'MP-LUB-901')->exists())->toBeFalse();
});

it('shows the extra categories field on the Add Product page', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    get(route('admin.seller_workspace.add_product'))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.add.also-in'))
        ->assertSee('id="msw-extra-category"', false)
        ->assertSee("data.append('extra_category_ids[]', id)", false);
});

it('saves the internal tags ticked on the Add Product page and shows them when the product is opened again', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    $tags = app(ProductTagRepository::class);
    $newArrivals = $tags->findOneByField('code', 'new_arrivals');
    $custom = $tags->create(['name' => 'Supplier batch Q7']);

    submitEntry(entryPayload(['tag_ids' => [$newArrivals->id, $custom->id]]))->assertOk();

    $product = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail();

    expect($tags->productTagIds($product->id))->toBe([$newArrivals->id, $custom->id])
        ->and(app(ProductEntryCatalog::class)->productData($product->id)['tag_ids'])->toBe([$newArrivals->id, $custom->id]);

    $this->put(route('admin.catalog.product_entry.update', $product->id), entryPayload(['tag_ids' => [$custom->id]]), ['Accept' => 'application/json'])->assertOk();

    expect($tags->productTagIds($product->id))->toBe([$custom->id]);

    $this->put(route('admin.catalog.product_entry.update', $product->id), entryPayload(), ['Accept' => 'application/json'])->assertOk();

    expect($tags->productTagIds($product->id))->toBe([$custom->id]);

    $this->put(route('admin.catalog.product_entry.update', $product->id), entryPayload(['tag_ids' => '']), ['Accept' => 'application/json'])->assertOk();

    expect($tags->productTagIds($product->id))->toBe([]);
});

it('refuses a tag that does not exist', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(entryPayload(['tag_ids' => [999999]]))->assertUnprocessable()->assertJsonValidationErrors('tag_ids.0');

    expect(ProductModel::query()->where('sku', 'MP-LUB-901')->exists())->toBeFalse();
});

it('shows the internal tags on the Add Product page instead of the Featured switch', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    $html = get(route('admin.seller_workspace.add_product'))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.add.tags'))
        ->assertSeeText(trans('admin::seller-workspace.add.tags-help'))
        ->assertSeeText(trans('admin::seller-workspace.add.new'))
        ->assertSee('href="'.route('admin.seller_workspace.tags').'"', false)
        ->assertDontSee('id="msw-featured"', false)
        ->getContent();

    foreach (['New arrivals', 'Featured picks', 'On sale', 'Hot products'] as $name) {
        expect($html)->toContain('<span>'.$name.'</span>');
    }

    expect($html)->toContain("data.append('tag_ids[]', id)")
        ->toContain("data.append('tag_ids', '')");
});

it('refuses a product without a photo and one with more than nine photos', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(array_diff_key(entryPayload(), ['images' => true]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['images' => trans('admin::seller-workspace.form.error.photos')]);

    $ten = collect(range(0, 9))->mapWithKeys(fn (int $index) => ['image_'.$index => UploadedFile::fake()->image('photo'.$index.'.png', 100, 100)])->all();

    submitEntry(entryPayload(['images' => ['files' => $ten]]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['images.files' => trans('admin::seller-workspace.form.error.photos-max')]);

    $nine = array_slice($ten, 0, 9, true);

    submitEntry(entryPayload(['images' => ['files' => $nine]]))->assertOk();

    expect(ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail()->images()->count())->toBe(9);
});

it('refuses a packed weight outside 0.001 to 300 kg and a SKU longer than 200 characters', function (array $overrides, string $field) {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(entryPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);

    expect(ProductModel::query()->where('sku', $overrides['sku'] ?? 'MP-LUB-901')->exists())->toBeFalse();
})->with([
    'weight above 300' => [['weight' => '300.5'], 'weight'],
    'weight below 0.001' => [['weight' => '0.0005'], 'weight'],
    'weight of zero' => [['weight' => '0'], 'weight'],
    'SKU of 201 characters' => [['sku' => str_repeat('A', 201)], 'sku'],
]);

it('accepts the packed weight limits and a SKU of 200 characters', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(entryPayload(['weight' => '300', 'sku' => str_repeat('A', 200)]))->assertOk();
    submitEntry(entryPayload(['weight' => '0.001', 'sku' => 'MP-LUB-902', 'url_key' => 'water-based-lubricant-902']))->assertOk();

    expect((float) ProductModel::query()->where('sku', str_repeat('A', 200))->firstOrFail()->weight)->toBe(300.0)
        ->and((float) ProductModel::query()->where('sku', 'MP-LUB-902')->firstOrFail()->weight)->toBe(0.001);
});

it('shows the classic Add Product form unless the MSP form switch says new', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    config(['manpleasure-product-form.form' => 'classic']);

    $classic = get(route('admin.seller_workspace.add_product'))->assertOk()->getContent();

    expect($classic)->toContain('id="msw-next"')
        ->and($classic)->not->toContain('data-msw-form="new"');

    config(['manpleasure-product-form.form' => 'new']);

    $new = get(route('admin.seller_workspace.add_product'))->assertOk()->getContent();

    expect($new)->toContain('data-msw-form="new"')
        ->and($new)->toContain('id="msw-submit"')
        ->and($new)->toContain('Water-Based Lubricants')
        ->and($new)->not->toContain('id="msw-next"');
});

it('opens a saved product in the new MSP form with its values', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(entryPayload())->assertOk();

    $product = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail();

    config(['manpleasure-product-form.form' => 'new']);

    get(route('admin.seller_workspace.edit_product', $product->id))
        ->assertOk()
        ->assertSee('data-msw-form="new"', false)
        ->assertSee('"sku":"MP-LUB-901"', false)
        ->assertSee('"featured":false', false)
        ->assertSeeText(trans('admin::seller-workspace.form.save'));
});

it('refuses the new MSP form and its save to a role without product entry permission', function () {
    seedProductEntryCatalog();

    config(['manpleasure-product-form.form' => 'new']);

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['catalog', 'catalog.products']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    get(route('admin.seller_workspace.add_product'))->assertUnauthorized();
    submitEntry(entryPayload())->assertUnauthorized();

    expect(ProductModel::query()->where('sku', 'MP-LUB-901')->exists())->toBeFalse();
});

it('labels product prices in the channel base currency without converting them when the base currency setting differs', function () {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry(entryPayload())->assertOk();

    $product = ProductModel::query()->where('sku', 'MP-LUB-901')->firstOrFail();

    config(['app.currency' => 'USD', 'manpleasure-product-form.form' => 'new']);

    $symbol = core()->getDefaultChannel()->base_currency->symbol;

    expect($symbol)->toBe('RM');

    get(route('admin.seller_workspace.add_product'))->assertOk()->assertSee('"currency":"RM"', false);

    $sale = app(ProductCurrency::class)->format(34.9);

    expect($sale)->toStartWith('RM')
        ->and(core()->formatBasePrice(34.9))->toStartWith('RM');

    get(route('admin.seller_workspace.products'))->assertOk()->assertSee($sale, false)->assertSee(app(ProductCurrency::class)->format(39.9), false)->assertDontSee('$34.90', false);
    getJson(route('admin.catalog.product_pricing.show', $product->id))->assertOk()->assertJsonPath('data.currency', 'RM');

    expect((float) $product->fresh()->price)->toBe(39.9)
        ->and((float) $product->fresh()->special_price)->toBe(34.9);
});

/**
 * A product with two options the MSP form could send, changed by the given rows and variations.
 */
function entryVariationPayload(array $variations, array $rows): array
{
    return entryPayload(['variation_data' => json_encode(['variations' => $variations, 'rows' => $rows])]);
}

it('refuses on the server every MSP form rule the browser also checks', function (Closure $payload, string $field) {
    seedProductEntryCatalog();

    $this->loginAsAdmin();

    submitEntry($payload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);

    expect(ProductModel::query()->where('sku', 'MP-LUB-901')->exists())->toBeFalse();
})->with([
    'no photo' => [fn () => entryPayload(['images' => ['files' => []]]), 'images.files'],
    'ten photos' => [fn () => entryPayload(['images' => ['files' => collect(range(0, 9))->mapWithKeys(fn ($i) => ['image_'.$i => UploadedFile::fake()->image($i.'.png', 50, 50)])->all()]]), 'images.files'],
    'a GIF photo' => [fn () => entryPayload(['images' => ['files' => ['image_0' => UploadedFile::fake()->create('photo.gif', 20, 'image/gif')]]]), 'images.files.image_0'],
    'a photo over 5 MB' => [fn () => entryPayload(['images' => ['files' => ['image_0' => UploadedFile::fake()->image('big.png', 50, 50)->size(5200)]]]), 'images.files.image_0'],
    'no name' => [fn () => entryPayload(['name' => '']), 'name'],
    'a name over 255' => [fn () => entryPayload(['name' => str_repeat('n', 256)]), 'name'],
    'no category' => [fn () => entryPayload(['category_id' => '']), 'category_id'],
    'no price' => [fn () => entryPayload(['price' => '']), 'price'],
    'a price of 0' => [fn () => entryPayload(['price' => '0']), 'price'],
    'no stock' => [fn () => entryPayload(['stock' => '']), 'stock'],
    'a negative stock' => [fn () => entryPayload(['stock' => '-1']), 'stock'],
    'no SKU' => [fn () => entryPayload(['sku' => '']), 'sku'],
    'a SKU with a double hyphen' => [fn () => entryPayload(['sku' => 'AB--C']), 'sku'],
    'a sale price not below the price' => [fn () => entryPayload(['special_price' => '39.90']), 'special_price'],
    'a sale that ends before it starts' => [fn () => entryPayload(['special_price_from' => '2027-02-10', 'special_price_to' => '2027-02-01']), 'special_price_to'],
    'a negative cost' => [fn () => entryPayload(['cost' => '-1']), 'cost'],
    'no packed weight' => [fn () => entryPayload(['weight' => '']), 'weight'],
    'a short description over 255' => [fn () => entryPayload(['short_description' => str_repeat('s', 256)]), 'short_description'],
    'three options' => [fn () => entryVariationPayload([['name' => 'Size', 'options' => [['label' => 'S']]], ['name' => 'Colour', 'options' => [['label' => 'Black']]], ['name' => 'Scent', 'options' => [['label' => 'None']]]], [['options' => [0, 0, 0], 'price' => '20', 'stock' => '1']]), 'variations'],
    'twenty-one values' => [fn () => entryVariationPayload([['name' => 'Size', 'options' => array_map(fn ($i) => ['label' => 'V'.$i], range(1, 21))]], array_map(fn ($i) => ['options' => [$i], 'price' => '20', 'stock' => '1'], range(0, 20))), 'variations.0.options'],
    'an option without a name' => [fn () => entryVariationPayload([['name' => '', 'options' => [['label' => 'S']]]], [['options' => [0], 'price' => '20', 'stock' => '1']]), 'variations.0.name'],
    'a value with an edge space' => [fn () => entryVariationPayload([['name' => 'Size', 'options' => [['label' => ' S']]]], [['options' => [0], 'price' => '20', 'stock' => '1']]), 'variations.0.options.0.label'],
    'a version price of 0' => [fn () => entryVariationPayload([['name' => 'Size', 'options' => [['label' => 'S']]]], [['options' => [0], 'price' => '0', 'stock' => '1']]), 'variation_rows.0.price'],
    'a version without stock' => [fn () => entryVariationPayload([['name' => 'Size', 'options' => [['label' => 'S']]]], [['options' => [0], 'price' => '20', 'stock' => '']]), 'variation_rows.0.stock'],
    'a version sale price not below its price' => [fn () => entryVariationPayload([['name' => 'Size', 'options' => [['label' => 'S']]]], [['options' => [0], 'price' => '20', 'special_price' => '20', 'stock' => '1']]), 'variation_rows.0.special_price'],
]);
