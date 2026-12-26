<?php

namespace App\Repositories;

use App\Models\ProductView;
use Illuminate\Container\Container;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Webkul\Core\Eloquent\Repository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Sales\Repositories\OrderItemRepository;

/**
 * Counts product page views per product and day, and compares them with the units ordered in the same days.
 */
class ProductViewRepository extends Repository
{
    /**
     * Create the repository.
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected OrderItemRepository $orderItemRepository,
        Container $container
    ) {
        parent::__construct($container);
    }

    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return ProductView::class;
    }

    /**
     * Add one view to a product's count for today.
     */
    public function record(int $productId): void
    {
        $this->model->newQuery()->upsert(
            [['product_id' => $productId, 'viewed_on' => now()->toDateString(), 'views' => 1]],
            ['product_id', 'viewed_on'],
            ['views' => DB::raw('views + 1')]
        );
    }

    /**
     * Viewed products, most viewed first, with their views and the units ordered (less cancelled and refunded) over
     * the last given number of days, today included; or only the ones nobody ordered. Each row carries its product.
     */
    public function report(int $days, bool $notOrdered, int $perPage): LengthAwarePaginator
    {
        $from = now()->startOfDay()->subDays($days - 1);

        $ordered = $this->orderItemRepository->getModel()->newQuery()
            ->selectRaw('product_id, SUM(qty_ordered - COALESCE(qty_canceled, 0) - COALESCE(qty_refunded, 0)) as units')
            ->whereNull('parent_id')
            ->where('created_at', '>=', $from)
            ->groupBy('product_id');

        $rows = $this->model->newQuery()
            ->leftJoinSub($ordered, 'ordered_units', 'ordered_units.product_id', '=', 'product_views.product_id')
            ->where('product_views.viewed_on', '>=', $from->toDateString())
            ->when($notOrdered, fn ($query) => $query->whereRaw('COALESCE('.DB::getTablePrefix().'ordered_units.units, 0) <= 0'))
            ->groupBy('product_views.product_id')
            ->select('product_views.product_id')
            ->selectRaw('SUM('.DB::getTablePrefix().'product_views.views) as total_views, MAX(COALESCE('.DB::getTablePrefix().'ordered_units.units, 0)) as units')
            ->orderByDesc('total_views')
            ->orderBy('product_views.product_id')
            ->paginate($perPage)
            ->withQueryString();

        $products = $this->productRepository->findWhereIn('id', $rows->pluck('product_id')->all())->keyBy('id');

        $rows->each(fn ($row) => $row->setRelation('product', $products->get($row->product_id)));

        return $rows;
    }
}
