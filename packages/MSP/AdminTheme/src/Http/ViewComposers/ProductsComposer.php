<?php

namespace MSP\AdminTheme\Http\ViewComposers;

use App\Repositories\ProductStockRepository;
use Illuminate\View\View;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Inventory\Repositories\InventorySourceRepository;

/**
 * Gives the studio product list its filter chips with counts, the category choices, each row's categories and which
 * inline edits the signed-in admin may make.
 */
class ProductsComposer
{
    /**
     * Filter chips: key, and the list query it stands for.
     */
    public const CHIPS = [
        'all' => ['tab' => 'all'],
        'active' => ['tab' => 'active'],
        'hidden' => ['tab' => 'hidden'],
        'low' => ['stock' => 'low'],
        'out' => ['stock' => 'out'],
    ];

    /**
     * Create the composer.
     */
    public function __construct(
        protected ProductStockRepository $productStockRepository,
        protected CategoryRepository $categoryRepository,
        protected InventorySourceRepository $inventorySourceRepository
    ) {}

    /**
     * Give the view its studio data.
     */
    public function compose(View $view): void
    {
        $data = $view->getData();

        $active = $this->productStockRepository->statusCount(1);
        $hidden = $this->productStockRepository->statusCount(0);
        $stock = $this->productStockRepository->stockCounts();

        $view->with('studioProducts', [
            'chips' => self::CHIPS,
            'chip' => ($data['stockFilter'] ?? null) ?: (in_array($data['tab'] ?? 'all', ['active', 'hidden'], true) ? $data['tab'] : 'all'),
            'counts' => ['all' => $active + $hidden, 'active' => $active, 'hidden' => $hidden, 'low' => $stock['low'], 'out' => $stock['out']],
            'categories' => $this->categories(),
            'rowCategories' => $this->productStockRepository->categoryNames($data['rows']->pluck('product_id')->map(fn ($id) => (int) $id)->all()),
            'can' => [
                'price' => bouncer()->hasPermission('catalog.product_pricing'),
                'stock' => bouncer()->hasPermission('catalog.product_stock') && $this->inventorySourceRepository->findWhere(['status' => 1])->count() === 1,
                'status' => bouncer()->hasPermission('catalog.products.edit'),
                'edit' => bouncer()->hasPermission('catalog.products.edit') && bouncer()->hasPermission('catalog.product_entry'),
                'add' => bouncer()->hasPermission('catalog.product_entry'),
            ],
        ]);
    }

    /**
     * Every category below the root, in tree order, with its depth for indenting.
     *
     * @return array<int, array{id: int, name: string, depth: int}>
     */
    protected function categories(): array
    {
        $list = [];

        $walk = function ($nodes, int $depth) use (&$walk, &$list): void {
            foreach ($nodes as $node) {
                if ($node->parent_id !== null) {
                    $list[] = ['id' => (int) $node->id, 'name' => (string) $node->name, 'depth' => $depth];
                }

                $walk($node->children, $node->parent_id === null ? 0 : $depth + 1);
            }
        };

        $walk($this->categoryRepository->getCategoryTree(), 0);

        return $list;
    }
}
