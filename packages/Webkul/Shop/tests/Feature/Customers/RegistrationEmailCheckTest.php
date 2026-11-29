<?php

use Webkul\Customer\Models\Customer;

use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

function startRegistrationForEmailCheck(): void
{
    post(route('shop.customers.register.phone'), ['country_code' => '60', 'phone' => '0123456781'])
        ->assertRedirectToRoute('shop.customers.register.details');
}

it('tells the register form at once that an email is free to use', function () {
    startRegistrationForEmailCheck();

    postJson(route('shop.customers.register.email_check'), ['email' => 'fresh.address@example.test'])
        ->assertOk()
        ->assertExactJson(['available' => true, 'message' => trans('manpleasure.register.email-available')]);
});

it('tells the register form at once that an email already has an account, ignoring case and spaces', function () {
    Customer::factory()->create(['email' => 'taken.address@example.test']);

    startRegistrationForEmailCheck();

    postJson(route('shop.customers.register.email_check'), ['email' => '  Taken.Address@Example.TEST '])
        ->assertOk()
        ->assertExactJson(['available' => false, 'message' => trans('manpleasure.register.email-taken')]);
});

it('refuses an email check that is not a valid address', function () {
    startRegistrationForEmailCheck();

    postJson(route('shop.customers.register.email_check'), ['email' => 'not-an-email'])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('email');
});

it('answers email checks only for a visitor who has reached the last register step', function () {
    Customer::factory()->create(['email' => 'private.address@example.test']);

    postJson(route('shop.customers.register.email_check'), ['email' => 'private.address@example.test'])
        ->assertForbidden()
        ->assertJsonMissing(['available' => false]);
});

it('puts the live email check on the last register step', function () {
    startRegistrationForEmailCheck();

    get(route('shop.customers.register.details'))
        ->assertOk()
        ->assertSee('<v-register-email-check', false)
        ->assertSee(route('shop.customers.register.email_check'), false);
});
