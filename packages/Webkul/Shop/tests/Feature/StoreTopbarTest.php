<?php

use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Core\Repositories\CurrencyRepository;
use Webkul\Core\Repositories\LocaleRepository;

use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => false]);

    core()->getCurrentChannel()->theme = 'manpleasure';
});

/**
 * Store top bar settings for the current channel.
 */
function setTopbar(array $values): void
{
    app(CoreConfigRepository::class)->create([
        'channel' => core()->getCurrentChannelCode(),
        'locale' => 'en',
        'general' => ['content' => ['manpleasure_topbar' => $values]],
    ]);
}

it('shows the default welcome line in the top bar', function () {
    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toContain('class="mp-topbar"')
        ->toContain(e(trans('manpleasure.topbar.welcome')));
});

it('shows only the social icons the admin filled in, in order', function () {
    setTopbar([
        'facebook_url' => 'https://facebook.com/example',
        'whatsapp' => '+60 12-345 6789',
        'email' => 'hello@example.com',
        'x_url' => 'https://x.com/example',
    ]);

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    preg_match('/<div class="mp-topbar">.*?<\/nav>/s', $html, $bar);

    preg_match_all('/class="mp-topbar-social"\s+aria-label="([^"]+)"/', $bar[0], $labels);

    expect($labels[1])->toBe(['Facebook', 'WhatsApp', 'Email', 'X'])
        ->and($bar[0])->toContain('href="https://wa.me/60123456789"')
        ->toContain('href="mailto:hello@example.com"');

    setTopbar(['facebook_url' => '', 'x_url' => '', 'whatsapp' => '', 'email' => '']);

    expect(get(route('shop.home.index'))->getContent())->not->toContain('class="mp-topbar-social"');
});

it('never links a stored address that is not a web address', function () {
    setTopbar(['facebook_url' => 'javascript:alert(1)', 'x_url' => 'data:text/html,hi']);

    get(route('shop.home.index'))->assertOk()
        ->assertDontSee('javascript:alert(1)', false)
        ->assertDontSee('data:text/html', false);
});

it('shows the admin welcome text without running it as a Vue template', function () {
    setTopbar(['welcome_text' => '{{ 7*7 }} <b>Hi</b>']);

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toMatch('/<p\s+class="mp-topbar-welcome"\s+v-pre\s*>\{\{ 7\*7 \}\} &lt;b&gt;Hi&lt;\/b&gt;<\/p>/');
});

it('keeps the currency and language menus out of the top bar', function () {
    $currencies = app(CurrencyRepository::class);
    $locales = app(LocaleRepository::class);

    $currency = $currencies->findOneByField('code', 'TST') ?? $currencies->create(['code' => 'TST', 'name' => 'Test Money', 'symbol' => 'T$']);
    $locale = $locales->findOneByField('code', 'tst') ?? $locales->create(['code' => 'tst', 'name' => 'Testish', 'direction' => 'ltr']);

    core()->getCurrentChannel()->currencies()->syncWithoutDetaching([$currency->id]);
    core()->getCurrentChannel()->locales()->syncWithoutDetaching([$locale->id]);

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    preg_match('/<div class="mp-topbar">.*?\n<\/div>/s', $html, $bar);

    expect($bar[0])->toContain('class="mp-topbar-welcome"')
        ->not->toContain('switcher')
        ->not->toContain('Testish')
        ->not->toContain('TST');
});

it('hides the top bar when the admin switches it off', function () {
    setTopbar(['enabled' => '0']);

    get(route('shop.home.index'))->assertOk()->assertDontSee('class="mp-topbar"', false);
});
