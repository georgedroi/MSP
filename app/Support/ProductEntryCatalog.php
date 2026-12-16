<?php

namespace App\Support;

use App\Repositories\ProductTagRepository;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Attribute\Repositories\AttributeFamilyRepository;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Category\Contracts\Category;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Inventory\Repositories\InventorySourceRepository;
use Webkul\Product\Repositories\ProductRepository;

/**
 * Resolve the categories and saved values used by product entry.
 */
class ProductEntryCatalog
{
    /**
     * Create a new catalog helper instance.
     */
    public function __construct(
        protected CategoryRepository $categoryRepository,
        protected AttributeFamilyRepository $attributeFamilyRepository,
        protected AttributeRepository $attributeRepository,
        protected InventorySourceRepository $inventorySourceRepository,
        protected ProductRepository $productRepository,
        protected ProductTagRepository $productTagRepository
    ) {}

    /**
     * Everything the Add product page needs to draw itself.
     */
    public function pageData(): array
    {
        return [
            'categories' => $this->categories(),
            'families' => $this->families(),
            'productTypes' => $this->productTypes(),
            'numeric' => config('manpleasure-product-entry.numeric_attributes'),
            'rate' => config('manpleasure-product-entry.usd_rate'),
            'currency' => app(ProductCurrency::class)->symbol(),
            'admin' => auth()->guard('admin')->user()?->name,
            'tags' => $this->productTagRepository->listed()->map(fn ($tag) => ['id' => $tag->id, 'name' => $tag->name])->all(),
            'urls' => [
                'store' => route('admin.catalog.product_entry.store'),
                'sku' => route('admin.catalog.product_entry.suggest_sku'),
                'descriptionImage' => route('admin.catalog.product_entry.description_image'),
                'back' => route('admin.catalog.products.index'),
            ],
        ];
    }

    /**
     * The main categories with their sub-categories, each main category carrying the family it uses. A main
     * category without sub-categories is offered as its own only choice, so a product can still be placed in it.
     */
    public function categories(): array
    {
        $root = $this->categoryRepository->getVisibleCategoryTree()->first();

        if (! $root) {
            return [];
        }

        $families = config('manpleasure-product-entry.categories');

        $types = config('manpleasure-product-entry.types');

        return $root->children->map(fn ($main) => [
            'id' => $main->id,
            'name' => $main->name,
            'family' => $families[$main->slug]['family'] ?? null,
            'children' => ($main->children->isEmpty() ? collect([$main]) : $main->children)->map(fn ($sub) => [
                'id' => $sub->id,
                'name' => $sub->name,
                'type' => $types[$sub->slug] ?? null,
            ])->values()->all(),
        ])->values()->all();
    }

    /**
     * The categories the Add Product page can place a product in: each main category mapped to null and each
     * sub-category mapped to its main category.
     *
     * @return array<int, int|null>
     */
    public function placeableCategories(): array
    {
        $placeable = [];

        foreach ($this->categories() as $main) {
            $placeable[$main['id']] = null;

            foreach ($main['children'] as $sub) {
                if ($sub['id'] !== $main['id']) {
                    $placeable[$sub['id']] = $main['id'];
                }
            }
        }

        return $placeable;
    }

