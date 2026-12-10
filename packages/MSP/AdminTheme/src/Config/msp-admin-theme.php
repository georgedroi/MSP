<?php

return [
    /**
     * Admin theme: "classic" keeps the current MSP admin, "studio" turns on the redesigned menu and screens.
     * Set MSP_ADMIN_THEME in .env; anything other than "studio" shows the classic admin.
     */
    'theme' => env('MSP_ADMIN_THEME', 'classic'),

    /**
     * Seconds the menu's order count is kept before it is counted again.
     */
    'badge_ttl' => 60,
];
