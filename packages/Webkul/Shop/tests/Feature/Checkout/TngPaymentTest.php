<?php

use App\Repositories\TngPaymentAmountRepository;
use App\Support\OrderWorkflow;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartItem;
use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Payment\Facades\Payment;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderPayment;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';

    foreach (['active' => '1', 'title' => "Touch 'n Go eWallet", 'account_name' => 'QA Store', 'account_number' => '0123456789', 'qr_image' => 'configuration/tng.png', 'instructions' => 'Pay the order total and upload your receipt.', 'sort' => '3'] as $field => $value) {
        app(CoreConfigRepository::class)->updateOrCreate(
            ['code' => 'sales.payment_methods.tngewallet.'.$field, 'channel_code' => 'default', 'locale_code' => 'en'],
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
});

it('offers Touch n Go at checkout by name only and keeps its QR and account details for the success page', function () {
    $methods = collect(Payment::getPaymentMethods())->keyBy('method');

    expect($methods)->toHaveKey('tngewallet')
        ->and($methods['tngewallet']['qr_image'])->toContain('configuration/tng.png')
        ->and($methods['tngewallet']['instructions']['title'])->toBe(trans('payment::app.tngewallet-details'))
        ->and($methods['tngewallet']['instructions']['value'])->toContain(trans('payment::app.tng-number').': 0123456789');

    expect(get(route('shop.checkout.onepage.index'))->assertOk()->getContent())
        ->toContain("v-else-if=\"payment.method === 'tngewallet'\"")
        ->not->toContain('Scan this QR code with your Touch');
});

it('places a Touch n Go order that waits for the receipt and shows how to pay on the success page', function () {
    postJson(route('shop.checkout.onepage.addresses.store'), ['billing' => [
        'first_name' => 'Adam',
        'last_name' => 'Lee',
        'email' => 'adam@example.com',
        'address' => ['12 Jalan Bunga'],
        'city' => 'Ipoh',
        'country' => 'MY',
        'state' => core()->states('MY')->first()->code,
        'postcode' => '30000',
        'phone' => '0123456789',
        'use_for_shipping' => 1,
    ]])->assertOk();

    $this->cart->refresh();

    CartShippingRate::factory()->create([
        'carrier' => 'free',
        'carrier_title' => 'Free shipping',
        'method' => 'free_free',
        'method_title' => 'Free Shipping',
        'method_description' => 'Free Shipping',
        'cart_address_id' => $this->cart->shipping_address->id,
        'cart_id' => $this->cart->id,
    ]);

    $this->cart->update(['shipping_method' => 'free_free']);

    cart()->setCart($this->cart->fresh());

    postJson(route('shop.checkout.onepage.payment_methods.store'), ['payment' => ['method' => 'tngewallet']])->assertOk();

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])
        ->assertOk()
        ->assertJsonPath('data.redirect_url', route('shop.checkout.onepage.success'));

    $order = Order::query()->where('cart_id', $this->cart->id)->firstOrFail();

    expect($order->payment->method)->toBe('tngewallet')
        ->and(OrderWorkflow::supports($order))->toBeTrue()
        ->and(OrderWorkflow::current($order))->toBe('awaiting_payment');

    expect(get(route('shop.checkout.onepage.success'))->assertOk()->getContent())
        ->toContain(trans('payment::app.how-to-pay'))
        ->toContain(e(trans('payment::app.tngewallet-details')))
        ->toContain(e(trans('payment::app.tngewallet-scan')))
        ->toContain('0123456789');
});

it('shows a DuitNow QR customer the exact amount in large type and a QR to save with the amount printed on it', function () {
    foreach (['active' => '1', 'title' => 'DuitNow QR', 'account_name' => 'QA Store', 'account_number' => '0123456789', 'qr_image' => 'configuration/duitnow.png', 'instructions' => 'Pay the order total.', 'sort' => '1'] as $field => $value) {
        app(CoreConfigRepository::class)->updateOrCreate(
            ['code' => 'sales.payment_methods.duitnowqr_manual.'.$field, 'channel_code' => 'default', 'locale_code' => 'en'],
            ['value' => $value],
        );
    }

    postJson(route('shop.checkout.onepage.addresses.store'), ['billing' => [
        'first_name' => 'Adam',
        'last_name' => 'Lee',
        'email' => 'adam@example.com',
        'address' => ['12 Jalan Bunga'],
        'city' => 'Ipoh',
        'country' => 'MY',
        'state' => core()->states('MY')->first()->code,
        'postcode' => '30000',
        'phone' => '0123456789',
        'use_for_shipping' => 1,
    ]])->assertOk();

    $this->cart->refresh();

    CartShippingRate::factory()->create([
        'carrier' => 'free',
        'carrier_title' => 'Free shipping',
        'method' => 'free_free',
        'method_title' => 'Free Shipping',
        'method_description' => 'Free Shipping',
        'cart_address_id' => $this->cart->shipping_address->id,
        'cart_id' => $this->cart->id,
    ]);

    $this->cart->update(['shipping_method' => 'free_free']);

    cart()->setCart($this->cart->fresh());

    postJson(route('shop.checkout.onepage.payment_methods.store'), ['payment' => ['method' => 'duitnowqr_manual']])->assertOk();

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])->assertOk();

    $order = Order::query()->where('cart_id', $this->cart->id)->firstOrFail();
    $amount = app(TngPaymentAmountRepository::class)->forOrder($order->id);

    expect($order->payment->method)->toBe('duitnowqr_manual')
        ->and($amount)->not->toBeNull();

    $html = get(route('shop.checkout.onepage.success'))->assertOk()->getContent();
    $figure = '<strong class="msp-tng-exact-figure">RM'.$amount->amount.'</strong>';

    expect($html)
        ->toContain('<p class="msp-tng-exact-amount">'.str_replace('RM'.$amount->amount, $figure, e(trans('payment::app.tng-pay-exactly', ['amount' => 'RM'.$amount->amount]))).'</p>')
        ->toContain(e(trans('payment::app.tng-exact-note')))
        ->toContain('data-msp-qr')
        ->toContain('data-caption="'.e(trans('payment::app.tng-pay-exactly', ['amount' => 'RM'.$amount->amount])).'"')
        ->toContain('data-order="'.e(trans('payment::app.qr-order', ['order' => $order->increment_id])).'"')
        ->toContain('data-file="msp-order-'.$order->increment_id.'-RM'.str_replace('.', '-', $amount->amount).'.png"')
        ->toContain('data-msp-qr-save')
        ->toContain(trans('payment::app.qr-save'))
        ->toContain("window.matchMedia('(pointer: coarse)')")
        ->toContain('save.click()');
});

