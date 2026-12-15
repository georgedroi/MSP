<?php

use App\Providers\ManPleasureStorefrontServiceProvider;
use Webkul\Core\Http\Middleware\SecureHeaders;

use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

beforeEach(function () {
    config(['responsecache.enabled' => false]);
});

/**
 * Point the current channel at the given address for this request.
 */
function setChannelHostname(string $hostname): void
{
    core()->getCurrentChannel()->hostname = $hostname;
}

it('stops guessing one customer password after five tries a minute', function () {
    $attempt = fn () => post(route('shop.customer.session.create'), ['email' => 'guess@example.com', 'password' => 'wrong-password']);

    foreach (range(1, ManPleasureStorefrontServiceProvider::LOGIN_ACCOUNT_ATTEMPTS_PER_MINUTE) as $try) {
        expect($attempt()->getStatusCode())->not->toBe(429);
    }

    $attempt()->assertStatus(429);

    expect(trans('shop::app.errors.429.title'))->toBe('429 Too Many Attempts');

    expect(post(route('shop.customer.session.create'), ['email' => 'someone-else@example.com', 'password' => 'wrong-password'])->getStatusCode())->not->toBe(429);
});

it('counts the same email in any case or spacing as one account', function () {
    foreach (range(1, ManPleasureStorefrontServiceProvider::LOGIN_ACCOUNT_ATTEMPTS_PER_MINUTE) as $try) {
        post(route('shop.customer.session.create'), ['email' => $try % 2 ? 'Guess@Example.com ' : 'guess@example.com', 'password' => 'wrong-password']);
    }

    post(route('shop.customer.session.create'), ['email' => 'GUESS@example.com', 'password' => 'wrong-password'])->assertStatus(429);
});

it('caps sign-in attempts from one address across many emails', function () {
    foreach (range(1, ManPleasureStorefrontServiceProvider::LOGIN_ADDRESS_ATTEMPTS_PER_MINUTE) as $try) {
        post(route('shop.customer.session.create'), ['email' => "guess{$try}@example.com", 'password' => 'wrong-password']);
    }

    post(route('shop.customer.session.create'), ['email' => 'fresh@example.com', 'password' => 'wrong-password'])->assertStatus(429);
});

it('limits the storefront sign-in API, forgot password and reset password too', function () {
    foreach (range(1, ManPleasureStorefrontServiceProvider::LOGIN_ACCOUNT_ATTEMPTS_PER_MINUTE) as $try) {
        postJson(route('shop.api.customers.session.create'), ['email' => 'api@example.com', 'password' => 'wrong-password']);
    }

    postJson(route('shop.api.customers.session.create'), ['email' => 'api@example.com', 'password' => 'wrong-password'])->assertStatus(429);

    foreach (range(1, 5) as $try) {
        post(route('shop.customers.forgot_password.store'), ['email' => 'reset@example.com']);
    }

    post(route('shop.customers.forgot_password.store'), ['email' => 'reset@example.com'])->assertStatus(429);

    foreach (range(1, 10) as $try) {
        post(route('shop.customers.reset_password.store'), ['token' => 'x', 'email' => 'reset@example.com', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1']);
    }

    post(route('shop.customers.reset_password.store'), ['token' => 'x', 'email' => 'reset@example.com', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])->assertStatus(429);
});

it('sends the content, referrer and permissions policies and no platform banner', function () {
    $response = get(route('shop.home.index'))->assertOk();

    expect($response->headers->get('Content-Security-Policy'))->toBe("base-uri 'self'; object-src 'self'; frame-ancestors 'none'")
        ->and($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
        ->and($response->headers->get('Permissions-Policy'))->toBe(SecureHeaders::PERMISSIONS_POLICY)
        ->and($response->headers->get('X-Frame-Options'))->toBe('DENY')
        ->and($response->headers->has('X-Built-With'))->toBeFalse();
});

it('points robots.txt at the public site when the channel still holds a local address', function () {
    setChannelHostname('http://localhost:8088');

    $body = get('https://shop.example.com/robots.txt')->assertOk()->getContent();

    expect($body)->toContain('Sitemap: https://shop.example.com/sitemap.xml')
        ->not->toContain('localhost');
});

it('keeps the channel address in robots.txt when it is a real site', function () {
    setChannelHostname('https://mansecretpleasure.example');

    expect(get('https://shop.example.com/robots.txt')->assertOk()->getContent())->toContain('Sitemap: https://mansecretpleasure.example/sitemap.xml');
});
