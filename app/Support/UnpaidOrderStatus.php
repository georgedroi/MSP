<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Webkul\Sales\Contracts\Order as OrderContract;

/**
 * The payment deadline of an unpaid order and its staff-only status: Just in, Still Thinking, then Cold as the
 * deadline comes near, and Expired once the store has cancelled it for not being paid in time. Customers see the
 * deadline and the order's own stage.
 */
class UnpaidOrderStatus
{
    /**
     * Placed a short while ago.
     */
    public const JUST_IN = 'unpaid_just_in';

    /**
     * Unpaid for a few hours.
     */
    public const STILL_THINKING = 'unpaid_still_thinking';

    /**
     * Close to its payment deadline or past it, next to be cancelled.
     */
    public const COLD = 'unpaid_cold';

    /**
     * Workflow stage kept on an order the store cancelled for not being paid in time.
     */
    public const AUTO_CANCELLED = 'auto_cancelled';

    /**
     * The ages an unpaid order goes through, youngest first; the order list can be filtered to each.
     */
    public const AGES = [self::JUST_IN, self::STILL_THINKING, self::COLD];

    /**
     * Each status and the colour of its label.
     */
    public const TONES = [
        self::JUST_IN => 'ok',
        self::STILL_THINKING => 'gold',
        self::COLD => 'wine',
        self::AUTO_CANCELLED => 'neutral',
    ];

    /**
     * The status to show staff for an order at the given stage; any stage other than unpaid or auto-cancelled is
     * returned as it is.
     */
    public static function key(OrderContract $order, string $stage): string
    {
        if ($stage === 'cancelled' && $order->workflow_status === self::AUTO_CANCELLED) {
            return self::AUTO_CANCELLED;
        }

        if ($stage !== 'awaiting_payment' || ! $order->created_at) {
            return $stage;
        }

        return match (true) {
            $order->created_at->gt(now()->subHours(self::hours('still_thinking'))) => self::JUST_IN,
            $order->created_at->gt(self::coldUntil()) => self::STILL_THINKING,
            default => self::COLD,
        };
    }

    /**
     * When the customer must have paid an order that is still waiting for payment, or null when the order has no
     * deadline.
     */
    public static function payBy(OrderContract $order): ?Carbon
    {
        if (! self::cancels() || ! $order->created_at || ! OrderWorkflow::supports($order) || OrderWorkflow::current($order) !== 'awaiting_payment') {
            return null;
        }

        $placedAt = Carbon::parse($order->created_at);
        $day = $placedAt->hour < self::deadline('late_hour') ? $placedAt : $placedAt->copy()->addDay();

        return $day->copy()->setTime(self::deadline('pay_by_hour'), 0);
    }

    /**
     * Whether the store cancels orders that are not paid by their deadline.
     */
    public static function cancels(): bool
    {
        return (bool) config('manpleasure-orders.payment_deadline.cancel');
    }

    /**
     * The latest time an order can have been placed to be cancelled now: its deadline and the grace period are over.
     */
    public static function cancelUntil(): Carbon
    {
        return self::placedUntil(now()->subMinutes(self::deadline('grace_minutes')));
    }

    /**
     * The latest time an order can have been placed to be Cold now. Never later than the end of Just in.
     */
    public static function coldUntil(): Carbon
    {
        return self::placedUntil(now()->addHours(self::hours('cold_before_deadline')))
            ->min(now()->subHours(self::hours('still_thinking')));
    }

    /**
     * The latest time an order can have been placed for its payment deadline to be at or before the given moment.
     */
    protected static function placedUntil(CarbonInterface $moment): Carbon
    {
        $deadline = Carbon::parse($moment)->setTime(self::deadline('pay_by_hour'), 0);

        if ($deadline->gt($moment)) {
            $deadline->subDay();
        }

        return $deadline->setTime(self::deadline('late_hour'), 0)->subSecond();
    }

    /**
     * One number of the payment deadline: late_hour, pay_by_hour or grace_minutes.
     */
    protected static function deadline(string $key): int
    {
        return (int) config('manpleasure-orders.payment_deadline.'.$key);
    }

    /**
     * The configured hours for still_thinking, cold_before_deadline or attention.
     */
    public static function hours(string $step): int
    {
        return (int) config('manpleasure-orders.unpaid_hours.'.$step);
    }
}
