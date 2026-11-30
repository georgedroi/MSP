<?php

use App\Listeners\SaveCheckoutEmail;
use App\Models\PhoneVerification;
use App\Support\MobileNumber;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Sales\Models\Order;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    config([
        'responsecache.enabled' => false,
        'manpleasure-whatsapp.phone_number_id' => '1234567890',
        'manpleasure-whatsapp.access_token' => 'qa-access-token',
        'manpleasure-whatsapp.template' => 'verification_code',
        'manpleasure-whatsapp.template_language' => 'en',
        'manpleasure-whatsapp.graph_version' => 'v25.0',
    ]);

    Http::preventStrayRequests();
});

function phoneVerificationEnabled(bool $enabled): void
{
    app(CoreConfigRepository::class)->create([
        'channel' => core()->getCurrentChannelCode(),
        'locale' => 'en',
        'customer' => ['settings' => ['phone_verification' => ['enabled' => $enabled ? '1' : '0']]],
    ]);
}

function fakeWhatsApp(int $status = 200): void
{
    Http::fake(['graph.facebook.com/*' => Http::response(
        $status === 200 ? ['messages' => [['id' => 'wamid.qa']]] : ['error' => ['message' => 'Recipient not allowed', 'code' => 131030]],
        $status
    )]);
}

function phoneInput(string $phone = '012-345 6789'): array
{
    return ['country_code' => '60', 'phone' => $phone];
}

function detailsInput(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Qa',
        'last_name' => 'Phone',
        'address' => ['12 Jalan Bukit', 'Unit 3A'],
        'postcode' => '50450',
        'city' => 'Kuala Lumpur',
        'state' => 'KUL',
        'country' => 'MY',
        'email' => 'qa.phone@example.test',
        'password' => 'secret123',
    ], $overrides);
}

function registerWithoutVerification(string $phone = '012-345 6789', array $overrides = []): void
{
    post(route('shop.customers.register.phone'), phoneInput($phone))->assertRedirect(route('shop.customers.register.details'));

    post(route('shop.customers.register.store'), detailsInput($overrides))->assertSessionHasNoErrors();

    auth()->guard('customer')->logout();
}

function enterCode(string $code): TestResponse
{
    return post(route('manpleasure.phone-verification.check'), ['code' => $code]);
}

function wrongCode(PhoneVerification $verification): string
{
    return $verification->code === '111111' ? '222222' : '111111';
}

function latestVerification(): PhoneVerification
{
    return PhoneVerification::query()->latest('id')->firstOrFail();
}

it('normalizes Malaysian mobile numbers and refuses other countries', function (?string $input, ?string $expected) {
    expect(MobileNumber::normalize($input))->toBe($expected);
})->with([
    'local 10 digit' => ['012-345 6789', '+60123456789'],
    'local 11 digit' => ['011 2345 6789', '+601123456789'],
    'with plus' => ['+60 12-345 6789', '+60123456789'],
    'without plus' => ['60123456789', '+60123456789'],
    'international prefix' => ['0060123456789', '+60123456789'],
    'singapore refused' => ['+65 9123 4567', null],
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
    'singapore refused' => ['65', '9123 4567', null],
    'full number wins over picked country' => ['65', '+60 12-345 6789', '+60123456789'],
    'unknown country falls back' => ['44', '012-345 6789', '+60123456789'],
    'letters refused' => ['60', '12abc6789', null],
]);

it('asks only for the mobile number on the first register step', function () {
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

    expect($names)->toBe(['country_code', 'phone'])
        ->and($xpath->query('//*[@name="phone"]')->item(0)?->getAttribute('rules'))->toBe('required')
        ->and($response->getContent())->not->toContain(trans('shop::app.customers.signup-form.form-signup-text'));
});

