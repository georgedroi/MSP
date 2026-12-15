<?php

use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartItem;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerAddress;
use Webkul\Faker\Helpers\Product as ProductFaker;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

/**
 * A signed-in customer with one shippable item in their cart.
 */
function addressBookCustomer(): Customer
{
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $customer = Customer::factory()->create();

    $cart = Cart::factory()->create([
        'customer_id' => $customer->id,
        'customer_first_name' => $customer->first_name,
        'customer_last_name' => $customer->last_name,
        'customer_email' => $customer->email,
        'is_guest' => 0,
    ]);

    CartItem::factory()->create([
        'cart_id' => $cart->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'quantity' => 1,
        'name' => $product->name,
        'price' => $price = (float) $product->price,
        'price_incl_tax' => $price,
        'base_price' => $price,
        'base_price_incl_tax' => $price,
        'total' => $price,
        'total_incl_tax' => $price,
        'base_total' => $price,
        'weight' => 1,
        'total_weight' => 1,
        'base_total_weight' => 1,
        'type' => $product->type,
        'additional' => ['product_id' => $product->id, 'quantity' => 1],
    ]);

    cart()->setCart($cart);

    test()->loginAsCustomer($customer);

    return $customer;
}

/**
 * A checkout address as the address step posts it.
 */
function addressBookAddress(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'George',
        'last_name' => 'Leong',
        'email' => 'george@example.com',
        'address' => ['65, Lebuh Park', 'Mansion Park'],
        'city' => 'Ipoh',
        'country' => 'MY',
        'state' => core()->states('MY')->first()->code,
        'postcode' => '30250',
        'phone' => '0123456789',
    ], $overrides);
}

it('saves a new checkout address to the customer profile when they press Proceed', function () {
    $customer = addressBookCustomer();

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => addressBookAddress(['use_for_shipping' => true]),
    ])->assertOk();

    $saved = CustomerAddress::query()->where('customer_id', $customer->id)->get();

    expect($saved)->toHaveCount(1)
        ->and($saved->first()->first_name)->toBe('George')
        ->and($saved->first()->address)->toBe('65, Lebuh Park'.PHP_EOL.'Mansion Park')
        ->and($saved->first()->postcode)->toBe('30250')
        ->and((bool) $saved->first()->default_address)->toBeTrue()
        ->and(cart()->getCart()->billing_address->parent_address_id)->toBe($saved->first()->id)
        ->and(cart()->getCart()->shipping_address->parent_address_id)->toBe($saved->first()->id);
});

it('does not save the same address twice when the customer proceeds again', function () {
    $customer = addressBookCustomer();

    foreach ([addressBookAddress(), addressBookAddress(['first_name' => ' george ', 'address' => ['65,  Lebuh Park', 'Mansion Park', '']])] as $address) {
        postJson(route('shop.checkout.onepage.addresses.store'), [
            'billing' => array_merge($address, ['use_for_shipping' => true]),
        ])->assertOk();
    }

    expect(CustomerAddress::query()->where('customer_id', $customer->id)->count())->toBe(1);
});

it('saves a separate shipping address too', function () {
    $customer = addressBookCustomer();

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => addressBookAddress(['use_for_shipping' => false]),
        'shipping' => addressBookAddress(['first_name' => 'Gageorge', 'last_name' => 'Li', 'address' => ['65, Lebuh Park', 'Manskon Park']]),
    ])->assertOk();

    $saved = CustomerAddress::query()->where('customer_id', $customer->id)->orderBy('id')->get();

    expect($saved)->toHaveCount(2)
        ->and($saved->pluck('first_name')->all())->toBe(['George', 'Gageorge'])
        ->and(cart()->getCart()->shipping_address->parent_address_id)->toBe($saved->last()->id);
});

it('saves changes made at checkout to a saved address instead of copying it', function () {
    $customer = addressBookCustomer();

    $address = CustomerAddress::factory()->create([
        'customer_id' => $customer->id,
        'first_name' => 'George',
        'last_name' => 'Leong',
        'address' => '1 Old Road',
        'postcode' => '30000',
    ]);

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => addressBookAddress(['id' => $address->id, 'address_type' => 'customer', 'use_for_shipping' => true]),
    ])->assertOk();

    expect(CustomerAddress::query()->where('customer_id', $customer->id)->count())->toBe(1)
        ->and($address->fresh()->address)->toBe('65, Lebuh Park'.PHP_EOL.'Mansion Park')
        ->and($address->fresh()->postcode)->toBe('30250');
});

it('never links or changes another customer\'s address', function () {
    $other = Customer::factory()->create();

    $theirs = CustomerAddress::factory()->create(['customer_id' => $other->id, 'address' => '9 Their Road']);

    $customer = addressBookCustomer();

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => addressBookAddress(['id' => $theirs->id, 'address_type' => 'customer', 'use_for_shipping' => true]),
    ])->assertOk();

    $mine = CustomerAddress::query()->where('customer_id', $customer->id)->get();

    expect($theirs->fresh()->address)->toBe('9 Their Road')
        ->and($mine)->toHaveCount(1)
        ->and(cart()->getCart()->billing_address->parent_address_id)->toBe($mine->first()->id);
});

it('lists the order summary as subtotal, merchandise discount, MSP discount, shipping, then shipping discount', function () {
    core()->getCurrentChannel()->theme = 'manpleasure';

    addressBookCustomer();

    get(route('shop.checkout.onepage.index'))
        ->assertOk()
        ->assertSeeInOrder([
            trans('manpleasure.cart-page.merchandise-subtotal'),
            trans('manpleasure.cart-page.merchandise-discount'),
            trans('manpleasure.cart-page.msp-discount'),
            trans('manpleasure.checkout-page.shipping-next'),
            trans('manpleasure.checkout-page.shipping-discount'),
            trans('manpleasure.checkout-page.total'),
        ]);
});
