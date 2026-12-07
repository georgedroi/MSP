<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the table that gives each Touch 'n Go order the exact amount the customer pays, unique among the TnG
     * orders still waiting for payment, so a payment seen in the TnG app points to one order.
     */
    public function up(): void
    {
        Schema::create('tng_payment_amounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_id')->unique();
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->decimal('amount', 12, 2)->index();
            $table->unsignedTinyInteger('extra_sen')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Drop the TnG amounts table.
     */
    public function down(): void
    {
        Schema::dropIfExists('tng_payment_amounts');
    }
};
