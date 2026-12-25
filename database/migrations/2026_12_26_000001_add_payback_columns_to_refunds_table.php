<?php

use App\Support\OrderWorkflow;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track whether the money of a voided order's refund was sent back to the customer. Refunds of orders voided before
     * this are marked as still due, since nothing recorded whether they were paid.
     */
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->string('payback_status', 10)->nullable()->index();
            $table->date('payback_date')->nullable();
            $table->string('payback_reference', 100)->nullable();
            $table->unsignedInteger('payback_by')->nullable();
        });

        $refunds = DB::table('refunds')
            ->join('orders', 'orders.id', '=', 'refunds.order_id')
            ->where('orders.workflow_status', OrderWorkflow::VOID)
            ->groupBy('refunds.order_id')
            ->selectRaw('MAX(refunds.id) as id')
            ->pluck('id');

        DB::table('refunds')->whereIn('id', $refunds)->update(['payback_status' => 'due']);
    }

    /**
     * Drop the tracking.
     */
    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropIndex(['payback_status']);
            $table->dropColumn(['payback_status', 'payback_date', 'payback_reference', 'payback_by']);
        });
    }
};
