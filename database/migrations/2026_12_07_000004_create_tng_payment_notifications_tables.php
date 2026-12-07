<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the tables for the phone forwarder: the hashed key the owner's phone sends its Touch 'n Go notifications
     * with, and each notification received, with the amount read from it and the waiting order that amount points to.
     */
    public function up(): void
    {
        Schema::create('tng_forwarders', function (Blueprint $table) {
            $table->id();
            $table->char('token_hash', 64)->unique();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tng_payment_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forwarder_id')->nullable()->constrained('tng_forwarders')->nullOnDelete();
            $table->string('title', 200)->nullable();
            $table->string('text', 1000);
            $table->decimal('amount', 12, 2)->nullable()->index();
            $table->unsignedInteger('order_id')->nullable();
            $table->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
            $table->string('status', 20)->index();
            $table->char('fingerprint', 64)->unique();
            $table->unsignedInteger('handled_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Drop the notification and forwarder tables.
     */
    public function down(): void
    {
        Schema::dropIfExists('tng_payment_notifications');
        Schema::dropIfExists('tng_forwarders');
    }
};
