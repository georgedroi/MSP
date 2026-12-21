<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Order numbers
    |--------------------------------------------------------------------------
    |
    | New orders are numbered with this prefix and a counter of at least this
    | many digits: OR0001, OR0002 and so on. The counter carries on from the
    | highest order number that already has the prefix, so orders placed
    | before the prefix was introduced keep their numbers.
    |
    */

    'number_prefix' => 'OR',

    'number_length' => 4,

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
        'cancel' => 12,
    ],

];
