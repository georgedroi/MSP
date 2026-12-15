<?php

use App\Support\StoreMenuBar;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('offers the menu bar colour under Configure, General, Content, with a colour picker and an eyedropper', function () {
    $this->loginAsAdmin();

    $html = get(route('admin.configuration.index', ['general', 'content']))->assertOk()->getContent();

    expect($html)->toContain(e(trans('manpleasure.menu-bar.settings')))
        ->toContain('general[content][manpleasure_menu_bar][background_color]')
        ->toContain(StoreMenuBar::DEFAULT_BACKGROUND_COLOR)
        ->toContain('data-msp-eyedropper')
        ->toContain('aria-label="'.e(trans('manpleasure.color-picker.eyedropper')).'"')
        ->toContain('window.EyeDropper');
});

it('saves the colour from the admin form', function () {
    $this->loginAsAdmin();

    post(route('admin.configuration.store', ['general', 'content']), [
        'locale' => core()->getDefaultLocaleCodeFromDefaultChannel(),
        'channel' => core()->getDefaultChannel()->code,
        'general' => ['content' => ['manpleasure_menu_bar' => ['background_color' => '#123456']]],
    ])->assertRedirect();

    expect(app(StoreMenuBar::class)->background())->toBe('#123456');
});
