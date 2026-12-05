<?php

namespace App\Support;

use Webkul\Shipping\Carriers\ZoneRate;

/**
 * Free-delivery progress for the cart page and mini cart, read from the zone-rate carrier: the subtotal from which
 * every zone ships free, how much is still missing, and the lowest fee charged until then.
 */
class FreeShipping
{
    /**
     * Create a new instance.
     */
    public function __construct(protected ZoneRate $carrier) {}

    /**
     * The progress for an order subtotal, or null when zone rate is off or some zone never ships free.
     *
     * @return array{threshold: float, remaining: float, unlocked: bool, progress: float, fee_from: float|null}|null
     */
    public function forSubtotal(float $subtotal): ?array
    {
        if (! $this->carrier->isAvailable()) {
            return null;
        }

        $table = $this->carrier->getTable();

        $threshold = $table->freeFrom();

        if (! $threshold) {
            return null;
        }

        $subtotal = round(max($subtotal, 0), 2);

        $remaining = max(round($threshold - $subtotal, 2), 0.0);

        return [
            'threshold' => $threshold,
            'remaining' => $remaining,
            'unlocked' => $remaining <= 0,
            'progress' => min(round($subtotal / $threshold * 100, 2), 100.0),
            'fee_from' => $remaining <= 0 ? 0.0 : $table->lowestRate($subtotal),
        ];
    }
}
