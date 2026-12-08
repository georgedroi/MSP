<?php

use Webkul\CartRule\Models\CartRule;
use Webkul\CartRule\Models\CartRuleCoupon;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    $this->loginAsAdmin();
});

/**
 * The fields the promotion form posts for a 10% coupon with a minimum spend.
 */
function promoFormPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'SAVE10 - 10% off',
        'description' => '',
        'msp_offer' => 'percent',
        'msp_name_touched' => 0,
        'coupon_type' => 1,
        'use_auto_generation' => 0,
        'coupon_code' => 'SAVE10',
        'uses_per_coupon' => '',
        'usage_per_customer' => 1,
        'action_type' => 'by_percent',
        'discount_amount' => 10,
        'discount_step' => 0,
        'discount_quantity' => 0,
        'free_shipping' => 0,
        'apply_to_shipping' => 0,
        'end_other_rules' => 0,
        'condition_type' => 1,
        'starts_from' => '',
        'ends_till' => now()->addDays(30)->format('Y-m-d').' 23:59:00',
        'customer_groups' => [1, 2, 3],
        'channels' => [1],
        'status' => 1,
        'conditions' => [
            ['attribute' => 'cart|base_sub_total', 'operator' => '>=', 'attribute_type' => 'price', 'value' => '100'],
        ],
    ], $overrides);
}

it('serves the new form on create and the original form with classic=1', function () {
    get(route('admin.marketing.promotions.cart_rules.create'))
        ->assertOk()
        ->assertSee('v-msp-promo-form', false);

    get(route('admin.marketing.promotions.cart_rules.create', ['classic' => 1]))
        ->assertOk()
        ->assertDontSee('v-msp-promo-form-template', false);
});

it('saves a 10% coupon with a minimum spend, then reloads and resaves it as automatic free shipping', function () {
    post(route('admin.marketing.promotions.cart_rules.store'), promoFormPayload())
        ->assertRedirect(route('admin.marketing.promotions.cart_rules.index'))
        ->assertSessionHasNoErrors();

    $rule = CartRule::query()->where('name', 'SAVE10 - 10% off')->firstOrFail();

    expect($rule->coupon_type)->toBe(1)
        ->and((float) $rule->discount_amount)->toBe(10.0)
        ->and($rule->usage_per_customer)->toBe(1)
        ->and($rule->conditions)->toBe([['attribute' => 'cart|base_sub_total', 'operator' => '>=', 'attribute_type' => 'price', 'value' => '100']])
        ->and(CartRuleCoupon::query()->where('cart_rule_id', $rule->id)->value('code'))->toBe('SAVE10');

    get(route('admin.marketing.promotions.cart_rules.edit', $rule->id))
        ->assertOk()
        ->assertSee('"code":"SAVE10"', false)
        ->assertSee('"minSpend":"100"', false)
        ->assertSee('"usagePerCustomer":"1"', false)
        ->assertSee('"offer":"percent"', false);

    put(route('admin.marketing.promotions.cart_rules.update', $rule->id), array_diff_key(promoFormPayload([
        'name' => 'Free shipping',
        'msp_offer' => 'free_shipping',
        'coupon_type' => 0,
        'coupon_code' => '',
        'discount_amount' => 0,
        'free_shipping' => 1,
        'conditions' => [],
    ]), ['use_auto_generation' => true]))->assertRedirect(route('admin.marketing.promotions.cart_rules.index'))->assertSessionHasNoErrors();

    $rule->refresh();

    expect($rule->coupon_type)->toBe(0)
        ->and($rule->free_shipping)->toBe(1)
        ->and((float) $rule->discount_amount)->toBe(0.0);

    get(route('admin.marketing.promotions.cart_rules.edit', $rule->id))
        ->assertOk()
        ->assertSee('"offer":"free_shipping"', false)
        ->assertSee('"couponMode":"auto"', false);
});

it('reports whether a coupon code is taken, ignoring the edited rule itself', function () {
    post(route('admin.marketing.promotions.cart_rules.store'), promoFormPayload())->assertRedirect();

    $rule = CartRule::query()->where('name', 'SAVE10 - 10% off')->firstOrFail();

    getJson(route('msp.promo_form.check_code', ['code' => 'SAVE10']))
        ->assertOk()
        ->assertJson(['available' => false, 'used_by' => 'SAVE10 - 10% off']);

    getJson(route('msp.promo_form.check_code', ['code' => 'SAVE10', 'rule' => $rule->id]))
        ->assertJson(['available' => true]);

    getJson(route('msp.promo_form.check_code', ['code' => 'NEWCODE']))
        ->assertJson(['available' => true]);
});
