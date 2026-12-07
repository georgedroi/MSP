<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the table that remembers each order's EasyParcel booking, so a retried Generate pays or ships the
     * booking already made instead of booking and paying a second parcel.
     */
    public function up(): void
    {
        Schema::create('easyparcel_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_id')->unique();
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->string('mode', 10);
            $table->string('status', 20);
            $table->string('ep_order_no', 30)->nullable();
            $table->string('parcel_no', 30)->nullable();
            $table->string('service_id', 40)->nullable();
            $table->string('courier', 60)->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->string('awb', 45)->nullable();
            $table->string('label_url', 300)->nullable();
            $table->string('tracking_url', 300)->nullable();
            $table->string('message', 255)->nullable();
            $table->timestamps();
            $table->index(['status', 'updated_at']);
        });
    }

    /**
     * Drop the bookings table.
     */
    public function down(): void
    {
        Schema::dropIfExists('easyparcel_bookings');
    }
};
