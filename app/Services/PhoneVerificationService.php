<?php

namespace App\Services;

use App\Models\PhoneVerification;
use App\Repositories\PhoneVerificationRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Generator;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Repositories\CustomerGroupRepository;
use Webkul\Customer\Repositories\CustomerRepository;

/**
 * Verify phone ownership by having the customer send a one-time code to the store's WhatsApp number.
 * Receiving messages through the WhatsApp Cloud API is free, so verification costs nothing per customer.
 */
class PhoneVerificationService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected PhoneVerificationRepository $verificationRepository,
        protected CustomerRepository $customerRepository,
        protected CustomerGroupRepository $customerGroupRepository
    ) {}

    /**
     * Whether new accounts and phone password resets must be confirmed over WhatsApp.
     */
    public function enabled(): bool
    {
        return (bool) core()->getConfigData('customer.settings.phone_verification.enabled')
            && $this->number() !== null;
    }

    /**
     * The store number, digits only, that customers message.
     */
    public function number(): ?string
    {
        $number = preg_replace('/\D/', '', (string) (config('manpleasure-whatsapp.verification_number') ?: config('manpleasure-contact.whatsapp')));

        return $number !== '' ? $number : null;
    }

    /**
     * The exact message the customer sends.
     */
    public function message(PhoneVerification $verification): string
    {
        return trans('manpleasure.phone.verify.message', ['code' => $verification->code]);
    }

    /**
     * A wa.me link that opens WhatsApp with the message already typed.
     */
    public function link(PhoneVerification $verification): string
    {
        return 'https://wa.me/'.$this->number().'?text='.rawurlencode($this->message($verification));
    }

    /**
     * The same link as an inline SVG QR code for customers on a computer.
     */
    public function qr(PhoneVerification $verification): string
    {
        $svg = (new Generator)->format('svg')->size(200)->margin(2)->errorCorrection('M')->generate($this->link($verification));

        return 'data:image/svg+xml;base64,'.base64_encode((string) $svg);
    }

    /**
     * Build the attributes for a new customer from validated registration input.
     */
    public function customerData(array $input, string $phone, ?Carbon $phoneVerifiedAt): array
    {
        $group = core()->getConfigData('customer.settings.create_new_account_options.default_group');

        $email = $input['email'] ?? null;

        return [
            'first_name' => $input['first_name'] ?? $input['username'],
            'last_name' => $input['last_name'] ?? '',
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
     * Create a customer and fire the standard registration events.
     */
    public function createCustomer(array $data): Customer
    {
        Event::dispatch('customer.registration.before');

        $customer = $this->customerRepository->create($data);

        Event::dispatch('customer.create.after', $customer);

        Event::dispatch('customer.registration.after', $customer);

        return $customer;
    }

    /**
     * Hold a registration until the phone is proven. The hashed password is kept encrypted in the attempt.
     *
     * @return array{0: PhoneVerification, 1: string}
     */
    public function startRegistration(array $input, string $phone): array
    {
        $payload = [
            'first_name' => $input['first_name'] ?? $input['username'],
            'last_name' => $input['last_name'] ?? '',
            'email' => $input['email'] ?? null,
            'password' => $input['password'],
            'channel_id' => core()->getCurrentChannel()->id,
        ];

        return $this->verificationRepository->start(PhoneVerification::PURPOSE_REGISTER, $phone, $payload);
    }

    /**
     * Start a password reset for whoever owns the phone. The result is the same whether or not an account
     * exists, so the form does not reveal registered numbers.
     *
     * @return array{0: PhoneVerification, 1: string}
     */
    public function startPasswordReset(string $phone): array
    {
        return $this->verificationRepository->start(PhoneVerification::PURPOSE_PASSWORD_RESET, $phone);
    }

    /**
     * Handle one incoming WhatsApp text. Returns the completed verification, or null when nothing matched.
     */
    public function receive(string $fromDigits, string $body): ?PhoneVerification
    {
        if (! preg_match('/(?<!\d)(\d{6})(?!\d)/', $body, $match)) {
            return null;
        }

        $phone = '+'.preg_replace('/\D/', '', $fromDigits);

        $verification = $this->verificationRepository->findPendingMatch($match[1], $phone);

        return $verification ? $this->complete($verification) : null;
    }

    /**
     * Mark a matched attempt verified and finish what it was for.
     */
    public function complete(PhoneVerification $verification): PhoneVerification
    {
        return DB::transaction(function () use ($verification) {
            $verification = $this->verificationRepository->lockForUpdate($verification->id);

            if ($verification->status !== PhoneVerification::STATUS_PENDING || $verification->expires_at->isPast()) {
                return $verification;
            }

            $now = Carbon::now();

            if ($verification->purpose === PhoneVerification::PURPOSE_REGISTER) {
                $payload = $verification->payload;

                $taken = $this->customerRepository->findOneWhere(['phone' => $verification->phone])
                    || (! empty($payload['email']) && $this->customerRepository->findOneWhere(['email' => $payload['email']]));

                if ($taken) {
                    $verification->update(['status' => PhoneVerification::STATUS_CONFLICT, 'verified_at' => $now, 'payload' => null]);

                    return $verification;
                }

                $customer = $this->createCustomer($this->customerData($payload, $verification->phone, $now));

                $verification->update([
                    'status' => PhoneVerification::STATUS_VERIFIED,
                    'verified_at' => $now,
                    'customer_id' => $customer->id,
                    'payload' => null,
                ]);

                return $verification;
            }

            $customer = $this->customerRepository->findOneWhere(['phone' => $verification->phone]);

            if ($customer && ! $customer->phone_verified_at) {
                $this->customerRepository->update(['phone_verified_at' => $now], $customer->id);
            }

            $verification->update([
                'status' => $customer ? PhoneVerification::STATUS_VERIFIED : PhoneVerification::STATUS_NO_ACCOUNT,
                'verified_at' => $now,
                'customer_id' => $customer?->id,
            ]);

            return $verification;
        });
    }

    /**
     * Mark a verified attempt as used so its browser token cannot be replayed.
     */
    public function consume(PhoneVerification $verification): void
    {
        $this->verificationRepository->update(['consumed_at' => Carbon::now()], $verification->id);
    }
}
