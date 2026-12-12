<?php

namespace MSP\AdminTheme\Http\ViewComposers;

use App\Repositories\ProductStockRepository;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Inventory\Repositories\InventorySourceRepository;

/**
 * Gives the studio product list its filter chips with counts, the category choices, each row's categories and discount,
 * and which inline edits the signed-in admin may make.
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
            'deals' => $this->deals($data['rows']),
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

    /**
     * Each listed product's discount, keyed by product id: whether it is on now, still to start or over, with its percent
     * off and the dates shown beside it. Dates count as whole days in the channel's timezone, as the storefront counts
     * them. A product without a discount below its price is left out.
     *
     * @return array<int, array{state: string, special: float, percent: int, from: ?string, to: ?string}>
     */
    protected function deals(iterable $rows): array
    {
        $timezone = core()->getCurrentChannel()->timezone ?: config('app.timezone', 'UTC');
        $today = Carbon::now($timezone)->toDateString();
        $deals = [];

        foreach ($rows as $row) {
            $price = (float) $row->price;
            $special = (float) $row->special_price;

            if ($special <= 0 || $special >= $price) {
                continue;
            }

            $from = $row->special_price_from ? Carbon::parse($row->special_price_from)->toDateString() : null;
            $to = $row->special_price_to ? Carbon::parse($row->special_price_to)->toDateString() : null;

            $deals[(int) $row->product_id] = [
                'state' => $from !== null && $from > $today ? 'soon' : ($to !== null && $to < $today ? 'ended' : 'on'),
                'special' => $special,
                'percent' => (int) round((1 - $special / $price) * 100),
                'from' => $from !== null ? Carbon::parse($from)->translatedFormat('j M Y') : null,
                'to' => $to !== null ? Carbon::parse($to)->translatedFormat('j M Y') : null,
            ];
        }

        return $deals;
    }
}
