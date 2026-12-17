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

];
