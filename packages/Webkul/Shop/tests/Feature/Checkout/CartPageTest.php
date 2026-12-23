<?php

use Illuminate\Support\Facades\Blade;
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

it('lays out the cart page with the title and no steps bar, item cards, summary and only the payment methods the store takes', function () {
    cartPageCartWith(120);

    $html = get(route('shop.checkout.cart.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('href="'.asset('themes/shop/manpleasure/msp-cart.css'))
        ->toContain(trans('manpleasure.cart-page.eyebrow'))
        ->not->toContain('aria-current="step"')
        ->not->toContain('class="msp-steps"')
        ->not->toContain('aria-label="'.trans('manpleasure.cart-page.steps').'"')
        ->toContain('class="msp-card msp-item"')
        ->toContain('aria-label="'.trans('manpleasure.cart-page.increase').'"')
        ->toContain('aria-label="'.trans('manpleasure.cart-page.decrease').'"')
        ->toContain('aria-live="polite"')
        ->toContain('id="msp-promo-code"')
        ->toContain(trans('manpleasure.cart-page.discreet'))
        ->toContain(trans('manpleasure.cart-page.empty-title'))
        ->toContain('href="'.route('shop.checkout.onepage.index').'"')
        ->toContain('<li>DuitNow QR</li>')
        ->toContain('<li>Bank Transfer</li>')
        ->not->toContain('<li>FPX')
        ->not->toContain('VISA')
        ->not->toContain('MASTERCARD');
});

it('shows only the product totals in the cart summary, with no shipping line, packaging note or trust list', function () {
    cartPageCartWith(120);

    $html = get(route('shop.checkout.cart.index'))->assertOk()->getContent();

    expect($html)
        ->toContain(trans('manpleasure.cart-page.merchandise-subtotal'))
        ->toContain('money(productsTotal)')
        ->not->toContain('<dt>'.trans('manpleasure.cart-page.shipping').'</dt>')
        ->not->toContain('shippingText')
        ->not->toContain(trans('manpleasure.cart-page.shipping-note'))
        ->not->toContain(trans('manpleasure.cart-page.discreet-help'))
        ->not->toContain('class="msp-trust"')
        ->not->toContain(trans('manpleasure.cart-page.trust-box'))
        ->not->toContain(trans('manpleasure.cart-page.trust-billing'))
        ->not->toContain(trans('manpleasure.cart-page.trust-data'));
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

it('links the header cart icon straight to the cart page with a pink count badge and a spoken item count, and renders no drawer', function () {
    setCartPageConfig('sales.checkout.mini_cart.display_mini_cart', '1');

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    preg_match('/<script\s+type="text\/x-template"\s+id="v-mini-cart-template"\s*>(.*?)<\/script>/s', $html, $template);

    expect($template[1])
        ->toMatch('/<a\s+class="msp-cart-toggle"\s+href="'.preg_quote(route('shop.checkout.cart.index'), '/').'"\s+:aria-label="cartLabel"\s*>/')
        ->toContain('class="msp-cart-badge"')
        ->not->toContain('v-drawer')
        ->not->toContain('<button')
        ->not->toContain('msp-mini')
        ->not->toContain('@click');

    expect($html)
        ->toContain(json_encode(trans('manpleasure.cart-page.cart-items')))
        ->not->toContain('msp-mini')
        ->not->toContain('width="420px"')
        ->toMatch('/<v-mini-cart>\s*<a\s+class="msp-cart-toggle"\s+href="'.preg_quote(route('shop.checkout.cart.index'), '/').'"/');
});

it('announces an added item in a bar that links to the cart and hides itself after four seconds', function () {
    $html = get(route('shop.home.index'))->assertOk()->getContent();

    preg_match('/<script\s+type="text\/x-template"\s+id="v-mini-cart-template"\s*>(.*?)<\/script>/s', $html, $template);

    expect($template[1])
        ->toContain('<Teleport to="body">')
        ->toMatch('/class="msp-added"\s+role="status"\s+aria-live="polite"\s+aria-atomic="true"/')
        ->toContain(trans('manpleasure.cart-page.added'))
        ->toMatch('/<a\s+class="msp-added-link"\s+href="'.preg_quote(route('shop.checkout.cart.index'), '/').'"\s*>\s*'.preg_quote(trans('manpleasure.cart-page.view-cart-short'), '/').'/');

    expect($html)
        ->toContain("this.\$emitter.on('cart-item-added', this.showAdded);")
        ->toContain('}, 4000);');
});

it('shows Adding and Added on the add-to-cart buttons and raises the bar instead of a success message', function () {
    $product = (new ProductFaker(['attributes' => [26 => 'guest_checkout'], 'attribute_value' => ['guest_checkout' => ['boolean_value' => true]]]))->getSimpleProductFactory()->create();

    $page = get(route('shop.product_or_category.index', $product->url_key))->assertOk()->getContent();

    $card = Blade::render("<x-shop::products.card /> @stack('scripts')");

    foreach ([$page, $card] as $html) {
        expect($html)
            ->toContain(trans('manpleasure.cart-page.adding'))
            ->toContain(trans('manpleasure.cart-page.added-button').' <span aria-hidden="true">&check;</span>')
            ->toContain("this.\$emitter.emit('cart-item-added');")
            ->toContain('}, 2000);');
    }

    preg_match('/addToCart\(\) \{.*?\n                \},/s', $card, $cardAdd);

    expect($cardAdd[0])->not->toContain("type: 'success'");
});

it('ships no drawer styles and styles the bar in the store colours', function () {
    $css = file_get_contents(public_path('themes/shop/manpleasure/msp-cart.css'));

    expect($css)
        ->not->toContain('msp-mini')
        ->not->toContain('msp-icon-button')
        ->toContain('.msp-cart-badge{position:absolute;top:2px;right:0;min-width:18px;height:18px;padding:0 5px;border-radius:999px;background:var(--msp-pink);color:var(--msp-bg);')
        ->toContain('border:1px solid var(--msp-border);border-radius:12px;background:var(--msp-surface);color:var(--msp-text)')
        ->toContain('.msp-added-link{display:inline-flex;align-items:center;gap:6px;min-height:44px;color:var(--msp-blue);')
        ->toContain('--msp-pink:#FF3D8B')
        ->toContain('--msp-bg:#0B0B12')
        ->toContain('--msp-surface:#14141F')
        ->toContain('--msp-border:#23233A')
        ->toContain('--msp-text:#F2F2F7')
        ->toContain('--msp-blue:#3DA9FF');
});

it('paints the area below a short page, such as the empty cart, in the store background instead of white', function () {
    $css = file_get_contents(public_path('themes/shop/manpleasure/storefront.css'));

    expect($css)->toContain('html{background-color:#050506}')
        ->toContain('.mp-store{--bg:#050506;');

    expect(get(route('shop.checkout.cart.index'))->assertOk()->getContent())
        ->toContain('themes/shop/manpleasure/storefront.css')
        ->toMatch('/<body\s+class="mp-store"/');
});

it('titles the page "Your secret cart" and keeps the order summary under the header on wide screens', function () {
    $css = file_get_contents(public_path('themes/shop/manpleasure/msp-cart.css'));

    expect(trans('manpleasure.cart-page.title', [], 'en'))->toBe('Your secret cart')
        ->and($css)->toMatch('/\.msp-cart-title\{[^}]*font-size:44px/')
        ->and($css)->toMatch('/@media \(min-width:1024px\)\{\s*\.msp-cart-layout \.msp-summary\{position:sticky;top:calc\(var\(--msp-header-h,140px\) \+ 24px\)/');

    expect(get(route('shop.checkout.cart.index'))->assertOk()->getContent())->toContain('Your secret cart');
});
