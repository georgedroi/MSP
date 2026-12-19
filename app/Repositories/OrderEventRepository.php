<?php

namespace App\Repositories;

use App\Models\OrderEvent;
use Illuminate\Support\Collection;
use Webkul\Core\Eloquent\Repository;

/**
 * The timed record of what happened to each order, for the order pages and for the pages that refresh themselves
 * when something changes.
 */
class OrderEventRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return OrderEvent::class;
    }

    /**
     * Record that something happened to an order now.
     */
    public function record(int $orderId, string $type, ?string $detail = null): OrderEvent
    {
        return $this->model->newQuery()->create([
            'order_id' => $orderId,
            'type' => $type,
            'detail' => $detail,
        ]);
    }

    /**
     * The events of an order, oldest first.
     */
    public function forOrder(int $orderId): Collection
    {
        return $this->model->newQuery()
            ->where('order_id', $orderId)
            ->orderBy('id')
            ->get();
    }

    /**
     * The id of the newest event of any order, or 0 when there is none.
     */
    public function latestId(): int
    {
        return (int) $this->model->newQuery()->max('id');
    }

    /**
     * The id of the newest event of any of a customer's orders, or 0 when there is none.
     */
    public function latestIdForCustomer(int $customerId): int
    {
        return (int) $this->model->newQuery()
            ->whereHas('order', fn ($query) => $query->where('customer_id', $customerId))
            ->max('id');
    }

    /**
     * The id of the newest event of an order, or 0 when there is none.
     */
    public function latestIdFor(int $orderId): int
    {
        return (int) $this->model->newQuery()->where('order_id', $orderId)->max('id');
    }
}
