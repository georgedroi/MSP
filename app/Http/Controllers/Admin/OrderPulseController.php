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
     * Create the controller.
     */
    public function __construct(
        protected OrderQueueRepository $orderQueueRepository,
        protected OrderEventRepository $orderEventRepository,
    ) {}

    /**
     * The newest order id, the count of orders newer than the given one, the ids in the to-verify queue, the
     * newest order event id and, when an order is given, the newest event id of that order.
     */
    public function show(Request $request): JsonResponse
    {
        $data = $request->validate([
            'since' => ['nullable', 'integer', 'min:0'],
            'order' => ['nullable', 'integer', 'min:1'],
        ]);

        return response()->json([
            'latest' => $this->orderQueueRepository->latestOrderId(),
            'new_orders' => isset($data['since']) ? $this->orderQueueRepository->countNewerThan((int) $data['since']) : 0,
            'to_verify' => $this->orderQueueRepository->queueIds('to_verify', self::VERIFY_LIMIT),
            'latest_event' => $this->orderEventRepository->latestId(),
            'order_event' => isset($data['order']) ? $this->orderEventRepository->latestIdFor((int) $data['order']) : null,
        ]);
    }
}
