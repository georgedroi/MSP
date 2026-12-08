<?php

return [
    /*
     | Use the new promotion form. Set MSP_PROMO_FORM=false in .env to go back
     | to the original form everywhere. Either way, adding ?classic=1 to the
     | create or edit URL opens the original form for that one page.
     */
    'enabled' => env('MSP_PROMO_FORM', true),
];
