<?php

use Illuminate\Support\Facades\Cache;
use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use MSP\AdminTheme\Support\StudioMenu;
use MSP\CategoryForm\Http\Controllers\CategoryFormController;
use Webkul\Admin\Http\Controllers\Catalog\CategoryController;
use Webkul\Attribute\Models\Attribute;
use Webkul\Category\Models\Category;
use Webkul\Faker\Helpers\Category as CategoryFaker;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;

/**
 * Switches the studio admin theme on for this test.
 */
function mspCategoryFormStudio(): void
{
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();

    Cache::forget('msp-admin-theme.orders-badge');
}

/**
 * The link keys shown in one studio menu item, in order.
 */
function mspCategoryFormMenuLinks(string $html, string $item): array
{
    $document = new DOMDocument;
    @$document->loadHTML($html);

    return collect(iterator_to_array((new DOMXPath($document))->query('//div[@id="msw-menu-'.$item.'"]/a')))
        ->map(fn (DOMElement $link) => trim($link->textContent))
        ->all();
}

it('serves the create and edit pages from the MSP category form and keeps saving on the original actions', function () {
    $routes = app('router')->getRoutes();

    expect($routes->getByName('admin.catalog.categories.create')->getActionName())->toBe(CategoryFormController::class.'@create')
        ->and($routes->getByName('admin.catalog.categories.edit')->getActionName())->toBe(CategoryFormController::class.'@edit')
        ->and($routes->getByName('admin.catalog.categories.store')->getActionName())->toBe(CategoryController::class.'@store')
        ->and($routes->getByName('admin.catalog.categories.update')->getActionName())->toBe(CategoryController::class.'@update');
});

it('shows the MSP category form on the create page and the original form with classic=1', function () {
    $this->loginAsAdmin();

    get(route('admin.catalog.categories.create'))
        ->assertOk()
        ->assertSee('v-msp-category-form', false)
        ->assertSeeText(trans('msp-category-form::app.form.where-title'))
        ->assertSeeText(trans('msp-category-form::app.form.save-new'));

    get(route('admin.catalog.categories.create', ['classic' => 1]))
        ->assertOk()
        ->assertDontSee('v-msp-category-form', false);
});

it('shows the MSP category form on the edit page with the saved name', function () {
    $category = (new CategoryFaker)->factory()->create();

    $this->loginAsAdmin();

    get(route('admin.catalog.categories.edit', $category->id))
        ->assertOk()
        ->assertSee('v-msp-category-form', false)
        ->assertSee($category->name)
        ->assertSeeText(trans('msp-category-form::app.form.add-sub'));
});

it('has no shop filter step and still sends the price filter, also for a category saved without one', function () {
    $priceId = Attribute::query()->where('code', 'price')->value('id');

    $category = (new CategoryFaker)->factory()->create();

    $category->filterableAttributes()->sync([]);

    $this->loginAsAdmin();

    get(route('admin.catalog.categories.create'))
        ->assertOk()
        ->assertDontSee('mspc-filters', false)
        ->assertSee('name="attributes[]"', false)
        ->assertSee('"attributes":['.$priceId.']', false);

    get(route('admin.catalog.categories.edit', $category->id))
        ->assertOk()
        ->assertDontSee('mspc-filters', false)
        ->assertSee('"attributes":['.$priceId.']', false);
});

it('tells whether a web address is free or already used', function () {
    $category = (new CategoryFaker)->factory()->create();

    $this->loginAsAdmin();

    getJson(route('admin.catalog.categories.create', ['check_slug' => $category->slug]))->assertOk()->assertJson(['ok' => false]);

    getJson(route('admin.catalog.categories.create', ['check_slug' => 'msp-free-address-'.uniqid()]))->assertOk()->assertJson(['ok' => true]);

    getJson(route('admin.catalog.categories.edit', [$category->id, 'check_slug' => $category->slug]))->assertOk()->assertJson(['ok' => true]);
});

it('saves a sub-category posted the way the form posts it, under its parent', function () {
    $parent = (new CategoryFaker)->factory()->create();
    $filter = Attribute::query()->where('is_filterable', 1)->value('id');

    $this->loginAsAdmin();

    post(route('admin.catalog.categories.store'), [
        'locale' => 'all',
        'parent_id' => $parent->id,
        'name' => 'Test Sub',
        'slug' => 'msp-test-sub-'.uniqid(),
        'display_mode' => 'products_only',
        'attributes' => [$filter],
        'position' => 1,
        'status' => 1,
    ])->assertRedirect(route('admin.catalog.categories.index'));

    $saved = Category::query()->whereTranslation('name', 'Test Sub')->firstOrFail();

    expect($saved->parent_id)->toBe($parent->id)
        ->and($saved->display_mode)->toBe('products_only');
});

it('puts Categories after Add product in the studio Products menu and opens the category list with it', function () {
    mspCategoryFormStudio();
    $this->loginAsAdmin();

    $links = mspCategoryFormMenuLinks(get(route('admin.seller_workspace.overview'))->assertOk()->getContent(), 'products');

    expect(array_slice($links, 0, 4))->toBe([
        trans('msp-admin-theme::app.menu.links.all-products'),
        trans('msp-admin-theme::app.menu.links.add-product'),
        trans('msp-category-form::app.menu.set-up-category'),
        trans('msp-admin-theme::app.menu.links.tags'),
    ]);

    $html = get(route('admin.catalog.categories.index'))->assertOk()->getContent();

    expect(app(StudioMenu::class)->activeItem('admin.catalog.categories.create'))->toBe('products')
        ->and(app(StudioMenu::class)->activeItem('admin.catalog.categories.edit'))->toBe('products')
        ->and($html)->toMatch('#href="'.preg_quote(route('admin.catalog.categories.index'), '#').'" class="is-active"\s+aria-current="page"#');
});

it('shows Categories only to a role that may see categories', function () {
    mspCategoryFormStudio();

    $products = ['catalog', 'catalog.products', 'catalog.products.workspace', 'catalog.product_entry', 'sales', 'sales.workspace'];
    $worker = Role::factory()->create(['name' => 'Basic worker test', 'permission_type' => 'custom', 'permissions' => $products]);
    $manager = Role::factory()->create(['name' => 'Category manager test', 'permission_type' => 'custom', 'permissions' => [...$products, 'catalog.categories']]);
    $label = trans('msp-category-form::app.menu.set-up-category');

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $worker->id]));

    expect(mspCategoryFormMenuLinks(get(route('admin.seller_workspace.overview'))->assertOk()->getContent(), 'products'))->not->toContain($label);

    get(route('admin.catalog.categories.index'))->assertUnauthorized();

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $manager->id]));

    expect(mspCategoryFormMenuLinks(get(route('admin.seller_workspace.overview'))->assertOk()->getContent(), 'products'))->toContain($label);
});
