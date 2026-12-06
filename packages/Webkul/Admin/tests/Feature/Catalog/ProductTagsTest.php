<?php

use App\Repositories\ProductTagRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

beforeEach(function () {
    config(['responsecache.enabled' => false]);
});

it('lists the four built-in tags with the page each picks and how many products carry it', function () {
    $this->loginAsAdmin();

    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $tags = app(ProductTagRepository::class);
    $hot = $tags->findOneByField('code', 'hot');
    $hot->products()->detach();
    $tags->syncProduct($product->id, [$hot->id]);

    $html = get(route('admin.seller_workspace.tags'))
        ->assertOk()
        ->assertSeeText(trans('admin::seller-workspace.titles.tags'))
        ->assertSeeText(trans('admin::seller-workspace.tags.intro'))
        ->assertSeeText(trans('manpleasure.market.hot-title'))
        ->assertSee('href="'.route('admin.seller_workspace.tags').'"', false)
        ->getContent();

    foreach (['New arrivals', 'Featured picks', 'On sale', 'Hot products'] as $name) {
        expect($html)->toContain('value="'.$name.'"');
    }

    expect($tags->listed()->pluck('code')->take(4)->all())->toBe(['new_arrivals', 'featured', 'on_sale', 'hot'])
        ->and($tags->listed()->firstWhere('code', 'hot')->products_count)->toBe(1);
});

it('adds a tag and refuses an empty or taken name', function () {
    $this->loginAsAdmin();

    post(route('admin.seller_workspace.tags.store'), ['name' => 'Supplier batch Q7'])
        ->assertRedirect(route('admin.seller_workspace.tags'))
        ->assertSessionHas('tag-status', trans('admin::seller-workspace.tags.created'));

    expect(app(ProductTagRepository::class)->findOneByField('name', 'Supplier batch Q7')->code)->toBeNull();

    post(route('admin.seller_workspace.tags.store'), ['name' => 'Supplier batch Q7'])->assertSessionHasErrorsIn('tagCreate', 'name');
    post(route('admin.seller_workspace.tags.store'), ['name' => 'On sale'])->assertSessionHasErrorsIn('tagCreate', 'name');
    post(route('admin.seller_workspace.tags.store'), ['name' => ''])->assertSessionHasErrorsIn('tagCreate', 'name');
    post(route('admin.seller_workspace.tags.store'), ['name' => str_repeat('a', 61)])->assertSessionHasErrorsIn('tagCreate', 'name');

    expect(app(ProductTagRepository::class)->findWhere(['name' => 'Supplier batch Q7'])->count())->toBe(1);
});

it('renames a built-in tag and keeps the page it picks', function () {
    $this->loginAsAdmin();

    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $tags = app(ProductTagRepository::class);
    $hot = $tags->findOneByField('code', 'hot');
    $hot->products()->detach();
    $tags->syncProduct($product->id, [$hot->id]);

    put(route('admin.seller_workspace.tags.update', $hot->id), ['name' => 'Best sellers'])
        ->assertRedirect(route('admin.seller_workspace.tags'))
        ->assertSessionHas('tag-status', trans('admin::seller-workspace.tags.renamed'));

    expect($hot->fresh()->name)->toBe('Best sellers')
        ->and($hot->fresh()->code)->toBe('hot');

    put(route('admin.seller_workspace.tags.update', $hot->id), ['name' => 'On sale'])->assertSessionHasErrorsIn('tagUpdate'.$hot->id, 'name');

    expect($tags->collectionProductIds(['best_sellers' => 1]))->toBe([$product->id]);
});

it('deletes a tag the owner added and takes it off its products, but keeps a built-in tag', function () {
    $this->loginAsAdmin();

    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $tags = app(ProductTagRepository::class);
    $custom = $tags->create(['name' => 'Supplier batch Q7']);
    $onSale = $tags->findOneByField('code', 'on_sale');
    $tags->syncProduct($product->id, [$custom->id, $onSale->id]);

    delete(route('admin.seller_workspace.tags.delete', $custom->id))
        ->assertRedirect(route('admin.seller_workspace.tags'))
        ->assertSessionHas('tag-status', trans('admin::seller-workspace.tags.deleted'));

    expect($tags->find($custom->id))->toBeNull()
        ->and($tags->productTagIds($product->id))->toBe([$onSale->id]);

    delete(route('admin.seller_workspace.tags.delete', $onSale->id))
        ->assertRedirect(route('admin.seller_workspace.tags'))
        ->assertSessionHas('tag-error', trans('admin::seller-workspace.tags.built-in-delete'));

    expect($tags->find($onSale->id))->not->toBeNull()
        ->and($tags->productTagIds($product->id))->toBe([$onSale->id]);
});

it('refuses every tag action to an admin without the Product tags permission', function () {
    $tags = app(ProductTagRepository::class);
    $custom = $tags->create(['name' => 'Supplier batch Q7']);

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['catalog', 'catalog.products', 'catalog.products.workspace']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    get(route('admin.seller_workspace.tags'))->assertUnauthorized();
    post(route('admin.seller_workspace.tags.store'), ['name' => 'Another tag'])->assertUnauthorized();
    put(route('admin.seller_workspace.tags.update', $custom->id), ['name' => 'Renamed'])->assertUnauthorized();
    delete(route('admin.seller_workspace.tags.delete', $custom->id))->assertUnauthorized();

    expect($tags->find($custom->id)->name)->toBe('Supplier batch Q7')
        ->and($tags->findOneByField('name', 'Another tag'))->toBeNull();
});

it('never shows a tag to customers', function () {
    core()->getCurrentChannel()->theme = 'manpleasure';

    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $tags = app(ProductTagRepository::class);
    $custom = $tags->create(['name' => 'Supplier batch Q7']);
    $hot = $tags->findOneByField('code', 'hot');
    $tags->update(['name' => 'Internal hot list Z9'], $hot->id);
    $tags->syncProduct($product->id, [$custom->id, $hot->id]);

    get(route('shop.product_or_category.index', $product->url_key))
        ->assertOk()
        ->assertDontSee('Supplier batch Q7')
        ->assertDontSee('Internal hot list Z9');

    get(route('shop.search.index', ['best_sellers' => 1]))
        ->assertOk()
        ->assertDontSee('Supplier batch Q7')
        ->assertDontSee('Internal hot list Z9');

    $json = getJson(route('shop.api.products.index', ['best_sellers' => 1]))->assertOk()->getContent();

    expect($json)->toContain('"id":'.$product->id)
        ->not->toContain('Supplier batch Q7')
        ->not->toContain('Internal hot list Z9');
});
