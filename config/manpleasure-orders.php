<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Order numbers
    |--------------------------------------------------------------------------
    |
    | New orders are numbered with this prefix, the year and month, a dash and
    | this many random characters: MSPO2512-7K4XQ2. The number must not show
    | how many orders there are, so nothing in it counts. The characters leave
    | out vowels and look-alikes (0/O, 1/I/L), and X because parcel references
    | use -X for an extra parcel. Orders placed earlier keep their numbers.
    |
    */

    'number_prefix' => 'MSPO',

    'number_random_length' => 6,

    'number_characters' => '23456789BCDFGHJKMNPQRSTVWYZ',

    /*
    |--------------------------------------------------------------------------
    | Payment deadline
    |--------------------------------------------------------------------------
    |
    | An order placed before the late hour must be paid by the pay-by hour of
    | the same day; one placed from the late hour on, by that hour of the next
    | day. The store cancels it only after the grace minutes, so a payment
    | made just in time still has time to arrive. Turn cancel off to keep
    | unpaid orders open and show no deadline. Hours are 0-23 in store time.
    |
    */

    'payment_deadline' => [
        'cancel' => true,
        'late_hour' => 18,
        'pay_by_hour' => 23,
        'grace_minutes' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Unpaid orders
    |--------------------------------------------------------------------------
    |
    | Hours after an order is placed at which staff see it as Still Thinking;
    | before that it is Just in. It is Cold from this many hours before its
    | payment deadline. Attention is the age in hours at which it is counted
    | on the classic dashboard.
    |
    */

    'unpaid_hours' => [
        'still_thinking' => 2,
        'cold_before_deadline' => 3,
        'attention' => 8,
    ],

    /*
    |--------------------------------------------------------------------------
    | Invoice seller
    |--------------------------------------------------------------------------
    |
    | The seller's name and logo on the invoice PDF. A logo or store name set
    | in the admin (Configure > Sales) is used instead. The logo is a PNG
    | under public/.
    |
    */

    'invoice_seller' => [
        'name' => 'Four Gems Marketplace',
        'logo' => 'images/four-gems-logo.png',
    ],

    /*
    |--------------------------------------------------------------------------
    | Invoice payment names
    |--------------------------------------------------------------------------
    |
    | The short payment name printed on the invoice PDF, by payment method
    | code. A method that is not listed prints its title from the admin.
    |
    */

    'invoice_payment_names' => [
        'duitnowqr_manual' => 'DuitNow QR',
        'duitnowqr_auto' => 'DuitNow QR',
        'duitnowqr' => 'DuitNow QR',
        'banktransfer' => 'Bank Transfer',
        'tngewallet' => 'TnG E-wallet',
    ],

];
