<?php

namespace Webkul\Shop\Http\Controllers\Customer;

use App\Support\CustomerLogin;
use App\Support\LoginReturn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Illuminate\View\View;
use Webkul\Shop\Http\Controllers\Controller;
use Webkul\Shop\Http\Requests\Customer\LoginRequest;

class SessionController extends Controller
{
    /**
     * Display the resource.
     *
     * @return RedirectResponse|View
     */
    public function index()
    {
        if (auth()->guard('customer')->check()) {
            return redirect()->route('shop.home.index');
        }

        LoginReturn::remember(request());

        return view('shop::customers.sign-in');
    }

    /**
     * Sign the customer in and send them back to the page they were on, prepare their cart through
     * the customer.after.login event, and fall back to the account page or home when there is none.
     *
     * @return Response
     */
    public function store(LoginRequest $loginRequest)
    {
        $credentials = CustomerLogin::credentials($loginRequest->input('email'), $loginRequest->input('password'));

        if (! $credentials || ! auth()->guard('customer')->attempt($credentials + ['channel_id' => core()->getCurrentChannel()->id])) {
            session()->flash('error', trans('shop::app.customers.login-form.invalid-credentials'));

            return redirect()->back()->withInput($loginRequest->only('email'));
        }

        if (! auth()->guard('customer')->user()->status) {
            auth()->guard('customer')->logout();

            session()->flash('warning', trans('shop::app.customers.login-form.not-activated'));

            return redirect()->back()->withInput($loginRequest->only('email'));
        }

        if (! auth()->guard('customer')->user()->is_verified) {
            session()->flash('info', trans('shop::app.customers.login-form.verify-first'));

            if ($email = auth()->guard('customer')->user()->email) {
                Cookie::queue(Cookie::make('enable-resend', 'true', 1));

                Cookie::queue(Cookie::make('email-for-resend', $email, 1));
            }

            auth()->guard('customer')->logout();

            return redirect()->back();
        }

        Event::dispatch('customer.after.login', auth()->guard()->user());

        if ($intended = LoginReturn::pull()) {
            return redirect()->to($intended);
        }

        if (core()->getConfigData('customer.settings.login_options.redirected_to_page') == 'account') {
            return redirect()->route('shop.customers.account.profile.index');
        }

        return redirect()->route('shop.home.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return Response
     */
    public function destroy()
    {
        $id = auth()->guard('customer')->user()->id;

        auth()->guard('customer')->logout();

        Event::dispatch('customer.after.logout', $id);

        return redirect()->route('shop.home.index');
    }
}
