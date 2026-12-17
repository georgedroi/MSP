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

    /*
    |--------------------------------------------------------------------------
    | Automatic confirmation and AWB
    |--------------------------------------------------------------------------
    |
    | When the phone forwards a store payment whose amount matches exactly one
    | waiting order, auto_confirm marks that order paid and invoices it at
    | once, instead of leaving it in payment verification for a one-tap
    | confirm. auto_awb then books its AWB in the background through the
    | To ship page's service (EasyParcel or the J&T API); EasyParcel charges
    | its wallet for each booking. A refused AWB is noted on the order.
    |
    */

    'auto_confirm' => (bool) env('MSP_TNG_AUTO_CONFIRM', true),

    'auto_awb' => (bool) env('MSP_TNG_AUTO_AWB', true),

];
