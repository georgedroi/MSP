<?php

use App\Support\ProductPage;
use Webkul\Attribute\Models\Attribute;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Models\Product;
use Webkul\Product\Repositories\ProductAttributeValueRepository;

use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';
});

/**
 * Save values in the admin configuration's Product page group for the current channel.
 */
function productPageConfig(array $values): void
{
    app(CoreConfigRepository::class)->create([
        'channel' => core()->getCurrentChannelCode(),
        'locale' => app()->getLocale(),
        'general' => ['content' => ['manpleasure_product' => $values]],
    ]);
}

/**
 * The product page HTML for a product.
 */
function productPageHtml(Product $product): string
{
    return get(route('shop.product_or_category.index', $product->fresh()->url_key))->assertOk()->getContent();
}

it('lays the product page out as a gallery, a buy panel and the section tabs', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $html = productPageHtml($product);

    expect($html)
        ->toContain('class="mp-pdp-layout"')
        ->toContain('class="mp-pdp-card mp-pdp-media"')
        ->toContain('class="mp-pdp-card mp-pdp-panel"')
        ->toContain('class="mp-pdp-buybar mp-detail-purchase"')
        ->toContain('class="mp-gallery-specs-tile"')
        ->toContain('id="mp-pdp-reviews"')
        ->toContain('id="mp-pdp-details"')
        ->toContain('id="mp-pdp-specs"')
        ->toContain('id="mp-pdp-service"')
        ->toContain(trans('manpleasure.product-page.tab-service'));
});

it('leaves the Collection and Services rows out of the buy panel', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $category = app(CategoryRepository::class)->create([
        'locale' => 'all',
        'name' => 'Pleasure Rings',
        'slug' => 'pleasure-rings',
        'parent_id' => core()->getDefaultChannel()->root_category_id,
        'position' => 1,
        'status' => 1,
        'display_mode' => 'products_only',
    ]);

    $product->categories()->attach($category->id);

    $html = productPageHtml($product);

    expect($html)
        ->toContain('class="mp-pdp-card mp-pdp-panel"')
        ->not->toContain('<span class="mp-pdp-row-label">Collection</span>')
        ->not->toContain('<span class="mp-pdp-row-label">Services</span>')
        ->not->toContain('mp-pdp-services')
        ->not->toContain('mp-pdp-row-value mp-pdp-chips');
});

it('shows a cart icon beside Buy now when the admin turns Buy now on, and a full Add to cart button otherwise', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    expect(productPageHtml($product))
        ->toContain('class="mp-pdp-buy"')
        ->not->toContain('class="mp-pdp-cart-icon"');

    app(CoreConfigRepository::class)->create([
        'channel' => core()->getCurrentChannelCode(),
        'locale' => app()->getLocale(),
        'catalog' => ['products' => ['storefront' => ['buy_now_button_display' => 1]]],
    ]);

    expect(productPageHtml($product))
        ->toContain('class="mp-pdp-cart-icon"')
        ->toContain(trans('manpleasure.product-page.buy-now'));
});

it('hides the Recommended section and tab when the product has no related or up-sell products', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    expect(productPageHtml($product))
        ->not->toContain('id="mp-pdp-recommended"')
        ->not->toContain('href="#mp-pdp-recommended"');

    $related = (new ProductFaker)->getSimpleProductFactory()->create();

    $product->related_products()->attach($related->id);

    expect(productPageHtml($product))
        ->toContain('id="mp-pdp-recommended"')
        ->toContain('href="#mp-pdp-recommended"');
});

it('shows the default delivery and returns text until the admin sets its own', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    expect(productPageHtml($product))
        ->toContain(e(trans('manpleasure.product-page.delivery-default')))
        ->toContain(e(trans('manpleasure.product-page.after-sales-hygiene')));

    productPageConfig([
        'delivery_note' => 'Plain box, sent from Ipoh',
        'dispatch_note' => 'Order by 3pm for same-day dispatch',
        'after_sales' => "First returns paragraph\n\n  Second returns paragraph  ",
    ]);

    $html = productPageHtml($product);

    expect($html)
        ->toContain('<p v-pre>Plain box, sent from Ipoh</p>')
        ->toContain('Order by 3pm for same-day dispatch')
        ->toContain('<p v-pre>First returns paragraph</p>')
        ->toContain('<p v-pre>Second returns paragraph</p>')
        ->not->toContain(e(trans('manpleasure.product-page.delivery-default')))
        ->not->toContain(e(trans('manpleasure.product-page.after-sales-hygiene')));
});

it('keeps admin-written product page text out of Vue compilation', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    productPageConfig(['delivery_note' => 'Ships {{ 7*7 }} fast', 'after_sales' => 'Line {{ 6*6 }}']);

    expect(productPageHtml($product))
        ->toContain('<p v-pre>Ships {{ 7*7 }} fast</p>')
        ->toContain('<p v-pre>Line {{ 6*6 }}</p>');
});

it('badges a new and featured product beside its name', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    foreach (['new', 'featured'] as $code) {
        $attribute = Attribute::query()->where('code', $code)->firstOrFail();

        app(ProductAttributeValueRepository::class)->updateOrCreate(
            ['product_id' => $product->id, 'attribute_id' => $attribute->id, 'channel' => $attribute->value_per_channel ? core()->getCurrentChannelCode() : null, 'locale' => $attribute->value_per_locale ? app()->getLocale() : null],
            ['boolean_value' => 1],
        );
    }

    expect(collect(app(ProductPage::class)->badges($product->fresh()))->pluck('key')->all())->toBe(['new', 'featured'])
        ->and(productPageHtml($product))
        ->toContain('mp-pdp-badge mp-pdp-badge-new')
        ->toContain('mp-pdp-badge mp-pdp-badge-featured');
});

it('works out the share of four and five star reviews and the specification highlights', function () {
    $page = app(ProductPage::class);

    expect($page->recommendPercent([5 => 60, 4 => 25, 3 => 15, 2 => 0, 1 => 0]))->toBe(85)
        ->and($page->recommendPercent([5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]))->toBe(0)
        ->and($page->highlights([
            ['label' => 'Material', 'value' => 'Silicone', 'type' => 'text'],
            ['label' => 'Manual', 'value' => 'manual.pdf', 'type' => 'file'],
            ['label' => 'Empty', 'value' => '  ', 'type' => 'text'],
            ['label' => 'Length', 'value' => '12 cm', 'type' => 'text'],
            ['label' => 'Width', 'value' => '3 cm', 'type' => 'text'],
            ['label' => 'Weight', 'value' => '80 g', 'type' => 'text'],
        ]))->toBe([
            ['label' => 'Material', 'value' => 'Silicone'],
            ['label' => 'Length', 'value' => '12 cm'],
            ['label' => 'Width', 'value' => '3 cm'],
        ]);
});

it('renders configurable options as chips in the buy panel', function () {
    $product = (new ProductFaker)->getConfigurableProductFactory()->create();

    expect(productPageHtml($product))
        ->toContain('class="mp-pdp-options"')
        ->toContain('class="mp-pdp-chip"')
        ->toContain('optionImage(option)');
});
