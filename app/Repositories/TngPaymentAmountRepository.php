<?php

namespace App\Repositories;

use App\Models\TngPaymentAmount;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Webkul\Core\Eloquent\Repository;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Order;

/**
 * The exact amounts Touch 'n Go and DuitNow QR orders are paid with. Each new order paid either way gets its total,
 * plus the fewest sen that make it different from every such order still waiting for payment, so a payment seen in
 * the TnG app, or forwarded from the phone, points to one order by its amount alone.
 */
class TngPaymentAmountRepository extends Repository
{
    /**
     * The payment methods whose orders get an exact amount. Both land in the store's TnG eWallet.
     */
    public const METHODS = ['tngewallet', 'duitnowqr_manual'];

    /**
     * Workflow stages of an order still waiting for its payment to be confirmed.
     */
    public const OPEN_STAGES = ['awaiting_payment', 'awaiting_verification', 'payment_clarification'];

    /**
     * Most sen added to keep an amount unique.
     */
    public const MAX_EXTRA_SEN = 99;

    /**
     * Days an unpaid order keeps its amount reserved against new orders.
     */
    public const RESERVED_DAYS = 7;

    /**
     * Create a new repository instance.
     */
    public function __construct(
        protected OrderQueueRepository $orderQueueRepository,
        Container $container
    ) {
        parent::__construct($container);
    }

    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return TngPaymentAmount::class;
    }

    /**
     * The exact amount of an order, if it has one.
     */
    public function forOrder(int $orderId): ?TngPaymentAmount
    {
        return $this->model->newQuery()->where('order_id', $orderId)->first();
    }

    /**
     * Give a new TnG or DuitNow QR order its exact amount, once. Orders paid another way get none.
     */
    public function assign(OrderContract $order): ?TngPaymentAmount
    {
        if (! in_array($order->payment?->method, self::METHODS, true)) {
            return null;
        }

        return Cache::lock('tng-payment-amount', 10)->block(5, function () use ($order) {
            if ($existing = $this->forOrder($order->id)) {
                return $existing;
            }

            $total = (int) round((float) $order->grand_total * 100);
            $taken = $this->open()
                ->where('orders.created_at', '>=', now()->subDays(self::RESERVED_DAYS))
                ->where('orders.id', '!=', $order->id)
                ->pluck('tng_payment_amounts.amount')
                ->map(fn ($amount) => (int) round((float) $amount * 100))
                ->flip();

            $extra = collect(range(0, self::MAX_EXTRA_SEN))->first(fn (int $sen) => ! $taken->has($total + $sen)) ?? 0;

            return $this->create([
                'order_id' => $order->id,
                'amount' => number_format(($total + $extra) / 100, 2, '.', ''),
                'extra_sen' => $extra,
            ]);
        });
    }

    /**
     * The TnG and DuitNow QR orders still waiting for payment, newest first, optionally only those with the given amount.
     */
    public function waiting(?string $amount = null): Collection
    {
        return $this->open()
            ->when($amount !== null, fn (Builder $query) => $query->where('tng_payment_amounts.amount', $amount))
            ->with(['order.payment', 'order.addresses'])
            ->orderByDesc('orders.created_at')
            ->orderByDesc('orders.id')
            ->get();
    }

    /**
     * Amounts of open orders: not cancelled, closed or fraud, and at a stage still waiting for payment.
     */
    protected function open(): Builder
    {
        $stages = implode(', ', array_fill(0, count(self::OPEN_STAGES), '?'));

        return $this->model->newQuery()
            ->select('tng_payment_amounts.*')
            ->join('orders', 'orders.id', '=', 'tng_payment_amounts.order_id')
            ->whereNotIn('orders.status', [Order::STATUS_CANCELED, Order::STATUS_CLOSED, Order::STATUS_FRAUD])
            ->whereRaw($this->orderQueueRepository->workflowStatusExpression().' IN ('.$stages.')', self::OPEN_STAGES);
    }
}
