<?php

use Illuminate\Database\Migrations\Migration;
use MSP\StorefrontTheme\Support\HomeSections;

return new class extends Migration
{
    /**
     * Give each channel the MSP theme's starting home page and footer sections. They only show
     * once a channel runs the MSP theme.
     */
    public function up(): void
    {
        app(HomeSections::class)->install();
    }

    /**
     * Remove the MSP theme's sections.
     */
    public function down(): void
    {
        app(HomeSections::class)->remove();
    }
};
