<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Webkul\Checkout\Models\Cart;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerAddress;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Payment\Models\PaymentReceipt;
use Webkul\Payment\Repositories\PaymentReceiptRepository;
use Webkul\Product\Models\Product;
use Webkul\Sales\Models\Invoice;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderAddress;
use Webkul\Sales\Models\OrderItem;
use Webkul\Sales\Models\OrderPayment;
use Webkul\User\Models\Admin;

use function Pest\Laravel\artisan;

/**
 * A customer with an address and an open cart, one paid order with an item, addresses, an invoice,
 * a payment slip file and an AWB file, and a product that must survive the cleanup.
 */
function clearOrdersShop(): array
{
    $product = (new ProductFaker)->getSimpleProductFactory()->create();

    $customer = Customer::factory()->create();

    CustomerAddress::factory()->create(['customer_id' => $customer->id]);

    Cart::factory()->create(['customer_id' => $customer->id, 'is_guest' => 0, 'is_active' => 1]);

    Storage::disk('local')->put('awb/order-test.png', 'awb');

    $order = Order::factory()->create([
        'customer_id' => $customer->id,
        'customer_email' => $customer->email,
        'workflow_status' => 'awaiting_payment',
        'workflow_awb_path' => 'awb/order-test.png',
        'base_currency_code' => core()->getBaseCurrencyCode(),
        'channel_currency_code' => core()->getCurrentCurrencyCode(),
        'order_currency_code' => core()->getCurrentCurrencyCode(),
    ]);

    OrderPayment::factory()->create(['order_id' => $order->id, 'method' => 'banktransfer']);

    foreach ([OrderAddress::ADDRESS_TYPE_BILLING, OrderAddress::ADDRESS_TYPE_SHIPPING] as $type) {
        OrderAddress::factory()->create(['order_id' => $order->id, 'address_type' => $type]);
    }

    OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id, 'sku' => $product->sku, 'type' => 'simple']);

    Invoice::factory()->create(['order_id' => $order->id]);

    $receipt = app(PaymentReceiptRepository::class)->uploadReceipt($order->id, UploadedFile::fake()->image('proof.png'), null, 'awaiting_payment');

    return compact('product', 'customer', 'order', 'receipt');
}

beforeEach(function () {
    Storage::fake();
    Storage::fake('local');
});

it('only reports without --force', function () {
    clearOrdersShop();

    $orders = Order::query()->count();
    $customers = Customer::query()->count();

    artisan('manpleasure:clear-orders-customers')
        ->expectsOutputToContain('Nothing was deleted')
        ->assertSuccessful();

    expect(Order::query()->count())->toBe($orders)
        ->and(Customer::query()->count())->toBe($customers);
});

it('deletes every order and customer with their records and files, and keeps products and staff', function () {
    $shop = clearOrdersShop();

    $admins = Admin::query()->count();

    expect(Storage::disk('local')->exists($shop['receipt']->receipt_path))->toBeTrue();

    artisan('manpleasure:clear-orders-customers', ['--force' => true])
        ->expectsOutputToContain('Deleted')
        ->assertSuccessful();

    expect(Order::query()->count())->toBe(0)
        ->and(OrderItem::query()->count())->toBe(0)
        ->and(OrderAddress::query()->count())->toBe(0)
        ->and(Invoice::query()->count())->toBe(0)
        ->and(PaymentReceipt::query()->count())->toBe(0)
        ->and(Customer::query()->count())->toBe(0)
        ->and(CustomerAddress::query()->count())->toBe(0)
        ->and(Cart::query()->where('customer_id', $shop['customer']->id)->count())->toBe(0)
        ->and(Storage::disk('local')->exists($shop['receipt']->receipt_path))->toBeFalse()
        ->and(Storage::disk('local')->exists('awb/order-test.png'))->toBeFalse()
        ->and(Product::query()->whereKey($shop['product']->id)->exists())->toBeTrue()
        ->and(Admin::query()->count())->toBe($admins);
});
