<?php

use App\Support\WhatsAppMessage;
use MSP\StorefrontTheme\Support\HomeSections;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Theme\Repositories\SectionRepository;

/**
 * Run one of the migrations that move the saved store WhatsApp number, up or down.
 */
function runStoreWhatsAppNumberMigration(string $direction, string $file = '2026_12_13_000002_update_store_whatsapp_number.php'): void
{
    $migration = require base_path('database/migrations/'.$file);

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

it('uses +60 11-3073 1060 as the store WhatsApp number', function () {
    expect(config('manpleasure-contact.whatsapp'))->toBe('601130731060')
        ->and(WhatsAppMessage::displayNumber())->toBe('+60 11-3073 1060');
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

it('restores the store number in the top bar setting and the saved MSP sections, and can undo it', function () {
    $repository = app(CoreConfigRepository::class);

    $repository->deleteWhere(['code' => 'general.content.manpleasure_topbar.whatsapp']);

    $repository->getModel()->create(['code' => 'general.content.manpleasure_topbar.whatsapp', 'value' => '601161899002', 'channel_code' => 'default', 'locale_code' => null]);
    $repository->getModel()->create(['code' => 'general.content.manpleasure_topbar.whatsapp', 'value' => '60199999999', 'channel_code' => 'other', 'locale_code' => null]);

    config(['manpleasure-contact.whatsapp' => '601130731060']);

    app(HomeSections::class)->install();
    app(HomeSections::class)->restoreWhatsAppLinks();
    app(HomeSections::class)->replaceWhatsAppNumber('601130731060', '601161899002');

    $sections = fn () => app(SectionRepository::class)->findWhere(['theme_code' => HomeSections::THEME])
        ->flatMap(fn ($section) => $section->translations)
        ->map(fn ($translation) => json_encode([$translation->options, $translation->draft_options], JSON_UNESCAPED_SLASHES))
        ->implode("\n");

    expect($sections())->toContain('wa.me/601161899002');

    runStoreWhatsAppNumberMigration('up', '2026_12_13_000004_restore_store_whatsapp_number.php');

    expect(topbarWhatsAppValues())->toBe(['601130731060', '60199999999'])
        ->and($sections())->not->toContain('601161899002')->toContain('wa.me/601130731060');

    runStoreWhatsAppNumberMigration('down', '2026_12_13_000004_restore_store_whatsapp_number.php');

    expect(topbarWhatsAppValues())->toBe(['601161899002', '60199999999'])
        ->and($sections())->not->toContain('601130731060')->toContain('wa.me/601161899002');
});
