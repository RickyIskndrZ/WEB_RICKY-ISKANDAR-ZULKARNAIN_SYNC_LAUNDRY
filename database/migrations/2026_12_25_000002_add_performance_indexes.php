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
        Schema::table('trans_order', function (Blueprint $table) {
            $table->index(['order_status', 'order_date'], 'idx_trans_order_status_date');
            $table->index(['deleted_at', 'order_status'], 'idx_trans_order_deleted_status');
            $table->index('created_at', 'idx_trans_order_created_at');
        });

        Schema::table('customer', function (Blueprint $table) {
            $table->index('customer_name', 'idx_customer_name');
            $table->index('phone', 'idx_customer_phone');
        });

        Schema::table('trans_laundry_pickup', function (Blueprint $table) {
            $table->unique('id_order', 'uq_pickup_order');
            $table->index('pickup_date', 'idx_pickup_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trans_order', function (Blueprint $table) {
            $table->dropIndex('idx_trans_order_status_date');
            $table->dropIndex('idx_trans_order_deleted_status');
            $table->dropIndex('idx_trans_order_created_at');
        });

        Schema::table('customer', function (Blueprint $table) {
            $table->dropIndex('idx_customer_name');
            $table->dropIndex('idx_customer_phone');
        });

        Schema::table('trans_laundry_pickup', function (Blueprint $table) {
            $table->dropUnique('uq_pickup_order');
            $table->dropIndex('idx_pickup_date');
        });
    }
};
