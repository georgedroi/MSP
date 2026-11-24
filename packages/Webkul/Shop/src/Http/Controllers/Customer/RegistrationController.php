<?php

namespace Webkul\Shop\Http\Controllers\Customer;

use App\Http\Controllers\Shop\PhoneVerificationController;
use App\Services\PhoneVerificationService;
use Cookie;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Webkul\Customer\Repositories\CustomerRepository;
use Webkul\Shop\Http\Controllers\Controller;
use Webkul\Shop\Http\Requests\Customer\RegistrationRequest;
use Webkul\Shop\Mail\Customer\EmailVerificationNotification;
use Webkul\Shop\Mail\Customer\RegistrationNotification;

class RegistrationController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected CustomerRepository $customerRepository
    ) {}

    /**
     * Opens up the user's sign up form.
     *
     * @return View
     */
    public function index()
    {
        return view('shop::customers.sign-up');
    }

    /**
     * Method to store user's sign up form data to DB.
     *
     * @return Response
     */
    public function store(RegistrationRequest $registrationRequest, PhoneVerificationService $phoneVerification)
    {
        $input = $registrationRequest->validated();

        $input['password'] = bcrypt($input['password']);

        if ($phoneVerification->enabled()) {
            [, $token] = $phoneVerification->startRegistration($input, $input['phone']);

            session()->put(PhoneVerificationController::SESSION_KEY, $token);

            return redirect()->route('manpleasure.phone-verification.show');
        }

        $customer = $phoneVerification->createCustomer($phoneVerification->customerData($input, $input['phone'], null));

        if (! $customer->is_verified) {
            session()->flash('success', trans('shop::app.customers.signup-form.success-verify'));
        } else {
            session()->flash('success', trans('shop::app.customers.signup-form.success'));
        }

        return redirect()->route('shop.customer.session.index');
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
}
