<?php

namespace App\Repositories;

use App\Models\TngPaymentAmount;
use App\Support\UnpaidOrderStatus;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Webkul\Core\Eloquent\Repository;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderItemRepository;

/**
 * The exact amounts Touch 'n Go, DuitNow QR and bank transfer orders are paid with. Each new order paid any of these
 * ways gets its total, less the fewest sen that make it different from every such order still waiting for payment, so
 * a payment seen in the TnG app, the bank statement, or forwarded from the phone, points to one order by its amount.
 * The sen taken off are given to the order as a payment code discount on its items (and its shipping when the items
 * have no room left), so the order total, its invoice and the payment received are the same amount.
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
        protected OrderItemRepository $orderItemRepository,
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
     * it, a sen at a time and never under RM0.01, that no other waiting order has, and take the sen off the order as a
     * payment code discount. Orders paid another way get none. The amount of an order cancelled for not being paid in
     * time stays reserved too, so a late payment for it is never taken for another order's.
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
                ->merge($this->autoCancelledAmounts())
                ->map(fn ($amount) => (int) round((float) $amount * 100))
                ->flip();

            $items = $this->discountableItems($order);
            $room = $items->sum(fn ($item) => $this->senLeft($item->total, $item->discount_amount))
                + $this->senLeft($order->shipping_amount, $order->shipping_discount_amount);

            $off = collect(range(0, min(self::MAX_SEN_OFF, $room)))
                ->first(fn (int $sen) => $total - $sen >= 1 && ! $taken->has($total - $sen)) ?? 0;

            if ($off > 0) {
                $this->discountOrder($order, $items, $off);
            }

            return $this->create([
                'order_id' => $order->id,
                'amount' => number_format(($total - $off) / 100, 2, '.', ''),
                'extra_sen' => -$off,
            ]);
        });
    }

    /**
     * Take the given sen off the order as a discount: off its items, the largest first, then off its shipping, and off
     * its totals, so its invoice is made for the amount the customer pays.
     */
    protected function discountOrder(OrderContract $order, Collection $items, int $sen): void
    {
        $left = $sen;

        foreach ($items as $item) {
            $take = min($left, $this->senLeft($item->total, $item->discount_amount));

            if ($take <= 0) {
                continue;
            }

            $this->orderItemRepository->update([
                'discount_amount' => $this->plusSen($item->discount_amount, $take),
                'base_discount_amount' => $this->plusSen($item->base_discount_amount, $take),
            ], $item->id);

            $left -= $take;

            if ($left === 0) {
                break;
            }
        }

        $shipping = min($left, $this->senLeft($order->shipping_amount, $order->shipping_discount_amount));

        $this->orderQueueRepository->update([
            'discount_amount' => $this->plusSen($order->discount_amount, $sen),
            'base_discount_amount' => $this->plusSen($order->base_discount_amount, $sen),
            'shipping_discount_amount' => $this->plusSen($order->shipping_discount_amount, $shipping),
            'base_shipping_discount_amount' => $this->plusSen($order->base_shipping_discount_amount, $shipping),
            'grand_total' => $this->plusSen($order->grand_total, -$sen),
            'base_grand_total' => $this->plusSen($order->base_grand_total, -$sen),
        ], $order->id);

        $order->refresh();
    }

    /**
     * The order's top-level items, the one with the most left to discount first.
     */
    protected function discountableItems(OrderContract $order): Collection
    {
        return $this->orderItemRepository
            ->scopeQuery(fn ($query) => $query->where('order_id', $order->id)->whereNull('parent_id'))
            ->get()
            ->sortByDesc(fn ($item) => $this->senLeft($item->total, $item->discount_amount))
            ->values();
    }

    /**
     * Whole sen of an amount not yet discounted.
     */
    protected function senLeft(mixed $amount, mixed $discount): int
    {
        return max(0, (int) round(((float) $amount - (float) $discount) * 100));
    }

    /**
     * An amount plus the given sen, rounded to the sen.
     */
    protected function plusSen(mixed $amount, int $sen): float
    {
        return round(((int) round((float) $amount * 100) + $sen) / 100, 2);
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
     * Amounts of the orders placed within the reserved days that the store cancelled for not being paid in time.
     */
    protected function autoCancelledAmounts(): Collection
    {
        return $this->model->newQuery()
            ->join('orders', 'orders.id', '=', 'tng_payment_amounts.order_id')
            ->where('orders.workflow_status', UnpaidOrderStatus::AUTO_CANCELLED)
            ->where('orders.created_at', '>=', now()->subDays(self::RESERVED_DAYS))
            ->pluck('tng_payment_amounts.amount');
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
