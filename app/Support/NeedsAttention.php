<?php

namespace App\Support;

use App\Repositories\OrderQueueRepository;
use Webkul\Product\Repositories\ProductReviewRepository;

/**
 * The Overview page's Needs attention tiles: paid orders to ship, orders unpaid for over a day, products low on or
 * out of stock, and reviews waiting for approval. Each tile opens the list it counts and only shows to an admin who
 * may open that list.
 */
class NeedsAttention
{
    /**
     * Hours after which an unpaid order is flagged.
     */
    public const UNPAID_HOURS = 24;

    /**
     * Create the tiles' source.
     */
    public function __construct(
        protected OrderQueueRepository $orderQueueRepository,
        protected ProductReviewRepository $productReviewRepository
    ) {}

    /**
     * The tiles for the signed-in admin, given the order and product lists they may open, the queue counts and the
     * stock counts already worked out for the page.
     *
     * @return array<int, array{key: string, count: int, label: string, action: string, url: string, tone: string}>
     */
    public function tiles(?string $orderRoute, ?string $productRoute, array $queues, ?array $stock): array
    {
        $tiles = [];

        if (bouncer()->hasPermission('sales.to_ship') || $orderRoute) {
            $tiles[] = $this->tile('to-ship', (int) ($queues['to_ship'] ?? 0), 'gold', bouncer()->hasPermission('sales.to_ship')
                ? route('admin.seller_workspace.to_ship')
                : route($orderRoute, ['queue' => 'to_ship']));
        }

        if ($orderRoute) {
            $tiles[] = $this->tile('unpaid', $this->orderQueueRepository->awaitingPaymentOlderThan(self::UNPAID_HOURS), 'neutral', route($orderRoute, ['queue' => 'awaiting_payment']), ['hours' => self::UNPAID_HOURS]);
        }

        if ($productRoute && $stock !== null) {
            $tiles[] = $this->tile('stock', (int) ($stock['out'] ?? 0) + (int) ($stock['low'] ?? 0), 'wine', route($productRoute, ['stock' => ($stock['out'] ?? 0) ? 'out' : 'low']));
        }

        if ($reviewsUrl = $this->reviewsUrl()) {
            $tiles[] = $this->tile('reviews', $this->pendingReviews(), 'neutral', $reviewsUrl);
        }

        return $tiles;
    }

    /**
     * One tile, with the words for when something is waiting and for when nothing is.
     */
    protected function tile(string $key, int $count, string $tone, string $url, array $replace = []): array
    {
        return [
            'key' => $key,
            'count' => $count,
            'label' => trans('admin::seller-workspace.attention.'.$key, $replace),
            'action' => $count ? trans('admin::seller-workspace.attention.'.$key.'-action') : trans('admin::seller-workspace.attention.all-clear'),
            'url' => $url,
            'tone' => $count ? $tone : 'clear',
        ];
    }

    /**
     * The list of reviews waiting for approval the admin may open, if any.
     */
    protected function reviewsUrl(): ?string
    {
        if (bouncer()->hasPermission('customers.reviews.workspace')) {
            return route('admin.seller_workspace.reviews', ['status' => 'pending']);
        }

        return bouncer()->hasPermission('customers.reviews') ? route('admin.customers.customers.review.index') : null;
    }

    /**
     * Reviews waiting for approval.
     */
    protected function pendingReviews(): int
    {
        return $this->productReviewRepository->resetScope()
            ->scopeQuery(fn ($query) => $query->where('status', 'pending'))
            ->count();
    }
}
