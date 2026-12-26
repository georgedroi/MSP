<?php

namespace App\Http\Controllers\Admin;

use App\Repositories\OrderEventRepository;
use App\Repositories\OrderQueueRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * What the open order, payment and shipment pages poll for every 15 seconds: the newest order, how many
 * orders came in after the one the page last saw, which orders are waiting for their payment to be
 * verified, the newest order event, and for an order page the newest event of that order, so a payment
 * match or a stage change refreshes the page too.
 */
class OrderPulseController extends Controller
{
    /**
     * Most order ids listed as waiting for verification.
     */
    public const VERIFY_LIMIT = 200;

    /**
     * Most new orders described one by one for the desktop alerts.
     */
    public const ARRIVALS_LIMIT = 3;

    /**
     * Create the controller.
     */
    public function __construct(
        protected OrderQueueRepository $orderQueueRepository,
        protected OrderEventRepository $orderEventRepository,
    ) {}

    /**
     * The newest order id, the count of orders newer than the given one with the number, total and link of
     * the last few, the ids in the to-verify queue, the newest order event id and, when an order is given, the
     * newest event id of that order.
     */
    public function show(Request $request): JsonResponse
    {
        $data = $request->validate([
            'since' => ['nullable', 'integer', 'min:0'],
            'order' => ['nullable', 'integer', 'min:1'],
        ]);

        $latest = $this->orderQueueRepository->latestOrderId();
        $newOrders = isset($data['since']) ? $this->orderQueueRepository->countNewerThan((int) $data['since']) : 0;

        return response()->json([
            'latest' => $latest,
            'new_orders' => $newOrders,
            'arrivals' => $newOrders ? $this->arrivals((int) $data['since']) : [],
            'to_verify' => $this->orderQueueRepository->queueIds('to_verify', self::VERIFY_LIMIT),
            'latest_event' => $this->orderEventRepository->latestId(),
            'order_event' => isset($data['order']) ? $this->orderEventRepository->latestIdFor((int) $data['order']) : null,
        ]);
    }

    /**
     * The last few orders placed after the given one. No customer or product names: alerts show on the desktop.
     *
     * @return array<int, array{id: int, number: string, total: string, url: string}>
     */
    protected function arrivals(int $since): array
    {
        return $this->orderQueueRepository->newerThan($since, self::ARRIVALS_LIMIT)
            ->map(fn ($order) => [
                'id' => (int) $order->id,
                'number' => (string) $order->increment_id,
                'total' => core()->formatBasePrice((float) $order->base_grand_total),
                'url' => route('admin.sales.orders.view', $order->id),
            ])
            ->all();
    }
}
