<?php

use App\Repositories\TngPaymentAmountRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Let an exact payment amount record the sen taken off the order total, stored as a negative number.
     */
    public function up(): void
    {
        Schema::table('tng_payment_amounts', function (Blueprint $table) {
            $table->tinyInteger('extra_sen')->default(0)->change();
        });
    }

    /**
     * Allow only sen added again; amounts that had sen taken off keep their amount and record none.
     */
    public function down(): void
    {
        app(TngPaymentAmountRepository::class)->clearSenTakenOff();

        Schema::table('tng_payment_amounts', function (Blueprint $table) {
            $table->unsignedTinyInteger('extra_sen')->default(0)->change();
        });
    }
};
