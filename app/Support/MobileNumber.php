<?php

namespace App\Support;

/**
 * Normalize Malaysian and Singaporean mobile numbers to E.164 so one phone maps to one account.
 */
class MobileNumber
{
    /**
     * Mobile number patterns accepted for registration, keyed by country calling code.
     */
    private const PATTERNS = [
        '60' => '/^601\d{8,9}$/',
        '65' => '/^65[89]\d{7}$/',
    ];

    /**
     * Return the number as "+<digits>", or null when it is not a supported mobile number.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        if (preg_match('/[^\d\s\-\.\(\)\+]/', $value)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value);

        if (str_starts_with($value, '+')) {
            $candidate = $digits;
        } elseif (str_starts_with($digits, '00')) {
            $candidate = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $candidate = '60'.substr($digits, 1);
        } else {
            $candidate = $digits;
        }

        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern, $candidate)) {
                return '+'.$candidate;
            }
        }

        return null;
    }

    /**
     * Combine a country code picked from a list with the number as the customer typed it.
     * A full international number typed into the box wins over the picked country.
     */
    public static function fromCountry(?string $countryCode, ?string $value): ?string
    {
        if ($value === null || ! array_key_exists((string) $countryCode, self::PATTERNS)) {
            return self::normalize($value);
        }

        $value = trim($value);

        if (str_starts_with($value, '+') || str_starts_with($value, '00')) {
            return self::normalize($value);
        }

        if (preg_match('/[^\d\s\-\.\(\)]/', $value)) {
            return null;
        }

        $digits = ltrim(preg_replace('/\D/', '', $value), '0');

        return self::normalize('+'.$countryCode.$digits)
            ?? (str_starts_with($digits, (string) $countryCode) ? self::normalize('+'.$digits) : null);
    }

    /**
     * Digits only, as WhatsApp reports the sender ("60123456789").
     */
    public static function digits(string $e164): string
    {
        return ltrim($e164, '+');
    }
}
