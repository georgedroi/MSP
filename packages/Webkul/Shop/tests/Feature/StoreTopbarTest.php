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

    expect($html)->toMatch('/<div\s+class="mp-topbar-welcome"\s+v-pre\s*>/')
        ->toContain('<li class="mp-ticker-item">{{ 7*7 }} &lt;b&gt;Hi&lt;/b&gt;</li>')
        ->not->toContain('<b>Hi</b>');
});

it('runs the admin messages once across the bar, entering at the right edge like an LED sign', function () {
    setTopbar(['messages' => "Free delivery over RM150\r\n\r\n   Discreet   plain box   \nNew arrivals weekly", 'scroll_speed' => 'fast']);

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    preg_match('/<div\s+class="mp-topbar-welcome"\s+v-pre\s*>.*?<\/button>/s', $html, $bar);

    preg_match_all('/<ul\s+class="mp-ticker-track"\s*>(.*?)<\/ul>/s', $bar[0], $tracks);

    preg_match_all('/<li class="mp-ticker-item">([^<]*)<\/li>/', $tracks[1][0], $items);

    expect($tracks[0])->toHaveCount(1)
        ->and($bar[0])->not->toContain('aria-hidden="true"><li')
        ->and($items[1])->toBe(['Free delivery over RM150', 'Discreet plain box', 'New arrivals weekly'])
        ->and($bar[0])->toContain('data-speed="80"')
        ->toContain('data-mp-ticker-toggle')
        ->toContain('aria-pressed="false"')
        ->toContain('aria-label="'.e(trans('manpleasure.topbar.pause')).'"')
        ->toContain('data-label-play="'.e(trans('manpleasure.topbar.play')).'"')
        ->not->toContain(e(trans('manpleasure.topbar.welcome')));
});

it('scrolls the welcome text when the admin entered no messages, and shows at most ten messages', function () {
    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect($html)->toContain('<li class="mp-ticker-item">'.e(trans('manpleasure.topbar.welcome')).'</li>')
        ->toContain('data-speed="50"');

    setTopbar(['messages' => implode("\n", array_map(fn ($n) => 'Notice '.$n, range(1, 12)))]);

    $html = get(route('shop.home.index'))->assertOk()->getContent();

    expect(substr_count($html, '<li class="mp-ticker-item">'))->toBe(10)
        ->and($html)->toContain('>Notice 10</li>')
        ->not->toContain('>Notice 11</li>');
});

it('styles the text to enter at the right and leave at the left, pause on hover or the button, and stay still for reduced motion', function () {
    $css = file_get_contents(public_path('themes/shop/manpleasure/storefront.css'));

    expect($css)->toContain('@keyframes mp-ticker{from{transform:translateX(0)}to{transform:translateX(-100%)}}')
        ->toContain('padding:0 0 0 100%;list-style:none;animation:mp-ticker var(--mp-ticker-duration,30s) linear infinite')
        ->toContain('.mp-ticker:hover .mp-ticker-track,.mp-ticker.is-paused .mp-ticker-track{animation-play-state:paused}')
        ->toContain('@media (prefers-reduced-motion:reduce){.mp-ticker-track{padding-left:0;animation:none}')
        ->not->toContain('mp-ticker-group');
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
