<?php

use Webkul\Core\Repositories\CoreConfigRepository;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    $this->loginAsAdmin();
});

/**
 * Save payment settings for the current channel and English, the way the configuration page does.
 */
function savePaymentSettings(array $methods): void
{
    app(CoreConfigRepository::class)->create(['channel' => core()->getCurrentChannelCode(), 'locale' => 'en', 'sales' => ['payment_methods' => $methods]]);
}

/**
 * The stored rows of the three manual payment methods, without their timestamps.
 */
function storedPaymentRows(): array
{
    return app(CoreConfigRepository::class)->all()
        ->filter(fn ($row) => preg_match('/\Asales\.payment_methods\.(banktransfer|duitnowqr_manual|tngewallet)\./', $row->code))
        ->map(fn ($row) => [$row->id, $row->code, $row->value, $row->channel_code, $row->locale_code])
        ->sortBy(0)
        ->values()
        ->all();
}

it('shows the three manual methods in checkout order with the channel and locale named once', function () {
    savePaymentSettings([
        'tngewallet' => ['active' => 0, 'sort' => 1],
        'banktransfer' => ['active' => 0, 'sort' => 2],
        'duitnowqr_manual' => ['active' => 0, 'sort' => 3],
    ]);

    $html = get(route('admin.configuration.index', ['sales', 'payment_methods']))->assertOk()->getContent();

    expect(strpos($html, '"code":"tngewallet"'))->toBeLessThan(strpos($html, '"code":"banktransfer"'))
        ->and(strpos($html, '"code":"banktransfer"'))->toBeLessThan(strpos($html, '"code":"duitnowqr_manual"'))
        ->and($html)->toContain(e(trans('payment::settings.pm-heading')))
        ->toContain(e(trans('payment::settings.pm-subtitle')))
        ->toContain(e(trans('payment::settings.pm-scope', ['channel' => core()->getCurrentChannel()->name, 'locale' => core()->getRequestedLocale()->name])))
        ->toContain(route('shop.checkout.onepage.index'))
        ->toContain('role="switch"')
        ->toContain('class="mp-config-footer mp-pm-bar"');
});

it('keeps every stored payment setting when the page is saved without changes', function () {
    $instructions = "Transfer the total.\r\n\r\nSila pindahkan jumlah.\r\n\r\n请转账。";

    savePaymentSettings([
        'banktransfer' => ['active' => 1, 'sort' => 1, 'title' => 'Bank Transfer', 'description' => 'Pay by bank transfer.', 'bank_name' => 'RYT Bank', 'account_name' => 'Four Gems Marketplace', 'account_number' => '9999001319759', 'instructions' => $instructions],
        'duitnowqr_manual' => ['active' => 1, 'sort' => 1, 'title' => 'DuitNow QR', 'description' => 'Pay via DuitNow QR.', 'bank_name' => 'DuitNow', 'account_name' => 'Four Gems Marketplace', 'account_number' => '99990001319759', 'instructions' => $instructions],
        'tngewallet' => ['active' => 0, 'sort' => 6, 'title' => "Touch 'n Go eWallet", 'description' => 'Pay using Touch n Go eWallet.'],
    ]);

    $before = storedPaymentRows();

    $page = [];

    foreach (['banktransfer', 'duitnowqr_manual', 'tngewallet'] as $code) {
        foreach (['active', 'sort', 'bank_name', 'account_name', 'account_number', 'title', 'description', 'instructions'] as $field) {
            $value = core()->getConfigData("sales.payment_methods.{$code}.{$field}", core()->getCurrentChannelCode(), 'en');

            if ($value !== null) {
                $page[$code][$field] = $value;
            }
        }
    }

    $page['duitnowqr_manual']['qr_image'] = null;
    $page['tngewallet']['qr_image'] = null;

    post(route('admin.configuration.store', ['sales', 'payment_methods']), ['channel' => core()->getCurrentChannelCode(), 'locale' => 'en', 'sales' => ['payment_methods' => $page]])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(storedPaymentRows())->toBe($before);
});

it('saves the order, a switch and edited instructions joined as three paragraphs', function () {
    savePaymentSettings([
        'banktransfer' => ['active' => 1, 'sort' => 1, 'title' => 'Bank Transfer', 'bank_name' => 'RYT Bank', 'account_name' => 'Four Gems Marketplace', 'account_number' => '9999001319759'],
        'duitnowqr_manual' => ['active' => 0, 'sort' => 1, 'title' => 'DuitNow QR'],
        'tngewallet' => ['active' => 0, 'sort' => 6, 'title' => 'TnG'],
    ]);

    post(route('admin.configuration.store', ['sales', 'payment_methods']), ['channel' => core()->getCurrentChannelCode(), 'locale' => 'en', 'sales' => ['payment_methods' => [
        'duitnowqr_manual' => ['active' => 0, 'sort' => 1],
        'banktransfer' => ['active' => 1, 'sort' => 2, 'instructions' => "Pay now.\n\nBayar sekarang.\n\n现在付款。"],
        'tngewallet' => ['active' => 0, 'sort' => 3],
    ]]])->assertRedirect()->assertSessionHasNoErrors();

    $saved = fn (string $key) => core()->getConfigData("sales.payment_methods.{$key}", core()->getCurrentChannelCode(), 'en');

    expect([$saved('duitnowqr_manual.sort'), $saved('banktransfer.sort'), $saved('tngewallet.sort')])->toBe(['1', '2', '3'])
        ->and($saved('banktransfer.instructions'))->toBe("Pay now.\n\nBayar sekarang.\n\n现在付款。")
        ->and($saved('banktransfer.title'))->toBe('Bank Transfer');
});
