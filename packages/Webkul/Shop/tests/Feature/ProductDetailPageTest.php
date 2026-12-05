<?php

use App\Support\ProductPage;
use Webkul\Attribute\Models\Attribute;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Models\Product;
use Webkul\Product\Models\ProductReview;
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
        ->toContain('id="mp-pdp-reviews"')
        ->toContain('id="mp-pdp-details"')
        ->not->toContain('mp-pdp-service')
        ->not->toContain('href="#mp-pdp-service"');
});

it('puts videos first, shows thumbnails only for two or more items and previews a thumbnail on hover or click', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $html = productPageHtml($product);

    expect($html)
        ->toContain('return [...this.media.videos, ...this.media.images];')
        ->toContain('return this.items.length > 1;')
        ->toMatch('/class="mp-gallery-thumbnails[^"]*"\s*v-if="hasThumbnails"/')
        ->toContain('@mouseenter="preview(media, index)"')
        ->toContain('@click="change(media, index)"')
        ->toMatch('/:options="\[\s*\.\.\.media\.videos,\s*\.\.\.media\.images\s*\]"/')
        ->not->toContain('[...media.images, ...media.videos]');
});

it('opens the main photo in a closable popup window that can zoom, instead of the full screen viewer', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $html = productPageHtml($product);

    expect($html)
        ->toContain('id="v-mp-photo-viewer-template"')
        ->toMatch('/<v-mp-photo-viewer\s+ref="viewer"\s+:attachments="attachments"\s*>/')
        ->toContain('@click="openViewer(activeIndex)"')
        ->toContain('@click="onBackdropClick"')
        ->toContain('@wheel.prevent="onWheel"')
        ->toContain('maxScale: 5,')
        ->toContain(trans('manpleasure.photo-viewer.hint'))
        ->toContain('aria-label="'.trans('manpleasure.photo-viewer.zoom-in').'"')
        ->not->toContain('::initial-index="`media_${activeIndex}`"');
});

it('has no Specifications tile in the photo column', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $html = productPageHtml($product);

    expect($html)
        ->not->toContain('mp-gallery-specs-tile')
        ->not->toContain('mp-specs-card')
        ->not->toContain('showSpecs');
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

it('lists other products from the same category at the end of the page, and leaves the area out when there are none', function () {
    $category = app(CategoryRepository::class)->create([
        'locale' => 'all',
        'name' => 'Pleasure Rings',
        'slug' => 'pleasure-rings',
        'parent_id' => core()->getDefaultChannel()->root_category_id,
        'position' => 1,
        'status' => 1,
        'display_mode' => 'products_only',
    ]);

    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $product->categories()->attach($category->id);

    expect(productPageHtml($product))
        ->not->toContain('id="mp-pdp-related"')
        ->not->toContain('href="#mp-pdp-related"');

    $others = collect(range(1, 2))->map(function () use ($category) {
        $other = (new ProductFaker)->getSimpleProductFactory()->create();

        $other->categories()->attach($category->id);

        return $other->fresh();
    });

    $related = collect(app(ProductPage::class)->relatedProducts($product->fresh()));

    expect($related->pluck('id')->sort()->values()->all())->toBe($others->pluck('id')->sort()->values()->all());

    expect(productPageHtml($product))
        ->toContain('id="mp-pdp-related"')
        ->toContain('href="#mp-pdp-related"')
        ->toContain(trans('manpleasure.product-page.related-title'))
        ->toContain('v-for="product in relatedProducts"')
        ->toContain('relatedProducts: [');
});

it('has no Visit the store area', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    expect(productPageHtml($product))
        ->not->toContain('mp-pdp-store')
        ->not->toContain('Visit the store');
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

it('shows the default delivery line until the admin sets its own', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    expect(productPageHtml($product))
        ->toContain(e(trans('manpleasure.product-page.delivery-default')));

    productPageConfig([
        'delivery_note' => 'Plain box, sent from Ipoh',
        'dispatch_note' => 'Order by 3pm for same-day dispatch',
    ]);

    $html = productPageHtml($product);

    expect($html)
        ->toContain('<p v-pre>Plain box, sent from Ipoh</p>')
        ->toContain('Order by 3pm for same-day dispatch')
        ->not->toContain(e(trans('manpleasure.product-page.delivery-default')));
});

it('shows the Specifications section and tab only when the product has specifications', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    Attribute::query()->update(['is_visible_on_front' => 0]);

    expect(productPageHtml($product))
        ->not->toContain('id="mp-pdp-specs"')
        ->not->toContain('href="#mp-pdp-specs"')
        ->not->toContain('mp-specs-grid-full');

    $length = Attribute::query()->where('code', 'length')->firstOrFail();

    $length->forceFill(['is_visible_on_front' => 1])->save();

    app(ProductAttributeValueRepository::class)->updateOrCreate(
        ['product_id' => $product->id, 'attribute_id' => $length->id, 'channel' => null, 'locale' => null],
        ['text_value' => '12 cm'],
    );

    expect(productPageHtml($product))
        ->toContain('id="mp-pdp-specs"')
        ->toContain('href="#mp-pdp-specs"')
        ->toContain('<span v-pre>12 cm</span>');
});

it('shows two reviews at first with a button to show the rest when there are more than two', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $review = fn () => ProductReview::factory()->create([
        'product_id' => $product->id,
        'name' => 'Shopper',
        'rating' => 5,
        'status' => 'approved',
    ]);

    $review();
    $review();

    expect(productPageHtml($product))
        ->toContain(':class="{ \'is-collapsed\': ! reviewsExpanded }"')
        ->not->toContain('mp-pdp-reviews-toggle');

    $review();

    expect(productPageHtml($product))
        ->toContain('mp-pdp-reviews-toggle')
        ->toContain('@click="toggleReviews"')
        ->toContain(trans('manpleasure.product-page.show-all-reviews', ['count' => 3]))
        ->toContain(trans('manpleasure.product-page.show-fewer-reviews'));
});

it('keeps admin-written product page text out of Vue compilation', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    productPageConfig(['delivery_note' => 'Ships {{ 7*7 }} fast']);

    expect(productPageHtml($product))
        ->toContain('<p v-pre>Ships {{ 7*7 }} fast</p>');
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

it('works out the share of four and five star reviews', function () {
    $page = app(ProductPage::class);

    expect($page->recommendPercent([5 => 60, 4 => 25, 3 => 15, 2 => 0, 1 => 0]))->toBe(85)
        ->and($page->recommendPercent([5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]))->toBe(0);
});

it('renders configurable options as chips in the buy panel', function () {
    $product = (new ProductFaker)->getConfigurableProductFactory()->create();

    expect(productPageHtml($product))
        ->toContain('class="mp-pdp-options"')
        ->toContain('class="mp-pdp-chip"')
        ->toContain('optionImage(option)');
});
