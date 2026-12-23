<?php

use Illuminate\Database\Migrations\Migration;
use MSP\StorefrontTheme\Support\HomeSections;

return new class extends Migration
{
    /**
     * Show the WhatsApp number in the saved MSP sections instead of links that open WhatsApp.
     */
    public function up(): void
    {
        app(HomeSections::class)->showWhatsAppNumber();
    }

    /**
     * Put the WhatsApp links back.
     */
    public function down(): void
    {
        app(HomeSections::class)->restoreWhatsAppLinks();
    }
};