it('escapes the payment sentence around the large amount figure', function () {
    app('translator')->addLines(['app.tng-pay-exactly' => '<b>Pay</b> exactly :amount'], 'en', 'payment');

    $order = Order::factory()->create();
    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => 'banktransfer']);
    app(TngPaymentAmountRepository::class)->create(['order_id' => $order->id, 'amount' => '12.34', 'extra_sen' => 0]);

    $html = view('manpleasure-admin::tng-exact-amount', ['order' => $order->fresh()])->render();

    expect($html)->toContain('&lt;b&gt;Pay&lt;/b&gt; exactly <strong class="msp-tng-exact-figure">RM12.34</strong>')
        ->not->toContain('<b>Pay</b>');
});

it('puts the amount, the order number and the QR first and folds the account details away', function () {
    foreach (['active' => '1', 'title' => 'DuitNow QR', 'account_name' => 'QA Store', 'account_number' => '0123456789', 'qr_image' => 'configuration/duitnow.png', 'instructions' => 'Pay the order total.', 'sort' => '1'] as $field => $value) {
        app(CoreConfigRepository::class)->updateOrCreate(
            ['code' => 'sales.payment_methods.duitnowqr_manual.'.$field, 'channel_code' => 'default', 'locale_code' => 'en'],
            ['value' => $value],
        );
    }

    postJson(route('shop.checkout.onepage.addresses.store'), ['billing' => [
        'first_name' => 'Adam',
        'last_name' => 'Lee',
        'email' => 'adam@example.com',
        'address' => ['12 Jalan Bunga'],
        'city' => 'Ipoh',
        'country' => 'MY',
        'state' => core()->states('MY')->first()->code,
        'postcode' => '30000',
        'phone' => '0123456789',
        'use_for_shipping' => 1,
    ]])->assertOk();

    $this->cart->refresh();

    CartShippingRate::factory()->create([
        'carrier' => 'free',
        'carrier_title' => 'Free shipping',
        'method' => 'free_free',
        'method_title' => 'Free Shipping',
        'method_description' => 'Free Shipping',
        'cart_address_id' => $this->cart->shipping_address->id,
        'cart_id' => $this->cart->id,
    ]);

    $this->cart->update(['shipping_method' => 'free_free']);

    cart()->setCart($this->cart->fresh());

    postJson(route('shop.checkout.onepage.payment_methods.store'), ['payment' => ['method' => 'duitnowqr_manual']])->assertOk();

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])->assertOk();

    $order = Order::query()->where('cart_id', $this->cart->id)->firstOrFail();

    $html = get(route('shop.checkout.onepage.success'))->assertOk()->getContent();

    $amountAt = strpos($html, 'class="msp-tng-exact-figure"');
    $orderAt = strpos($html, '<strong class="msp-co-pay-order-no">#'.$order->increment_id.'</strong>');
    $qrAt = strpos($html, 'data-msp-qr');
    $detailsAt = strpos($html, '<details');

    expect($amountAt)->toBeInt()
        ->and($orderAt)->toBeGreaterThan($amountAt)
        ->and($qrAt)->toBeGreaterThan($orderAt)
        ->and($detailsAt)->toBeGreaterThan($qrAt)
        ->and($html)->toContain(trans('manpleasure.checkout-page.pay-order-help'))
        ->and(substr($html, $detailsAt, 120))->not->toContain(' open')
        ->and($html)->not->toContain('msp-co-ring')
        ->and($html)->not->toContain('class="msp-co-qty"')
        ->and($html)->toContain('>'.trans('manpleasure.checkout-page.quantity-times', ['qty' => 1]).'</span>');
});
