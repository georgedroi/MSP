<?php

return [
    /*
     * The store number customers send their verification code to, digits with country code (60123456789).
     * When empty, the public contact number in config/manpleasure-contact.php is used.
     */
    'verification_number' => env('WHATSAPP_VERIFICATION_NUMBER'),

    /*
     * Meta app secret, used to check the X-Hub-Signature-256 header on every webhook delivery.
     */
    'app_secret' => env('WHATSAPP_APP_SECRET'),

    /*
     * The token typed into Meta's webhook settings, echoed back during Meta's subscription check.
     */
    'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),

    /*
     * Optional Cloud API phone number ID; when set, messages addressed to other numbers are ignored.
     */
    'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
];
