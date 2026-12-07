<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the table that keeps the EasyParcel Open API sign-in (encrypted tokens), and give each booking the exact
     * request sent to EasyParcel, so a submission whose answer was lost is retried with the same body and idempotency
     * key instead of being booked and charged a second time.
     */
    public function up(): void
    {
        Schema::create('easyparcel_connections', function (Blueprint $table) {
            $table->id();
            $table->string('environment', 10);
            $table->string('account_name', 150)->nullable();
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('refresh_expires_at')->nullable();
            $table->string('redirect_uri', 300);
            $table->unsignedInteger('connected_by')->nullable();
            $table->timestamps();
        });

        Schema::table('easyparcel_bookings', function (Blueprint $table) {
            $table->text('request_body')->nullable()->after('message');
        });
    }

    /**
     * Drop the sign-in table and the bookings' request column.
     */
    public function down(): void
    {
        Schema::table('easyparcel_bookings', function (Blueprint $table) {
            $table->dropColumn('request_body');
        });

        Schema::dropIfExists('easyparcel_connections');
    }
};
