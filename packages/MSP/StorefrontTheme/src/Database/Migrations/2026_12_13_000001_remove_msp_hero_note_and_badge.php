<?php

use Illuminate\Database\Migrations\Migration;
use MSP\StorefrontTheme\Support\HomeSections;

return new class extends Migration
{
    /**
     * Take the payment note under the hero buttons and the plain-box badge over the hero photo out
     * of the saved MSP home page.
     */
    public function up(): void
    {
        app(HomeSections::class)->removeHeroExtras();
    }

    /**
     * Put the payment note and the plain-box badge back on the saved MSP home page.
     */
    public function down(): void
    {
        app(HomeSections::class)->restoreHeroExtras();
    }
};
