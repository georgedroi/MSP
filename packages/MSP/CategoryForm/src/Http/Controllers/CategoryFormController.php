<?php

namespace MSP\CategoryForm\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Webkul\Admin\Http\Controllers\Catalog\CategoryController;
use Webkul\Admin\Validations\ProductCategoryUniqueSlug;
use Webkul\Category\Models\Category;
use Webkul\Core\Rules\Slug;

/**
 * Shows the MSP category form. Saving still goes to the original store / update
 * actions, so the same validation and events run.
 */
class CategoryFormController extends CategoryController
{
    /**
     * Show the MSP form for a new category, or the original form when asked for.
     */
    public function create()
    {
        if (request()->has('check_slug')) {
            return $this->checkSlug(null);
        }

        if ($this->useClassic()) {
            return parent::create();
        }

        return view('msp-category-form::form', $this->formData(null));
    }

    /**
     * Show the MSP form for an existing category, or the original form when asked for.
     */
    public function edit(int $id)
    {
        if (request()->has('check_slug')) {
            return $this->checkSlug($id);
        }

        if ($this->useClassic()) {
            return parent::edit($id);
        }

        $category = $this->categoryRepository->findOrFail($id);

        return view('msp-category-form::form', $this->formData($category));
    }

    /**
     * Check whether a web address can be used, for the live check on the form; asked through the form's own page
     * address, so it needs the same permission as the page.
     */
    protected function checkSlug(?int $id): JsonResponse
    {
        $slug = (string) request('check_slug');

        $validator = Validator::make(
            ['slug' => $slug],
            ['slug' => ['required', 'max:255', new Slug, new ProductCategoryUniqueSlug('category_translations', $id)]]
        );

        return new JsonResponse([
            'ok' => ! $validator->fails(),
            'message' => $validator->errors()->first('slug'),
        ]);
    }

    /**
     * Whether the original form should be shown: switched off in config, or asked for with ?classic=1.
     */
    protected function useClassic(): bool
    {
        return ! config('msp-category-form.enabled') || request()->boolean('classic');
    }

    /**
     * Everything the form needs: the category tree, web addresses in use, shop filters and the current values,
     * taken from old input after a failed save, else the saved category, else the defaults.
     */
    protected function formData(?Category $category): array
    {
        $isEdit = (bool) $category;

        $locale = $isEdit ? core()->getRequestedLocale() : null;

        $localeCode = $locale?->code ?? app()->getLocale();

        $fallback = config('app.fallback_locale');

        $channel = core()->getRequestedChannel() ?? core()->getDefaultChannel();

        $shopRootId = (int) $channel->root_category_id;

        $blocked = [];

        if ($isEdit) {
            $blocked = $category->descendants()->pluck('id')->push($category->id)->all();
        }

        $all = $this->categoryRepository->getModel()->newQuery()->with('translations')->withDepth()->defaultOrder()->get();

        $nameOf = function ($c) use ($localeCode, $fallback) {
            $t = $c->translations->firstWhere('locale', $localeCode)
                ?? $c->translations->firstWhere('locale', $fallback)
                ?? $c->translations->first();

            return [$t->name ?? ('#'.$c->id), $t->slug ?? ''];
        };

        $list = $all->map(function ($c) use ($nameOf, $blocked) {
            [$name, $slug] = $nameOf($c);

            return [
                'id' => $c->id,
                'parent' => $c->parent_id,
                'name' => $name,
                'slug' => $slug,
                'depth' => (int) $c->depth,
                'position' => (int) $c->position,
                'visible' => (bool) $c->status,
                'blocked' => in_array($c->id, $blocked),
            ];
        })->values();

        $usedSlugs = $all
            ->reject(fn ($c) => $isEdit && $c->id === $category->id)
            ->flatMap(fn ($c) => $c->translations->map(fn ($t) => ['slug' => $t->slug, 'name' => $t->name]))
            ->filter(fn ($row) => (string) $row['slug'] !== '')
            ->unique('slug')
            ->values();

        $filters = $this->attributeRepository->findWhere(['is_filterable' => 1])
            ->map(fn ($a) => [
                'id' => $a->id,
                'code' => $a->code,
                'label' => $a->name ?: $a->admin_name,
            ])->values();

        $old = fn ($key) => $isEdit ? (old($localeCode)[$key] ?? null) : old($key);

        $tr = $isEdit ? $category->translate($localeCode) : null;

        $parentId = old('parent_id');

        if ($parentId === null) {
            $parentId = $isEdit
                ? $category->parent_id
                : (request()->integer('parent') ?: $shopRootId);
        }

        $savedFilters = $isEdit ? $category->filterableAttributes->pluck('id')->all() : [];

        $defaultFilters = $filters->whereIn('code', config('msp-category-form.default_filters', ['price']))->pluck('id')->all();

        if (! $defaultFilters && $filters->count()) {
            $defaultFilters = [$filters->first()['id']];
        }

        $chosenFilters = old('attributes') ?? ($isEdit ? $savedFilters : $defaultFilters);

        $state = [
            'isEdit' => $isEdit,
            'id' => $category?->id,
            'locale' => $localeCode,
            'shopRootId' => $shopRootId,
            'shopUrl' => preg_replace('#^https?://#', '', rtrim($channel->hostname ?: config('app.url'), '/')),
            'checkUrl' => $isEdit ? route('admin.catalog.categories.edit', $category->id) : route('admin.catalog.categories.create'),
            'categories' => $list,
            'usedSlugs' => $usedSlugs,
            'filters' => $filters,
            'values' => [
                'parent_id' => $parentId ? (int) $parentId : null,
                'name' => $old('name') ?? ($tr->name ?? ''),
                'slug' => $old('slug') ?? ($tr->slug ?? ''),
                'meta_title' => $old('meta_title') ?? ($tr->meta_title ?? ''),
                'meta_keywords' => $old('meta_keywords') ?? ($tr->meta_keywords ?? ''),
                'meta_description' => $old('meta_description') ?? ($tr->meta_description ?? ''),
                'display_mode' => old('display_mode') ?? ($category->display_mode ?? 'products_only'),
                'position' => old('position') ?? ($category->position ?? null),
                'status' => old('_token') ? (bool) old('status') : ($isEdit ? (bool) $category->status : true),
                'attributes' => array_map('intval', (array) $chosenFilters),
            ],
        ];

        return [
            'category' => $category,
            'isEdit' => $isEdit,
            'locale' => $locale,
            'localeCode' => $localeCode,
            'description' => $old('description') ?? ($tr->description ?? ''),
            'state' => $state,
        ];
    }
}
