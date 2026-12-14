<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the part of each cart item's discount that came from the applied promo code.
     */
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->decimal('coupon_discount_amount', 12, 4)->default(0)->after('base_discount_amount');
            $table->decimal('base_coupon_discount_amount', 12, 4)->default(0)->after('coupon_discount_amount');
        });
    }

    /**
     * Remove the promo code discount columns.
     */
    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropColumn(['coupon_discount_amount', 'base_coupon_discount_amount']);
        });
    }
};
