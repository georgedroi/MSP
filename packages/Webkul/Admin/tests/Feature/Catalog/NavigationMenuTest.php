<?php

use App\Repositories\NavigationMenuRepository;
use App\Support\NavigationMenu;
use Illuminate\Support\Str;
use Webkul\Category\Models\Category;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    config(['responsecache.enabled' => false]);
});

/**
 * Create a visible category under the default channel's root.
 */
function menuCategory(string $name, int $status = 1): Category
{
    return app(CategoryRepository::class)->create([
        'locale' => 'all',
        'name' => $name,
        'slug' => Str::slug($name),
        'parent_id' => core()->getDefaultChannel()->root_category_id,
        'position' => 1,
        'status' => $status,
        'display_mode' => 'products_only',
    ]);
}

/**
 * The menu text saved for the default channel.
 */
function savedMenu(): string
{
    return app(NavigationMenuRepository::class)->getMenuText(core()->getDefaultChannel()->code);
}

/**
 * The revision an apply must carry for the default channel's current menu.
 */
function menuRevision(): string
{
    return app(NavigationMenuRepository::class)->getRevision(core()->getDefaultChannel()->code);
}

it('shows the automatic menu as text before anything is saved', function () {
    $rings = menuCategory('Menu Rings');

    $this->loginAsAdmin();

    get(route('admin.catalog.categories.menu.index'))
        ->assertOk()
        ->assertSeeText(trans('manpleasure.menu-editor.status-automatic'))
        ->assertSee('Menu Rings #'.$rings->id, false)
        ->assertSee(trans('manpleasure.home').' | /', false);
});

it('previews a menu without saving it', function () {
    $rings = menuCategory('Menu Rings');

    $this->loginAsAdmin();

    post(route('admin.catalog.categories.menu.preview'), [
        'menu' => "Sale | /search?sale=1\nRings #{$rings->id}",
    ])
        ->assertOk()
        ->assertSeeText(trans('manpleasure.menu-editor.will-show', ['count' => 2]))
        ->assertSeeText(trans('manpleasure.menu-editor.row-link', ['label' => 'Sale', 'url' => '/search?sale=1']))
        ->assertSeeText(trans('manpleasure.menu-editor.apply'));

    expect(savedMenu())->toBe('');
});

it('applies a menu and the storefront header uses it instead of the automatic one', function () {
    $rings = menuCategory('Menu Rings');
    $lubes = menuCategory('Menu Lubes');

    $this->loginAsAdmin();

    post(route('admin.catalog.categories.menu.apply'), [
        'menu' => "  \nSale | /search?sale=1\nOur Rings   #{$rings->id}\nMenu Lubes (hidden) #{$lubes->id}\nGuide | https://example.com/guide",
        'revision' => menuRevision(),
    ])->assertRedirect(route('admin.catalog.categories.menu.index'));

    expect(savedMenu())->toBe("Sale | /search?sale=1\nOur Rings #{$rings->id}\nMenu Lubes (hidden) #{$lubes->id}\nGuide | https://example.com/guide");

    core()->getCurrentChannel()->theme = 'manpleasure';

    $items = app(NavigationMenu::class)->storefrontItems();

    expect($items)->toBe([
        ['type' => 'link', 'name' => 'Sale', 'url' => '/search?sale=1'],
        ['type' => 'category', 'name' => 'Our Rings', 'id' => $rings->id],
        ['type' => 'link', 'name' => 'Guide', 'url' => 'https://example.com/guide'],
    ]);

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toContain(":menu='".json_encode($items, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)."'")
        ->not->toContain('class="mp-navigation-home');
});

it('goes back to the automatic menu when the text is cleared', function () {
    $rings = menuCategory('Menu Rings');

    app(NavigationMenuRepository::class)->saveMenuText(core()->getDefaultChannel()->code, 'en', "Rings #{$rings->id}");

    $this->loginAsAdmin();

    post(route('admin.catalog.categories.menu.apply'), [
        'menu' => '',
        'revision' => menuRevision(),
    ])->assertRedirect(route('admin.catalog.categories.menu.index'));

    expect(savedMenu())->toBe('')
        ->and(app(NavigationMenu::class)->storefrontItems())->toBeNull();
});

it('refuses unsafe links, unknown categories and bad lines, and saves nothing', function () {
    $rings = menuCategory('Menu Rings');
    $text = "Bad | javascript:alert(1)\nTwice #{$rings->id}\nAgain #{$rings->id}\nGhost #999999\n  Indented | /x\nJust words\nOther | //evil.example";

    $this->loginAsAdmin();

    post(route('admin.catalog.categories.menu.apply'), [
        'menu' => $text,
        'revision' => menuRevision(),
    ])
        ->assertOk()
        ->assertSeeText(trans('manpleasure.menu-editor.error-url', ['line' => 1, 'url' => 'javascript:alert(1)']))
        ->assertSeeText(trans('manpleasure.menu-editor.error-twice', ['line' => 3, 'id' => $rings->id]))
        ->assertSeeText(trans('manpleasure.menu-editor.error-unknown', ['line' => 4, 'id' => 999999]))
        ->assertSeeText(trans('manpleasure.menu-editor.error-indent', ['line' => 5]))
        ->assertSeeText(trans('manpleasure.menu-editor.error-format', ['line' => 6]))
        ->assertSeeText(trans('manpleasure.menu-editor.error-url', ['line' => 7, 'url' => '//evil.example']))
        ->assertDontSeeText(trans('manpleasure.menu-editor.apply'));

    expect(savedMenu())->toBe('');
});

it('refuses to apply when the menu changed after the preview', function () {
    $rings = menuCategory('Menu Rings');
    $revision = menuRevision();

    app(NavigationMenuRepository::class)->saveMenuText(core()->getDefaultChannel()->code, 'en', 'Elsewhere | /');

    $this->loginAsAdmin();

    post(route('admin.catalog.categories.menu.apply'), [
        'menu' => "Rings #{$rings->id}",
        'revision' => $revision,
    ])
        ->assertOk()
        ->assertSeeText(trans('manpleasure.menu-editor.error-stale'));

    expect(savedMenu())->toBe('Elsewhere | /');
});

it('refuses an admin without the menu permission', function () {
    $role = Role::factory()->create([
        'permission_type' => 'custom',
        'permissions' => ['catalog', 'catalog.categories', 'catalog.categories.edit'],
    ]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    $response = post(route('admin.catalog.categories.menu.apply'), [
        'menu' => 'Sale | /sale',
        'revision' => menuRevision(),
    ]);

    expect($response->status())->toBeIn([401, 403])
        ->and(savedMenu())->toBe('');
});
