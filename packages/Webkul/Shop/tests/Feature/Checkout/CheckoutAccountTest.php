<?php

use App\Services\CheckoutAccount;
use Illuminate\Support\Facades\Hash;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartItem;
use Webkul\Checkout\Models\CartPayment;
use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Sales\Models\Order;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';

    foreach (['active' => '1', 'title' => 'Bank Transfer', 'bank_name' => 'QA Bank', 'account_name' => 'QA Store', 'account_number' => 'QA-000', 'instructions' => 'Transfer the order total with your order reference.', 'sort' => '1'] as $field => $value) {
        app(CoreConfigRepository::class)->updateOrCreate(
            ['code' => 'sales.payment_methods.banktransfer.'.$field, 'channel_code' => 'default', 'locale_code' => 'en'],
            ['value' => $value],
        );
    }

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
        'price' => $price = core()->convertPrice($product->price),
        'price_incl_tax' => $price,
        'base_price' => $product->price,
        'base_price_incl_tax' => $product->price,
        'total' => $price,
        'total_incl_tax' => $price,
        'base_total' => $product->price,
        'weight' => $product->weight ?? 0,
        'total_weight' => $product->weight ?? 0,
        'base_total_weight' => $product->weight ?? 0,
        'type' => $product->type,
        'additional' => ['product_id' => $product->id, 'rating' => '0', 'is_buy_now' => '0', 'quantity' => '1'],
    ]);

    cart()->setCart($this->cart);

    $this->billing = fn (array $overrides = []): array => array_merge([
        'first_name' => 'Adam',
        'last_name' => 'Lee',
        'email' => 'Adam.Lee@Example.com',
        'address' => ['12 Jalan Bunga'],
        'city' => 'Ipoh',
        'country' => 'MY',
        'state' => core()->states('MY')->first()->code,
        'postcode' => '30000',
        'phone' => '0123456789',
        'use_for_shipping' => 1,
    ], $overrides);
});

/**
 * Give the cart a shipping rate and a payment method, as the two steps after the address step do.
 */
function finishCheckoutSteps(Cart $cart): void
{
    $cart->refresh();

    $cart->update(['shipping_method' => 'free_free']);

    CartShippingRate::factory()->create([
        'carrier' => 'free',
        'carrier_title' => 'Free shipping',
        'method' => 'free_free',
        'method_title' => 'Free Shipping',
        'method_description' => 'Free Shipping',
        'cart_address_id' => $cart->shipping_address->id,
        'cart_id' => $cart->id,
    ]);

    CartPayment::factory()->create([
        'cart_id' => $cart->id,
        'method' => 'banktransfer',
        'method_title' => 'Bank Transfer',
    ]);

    cart()->setCart($cart->fresh());

    cart()->collectTotals();
}

it('offers guests a box in the contact card to create an account, with password fields shown once it is ticked', function () {
    $html = get(route('shop.checkout.onepage.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('name="create_account"')
        ->toContain(trans('manpleasure.checkout-account.create'))
        ->toContain('v-if="createAccount"')
        ->toContain('name="account_password"')
        ->toContain('name="account_password_confirmation"')
        ->toContain('params.create_account = this.createAccount ? 1 : 0;');

    expect(strpos($html, 'id="create_account"'))->toBeGreaterThan(strpos($html, trans('manpleasure.checkout-page.contact-help')));
});

it('leaves the Vat ID field out of the checkout address form', function () {
    $html = get(route('shop.checkout.onepage.index'))->assertOk()->getContent();

    expect($html)
        ->toContain("controlName + '.email'")
        ->not->toContain('.vat_id')
        ->not->toContain(trans('shop::app.checkout.onepage.address.vat-id'));
});

it('labels the phone field Phone number and shows the number format', function () {
    $html = get(route('shop.checkout.onepage.index'))->assertOk()->getContent();

    expect($html)
        ->toContain(trans('manpleasure.checkout-address.phone'))
        ->toContain('placeholder="'.trans('manpleasure.checkout-address.phone-placeholder').'"')
        ->toContain('type="tel"')
        ->toContain(':value="formatPhone(value)"')
        ->toContain('@input="onPhoneInput($event, handleChange, value)"')
        ->not->toContain(trans('shop::app.checkout.onepage.address.telephone'));
});

it('saves a phone number typed with spaces and dashes as digits, and names the field Phone number in errors', function () {
    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => ($this->billing)(['phone' => '012-345 6789']),
    ])->assertOk();

    expect($this->cart->fresh()->billing_address->phone)->toBe('0123456789');

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => ($this->billing)(['phone' => '012/345']),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['billing.phone' => trans('core::validation.phone-number', ['attribute' => trans('manpleasure.checkout-address.phone')])]);
});

