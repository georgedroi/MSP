<?php

namespace App\Repositories;

use App\Jobs\GenerateAwbForPaidOrder;
use App\Models\TngForwarder;
use App\Models\TngPaymentNotification;
use App\Support\OrderWorkflow;
use Illuminate\Container\Container;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Webkul\Core\Eloquent\Repository;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Sales\Repositories\OrderCommentRepository;
use Webkul\Sales\Repositories\OrderRepository;

/**
 * Touch 'n Go notifications forwarded by the owner's phone. Only payments received for the store's TnG payees are kept;
 * each is read for one "RM" amount and matched to the one waiting TnG order with that exact amount. A matched order is
 * confirmed as paid and invoiced at once, and its AWB is booked in the background; with automatic confirmation off, or
 * when the order cannot be invoiced, it moves to payment verification for the owner's one-tap confirm instead.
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
     * Stages a matched order leaves for payment verification.
     */
    public const UNVERIFIED_STAGES = ['awaiting_payment', 'payment_clarification'];

    /**
     * Create a new repository instance.
     */
    public function __construct(
        protected TngPaymentAmountRepository $tngPaymentAmountRepository,
        protected OrderRepository $orderRepository,
        protected OrderCommentRepository $orderCommentRepository,
        protected PaymentReceiptRepository $paymentReceiptRepository,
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
     * Whether a forwarded notification is a payment received for the store: it names the primary TnG payee or an
     * alias and has one "RM" amount. Without a primary payee every notification with an amount counts.
     */
    public function isStorePayment(?string $title, string $text): bool
    {
        $content = trim($title.' '.$text);

        if ($this->readAmount($content) === null) {
            return false;
        }

        $payee = trim((string) config('manpleasure-tng.payee'));

        if ($payee === '') {
            return true;
        }

        $normalize = fn (string $value) => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $value)));
        $payees = array_map($normalize, [$payee, ...config('manpleasure-tng.payee_aliases', [])]);

        return Str::contains($normalize($content), $payees);
    }

    /**
     * Store a forwarded notification once and match it to a waiting order by its amount. A repeat of the same
     * notification returns the one stored before. A matched order is confirmed as paid, and its AWB booked once the
     * payment is saved; one that cannot be confirmed moves to payment verification.
     */
    public function record(TngForwarder $forwarder, ?string $title, string $text, ?string $postedAt): TngPaymentNotification
    {
        $fingerprint = hash('sha256', implode("\n", [$forwarder->id, $title, $text, $postedAt ?: now()->format('Y-m-d H:i')]));

        if ($existing = $this->model->newQuery()->where('fingerprint', $fingerprint)->first()) {
            return $existing;
        }

        $amount = $this->readAmount(trim($title.' '.$text));
        $orders = $amount === null ? collect() : $this->tngPaymentAmountRepository->waiting($amount);

        $orderId = $orders->count() === 1 ? (int) $orders->first()->order_id : null;

        try {
            $notification = DB::transaction(function () use ($forwarder, $title, $text, $amount, $orderId, $fingerprint) {
                $notification = $this->model->newQuery()->create([
                    'forwarder_id' => $forwarder->id,
                    'title' => $title,
                    'text' => $text,
                    'amount' => $amount,
                    'order_id' => $orderId,
                    'status' => $orderId !== null ? TngPaymentNotification::STATUS_MATCHED : TngPaymentNotification::STATUS_UNMATCHED,
                    'fingerprint' => $fingerprint,
                ]);

                if ($orderId === null) {
                    return $notification;
                }

                if ($this->confirmPaid($orderId, $amount)) {
                    $notification->update(['status' => TngPaymentNotification::STATUS_CONFIRMED]);

                    return $notification;
                }

                $this->moveToVerification($orderId, $amount);

                return $notification;
            });
        } catch (UniqueConstraintViolationException) {
            return $this->model->newQuery()->where('fingerprint', $fingerprint)->firstOrFail();
        }

        if ($notification->status === TngPaymentNotification::STATUS_CONFIRMED && config('manpleasure-tng.auto_awb')) {
            GenerateAwbForPaidOrder::dispatch((int) $notification->order_id);
        }

        return $notification;
    }

    /**
     * Confirm an order the phone reported as paid and invoice it, with a note on the order, when automatic confirmation
     * is on and the order is still waiting for this payment. Returns false when it was not confirmed.
     */
    protected function confirmPaid(int $orderId, string $amount): bool
    {
        if (! config('manpleasure-tng.auto_confirm')) {
            return false;
        }

        $order = $this->orderRepository->with('payment')->find($orderId);

        if (! $order || ! OrderWorkflow::supports($order)) {
            return false;
        }

        return $this->paymentReceiptRepository->confirmMatchedPayment(
            $orderId,
            OrderWorkflow::current($order),
            trans('admin::seller-workspace.tng-payments.auto-note', ['amount' => 'RM'.$amount])
        );
    }

    /**
     * Put an order the phone reported as paid into payment verification, with a note on the order, when it is still
     * awaiting payment or a clarification. An order already further on is left as it is.
     */
    protected function moveToVerification(int $orderId, string $amount): void
    {
        $order = $this->orderRepository->scopeQuery(fn ($query) => $query->lockForUpdate())->with('payment')->findOrFail($orderId);

        if (! OrderWorkflow::supports($order) || ! in_array(OrderWorkflow::current($order), self::UNVERIFIED_STAGES, true)) {
            return;
        }

        $this->orderRepository->update(['workflow_status' => 'awaiting_verification'], $orderId);

        $this->orderCommentRepository->create([
            'order_id' => $orderId,
            'comment' => trans('admin::seller-workspace.tng-payments.phone-note', ['amount' => 'RM'.$amount]),
            'customer_notified' => false,
        ]);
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
