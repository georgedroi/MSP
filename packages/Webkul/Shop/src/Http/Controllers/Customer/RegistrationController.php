<?php

namespace Webkul\Shop\Http\Controllers\Customer;

use App\Http\Controllers\Shop\PhoneVerificationController;
use App\Models\PhoneVerification;
use App\Repositories\PhoneVerificationRepository;
use App\Services\PhoneVerificationService;
use App\Support\DeliveryCountries;
use App\Support\LoginReturn;
use Cookie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Shop\Http\Controllers\Controller;
use Webkul\Shop\Http\Requests\Customer\RegistrationPhoneRequest;
use Webkul\Shop\Http\Requests\Customer\RegistrationRequest;
use Webkul\Shop\Mail\Customer\EmailVerificationNotification;
use Webkul\Shop\Mail\Customer\RegistrationNotification;

/**
 * Registration in three steps: the mobile number, its WhatsApp proof, then name, address, email and password.
 */
class RegistrationController extends Controller
{
    /**
     * Session key holding the mobile number when phone verification is switched off.
     */
    public const PHONE_KEY = 'manpleasure.register_phone';

    /**
     * Minutes a verified number stays open for filling in the remaining details.
     */
    public const DETAILS_WINDOW_MINUTES = 30;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected CustomerRepository $customerRepository,
        protected PhoneVerificationRepository $verificationRepository,
        protected PhoneVerificationService $phoneVerification
    ) {}

    /**
     * Show the first step, which asks only for the mobile number.
     *
     * @return View
     */
    public function index()
    {
        LoginReturn::remember(request());

        return view('shop::customers.sign-up', [
            'verifies' => $this->phoneVerification->enabled(),
        ]);
    }

    /**
     * Take the mobile number and send the customer to prove it, or straight on to the details when verification is off.
     */
    public function phone(RegistrationPhoneRequest $request): RedirectResponse
    {
        $phone = $request->validated()['phone'];

        session()->forget([PhoneVerificationController::SESSION_KEY, self::PHONE_KEY]);

        if ($this->phoneVerification->enabled()) {
            [$token, $error] = $this->phoneVerification->startRegistration($phone);

            if ($error) {
                return back()->withInput()->withErrors(['phone' => trans($error)]);
            }

            session()->put(PhoneVerificationController::SESSION_KEY, $token);

            return redirect()->route('manpleasure.phone-verification.show');
        }

        session()->put(self::PHONE_KEY, $phone);

        return redirect()->route('shop.customers.register.details');
    }

    /**
     * Show the last step for a number that has been proven, or accepted while verification is off.
     */
    public function details(): View|RedirectResponse
    {
        if (! $pending = $this->pendingPhone()) {
            return $this->backToPhoneStep();
        }

        return view('shop::customers.sign-up-details', [
            'phone' => $pending['phone'],
            'verified' => $pending['verified_at'] !== null,
            'country' => DeliveryCountries::default(),
            'states' => collect(DeliveryCountries::CODES)->mapWithKeys(fn (string $code) => [$code => core()->states($code)])->all(),
        ]);
    }

    /**
     * Tell the last register step at once whether an email is free, only to a visitor who has reached that step.
     */
    public function checkEmail(Request $request): JsonResponse
    {
        abort_unless($this->pendingPhone(), 403);

        $email = mb_strtolower(trim((string) $request->input('email')));

        validator(['email' => $email], ['email' => ['required', 'email', 'max:191']])->validate();

        $available = ! $this->customerRepository->findOneByField('email', $email);

        return new JsonResponse([
            'available' => $available,
            'message' => trans($available ? 'manpleasure.register.email-available' : 'manpleasure.register.email-taken'),
        ]);
    }

    /**
     * Create the account with its default address and sign the customer in.
     *
     * @return Response
     */
    public function store(RegistrationRequest $registrationRequest)
    {
        if (! $pending = $this->pendingPhone()) {
            return $this->backToPhoneStep();
        }

        if ($this->customerRepository->findOneWhere(['phone' => $pending['phone']])) {
            session()->forget([PhoneVerificationController::SESSION_KEY, self::PHONE_KEY]);

            session()->flash('warning', trans('manpleasure.register.number-taken'));

            return redirect()->route('shop.customers.register.index');
        }

        $input = $registrationRequest->validated();

        $input['password'] = bcrypt($input['password']);

        $customer = $this->phoneVerification->register($input, $pending['phone'], $pending['verified_at']);

        if ($pending['verification']) {
            $this->phoneVerification->consume($pending['verification']);
        }

        session()->forget([PhoneVerificationController::SESSION_KEY, self::PHONE_KEY]);

        if (! $customer->is_verified) {
            session()->flash('success', trans('shop::app.customers.signup-form.success-verify'));

            return redirect()->route('shop.customer.session.index');
        }

        $this->phoneVerification->signIn($customer->id);

        session()->flash('success', trans('manpleasure.register.welcome'));

        if ($intended = LoginReturn::pull()) {
            return redirect()->to($intended);
        }

        return core()->getConfigData('customer.settings.login_options.redirected_to_page') === 'account'
            ? redirect()->route('shop.customers.account.profile.index')
            : redirect()->route('shop.home.index');
    }

    /**
     * Method to verify account.
     *
     * @param  string  $token
     * @return Response
     */
    public function verifyAccount($token)
    {
        $customer = $this->customerRepository->findOneByField('token', $token);

        if ($customer) {
            $this->customerRepository->update([
                'is_verified' => 1,
                'token' => null,
            ], $customer->id);

            if ((bool) core()->getConfigData('emails.general.notifications.emails.general.notifications.registration')) {
                Mail::queue(new RegistrationNotification($customer));
            }

            $this->customerRepository->syncNewRegisteredCustomerInformation($customer);

            session()->flash('success', trans('shop::app.customers.signup-form.verified'));
        } else {
            session()->flash('warning', trans('shop::app.customers.signup-form.verify-failed'));
        }

        return redirect()->route('shop.customer.session.index');
    }

    /**
     * Resend verification email.
     *
     * @param  string  $email
     * @return Response
     */
    public function resendVerificationEmail($email)
    {
        $customer = $this->customerRepository->findOneByField('email', $email);

        if (! $customer) {
            session()->flash('success', trans('shop::app.customers.signup-form.verification-sent'));

            return redirect()->back();
        }

        $customer = $this->customerRepository->update(
            ['token' => md5(uniqid(rand(), true))],
            $customer->id
        );

        try {
            Mail::queue(new EmailVerificationNotification($customer));

            if (Cookie::has('enable-resend')) {
                Cookie::queue(Cookie::forget('enable-resend'));
            }

            if (Cookie::has('email-for-resend')) {
                Cookie::queue(Cookie::forget('email-for-resend'));
            }
        } catch (\Exception $e) {
            report($e);

            session()->flash('error', trans('shop::app.customers.signup-form.verification-not-sent'));

            return redirect()->back();
        }

        session()->flash('success', trans('shop::app.customers.signup-form.verification-sent'));

        return redirect()->back();
    }

    /**
     * The mobile number this browser may register: a recently proven one, or the typed one while verification is off.
     *
     * @return array{phone: string, verified_at: ?Carbon, verification: ?PhoneVerification}|null
     */
    protected function pendingPhone(): ?array
    {
        if (! $this->phoneVerification->enabled()) {
            $phone = session(self::PHONE_KEY);

            return is_string($phone) ? ['phone' => $phone, 'verified_at' => null, 'verification' => null] : null;
        }

        $verification = $this->verificationRepository->findByToken(session(PhoneVerificationController::SESSION_KEY));

        if (
            ! $verification
            || $verification->purpose !== PhoneVerification::PURPOSE_REGISTER
            || $verification->status !== PhoneVerification::STATUS_VERIFIED
            || $verification->consumed_at
            || $verification->verified_at->lt(Carbon::now()->subMinutes(self::DETAILS_WINDOW_MINUTES))
        ) {
            return null;
        }

        return ['phone' => $verification->phone, 'verified_at' => $verification->verified_at, 'verification' => $verification];
    }

    /**
     * Send the browser back to the mobile number step.
     */
    protected function backToPhoneStep(): RedirectResponse
    {
        session()->flash('warning', trans('manpleasure.register.verify-first'));

        return redirect()->route('shop.customers.register.index');
    }
}
