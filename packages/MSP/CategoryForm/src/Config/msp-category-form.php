<?php

return [
    /*
     | Turn the new category form on or off. Off = the original form everywhere.
     | .env: MSP_CATEGORY_FORM=false
     */
    'enabled' => env('MSP_CATEGORY_FORM', true),

    /*
     | Shop filter codes ticked by default on a new category.
     */
    'default_filters' => ['price'],
];
