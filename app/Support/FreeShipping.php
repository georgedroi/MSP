<?php

namespace App\Support;

use Webkul\CartRule\Repositories\CartRuleRepository;
use Webkul\Checkout\Contracts\Cart as CartContract;
use Webkul\Shipping\Carriers\ZoneRate;

/**
 * Free-delivery progress for the cart page and mini cart, read from the zone-rate carrier: the subtotal from which
 * every zone ships free, how much is still missing, and the lowest fee charged until then. A free-shipping coupon
 * applied to the cart unlocks free delivery whatever the subtotal.
 */
class FreeShipping
{
    /**
     * Create a new instance.
     */
    public function __construct(
        protected ZoneRate $carrier,
        protected CartRuleRepository $cartRuleRepository
    ) {}

    /**
     * The progress for a cart, unlocked with the coupon code named when a free-shipping cart rule applies to it.
     *
     * @return array{threshold: float|null, remaining: float, unlocked: bool, progress: float, fee_from: float|null, coupon: string|null, by_rule: bool}|null
     */
    public function forCart(CartContract $cart): ?array
    {
        $progress = $this->forSubtotal((float) $cart->base_sub_total);

        if (! $this->hasFreeShippingRule($cart)) {
            return $progress === null ? null : $progress + ['coupon' => null, 'by_rule' => false];
        }

        return [
            'threshold' => $progress['threshold'] ?? null,
            'remaining' => 0.0,
            'unlocked' => true,
            'progress' => 100.0,
            'fee_from' => 0.0,
            'coupon' => $cart->coupon_code ?: null,
            'by_rule' => true,
        ];
    }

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

    /**
     * Tell whether a cart rule with free shipping is applied to the cart.
     */
    protected function hasFreeShippingRule(CartContract $cart): bool
    {
        $ruleIds = array_filter(array_map('intval', explode(',', (string) $cart->applied_cart_rule_ids)));

        if (! $ruleIds) {
            return false;
        }

        return $this->cartRuleRepository
            ->scopeQuery(fn ($query) => $query->whereIn('id', $ruleIds)->where('free_shipping', 1)->where('status', 1))
            ->count() > 0;
    }
}
