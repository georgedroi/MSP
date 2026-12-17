<?php

use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartAddress;
use Webkul\Checkout\Models\CartItem;
use Webkul\Checkout\Models\CartPayment;
use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderRepository;

use function Pest\Laravel\postJson;

it('numbers the first order with the prefix OR0001 even when older orders are numbered 1, 2 and 3', function () {
    Order::factory()->count(3)->sequence(['increment_id' => '1'], ['increment_id' => '2'], ['increment_id' => '3'])->create();

    expect(app(OrderRepository::class)->generateIncrementId())->toBe('OR0001');
});

it('carries on from the highest OR number, past four digits', function () {
    Order::factory()->create(['increment_id' => 'OR0007']);

    expect(app(OrderRepository::class)->generateIncrementId())->toBe('OR0008');

    Order::factory()->create(['increment_id' => 'OR9999']);
    Order::factory()->create(['increment_id' => 'OR10000']);

    expect(app(OrderRepository::class)->generateIncrementId())->toBe('OR10001');
});

it('gives an order placed at checkout the next OR number', function () {
    Order::factory()->create(['increment_id' => '42']);

    foreach (['active' => '1', 'title' => 'Bank Transfer', 'bank_name' => 'QA Bank', 'account_name' => 'QA Store', 'account_number' => 'QA-000', 'instructions' => 'Transfer the order total with your order reference.', 'sort' => '2'] as $field => $value) {
        app(CoreConfigRepository::class)->updateOrCreate(
            ['code' => 'sales.payment_methods.banktransfer.'.$field, 'channel_code' => 'default', 'locale_code' => 'en'],
            ['value' => $value],
        );
    }

    $product = (new ProductFaker([
        'attributes' => [5 => 'new', 26 => 'guest_checkout'],
        'attribute_value' => ['new' => ['boolean_value' => true], 'guest_checkout' => ['boolean_value' => true]],
    ]))->getSimpleProductFactory()->create();

    $cart = Cart::factory()->create(['shipping_method' => 'free_free']);

    CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'quantity' => 1,
        'name' => $product->name,
        'price' => $product->price,
        'price_incl_tax' => $product->price,
        'base_price' => $product->price,
        'base_price_incl_tax' => $product->price,
        'total' => $product->price,
        'total_incl_tax' => $product->price,
        'base_total' => $product->price,
        'weight' => $product->weight ?? 0,
        'total_weight' => $product->weight ?? 0,
        'base_total_weight' => $product->weight ?? 0,
        'type' => $product->type,
        'additional' => ['product_id' => $product->id, 'quantity' => '1', 'is_buy_now' => '0', 'rating' => '0'],
    ]);

    CartAddress::factory()->create(['cart_id' => $cart->id, 'address_type' => CartAddress::ADDRESS_TYPE_BILLING]);

    $shipping = CartAddress::factory()->create(['cart_id' => $cart->id, 'address_type' => CartAddress::ADDRESS_TYPE_SHIPPING]);

    CartPayment::factory()->create([
        'cart_id' => $cart->id,
        'method' => 'banktransfer',
        'method_title' => core()->getConfigData('sales.payment_methods.banktransfer.title'),
    ]);

    CartShippingRate::factory()->create([
        'carrier' => 'free',
        'carrier_title' => 'Free shipping',
        'method' => 'free_free',
        'method_title' => 'Free Shipping',
        'method_description' => 'Free Shipping',
        'cart_address_id' => $shipping->id,
        'cart_id' => $cart->id,
    ]);

    cart()->setCart($cart);

    cart()->collectTotals();

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])->assertOk();

    expect(Order::query()->where('cart_id', $cart->id)->sole()->increment_id)->toBe('OR0001');
});
