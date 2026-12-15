<?php

use MSP\StorefrontTheme\Support\Storefront;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;

use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'msp';
});

/**
 * Create a placed bank-transfer order that the checkout success page can show.
 */
function continueShoppingOrder(): Order
{
    $customer = Customer::factory()->create();
    $product = (new ProductFaker)->getSimpleProductFactory()->create();
    $order = Order::factory()->create([
        'customer_id' => $customer->id,
        'customer_email' => $customer->email,
        'customer_first_name' => $customer->first_name,
        'customer_last_name' => $customer->last_name,
        'grand_total' => 10,
        'base_grand_total' => 10,
        'sub_total' => 10,
        'base_sub_total' => 10,
        'base_currency_code' => core()->getBaseCurrencyCode(),
        'channel_currency_code' => core()->getCurrentCurrencyCode(),
        'order_currency_code' => core()->getCurrentCurrencyCode(),
    ]);
    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => 'banktransfer']);

    foreach ([OrderAddress::ADDRESS_TYPE_BILLING, OrderAddress::ADDRESS_TYPE_SHIPPING] as $type) {
        OrderAddress::factory()->create(['order_id' => $order->id, 'address_type' => $type]);
    }

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'name' => $product->name,
        'sku' => $product->sku,
        'type' => 'simple',
        'price' => 10,
        'base_price' => 10,
        'total' => 10,
        'base_total' => 10,
    ]);

    return $order;
}

it('sends Continue shopping on the cart page to the full catalog', function () {
    $html = get(route('shop.checkout.cart.index'))->assertOk()->getContent();

    expect($html)->toMatch('/class="msp-link"\s+href="'.preg_quote(route('shop.search.index'), '/').'"\s*>\s*<span aria-hidden="true">&larr;<\/span>\s*'.preg_quote(trans('manpleasure.cart-page.continue'), '/').'/');
});

it('sends Continue shopping on the order confirmation page to the full catalog', function () {
    $order = continueShoppingOrder();

    $html = $this->withSession(['order_id' => $order->id])->get(route('shop.checkout.onepage.success'))->assertOk()->getContent();

    expect($html)->toMatch('/href="'.preg_quote(route('shop.search.index'), '/').'"\s+class="msp-co-outline"\s*>\s*'.preg_quote(trans('manpleasure.checkout-page.continue-shopping'), '/').'/')
        ->not->toMatch('/href="'.preg_quote(route('shop.home.index'), '/').'"\s+class="msp-co-outline"/');
});

it('opens the All products catalog page from Continue shopping', function () {
    get(route('shop.search.index'))->assertOk()->assertSee('<title>'.trans('manpleasure.all-products'), false);
});

it('puts the header category menu on a full-width coloured bar', function () {
    $storefront = Mockery::mock(app(Storefront::class));
    $storefront->shouldReceive('categoryMenu')->andReturn([['name' => 'QA Category', 'url' => url('qa-category'), 'active' => false]]);
    $this->instance(Storefront::class, $storefront);

    $html = get(route('shop.home.index'))->assertOk()->getContent();
    $css = file_get_contents(public_path('themes/shop/msp/msp.css'));

    expect($html)->toMatch('/<div\s+class="msp-category-bar"\s+style="--msp-menu-bg: #87ceeb;[^"]*"\s*>\s*<nav\s+class="msp-category-menu"/')
        ->and($css)->toContain('.msp-category-bar{background:var(--msp-menu-bg,#87ceeb);')
        ->and($css)->not->toMatch('/\.msp-category-bar\{[^}]*max-width/');
});
