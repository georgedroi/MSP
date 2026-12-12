<?php

namespace App\Http\Controllers\Admin;

use App\Repositories\OrderQueueRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * What the open dashboard and order list poll for: the newest order, how many orders came in after
 * the one the page last saw, and which orders are waiting for their payment to be verified.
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
    public function __construct(protected OrderQueueRepository $orderQueueRepository) {}

    /**
     * The newest order id, the count of orders newer than the given one, and the ids in the to-verify queue.
     */
    public function show(Request $request): JsonResponse
    {
        $data = $request->validate([
            'since' => ['nullable', 'integer', 'min:0'],
        ]);

        return response()->json([
            'latest' => $this->orderQueueRepository->latestOrderId(),
            'new_orders' => isset($data['since']) ? $this->orderQueueRepository->countNewerThan((int) $data['since']) : 0,
            'to_verify' => $this->orderQueueRepository->queueIds('to_verify', self::VERIFY_LIMIT),
        ]);
    }
}
