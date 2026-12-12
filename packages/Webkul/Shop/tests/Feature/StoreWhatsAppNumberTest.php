<?php

use App\Support\WhatsAppMessage;
use Webkul\Core\Repositories\CoreConfigRepository;

/**
 * Run the migration that moves the saved top bar WhatsApp setting to the new number, up or down.
 */
function runStoreWhatsAppNumberMigration(string $direction): void
{
    $migration = require base_path('database/migrations/2026_12_13_000002_update_store_whatsapp_number.php');

    $migration->{$direction}();
}

/**
 * The saved values of the top bar WhatsApp setting.
 */
function topbarWhatsAppValues(): array
{
    return app(CoreConfigRepository::class)
        ->findWhere(['code' => 'general.content.manpleasure_topbar.whatsapp'])
        ->pluck('value')
        ->sort(fn (string $a, string $b) => strcmp($a, $b))
        ->values()
        ->all();
}

it('uses +60 11-6189 9002 as the store WhatsApp number', function () {
    expect(config('manpleasure-contact.whatsapp'))->toBe('601161899002')
        ->and(WhatsAppMessage::displayNumber())->toBe('+60 11-6189 9002');
});

it('writes a nine digit Malaysian number and a number from elsewhere readably, and gives nothing for an invalid one', function (string $number, ?string $display) {
    config(['manpleasure-contact.whatsapp' => $number]);

    expect(WhatsAppMessage::displayNumber())->toBe($display);
})->with([
    'nine digit Malaysian' => ['60123456789', '+60 12-345 6789'],
    'Singapore' => ['6591234567', '+6591234567'],
    'not a number' => ['call us', null],
]);

it('moves the saved top bar WhatsApp setting to the new number, leaves other numbers alone and can move it back', function () {
    $repository = app(CoreConfigRepository::class);

    $repository->deleteWhere(['code' => 'general.content.manpleasure_topbar.whatsapp']);

    $repository->getModel()->create(['code' => 'general.content.manpleasure_topbar.whatsapp', 'value' => '601130731060', 'channel_code' => 'default', 'locale_code' => null]);
    $repository->getModel()->create(['code' => 'general.content.manpleasure_topbar.whatsapp', 'value' => '60199999999', 'channel_code' => 'other', 'locale_code' => null]);

    runStoreWhatsAppNumberMigration('up');

    expect(topbarWhatsAppValues())->toBe(['601161899002', '60199999999']);

    runStoreWhatsAppNumberMigration('down');

    expect(topbarWhatsAppValues())->toBe(['601130731060', '60199999999']);
});
