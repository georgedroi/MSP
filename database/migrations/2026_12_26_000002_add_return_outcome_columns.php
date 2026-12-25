<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep what staff decided on a return, refund or replacement, and tie a refund to the return it pays back.
     */
    public function up(): void
    {
        Schema::table('rma', function (Blueprint $table) {
            $table->string('outcome', 20)->nullable();
            $table->string('replacement_reference', 100)->nullable();
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->unsignedInteger('rma_id')->nullable();
            $table->foreign('rma_id')->references('id')->on('rma')->nullOnDelete();
        });
    }

    /**
     * Drop the decision and the tie.
     */
    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropForeign(['rma_id']);
            $table->dropColumn('rma_id');
        });

        Schema::table('rma', function (Blueprint $table) {
            $table->dropColumn(['outcome', 'replacement_reference']);
        });
    }
};
