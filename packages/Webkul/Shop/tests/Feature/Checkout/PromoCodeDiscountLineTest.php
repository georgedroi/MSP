<?php

use Webkul\CartRule\Models\CartRule;
use Webkul\CartRule\Repositories\CartRuleCouponRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/**
 * Create an active cart rule for the current channel and every customer group.
 */
function promoLineRule(string $name, float $percent, bool $withCoupon): CartRule
{
    $rule = CartRule::factory()->create([
        'name' => $name,
        'coupon_type' => $withCoupon ? 1 : 0,
        'use_auto_generation' => 0,
        'action_type' => 'by_percent',
        'discount_amount' => $percent,
        'status' => 1,
        'starts_from' => null,
        'ends_till' => null,
        'sort_order' => $withCoupon ? 2 : 1,
    ]);

    $rule->cart_rule_channels()->attach([core()->getCurrentChannel()->id]);
    $rule->cart_rule_customer_groups()->attach([1, 2, 3]);

    if ($withCoupon) {
        app(CartRuleCouponRepository::class)->create([
            'cart_rule_id' => $rule->id,
            'code' => $name,
            'usage_limit' => 0,
            'usage_per_customer' => 0,
            'type' => 0,
            'is_primary' => 1,
        ]);
    }

    return $rule;
}

/**
 * Put one simple product at the given price in the guest cart through the shop API.
 */
function promoLineAddToCart(float $price): void
{
    $product = (new ProductFaker([
        'attributes' => [11 => 'price', 26 => 'guest_checkout'],
        'attribute_value' => ['price' => ['float_value' => $price], 'guest_checkout' => ['boolean_value' => true]],
    ]))->getSimpleProductFactory()->create();

    postJson(route('shop.api.checkout.cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
        'is_buy_now' => 0,
    ])->assertOk();
}

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';
});

it('reports the promo code part of the discount apart from the automatic discount', function () {
    promoLineRule('AUTOHALF', 50, false);
    promoLineRule('SAVE10', 10, true);

    promoLineAddToCart(13.90);

    postJson(route('shop.api.checkout.cart.coupon.apply'), ['code' => 'SAVE10'])->assertOk();

    $data = getJson(route('shop.api.checkout.cart.index'))->assertOk()->json('data');

    expect($data['coupon_code'])->toBe('SAVE10')
        ->and((float) $data['items_discount_amount'])->toEqualWithDelta(7.645, 0.001)
        ->and((float) $data['coupon_discount_amount'])->toEqualWithDelta(0.695, 0.001);
});

it('reports no promo code discount when only the automatic promotion applies', function () {
    promoLineRule('AUTOHALF', 50, false);

    promoLineAddToCart(20);

    $data = getJson(route('shop.api.checkout.cart.index'))->assertOk()->json('data');

    expect((float) $data['items_discount_amount'])->toEqualWithDelta(10, 0.001)
        ->and((float) $data['coupon_discount_amount'])->toEqualWithDelta(0, 0.001);
});

it('clears the promo code part once the code is removed', function () {
    promoLineRule('AUTOHALF', 50, false);
    promoLineRule('SAVE10', 10, true);

    promoLineAddToCart(13.90);

    postJson(route('shop.api.checkout.cart.coupon.apply'), ['code' => 'SAVE10'])->assertOk();

    $this->deleteJson(route('shop.api.checkout.cart.coupon.remove'))->assertOk();

    $data = getJson(route('shop.api.checkout.cart.index'))->assertOk()->json('data');

    expect((float) $data['items_discount_amount'])->toEqualWithDelta(6.95, 0.001)
        ->and((float) $data['coupon_discount_amount'])->toEqualWithDelta(0, 0.001);
});

it('draws a separate promo code line in the cart summary', function () {
    promoLineAddToCart(13.90);

    $html = get(route('shop.checkout.cart.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('money(couponDiscount)')
        ->toContain('money(automaticDiscount)')
        ->toContain('class="msp-total-row is-discount is-promo"')
        ->toContain('<dt>Merchandise Subtotal</dt>')
        ->toContain('<dt>MSP Discount</dt>')
        ->toMatch('/is-promo"[\s\S]*?<dt>\s*Merchandise Discount/');
});

it('lets a Buy Now shopper enter a promo code on the checkout page', function () {
    promoLineRule('BUYNOW10', 10, true);

    $product = (new ProductFaker([
        'attributes' => [11 => 'price', 26 => 'guest_checkout'],
        'attribute_value' => ['price' => ['float_value' => 100], 'guest_checkout' => ['boolean_value' => true]],
    ]))->getSimpleProductFactory()->create();

    $redirect = postJson(route('shop.api.checkout.cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
        'is_buy_now' => 1,
    ])->assertOk()->json('redirect');

    expect($redirect)->toBe(route('shop.checkout.onepage.index'));

    get($redirect)->assertOk()
        ->assertSee('id="msp-co-promo-code"', false)
        ->assertSee('@submit.prevent="applyCoupon"', false)
        ->assertSee(route('shop.api.checkout.cart.coupon.apply'), false)
        ->assertSee(route('shop.api.checkout.cart.coupon.remove'), false)
        ->assertSeeText(trans('manpleasure.cart-page.promo'));

    postJson(route('shop.api.checkout.cart.coupon.apply'), ['code' => 'BUYNOW10'])->assertOk();

    $summary = getJson(route('shop.checkout.onepage.summary'))->assertOk()->json('data');

    expect($summary['coupon_code'])->toBe('BUYNOW10')
        ->and((float) $summary['coupon_discount_amount'])->toEqualWithDelta(10, 0.001);
});
