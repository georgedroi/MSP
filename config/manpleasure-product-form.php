<?php

return [
    /**
     * Which MSP Add Product form the admin shows: "new" for the one-page form, "classic" for the earlier
     * two-step form. Anything other than "new" shows the classic form. Set MSP_PRODUCT_FORM in .env.
     */
    'form' => env('MSP_PRODUCT_FORM', 'classic'),
];
