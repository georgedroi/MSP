<?php

namespace App\Http\Controllers;

use App\Models\TngPaymentNotification;
use App\Repositories\TngForwarderRepository;
use App\Repositories\TngPaymentNotificationRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Receives the Touch 'n Go notifications the owner's phone forwards. A notification only suggests which waiting order
 * was paid; the owner still confirms it on the TnG payments page. The reply never names the order.
 */
class TngForwarderController extends Controller
{
    /**
     * Create a controller instance.
     */
    public function __construct(
        protected TngForwarderRepository $tngForwarderRepository,
        protected TngPaymentNotificationRepository $tngPaymentNotificationRepository
    ) {}

    /**
     * Store one forwarded notification and match it to a waiting order by its amount.
     */
    public function store(Request $request): JsonResponse
    {
        $forwarder = $this->tngForwarderRepository->findByToken($request->bearerToken() ?: $request->header('X-Forwarder-Key'));

        if (! $forwarder) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validator = Validator::make($request->all(), [
            'title' => ['nullable', 'string', 'max:200'],
            'text' => ['required', 'string', 'max:1000'],
            'posted_at' => ['nullable', 'string', 'max:40'],
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $data = $validator->validated();

        $this->tngForwarderRepository->touchUsed($forwarder);

        $notification = $this->tngPaymentNotificationRepository->record($forwarder, $data['title'] ?? null, $data['text'], $data['posted_at'] ?? null);

        return response()->json([
            'matched' => $notification->status === TngPaymentNotification::STATUS_MATCHED,
            'amount' => $notification->amount,
        ], $notification->wasRecentlyCreated ? 201 : 200);
    }
}
