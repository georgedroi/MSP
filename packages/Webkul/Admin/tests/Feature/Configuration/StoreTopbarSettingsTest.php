<?php

use App\Support\StoreTopbar;

use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

/**
 * Submit the top bar settings the way the admin form does.
 */
function submitTopbarSettings(array $values)
{
    return [
        'locale' => core()->getDefaultLocaleCodeFromDefaultChannel(),
        'channel' => core()->getDefaultChannel()->code,
        'general' => ['content' => ['manpleasure_topbar' => $values]],
    ];
}

it('shows the top bar settings under Configure, General, Content', function () {
    $this->loginAsAdmin();

    get(route('admin.configuration.index', ['general', 'content']))
        ->assertOk()
        ->assertSeeText(trans('manpleasure.topbar.settings'))
        ->assertSee('general[content][manpleasure_topbar][welcome_text]', false)
        ->assertSee('general[content][manpleasure_topbar][messages]', false)
        ->assertSee('general[content][manpleasure_topbar][scroll_speed]', false)
        ->assertSee(trans('manpleasure.topbar.messages-info'), false)
        ->assertSee('general[content][manpleasure_topbar][facebook_url]', false)
        ->assertSee('general[content][manpleasure_topbar][whatsapp]', false)
        ->assertSee('general[content][manpleasure_topbar][email]', false)
        ->assertSee('general[content][manpleasure_topbar][x_url]', false);
});

it('shows the colour, size, bold, italic, capitals, glow and flashing controls for the moving text', function () {
    $this->loginAsAdmin();

    $response = get(route('admin.configuration.index', ['general', 'content']))->assertOk();

    foreach (['text_color', 'background_color', 'transparent_background', 'text_size', 'bold', 'italic', 'uppercase', 'glow', 'flashing'] as $field) {
        $response->assertSee('general[content][manpleasure_topbar]['.$field.']', false);
    }

    $response->assertSee(trans('manpleasure.topbar.flashing-info'), false)
        ->assertSee(StoreTopbar::DEFAULT_BACKGROUND_COLOR, false);
});

it('saves the look of the moving text', function () {
    $this->loginAsAdmin();

    post(route('admin.configuration.store', ['general', 'content']), submitTopbarSettings([
        'text_color' => '#FFD400',
        'background_color' => '#000000',
        'text_size' => 'large',
        'bold' => '1',
        'italic' => '1',
        'uppercase' => '1',
        'glow' => '1',
        'flashing' => 'fast',
    ]))->assertRedirect();

    $topbar = app(StoreTopbar::class);

    expect($topbar->colorStyle())->toBe('--mp-topbar-text: #ffd400; --mp-topbar-bg: #000000')
        ->and($topbar->textClasses())->toBe('is-size-large is-bold is-italic is-uppercase is-glow is-flash-fast');
});

it('saves a transparent background that takes the place of the background colour', function () {
    $this->loginAsAdmin();

    post(route('admin.configuration.store', ['general', 'content']), submitTopbarSettings([
        'background_color' => '#000000',
        'transparent_background' => '1',
    ]))->assertRedirect();

    expect(app(StoreTopbar::class)->colorStyle())->toBe('--mp-topbar-text: #f6f4f5; --mp-topbar-bg: transparent');

    post(route('admin.configuration.store', ['general', 'content']), submitTopbarSettings([
        'background_color' => '#000000',
        'transparent_background' => '0',
    ]))->assertRedirect();

    expect(app(StoreTopbar::class)->colorStyle())->toBe('--mp-topbar-text: #f6f4f5; --mp-topbar-bg: #000000');
});

it('saves the welcome text and every social link', function () {
    $this->loginAsAdmin();

    post(route('admin.configuration.store', ['general', 'content']), submitTopbarSettings([
        'enabled' => '1',
        'welcome_text' => 'Hello night owls',
        'facebook_url' => 'https://facebook.com/example',
        'whatsapp' => '+60 12-345 6789',
        'email' => 'hello@example.com',
        'x_url' => 'https://x.com/example',
    ]))->assertRedirect();

    $topbar = app(StoreTopbar::class);

    expect($topbar->welcome())->toBe('Hello night owls')
        ->and(collect($topbar->links())->map(fn ($link) => $link['url'])->all())->toBe([
            'facebook' => 'https://facebook.com/example',
            'email' => 'mailto:hello@example.com',
            'x' => 'https://x.com/example',
        ])
        ->and($topbar->whatsappNumber())->toBe('+60 12-345 6789');
});

it('saves the scrolling messages and the scroll speed', function () {
    $this->loginAsAdmin();

    post(route('admin.configuration.store', ['general', 'content']), submitTopbarSettings([
        'messages' => "Free delivery over RM150\nDiscreet plain box",
        'scroll_speed' => 'slow',
    ]))->assertRedirect();

    $topbar = app(StoreTopbar::class);

    expect($topbar->messages())->toBe(['Free delivery over RM150', 'Discreet plain box'])
        ->and($topbar->speed())->toBe(StoreTopbar::SPEEDS['slow']);
});

it('refuses messages longer than the limit', function () {
    $this->loginAsAdmin();

    postJson(route('admin.configuration.store', ['general', 'content']), submitTopbarSettings([
        'messages' => str_repeat('a', 2001),
    ]))->assertJsonValidationErrorFor('general.content.manpleasure_topbar.messages');
});

it('refuses a social link that is not a web address and an invalid email', function () {
    $this->loginAsAdmin();

    postJson(route('admin.configuration.store', ['general', 'content']), submitTopbarSettings([
        'facebook_url' => 'javascript:alert(1)',
        'email' => 'not-an-email',
    ]))
        ->assertJsonValidationErrorFor('general.content.manpleasure_topbar.facebook_url')
        ->assertJsonValidationErrorFor('general.content.manpleasure_topbar.email');
});