    /**
     * The categories a product belongs to: its main category and sub-category, each extra category with the main
     * category above it, and every category it already had that the Add Product page cannot show.
     *
     * @param  array{sub: Category, main: Category, family: string, prefix: string}  $resolved
     * @param  array<int, int>  $extraIds
     * @param  array<int, int>  $currentIds
     * @return array<int, int>
     */
    public function productCategoryIds(array $resolved, array $extraIds, array $currentIds = []): array
    {
        $placeable = $this->placeableCategories();

        $ids = [$resolved['main']->id, $resolved['sub']->id];

        foreach ($extraIds as $id) {
            if (array_key_exists($id, $placeable)) {
                array_push($ids, $id, ...array_filter([$placeable[$id]]));
            }
        }

        foreach ($currentIds as $id) {
            if (! array_key_exists($id, $placeable)) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * A product's extra categories as the Add Product page lists them: every category it is in apart from its own
     * sub-category, leaving out main categories that one of its sub-categories already brings.
     *
     * @return array<int, int>
     */
    public function extraCategoryIds(iterable $categoryIds, int $primaryId): array
    {
        $placeable = $this->placeableCategories();

        $owned = collect($categoryIds)->map(fn ($id) => (int) $id)->filter(fn (int $id) => array_key_exists($id, $placeable));

        $brought = $owned->map(fn (int $id) => $placeable[$id])->filter();

        return $owned->reject(fn (int $id) => $id === $primaryId || $brought->contains($id))->values()->all();
    }

    /**
     * Each family's detail fields in the order the family lists them.
     */
    public function families(): array
    {
        $fixed = config('manpleasure-product-entry.fixed_attributes');

        $families = [];

        foreach (collect(config('manpleasure-product-entry.categories'))->pluck('family') as $code) {
            $family = $this->attributeFamilyRepository
                ->with(['attribute_groups.custom_attributes.options'])
                ->findOneByField('code', $code);

            if (! $family) {
                continue;
            }

            $fields = [];

            $hasCost = false;

            foreach ($family->attribute_groups as $group) {
                if ($group->code === ProductVariations::GROUP_CODE) {
                    continue;
                }

                foreach ($group->custom_attributes as $attribute) {
                    $hasCost = $hasCost || $attribute->code === 'cost';

                    if (in_array($attribute->code, $fixed, true)) {
                        continue;
                    }

                    $fields[] = [
                        'code' => $attribute->code,
                        'label' => $attribute->admin_name,
                        'type' => $attribute->type,
                        'options' => $attribute->options->map(fn ($option) => [
                            'value' => $option->id,
                            'label' => $option->admin_name,
                        ])->values()->all(),
                    ];
                }
            }

            $families[$code] = [
                'code' => $code,
                'name' => $family->name,
                'has_cost' => $hasCost,
                'fields' => $fields,
            ];
        }

        return $families;
    }

    /**
     * The values of the product type field.
     */
    public function productTypes(): array
    {
        $attribute = $this->attributeRepository->with('options')->findOneByField('code', 'mp_product_type');

        return $attribute
            ? $attribute->options->map(fn ($option) => ['value' => $option->id, 'label' => $option->admin_name])->values()->all()
            : [];
    }

    /**
     * Work out the main category, family and SKU prefix for a sub-category, or for a main category that has no
     * sub-categories, or null when it has no family.
     *
     * @return array{sub: Category, main: Category, family: string, prefix: string}|null
     */
    public function resolve(int $categoryId): ?array
    {
        $sub = $this->categoryRepository->find($categoryId);

        if (! $sub || ! $sub->parent_id) {
            return null;
        }

        $main = $this->categoryRepository->find($sub->parent_id);

        if ($main && ! $main->parent_id && $sub->children->isEmpty()) {
            $main = $sub;
        }

        if (! $main || ! $main->parent_id) {
            return null;
        }

        $config = config('manpleasure-product-entry.categories')[$main->slug] ?? null;

        if (! $config) {
            return null;
        }

        return [
            'sub' => $sub,
            'main' => $main,
            'family' => $config['family'],
            'prefix' => $config['sku_prefix'],
        ];
    }

    /**
     * The next free SKU for a sub-category, such as MP-LUB-004.
     */
    public function nextSku(int $categoryId): ?string
    {
        $resolved = $this->resolve($categoryId);

        if (! $resolved) {
            return null;
        }

        $prefix = 'MP-'.$resolved['prefix'].'-';

        $highest = $this->productRepository
            ->where('sku', 'like', $prefix.'%')
            ->whereNull('parent_id')
            ->pluck('sku')
            ->map(fn ($sku) => (int) Str::afterLast($sku, '-'))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($highest + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Where a product is edited: the Add Product page for what it can hold, the product editor otherwise.
     */
    public function editUrl(int $productId, ?string $type): string
    {
        $simple = in_array($type, ['simple', 'configurable'], true)
            && bouncer()->hasPermission('catalog.product_entry')
            && bouncer()->hasPermission('catalog.products.edit');

        return route($simple ? 'admin.seller_workspace.edit_product' : 'admin.catalog.products.edit', $productId);
    }

    /**
     * A product's saved values for the Add Product page, or null when that page cannot hold it.
     */
    public function productData(int $id): ?array
    {
        $product = $this->productRepository->findOrFail($id);

        if (! in_array($product->type, ['simple', 'configurable'], true)) {
            return null;
        }

        $category = $product->categories->first(fn ($category) => ($resolved = $this->resolve($category->id))
            && $resolved['family'] === $product->attribute_family->code);

        if (! $category) {
            return null;
        }

        $fields = $this->families()[$product->attribute_family->code]['fields'] ?? [];

        $money = fn ($value) => $value === null ? '' : number_format((float) $value, 2, '.', '');

        $weight = (string) $product->weight;

        return [
            'id' => $product->id,
            'category_id' => $category->id,
            'extra_category_ids' => $this->extraCategoryIds($product->categories->pluck('id'), $category->id),
            'family' => $product->attribute_family->code,
            'name' => (string) $product->name,
            'sku' => $product->sku,
            'url_key' => (string) $product->url_key,
            'mp_product_type' => $product->mp_product_type,
            'price' => $money($product->price),
            'special_price' => $money($product->special_price),
            'special_price_from' => substr((string) $product->special_price_from, 0, 10),
            'special_price_to' => substr((string) $product->special_price_to, 0, 10),
            'cost' => $money($product->cost),
            'stock' => (int) $product->inventories->where('inventory_source_id', $this->inventorySourceId())->sum('qty'),
            'weight' => str_contains($weight, '.') ? rtrim(rtrim($weight, '0'), '.') : $weight,
            'short_description' => (string) $product->short_description,
            'description' => (string) $product->description,
            'status' => (bool) $product->status,
            'new' => (bool) $product->new,
            'featured' => (bool) $product->featured,
            'tag_ids' => $this->productTagRepository->productTagIds($product->id),
            'values' => collect($fields)->mapWithKeys(fn (array $field) => [$field['code'] => (string) $product->{$field['code']}])->all(),
            'images' => $product->images->map(fn ($image) => ['id' => $image->id, 'url' => Storage::url($image->path)])->values()->all(),
            'variation_data' => $product->type === 'configurable' ? app(ProductVariations::class)->forPage($product) : null,
        ];
    }

    /**
     * A product's data for starting a new one from it: category, details, description, weight and tags are kept;
     * name, SKU, link, prices, stock, photos and versions are left blank because they belong to that product alone.
     */
    public function copyData(int $id): ?array
    {
        $data = $this->productData($id);

        if (! $data) {
            return null;
        }

        return array_merge($data, [
            'id' => null,
            'name' => '',
            'sku' => '',
            'url_key' => '',
            'price' => '',
            'special_price' => '',
            'special_price_from' => '',
            'special_price_to' => '',
            'cost' => '',
            'stock' => '',
            'status' => true,
            'new' => false,
            'featured' => false,
            'images' => [],
            'variation_data' => null,
        ]);
    }

    /**
     * The id of the inventory source stock is recorded against.
     */
    public function inventorySourceId(): ?int
    {
        return $this->inventorySourceRepository->findWhere(['status' => 1])->first()?->id;
    }
}
