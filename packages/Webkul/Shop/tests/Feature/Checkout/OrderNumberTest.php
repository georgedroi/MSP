<?php

use App\Support\ParcelReference;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartAddress;
use Webkul\Checkout\Models\CartItem;
use Webkul\Checkout\Models\CartPayment;
use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderPayment;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;

use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

/**
 * What a new order number looks like for the current month.
 */
function mspOrderNumberPattern(): string
{
    return '/^MSPO'.now()->format('ym').'-[2-9BCDFGHJKMNPQRSTVWYZ]{6}$/';
}

it('numbers orders MSPO, year and month and six random characters that do not count', function () {
    Order::factory()->count(2)->sequence(['increment_id' => '1'], ['increment_id' => 'OR0006'])->create();

    $numbers = collect(range(1, 200))->map(fn () => app(OrderRepository::class)->generateIncrementId());

    expect($numbers->unique())->toHaveCount(200)
        ->and($numbers->every(fn ($number) => preg_match(mspOrderNumberPattern(), $number) === 1))->toBeTrue()
        ->and($numbers->sort()->values()->all())->not->toBe($numbers->all());

    $this->travelTo('2027-03-05 10:00:00');

    expect(app(OrderRepository::class)->generateIncrementId())->toStartWith('MSPO2703-');
});

it('never gives a number that an order already has', function () {
    config(['manpleasure-orders.number_random_length' => 1, 'manpleasure-orders.number_characters' => 'BC']);

    Order::factory()->create(['increment_id' => 'MSPO'.now()->format('ym').'-B']);

    foreach (range(1, 15) as $try) {
        expect(app(OrderRepository::class)->generateIncrementId())->toEndWith('-C');
    }
});

it('keeps the parcel reference readable and finds the order behind it', function () {
    $new = new Order(['increment_id' => 'MSPO2512-7K4RQ2']);
    $old = new Order(['increment_id' => 'OR0006']);

    expect(ParcelReference::for($new))->toBe('MSPO2512-7K4RQ2')
        ->and(ParcelReference::for($old))->toBe('MSPOR0006')
        ->and(ParcelReference::orderNumbers('MSPO2512-7K4RQ2-X12'))->toContain('MSPO2512-7K4RQ2')
        ->and(ParcelReference::orderNumbers('MSPOR0006-X3'))->toContain('OR0006')
        ->and(ParcelReference::orderNumbers('OTHER-1'))->toBe([]);
});

it('opens a customer order by its number, keeps old id links working and refuses other customers', function () {
    $customer = Customer::factory()->create();
    $other = Order::factory()->create(['increment_id' => 'MSPO2512-7K4RQ2']);
    $order = Order::factory()->create(['increment_id' => 'MSPO2512-9BCDF3', 'customer_id' => $customer->id, 'customer_type' => Customer::class]);
    $orders = app(OrderRepository::class);

    expect($order->link_key)->toBe('MSPO2512-9BCDF3')
        ->and($orders->findForCustomer('MSPO2512-9BCDF3', $customer->id)?->id)->toBe($order->id)
        ->and($orders->findForCustomer((string) $order->id, $customer->id)?->id)->toBe($order->id)
        ->and($orders->findForCustomer('MSPO2512-7K4RQ2', $customer->id))->toBeNull()
        ->and($orders->findForCustomer((string) $other->id, $customer->id))->toBeNull()
        ->and($orders->findForCustomer('MSPO2512-9BCDF3', null))->toBeNull();

    $this->actingAs($customer, 'customer');

    get(route('shop.customers.account.orders.view', $other->increment_id))->assertNotFound();
});

it('does not let an id link open an older order that carries the same digits as its number', function () {
    $target = Order::factory()->create(['increment_id' => 'MSPO2512-7K4RQ2']);
    $older = Order::factory()->create(['increment_id' => (string) $target->id]);

    expect(app(OrderRepository::class)->findByLinkKey((string) $target->id)->id)->toBe($target->id)
        ->and($older->link_key)->toBe((string) $older->id);
});

it('numbers customer invoices after the order, not by how many the store has issued', function () {
    $customer = Customer::factory()->create();
    $order = Order::factory()->create(['increment_id' => 'MSPO2512-9BCDF3', 'customer_id' => $customer->id, 'customer_type' => Customer::class]);
    $first = Invoice::factory()->create(['order_id' => $order->id, 'increment_id' => '41']);
    $second = Invoice::factory()->create(['order_id' => $order->id, 'increment_id' => '57']);
    $invoices = app(InvoiceRepository::class);

    expect($first->customer_number)->toBe('INV-MSPO2512-9BCDF3')
        ->and($second->customer_number)->toBe('INV-MSPO2512-9BCDF3-2')
        ->and($invoices->findForCustomer('INV-MSPO2512-9BCDF3-2', $customer->id)?->id)->toBe($second->id)
        ->and($invoices->findForCustomer((string) $first->id, $customer->id)?->id)->toBe($first->id)
        ->and($invoices->findForCustomer('INV-MSPO2512-9BCDF3', $customer->id + 1))->toBeNull();
});

it('opens the order page and invoice by the new numbers, with no running number in their links', function () {
    $customer = Customer::factory()->create();
    $currency = ['base_currency_code' => core()->getBaseCurrencyCode(), 'channel_currency_code' => core()->getBaseCurrencyCode(), 'order_currency_code' => core()->getBaseCurrencyCode()];
    $order = Order::factory()->create(['increment_id' => 'MSPO2512-9BCDF3', 'customer_id' => $customer->id, 'customer_type' => Customer::class, 'status' => Order::STATUS_PROCESSING] + $currency);

    foreach ([OrderAddress::ADDRESS_TYPE_BILLING, OrderAddress::ADDRESS_TYPE_SHIPPING] as $type) {
        OrderAddress::factory()->create(['order_id' => $order->id, 'address_type' => $type]);
    }

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => 'banktransfer']);

    $invoice = Invoice::factory()->create(['order_id' => $order->id, 'increment_id' => '41'] + $currency);

    $this->actingAs($customer, 'customer');

    get(route('shop.customers.account.orders.view', $order->link_key))
        ->assertOk()
        ->assertSee('INV-MSPO2512-9BCDF3')
        ->assertDontSee(route('shop.customers.account.orders.print-invoice', $invoice->id).'"', false)
        ->assertDontSee(route('shop.customers.account.orders.reorder', $order->id).'"', false);

    get(route('shop.customers.account.orders.view', $order->id))->assertOk();
    get(route('shop.customers.account.orders.print-invoice', $invoice->customer_number))->assertOk();
    get(route('shop.customers.account.orders.print-invoice', 'INV-MSPO2512-NNPP22'))->assertNotFound();
});

it('gives an order placed at checkout a random MSPO number', function () {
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

    expect(Order::query()->where('cart_id', $cart->id)->sole()->increment_id)->toMatch(mspOrderNumberPattern());
});
