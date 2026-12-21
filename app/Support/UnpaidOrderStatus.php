<?php

namespace App\Support;

use Webkul\Sales\Contracts\Order as OrderContract;

/**
 * The staff-only status of an unpaid order by its age: Just in, Still Thinking, then Cold, and Auto-Cancelled once the
 * store has cancelled it for not being paid in time. Customers keep seeing the order's own stage.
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
     * Unpaid for most of the day, next to be cancelled.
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
            $order->created_at->gt(now()->subHours(self::hours('cold'))) => self::STILL_THINKING,
            default => self::COLD,
        };
    }

    /**
     * Hours after which an unpaid order becomes still_thinking, cold or cancel.
     */
    public static function hours(string $step): int
    {
        return (int) config('manpleasure-orders.unpaid_hours.'.$step);
    }
}
