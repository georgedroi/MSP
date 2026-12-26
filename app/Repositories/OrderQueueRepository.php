<?php

namespace App\Repositories;

use App\Support\OrderWorkflow;
use App\Support\UnpaidOrderStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Webkul\RMA\Enums\DefaultRMAStatusEnum;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\RefundRepository;

/**
 * Keep dashboard queues and order filters consistent with manual payment workflow stages.
 */
class OrderQueueRepository extends OrderRepository
{
    /**
     * Operational queues shared by the dashboard and order list.
     */
    public const QUEUES = [
        'awaiting_payment' => 'admin::executive-layout.unpaid',
        'to_verify' => 'admin::order-status.to-verify',
        'to_ship' => 'admin::order-status.to-ship',
        'shipping' => 'admin::order-status.shipping',
        'failed_delivery' => 'admin::order-status.failed-to-deliver',
        'delivered' => 'admin::order-status.delivered',
        'returns' => 'admin::order-status.to-return-refund',
        'void' => 'admin::order-status.void',
    ];

    /**
     * Workflow stages listed in the dashboard task list, by group.
     */
    public const WORKFLOW_TASKS = [
        'task-payments' => ['awaiting_verification', 'payment_clarification'],
        'task-fulfilment' => ['confirmed', 'packing', 'ready_to_ship', 'out_for_delivery'],
    ];

    /**
     * Order list periods: key and the number of days before today the period starts.
     */
    public const PERIODS = ['today' => 0, '7d' => 6, '30d' => 29];

    /**
     * Count each task list stage using the same constraints as the order list workflow filter.
     */
    public function workflowCounts(): array
    {
        $stages = array_merge(...array_values(self::WORKFLOW_TASKS));

        $counts = $this->model->newQuery()
            ->whereNotIn('orders.status', [Order::STATUS_CANCELED, Order::STATUS_CLOSED, Order::STATUS_FRAUD])
            ->whereIn(DB::raw($this->workflowStatusExpression()), $stages)
            ->selectRaw($this->workflowStatusExpression().' as resolved_workflow_status, COUNT(*) as total')
            ->groupBy('resolved_workflow_status')
            ->pluck('total', 'resolved_workflow_status');

        return collect($stages)->mapWithKeys(fn ($stage) => [$stage => (int) ($counts[$stage] ?? 0)])->all();
    }

    /**
     * Keep only open orders at one resolved stage, as the task list counts them.
     */
    public function constrainWorkflow(Builder|EloquentBuilder $query, string $stage): Builder|EloquentBuilder
    {
        if (! in_array($stage, ['awaiting_payment', 'awaiting_verification', 'payment_clarification', ...array_keys(OrderWorkflow::TRANSITIONS), 'delivered'], true)) {
            return $query;
        }

        return $query->whereNotIn('orders.status', [Order::STATUS_CANCELED, Order::STATUS_CLOSED, Order::STATUS_FRAUD])
            ->whereRaw($this->workflowStatusExpression().' = ?', [$stage]);
    }

    /**
     * Narrow the order list by search text (order number, customer name, email, phone or AWB), payment method and period.
     */
    public function constrainFilters(Builder|EloquentBuilder $query, ?string $search, ?string $payment = null, ?string $period = null): Builder|EloquentBuilder
    {
        if ($search !== null && $search !== '') {
            $term = '%'.addcslashes($search, '\\%_').'%';

            $query->where(fn ($query) => $query
                ->where('orders.increment_id', 'like', $term)
                ->orWhere('orders.customer_first_name', 'like', $term)
                ->orWhere('orders.customer_last_name', 'like', $term)
                ->orWhere('orders.customer_email', 'like', $term)
                ->orWhereExists(fn ($query) => $query->selectRaw('1')->from('addresses')
                    ->whereColumn('addresses.order_id', 'orders.id')
                    ->where('addresses.phone', 'like', $term))
                ->orWhereExists(fn ($query) => $query->selectRaw('1')->from('shipments')
                    ->whereColumn('shipments.order_id', 'orders.id')
                    ->where('shipments.track_number', 'like', $term)));
        }

        if ($payment !== null && $payment !== '') {
            $query->whereExists(fn ($query) => $query->selectRaw('1')->from('order_payment')
                ->whereColumn('order_payment.order_id', 'orders.id')
                ->where('order_payment.method', $payment));
        }

        if ($period !== null && array_key_exists($period, self::PERIODS)) {
            $query->where('orders.created_at', '>=', now()->startOfDay()->subDays(self::PERIODS[$period]));
        }

        return $query;
    }

