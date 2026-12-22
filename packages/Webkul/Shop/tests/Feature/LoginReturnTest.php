<?php

use Illuminate\Support\Facades\Hash;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Faker\Helpers\Customer as CustomerFaker;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    config(['responsecache.enabled' => false]);
});

function loginReturnCustomer(): array
{
    $customer = (new CustomerFaker)->factory()->create([
        'password' => Hash::make($password = 'right-pass-123'),
    ]);

    return [$customer, $password];
}

function openSignInFrom(?string $referer): void
{
    get(route('shop.customer.session.index'), $referer ? ['referer' => $referer] : [])->assertOk();
}

it('returns a customer to the page they came from after signing in', function () {
    [$customer, $password] = loginReturnCustomer();

    openSignInFrom(url('/some-product-page?colour=black'));

    post(route('shop.customer.session.create'), ['email' => $customer->email, 'password' => $password])
        ->assertRedirect('/some-product-page?colour=black');
});

it('still returns to that page after a failed attempt on the sign-in page', function () {
    [$customer, $password] = loginReturnCustomer();

    openSignInFrom(url('/lubricants'));

    post(route('shop.customer.session.create'), ['email' => $customer->email, 'password' => 'WRONG-pass'])
        ->assertSessionHas('error');

    openSignInFrom(route('shop.customer.session.index'));

    post(route('shop.customer.session.create'), ['email' => $customer->email, 'password' => $password])
        ->assertRedirect('/lubricants');
});

it('never returns a customer to another site', function () {
    [$customer, $password] = loginReturnCustomer();

    openSignInFrom('https://evil.example.com/phish');

    post(route('shop.customer.session.create'), ['email' => $customer->email, 'password' => $password])
        ->assertRedirectToRoute('shop.home.index');
});

it('never returns a customer to the admin, the API or a password page', function (string $path) {
    [$customer, $password] = loginReturnCustomer();

    openSignInFrom(url($path));

    post(route('shop.customer.session.create'), ['email' => $customer->email, 'password' => $password])
        ->assertRedirectToRoute('shop.home.index');
})->with([
    'admin' => ['/admin/dashboard'],
    'api' => ['/api/checkout/cart'],
    'forgot password' => ['/customer/forgot-password'],
]);

it('forgets an earlier page when the sign-in address is typed in', function () {
    [$customer, $password] = loginReturnCustomer();

    openSignInFrom(url('/old-page'));

    openSignInFrom(null);

    post(route('shop.customer.session.create'), ['email' => $customer->email, 'password' => $password])
        ->assertRedirectToRoute('shop.home.index');
});

it('sends a guest turned away from an account page back to it after signing in', function () {
    [$customer, $password] = loginReturnCustomer();

    get(route('shop.customers.account.wishlist.index'), ['referer' => url('/some-product-page')])
        ->assertRedirectToRoute('shop.customer.session.index');

    openSignInFrom(url('/some-product-page'));

    post(route('shop.customer.session.create'), ['email' => $customer->email, 'password' => $password])
        ->assertRedirect(route('shop.customers.account.wishlist.index'));
});

it('returns a new customer to the page they came from after registering', function () {
    app(CoreConfigRepository::class)->create([
        'channel' => core()->getCurrentChannelCode(),
        'locale' => 'en',
        'customer' => ['settings' => ['phone_verification' => ['enabled' => '0']]],
    ]);

    get(route('shop.customers.register.index'), ['referer' => url('/condoms')])->assertOk();

    post(route('shop.customers.register.phone'), ['country_code' => '60', 'phone' => '012-555 0101'])
        ->assertRedirect(route('shop.customers.register.details'));

    post(route('shop.customers.register.store'), [
        'first_name' => 'Qa',
        'last_name' => 'Return',
        'country' => 'MY',
        'email' => 'qa.return@example.test',
        'password' => 'secret123',
    ])->assertRedirect('/condoms');

    expect(auth()->guard('customer')->check())->toBeTrue();
});
