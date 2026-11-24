<?php

use App\Listeners\SaveCheckoutEmail;
use App\Models\PhoneVerification;
use App\Support\MobileNumber;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Sales\Models\Order;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;

const QA_APP_SECRET = 'qa-app-secret';

beforeEach(function () {
    config([
        'responsecache.enabled' => false,
        'manpleasure-whatsapp.verification_number' => '60111222333',
        'manpleasure-whatsapp.app_secret' => QA_APP_SECRET,
        'manpleasure-whatsapp.verify_token' => 'qa-verify-token',
        'manpleasure-whatsapp.phone_number_id' => null,
    ]);
});

function phoneVerificationEnabled(bool $enabled): void
{
    app(CoreConfigRepository::class)->create([
        'channel' => core()->getCurrentChannelCode(),
        'locale' => 'en',
        'customer' => ['settings' => ['phone_verification' => ['enabled' => $enabled ? '1' : '0']]],
    ]);
}

function registrationInput(array $overrides = []): array
{
    return array_merge([
        'username' => 'Qa Phone',
        'country_code' => '60',
        'phone' => '012-345 6789',
        'password' => 'secret123',
        'agreement' => '1',
    ], $overrides);
}

function whatsappDelivery(string $from, string $body, ?string $secret = QA_APP_SECRET): TestResponse
{
    $json = json_encode(['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['field' => 'messages', 'value' => [
        'metadata' => ['phone_number_id' => '999'],
        'messages' => [['from' => $from, 'type' => 'text', 'text' => ['body' => $body]]],
    ]]]]]]);

    $headers = ['CONTENT_TYPE' => 'application/json'];

    if ($secret !== null) {
        $headers['HTTP_X_HUB_SIGNATURE_256'] = 'sha256='.hash_hmac('sha256', $json, $secret);
    }

    return test()->call('POST', route('manpleasure.whatsapp.webhook.receive'), [], [], [], $headers, $json);
}

function latestVerification(): PhoneVerification
{
    return PhoneVerification::query()->latest('id')->firstOrFail();
}

it('normalizes Malaysian and Singaporean mobile numbers', function (?string $input, ?string $expected) {
    expect(MobileNumber::normalize($input))->toBe($expected);
})->with([
    'local 10 digit' => ['012-345 6789', '+60123456789'],
    'local 11 digit' => ['011 2345 6789', '+601123456789'],
    'with plus' => ['+60 12-345 6789', '+60123456789'],
    'without plus' => ['60123456789', '+60123456789'],
    'international prefix' => ['0060123456789', '+60123456789'],
    'singapore' => ['+65 9123 4567', '+6591234567'],
    'landline refused' => ['03-2345 6789', null],
    'letters refused' => ['01234abc89', null],
    'too short' => ['0123', null],
    'other country' => ['+44 7700 900123', null],
    'null' => [null, null],
]);

it('joins the picked country code to the number as typed', function (?string $country, ?string $input, ?string $expected) {
    expect(MobileNumber::fromCountry($country, $input))->toBe($expected);
})->with([
    'malaysia local with zero' => ['60', '012-345 6789', '+60123456789'],
    'malaysia without zero' => ['60', '12 345 6789', '+60123456789'],
    'malaysia country code typed again' => ['60', '60123456789', '+60123456789'],
    'singapore' => ['65', '9123 4567', '+6591234567'],
    'full number wins over picked country' => ['65', '+60 12-345 6789', '+60123456789'],
    'malaysian number under singapore' => ['65', '012-345 6789', null],
    'unknown country falls back' => ['44', '012-345 6789', '+60123456789'],
    'letters refused' => ['60', '12abc6789', null],
]);

it('asks only for mobile number, username, password and the terms on the register form', function () {
    $response = get(route('shop.customers.register.index'))->assertOk();

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    $names = collect(iterator_to_array($xpath->query('//*[@class="mp-register"]//*[@name]')))
        ->map(fn ($node) => $node->getAttribute('name'))
        ->reject(fn ($name) => $name === '_token')
        ->unique()
        ->values()
        ->all();

    expect($names)->toBe(['country_code', 'phone', 'username', 'password', 'agreement'])
        ->and($xpath->query('//*[@name="phone"]')->item(0)?->getAttribute('rules'))->toBe('required');
});

it('refuses to register without agreeing to the terms', function () {
    phoneVerificationEnabled(false);

    post(route('shop.customers.register.store'), registrationInput(['agreement' => null]))
        ->assertSessionHasErrors(['agreement' => trans('manpleasure.phone.agreement-required')]);

    expect(Customer::query()->where('phone', '+60123456789')->exists())->toBeFalse();
});

