<?php

use Illuminate\Support\Facades\Route;
use Webkul\Core\Repositories\ChannelRepository;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Core\Repositories\CurrencyRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/**
 * A price written in dollars, such as $34.90 or US$ 1,200.00.
 */
const MSP_DOLLAR_AMOUNT = '/(?<![\w$])(?:US)?\$\s?\d[\d,]*\.\d{2}\b/u';

/**
 * Store a channel configuration value for the test.
 */
function mspCurrencyConfig(string $code, string $value): void
{
    app(CoreConfigRepository::class)->updateOrCreate(
        ['code' => $code, 'channel_code' => 'default', 'locale_code' => 'en'],
        ['value' => $value],
    );
}

/**
 * Make the test store look like MSP: MYR shown as RM on the left, the only channel currency, while APP_CURRENCY says USD.
 */
function mspCurrencyStore(): void
{
    config(['app.currency' => 'USD', 'responsecache.enabled' => false]);

    $currencies = app(CurrencyRepository::class);

    $myr = $currencies->findOneByField('code', 'MYR');

    $currencies->update(['symbol' => 'RM', 'currency_position' => 'left'], $myr->id);

    $channel = app(ChannelRepository::class)->findOneByField('code', 'default');

    $channel->currencies()->sync([$myr->id]);

    $channel->update(['base_currency_id' => $myr->id]);

    mspCurrencyConfig('sales.carriers.free.active', '1');

    foreach (['active' => '1', 'title' => 'Bank Transfer', 'bank_name' => 'QA Bank', 'account_name' => 'QA Store', 'account_number' => 'QA-000', 'instructions' => 'Transfer the order total.'] as $field => $value) {
        mspCurrencyConfig('sales.payment_methods.banktransfer.'.$field, $value);
    }
}

/**
 * Buy a simple product priced at RM 34.90 through the real MSP guest checkout.
 */
function mspCurrencyOrder(): Order
{
    $product = (new ProductFaker([
        'attributes' => [11 => 'price', 26 => 'guest_checkout'],
        'attribute_value' => ['price' => ['float_value' => 34.90], 'guest_checkout' => ['boolean_value' => true]],
    ]))->getSimpleProductFactory()->create();

    postJson(route('shop.api.checkout.cart.store'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => [
            'first_name' => 'Adam',
            'last_name' => 'Lee',
            'email' => 'adam.currency@example.com',
            'address' => ['12 Jalan Bunga'],
            'city' => 'Ipoh',
            'country' => 'MY',
            'state' => core()->states('MY')->first()->code,
            'postcode' => '30000',
            'phone' => '0123456789',
            'use_for_shipping' => 1,
        ],
    ])->assertOk();

    postJson(route('shop.checkout.onepage.shipping_methods.store'), ['shipping_method' => 'free_free'])->assertOk();

    postJson(route('shop.checkout.onepage.payment_methods.store'), ['payment' => ['method' => 'banktransfer']])->assertOk();

    postJson(route('shop.checkout.onepage.orders.store'), ['confirm_age' => 1, 'accept_terms' => 1])->assertOk();

    return Order::query()->latest('id')->firstOrFail();
}

/**
 * An order saved the way earlier MSP orders were when APP_CURRENCY said USD: base currency code USD, amounts in ringgit.
 */
function mspCurrencyPastOrder(): Order
{
    $customer = Customer::factory()->create();

    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $order = Order::factory()->create([
        'customer_id' => $customer->id,
        'customer_email' => $customer->email,
        'customer_first_name' => $customer->first_name,
        'customer_last_name' => $customer->last_name,
        'base_currency_code' => 'USD',
        'channel_currency_code' => 'MYR',
        'order_currency_code' => 'MYR',
    ]);

    OrderItem::factory()->create([
        'product_id' => $product->id,
        'order_id' => $order->id,
        'sku' => $product->sku,
        'type' => $product->type,
        'name' => $product->name,
    ]);

    foreach ([OrderAddress::ADDRESS_TYPE_BILLING, OrderAddress::ADDRESS_TYPE_SHIPPING] as $type) {
        OrderAddress::factory()->create(['order_id' => $order->id, 'customer_id' => $customer->id, 'address_type' => $type]);
    }

    OrderPayment::factory()->create(['order_id' => $order->id]);

    return $order;
}

