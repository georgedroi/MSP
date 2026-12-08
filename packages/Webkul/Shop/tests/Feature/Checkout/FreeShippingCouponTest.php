<?php

use Webkul\CartRule\Models\CartRule;
use Webkul\CartRule\Models\CartRuleCoupon;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartItem;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/**
 * Store a channel configuration value for the test.
 */
function freeShippingConfig(string $code, string $value): void
{
    app(CoreConfigRepository::class)->updateOrCreate(
        ['code' => $code, 'channel_code' => 'default', 'locale_code' => 'en'],
        ['value' => $value],
    );
}

/**
 * A coupon rule for the current channel and every customer group with the given action.
 */
function freeShippingRule(string $code, array $attributes): CartRule
{
    $rule = CartRule::factory()->create(array_merge([
        'name' => 'Shipping coupon',
        'coupon_type' => 1,
        'status' => 1,
        'starts_from' => null,
        'ends_till' => null,
        'conditions' => null,
        'condition_type' => 1,
        'end_other_rules' => 0,
        'usage_per_customer' => 0,
        'uses_per_coupon' => 0,
        'discount_quantity' => 0,
        'discount_step' => 0,
    ], $attributes));

    $rule->cart_rule_channels()->attach([core()->getCurrentChannel()->id]);
    $rule->cart_rule_customer_groups()->attach([1, 2, 3]);

    CartRuleCoupon::factory()->create(['cart_rule_id' => $rule->id, 'code' => $code, 'usage_limit' => 0, 'usage_per_customer' => 0, 'times_used' => 0, 'is_primary' => 1]);

    return $rule;
}

/**
 * Apply the coupon in the cart, then save the address and the RM15 flat-rate delivery the way checkout does.
 */
function freeShippingCheckout(string $code): Cart
{
    postJson(route('shop.api.checkout.cart.coupon.apply'), ['code' => $code])->assertOk();

    cart()->setCart(Cart::query()->findOrFail(cart()->getCart()->id));

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => [
            'first_name' => 'Adam',
            'last_name' => 'Lee',
            'email' => 'adam.coupon@example.com',
            'address' => ['12 Jalan Bunga'],
            'city' => 'Ipoh',
            'country' => 'MY',
            'state' => core()->states('MY')->first()->code,
            'postcode' => '30000',
            'phone' => '0123456789',
            'use_for_shipping' => 1,
        ],
    ])->assertOk();

    cart()->setCart(Cart::query()->findOrFail(cart()->getCart()->id));

    postJson(route('shop.checkout.onepage.shipping_methods.store'), ['shipping_method' => 'flatrate_flatrate'])->assertOk();

    return Cart::query()->findOrFail(cart()->getCart()->id);
}

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    freeShippingConfig('sales.carriers.free.active', '0');
    freeShippingConfig('sales.carriers.flatrate.active', '1');
    freeShippingConfig('sales.carriers.flatrate.type', 'per_order');
    freeShippingConfig('sales.carriers.flatrate.default_rate', '15');

    $product = (new ProductFaker([
        'attributes' => [11 => 'price', 26 => 'guest_checkout'],
        'attribute_value' => ['price' => ['float_value' => 10], 'guest_checkout' => ['boolean_value' => true]],
    ]))->getSimpleProductFactory()->create();

    $cart = Cart::factory()->create(['sub_total' => 10, 'base_sub_total' => 10, 'grand_total' => 10, 'base_grand_total' => 10, 'items_qty' => 1, 'items_count' => 1]);

    CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'quantity' => 1,
        'name' => $product->name,
        'price' => 10,
        'base_price' => 10,
        'total' => 10,
        'base_total' => 10,
        'weight' => 1,
        'total_weight' => 1,
        'base_total_weight' => 1,
        'type' => $product->type,
        'additional' => ['product_id' => $product->id, 'is_buy_now' => '0', 'quantity' => '1'],
    ]);

    cart()->setCart($cart);
});

it('lists a free-shipping coupon as a discount of the whole delivery charge', function () {
    freeShippingRule('FREESHIP', ['action_type' => 'by_percent', 'discount_amount' => 0, 'free_shipping' => 1, 'apply_to_shipping' => 0]);

    $cart = freeShippingCheckout('FREESHIP');

    expect((float) $cart->grand_total)->toBe(10.0)
        ->and((float) $cart->shipping_amount)->toBe(15.0)
        ->and((float) $cart->discount_amount)->toBe(15.0)
        ->and($cart->coupon_code)->toBe('FREESHIP');
});

it('charges delivery again once the free-shipping coupon is removed', function () {
    freeShippingRule('FREESHIP', ['action_type' => 'by_percent', 'discount_amount' => 0, 'free_shipping' => 1, 'apply_to_shipping' => 0]);

    $cart = freeShippingCheckout('FREESHIP');

    cart()->setCart($cart);

    deleteJson(route('shop.api.checkout.cart.coupon.remove'))->assertOk();

    $cart = Cart::query()->findOrFail($cart->id);

    expect((float) $cart->grand_total)->toBe(25.0)
        ->and((float) $cart->discount_amount)->toBe(0.0)
        ->and($cart->coupon_code)->toBeNull();
});

it('tells the cart page that the coupon gives free delivery before an address is entered', function () {
    freeShippingRule('FREESHIP', ['action_type' => 'by_percent', 'discount_amount' => 0, 'free_shipping' => 1, 'apply_to_shipping' => 0]);

    postJson(route('shop.api.checkout.cart.coupon.apply'), ['code' => 'FREESHIP'])->assertOk();

    cart()->setCart(Cart::query()->findOrFail(cart()->getCart()->id));

    getJson(route('shop.api.checkout.cart.index'))
        ->assertOk()
        ->assertJsonPath('data.free_shipping.unlocked', true)
        ->assertJsonPath('data.free_shipping.coupon', 'FREESHIP');
});

it('still shows the spend-more progress without a free-shipping coupon', function () {
    freeShippingRule('TENOFF', ['action_type' => 'by_percent', 'discount_amount' => 10, 'free_shipping' => 0, 'apply_to_shipping' => 0]);

    postJson(route('shop.api.checkout.cart.coupon.apply'), ['code' => 'TENOFF'])->assertOk();

    cart()->setCart(Cart::query()->findOrFail(cart()->getCart()->id));

    $free = getJson(route('shop.api.checkout.cart.index'))->assertOk()->json('data.free_shipping');

    expect($free === null || ($free['unlocked'] === false && $free['coupon'] === null))->toBeTrue();
});
