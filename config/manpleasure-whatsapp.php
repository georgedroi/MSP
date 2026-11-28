<?php

return [
    /*
     * Cloud API phone number ID of the store number that sends the verification codes.
     */
    'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),

    /*
     * Access token of a Meta system user (or a temporary token while testing) allowed to send from that number.
     */
    'access_token' => env('WHATSAPP_ACCESS_TOKEN'),

    /*
     * Approved WhatsApp "Authentication" template with a copy-code button, and its language code.
     */
    'template' => env('WHATSAPP_AUTH_TEMPLATE', 'verification_code'),

    'template_language' => env('WHATSAPP_AUTH_TEMPLATE_LANGUAGE', 'en'),

    /*
     * Graph API version used for sending.
     */
    'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v25.0'),
];
