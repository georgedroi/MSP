<?php

use MSP\AdminTheme\Providers\AdminThemeServiceProvider;
use Webkul\CartRule\Models\CartRule;
use Webkul\CartRule\Models\CartRuleCoupon;
use Webkul\User\Models\Admin;
use Webkul\User\Models\Role;

use function Pest\Laravel\get;
use function Pest\Laravel\put;

/**
 * Switches the studio admin theme on for this test.
 */
function mspPromoStudio(): void
{
    config(['msp-admin-theme.theme' => 'studio']);

    AdminThemeServiceProvider::useStudioViews();
}

/**
 * A cart promotion with the given fields and, when a code is given, its primary coupon.
 */
function mspPromo(array $fields, ?string $code = null): CartRule
{
    $rule = CartRule::factory()->afterCreating(function (CartRule $rule) {
        $rule->cart_rule_customer_groups()->sync([1, 2, 3]);
        $rule->cart_rule_channels()->sync([1]);
    })->create($fields);

    if ($code) {
        CartRuleCoupon::query()->create(['cart_rule_id' => $rule->id, 'code' => $code, 'is_primary' => 1, 'usage_limit' => 0, 'usage_per_customer' => 0, 'times_used' => 0, 'type' => 0]);
    }

    return $rule;
}

/**
 * Promotion ids on the studio page for a tab.
 */
function mspPromoListed(string $tab): array
{
    preg_match_all('/data-promotion="(\d+)"/', get(route('admin.seller_workspace.promotions', ['tab' => $tab]))->assertOk()->getContent(), $ids);

    return array_map('intval', $ids[1]);
}

it('keeps the classic promotions page while the studio theme is off', function () {
    $this->loginAsAdmin();

    expect(get(route('admin.seller_workspace.promotions'))->assertOk()->getContent())->not->toContain('data-msp-promotions');
});

it('sorts promotions into running, scheduled and ended and says what each one gives', function () {
    mspPromoStudio();
    $this->loginAsAdmin();

    $running = mspPromo(['name' => 'Ten off', 'action_type' => 'by_percent', 'discount_amount' => 10, 'times_used' => 3, 'uses_per_coupon' => 50, 'ends_till' => now()->addMonth()], 'TENOFF');
    $shipping = mspPromo(['name' => 'Ship free', 'action_type' => 'by_percent', 'discount_amount' => 0, 'free_shipping' => 1, 'coupon_type' => 0, 'uses_per_coupon' => 0]);
    $scheduled = mspPromo(['name' => 'Later', 'action_type' => 'buy_x_get_y', 'discount_step' => 2, 'discount_amount' => 1, 'coupon_type' => 0, 'starts_from' => now()->addWeek()]);
    $ended = mspPromo(['name' => 'Gone', 'action_type' => 'cart_fixed', 'discount_amount' => 20, 'ends_till' => now()->subDay()], 'GONE20');
    $off = mspPromo(['name' => 'Paused', 'action_type' => 'by_fixed', 'discount_amount' => 5, 'status' => 0], 'PAUSED');

    expect(mspPromoListed('running'))->toContain($running->id, $shipping->id, $off->id)->not->toContain($scheduled->id, $ended->id)
        ->and(mspPromoListed('scheduled'))->toBe([$scheduled->id])
        ->and(mspPromoListed('ended'))->toBe([$ended->id]);

    $html = get(route('admin.seller_workspace.promotions', ['tab' => 'all']))->getContent();

    expect($html)->toContain('10% off')
        ->toContain('TENOFF')
        ->toContain('3 of 50')
        ->toContain('Free shipping')
        ->toContain('Buy 2, get 1 free')
        ->toContain('off the order')
        ->toContain('data-state="off"')
        ->toContain('data-state="ended"')
        ->toContain('href="'.route('admin.marketing.promotions.cart_rules.copy', $running->id).'"');

    preg_match('/data-promotion="'.$ended->id.'".*?<\/article>/s', $html, $card);

    expect($card[0])->not->toContain('role="switch"');
});

it('switches a promotion off and on without touching its channels, groups or coupon', function () {
    mspPromoStudio();
    $this->loginAsAdmin();

    $rule = mspPromo(['name' => 'Ten off', 'action_type' => 'by_percent', 'discount_amount' => 10], 'TENOFF');

    put(route('admin.msp_studio.promotions.status', $rule->id), ['status' => 0])->assertRedirect();

    expect((bool) $rule->fresh()->status)->toBeFalse()
        ->and($rule->fresh()->cart_rule_channels()->count())->toBe(1)
        ->and($rule->fresh()->cart_rule_customer_groups()->count())->toBe(3)
        ->and(CartRuleCoupon::query()->where('cart_rule_id', $rule->id)->value('code'))->toBe('TENOFF');

    put(route('admin.msp_studio.promotions.status', $rule->id), ['status' => 1])->assertRedirect();

    expect((bool) $rule->fresh()->status)->toBeTrue();

    put(route('admin.msp_studio.promotions.status', $rule->id), ['status' => 'maybe'])->assertSessionHasErrors('status');
});

it('refuses the switch to a role that may not edit promotions', function () {
    mspPromoStudio();

    $rule = mspPromo(['name' => 'Ten off', 'action_type' => 'by_percent', 'discount_amount' => 10]);

    $role = Role::factory()->create(['permission_type' => 'custom', 'permissions' => ['marketing', 'marketing.promotions', 'marketing.promotions.workspace', 'marketing.promotions.cart_rules']]);

    $this->loginAsAdmin(Admin::factory()->create(['role_id' => $role->id]));

    expect(get(route('admin.seller_workspace.promotions'))->assertOk()->getContent())->not->toContain('role="switch"');

    put(route('admin.msp_studio.promotions.status', $rule->id), ['status' => 0])->assertUnauthorized();

    expect((bool) $rule->fresh()->status)->toBeTrue();
});
