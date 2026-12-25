<?php

namespace App\Support;

use Webkul\Sales\Contracts\Order;

/**
 * The reference an order's parcels carry at the couriers: the order number, starting with MSP so the store's parcels
 * are easy to pick out. An extra parcel of the same order adds -X and a number.
 */
class ParcelReference
{
    /**
     * What every reference starts with.
     */
    public const PREFIX = 'MSP';

    /**
     * The reference for an order; an order number that already starts with the prefix is used as it is.
     */
    public static function for(Order $order): string
    {
        $number = (string) $order->increment_id;

        return str_starts_with($number, self::PREFIX) ? $number : self::PREFIX.$number;
    }

    /**
     * The order numbers a reference can stand for, or none when it is not one of the store's.
     *
     * @return string[]
     */
    public static function orderNumbers(string $reference): array
    {
        if (! preg_match('/^'.self::PREFIX.'(.+?)(-X\d+)?$/', $reference, $match)) {
            return [];
        }

        return [self::PREFIX.$match[1], $match[1]];
    }
}
