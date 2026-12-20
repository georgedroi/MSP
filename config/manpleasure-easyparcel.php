<?php

/**
 * EasyParcel Open API (OAuth 2.0, version 2026-09) for the To ship page. When enabled, the To ship page shows a
 * Connect EasyParcel button: the admin signs in to EasyParcel once, picking the sandbox (test) or live account, and the
 * store keeps and renews that sign-in. Generate AWB then books the cheapest J&T pickup for each ticked order; EasyParcel
 * charges its wallet when the order is submitted. The client ID and secret come from the app made in the EasyParcel
 * Developer Hub, whose redirect URI must be <store URL>/<admin URL>/easyparcel/callback. The sender address is the one in
 * config/manpleasure-jnt.php. Labels carry the neutral parcel description, never product names.
 * EasyParcel has no API for reporting a parcel, so Report writes a message for the support WhatsApp number EasyParcel
 * publishes in its API docs.
 */
return [
    'enabled' => (bool) env('MSP_EASYPARCEL_ENABLED', false),

    'client_id' => env('MSP_EASYPARCEL_CLIENT_ID'),

    'client_secret' => env('MSP_EASYPARCEL_CLIENT_SECRET'),

    'authorize_url' => env('MSP_EASYPARCEL_AUTHORIZE_URL', 'https://api.easyparcel.com/oauth/login'),

    'token_url' => 'https://api.easyparcel.com/oauth/token',

    'api_url' => 'https://api.easyparcel.com/open_api/2026-09/',

    'courier' => env('MSP_EASYPARCEL_COURIER', 'J&T'),

    'default_item_weight' => (float) env('MSP_EASYPARCEL_DEFAULT_ITEM_WEIGHT', 0.5),

    'parcel' => [
        'length' => (float) env('MSP_EASYPARCEL_PARCEL_LENGTH', 25),
        'width' => (float) env('MSP_EASYPARCEL_PARCEL_WIDTH', 20),
        'height' => (float) env('MSP_EASYPARCEL_PARCEL_HEIGHT', 10),
    ],

    'timeout' => 45,

    'support_whatsapp' => env('MSP_EASYPARCEL_SUPPORT_WHATSAPP', '6042023160'),
];
