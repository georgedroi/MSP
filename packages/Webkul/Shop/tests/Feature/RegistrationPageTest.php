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

function registerDetails(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Night',
        'last_name' => 'Owl',
        'address' => ['8 Jalan Ampang', ''],
        'postcode' => '50450',
        'city' => 'Kuala Lumpur',
        'state' => 'KUL',
        'country' => 'MY',
        'email' => 'night.owl@example.test',
        'password' => 'admin123',
    ], $overrides);
}

function registerPhone(string $phone): void
{
    post(route('shop.customers.register.phone'), ['country_code' => '60', 'phone' => $phone])
        ->assertRedirectToRoute('shop.customers.register.details');
}

it('returns a successful response', function () {
    // Act and Assert.
    get(route('shop.customers.register.index'))
        ->assertOk()
        ->assertSeeText(trans('shop::app.customers.signup-form.page-title'));
});

it('should fails validation error when the mobile number is missing on the first step', function () {
    // Act and Assert.
    postJson(route('shop.customers.register.phone'))
        ->assertJsonValidationErrorFor('phone')
        ->assertJsonMissingValidationErrors(['email', 'first_name', 'password'])
        ->assertUnprocessable();
});

it('keeps the first register step open after the code check has used up its own limit', function () {
    // Arrange.
    foreach (range(1, 10) as $try) {
        post(route('manpleasure.phone-verification.check'), ['code' => '123456']);
    }

    // Act and Assert.
    registerPhone('0123456704');
});

it('should fails validation error when certain details are missing on the last step', function () {
    // Act and Assert.
    postJson(route('shop.customers.register.store'))
        ->assertJsonValidationErrorFor('first_name')
        ->assertJsonValidationErrorFor('last_name')
        ->assertJsonValidationErrorFor('address')
        ->assertJsonValidationErrorFor('postcode')
        ->assertJsonValidationErrorFor('city')
        ->assertJsonValidationErrorFor('state')
        ->assertJsonValidationErrorFor('country')
        ->assertJsonValidationErrorFor('email')
        ->assertJsonValidationErrorFor('password')
        ->assertJsonMissingValidationErrors(['agreement'])
        ->assertUnprocessable();
});

it('should fails validation error when password length or country is not valid when register', function () {
    // Act and Assert.
    postJson(route('shop.customers.register.store'), registerDetails(['password' => 'shop', 'country' => 'US']))
        ->assertJsonValidationErrorFor('password')
        ->assertJsonValidationErrorFor('country')
        ->assertJsonMissingValidationErrors(['first_name', 'email'])
        ->assertUnprocessable();
});

it('successfully registers a customer with a default address', function () {
    CoreConfig::where('code', 'customer.settings.email.verification')->update([
        'value' => 0,
    ]);

    registerPhone('12-345 6701');

    // Act and Assert.
    post(route('shop.customers.register.store'), registerDetails())
        ->assertRedirect()
        ->assertSessionHas('success', trans('manpleasure.register.welcome'));

    $customer = Customer::query()->where('phone', '+60123456701')->firstOrFail();

    expect($customer->first_name)->toBe('Night')
        ->and($customer->last_name)->toBe('Owl')
        ->and($customer->email)->toBe('night.owl@example.test')
        ->and($customer->addresses()->where('default_address', 1)->value('address'))->toBe('8 Jalan Ampang');
});

it('asks a customer whose number was not verified to verify the email address', function () {
    // Arrange.
    Mail::fake();

    CoreConfig::factory()->create([
        'code' => 'customer.settings.email.verification',
        'value' => 1,
    ]);

    registerPhone('0123456702');

    // Act and Assert.
    post(route('shop.customers.register.store'), registerDetails())
        ->assertRedirectToRoute('shop.customer.session.index')
        ->assertSessionHas('success', trans('shop::app.customers.signup-form.success-verify'));

    Mail::assertQueued(EmailVerificationNotification::class);

    expect(auth()->guard('customer')->check())->toBeFalse();
});

it('registers a customer and tells both the customer and the admin', function () {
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

    registerPhone('0123456703');

    // Act and Assert.
    post(route('shop.customers.register.store'), registerDetails())
        ->assertRedirect()
        ->assertSessionHas('success', trans('manpleasure.register.welcome'));

    Mail::assertQueued(AdminRegistrationNotification::class);

    Mail::assertQueued(ShopRegistrationNotification::class);
});
