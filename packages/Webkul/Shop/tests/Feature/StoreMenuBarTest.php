<?php

use App\Support\StoreMenuBar;
use MSP\StorefrontTheme\Support\Storefront;
use Webkul\Core\Repositories\CoreConfigRepository;

use function Pest\Laravel\get;

beforeEach(function () {
    config(['responsecache.enabled' => false]);
});

/**
 * Save the menu bar colour for the default channel.
 */
function setMenuBarColor(string $color): void
{
    app(CoreConfigRepository::class)->updateOrCreate(
        ['code' => StoreMenuBar::CONFIG_KEY.'.background_color', 'channel_code' => core()->getDefaultChannel()->code],
        ['value' => $color],
    );
}

/**
 * The storefront home page with one category in the menu bar.
 */
function menuBarHomePage(): string
{
    core()->getCurrentChannel()->theme = 'msp';

    $storefront = Mockery::mock(app(Storefront::class));
    $storefront->shouldReceive('categoryMenu')->andReturn([['name' => 'QA Category', 'url' => url('qa-category'), 'active' => false]]);
    test()->instance(Storefront::class, $storefront);

    return get(route('shop.home.index'))->assertOk()->getContent();
}

it('paints the bar sky blue with dark links until the admin picks a colour', function () {
    expect(menuBarHomePage())->toContain('style="--msp-menu-bg: #87ceeb; --msp-menu-text: #0e0d0c; --msp-menu-accent: #6b1e2a"');
});

it('uses the chosen colour and switches to light links on a dark bar', function () {
    setMenuBarColor('#1A1011');

    expect(menuBarHomePage())->toContain('style="--msp-menu-bg: #1a1011; --msp-menu-text: #cfc8bc; --msp-menu-accent: #c9a24b"');

    setMenuBarColor('#FFE4B5');

    expect(app(StoreMenuBar::class)->style())->toBe('--msp-menu-bg: #ffe4b5; --msp-menu-text: #0e0d0c; --msp-menu-accent: #6b1e2a');
});

it('ignores anything that is not a six-digit hex colour, so nothing else reaches the style attribute', function () {
    setMenuBarColor('red;background:url(x)');

    expect(app(StoreMenuBar::class)->background())->toBe(StoreMenuBar::DEFAULT_BACKGROUND_COLOR)
        ->and(menuBarHomePage())->not->toContain('url(x)');
});
