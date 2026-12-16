<?php

use Database\Seeders\ManPleasureAttributeSeeder;
use Database\Seeders\ManPleasureCategorySeeder;
use Database\Seeders\ManPleasureFamilySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Product\Models\Product as ProductModel;

use function Pest\Laravel\get;

beforeEach(function () {
    Storage::fake();

    app(ManPleasureAttributeSeeder::class)->run();
    app(ManPleasureCategorySeeder::class)->run();
    app(ManPleasureFamilySeeder::class)->run();

    config(['manpleasure-product-form.form' => 'new']);
});

/**
 * Switches the studio admin theme on for this test.
 */
function mspFormStudio(): void
{
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();
}

/**
 * Saves a shown lubricant through the product entry route and returns it.
 */
function mspFormProduct(): ProductModel
{
    $option = fn (string $code, string $label) => (int) DB::table('attribute_options')
        ->join('attributes', 'attributes.id', '=', 'attribute_options.attribute_id')
        ->where('attributes.code', $code)
        ->where('attribute_options.admin_name', $label)
        ->value('attribute_options.id');

    test()->post(route('admin.catalog.product_entry.store'), [
        'category_id' => app(CategoryRepository::class)->findBySlugOrFail('water-based-lubricants')->id,
        'mp_product_type' => $option('mp_product_type', 'Lubricant'),
        'name' => 'Studio Copy Source Lube',
        'sku' => 'MSP-COPY-1',
        'url_key' => 'studio-copy-source-lube',
        'price' => '39.90',
        'cost' => '18.00',
        'stock' => '40',
        'weight' => '0.14',
        'short_description' => 'A smooth water-based lubricant.',
        'description' => '<p>Compatible with latex condoms and silicone toys. Easy to rinse off.</p>',
        'status' => '1',
        'mp_volume_ml' => '100',
        'mp_lubricant_base' => $option('mp_lubricant_base', 'Water-Based'),
        'mp_condom_compatible' => '1',
        'images' => ['files' => ['image_0' => UploadedFile::fake()->image('main.png', 400, 400)]],
    ], ['Accept' => 'application/json'])->assertJsonMissingValidationErrors()->assertOk();

    return ProductModel::query()->where('sku', 'MSP-COPY-1')->firstOrFail();
}

it('leaves the MSP product form without the studio additions while the studio theme is off', function () {
    $this->loginAsAdmin();

    $product = mspFormProduct();

    expect(get(route('admin.seller_workspace.add_product'))->assertOk()->getContent())
        ->toContain('data-msw-form="new"')
        ->not->toContain('data-msp-form-extras')
        ->not->toContain('data-msw-save-next="')
        ->not->toContain('data-msp-google');

    expect(get(route('admin.seller_workspace.add_product', ['copy' => $product->id]))->getContent())->toContain('"copy":{"id":null');
});

it('starts a new product from a copy with only the shared fields filled in', function () {
    mspFormStudio();
    $this->loginAsAdmin();

    $product = mspFormProduct();

    $blank = get(route('admin.seller_workspace.add_product'))->assertOk()->getContent();

    expect($blank)->toContain('data-msp-form-extras="add"')
        ->toContain('<option value="'.$product->id.'"')
        ->toContain('"copy":null')
        ->toContain('data-msw-save-next="'.route('admin.seller_workspace.add_product').'"');

    $html = get(route('admin.seller_workspace.add_product', ['copy' => $product->id]))->assertOk()->getContent();

    preg_match('/<script type="application\/json" id="msw-entry">(.*?)<\/script>/s', $html, $match);

    $copy = json_decode($match[1], true)['copy'];

    expect($copy['category_id'])->toBe(app(CategoryRepository::class)->findBySlugOrFail('water-based-lubricants')->id)
        ->and($copy['weight'])->toBe('0.14')
        ->and($copy['description'])->toBe('<p>Compatible with latex condoms and silicone toys. Easy to rinse off.</p>')
        ->and($copy['values']['mp_volume_ml'])->toBe('100')
        ->and([$copy['id'], $copy['name'], $copy['sku'], $copy['url_key'], $copy['price'], $copy['cost'], $copy['stock'], $copy['images']])->toBe([null, '', '', '', '', '', '', []])
        ->and($html)->toContain('Started from Studio Copy Source Lube');

    get(route('admin.seller_workspace.add_product', ['copy' => 999999]))->assertOk()->assertSee('"copy":null', false);
    get(route('admin.seller_workspace.add_product', ['copy' => 'abc']))->assertRedirect();
});

it('gives a saved product its store link, duplicate link, last save time and Google preview', function () {
    mspFormStudio();
    $this->loginAsAdmin();

    $product = mspFormProduct();

    $html = get(route('admin.seller_workspace.edit_product', $product->id))->assertOk()->getContent();

    expect($html)->toContain('data-msp-form-extras="edit"')
        ->toContain('href="'.route('shop.product_or_category.index', 'studio-copy-source-lube').'"')
        ->toContain('href="'.route('admin.seller_workspace.add_product', ['copy' => $product->id]).'"')
        ->toContain('Last saved ')
        ->toContain('data-msp-google data-slug="studio-copy-source-lube"')
        ->toContain('"copy":null')
        ->not->toContain('data-msw-save-next="');
});

it('shows the photo size inside the Add photos box, under the drop hint', function () {
    mspFormStudio();
    $this->loginAsAdmin();

    $document = new DOMDocument;
    @$document->loadHTML(get(route('admin.seller_workspace.add_product'))->assertOk()->getContent());
    $xpath = new DOMXPath($document);

    $lines = collect(iterator_to_array($xpath->query('//label[@id="msw-images-add"]//small')))->map(fn (DOMElement $small) => trim($small->textContent))->all();

    expect($lines)->toBe([
        trans('admin::seller-workspace.form.photos-add-hint'),
        '1200 × 1500 px, 4:5, 1 MB',
    ]);
});

it('shows each uploaded photo whole in a 4:5 thumbnail, level with the Add photos box', function () {
    mspFormStudio();
    $this->loginAsAdmin();

    $html = get(route('admin.seller_workspace.add_product'))->assertOk()->getContent();

    expect($html)->toMatch('/\.msw-pf-photo-img \{[^}]*width: 112px; height: 140px; aspect-ratio: 4 \/ 5;[^}]*object-fit: contain;/')
        ->and($html)->toMatch('/\.msw-pf-drop \{[^}]*height: 140px;/')
        ->and($html)->not->toMatch('/\.msw-pf-photo-img \{[^}]*object-fit: cover;/');
});