it('saves the checkout email to a customer who registered without one', function () {
    phoneVerificationEnabled(false);
    post(route('shop.customers.register.store'), registrationInput());
    post(route('shop.customers.register.store'), registrationInput(['phone' => '0123456788']));

    $customer = Customer::query()->where('phone', '+60123456789')->firstOrFail();
    $other = Customer::query()->where('phone', '+60123456788')->firstOrFail();
    $listener = app(SaveCheckoutEmail::class);

    $listener->handle(new Order(['customer_id' => $customer->id, 'customer_email' => ' Buyer@Example.test ']));
    $listener->handle(new Order(['customer_id' => $customer->id, 'customer_email' => 'second@example.test']));
    $listener->handle(new Order(['customer_id' => $other->id, 'customer_email' => 'buyer@example.test']));

    expect($customer->fresh()->email)->toBe('buyer@example.test')
        ->and($other->fresh()->email)->toBeNull();
});

it('registers with a phone only when verification is off and signs in with any phone format', function () {
    phoneVerificationEnabled(false);

    post(route('shop.customers.register.store'), registrationInput())
        ->assertRedirect(route('shop.customer.session.index'));

    $customer = Customer::query()->where('phone', '+60123456789')->firstOrFail();

    expect($customer->email)->toBeNull()
        ->and($customer->phone_verified_at)->toBeNull()
        ->and((bool) $customer->is_verified)->toBeTrue();

    post(route('shop.customer.session.create'), ['email' => '+60 12 345 6789', 'password' => 'secret123'])
        ->assertRedirect();

    expect(auth()->guard('customer')->id())->toBe($customer->id);
});

it('refuses invalid and already registered phone numbers', function () {
    phoneVerificationEnabled(false);

    post(route('shop.customers.register.store'), registrationInput(['phone' => '03-2345 6789']))
        ->assertSessionHasErrors('phone');

    post(route('shop.customers.register.store'), registrationInput())->assertSessionHasNoErrors();

    post(route('shop.customers.register.store'), registrationInput(['phone' => '+60 12-345 6789']))
        ->assertSessionHasErrors(['phone' => trans('manpleasure.phone.taken')]);

    expect(Customer::query()->where('phone', '+60123456789')->count())->toBe(1);
});

it('refuses a wrong password and an unrecognised sign-in identifier', function () {
    phoneVerificationEnabled(false);

    post(route('shop.customers.register.store'), registrationInput());

    post(route('shop.customer.session.create'), ['email' => '0123456789', 'password' => 'wrong-pass'])->assertRedirect();
    post(route('shop.customer.session.create'), ['email' => 'not a phone', 'password' => 'secret123'])->assertRedirect();

    expect(auth()->guard('customer')->check())->toBeFalse();
});

it('holds the registration until the code arrives from the same WhatsApp number', function () {
    phoneVerificationEnabled(true);

    post(route('shop.customers.register.store'), registrationInput())
        ->assertRedirect(route('manpleasure.phone-verification.show'));

    expect(Customer::query()->where('phone', '+60123456789')->exists())->toBeFalse();

    $verification = latestVerification();

    get(route('manpleasure.phone-verification.show'))->assertOk()
        ->assertSee('https://wa.me/60111222333?text=VERIFY%20'.$verification->code, false)
        ->assertSee('VERIFY '.$verification->code);

    getJson(route('manpleasure.phone-verification.status'))->assertJson(['status' => 'pending']);

    whatsappDelivery('60199999999', 'VERIFY '.$verification->code)->assertOk();

    expect(Customer::query()->where('phone', '+60123456789')->exists())->toBeFalse();

    whatsappDelivery('60123456789', 'verify '.$verification->code)->assertOk();

    $customer = Customer::query()->where('phone', '+60123456789')->firstOrFail();

    expect($customer->phone_verified_at)->not->toBeNull()
        ->and((bool) $customer->is_verified)->toBeTrue()
        ->and($customer->first_name)->toBe('Qa Phone')
        ->and(latestVerification()->payload)->toBeNull();

    getJson(route('manpleasure.phone-verification.status'))->assertJson(['status' => 'verified']);

    expect(auth()->guard('customer')->id())->toBe($customer->id);

    getJson(route('manpleasure.phone-verification.status'))->assertNotFound();
});

