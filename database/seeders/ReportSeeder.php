<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Customer;
use App\Models\TypeOfService;
use App\Models\TransOrder;
use App\Models\TransOrderDetail;
use Carbon\Carbon;
use Illuminate\Support\Str;

class ReportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pastikan ada setidaknya satu pelanggan
        $customer = Customer::first();
        if (!$customer) {
            $customer = Customer::create([
                'customer_name' => 'Budi Santoso',
                'phone' => '081234567890',
                'address' => 'Jl. Merdeka No 1'
            ]);
        }

        $services = TypeOfService::all();
        if ($services->isEmpty()) {
            $this->command->error('Master layanan (TypeOfService) kosong. Harap jalankan DatabaseSeeder dulu.');
            return;
        }

        $this->command->info('Men-generate data transaksi dummy untuk laporan grafik...');

        // Kita buat data mundur dari 30 hari yang lalu sampai hari ini
        for ($i = 30; $i >= 0; $i--) {
            // Setiap hari ada transaksi acak antara 1 sampai 5 pelanggan
            $dailyTransactions = rand(1, 5);
            $currentDate = Carbon::now()->subDays($i);

            for ($j = 0; $j < $dailyTransactions; $j++) {
                $service = $services->random();
                $qty = rand(2, 12); // Berat 2kg sampai 12kg
                $total = $service->price * $qty;
                
                // Acak jam transaksi (antara jam 8 pagi - 8 malam)
                $txDate = clone $currentDate;
                $txDate->addHours(rand(8, 20))->addMinutes(rand(0, 59));

                $order = TransOrder::create([
                    'id_customer' => $customer->id,
                    'order_code' => 'LAUNDRY-' . $txDate->format('Ymd') . '-' . strtoupper(Str::random(6)),
                    'order_date' => $txDate,
                    'order_end_date' => (clone $txDate)->addDays(rand(1, 3)),
                    'order_status' => rand(1, 2), // 1 (Selesai), 2 (Diambil) agar tercatat sebagai Omzet
                    'total' => $total,
                    'order_pay' => $total, // Lunas
                    'order_change' => 0,
                    'created_at' => $txDate,
                    'updated_at' => $txDate,
                ]);

                TransOrderDetail::create([
                    'id_order' => $order->id,
                    'id_service' => $service->id,
                    'qty' => $qty,
                    'subtotal' => $total,
                    'created_at' => $txDate,
                    'updated_at' => $txDate,
                ]);
            }
        }

        $this->command->info('Seeder grafik laporan selesai! Silakan cek menu Laporan.');
    }
}
