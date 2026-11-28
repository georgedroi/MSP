<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\PhoneVerification;
use App\Repositories\PhoneVerificationRepository;
use App\Services\PhoneVerificationService;
use App\Support\MobileNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\View\View;
use Webkul\Customer\Repositories\CustomerRepository;

/**
 * Storefront pages for WhatsApp phone verification: the "type the code we sent you" page, resending
 * the code, and password reset by phone.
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
     * Ask for the code that was sent to the customer's WhatsApp.
     */
    public function show(): View|RedirectResponse
    {
        $verification = $this->current();

        if (! $verification || $verification->status !== PhoneVerification::STATUS_PENDING) {
            return $this->ended($verification);
        }

        return view('manpleasure-storefront::phone.verify', [
            'verification' => $verification,
            'expired' => $verification->isExpired(),
            'resendIn' => $this->phoneVerification->secondsUntilResend($verification),
        ]);
    }

    /**
     * Check the typed code and continue to the next step when it is right.
     */
    public function check(Request $request): RedirectResponse
    {
        $verification = $this->current();

        if (! $verification || $verification->status !== PhoneVerification::STATUS_PENDING) {
            return $this->ended($verification);
        }

        $request->merge(['code' => preg_replace('/\D/', '', (string) $request->input('code'))]);

        $request->validate(
            ['code' => ['required', 'digits:6']],
            ['code.required' => trans('manpleasure.phone.verify.code-invalid'), 'code.digits' => trans('manpleasure.phone.verify.code-invalid')]
        );

        if ($verification->isExpired()) {
            return back()->withErrors(['code' => trans('manpleasure.phone.verify.expired')]);
        }

        $verification = $this->phoneVerification->check($verification, $request->input('code'));

        return match ($verification->status) {
            PhoneVerification::STATUS_VERIFIED => redirect()->to($this->afterVerified($verification)),
            PhoneVerification::STATUS_PENDING => back()->withErrors(['code' => trans('manpleasure.phone.verify.code-wrong', [
                'left' => PhoneVerification::MAX_ATTEMPTS - $verification->attempts,
            ])]),
            default => $this->ended($verification),
        };
    }

    /**
     * Send a new code for the current attempt.
     */
    public function resend(): RedirectResponse
    {
        $verification = $this->current();

        if (! $verification) {
            return $this->ended(null);
        }

        [$token, $error] = $this->phoneVerification->resend($verification);

        if ($error) {
            return back()->withErrors(['code' => trans($error)]);
        }

        session()->put(self::SESSION_KEY, $token);

        session()->flash('success', trans('manpleasure.phone.verify.resent'));

        return redirect()->route('manpleasure.phone-verification.show');
    }

    /**
     * Abandon the current attempt and go back to the form it came from.
     */
    public function restart(): RedirectResponse
    {
        $verification = $this->current();

        session()->forget(self::SESSION_KEY);

        return $this->startPage($verification);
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

        [$token, $error] = $this->phoneVerification->startPasswordReset($request->input('phone'));

        if ($error) {
            return back()->withInput()->withErrors(['phone' => trans($error)]);
        }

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

        $this->phoneVerification->signIn($customer->id);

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
     * Leave the code page for an attempt that can no longer take a code, explaining why.
     */
    private function ended(?PhoneVerification $verification): RedirectResponse
    {
        if ($verification?->status === PhoneVerification::STATUS_VERIFIED) {
            return redirect()->to($this->afterVerified($verification));
        }

        $message = match ($verification?->status) {
            PhoneVerification::STATUS_CONFLICT => 'manpleasure.phone.verify.conflict',
            PhoneVerification::STATUS_NO_ACCOUNT => 'manpleasure.phone.verify.no-account',
            PhoneVerification::STATUS_LOCKED => 'manpleasure.phone.verify.locked',
            default => 'manpleasure.phone.verify.missing',
        };

        session()->forget(self::SESSION_KEY);

        session()->flash('warning', trans($message));

        return $this->startPage($verification);
    }

    /**
     * The form an attempt started from.
     */
    private function startPage(?PhoneVerification $verification): RedirectResponse
    {
        return $verification?->purpose === PhoneVerification::PURPOSE_PASSWORD_RESET
            ? redirect()->route('manpleasure.phone-reset.create')
            : redirect()->route('shop.customers.register.index');
    }

    /**
     * Where to send the browser after a verified attempt.
     */
    private function afterVerified(PhoneVerification $verification): string
    {
        if ($verification->purpose === PhoneVerification::PURPOSE_PASSWORD_RESET) {
            return route('manpleasure.phone-reset.edit');
        }

        return $verification->consumed_at
            ? route('shop.customer.session.index')
            : route('shop.customers.register.details');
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
}
