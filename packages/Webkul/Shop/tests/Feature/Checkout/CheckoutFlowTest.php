<?php

use App\Services\CheckoutAccount;
use App\Support\OrderTracker;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartItem;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Shop\Mail\Order\CreatedNotification;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/**
 * Store a channel configuration value for the test.
 */
function checkoutFlowConfig(string $code, string $value): void
{
    app(CoreConfigRepository::class)->updateOrCreate(
        ['code' => $code, 'channel_code' => 'default', 'locale_code' => 'en'],
        ['value' => $value],
    );
}

/**
 * Save a guest address with the given extra request fields and choose free shipping and bank transfer.
 */
function checkoutFlowReady(Cart $cart, array $extra = []): void
{
    postJson(route('shop.checkout.onepage.addresses.store'), array_merge([
        'billing' => [
            'first_name' => 'Adam',
            'last_name' => 'Lee',
            'email' => 'adam.flow@example.com',
            'address' => ['12 Jalan Bunga'],
            'city' => 'Ipoh',
            'country' => 'MY',
            'state' => core()->states('MY')->first()->code,
            'postcode' => '30000',
            'phone' => '0123456789',
            'use_for_shipping' => 1,
        ],
    ], $extra))->assertOk();

    postJson(route('shop.checkout.onepage.shipping_methods.store'), ['shipping_method' => 'free_free'])->assertOk();

    postJson(route('shop.checkout.onepage.payment_methods.store'), ['payment' => ['method' => 'banktransfer']])->assertOk();
}

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';

    checkoutFlowConfig('sales.carriers.free.active', '1');

    foreach (['active' => '1', 'title' => 'Bank Transfer', 'bank_name' => 'QA Bank', 'account_name' => 'QA Store', 'account_number' => 'QA-000', 'instructions' => 'Transfer the order total.'] as $field => $value) {
        checkoutFlowConfig('sales.payment_methods.banktransfer.'.$field, $value);
    }

    $product = (new ProductFaker([
        'attributes' => [11 => 'price', 26 => 'guest_checkout'],
        'attribute_value' => ['price' => ['float_value' => 90], 'guest_checkout' => ['boolean_value' => true]],
    ]))->getSimpleProductFactory()->create();

    $this->cart = Cart::factory()->create(['sub_total' => 90, 'base_sub_total' => 90, 'grand_total' => 90, 'base_grand_total' => 90, 'items_qty' => 1, 'items_count' => 1]);

    CartItem::factory()->create([
        'cart_id' => $this->cart->id,
        'product_id' => $product->id,
        'sku' => $product->sku,
        'quantity' => 1,
        'name' => $product->name,
        'price' => 90,
        'base_price' => 90,
        'total' => 90,
        'base_total' => 90,
        'weight' => 1,
        'total_weight' => 1,
        'base_total_weight' => 1,
        'type' => $product->type,
        'additional' => ['product_id' => $product->id, 'is_buy_now' => '0', 'quantity' => '1'],
    ]);

    cart()->setCart($this->cart);
});

it('lays out the address, delivery, payment and place order button on one page with the consent line and no tick boxes', function () {
    $html = get(route('shop.checkout.onepage.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('href="'.asset('themes/shop/manpleasure/msp-checkout.css'))
        ->toContain('class="msp-co-header"')
        ->toContain(trans('manpleasure.checkout-page.secure'))
        ->not->toContain('class="mp-header-shell')
        ->not->toContain('class="mp-side-rail"')
        ->not->toContain('class="msp-co-steps"')
        ->not->toContain('aria-label="'.trans('manpleasure.checkout-page.steps').'"')
        ->toContain(trans('manpleasure.checkout-page.have-account'))
        ->toContain('href="'.route('shop.customer.session.index').'"')
        ->toContain(trans('manpleasure.checkout-page.mobile-placeholder'))
        ->toContain(trans('manpleasure.checkout-page.contact-help'))
        ->toContain('name="delivery_note"')
        ->toContain(trans('manpleasure.checkout-page.discreet-ship'))
        ->toContain(trans('manpleasure.checkout-page.payment-pending'))
        ->toContain(trans('manpleasure.checkout-page.place-order'))
        ->toContain('id="msp-place-legal"')
        ->toContain('href="'.route('shop.cms.page', 'terms-conditions').'"')
        ->toContain('href="'.route('shop.cms.page', 'privacy-policy').'"')
        ->not->toContain(trans('manpleasure.checkout-page.continue'))
        ->not->toContain(trans('manpleasure.checkout-page.confirmations'))
        ->not->toContain('id="msp-confirm-age"')
        ->not->toContain('id="msp-accept-terms"')
        ->not->toContain('screen ===');
});

it('links every contact and address label to its box so screen readers announce each field', function () {
    $html = get(route('shop.checkout.onepage.index'))->assertOk()->getContent();

    foreach (['email', 'phone', 'first-name', 'last-name', 'address-1', 'address-2', 'postcode', 'city', 'state', 'country'] as $field) {
        expect($html)->toContain(":for=\"controlName + '-{$field}'\"");
    }

    foreach (['first-name', 'last-name', 'address-1', 'address-2', 'postcode', 'city', 'state', 'country'] as $field) {
        expect($html)->toContain(":id=\"controlName + '-{$field}'\"");
    }
});

it('refuses to place the order until the age and terms boxes are ticked', function () {
    checkoutFlowReady($this->cart);

    postJson(route('shop.checkout.onepage.orders.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['confirm_age' => trans('manpleasure.checkout-page.confirm-required'), 'accept_terms']);

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 0])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('accept_terms');

    expect(Order::query()->where('cart_id', $this->cart->id)->exists())->toBeFalse();

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])->assertOk();

    expect(Order::query()->where('cart_id', $this->cart->id)->exists())->toBeTrue();
});