    /**
     * Keep only the orders of the customer who placed the given order: the same account or, for guests too, the same
     * e-mail address.
     */
    public function constrainBuyer(Builder|EloquentBuilder $query, Order $order): Builder|EloquentBuilder
    {
        return $query->where(fn ($query) => $query
            ->where('orders.id', $order->id)
            ->when($order->customer_id, fn ($query, $id) => $query->orWhere('orders.customer_id', $id))
            ->when($order->customer_email, fn ($query, $email) => $query->orWhere('orders.customer_email', $email)));
    }

    /**
     * How many orders the customer who placed the given order has made, and what they paid less refunds.
     *
     * @return array{name: string, orders: int, paid: float}
     */
    public function buyerSummary(Order $order): array
    {
        $totals = $this->constrainBuyer($this->model->newQuery(), $order)
            ->selectRaw('COUNT(*) as orders, SUM(COALESCE(base_grand_total_invoiced, 0) - COALESCE(base_grand_total_refunded, 0)) as paid')
            ->toBase()
            ->first();

        return [
            'name' => trim($order->customer_first_name.' '.$order->customer_last_name),
            'orders' => (int) $totals->orders,
            'paid' => (float) $totals->paid,
        ];
    }

    /**
     * Sort a queue newest first; in the void queue, orders whose refund still has to be sent come before the others.
     */
    public function orderQueue(Builder|EloquentBuilder $query, ?string $queue): Builder|EloquentBuilder
    {
        if ($queue === 'void') {
            $query->orderByDesc(fn ($query) => $query->selectRaw('COUNT(*)')->from('refunds')
                ->whereColumn('refunds.order_id', 'orders.id')
                ->where('refunds.payback_status', RefundRepository::PAYBACK_DUE));
        }

        return $query->orderByDesc('orders.id');
    }

