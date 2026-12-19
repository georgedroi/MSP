<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the table that records, with the time it happened, each thing that happens to an order after it is
     * placed: a stage change, a payment notification and its match, a receipt upload, a cancellation.
     */
    public function up(): void
    {
        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_id');
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('detail', 191)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['order_id', 'id']);
        });
    }

    /**
     * Drop the order events table.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_events');
    }
};