it('asks for name, address, email, password and the terms on the details step', function () {
    phoneVerificationEnabled(false);

    post(route('shop.customers.register.phone'), phoneInput());

    $response = get(route('shop.customers.register.details'))->assertOk()->assertSee('+60123456789');

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    $names = collect(iterator_to_array($xpath->query('//*[@class="mp-register"]//*[@name]')))
        ->map(fn ($node) => $node->getAttribute('name'))
        ->reject(fn ($name) => $name === '_token')
        ->unique()
        ->values()
        ->all();

    expect($names)->toBe(['first_name', 'last_name', 'address[0]', 'address[1]', 'postcode', 'city', 'state', 'country', 'email', 'password']);
});

it('keeps the details step closed until a mobile number is given', function () {
    phoneVerificationEnabled(false);

    get(route('shop.customers.register.details'))->assertRedirect(route('shop.customers.register.index'));

    post(route('shop.customers.register.store'), detailsInput())->assertRedirect(route('shop.customers.register.index'));

    expect(Customer::query()->where('email', 'qa.phone@example.test')->exists())->toBeFalse();
});

it('treats pressing Register as agreeing to the terms, with no tick box', function () {
    phoneVerificationEnabled(false);

    post(route('shop.customers.register.phone'), phoneInput());

    get(route('shop.customers.register.details'))
        ->assertOk()
        ->assertDontSee('name="agreement"', false)
        ->assertSeeText(trans('manpleasure.phone.agreement'))
        ->assertSee(url('/page/terms-conditions'), false)
        ->assertSee(url('/page/privacy-policy'), false);

    post(route('shop.customers.register.store'), detailsInput())->assertSessionHasNoErrors();

    expect(Customer::query()->where('phone', '+60123456789')->exists())->toBeTrue();
});

it('saves the checkout email to a customer who has none', function () {
    phoneVerificationEnabled(false);
    registerWithoutVerification();
    registerWithoutVerification('0123456788', ['email' => 'other@example.test']);

    $customer = Customer::query()->where('phone', '+60123456789')->firstOrFail();
    $other = Customer::query()->where('phone', '+60123456788')->firstOrFail();
    $customer->update(['email' => null]);
    $listener = app(SaveCheckoutEmail::class);

    $listener->handle(new Order(['customer_id' => $customer->id, 'customer_email' => ' Buyer@Example.test ']));
    $listener->handle(new Order(['customer_id' => $customer->id, 'customer_email' => 'second@example.test']));
    $listener->handle(new Order(['customer_id' => $other->id, 'customer_email' => 'buyer@example.test']));

    expect($customer->fresh()->email)->toBe('buyer@example.test')
        ->and($other->fresh()->email)->toBe('other@example.test');
});

it('registers in two steps when verification is off, saves the default address and signs in with any phone format', function () {
    phoneVerificationEnabled(false);

    post(route('shop.customers.register.phone'), phoneInput())
        ->assertRedirect(route('shop.customers.register.details'));

    expect(PhoneVerification::query()->exists())->toBeFalse();

    post(route('shop.customers.register.store'), detailsInput())->assertRedirect();

    $customer = Customer::query()->where('phone', '+60123456789')->firstOrFail();
    $address = $customer->addresses()->firstOrFail();

    expect($customer->first_name)->toBe('Qa')
        ->and($customer->last_name)->toBe('Phone')
        ->and($customer->email)->toBe('qa.phone@example.test')
        ->and($customer->phone_verified_at)->toBeNull()
        ->and(auth()->guard('customer')->id())->toBe($customer->id)
        ->and($address->address)->toBe("12 Jalan Bukit\nUnit 3A")
        ->and($address->postcode)->toBe('50450')
        ->and($address->city)->toBe('Kuala Lumpur')
        ->and($address->state)->toBe('KUL')
        ->and($address->country)->toBe('MY')
        ->and($address->phone)->toBe('+60123456789')
        ->and((bool) $address->default_address)->toBeTrue();

    get(route('shop.customers.register.details'))->assertRedirect(route('shop.customers.register.index'));

    auth()->guard('customer')->logout();

    post(route('shop.customer.session.create'), ['email' => '+60 12 345 6789', 'password' => 'secret123'])
        ->assertRedirect();

    expect(auth()->guard('customer')->id())->toBe($customer->id);
});

