<?php

use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartItem;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

/**
 * Store a channel configuration value for the test.
 */
function setCartPageConfig(string $code, string $value): void
{
    app(CoreConfigRepository::class)->updateOrCreate(
        ['code' => $code, 'channel_code' => 'default', 'locale_code' => 'en'],
        ['value' => $value],
    );
}

/**
 * Put one product at the given price in a fresh guest cart.
 */
function cartPageCartWith(float $price, int $quantity = 1): Cart
{
    $product = (new ProductFaker([
        'attributes' => [11 => 'price', 26 => 'guest_checkout'],
        'attribute_value' => ['price' => ['float_value' => $price], 'guest_checkout' => ['boolean_value' => true]],
    ]))->getSimpleProductFactory()->create();

    $cart = Cart::factory()->create([
        'sub_total' => $price * $quantity,
        'base_sub_total' => $price * $quantity,
        'grand_total' => $price * $quantity,
        'base_grand_total' => $price * $quantity,
        'items_qty' => $quantity,
        'items_count' => 1,
    ]);

    CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'quantity' => $quantity,
        'name' => $product->name,
        'price' => $price,
        'base_price' => $price,
        'total' => $price * $quantity,
        'base_total' => $price * $quantity,
        'weight' => 1,
        'total_weight' => $quantity,
        'base_total_weight' => $quantity,
        'type' => $product->type,
        'additional' => ['product_id' => $product->id, 'is_buy_now' => '0', 'quantity' => (string) $quantity],
    ]);

    cart()->setCart($cart);

    return $cart;
}

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';

    setCartPageConfig('sales.carriers.zonerate.active', '1');
    setCartPageConfig('sales.carriers.zonerate.zones', "east: MY: 87000-91999, 93000-98999, Sabah, Sarawak, Labuan\nwest: MY");
    setCartPageConfig('sales.carriers.zonerate.rates', "west, 0, 200, 15\nwest, 200.01, 300, 18\nwest, 300.01, *, 0\neast, 0, 200, 30\neast, 200.01, 300, 40\neast, 300.01, *, 0");

    foreach (['duitnowqr_manual' => ['qr_image' => 'qa/qr.png'], 'banktransfer' => ['bank_name' => 'QA Bank', 'account_name' => 'QA Store', 'account_number' => 'QA-000', 'instructions' => 'Transfer the order total.']] as $method => $extra) {
        foreach (array_merge(['active' => '1', 'title' => $method], $extra) as $field => $value) {
            setCartPageConfig("sales.payment_methods.{$method}.{$field}", $value);
        }
    }
});

it('lays out the cart page with the title, steps, item cards, summary and only the payment methods the store takes', function () {
    cartPageCartWith(120);

    $html = get(route('shop.checkout.cart.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('href="'.asset('themes/shop/manpleasure/msp-cart.css'))
        ->toContain(trans('manpleasure.cart-page.eyebrow'))
        ->toContain('aria-current="step"')
        ->toContain(trans('manpleasure.cart-page.step-details'))
        ->toContain('class="msp-card msp-item"')
        ->toContain('aria-label="'.trans('manpleasure.cart-page.increase').'"')
        ->toContain('aria-label="'.trans('manpleasure.cart-page.decrease').'"')
        ->toContain('aria-live="polite"')
        ->toContain('id="msp-promo-code"')
        ->toContain(trans('manpleasure.cart-page.discreet-help'))
        ->toContain(trans('manpleasure.cart-page.empty-title'))
        ->toContain('href="'.route('shop.checkout.onepage.index').'"')
        ->toContain('<li>DuitNow QR</li>')
        ->toContain('<li>Bank Transfer</li>')
        ->not->toContain('<li>FPX')
        ->not->toContain('VISA')
        ->not->toContain('MASTERCARD');
});

it('shows how much is missing for free delivery, from the zone-rate table', function () {
    cartPageCartWith(120);

    getJson(route('shop.api.checkout.cart.index'))
        ->assertOk()
        ->assertJsonPath('data.free_shipping.threshold', 300.01)
        ->assertJsonPath('data.free_shipping.remaining', 180.01)
        ->assertJsonPath('data.free_shipping.unlocked', false)
        ->assertJsonPath('data.free_shipping.progress', 40)
        ->assertJsonPath('data.free_shipping.fee_from', 15);
});

it('unlocks free delivery once the subtotal passes the threshold', function () {
    cartPageCartWith(160, 2);

    getJson(route('shop.api.checkout.cart.index'))
        ->assertOk()
        ->assertJsonPath('data.free_shipping.remaining', 0)
        ->assertJsonPath('data.free_shipping.unlocked', true)
        ->assertJsonPath('data.free_shipping.progress', 100)
        ->assertJsonPath('data.free_shipping.fee_from', 0);
});

it('hides the free-delivery bar when zone rate is switched off', function () {
    setCartPageConfig('sales.carriers.zonerate.active', '0');

    cartPageCartWith(120);

    getJson(route('shop.api.checkout.cart.index'))
        ->assertOk()
        ->assertJsonPath('data.free_shipping', null);
});

it('leaves the category tag and the side navigation panel off the cart page', function () {
    cartPageCartWith(120);

    $html = get(route('shop.checkout.cart.index'))->assertOk()->getContent();

    expect($html)
        ->not->toContain('item.category')
        ->not->toContain('class="mp-side-rail"');

    expect(getJson(route('shop.api.checkout.cart.index'))->assertOk()->json('data.items.0'))->not->toHaveKey('category');
});

it('gives the header cart button a pink count badge, a spoken item count and a drawer with a real close button', function () {
    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('class="msp-cart-toggle"')
        ->toContain('class="msp-cart-badge"')
        ->toContain(':aria-label="cartLabel"')
        ->toContain(json_encode(trans('manpleasure.cart-page.cart-items')))
        ->toContain('aria-label="'.trans('manpleasure.cart-page.close').'"')
        ->toContain('width="420px"')
        ->toContain(trans('manpleasure.cart-page.mini-discreet'))
        ->toContain(trans('manpleasure.cart-page.view-cart'));
});
