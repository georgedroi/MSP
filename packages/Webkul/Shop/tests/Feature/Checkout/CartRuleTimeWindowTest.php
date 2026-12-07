<?php

use Illuminate\Support\Carbon;
use Webkul\CartRule\Helpers\CartRule as CartRuleHelper;
use Webkul\CartRule\Models\CartRule;

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * A coupon rule for the current channel and every customer group, active between the given times.
 */
function timedCouponRule(?string $startsFrom, ?string $endsTill): CartRule
{
    $rule = CartRule::factory()->create([
        'name' => 'Timed coupon',
        'coupon_type' => 1,
        'action_type' => 'by_percent',
        'discount_amount' => 10,
        'status' => 1,
        'starts_from' => $startsFrom,
        'ends_till' => $endsTill,
    ]);

    $rule->cart_rule_channels()->attach([core()->getCurrentChannel()->id]);
    $rule->cart_rule_customer_groups()->attach([1, 2, 3]);

    return $rule;
}

it('offers a coupon from the minute it starts and stops it at the minute it ends', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 14:40:00'));

    $started = timedCouponRule('2026-12-08 14:30:00', null);
    $notYet = timedCouponRule('2026-12-08 14:50:00', null);
    $ended = timedCouponRule(null, '2026-12-08 14:20:00');
    $running = timedCouponRule('2026-12-08 14:00:00', '2026-12-08 14:45:00');

    $ids = app(CartRuleHelper::class)->getCartRuleQuery()->pluck('cart_rules.id')->all();

    expect($ids)->toContain($started->id)
        ->toContain($running->id)
        ->not->toContain($notYet->id)
        ->not->toContain($ended->id);
});
