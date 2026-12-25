<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('trans_order_detail', function (Blueprint $table) {
            $table->decimal('qty', 10, 2)->change();
        });

        Schema::table('trans_order', function (Blueprint $table) {
            $table->dateTime('order_end_date')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trans_order_detail', function (Blueprint $table) {
            $table->integer('qty')->change();
        });

        Schema::table('trans_order', function (Blueprint $table) {
            $table->dateTime('order_end_date')->nullable(false)->change();
        });
    }
};
