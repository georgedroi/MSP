<?php

/**
 * J&T Express shipping for the To ship page. The manual driver takes the AWB typed from the J&T VIP portal; the api
 * driver asks J&T for it, once the account's API document has been checked against App\Support\JntClient and the
 * MSP_JNT_* keys below are set in .env. Labels always carry the neutral parcel description, never product names.
 */
return [
    'driver' => env('MSP_JNT_DRIVER', 'manual'),

    'carrier_title' => 'J&T Express',

    'base_url' => env('MSP_JNT_BASE_URL'),

    'create_order_path' => env('MSP_JNT_CREATE_ORDER_PATH'),

    'api_account' => env('MSP_JNT_API_ACCOUNT'),

    'private_key' => env('MSP_JNT_PRIVATE_KEY'),

    'customer_code' => env('MSP_JNT_CUSTOMER_CODE'),

    'customer_password' => env('MSP_JNT_CUSTOMER_PASSWORD'),

    'service_type' => env('MSP_JNT_SERVICE_TYPE', 'EZ'),

    'timeout' => 20,

    'sender' => [
        'name' => env('MSP_SENDER_NAME', 'MSP Store'),
        'phone' => env('MSP_SENDER_PHONE'),
        'address' => env('MSP_SENDER_ADDRESS'),
        'postcode' => env('MSP_SENDER_POSTCODE'),
        'city' => env('MSP_SENDER_CITY'),
        'state' => env('MSP_SENDER_STATE'),
    ],

    'parcel_description' => env('MSP_PARCEL_DESCRIPTION', 'Personal care items'),
];
