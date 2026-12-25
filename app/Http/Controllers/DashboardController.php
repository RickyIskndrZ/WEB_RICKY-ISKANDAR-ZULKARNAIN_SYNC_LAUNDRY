<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TransOrder;
use App\Models\Customer;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Total Transaksi Semua Waktu
        $totalTransaksi = TransOrder::count();

        // 2. Antrian (Baru) -> Status 0 (Diterima/Baru)
        $antrianBaru = TransOrder::where('order_status', 0)->count();

        // 3. Selesai (Diambil) -> Hanya pesanan yang benar-benar sudah memiliki record pickup
        $selesaiDiambil = TransOrder::whereHas('pickup')->count();

        // 4. Hari Ini -> Transaksi masuk hari ini
        $hariIni = TransOrder::whereDate('order_date', Carbon::today())->count();

        // 5. Total Pelanggan
        $totalPelanggan = Customer::count();

        // 6. Total Pendapatan (Hanya pesanan lunas)
        $totalPendapatan = TransOrder::whereRaw('order_pay >= total')->where('total', '>', 0)->sum('total');

        // 7. Transaksi Terbaru (7 data)
        $transaksiTerbaru = TransOrder::with(['customer', 'pickup'])
            ->orderBy('created_at', 'desc')
            ->take(7)
            ->get();

        return view('dashboard', compact(
            'totalTransaksi',
            'antrianBaru',
            'selesaiDiambil',
            'hariIni',
            'totalPelanggan',
            'totalPendapatan',
            'transaksiTerbaru'
        ));
    }
}
