<?php

namespace Webkul\Shop\Http\Controllers\Customer;

use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Webkul\Shop\Http\Controllers\Controller;
use Webkul\Shop\Http\Requests\Customer\ForgotPasswordRequest;

/**
 * Customer password reset by email: the request form and sending the reset link.
 */
class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails;

    /**
     * Show the form for creating a new resource.
     *
     * @return View
     */
    public function create()
    {
        return view('shop::customers.forgot-password');
    }

    /**
     * Send the reset link and say on the form page where it went.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $request->validated();

        try {
            $response = $this->broker()->sendResetLink($request->only(['email']));

            if ($response == Password::RESET_LINK_SENT) {
                return $this->withNotice('success', trans('manpleasure.forgot-password.sent', [
                    'email' => $request->input('email'),
                    'minutes' => config('auth.passwords.customers.expire'),
                ]));
            }

            if ($response == Password::RESET_THROTTLED) {
                return $this->withNotice('warning', trans('manpleasure.forgot-password.already-sent', [
                    'email' => $request->input('email'),
                ]));
            }

            return redirect()->route('shop.customers.forgot_password.create')
                ->withInput($request->only(['email']))
                ->withErrors([
                    'email' => trans('shop::app.customers.forgot-password.email-not-exist'),
                ]);
        } catch (\Exception $e) {
            report($e);

            return $this->withNotice('warning', trans('manpleasure.forgot-password.send-failed'));
        }
    }

    /**
     * Return to the form with a notice shown inside it, where the customer is looking.
     */
    protected function withNotice(string $type, string $message): RedirectResponse
    {
        session()->flash('reset-notice', ['type' => $type, 'message' => $message]);

        return redirect()->route('shop.customers.forgot_password.create');
    }

    /**
     * Get the broker to be used during password reset.
     *
     * @return PasswordBroker
     */
    public function broker()
    {
        return Password::broker('customers');
    }
}
