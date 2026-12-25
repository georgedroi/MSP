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
    | Unpaid orders
    |--------------------------------------------------------------------------
    |
    | Hours after an order is placed at which staff see it as Still Thinking
    | and as Cold while it waits for payment; before that it is Just in. At
    | the cancel hour the store cancels it; 0 turns that off.
    |
    */

    'unpaid_hours' => [
        'still_thinking' => 2,
        'cold' => 8,
        'cancel' => 24,
    ],

];
