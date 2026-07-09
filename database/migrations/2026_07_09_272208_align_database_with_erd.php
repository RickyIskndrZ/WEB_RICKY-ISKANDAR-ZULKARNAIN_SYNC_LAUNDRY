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

        // 2. Transfer Data (Note and Tax)
        $orders = \Illuminate\Support\Facades\DB::table('trans_order')->get();
        foreach ($orders as $order) {
            // Cek apakah kolom-kolom ini ada (untuk berjaga-jaga jika migration dijalankan ulang)
            $hasNote = isset($order->note);
            $hasTax = isset($order->tax);

            if ($hasNote && !empty($order->note)) {
                $firstDetail = \Illuminate\Support\Facades\DB::table('trans_order_detail')->where('id_order', $order->id)->first();
                if ($firstDetail) {
                    $existingNote = $firstDetail->notes ? $firstDetail->notes . "\n" : '';
                    \Illuminate\Support\Facades\DB::table('trans_order_detail')
                        ->where('id', $firstDetail->id)
                        ->update(['notes' => $existingNote . $order->note]);
                }
            }


        }

        // 3. Drop Columns `note` and `tax` from `trans_order`
        Schema::table('trans_order', function (Blueprint $table) {
            if (Schema::hasColumn('trans_order', 'note')) {
                $table->dropColumn('note');
            }
            if (Schema::hasColumn('trans_order', 'tax')) {
                $table->dropColumn('tax');
            }
        });

        // 4. Drop Extraneous Tables not in ERD
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('failed_jobs');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trans_order', function (Blueprint $table) {
            if (!Schema::hasColumn('trans_order', 'note')) {
                $table->text('note')->nullable()->after('order_change');
            }
            if (!Schema::hasColumn('trans_order', 'tax')) {
                $table->integer('tax')->default(0)->after('total');
            }
        });
    }
};
