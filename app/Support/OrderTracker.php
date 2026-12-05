<?php

namespace App\Support;

use Webkul\Sales\Contracts\Order as OrderContract;

/**
 * The four customer-facing steps of an order (placed, packed, shipped, delivered), read from the order
 * workflow stage, for the progress tracker on the checkout success page.
 */
class OrderTracker
{
    /**
     * Customer-facing steps, in order.
     */
    public const STEPS = ['placed', 'packed', 'shipped', 'delivered'];

    /**
     * Workflow stages that complete each step after "placed".
     */
    public const REACHED_BY = [
        'packed' => ['ready_to_ship', 'handed_to_courier', 'in_transit', 'out_for_delivery', 'failed_to_deliver', 'delivered'],
        'shipped' => ['handed_to_courier', 'in_transit', 'out_for_delivery', 'failed_to_deliver', 'delivered'],
        'delivered' => ['delivered'],
    ];

    /**
     * Each step with whether it is done, the current one or still to come.
     *
     * @return array<int, array{key: string, state: string}>
     */
    public static function steps(OrderContract $order): array
    {
        $stage = OrderWorkflow::supports($order) ? OrderWorkflow::current($order) : null;

        $done = array_map(
            fn (string $step) => $step === 'placed' || in_array($stage, self::REACHED_BY[$step], true),
            self::STEPS,
        );

        $current = array_search(false, $done, true);

        return array_map(fn (string $step, int $index) => [
            'key' => $step,
            'state' => $done[$index] ? 'done' : ($index === $current ? 'current' : 'upcoming'),
        ], self::STEPS, array_keys(self::STEPS));
    }
}
