<?php

use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Models\ProductOrderedInventory;
use Webkul\Product\Repositories\ProductAttributeValueRepository;
use Webkul\RMA\Repositories\RMARuleRepository;
use Webkul\Sales\Models\InvoiceItem;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\ShipmentRepository;

use function Pest\Laravel\postJson;

/**
 * Store a channel configuration value for the test.
 */
function variantReservationConfig(string $code, string $value): void
{
    app(CoreConfigRepository::class)->updateOrCreate(
        ['code' => $code, 'channel_code' => 'default', 'locale_code' => 'en'],
        ['value' => $value],
    );
}

/**
 * Put the given quantity of one version of a configurable product through the real MSP cart and checkout as a guest.
 */
function variantReservationPlaceOrder(int $quantity, ?Closure $prepare = null): array
{
    variantReservationConfig('sales.carriers.free.active', '1');

    foreach (['active' => '1', 'title' => 'Bank Transfer', 'bank_name' => 'QA Bank', 'account_name' => 'QA Store', 'account_number' => 'QA-000', 'instructions' => 'Transfer the order total.'] as $field => $value) {
        variantReservationConfig('sales.payment_methods.banktransfer.'.$field, $value);
    }

    $product = (new ProductFaker([
        'attributes' => [26 => 'guest_checkout'],
        'attribute_value' => ['guest_checkout' => ['boolean_value' => true]],
    ]))->getConfigurableProductFactory()->create();

    $variant = $product->variants()->first();

    if ($prepare) {
        $prepare($product);
    }

    $superAttributes = [];

    foreach ($product->super_attributes as $attribute) {
        $superAttributes[$attribute->id] = $variant->{$attribute->code};
    }

    postJson(route('shop.api.checkout.cart.store'), [
        'product_id' => $product->id,
        'selected_configurable_option' => $variant->id,
        'super_attribute' => $superAttributes,
        'quantity' => $quantity,
    ])->assertOk();

    postJson(route('shop.checkout.onepage.addresses.store'), [
        'billing' => [
            'first_name' => 'Adam',
            'last_name' => 'Lee',
            'email' => 'adam.variant@example.com',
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

    return [Order::query()->latest('id')->firstOrFail(), $product, $variant];
}

/**
 * Read the quantity reserved for open orders of a product in the default channel.
 */
function variantReservationReserved(int $productId): int
{
    return (int) ProductOrderedInventory::query()
        ->where('product_id', $productId)
        ->where('channel_id', core()->getDefaultChannel()->id)
        ->value('qty');
}

beforeEach(function () {
    config(['responsecache.enabled' => false]);
});

it('reserves the ordered quantity of the chosen version and records it on the version line', function () {
    [$order, $product, $variant] = variantReservationPlaceOrder(2);

    $parentItem = $order->items()->whereNull('parent_id')->firstOrFail();

    $childItem = $parentItem->children()->firstOrFail();

    expect((int) $parentItem->qty_ordered)->toBe(2)
        ->and((int) $childItem->product_id)->toBe($variant->id)
        ->and((int) $childItem->qty_ordered)->toBe(2)
        ->and(variantReservationReserved($variant->id))->toBe(2)
        ->and(variantReservationReserved($product->id))->toBe(0);
});

it('releases the version reservation when the order is cancelled', function () {
    [$order, , $variant] = variantReservationPlaceOrder(2);

    expect(variantReservationReserved($variant->id))->toBe(2);

    app(OrderRepository::class)->cancel($order->id);

    expect(variantReservationReserved($variant->id))->toBe(0)
        ->and($order->refresh()->status)->toBe(Order::STATUS_CANCELED);
});

it('invoices and ships only the part of a version that was chosen', function () {
    [$order, , $variant] = variantReservationPlaceOrder(2);

    $parentItem = $order->items()->whereNull('parent_id')->firstOrFail();

    $stockBefore = (int) $variant->inventories()->sum('qty');

    $order->update(['workflow_status' => 'confirmed']);

    $invoice = app(InvoiceRepository::class)->create([
        'order_id' => $order->id,
        'invoice' => ['items' => [$parentItem->id => 1]],
    ]);

    $childInvoiceItem = InvoiceItem::query()->where('invoice_id', $invoice->id)->whereNotNull('parent_id')->firstOrFail();

    expect((int) $childInvoiceItem->qty)->toBe(1);

    app(ShipmentRepository::class)->create([
        'order_id' => $order->id,
        'shipment' => [
            'carrier_title' => 'QA Courier',
            'track_number' => 'QA-1',
            'source' => $sourceId = $variant->inventories()->value('inventory_source_id'),
            'items' => [$parentItem->id => [$sourceId => 1]],
        ],
    ]);

    expect(variantReservationReserved($variant->id))->toBe(1)
        ->and((int) $variant->inventories()->sum('qty'))->toBe($stockBefore - 1)
        ->and((int) $parentItem->children()->firstOrFail()->qty_shipped)->toBe(1);
});

it('snapshots the MSP return window on the order line from the product setting and its active rule', function (?bool $allowRma, ?int $ruleStatus, ?int $expected) {
    variantReservationConfig('sales.rma.setting.select_allowed_product_type', 'simple,configurable');

    variantReservationConfig('sales.rma.setting.default_allow_days', '14');

    [$order] = variantReservationPlaceOrder(1, function ($product) use ($allowRma, $ruleStatus) {
        $attributes = app(AttributeRepository::class);

        $values = app(ProductAttributeValueRepository::class);

        if ($allowRma !== null) {
            $values->create([
                'product_id' => $product->id,
                'attribute_id' => $attributes->findOneByField('code', 'allow_rma')->id,
                'boolean_value' => $allowRma,
            ]);
        }

        if ($ruleStatus !== null) {
            $rule = app(RMARuleRepository::class)->create([
                'name' => 'QA rule',
                'description' => 'QA rule',
                'status' => $ruleStatus,
                'return_period' => 30,
            ]);

            $values->create([
                'product_id' => $product->id,
                'attribute_id' => $attributes->findOneByField('code', 'rma_rule_id')->id,
                'integer_value' => $rule->id,
            ]);
        }
    });

    $parentItem = $order->items()->whereNull('parent_id')->firstOrFail();

    expect($parentItem->rma_return_period)->toBe($expected);
})->with([
    'return not allowed' => [false, 1, null],
    'no return setting' => [null, null, null],
    'allowed, no rule' => [true, null, 14],
    'allowed, inactive rule' => [true, 0, 14],
    'allowed, active rule' => [true, 1, 30],
]);
