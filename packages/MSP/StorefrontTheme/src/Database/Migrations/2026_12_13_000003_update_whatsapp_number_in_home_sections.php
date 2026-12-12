<?php

use Illuminate\Database\Migrations\Migration;
use MSP\StorefrontTheme\Support\HomeSections;

return new class extends Migration
{
    /**
     * The store's WhatsApp number before 2026-12-13.
     */
    protected const OLD_NUMBER = '601130731060';

    /**
     * The store's WhatsApp number from 2026-12-13.
     */
    protected const NEW_NUMBER = '601161899002';

    /**
     * Point the WhatsApp links written into the saved MSP sections at the new number.
     */
    public function up(): void
    {
        app(HomeSections::class)->replaceWhatsAppNumber(self::OLD_NUMBER, self::NEW_NUMBER);
    }

    /**
     * Point them back at the old number.
     */
    public function down(): void
    {
        app(HomeSections::class)->replaceWhatsAppNumber(self::NEW_NUMBER, self::OLD_NUMBER);
    }
};
