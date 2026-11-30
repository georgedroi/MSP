<?php

namespace App\Services;

use App\Models\PhoneVerification;
use App\Repositories\PhoneVerificationRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Repositories\CustomerAddressRepository;
use Webkul\Customer\Repositories\CustomerGroupRepository;
use Webkul\Customer\Repositories\CustomerRepository;

/**
 * Verify phone ownership by sending a one-time code to the customer's WhatsApp through the official
 * Cloud API and asking them to type it in.
 */
class PhoneVerificationService
{
    /**
     * Codes one phone may be sent within an hour.
     */
    public const MAX_SENDS_PER_HOUR = 5;

    /**
     * Seconds before a new code can be requested for the same attempt.
     */
    public const RESEND_AFTER_SECONDS = 60;

    /**
     * Create a new service instance.
     */
    public function __construct(
        protected PhoneVerificationRepository $verificationRepository,
        protected CustomerRepository $customerRepository,
        protected CustomerGroupRepository $customerGroupRepository,
        protected CustomerAddressRepository $customerAddressRepository,
        protected WhatsAppCodeSender $sender
    ) {}

    /**
     * Whether new accounts and phone password resets must be confirmed over WhatsApp.
     */
    public function enabled(): bool
    {
        return (bool) core()->getConfigData('customer.settings.phone_verification.enabled')
            && $this->sender->configured();
    }

    /**
     * Build the attributes for a new customer from validated registration input.
     */
    public function customerData(array $input, string $phone, ?Carbon $phoneVerifiedAt): array
    {
        $group = core()->getConfigData('customer.settings.create_new_account_options.default_group');

        $email = $input['email'] ?? null;

        return [
            'first_name' => (string) ($input['first_name'] ?? ''),
            'last_name' => (string) ($input['last_name'] ?? ''),
            'email' => $email ?: null,
            'phone' => $phone,
            'phone_verified_at' => $phoneVerifiedAt,
            'password' => $input['password'],
            'api_token' => Str::random(80),
            'is_verified' => $phoneVerifiedAt !== null || ! ($email && core()->getConfigData('customer.settings.email.verification')),
            'customer_group_id' => $this->customerGroupRepository->findOneWhere(['code' => $group])->id,
            'channel_id' => $input['channel_id'] ?? core()->getCurrentChannel()->id,
            'token' => md5(uniqid((string) rand(), true)),
            'subscribed_to_news_letter' => false,
        ];
    }

    /**
     * Create the customer and, when one was given, their default address in one transaction, then fire the standard registration events.
     */
    public function register(array $input, string $phone, ?Carbon $phoneVerifiedAt): Customer
    {
        Event::dispatch('customer.registration.before');

        $customer = DB::transaction(function () use ($input, $phone, $phoneVerifiedAt) {
            $customer = $this->customerRepository->create($this->customerData($input, $phone, $phoneVerifiedAt));

            $lines = array_filter(array_map('trim', array_map('strval', (array) ($input['address'] ?? []))));

            if ($lines) {
                $this->customerAddressRepository->create([
                    'customer_id' => $customer->id,
                    'first_name' => $customer->first_name,
                    'last_name' => $customer->last_name,
                    'email' => $input['email'],
                    'phone' => $phone,
                    'address' => implode(PHP_EOL, $lines),
                    'postcode' => $input['postcode'],
                    'city' => $input['city'],
                    'state' => $input['state'],
                    'country' => $input['country'],
                    'default_address' => 1,
                ]);
            }

            return $customer;
        });

        Event::dispatch('customer.create.after', $customer);

        Event::dispatch('customer.registration.after', $customer);

        return $customer;
    }

    /**
     * Start proving a phone number before the registration details are asked for, and send the code.
     *
     * @return array{0: ?string, 1: ?string} the browser token, and a translation key when no code was sent
     */
    public function startRegistration(string $phone): array
    {
        if ($this->tooManySends($phone)) {
            return [null, 'manpleasure.phone.verify.too-many'];
        }

        [$verification, $token] = $this->verificationRepository->start(PhoneVerification::PURPOSE_REGISTER, $phone);

        return $this->deliver($verification) ? [$token, null] : [null, 'manpleasure.phone.verify.send-failed'];
    }

    /**
     * Start a password reset for whoever owns the phone. A code is sent only when an account exists, but the
     * result looks the same either way, so the form does not reveal registered numbers.
     *
     * @return array{0: ?string, 1: ?string} the browser token, and a translation key when no code was sent
     */
    public function startPasswordReset(string $phone): array
    {
        if ($this->tooManySends($phone)) {
            return [null, 'manpleasure.phone.verify.too-many'];
        }

        $customer = $this->customerRepository->findOneWhere(['phone' => $phone]);

        [$verification, $token] = $this->verificationRepository->start(PhoneVerification::PURPOSE_PASSWORD_RESET, $phone, $customer?->id);

        if (! $customer) {
            $this->verificationRepository->markSent($verification);

            return [$token, null];
        }

        return $this->deliver($verification) ? [$token, null] : [null, 'manpleasure.phone.verify.send-failed'];
    }

