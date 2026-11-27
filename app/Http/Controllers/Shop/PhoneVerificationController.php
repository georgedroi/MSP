<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\PhoneVerification;
use App\Repositories\PhoneVerificationRepository;
use App\Services\PhoneVerificationService;
use App\Support\MobileNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\View\View;
use Webkul\Customer\Repositories\CustomerRepository;

/**
 * Storefront pages for WhatsApp phone verification: the "send this code" page, its status poll,
 * and password reset by phone.
 */
class PhoneVerificationController extends Controller
{
    /**
     * Session key holding the browser's raw verification token.
     */
    public const SESSION_KEY = 'manpleasure.phone_verification';

    /**
     * Minutes a verified password reset stays open for choosing a new password.
     */
    private const RESET_WINDOW_MINUTES = 15;

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected PhoneVerificationRepository $verificationRepository,
        protected PhoneVerificationService $phoneVerification,
        protected CustomerRepository $customerRepository
    ) {}

    /**
     * Show the code and the WhatsApp button for the current attempt.
     */
    public function show(): View|RedirectResponse
    {
        $verification = $this->current();

        if (! $verification) {
            session()->flash('warning', trans('manpleasure.phone.verify.missing'));

            return redirect()->route('shop.customers.register.index');
        }

        return view('manpleasure-storefront::phone.verify', [
            'verification' => $verification,
            'message' => $this->phoneVerification->message($verification),
            'link' => $this->phoneVerification->link($verification),
            'qr' => $this->phoneVerification->qr($verification),
            'number' => '+'.$this->phoneVerification->number(),
            'secondsLeft' => max(0, Carbon::now()->diffInSeconds($verification->expires_at, false)),
        ]);
    }

    /**
     * Report the attempt's state to the polling page, signing the customer in once a registration is verified.
     */
    public function status(): JsonResponse
    {
        $verification = $this->current();

        if (! $verification) {
            return response()->json(['status' => 'missing'], 404);
        }

        if ($verification->isExpired()) {
            return response()->json(['status' => 'expired', 'message' => trans('manpleasure.phone.verify.expired')]);
        }

        return match ($verification->status) {
            PhoneVerification::STATUS_VERIFIED => response()->json(['status' => 'verified', 'redirect' => $this->afterVerified($verification)]),
            PhoneVerification::STATUS_CONFLICT => response()->json(['status' => 'conflict', 'message' => trans('manpleasure.phone.verify.conflict')]),
            PhoneVerification::STATUS_NO_ACCOUNT => response()->json(['status' => 'no_account', 'message' => trans('manpleasure.phone.verify.no-account')]),
            default => response()->json([
                'status' => 'pending',
                'seconds_left' => max(0, Carbon::now()->diffInSeconds($verification->expires_at, false)),
            ]),
        };
    }

    /**
     * Abandon the current attempt and go back to the form it came from.
     */
    public function restart(): RedirectResponse
    {
        $verification = $this->current();

        session()->forget(self::SESSION_KEY);

        return $verification?->purpose === PhoneVerification::PURPOSE_PASSWORD_RESET
            ? redirect()->route('manpleasure.phone-reset.create')
            : redirect()->route('shop.customers.register.index');
    }

    /**
     * Ask for the phone number whose password should be reset.
     */
    public function resetRequest(): View|RedirectResponse
    {
        if (! $this->phoneVerification->enabled()) {
            return redirect()->route('shop.customers.forgot_password.create');
        }

        return view('manpleasure-storefront::phone.reset-request');
    }

    /**
     * Start a WhatsApp password reset for the given phone.
     */
    public function resetStart(Request $request): RedirectResponse
    {
        if (! $this->phoneVerification->enabled()) {
            return redirect()->route('shop.customers.forgot_password.create');
        }

        $request->merge(['phone' => MobileNumber::normalize($request->input('phone')) ?? $request->input('phone')]);

        $request->validate(
            ['phone' => ['required', 'regex:/^\+(601\d{8,9}|65[89]\d{7})$/']],
            ['phone.required' => trans('manpleasure.phone.invalid'), 'phone.regex' => trans('manpleasure.phone.invalid')]
        );

        [, $token] = $this->phoneVerification->startPasswordReset($request->input('phone'));

        session()->put(self::SESSION_KEY, $token);

        return redirect()->route('manpleasure.phone-verification.show');
    }

    /**
     * Show the new-password form once the phone has been proven.
     */
    public function resetEdit(): View|RedirectResponse
    {
        if (! $this->resettable($verification = $this->current())) {
            session()->flash('warning', trans('manpleasure.phone.reset.expired'));

            return redirect()->route('manpleasure.phone-reset.create');
        }

        return view('manpleasure-storefront::phone.reset-password', ['phone' => $verification->phone]);
    }

    /**
     * Save the new password and sign the customer in.
     */
    public function resetUpdate(Request $request): RedirectResponse
    {
        $verification = $this->current();

        if (! $this->resettable($verification)) {
            session()->flash('warning', trans('manpleasure.phone.reset.expired'));

            return redirect()->route('manpleasure.phone-reset.create');
        }

        $request->validate(['password' => 'required|confirmed|min:6']);

        $customer = $this->customerRepository->update(['password' => bcrypt($request->input('password'))], $verification->customer_id);

        $this->phoneVerification->consume($verification);

        session()->forget(self::SESSION_KEY);

        Event::dispatch('customer.password.update.after', $customer);

        $this->signIn($customer->id);

        session()->flash('success', trans('manpleasure.phone.reset.done'));

        return redirect()->route('shop.customers.account.profile.index');
    }

    /**
     * The attempt that belongs to this browser.
     */
    private function current(): ?PhoneVerification
    {
        return $this->verificationRepository->findByToken(session(self::SESSION_KEY));
    }

    /**
     * Where to send the browser after a verified attempt.
     */
    private function afterVerified(PhoneVerification $verification): string
    {
        if ($verification->purpose === PhoneVerification::PURPOSE_PASSWORD_RESET) {
            return route('manpleasure.phone-reset.edit');
        }

        if ($verification->consumed_at) {
            return route('shop.customer.session.index');
        }

        $this->phoneVerification->consume($verification);

        session()->forget(self::SESSION_KEY);

        $this->signIn($verification->customer_id);

        session()->flash('success', trans('manpleasure.phone.verify.welcome'));

        return core()->getConfigData('customer.settings.login_options.redirected_to_page') === 'account'
            ? route('shop.customers.account.profile.index')
            : route('shop.home.index');
    }

    /**
     * Whether a verified, unused password reset is still inside its window.
     */
    private function resettable(?PhoneVerification $verification): bool
    {
        return $verification
            && $verification->purpose === PhoneVerification::PURPOSE_PASSWORD_RESET
            && $verification->status === PhoneVerification::STATUS_VERIFIED
            && $verification->customer_id
            && ! $verification->consumed_at
            && $verification->verified_at->gt(Carbon::now()->subMinutes(self::RESET_WINDOW_MINUTES));
    }

    /**
     * Log the customer in the same way the standard sign-in form does.
     */
    private function signIn(int $customerId): void
    {
        auth()->guard('customer')->loginUsingId($customerId);

        session()->regenerate();

        Event::dispatch('customer.after.login', auth()->guard('customer')->user());
    }
}
