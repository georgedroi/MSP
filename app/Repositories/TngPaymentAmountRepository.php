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
 * The exact amounts Touch 'n Go, DuitNow QR and bank transfer orders are paid with. Each new order paid any of these
 * ways gets its total, less the fewest sen that make it different from every such order still waiting for payment, so
 * a payment seen in the TnG app, the bank statement, or forwarded from the phone, points to one order by its amount.
 */
class TngPaymentAmountRepository extends Repository
{
    /**
     * The payment methods whose orders get an exact amount.
     */
    public const METHODS = ['tngewallet', 'duitnowqr_manual', 'banktransfer'];

    /**
     * The payment methods that land in the store's TnG eWallet: the TnG payments page and phone matching use these.
     */
    public const WALLET_METHODS = ['tngewallet', 'duitnowqr_manual'];

    /**
     * Workflow stages of an order still waiting for its payment to be confirmed.
     */
    public const OPEN_STAGES = ['awaiting_payment', 'awaiting_verification', 'payment_clarification'];

    /**
     * Most sen taken off the total to keep an amount unique.
     */
    public const MAX_SEN_OFF = 99;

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
     * Give a new TnG, DuitNow QR or bank transfer order its exact amount, once: its total, or the highest amount below
     * it, a sen at a time and never under RM0.01, that no other waiting order has. Orders paid another way get none.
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

            $off = collect(range(0, self::MAX_SEN_OFF))
                ->first(fn (int $sen) => $total - $sen >= 1 && ! $taken->has($total - $sen)) ?? 0;

            return $this->create([
                'order_id' => $order->id,
                'amount' => number_format(($total - $off) / 100, 2, '.', ''),
                'extra_sen' => -$off,
            ]);
        });
    }

    /**
     * The TnG and DuitNow QR orders still waiting for payment, newest first, optionally only those with the given amount.
     */
    public function waiting(?string $amount = null): Collection
    {
        return $this->open()
            ->whereExists(fn ($query) => $query->selectRaw('1')
                ->from('order_payment')
                ->whereColumn('order_payment.order_id', 'orders.id')
                ->whereIn('order_payment.method', self::WALLET_METHODS))
            ->when($amount !== null, fn (Builder $query) => $query->where('tng_payment_amounts.amount', $amount))
            ->with(['order.payment', 'order.addresses'])
            ->orderByDesc('orders.created_at')
            ->orderByDesc('orders.id')
            ->get();
    }

    /**
     * Record no sen for amounts that had sen taken off, keeping each amount as it is.
     */
    public function clearSenTakenOff(): int
    {
        return $this->model->newQuery()->where('extra_sen', '<', 0)->update(['extra_sen' => 0]);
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
