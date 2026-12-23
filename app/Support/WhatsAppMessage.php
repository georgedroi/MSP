<?php

namespace App\Support;

use Webkul\Sales\Contracts\Order;

/**
 * The WhatsApp numbers shown to customers and staff. MSP shows a number to message; it never opens WhatsApp itself.
 */
class WhatsAppMessage
{
    /**
     * Get the customer's phone number as digits with a country code, or null when none can be used.
     */
    public static function phoneFor(Order $order): ?string
    {
        $address = $order->billing_address ?: $order->shipping_address;

        if (! $address || blank($address->phone)) {
            return null;
        }

        $raw = trim((string) $address->phone);

        $digits = preg_replace('/\D+/', '', $raw);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($raw, '+')) {
            return $digits;
        }

        if (str_starts_with($digits, '00')) {
            return substr($digits, 2);
        }

        if (strtoupper((string) $address->country) === 'MY' && str_starts_with($digits, '0')) {
            return '60'.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * The store's WhatsApp number written for people to read and dial, such as +60 11-3073 1060, or null
     * when no valid number is configured.
     */
    public static function displayNumber(): ?string
    {
        return static::format(config('manpleasure-contact.whatsapp'));
    }

    /**
     * A number given as digits with its country code, written for people to read, or null when it is not one.
     */
    public static function format(mixed $phone): ?string
    {
        if (! is_string($phone) || ! preg_match('/\A[1-9][0-9]{8,14}\z/', $phone)) {
            return null;
        }

        if (preg_match('/\A60(\d{2})(\d{3,4})(\d{4})\z/', $phone, $parts)) {
            return '+60 '.$parts[1].'-'.$parts[2].' '.$parts[3];
        }

        return '+'.$phone;
    }

    /**
     * Whether a manual payment is verified, or a standard order is fully invoiced.
     */
    public static function paymentReceived(Order $order): bool
    {
        if (in_array($order->status, ['canceled', 'closed', 'fraud'], true)) {
            return false;
        }

        return OrderWorkflow::supports($order)
            ? OrderWorkflow::paymentVerified($order)
            : $order->base_grand_total_invoiced > 0 && $order->base_total_due <= 0.01;
    }
}