it('keeps the delivery note on the shipping address, copies it to the order and shows it to staff only', function () {
    checkoutFlowReady($this->cart, ['delivery_note' => "  Leave with\n guardhouse  "]);

    expect($this->cart->fresh()->shipping_address->delivery_note)->toBe('Leave with guardhouse');

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])->assertOk();

    $order = Order::query()->where('cart_id', $this->cart->id)->firstOrFail();

    expect($order->shipping_address->delivery_note)->toBe('Leave with guardhouse');

    expect((string) view_render_event('bagisto.admin.sales.order.shipping_address.after', ['order' => $order]))
        ->toContain('Leave with guardhouse')
        ->toContain(trans('manpleasure.checkout-page.delivery-note'));

    expect((new CreatedNotification($order))->render())->not->toContain('guardhouse');
});

it('rejects a delivery note longer than the address can hold', function () {
    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => [
            'first_name' => 'Adam',
            'last_name' => 'Lee',
            'email' => 'adam.flow@example.com',
            'address' => ['12 Jalan Bunga'],
            'city' => 'Ipoh',
            'country' => 'MY',
            'state' => core()->states('MY')->first()->code,
            'postcode' => '30000',
            'phone' => '0123456789',
            'use_for_shipping' => 1,
        ],
        'delivery_note' => str_repeat('a', 256),
    ])->assertUnprocessable()->assertJsonValidationErrors('delivery_note');
});

it('keeps the account request when the address is saved again without the account box', function () {
    checkoutFlowReady($this->cart, ['create_account' => 1, 'account_password' => 'secret123', 'account_password_confirmation' => 'secret123']);

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => [
            'first_name' => 'Adam',
            'last_name' => 'Lee',
            'email' => 'adam.flow@example.com',
            'address' => ['9 Jalan Billing'],
            'city' => 'Ipoh',
            'country' => 'MY',
            'state' => core()->states('MY')->first()->code,
            'postcode' => '30000',
            'phone' => '0123456789',
            'use_for_shipping' => 0,
        ],
        'shipping' => [
            'first_name' => 'Adam',
            'last_name' => 'Lee',
            'email' => 'adam.flow@example.com',
            'address' => ['12 Jalan Bunga'],
            'city' => 'Ipoh',
            'country' => 'MY',
            'state' => core()->states('MY')->first()->code,
            'postcode' => '30000',
            'phone' => '0123456789',
        ],
    ])->assertOk();

    expect(session(CheckoutAccount::SESSION_KEY))->not->toBeNull();
});

