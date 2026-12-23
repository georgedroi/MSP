<?php

use Webkul\Checkout\Facades\Cart;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Transformers\OrderResource;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/**
 * Put a customer with one product in the cart on the storefront theme, with J&T zone delivery as the only courier.
 */
function singleCourierCart(): Customer
{
    $channel = core()->getCurrentChannel();
    $channel->theme = 'manpleasure';

    app(CoreConfigRepository::class)->create([
        'channel' => core()->getCurrentChannelCode(),
        'locale' => 'en',
        'sales' => [
            'carriers' => [
                'free' => ['active' => false],
                'flatrate' => ['active' => false],
                'zonerate' => ['active' => true, 'zones' => 'west: MY', 'rates' => 'west, 0, *, 15'],
            ],
        ],
    ]);

    $customer = Customer::factory()->create();
    $product = (new ProductFaker(['attribute_value' => [
        'price' => ['float_value' => 100],
        'special_price' => ['float_value' => null],
    ]]))->getSimpleProductFactory()->create();

    test()->actingAs($customer, 'customer');

    postJson(route('shop.api.checkout.cart.store'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();

    return $customer;
}

it('shows delivery as pending instead of zero and hides the zero tax line in the cart and checkout summaries', function () {
    singleCourierCart();

    $checkout = get(route('shop.checkout.onepage.index'))->assertOk()->getContent();
    $cart = get(route('shop.checkout.cart.index'))->assertOk()->getContent();

    expect($checkout)
        ->toContain(trans('manpleasure.checkout-page.shipping-next'))
        ->toContain('v-if="cart.shipping_method"')
        ->toContain('v-if="parseFloat(cart.tax_total || 0) > 0')
        ->not->toContain('v-if="! cart.tax_total"')
        ->toContain('if (rates.length === 1)')
        ->and($cart)
        ->not->toContain(trans('shop::app.checkout.cart.summary.delivery-pending'))
        ->toContain('v-if="productsTax > 0"')
        ->not->toContain('v-if="! cart.tax_total"');
});

it('offers exactly one delivery rate so checkout can pick it without asking, and charges it on the order', function () {
    $customer = singleCourierCart();

    $methods = postJson(route('shop.checkout.onepage.addresses.store'), ['billing' => [
        'first_name' => $customer->first_name,
        'last_name' => $customer->last_name,
        'email' => $customer->email,
        'address' => ['QA address'],
        'city' => 'Kuala Lumpur',
        'country' => 'MY',
        'state' => 'KUL',
        'postcode' => '50150',
        'phone' => '0123456789',
        'use_for_shipping' => true,
    ]])->assertOk()->json('data.shippingMethods');

    expect(collect($methods)->flatMap(fn ($method) => $method['rates'])->all())->toHaveCount(1);

    postJson(route('shop.checkout.onepage.shipping_methods.store'), ['shipping_method' => 'zonerate_zonerate'])->assertOk();

    $summary = get(route('shop.checkout.onepage.summary'))->assertOk()->json('data');

    Cart::getCart()->payment()->make()->forceFill(['method' => 'banktransfer', 'method_title' => 'Bank Transfer'])->save();

    expect($summary['shipping_method'])->toBe('zonerate_zonerate')
        ->and((float) $summary['shipping_amount'])->toBe(15.0)
        ->and((float) $summary['tax_total'])->toBe(0.0)
        ->and((float) $summary['grand_total'])->toBe(115.0)
        ->and($summary['shipping_method_title'])->toBe('Standard Delivery')
        ->and((new OrderResource(Cart::getCart()->fresh()))->jsonSerialize()['shipping_title'])->toBe('Standard Delivery');
});

it('renames the saved delivery method to Standard, leaves a custom name alone, and can be rolled back', function () {
    $repository = app(CoreConfigRepository::class);
    $migration = require database_path('migrations/2026_12_23_000001_rename_delivery_method_to_standard.php');

    $saved = $repository->getModel()->newInstance()->forceFill([
        'code' => 'sales.carriers.zonerate.title',
        'value' => 'Delivery (J&T Express)',
        'channel_code' => 'default',
        'locale_code' => 'en',
    ]);
    $saved->save();

    $migration->up();
    expect($saved->fresh()->value)->toBe('Standard');

    $migration->down();
    expect($saved->fresh()->value)->toBe('Delivery (J&T Express)');

    $saved->forceFill(['value' => 'Self pickup'])->save();
    $migration->up();
    expect($saved->fresh()->value)->toBe('Self pickup');
});

it('offers and accepts only Malaysian delivery addresses', function () {
    $customer = singleCourierCart();

    expect(getJson(route('shop.api.core.countries'))->assertOk()->json('data.*.code'))->toBe(['MY']);

    postJson(route('shop.checkout.onepage.addresses.store'), ['billing' => [
        'first_name' => $customer->first_name,
        'last_name' => $customer->last_name,
        'email' => $customer->email,
        'address' => ['1 Raffles Place'],
        'city' => 'Singapore',
        'country' => 'SG',
        'state' => 'SG',
        'postcode' => '048616',
        'phone' => '0123456789',
        'use_for_shipping' => true,
    ]])->assertUnprocessable()->assertJsonValidationErrors('billing.country');

    postJson(route('shop.api.customers.account.addresses.store'), [
        'first_name' => 'Qa',
        'last_name' => 'Buyer',
        'email' => $customer->email,
        'address' => ['1 Raffles Place'],
        'city' => 'Singapore',
        'country' => 'SG',
        'state' => 'SG',
        'postcode' => '048616',
        'phone' => '0123456789',
    ])->assertUnprocessable()->assertJsonValidationErrors('country');

    get(route('shop.customers.account.addresses.create'))->assertOk()
        ->assertSee('<option value="MY">', false)
        ->assertDontSee('<option value="SG">', false);
});

it('renames the delivery method to Standard Delivery in the setting and on placed orders, and can be rolled back', function () {
    $migration = require database_path('migrations/2026_12_23_000002_rename_delivery_method_to_standard_delivery.php');

    $saved = app(CoreConfigRepository::class)->getModel()->newInstance()->forceFill([
        'code' => 'sales.carriers.zonerate.title',
        'value' => 'Standard',
        'channel_code' => 'default',
        'locale_code' => 'en',
    ]);
    $saved->save();

    $order = fn (string $title, string $method = 'zonerate_zonerate') => Order::factory()->create(['shipping_title' => $title, 'shipping_method' => $method]);

    $doubled = $order('Delivery (J&T Express) - Delivery (J&T Express)');
    $recent = $order('Standard');
    $other = $order('Standard', 'flatrate_flatrate');
    $custom = $order('Self pickup');
    $changedAt = (string) $doubled->fresh()->updated_at;

    $this->travel(5)->minutes();

    $migration->up();

    expect($saved->fresh()->value)->toBe('Standard Delivery')
        ->and($doubled->fresh()->shipping_title)->toBe('Standard Delivery')
        ->and((string) $doubled->fresh()->updated_at)->toBe($changedAt)
        ->and($recent->fresh()->shipping_title)->toBe('Standard Delivery')
        ->and($other->fresh()->shipping_title)->toBe('Standard')
        ->and($custom->fresh()->shipping_title)->toBe('Self pickup');

    $migration->down();

    expect($saved->fresh()->value)->toBe('Standard')
        ->and($doubled->fresh()->shipping_title)->toBe('Standard')
        ->and($custom->fresh()->shipping_title)->toBe('Self pickup');
});
