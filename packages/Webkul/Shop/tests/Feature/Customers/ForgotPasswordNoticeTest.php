<?php

use Illuminate\Support\Facades\Notification;
use Webkul\Customer\Models\Customer;

use function Pest\Laravel\followingRedirects;

it('tells the customer on the page that the reset link was emailed to them', function () {
    Notification::fake();

    $customer = Customer::factory()->create(['email' => 'qa.reset@example.test']);

    followingRedirects()
        ->post(route('shop.customers.forgot_password.store'), ['email' => $customer->email])
        ->assertOk()
        ->assertSee('mp-auth-notice', false)
        ->assertSeeText(trans('manpleasure.forgot-password.sent', [
            'email' => 'qa.reset@example.test',
            'minutes' => config('auth.passwords.customers.expire'),
        ]));
});

it('tells the customer on the page when a reset link was already sent a moment ago', function () {
    Notification::fake();

    $customer = Customer::factory()->create(['email' => 'qa.reset.again@example.test']);

    $this->post(route('shop.customers.forgot_password.store'), ['email' => $customer->email]);

    followingRedirects()
        ->post(route('shop.customers.forgot_password.store'), ['email' => $customer->email])
        ->assertOk()
        ->assertSeeText(trans('manpleasure.forgot-password.already-sent', ['email' => 'qa.reset.again@example.test']));
});

it('shows a plain notice instead of the mail error when the email cannot be sent', function () {
    Customer::factory()->create(['email' => 'qa.reset.fail@example.test']);

    Notification::shouldReceive('send')->andThrow(new RuntimeException('QA smtp secret detail'));

    followingRedirects()
        ->post(route('shop.customers.forgot_password.store'), ['email' => 'qa.reset.fail@example.test'])
        ->assertOk()
        ->assertSeeText(trans('manpleasure.forgot-password.send-failed'))
        ->assertDontSeeText('QA smtp secret detail');
});
