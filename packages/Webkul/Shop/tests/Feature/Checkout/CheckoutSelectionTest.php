<?php

use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartAddress;
use Webkul\Checkout\Models\CartItem;
use Webkul\Checkout\Models\CartPayment;
use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Faker\Helpers\Product as ProductFaker;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';

    $product = (new ProductFaker([
        'attributes' => [26 => 'guest_checkout'],
        'attribute_value' => ['guest_checkout' => ['boolean_value' => true]],
    ]))->getSimpleProductFactory()->create();

    $this->cart = Cart::factory()->create(['shipping_method' => 'free_free']);

    CartItem::factory()->create([
        'cart_id' => $this->cart->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'quantity' => 1,
        'name' => $product->name,
        'price' => $product->price,
        'base_price' => $product->price,
        'total' => $product->price,
        'base_total' => $product->price,
        'weight' => $product->weight ?? 0,
        'total_weight' => $product->weight ?? 0,
        'base_total_weight' => $product->weight ?? 0,
        'type' => $product->type,
        'additional' => ['product_id' => $product->id, 'is_buy_now' => '0', 'quantity' => '1'],
    ]);

    $address = CartAddress::factory()->create([
        'cart_id' => $this->cart->id,
        'address_type' => CartAddress::ADDRESS_TYPE_SHIPPING,
    ]);

    CartShippingRate::factory()->create([
        'carrier' => 'free',
        'carrier_title' => 'Free shipping',
        'method' => 'free_free',
        'method_title' => 'Free Shipping',
        'method_description' => 'Free Shipping',
        'cart_address_id' => $address->id,
        'cart_id' => $this->cart->id,
    ]);

    cart()->setCart($this->cart);
});

it('shows the short payment names with a drawn QR or bank icon and a method tag in the payment tiles, without descriptions, instructions or the card picture', function () {
    $html = get(route('shop.checkout.onepage.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('v-text="label(payment)"')
        ->toContain('"duitnowqr_manual":"DuitNow QR"')
        ->toContain('"banktransfer":"Bank Transfer"')
        ->toContain('class="mp-payment-icon"')
        ->toContain("v-if=\"payment.method.startsWith('duitnowqr')\"")
        ->toContain('"banktransfer":"BANK"')
        ->toContain('v-text="tags[payment.method]"')
        ->not->toContain(':src="payment.image"')
        ->not->toContain('payment.description')
        ->not->toContain('payment.instructions')
        ->not->toContain('payment.qr_image')
        ->not->toContain('msp-co-pay-details');
});

it('shows the chosen delivery and payment method in the cart summary', function () {
    $html = get(route('shop.checkout.onepage.index'))->assertOk()->getContent();

    expect($html)
        ->toContain(trans('manpleasure.checkout-payment.selected'))
        ->toContain('v-text="cart.shipping_method_title"')
        ->toContain('v-text="selectedPaymentLabel"');

    CartPayment::factory()->create([
        'cart_id' => $this->cart->id,
        'method' => 'duitnowqr_manual',
        'method_title' => 'DuitNow QR (Manual Bank Transfer / QR)',
    ]);

    getJson(route('shop.checkout.onepage.summary'))
        ->assertSuccessful()
        ->assertJsonPath('data.payment_method', 'duitnowqr_manual')
        ->assertJsonPath('data.payment_method_label', 'DuitNow QR')
        ->assertJsonPath('data.shipping_method_title', 'Free Shipping');
});

it('leaves the selection empty until a payment method is chosen', function () {
    getJson(route('shop.checkout.onepage.summary'))
        ->assertSuccessful()
        ->assertJsonPath('data.payment_method_label', null);
});