/**
 * Every back-office page that opens without a record id, except ones that sign out, download files or start long jobs.
 */
function mspCurrencyAdminPages(): array
{
    $skip = '/logout|export|download|print|updater|\.update\.|sitemaps\.generate|search|mass|delete|destroy|cache|reindex/';

    return collect(Route::getRoutes())
        ->filter(fn ($route) => in_array('GET', $route->methods())
            && str_starts_with((string) $route->getName(), 'admin.')
            && ! str_contains($route->uri(), '{')
            && ! preg_match($skip, $route->getName()))
        ->map(fn ($route) => $route->getName())
        ->values()
        ->all();
}

beforeEach(function () {
    mspCurrencyStore();
});

it('labels the MSP base currency RM from the channel even when APP_CURRENCY says USD', function () {
    expect(core()->getBaseCurrencyCode())->toBe('MYR')
        ->and(core()->formatBasePrice(34.90))->toContain('RM')
        ->and(core()->formatBasePrice(34.90))->not->toContain('$');
});

it('records new orders in RM without changing their amounts', function () {
    $order = mspCurrencyOrder();

    expect($order->base_currency_code)->toBe('MYR')
        ->and($order->order_currency_code)->toBe('MYR')
        ->and((float) $order->base_sub_total)->toBe(69.80);
});

it('shows no dollar amount on any back-office page, list or past order page', function () {
    $order = mspCurrencyPastOrder();

    $this->loginAsAdmin();

    $pages = ['order view' => get(route('admin.sales.orders.view', $order->id))];

    foreach (mspCurrencyAdminPages() as $name) {
        $pages[$name] = get(route($name));

        $pages[$name.' (list data)'] = getJson(route($name), ['X-Requested-With' => 'XMLHttpRequest']);
    }

    $checked = 0;

    foreach ($pages as $name => $response) {
        if ($response->getStatusCode() !== 200) {
            continue;
        }

        $checked++;

        expect(preg_match(MSP_DOLLAR_AMOUNT, (string) $response->getContent(), $match))
            ->toBe(0, $name.' shows '.($match[0] ?? ''));
    }

    expect($checked)->toBeGreaterThan(40)
        ->and((string) $pages['order view']->getContent())->toContain('RM');
});

it('shows no dollar amount on the store and refuses to switch it to USD', function () {
    $order = mspCurrencyOrder();

    $product = $order->items()->firstOrFail()->product;

    foreach ([
        route('shop.home.index'),
        route('shop.home.index', ['currency' => 'USD']),
        route('shop.product_or_category.index', $product->url_key),
        route('shop.product_or_category.index', [$product->url_key, 'currency' => 'USD']),
        route('shop.checkout.cart.index'),
        route('shop.checkout.onepage.index'),
    ] as $url) {
        $html = (string) get($url)->getContent();

        expect(preg_match(MSP_DOLLAR_AMOUNT, $html, $match))->toBe(0, $url.' shows '.($match[0] ?? ''));
    }

    expect(core()->getCurrentCurrencyCode())->toBe('MYR')
        ->and((string) get(route('shop.product_or_category.index', $product->url_key))->getContent())->toContain('RM');
});

it('formats return-request prices with the store currency instead of US dollars', function () {
    foreach ([
        'packages/Webkul/Admin/src/Resources/views/sales/rma/returns/create.blade.php' => 'this.$admin.formatPrice(price)',
        'packages/Webkul/Shop/src/Resources/views/customers/account/rma/create.blade.php' => 'this.$shop.formatPrice(price)',
    ] as $view => $formatter) {
        $source = file_get_contents(base_path($view));

        expect($source)->toContain($formatter)
            ->not->toContain("currency: 'USD'");
    }
});
