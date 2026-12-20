<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the table of parcels booked for an order besides its own EasyParcel booking: another parcel to the same
     * receiver, a return to the store, and on-demand deliveries. The submission key is unique, so a form sent twice
     * books and pays once.
     */
    public function up(): void
    {
        Schema::create('easyparcel_extra_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_id');
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->string('kind', 12);
            $table->string('source_parcel_no', 30);
            $table->uuid('submission_key')->unique();
            $table->string('mode', 10);
            $table->string('status', 20);
            $table->string('parcel_no', 30)->nullable()->index();
            $table->string('service_id', 40)->nullable();
            $table->string('courier', 100)->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->string('awb', 45)->nullable();
            $table->string('label_url', 300)->nullable();
            $table->text('tracking_url')->nullable();
            $table->string('message', 255)->nullable();
            $table->json('request_body')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'kind', 'status']);
        });
    }

    /**
     * Drop the extra bookings table.
     */
    public function down(): void
    {
        Schema::dropIfExists('easyparcel_extra_bookings');
    }
};
