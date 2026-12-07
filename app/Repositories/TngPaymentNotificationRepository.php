<?php

namespace App\Repositories;

use App\Models\TngForwarder;
use App\Models\TngPaymentNotification;
use Illuminate\Container\Container;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Webkul\Core\Eloquent\Repository;

/**
 * Touch 'n Go notifications forwarded by the owner's phone. Each is read for one "RM" amount and matched to the one
 * waiting TnG order with that exact amount, so the owner confirms the payment in one tap instead of searching for it.
 */
class TngPaymentNotificationRepository extends Repository
{
    /**
     * Days an unmatched notification stays on the TnG payments page.
     */
    public const UNMATCHED_DAYS = 7;

    /**
     * Most unmatched notifications listed.
     */
    public const UNMATCHED_LIMIT = 20;

    /**
     * Create a new repository instance.
     */
    public function __construct(
        protected TngPaymentAmountRepository $tngPaymentAmountRepository,
        Container $container
    ) {
        parent::__construct($container);
    }

    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return TngPaymentNotification::class;
    }

    /**
     * Store a forwarded notification once and match it to a waiting order by its amount. A repeat of the same
     * notification returns the one stored before.
     */
    public function record(TngForwarder $forwarder, ?string $title, string $text, ?string $postedAt): TngPaymentNotification
    {
        $fingerprint = hash('sha256', implode("\n", [$forwarder->id, $title, $text, $postedAt ?: now()->format('Y-m-d H:i')]));

        if ($existing = $this->model->newQuery()->where('fingerprint', $fingerprint)->first()) {
            return $existing;
        }

        $amount = $this->readAmount(trim($title.' '.$text));
        $orders = $amount === null ? collect() : $this->tngPaymentAmountRepository->waiting($amount);

        try {
            return $this->model->newQuery()->create([
                'forwarder_id' => $forwarder->id,
                'title' => $title,
                'text' => $text,
                'amount' => $amount,
                'order_id' => $orders->count() === 1 ? $orders->first()->order_id : null,
                'status' => $orders->count() === 1 ? TngPaymentNotification::STATUS_MATCHED : TngPaymentNotification::STATUS_UNMATCHED,
                'fingerprint' => $fingerprint,
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->model->newQuery()->where('fingerprint', $fingerprint)->firstOrFail();
        }
    }

    /**
     * The one amount written as "RM" in the text, as 0.00, or null when there is none or more than one.
     */
    public function readAmount(string $text): ?string
    {
        preg_match_all('/\bRM\s?(\d{1,3}(?:,\d{3})+|\d{1,9})\.(\d{2})(?!\d)/i', $text, $matches, PREG_SET_ORDER);

        $amounts = collect($matches)
            ->map(fn (array $match) => str_replace(',', '', $match[1]).'.'.$match[2])
            ->map(fn (string $amount) => number_format((float) $amount, 2, '.', ''))
            ->unique()
            ->values();

        return $amounts->count() === 1 ? $amounts->first() : null;
    }

    /**
     * The newest matched notification of each of the given orders, keyed by order.
     */
    public function matchedFor(array $orderIds): Collection
    {
        return $this->model->newQuery()
            ->where('status', TngPaymentNotification::STATUS_MATCHED)
            ->whereIn('order_id', $orderIds ?: [0])
            ->orderByDesc('id')
            ->get()
            ->unique('order_id')
            ->keyBy('order_id');
    }

    /**
     * Recent notifications that point to no order, newest first.
     */
    public function unmatched(): Collection
    {
        return $this->model->newQuery()
            ->where('status', TngPaymentNotification::STATUS_UNMATCHED)
            ->where('created_at', '>=', now()->subDays(self::UNMATCHED_DAYS))
            ->orderByDesc('id')
            ->limit(self::UNMATCHED_LIMIT)
            ->get();
    }

    /**
     * Mark the matched notifications of an order as confirmed by an admin.
     */
    public function markConfirmed(int $orderId, ?int $adminId): void
    {
        $this->model->newQuery()
            ->where('order_id', $orderId)
            ->where('status', TngPaymentNotification::STATUS_MATCHED)
            ->update(['status' => TngPaymentNotification::STATUS_CONFIRMED, 'handled_by' => $adminId]);
    }

    /**
     * Put a notification that is not a customer payment aside. Returns false when it was already confirmed or put aside.
     */
    public function dismiss(int $id, ?int $adminId): bool
    {
        return $this->model->newQuery()
            ->whereKey($id)
            ->whereIn('status', [TngPaymentNotification::STATUS_MATCHED, TngPaymentNotification::STATUS_UNMATCHED])
            ->update(['status' => TngPaymentNotification::STATUS_DISMISSED, 'handled_by' => $adminId]) === 1;
    }
}