    /**
     * Ids of the orders in a queue, sorted like the order list, for the order page's previous and next arrows.
     *
     * @return array<int, int>
     */
    public function queueIds(string $queue, int $limit = 500): array
    {
        return $this->orderQueue($this->constrainQueue($this->model->newQuery(), $queue), $queue)
            ->limit($limit)
            ->pluck('orders.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * The id of the newest order, or 0 when there is none.
     */
    public function latestOrderId(): int
    {
        return (int) $this->model->newQuery()->max('orders.id');
    }

    /**
     * Count the orders placed after the order with the given id.
     */
    public function countNewerThan(int $orderId): int
    {
        return $this->model->newQuery()->where('orders.id', '>', $orderId)->count();
    }

    /**
     * The orders placed after the order with the given id, newest first.
     *
     * @return Collection<int, Order>
     */
    public function newerThan(int $orderId, int $limit): Collection
    {
        return $this->model->newQuery()->where('orders.id', '>', $orderId)->orderByDesc('orders.id')->limit($limit)->get();
    }

    /**
     * The queue an order is worked from, chosen by its workflow stage.
     */
    public function queueFor(string $stage): ?string
    {
        return match ($stage) {
            'awaiting_payment' => 'awaiting_payment',
            'awaiting_verification' => 'to_verify',
            'confirmed', 'packing', 'ready_to_ship' => 'to_ship',
            'handed_to_courier', 'in_transit', 'out_for_delivery' => 'shipping',
            'failed_to_deliver' => 'failed_delivery',
            'delivered' => 'delivered',
            OrderWorkflow::VOID => 'void',
            default => null,
        };
    }

    /**
     * Count each queue using the same constraints as its destination page.
     */
    public function queueCounts(): array
    {
        $counts = [];

        foreach (array_keys(self::QUEUES) as $queue) {
            $counts[$queue] = $this->constrainQueue($this->model->newQuery(), $queue)->count();
        }

        return $counts;
    }

    /**
     * Count the orders still awaiting payment that were placed more than the given number of hours ago.
     */
    public function awaitingPaymentOlderThan(int $hours): int
    {
        return $this->constrainQueue($this->model->newQuery(), 'awaiting_payment')
            ->where('orders.created_at', '<', now()->subHours($hours))
            ->count();
    }

    /**
     * Count the unpaid queue by age: Just in, Still Thinking and Cold.
     *
     * @return array<string, int>
     */
    public function unpaidAgeCounts(): array
    {
        $total = $this->constrainQueue($this->model->newQuery(), 'awaiting_payment')->count();
        $thinking = $this->unpaidPlacedUntil(now()->subHours(UnpaidOrderStatus::hours('still_thinking')));
        $cold = $this->unpaidPlacedUntil(UnpaidOrderStatus::coldUntil());

        return [
            UnpaidOrderStatus::JUST_IN => $total - $thinking,
            UnpaidOrderStatus::STILL_THINKING => $thinking - $cold,
            UnpaidOrderStatus::COLD => $cold,
        ];
    }

    /**
     * Keep only the unpaid orders of one age, Just in, Still Thinking or Cold, counted as unpaidAgeCounts() counts them.
     */
    public function constrainUnpaidAge(Builder|EloquentBuilder $query, string $age): Builder|EloquentBuilder
    {
        if (! in_array($age, UnpaidOrderStatus::AGES, true)) {
            return $query;
        }

        $thinking = now()->subHours(UnpaidOrderStatus::hours('still_thinking'));
        $cold = UnpaidOrderStatus::coldUntil();

        $this->constrainQueue($query, 'awaiting_payment');

        return match ($age) {
            UnpaidOrderStatus::JUST_IN => $query->where('orders.created_at', '>', $thinking),
            UnpaidOrderStatus::STILL_THINKING => $query->where('orders.created_at', '<=', $thinking)->where('orders.created_at', '>', $cold),
            UnpaidOrderStatus::COLD => $query->where('orders.created_at', '<=', $cold),
        };
    }

    /**
     * Ids of the manual payment orders placed up to the given time that still await payment, oldest first.
     *
     * @return array<int, int>
     */
    public function unpaidIdsPlacedUntil(CarbonInterface $placedUntil): array
    {
        return $this->constrainWorkflow($this->constrainQueue($this->model->newQuery(), 'awaiting_payment'), 'awaiting_payment')
            ->where('orders.created_at', '<=', $placedUntil)
            ->orderBy('orders.id')
            ->pluck('orders.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Cancel one order placed up to the given time for not being paid by its deadline and mark it as cancelled by the store. The order is
     * locked and checked again first, so a payment or slip that arrives at the same moment wins.
     */
    public function cancelUnpaid(int $orderId, CarbonInterface $placedUntil): bool
    {
        return DB::transaction(function () use ($orderId, $placedUntil) {
            $order = $this->model->newQuery()->lockForUpdate()->with(['payment', 'items'])->find($orderId);

            if (
                ! $order
                || ! in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_PENDING_PAYMENT], true)
                || ! OrderWorkflow::supports($order)
                || OrderWorkflow::current($order) !== 'awaiting_payment'
                || $order->created_at->gt($placedUntil)
                || ! $order->canCancel()
            ) {
                return false;
            }

            $order->forceFill(['workflow_status' => UnpaidOrderStatus::AUTO_CANCELLED])->save();

            return $this->cancel($order);
        });
    }

    /**
     * Cancel one unpaid order for staff and mark it as void. The order is locked and checked again first, so a payment
     * or slip that arrives at the same moment wins.
     */
    public function voidUnpaid(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId) {
            $order = $this->model->newQuery()->lockForUpdate()->with(['payment', 'items'])->find($orderId);

            if (! $order || OrderWorkflow::current($order) !== 'awaiting_payment' || ! $order->canCancel(true)) {
                return false;
            }

            $order->forceFill(['workflow_status' => OrderWorkflow::VOID])->save();

            return $this->cancel($order, true);
        });
    }

