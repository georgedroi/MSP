<?php

use App\Support\WhatsAppMessage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    config(['app.debug' => false]);
    themes()->set('manpleasure');
});

it('shows the store error page with a way home, a contact page and the WhatsApp number', function (int $status) {
    Route::get('/qa-error-page', fn () => throw new HttpException($status));

    $this->get('/qa-error-page')->assertStatus($status)
        ->assertSeeText(trans("shop::app.errors.{$status}.title"))
        ->assertSee(route('shop.home.index'), false)
        ->assertSee(route('shop.cms.page', 'customer-service'), false)
        ->assertSeeText(WhatsAppMessage::displayNumber());
})->with([403, 404, 429, 500]);

it('shows the store name instead of the platform logo on admin error pages', function (int $status) {
    Route::get('/'.config('app.admin_url').'/qa-error-page', fn () => throw new HttpException($status));

    $this->get('/'.config('app.admin_url').'/qa-error-page')->assertStatus($status)
        ->assertSeeText(config('app.name'))
        ->assertDontSee('images/logo.svg', false);
})->with([403, 404, 500, 503]);

it('falls back to the static page when an error page cannot be built', function (string $path) {
    Route::get($path, fn () => throw new RuntimeException('private-server-diagnostic'));
    View::composer(['shop::errors.index', 'admin::errors.index'], fn () => throw new RuntimeException('database is unreachable'));

    $response = $this->get($path);

    $response->assertStatus(503)->assertHeader('Retry-After', '60')
        ->assertDontSee('private-server-diagnostic')->assertDontSee('database is unreachable');

    expect($response->getContent())->toBe(file_get_contents(public_path('server-down.html')));
})->with(['/qa-broken-page', '/admin/qa-broken-page']);

it('keeps the WhatsApp number on the static page the same as the configured one', function () {
    expect(file_get_contents(public_path('server-down.html')))->toContain(WhatsAppMessage::displayNumber());
});

it('shows shop visitors the maintenance page during an update and lets the admin through', function () {
    config(['app.maintenance.driver' => 'cache', 'app.maintenance.store' => 'array']);

    $this->get('/')->assertOk();

    Artisan::call('down', ['--retry' => 60]);
    core()->setCurrentChannel(core()->getCurrentChannel()->fresh());

    $this->get('/')->assertStatus(503)->assertHeader('Retry-After', '60')
        ->assertSeeText(trans('shop::app.errors.503.description'));
    $this->get(route('admin.session.create'))->assertOk();

    Artisan::call('up');
    core()->setCurrentChannel(core()->getCurrentChannel()->fresh());

    $this->get('/')->assertOk();
});