    /**
     * Replace the attempt with a new one and send its code, so every code sent is counted.
     *
     * @return array{0: ?string, 1: ?string} the new browser token, and a translation key when no code was sent
     */
    public function resend(PhoneVerification $verification): array
    {
        if ($verification->status !== PhoneVerification::STATUS_PENDING) {
            return [null, 'manpleasure.phone.verify.missing'];
        }

        if ($this->secondsUntilResend($verification) > 0) {
            return [null, 'manpleasure.phone.verify.wait'];
        }

        if ($this->tooManySends($verification->phone)) {
            return [null, 'manpleasure.phone.verify.too-many'];
        }

        $this->verificationRepository->update(['expires_at' => Carbon::now()], $verification->id);

        [$fresh, $token] = $this->verificationRepository->start($verification->purpose, $verification->phone, $verification->customer_id);

        if ($fresh->purpose === PhoneVerification::PURPOSE_PASSWORD_RESET && ! $fresh->customer_id) {
            $this->verificationRepository->markSent($fresh);

            return [$token, null];
        }

        return $this->deliver($fresh) ? [$token, null] : [null, 'manpleasure.phone.verify.send-failed'];
    }

    /**
     * Seconds the customer must wait before asking for another code.
     */
    public function secondsUntilResend(PhoneVerification $verification): int
    {
        if (! $verification->sent_at) {
            return 0;
        }

        return max(0, self::RESEND_AFTER_SECONDS - (int) $verification->sent_at->diffInSeconds(Carbon::now()));
    }

    /**
     * Check a typed code. Returns the attempt with its new status; a wrong code counts towards the lock.
     */
    public function check(PhoneVerification $verification, string $code): PhoneVerification
    {
        return DB::transaction(function () use ($verification, $code) {
            $verification = $this->verificationRepository->lockForUpdate($verification->id);

            if ($verification->status !== PhoneVerification::STATUS_PENDING || $verification->expires_at->isPast()) {
                return $verification;
            }

            if (! hash_equals($verification->code, $code)) {
                $verification = $this->verificationRepository->addAttempt($verification);

                if ($verification->attempts >= PhoneVerification::MAX_ATTEMPTS) {
                    $this->verificationRepository->update(['status' => PhoneVerification::STATUS_LOCKED], $verification->id);
                }

                return $verification->fresh();
            }

            return $this->complete($verification);
        });
    }

    /**
     * Log the customer in the same way the standard sign-in form does.
     */
    public function signIn(int $customerId): void
    {
        auth()->guard('customer')->loginUsingId($customerId);

        session()->regenerate();

        Event::dispatch('customer.after.login', auth()->guard('customer')->user());
    }

    /**
     * Mark a verified attempt as used so its browser token cannot be replayed.
     */
    public function consume(PhoneVerification $verification): void
    {
        $this->verificationRepository->update(['consumed_at' => Carbon::now()], $verification->id);
    }

    /**
     * Whether the phone has already been sent the most codes allowed this hour.
     */
    private function tooManySends(string $phone): bool
    {
        return $this->verificationRepository->sentRecently($phone, 60) >= self::MAX_SENDS_PER_HOUR;
    }

    /**
     * Send the attempt's code and remember when it went out.
     */
    private function deliver(PhoneVerification $verification): bool
    {
        if (! $this->sender->send($verification->phone, $verification->code)) {
            return false;
        }

        $this->verificationRepository->markSent($verification);

        return true;
    }

    /**
     * Mark a correct code verified and finish what it was for.
     */
    private function complete(PhoneVerification $verification): PhoneVerification
    {
        $now = Carbon::now();

        if ($verification->purpose === PhoneVerification::PURPOSE_REGISTER) {
            $taken = (bool) $this->customerRepository->findOneWhere(['phone' => $verification->phone]);

            $verification->update([
                'status' => $taken ? PhoneVerification::STATUS_CONFLICT : PhoneVerification::STATUS_VERIFIED,
                'verified_at' => $now,
            ]);

            return $verification;
        }

        $customer = $verification->customer_id ? $this->customerRepository->find($verification->customer_id) : null;

        if ($customer && ! $customer->phone_verified_at) {
            $this->customerRepository->update(['phone_verified_at' => $now], $customer->id);
        }

        $verification->update([
            'status' => $customer ? PhoneVerification::STATUS_VERIFIED : PhoneVerification::STATUS_NO_ACCOUNT,
            'verified_at' => $now,
        ]);

        return $verification;
    }
}
