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
        Schema::create('trans_order', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_customer')->constrained('customer');
            $table->string('order_code')->unique();
            $table->dateTime('order_date');
            $table->dateTime('order_end_date');
            $table->integer('order_status')->default(0);
            $table->integer('total')->default(0);
            $table->integer('order_pay')->default(0);
            $table->integer('order_change')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trans_order');
    }
};