    /**
     * Cancel one order for staff. An order nothing was invoiced on is marked as void; one that is partly invoiced stays
     * open for its invoiced items, so it keeps its stage.
     */
    public function cancelByStaff(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId) {
            $order = $this->model->newQuery()->lockForUpdate()->with(['payment', 'items'])->findOrFail($orderId);

            if (! $order->canCancel(true)) {
                return false;
            }

            if (! $order->items->contains(fn ($item) => $item->qty_invoiced > 0)) {
                $order->forceFill(['workflow_status' => OrderWorkflow::VOID])->save();
            }

            return $this->cancel($order, true);
        });
    }

    /**
     * Count the unpaid queue's orders placed up to the given time.
     */
    protected function unpaidPlacedUntil(CarbonInterface $placedUntil): int
    {
        return $this->constrainQueue($this->model->newQuery(), 'awaiting_payment')
            ->where('orders.created_at', '<=', $placedUntil)
            ->count();
    }

    /**
     * Apply operational stages while keeping invoice completion separate from delivery. Orders the store cancelled for
     * not being paid in time (Expired), and orders staff voided, need no work, so they are only in the void queue.
     */
    public function constrainQueue(Builder|EloquentBuilder $query, string $queue): Builder|EloquentBuilder
    {
        if (! array_key_exists($queue, self::QUEUES)) {
            return $query;
        }

        if ($queue === 'void') {
            return $query->whereIn('orders.status', [Order::STATUS_CANCELED, Order::STATUS_CLOSED])
                ->whereIn('orders.workflow_status', [UnpaidOrderStatus::AUTO_CANCELLED, OrderWorkflow::VOID]);
        }

        if ($queue === 'returns') {
            return $query->where(fn ($query) => $query
                ->where(fn ($query) => $query
                    ->whereIn('orders.status', [Order::STATUS_CANCELED, Order::STATUS_CLOSED])
                    ->where(fn ($query) => $query->whereNull('orders.workflow_status')->orWhereNotIn('orders.workflow_status', [UnpaidOrderStatus::AUTO_CANCELLED, OrderWorkflow::VOID])))
                ->orWhereExists(fn ($query) => $query->selectRaw('1')->from('rma')
                    ->whereColumn('rma.order_id', 'orders.id')
                    ->whereNotIn('rma.rma_status_id', [
                        DefaultRMAStatusEnum::RECEIVED_PACKAGE->value,
                        DefaultRMAStatusEnum::SOLVED->value,
                        DefaultRMAStatusEnum::DECLINED->value,
                        DefaultRMAStatusEnum::ITEM_CANCELED->value,
                        DefaultRMAStatusEnum::CANCELED->value,
                    ])));
        }

        $query->whereNotIn('orders.status', [Order::STATUS_CANCELED, Order::STATUS_CLOSED, Order::STATUS_FRAUD]);
        $workflow = DB::raw($this->workflowStatusExpression());

        return match ($queue) {
            'awaiting_payment' => $query->whereIn('orders.status', [Order::STATUS_PENDING, Order::STATUS_PENDING_PAYMENT])
                ->where(fn ($query) => $query->whereNull($workflow)->orWhere($workflow, 'awaiting_payment')),
            'to_ship' => $query->where(fn ($query) => $query
                ->whereIn($workflow, ['confirmed', 'packing', 'ready_to_ship'])
                ->orWhere(fn ($query) => $query->whereNull($workflow)
                    ->where('orders.status', Order::STATUS_PROCESSING)
                    ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('shipments')->whereColumn('shipments.order_id', 'orders.id')))),
            'shipping' => $query->where(fn ($query) => $query
                ->whereIn($workflow, ['handed_to_courier', 'in_transit', 'out_for_delivery'])
                ->orWhere(fn ($query) => $query->whereNull($workflow)
                    ->whereIn('orders.status', [Order::STATUS_PROCESSING, Order::STATUS_COMPLETED])
                    ->whereExists(fn ($query) => $query->selectRaw('1')->from('shipments')->whereColumn('shipments.order_id', 'orders.id')))),
            'to_verify' => $query->where($workflow, 'awaiting_verification'),
            'failed_delivery' => $query->where($workflow, 'failed_to_deliver'),
            'delivered' => $query->where($workflow, 'delivered'),
        };
    }

    /**
     * Resolve legacy manual payment stages for filtering and counting without loading orders individually.
     */
    public function workflowStatusExpression(): string
    {
        $grammar = $this->model->getConnection()->getQueryGrammar();
        $orders = $grammar->wrapTable('orders');
        $payments = $grammar->wrapTable('order_payment');
        $receipts = $grammar->wrapTable('payment_receipts');
        $shipments = $grammar->wrapTable('shipments');
        $methods = implode(', ', array_map(fn ($method) => "'".$method."'", OrderWorkflow::PAYMENT_METHODS));

        return <<<SQL
            COALESCE(NULLIF({$orders}.workflow_status, ''), CASE
                WHEN EXISTS (SELECT 1 FROM {$payments} WHERE {$payments}.order_id = {$orders}.id AND {$payments}.method IN ({$methods})) THEN CASE
                    WHEN {$orders}.base_grand_total_invoiced > 0 AND {$orders}.base_grand_total - {$orders}.base_grand_total_invoiced <= 0.01 THEN CASE
                        WHEN EXISTS (SELECT 1 FROM {$shipments} WHERE {$shipments}.order_id = {$orders}.id) THEN 'handed_to_courier'
                        ELSE 'confirmed'
                    END
                    ELSE CASE (SELECT {$receipts}.status FROM {$receipts} WHERE {$receipts}.order_id = {$orders}.id ORDER BY {$receipts}.id DESC LIMIT 1)
                        WHEN 'pending' THEN 'awaiting_verification'
                        WHEN 'rejected' THEN 'payment_clarification'
                        WHEN 'approved' THEN 'confirmed'
                        ELSE 'awaiting_payment'
                    END
                END
            END)
            SQL;
    }
}
