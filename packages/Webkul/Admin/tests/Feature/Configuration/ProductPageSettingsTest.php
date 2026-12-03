<?php

use App\Support\ProductPage;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

/**
 * Submit the product page settings the way the admin form does.
 */
function submitProductPageSettings(array $values): array
{
    return [
        'locale' => core()->getDefaultLocaleCodeFromDefaultChannel(),
        'channel' => core()->getDefaultChannel()->code,
        'general' => ['content' => ['manpleasure_product' => $values]],
    ];
}

it('shows the product page settings under Configure, General, Content', function () {
    $this->loginAsAdmin();

    get(route('admin.configuration.index', ['general', 'content']))
        ->assertOk()
        ->assertSeeText(trans('manpleasure.product-page.admin.title'))
        ->assertSee('general[content][manpleasure_product][delivery_note]', false)
        ->assertSee('general[content][manpleasure_product][dispatch_note]', false)
        ->assertSee('general[content][manpleasure_product][after_sales]', false)
        ->assertDontSee('general[content][manpleasure_product][services]', false);
});

it('saves the delivery lines and returns text the product page shows', function () {
    $this->loginAsAdmin();

    post(route('admin.configuration.store', ['general', 'content']), submitProductPageSettings([
        'delivery_note' => 'Plain box from Ipoh',
        'dispatch_note' => 'Same-day dispatch before 3pm',
        'after_sales' => 'Faulty items replaced within 7 days',
    ]))->assertRedirect();

    $page = app(ProductPage::class);

    expect($page->deliveryNote())->toBe('Plain box from Ipoh')
        ->and($page->dispatchNote())->toBe('Same-day dispatch before 3pm')
        ->and($page->afterSales())->toBe(['Faulty items replaced within 7 days']);
});
