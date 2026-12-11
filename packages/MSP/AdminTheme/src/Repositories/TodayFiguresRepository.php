<?php

namespace MSP\AdminTheme\Repositories;

use Illuminate\Support\Carbon;
use Webkul\Core\Eloquent\Repository;
use Webkul\Sales\Contracts\Order;
use Webkul\Sales\Models\Order as OrderModel;

/**
 * Sales figures for the studio Today page, counting paid orders only: an order is paid once its payment has been
 * received and invoiced, and cancelled, closed or fraud orders never count.
 */
class TodayFiguresRepository extends Repository
{
    /**
     * Order statuses left out of the sales figures.
     */
    public const EXCLUDED_STATUSES = [
        OrderModel::STATUS_CANCELED,
        OrderModel::STATUS_CLOSED,
        OrderModel::STATUS_FRAUD,
    ];

    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return Order::class;
    }

    /**
     * Paid sales, paid order count and average paid order for orders placed since the given moment.
     *
     * @return array{sales: float, orders: int, average: float}
     */
    public function paidSince(Carbon $from): array
    {
        $row = $this->model->newQuery()
            ->where('created_at', '>=', $from)
            ->where('base_grand_total_invoiced', '>', 0)
            ->whereNotIn('status', self::EXCLUDED_STATUSES)
            ->selectRaw('COALESCE(SUM(base_grand_total_invoiced), 0) as sales, COUNT(*) as orders')
            ->first();

        $sales = (float) ($row->sales ?? 0);
        $orders = (int) ($row->orders ?? 0);

        return [
            'sales' => $sales,
            'orders' => $orders,
            'average' => $orders ? round($sales / $orders, 2) : 0.0,
        ];
    }
}
