<?php

use Illuminate\Support\Facades\Mail;
use Webkul\Admin\Mail\Customer\RegistrationNotification as AdminRegistrationNotification;
use Webkul\Core\Models\CoreConfig;
use Webkul\Customer\Models\Customer;
use Webkul\Shop\Mail\Customer\EmailVerificationNotification;
use Webkul\Shop\Mail\Customer\RegistrationNotification as ShopRegistrationNotification;

use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

it('returns a successful response', function () {
    // Act and Assert.
    get(route('shop.customers.register.index'))
        ->assertOk()
        ->assertSeeText(trans('shop::app.customers.signup-form.page-title'));
});

it('should fails validation error when certain inputs are invalid when register', function () {
    // Act and Assert.
    postJson(route('shop.customers.register.store'))
        ->assertJsonValidationErrorFor('username')
        ->assertJsonValidationErrorFor('phone')
        ->assertJsonValidationErrorFor('password')
        ->assertJsonValidationErrorFor('agreement')
        ->assertJsonMissingValidationErrors(['email', 'first_name', 'last_name'])
        ->assertUnprocessable();
});

it('should fails validation error when password length is not valid when register', function () {
    // Act and Assert.
    postJson(route('shop.customers.register.store'), [
        'username' => 'Shopper',
        'country_code' => '60',
        'phone' => '0123456700',
        'password' => 'shop',
        'agreement' => '1',
    ])
        ->assertJsonValidationErrorFor('password')
        ->assertJsonMissingValidationErrors(['username', 'phone', 'agreement'])
        ->assertUnprocessable();
});

it('successfully registers a customer', function () {
    CoreConfig::where('code', 'customer.settings.email.verification')->update([
        'value' => 0,
    ]);

    // Act and Assert.
    post(route('shop.customers.register.store'), [
        'username' => 'Night Owl',
        'country_code' => '60',
        'phone' => '12-345 6701',
        'password' => 'admin123',
        'agreement' => '1',
    ])
        ->assertRedirectToRoute('shop.customer.session.index')
        ->assertSessionHas('success', trans('shop::app.customers.signup-form.success'));

    $customer = Customer::query()->where('phone', '+60123456701')->firstOrFail();

    expect($customer->first_name)->toBe('Night Owl')
        ->and($customer->last_name)->toBe('')
        ->and($customer->email)->toBeNull();
});

it('does not ask a phone-only customer to verify an email address', function () {
    // Arrange.
    Mail::fake();

    CoreConfig::factory()->create([
        'code' => 'customer.settings.email.verification',
        'value' => 1,
    ]);

    // Act and Assert.
    post(route('shop.customers.register.store'), [
        'username' => 'Shopper',
        'country_code' => '60',
        'phone' => '0123456702',
        'password' => 'admin123',
        'agreement' => '1',
    ])
        ->assertRedirectToRoute('shop.customer.session.index')
        ->assertSessionHas('success', trans('shop::app.customers.signup-form.success'));

    Mail::assertNotQueued(EmailVerificationNotification::class);
});

it('registers a customer and tells only the admin, as the customer has no email yet', function () {
    // Arrange.
    Mail::fake();

    CoreConfig::where('code', 'emails.general.notifications.emails.general.notifications.registration')->update([
        'value' => 1,
    ]);

    CoreConfig::where('code', 'emails.general.notifications.emails.general.notifications.customer_registration_confirmation_mail_to_admin')->update([
        'value' => 1,
    ]);

    CoreConfig::where('code', 'customer.settings.email.verification')->update([
        'value' => 0,
    ]);

    // Act and Assert.
    post(route('shop.customers.register.store'), [
        'username' => 'Shopper',
        'country_code' => '60',
        'phone' => '0123456703',
        'password' => 'admin123',
        'agreement' => '1',
    ])
        ->assertRedirectToRoute('shop.customer.session.index')
        ->assertSessionHas('success', trans('shop::app.customers.signup-form.success'));

    Mail::assertQueued(AdminRegistrationNotification::class);

    Mail::assertNotQueued(ShopRegistrationNotification::class);
});
