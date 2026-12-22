<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Exceptions;

use function Pest\Laravel\get;

it('treats only paths under the admin URL as admin requests', function (string $path, bool $isAdmin) {
    config(['app.admin_url' => 'admin']);

    app()->instance('request', Request::create($path));

    expect(themes()->isAdminRequest())->toBe($isAdmin);
})->with([
    'admin root' => ['/admin', true],
    'admin page' => ['/admin/dashboard', true],
    'wordpress probe' => ['/wp-admin/install.html', false],
    'admin in a later segment' => ['/shop/admin/x.html', false],
    'longer word' => ['/administrator/index.html', false],
    'storefront page' => ['/customer/login', false],
]);

it('renders a storefront page with the shop theme when its url contains admin/', function () {
    Exceptions::fake();

    get('/wp-admin/install.html')
        ->assertOk()
        ->assertDontSee('themes/admin/default/build', false);

    Exceptions::assertNothingReported();
});
