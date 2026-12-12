<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Touch 'n Go payee
    |--------------------------------------------------------------------------
    |
    | The name a Touch 'n Go "payment received" notification shows for this
    | store. Notifications the owner's phone forwards are kept only when they
    | name this payee and carry an RM amount; anything else is ignored. Leave
    | it empty to keep every notification that has an amount.
    |
    */

    'payee' => env('MSP_TNG_PAYEE', 'ClickBiz ENTERPRISE'),

];