it('ignores unsigned or wrongly signed webhook deliveries', function () {
    phoneVerificationEnabled(true);

    post(route('shop.customers.register.store'), registrationInput());

    $code = latestVerification()->code;

    whatsappDelivery('60123456789', 'VERIFY '.$code, null)->assertForbidden();
    whatsappDelivery('60123456789', 'VERIFY '.$code, 'attacker-secret')->assertForbidden();

    expect(latestVerification()->status)->toBe(PhoneVerification::STATUS_PENDING);
});

it('does not accept an expired code', function () {
    phoneVerificationEnabled(true);

    post(route('shop.customers.register.store'), registrationInput());

    $verification = latestVerification();
    $verification->update(['expires_at' => Carbon::now()->subMinute()]);

    whatsappDelivery('60123456789', 'VERIFY '.$verification->code)->assertOk();

    expect(Customer::query()->where('phone', '+60123456789')->exists())->toBeFalse();

    getJson(route('manpleasure.phone-verification.status'))->assertJson(['status' => 'expired']);
});

it('reports a conflict when the number was registered while the code was pending', function () {
    phoneVerificationEnabled(true);

    post(route('shop.customers.register.store'), registrationInput());

    $code = latestVerification()->code;

    phoneVerificationEnabled(false);
    post(route('shop.customers.register.store'), registrationInput(['username' => 'Other']));
    phoneVerificationEnabled(true);

    whatsappDelivery('60123456789', 'VERIFY '.$code)->assertOk();

    expect(PhoneVerification::query()->where('code', $code)->value('status'))->toBe(PhoneVerification::STATUS_CONFLICT)
        ->and(Customer::query()->where('phone', '+60123456789')->count())->toBe(1);
});

it('resets a password after the phone is proven over WhatsApp', function () {
    phoneVerificationEnabled(false);
    post(route('shop.customers.register.store'), registrationInput());
    phoneVerificationEnabled(true);

    post(route('manpleasure.phone-reset.store'), ['phone' => '0123456789'])
        ->assertRedirect(route('manpleasure.phone-verification.show'));

    get(route('manpleasure.phone-reset.edit'))->assertRedirect(route('manpleasure.phone-reset.create'));

    whatsappDelivery('60123456789', 'VERIFY '.latestVerification()->code)->assertOk();

    getJson(route('manpleasure.phone-verification.status'))
        ->assertJson(['status' => 'verified', 'redirect' => route('manpleasure.phone-reset.edit')]);

    get(route('manpleasure.phone-reset.edit'))->assertOk()->assertSee('+60123456789');

    post(route('manpleasure.phone-reset.update'), ['password' => 'newpass1', 'password_confirmation' => 'newpass1'])
        ->assertRedirect(route('shop.customers.account.profile.index'));

    $customer = Customer::query()->where('phone', '+60123456789')->firstOrFail();

    expect(Hash::check('newpass1', $customer->password))->toBeTrue()
        ->and($customer->phone_verified_at)->not->toBeNull();

    post(route('manpleasure.phone-reset.update'), ['password' => 'another1', 'password_confirmation' => 'another1'])
        ->assertRedirect(route('manpleasure.phone-reset.create'));

    expect(Hash::check('newpass1', $customer->fresh()->password))->toBeTrue();
});

it('tells the phone owner when no account uses the number', function () {
    phoneVerificationEnabled(true);

    post(route('manpleasure.phone-reset.store'), ['phone' => '0198887777']);

    whatsappDelivery('60198887777', 'VERIFY '.latestVerification()->code)->assertOk();

    getJson(route('manpleasure.phone-verification.status'))->assertJson(['status' => 'no_account']);

    get(route('manpleasure.phone-reset.edit'))->assertRedirect(route('manpleasure.phone-reset.create'));
});

it('answers the Meta subscription check only with the configured token', function () {
    get(route('manpleasure.whatsapp.webhook.verify', ['hub.mode' => 'subscribe', 'hub.verify_token' => 'qa-verify-token', 'hub.challenge' => '12345']))
        ->assertOk()->assertSeeText('12345');

    get(route('manpleasure.whatsapp.webhook.verify', ['hub.mode' => 'subscribe', 'hub.verify_token' => 'wrong', 'hub.challenge' => '12345']))
        ->assertForbidden();
});

it('keeps the WhatsApp reset hidden while verification is off', function () {
    phoneVerificationEnabled(false);

    get(route('shop.customers.forgot_password.create'))->assertOk()->assertDontSee(route('manpleasure.phone-reset.create'));
    get(route('manpleasure.phone-reset.create'))->assertRedirect(route('shop.customers.forgot_password.create'));
});
