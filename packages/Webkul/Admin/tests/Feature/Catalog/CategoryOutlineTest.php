<?php

use Illuminate\Support\Str;
use Webkul\Category\Models\Category;
use Webkul\Category\Repositories\CategoryOutlineRepository;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Create a category under a parent with the same name in every locale.
 */
function outlineCategory(string $name, int $parentId, int $position = 1, int $status = 1): Category
{
    return app(CategoryRepository::class)->create([
        'locale' => 'all',
        'name' => $name,
        'slug' => Str::slug($name),
        'parent_id' => $parentId,
        'position' => $position,
        'status' => $status,
        'display_mode' => 'products_and_description',
    ]);
}

/**
 * The root category of the default channel.
 */
function outlineRoot(): int
{
    return (int) core()->getDefaultChannel()->root_category_id;
}

/**
 * The revision the given text would be applied against.
 */
function outlineRevision(string $text): string
{
    return app(CategoryOutlineRepository::class)->review(outlineRoot(), $text, core()->getDefaultLocaleCodeFromDefaultChannel())['revision'];
}

/**
 * The saved outline text of the default channel's tree.
 */
function savedOutline(): string
{
    return app(CategoryOutlineRepository::class)->snapshot(outlineRoot(), core()->getDefaultLocaleCodeFromDefaultChannel())['outline'];
}

it('shows the saved categories as text with their numbers', function () {
    $rings = outlineCategory('Outline Rings', outlineRoot());
    $sub = outlineCategory('Outline Cock Rings', $rings->id);
    $old = outlineCategory('Outline Old', outlineRoot(), 2, 0);

    $this->loginAsAdmin();

    get(route('admin.catalog.categories.index', ['view' => 'text']))
        ->assertOk()
        ->assertSeeText(trans('admin::category-tree.outline-title'))
        ->assertSee('Outline Rings #'.$rings->id, false)
        ->assertSee('  Outline Cock Rings #'.$sub->id, false)
        ->assertSee('Outline Old (hidden) #'.$old->id, false);
});

it('previews a new sub-category without saving anything', function () {
    $rings = outlineCategory('Outline Rings', outlineRoot());
    $count = Category::query()->count();

    $this->loginAsAdmin();

    post(route('admin.catalog.categories.outline.preview', ['view' => 'text']), [
        'outline' => savedOutline()."\n  Vibrating Rings",
    ])
        ->assertOk()
        ->assertSeeText(trans('admin::category-tree.outline-add', ['name' => 'Vibrating Rings', 'parent' => 'Outline Rings']))
        ->assertSeeText(trans('admin::category-tree.outline-apply'));

    expect(Category::query()->count())->toBe($count);
});

it('applies adds, renames, moves, reorders and hides from the text', function () {
    $a = outlineCategory('Outline A', outlineRoot(), 1);
    $a1 = outlineCategory('Outline A1', $a->id, 1);
    $a2 = outlineCategory('Outline A2', $a->id, 2);
    $b = outlineCategory('Outline B', outlineRoot(), 2);
    $b1 = outlineCategory('Outline B1', $b->id, 1);
    $c = outlineCategory('Outline C', outlineRoot(), 3);

    $others = collect(explode("\n", savedOutline()))
        ->reject(fn ($line) => str_contains($line, 'Outline '))
        ->implode("\n");

    $text = trim($others."\n".implode("\n", [
        "Outline B #{$b->id}",
        "  Outline B1 Renamed #{$b1->id}",
        "  Outline A2 #{$a2->id}",
        "Outline A #{$a->id}",
        '  Outline New Sub',
        "  Outline A1 (hidden) #{$a1->id}",
    ]));

    $this->loginAsAdmin();

    post(route('admin.catalog.categories.outline.apply', ['view' => 'text']), [
        'outline' => $text,
        'revision' => outlineRevision($text),
    ])->assertRedirect(route('admin.catalog.categories.index', ['view' => 'text']));

    $new = Category::query()->whereTranslation('slug', 'outline-new-sub')->firstOrFail();

    expect((int) $new->parent_id)->toBe($a->id)
        ->and((int) $new->position)->toBe(1)
        ->and((int) $new->status)->toBe(1)
        ->and($new->display_mode)->toBe('products_only')
        ->and($new->translations->pluck('name')->unique()->all())->toBe(['Outline New Sub'])
        ->and($new->translations->count())->toBe(core()->getAllLocales()->count())
        ->and((int) $a2->fresh()->parent_id)->toBe($b->id)
        ->and((int) $a2->fresh()->position)->toBe(2)
        ->and($b1->fresh()->translations->pluck('name')->unique()->all())->toBe(['Outline B1 Renamed'])
        ->and($b1->fresh()->translations->pluck('slug')->unique()->all())->toBe(['outline-b1'])
        ->and((int) $a1->fresh()->status)->toBe(0)
        ->and((int) $a1->fresh()->position)->toBe(2)
        ->and((int) $c->fresh()->status)->toBe(0)
        ->and((int) $b->fresh()->position)->toBeLessThan((int) $a->fresh()->position)
        ->and(Category::isBroken())->toBeFalse();
});

it('refuses to apply when categories changed after the preview', function () {
    $rings = outlineCategory('Outline Rings', outlineRoot());
    $text = savedOutline()."\n  Vibrating Rings";
    $revision = outlineRevision($text);
    $count = Category::query()->count();

    $rings->translations->each(fn ($translation) => $translation->forceFill(['name' => 'Changed Elsewhere'])->save());

    $this->loginAsAdmin();

    post(route('admin.catalog.categories.outline.apply', ['view' => 'text']), [
        'outline' => $text,
        'revision' => $revision,
    ])
        ->assertOk()
        ->assertSeeText(trans('admin::category-tree.outline-error-stale'));

    expect(Category::query()->count())->toBe($count);
});

it('refuses text with bad lines and changes nothing', function () {
    $rings = outlineCategory('Outline Rings', outlineRoot());
    $text = savedOutline()."\n   Odd Indent\nOutline Rings\nGhost #999999";
    $count = Category::query()->count();

    $this->loginAsAdmin();

    post(route('admin.catalog.categories.outline.apply', ['view' => 'text']), [
        'outline' => $text,
        'revision' => outlineRevision($text),
    ])
        ->assertOk()
        ->assertSeeText(trans('admin::category-tree.outline-error-indent', ['line' => substr_count($text, "\n") - 1]))
        ->assertSeeText(trans('admin::category-tree.outline-error-exists', ['line' => substr_count($text, "\n"), 'name' => 'Outline Rings', 'id' => $rings->id]))
        ->assertSeeText(trans('admin::category-tree.outline-error-unknown', ['line' => substr_count($text, "\n") + 1, 'id' => 999999]))
        ->assertDontSeeText(trans('admin::category-tree.outline-apply'));

    expect(Category::query()->count())->toBe($count);
});

it('refuses an admin who cannot edit categories', function () {
    outlineCategory('Outline Rings', outlineRoot());
    $text = savedOutline()."\n  Vibrating Rings";
    $count = Category::query()->count();

    $role = Role::factory()->create([
        'permission_type' => 'custom',
        'permissions' => ['catalog', 'catalog.categories'],
    ]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    $response = post(route('admin.catalog.categories.outline.apply', ['view' => 'text']), [
        'outline' => $text,
        'revision' => outlineRevision($text),
    ]);

    expect($response->status())->toBeIn([401, 403])
        ->and(Category::query()->count())->toBe($count);
});
