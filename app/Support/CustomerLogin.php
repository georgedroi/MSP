<?php

namespace App\Support;

/**
 * Turn the single "phone number or email" sign-in field into guard credentials.
 */
class CustomerLogin
{
    /**
     * Return credentials for the customer guard, or null when the identifier is neither an email nor a mobile number.
     */
    public static function credentials(?string $identifier, ?string $password): ?array
    {
        $identifier = trim((string) $identifier);

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return ['email' => $identifier, 'password' => (string) $password];
        }

        $phone = MobileNumber::normalize($identifier);

        return $phone ? ['phone' => $phone, 'password' => (string) $password] : null;
    }

    /**
     * Whether the identifier is an email address, used to keep the email-verification resend link working.
     */
    public static function isEmail(?string $identifier): bool
    {
        return (bool) filter_var(trim((string) $identifier), FILTER_VALIDATE_EMAIL);
    }
}