it('shows the order confirmed page with the tracker, the payment still due and a way for a guest to save their details', function () {
    checkoutFlowReady($this->cart);

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])->assertOk();

    $order = Order::query()->where('cart_id', $this->cart->id)->firstOrFail();

    $html = get(route('shop.checkout.onepage.success'))->assertOk()->getContent();

    expect($html)
        ->toContain('href="'.route('shop.home.contact_us').'"')
        ->toContain(trans('manpleasure.checkout-page.need-help'))
        ->not->toContain('class="mp-header-shell')
        ->toContain(trans('manpleasure.checkout-page.awaiting-payment'))
        ->not->toContain(trans('manpleasure.checkout-page.payment-successful'))
        ->toContain(e(trans('manpleasure.checkout-page.thanks', ['order' => $order->increment_id, 'email' => 'adam.flow@example.com'])))
        ->toContain(trans('manpleasure.checkout-page.step-packed'))
        ->toContain('class="msp-co-track is-done"')
        ->toContain('class="msp-co-track is-current"')
        ->toContain('aria-current="step"')
        ->toContain('Transfer the order total.')
        ->toContain(trans('manpleasure.checkout-page.amount-due'))
        ->toContain(trans('manpleasure.checkout-page.total-due'))
        ->toContain('RM90.00')
        ->toContain(trans('manpleasure.checkout-page.order-number', ['order' => $order->increment_id]))
        ->toContain('class="msp-co-summary-title msp-co-order-number"')
        ->not->toContain('class="msp-co-steps"')
        ->not->toContain('aria-label="'.trans('manpleasure.checkout-page.steps').'"')
        ->toContain('<v-msp-save-details>')
        ->toContain(trans('manpleasure.checkout-page.discreet'));

    postJson(route('shop.checkout.onepage.success.account'), ['password' => '123'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    postJson(route('shop.checkout.onepage.success.account'), ['password' => 'secret123'])->assertOk();

    $customer = Customer::query()->where('email', 'adam.flow@example.com')->firstOrFail();

    expect($order->fresh()->customer_id)->toBe($customer->id)
        ->and((bool) $order->fresh()->is_guest)->toBeFalse();

    postJson(route('shop.checkout.onepage.success.account'), ['password' => 'secret123'])->assertNotFound();
});

it('refuses to save details for a guest whose email already has an account', function () {
    Customer::factory()->create(['email' => 'adam.flow@example.com']);

    checkoutFlowReady($this->cart);

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])->assertOk();

    get(route('shop.checkout.onepage.success'))->assertOk();

    postJson(route('shop.checkout.onepage.success.account'), ['password' => 'secret123'])
        ->assertUnprocessable()
        ->assertJsonPath('message', trans('manpleasure.checkout-page.account-exists'));

    expect(Order::query()->where('cart_id', $this->cart->id)->firstOrFail()->customer_id)->toBeNull();
});

it('refuses to save details when no guest order was just placed', function () {
    postJson(route('shop.checkout.onepage.success.account'), ['password' => 'secret123'])->assertNotFound();
});

it('tracks an order through placed, packed, shipped and delivered from its workflow stage', function (?string $stage, array $states) {
    checkoutFlowReady($this->cart);

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])->assertOk();

    $order = Order::query()->where('cart_id', $this->cart->id)->firstOrFail();

    $order->workflow_status = $stage;

    expect(array_column(OrderTracker::steps($order), 'state'))->toBe($states);
})->with([
    'awaiting payment' => [null, ['done', 'current', 'upcoming', 'upcoming']],
    'packing' => ['packing', ['done', 'current', 'upcoming', 'upcoming']],
    'ready to ship' => ['ready_to_ship', ['done', 'done', 'current', 'upcoming']],
    'in transit' => ['in_transit', ['done', 'done', 'done', 'current']],
    'delivered' => ['delivered', ['done', 'done', 'done', 'done']],
]);

it('keeps showing the order on a reload of the success page and tells the open page when the order moves on', function () {
    checkoutFlowReady($this->cart);

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])->assertOk();

    $order = Order::query()->where('cart_id', $this->cart->id)->firstOrFail();

    $first = get(route('shop.checkout.onepage.success'))->assertOk()->getContent();

    $status = getJson(route('shop.checkout.onepage.success.status'))->assertOk()->json();

    expect($first)
        ->toContain(trans('manpleasure.order-events.title'))
        ->toContain(trans('manpleasure.order-events.placed'))
        ->toContain('data-msp-order-live')
        ->toContain('data-version="'.$status['version'].'"')
        ->toContain('data-url="'.route('shop.checkout.onepage.success.status').'"')
        ->and($status['final'])->toBeFalse();

    expect(get(route('shop.checkout.onepage.success'))->assertOk()->getContent())->toContain($order->increment_id);

    app(OrderRepository::class)->update(['workflow_status' => 'awaiting_verification'], $order->id);

    expect(getJson(route('shop.checkout.onepage.success.status'))->json('version'))->not->toBe($status['version'])
        ->and(get(route('shop.checkout.onepage.success'))->assertOk()->getContent())->toContain(e(trans('admin::order-status.awaiting_verification')));

    app(OrderRepository::class)->update(['status' => Order::STATUS_CANCELED], $order->id);

    expect(getJson(route('shop.checkout.onepage.success.status'))->json('final'))->toBeTrue()
        ->and(get(route('shop.checkout.onepage.success'))->assertOk()->getContent())->not->toContain('data-msp-order-live');
});

it('answers the success status check only for a browser that placed an order', function () {
    getJson(route('shop.checkout.onepage.success.status'))->assertNotFound();

    get(route('shop.checkout.onepage.success'))->assertRedirect(route('shop.checkout.cart.index'));
});