it('registers with only an email and a password, leaving the name and the address empty', function () {
    phoneVerificationEnabled(false);

    post(route('shop.customers.register.phone'), phoneInput());

    post(route('shop.customers.register.store'), [
        'first_name' => '',
        'last_name' => '',
        'address' => ['', ''],
        'postcode' => '',
        'city' => '',
        'state' => '',
        'country' => 'MY',
        'email' => 'only.email@example.test',
        'password' => 'secret123',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $customer = Customer::query()->where('email', 'only.email@example.test')->firstOrFail();

    expect($customer->first_name)->toBe('')
        ->and($customer->last_name)->toBe('')
        ->and($customer->phone)->toBe('+60123456789')
        ->and($customer->addresses()->count())->toBe(0)
        ->and(auth()->guard('customer')->id())->toBe($customer->id);

    get(route('shop.customers.account.profile.index'))->assertOk();
});

it('still requires the email and the password, and a started address to be complete', function () {
    phoneVerificationEnabled(false);

    post(route('shop.customers.register.phone'), phoneInput());

    post(route('shop.customers.register.store'), detailsInput(['email' => '', 'password' => '']))
        ->assertSessionHasErrors(['email', 'password']);

    post(route('shop.customers.register.store'), detailsInput(['address' => ['', ''], 'postcode' => '', 'state' => '']))
        ->assertSessionHasErrors([
            'address.0' => trans('manpleasure.register.address-incomplete'),
            'postcode' => trans('manpleasure.register.address-incomplete'),
            'state' => trans('manpleasure.register.address-incomplete'),
        ]);

    expect(Customer::query()->where('phone', '+60123456789')->exists())->toBeFalse();
});

it('marks only the email and the password as required on the details step', function () {
    phoneVerificationEnabled(false);

    post(route('shop.customers.register.phone'), phoneInput());

    $response = get(route('shop.customers.register.details'))->assertOk()->assertSee(trans('manpleasure.register.address-optional'));

    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    $required = collect(iterator_to_array($xpath->query('//label[contains(concat(" ", @class, " "), " required ")]')))
        ->map(fn ($node) => $node->getAttribute('for'))
        ->all();

    $rules = collect(iterator_to_array($xpath->query('//*[@class="mp-register"]//*[@name][@rules]')))
        ->mapWithKeys(fn ($node) => [$node->getAttribute('name') => $node->getAttribute('rules')])
        ->filter(fn ($rule) => str_contains($rule, 'required'))
        ->keys()
        ->all();

    expect($required)->toBe(['email', 'password'])
        ->and($rules)->toBe(['email', 'password'])
        ->and($xpath->query('//*[@required]')->length)->toBe(0);
});

it('lets a customer without a first name save the profile', function () {
    phoneVerificationEnabled(false);

    $customer = Customer::factory()->create(['first_name' => '', 'last_name' => '', 'phone' => '+60123456780']);

    test()->actingAs($customer, 'customer');

    post(route('shop.customers.account.profile.update'), [
        'first_name' => '',
        'last_name' => '',
        'gender' => 'Male',
        'email' => $customer->email,
        'phone' => '+60123456780',
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect($customer->fresh()->first_name)->toBe('');
});

it('refuses invalid and already registered phone numbers, and an email already in use', function () {
    phoneVerificationEnabled(false);

    post(route('shop.customers.register.phone'), phoneInput('03-2345 6789'))
        ->assertSessionHasErrors('phone');

    registerWithoutVerification();

    post(route('shop.customers.register.phone'), phoneInput('+60 12-345 6789'))
        ->assertSessionHasErrors(['phone' => trans('manpleasure.phone.taken')]);

    post(route('shop.customers.register.phone'), phoneInput('0123456788'))->assertSessionHasNoErrors();

    post(route('shop.customers.register.store'), detailsInput())
        ->assertSessionHasErrors(['email' => trans('manpleasure.register.email-taken')]);

    expect(Customer::query()->where('phone', '+60123456789')->count())->toBe(1)
        ->and(Customer::query()->where('phone', '+60123456788')->exists())->toBeFalse();
});

it('refuses a wrong password and an unrecognised sign-in identifier', function () {
    phoneVerificationEnabled(false);

    registerWithoutVerification();

    post(route('shop.customer.session.create'), ['email' => '0123456789', 'password' => 'wrong-pass'])->assertRedirect();
    post(route('shop.customer.session.create'), ['email' => 'not a phone', 'password' => 'secret123'])->assertRedirect();

    expect(auth()->guard('customer')->check())->toBeFalse();
});

it('offers only Malaysia and its states on the details step and refuses another country or state', function () {
    phoneVerificationEnabled(false);

    post(route('shop.customers.register.phone'), phoneInput());

    get(route('shop.customers.register.details'))->assertOk()
        ->assertSee('<option value="SGR">Selangor</option>', false)
        ->assertSee('<option value="SBH">Sabah</option>', false)
        ->assertDontSee('<option value="SG">Singapore</option>', false)
        ->assertSee('<input type="hidden" name="country" value="MY">', false)
        ->assertSee(trans('manpleasure.register.state-choose'));

    post(route('shop.customers.register.store'), detailsInput(['country' => 'SG', 'state' => 'SG']))
        ->assertSessionHasErrors('country');

    post(route('shop.customers.register.store'), detailsInput(['state' => 'SG']))
        ->assertSessionHasErrors(['state' => trans('manpleasure.register.state-invalid')]);

    post(route('shop.customers.register.store'), detailsInput(['state' => 'Wilayah Persekutuan']))
        ->assertSessionHasErrors('state');

    expect(Customer::query()->where('phone', '+60123456789')->exists())->toBeFalse();
});

it('refuses an email that is already registered in any letter case', function () {
    phoneVerificationEnabled(false);

    registerWithoutVerification();

    post(route('shop.customers.register.phone'), phoneInput('0123456788'));

    post(route('shop.customers.register.store'), detailsInput(['email' => ' QA.Phone@Example.TEST ']))
        ->assertSessionHasErrors(['email' => trans('manpleasure.register.email-taken')]);

    expect(Customer::query()->where('phone', '+60123456788')->exists())->toBeFalse();
});

it('treats verification as off until the Cloud API number and token are set', function () {
    phoneVerificationEnabled(true);

    config(['manpleasure-whatsapp.access_token' => null]);

    post(route('shop.customers.register.phone'), phoneInput())
        ->assertRedirect(route('shop.customers.register.details'));

    Http::assertNothingSent();
});

it('sends a code by WhatsApp and asks for the details only after the right code is typed', function () {
    phoneVerificationEnabled(true);
    fakeWhatsApp();

    post(route('shop.customers.register.phone'), phoneInput())
        ->assertRedirect(route('manpleasure.phone-verification.show'));

    $verification = latestVerification();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://graph.facebook.com/v25.0/1234567890/messages'
        && $request->hasHeader('Authorization', 'Bearer qa-access-token')
        && $request['to'] === '60123456789'
        && $request['template']['name'] === 'verification_code'
        && $request['template']['components'][0]['parameters'][0]['text'] === $verification->code
        && $request['template']['components'][1]['parameters'][0]['text'] === $verification->code);

    get(route('manpleasure.phone-verification.show'))->assertOk()
        ->assertSee(trans('manpleasure.phone.verify.intro', ['phone' => '+60123456789']))
        ->assertSee(trans('manpleasure.register.step', ['step' => 2, 'total' => 3]))
        ->assertDontSee($verification->code);

    get(route('shop.customers.register.details'))->assertRedirect(route('shop.customers.register.index'));
    post(route('shop.customers.register.store'), detailsInput())->assertRedirect(route('shop.customers.register.index'));

    enterCode(wrongCode($verification))
        ->assertSessionHasErrors(['code' => trans('manpleasure.phone.verify.code-wrong', ['left' => 4])]);

    enterCode('12ab')->assertSessionHasErrors(['code' => trans('manpleasure.phone.verify.code-invalid')]);

    expect(latestVerification()->status)->toBe(PhoneVerification::STATUS_PENDING);

    enterCode($verification->code)->assertRedirect(route('shop.customers.register.details'));

    expect(latestVerification()->status)->toBe(PhoneVerification::STATUS_VERIFIED)
        ->and(Customer::query()->where('phone', '+60123456789')->exists())->toBeFalse();

    get(route('shop.customers.register.details'))->assertOk()
        ->assertSee('+60123456789')
        ->assertSee(trans('manpleasure.register.verified'));

    post(route('shop.customers.register.store'), detailsInput())->assertRedirect();

    $customer = Customer::query()->where('phone', '+60123456789')->firstOrFail();

    expect($customer->phone_verified_at)->not->toBeNull()
        ->and((bool) $customer->is_verified)->toBeTrue()
        ->and($customer->email)->toBe('qa.phone@example.test')
        ->and($customer->addresses()->value('state'))->toBe('KUL')
        ->and(latestVerification()->consumed_at)->not->toBeNull()
        ->and(auth()->guard('customer')->id())->toBe($customer->id);

    auth()->guard('customer')->logout();

    post(route('shop.customers.register.store'), detailsInput(['email' => 'again@example.test']))
        ->assertRedirect(route('shop.customers.register.index'));

    expect(Customer::query()->where('phone', '+60123456789')->count())->toBe(1);
});

it('locks the attempt after five wrong codes', function () {
    phoneVerificationEnabled(true);
    fakeWhatsApp();

    post(route('shop.customers.register.phone'), phoneInput());

    $verification = latestVerification();

    foreach (range(1, 4) as $try) {
        enterCode(wrongCode($verification))->assertSessionHasErrors('code');
    }

    enterCode(wrongCode($verification))
        ->assertRedirect(route('shop.customers.register.index'))
        ->assertSessionHas('warning', trans('manpleasure.phone.verify.locked'));

    expect(latestVerification()->status)->toBe(PhoneVerification::STATUS_LOCKED);

    enterCode($verification->code)->assertRedirect(route('shop.customers.register.index'));

    get(route('shop.customers.register.details'))->assertRedirect(route('shop.customers.register.index'));
});

it('stays on the number step when WhatsApp refuses to deliver the code', function () {
    phoneVerificationEnabled(true);
    fakeWhatsApp(400);

    post(route('shop.customers.register.phone'), phoneInput())
        ->assertSessionHasErrors(['phone' => trans('manpleasure.phone.verify.send-failed')]);

    get(route('manpleasure.phone-verification.show'))->assertRedirect(route('shop.customers.register.index'));
});

it('limits how often a code is sent to one number', function () {
    phoneVerificationEnabled(true);
    fakeWhatsApp();

    post(route('shop.customers.register.phone'), phoneInput());

    $first = latestVerification()->code;

    post(route('manpleasure.phone-verification.resend'))
        ->assertSessionHasErrors(['code' => trans('manpleasure.phone.verify.wait')]);

    $this->travel(61)->seconds();

    post(route('manpleasure.phone-verification.resend'))
        ->assertRedirect(route('manpleasure.phone-verification.show'))
        ->assertSessionHas('success', trans('manpleasure.phone.verify.resent'));

    Http::assertSentCount(2);

    $verification = latestVerification();

    expect(PhoneVerification::query()->count())->toBe(2)
        ->and($verification->attempts)->toBe(0);

    if ($verification->code !== $first) {
        enterCode($first)->assertSessionHasErrors('code');
    }

    foreach (range(1, 3) as $more) {
        post(route('shop.customers.register.phone'), phoneInput())->assertRedirect(route('manpleasure.phone-verification.show'));
    }

    post(route('shop.customers.register.phone'), phoneInput())
        ->assertSessionHasErrors(['phone' => trans('manpleasure.phone.verify.too-many')]);

    Http::assertSentCount(5);
});

it('closes the details step when the verified number was not used in time', function () {
    phoneVerificationEnabled(true);
    fakeWhatsApp();

    post(route('shop.customers.register.phone'), phoneInput());

    enterCode(latestVerification()->code)->assertRedirect(route('shop.customers.register.details'));

    latestVerification()->update(['verified_at' => Carbon::now()->subMinutes(31)]);

    get(route('shop.customers.register.details'))->assertRedirect(route('shop.customers.register.index'));
});

it('refuses the details when the verified number was registered in the meantime', function () {
    phoneVerificationEnabled(true);
    fakeWhatsApp();

    post(route('shop.customers.register.phone'), phoneInput());

    enterCode(latestVerification()->code);

    Customer::factory()->create(['phone' => '+60123456789']);

    post(route('shop.customers.register.store'), detailsInput())
        ->assertRedirect(route('shop.customers.register.index'))
        ->assertSessionHas('warning', trans('manpleasure.register.number-taken'));

    expect(Customer::query()->where('phone', '+60123456789')->count())->toBe(1);
});

it('does not accept an expired code', function () {
    phoneVerificationEnabled(true);
    fakeWhatsApp();

    post(route('shop.customers.register.phone'), phoneInput());

    $verification = latestVerification();
    $verification->update(['expires_at' => Carbon::now()->subMinute()]);

    get(route('manpleasure.phone-verification.show'))->assertOk()->assertSee(trans('manpleasure.phone.verify.expired'));

    enterCode($verification->code)->assertSessionHasErrors(['code' => trans('manpleasure.phone.verify.expired')]);

    expect(latestVerification()->status)->toBe(PhoneVerification::STATUS_PENDING);

    get(route('shop.customers.register.details'))->assertRedirect(route('shop.customers.register.index'));
});

it('reports a conflict when the number was registered while the code was pending', function () {
    phoneVerificationEnabled(true);
    fakeWhatsApp();

    post(route('shop.customers.register.phone'), phoneInput());

    $verification = latestVerification();

    Customer::factory()->create(['phone' => '+60123456789']);

    enterCode($verification->code)
        ->assertRedirect(route('shop.customers.register.index'))
        ->assertSessionHas('warning', trans('manpleasure.phone.verify.conflict'));

    expect($verification->fresh()->status)->toBe(PhoneVerification::STATUS_CONFLICT)
        ->and(Customer::query()->where('phone', '+60123456789')->count())->toBe(1);

    get(route('shop.customers.register.details'))->assertRedirect(route('shop.customers.register.index'));
});

it('resets a password after the code sent over WhatsApp is typed in', function () {
    phoneVerificationEnabled(false);
    registerWithoutVerification();
    phoneVerificationEnabled(true);
    fakeWhatsApp();

    post(route('manpleasure.phone-reset.store'), ['phone' => '0123456789'])
        ->assertRedirect(route('manpleasure.phone-verification.show'));

    Http::assertSent(fn (Request $request) => $request['to'] === '60123456789');

    get(route('manpleasure.phone-reset.edit'))->assertRedirect(route('manpleasure.phone-reset.create'));

    enterCode(latestVerification()->code)->assertRedirect(route('manpleasure.phone-reset.edit'));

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

it('sends nothing for a reset of a number without an account but looks the same', function () {
    phoneVerificationEnabled(true);
    fakeWhatsApp();

    post(route('manpleasure.phone-reset.store'), ['phone' => '0198887777'])
        ->assertRedirect(route('manpleasure.phone-verification.show'));

    Http::assertNothingSent();

    get(route('manpleasure.phone-verification.show'))->assertOk()
        ->assertSee(trans('manpleasure.phone.verify.intro-reset', ['phone' => '+60198887777']));

    enterCode(wrongCode(latestVerification()))->assertSessionHasErrors('code');

    get(route('manpleasure.phone-reset.edit'))->assertRedirect(route('manpleasure.phone-reset.create'));
});

it('keeps the WhatsApp reset hidden while verification is off', function () {
    phoneVerificationEnabled(false);

    get(route('shop.customers.forgot_password.create'))->assertOk()->assertDontSee(route('manpleasure.phone-reset.create'));
    get(route('manpleasure.phone-reset.create'))->assertRedirect(route('shop.customers.forgot_password.create'));
});
