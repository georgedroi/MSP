<?php

namespace App\Repositories;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Webkul\Core\Eloquent\Repository;
use Webkul\Sales\Contracts\Order;

/**
 * Order counts, amount spent and last order date per buyer for the customer list, for signed-up customers and for
 * guests, who are grouped by email. Cancelled orders are not counted; refunds are taken off what was spent.
 */
class CustomerOrderStatsRepository extends Repository
{
    /**
     * Return the order contract.
     */
    public function model(): string
    {
        return Order::class;
    }

    /**
     * Totals for the given customers, keyed by customer id.
     */
    public function forCustomers(array $customerIds): Collection
    {
        if (! $customerIds) {
            return collect();
        }

        return $this->totals()
            ->addSelect('customer_id')
            ->whereIn('customer_id', $customerIds)
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');
    }

    /**
     * Guest buyers grouped by email, most recent first, optionally narrowed by name or email.
     */
    public function guests(?string $search, int $perPage): LengthAwarePaginator
    {
        $query = $this->totals()
            ->selectRaw('customer_email as email, MAX(customer_first_name) as first_name, MAX(customer_last_name) as last_name')
            ->whereNull('customer_id')
            ->whereNotNull('customer_email')
            ->groupBy('customer_email')
            ->orderByDesc('last_order');

        if ($search !== null && $search !== '') {
            $term = '%'.addcslashes($search, '\\%_').'%';

            $query->where(fn ($query) => $query
                ->where('customer_email', 'like', $term)
                ->orWhere('customer_first_name', 'like', $term)
                ->orWhere('customer_last_name', 'like', $term));
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * How many distinct guest emails have ordered.
     */
    public function guestCount(): int
    {
        return (int) $this->model->newQuery()
            ->whereNull('customer_id')
            ->whereNotNull('customer_email')
            ->where('status', '!=', 'canceled')
            ->distinct()
            ->count('customer_email');
    }

    /**
     * The shared order totals query.
     */
    protected function totals()
    {
        return $this->model->newQuery()
            ->selectRaw('COUNT(*) as orders, SUM(base_grand_total - COALESCE(base_grand_total_refunded, 0)) as spent, MAX(created_at) as last_order')
            ->where('status', '!=', 'canceled');
    }
}