it('places the order without a Vat ID', function () {
    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => ($this->billing)(),
    ])->assertOk();

    expect($this->cart->fresh()->billing_address->vat_id)->toBeNull();
});

it('asks for a matching password before the account is remembered', function () {
    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => ($this->billing)(),
        'create_account' => 1,
    ])->assertUnprocessable()->assertJsonValidationErrors('account_password');

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => ($this->billing)(),
        'create_account' => 1,
        'account_password' => 'secret12',
        'account_password_confirmation' => 'other123',
    ])->assertUnprocessable()->assertJsonValidationErrors(['account_password' => trans('manpleasure.checkout-account.password-mismatch')]);

    expect(session(CheckoutAccount::SESSION_KEY))->toBeNull();
});

it('refuses an email or mobile number that already has an account, and a number that is not a Malaysian mobile', function () {
    Customer::factory()->create(['email' => 'taken@example.com', 'phone' => '+60111222333']);

    $post = fn (array $billing) => postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => ($this->billing)($billing),
        'create_account' => 1,
        'account_password' => 'secret12',
        'account_password_confirmation' => 'secret12',
    ]);

    $post(['email' => 'TAKEN@example.com'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['billing.email' => trans('manpleasure.checkout-account.email-taken')]);

    $post(['phone' => '0111222333'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['billing.phone' => trans('manpleasure.checkout-account.phone-taken')]);

    $post(['phone' => '+6591234567'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['billing.phone' => trans('manpleasure.checkout-account.phone-invalid')]);
});

it('does not check the email or number for an account when the box is not ticked', function () {
    Customer::factory()->create(['email' => 'taken@example.com', 'phone' => '+60111222333']);

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => ($this->billing)(['email' => 'taken@example.com', 'phone' => '0111222333']),
    ])->assertOk();

    expect(session(CheckoutAccount::SESSION_KEY))->toBeNull();
});

it('creates the account from the billing address when the order is placed, files the order under it and signs the customer in', function () {
    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => ($this->billing)(),
        'create_account' => 1,
        'account_password' => 'secret12',
        'account_password_confirmation' => 'secret12',
    ])->assertOk();

    expect(session(CheckoutAccount::SESSION_KEY)['password'])->not->toBe('secret12')
        ->and(Customer::query()->where('email', 'adam.lee@example.com')->exists())->toBeFalse();

    finishCheckoutSteps($this->cart);

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])
        ->assertOk()
        ->assertJsonPath('data.redirect_url', route('shop.checkout.onepage.success'));

    $customer = Customer::query()->where('email', 'adam.lee@example.com')->firstOrFail();

    $order = Order::query()->where('cart_id', $this->cart->id)->firstOrFail();

    expect($customer->phone)->toBe('+60123456789')
        ->and($customer->first_name)->toBe('Adam')
        ->and(Hash::check('secret12', $customer->password))->toBeTrue()
        ->and($customer->addresses()->where('default_address', 1)->value('city'))->toBe('Ipoh')
        ->and((int) $order->customer_id)->toBe($customer->id)
        ->and((int) $order->is_guest)->toBe(0)
        ->and(auth()->guard('customer')->id())->toBe($customer->id)
        ->and(session('success'))->toBe(trans('manpleasure.checkout-account.created'))
        ->and(session(CheckoutAccount::SESSION_KEY))->toBeNull();
});

it('places a guest order with no account when the box is not ticked', function () {
    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => ($this->billing)(),
    ])->assertOk();

    finishCheckoutSteps($this->cart);

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])->assertOk();

    expect(Customer::query()->where('email', 'adam.lee@example.com')->exists())->toBeFalse()
        ->and((int) Order::query()->where('cart_id', $this->cart->id)->value('is_guest'))->toBe(1)
        ->and(auth()->guard('customer')->check())->toBeFalse();
});

it('still places the order as a guest when the email was registered after the address step', function () {
    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => ($this->billing)(),
        'create_account' => 1,
        'account_password' => 'secret12',
        'account_password_confirmation' => 'secret12',
    ])->assertOk();

    Customer::factory()->create(['email' => 'adam.lee@example.com', 'phone' => '+60199999999']);

    finishCheckoutSteps($this->cart);

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])->assertOk();

    expect((int) Order::query()->where('cart_id', $this->cart->id)->value('is_guest'))->toBe(1)
        ->and(Customer::query()->where('phone', '+60123456789')->exists())->toBeFalse()
        ->and(auth()->guard('customer')->check())->toBeFalse()
        ->and(session('warning'))->toBe(trans('manpleasure.checkout-account.not-created'));
});
