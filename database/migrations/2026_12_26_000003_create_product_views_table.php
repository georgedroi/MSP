<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the table that counts how often each product page is opened per day. It holds totals only: nothing in it
     * says who looked at a product.
     */
    public function up(): void
    {
        Schema::create('product_views', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('product_id');
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->date('viewed_on');
            $table->unsignedInteger('views')->default(0);
            $table->unique(['product_id', 'viewed_on']);
            $table->index('viewed_on');
        });
    }

    /**
     * Drop the product views table.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_views');
    }
};
