<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\TransOrder;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $query = TransOrder::with('customer')
            ->where('order_status', '>=', 1);

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('order_date', [
                $request->start_date . ' 00:00:00',
                $request->end_date . ' 23:59:59'
            ]);
        }

        // Clone query for chart data (needs all records for accurate total & grouping)
        $chartQuery = clone $query;
        $chartOrders = $chartQuery->orderBy('order_date', 'asc')->get();
            
        $totalRevenue = $chartOrders->sum('total');

        // Mengelompokkan data untuk grafik
        $chartData = [
            'harian' => $chartOrders->groupBy(function($item) {
                return Carbon::parse($item->order_date)->format('Y-m-d');
            })->map->sum('total'),
            
            'mingguan' => $chartOrders->groupBy(function($item) {
                return Carbon::parse($item->order_date)->startOfWeek()->format('Y-m-d');
            })->map->sum('total'),
            
            'bulanan' => $chartOrders->groupBy(function($item) {
                return Carbon::parse($item->order_date)->format('Y-m');
            })->map->sum('total'),
            
            'tahunan' => $chartOrders->groupBy(function($item) {
                return Carbon::parse($item->order_date)->format('Y');
            })->map->sum('total'),
        ];
        
        $avgData = [
            'harian' => $chartData['harian']->average() ?? 0,
            'mingguan' => $chartData['mingguan']->average() ?? 0,
            'bulanan' => $chartData['bulanan']->average() ?? 0,
            'tahunan' => $chartData['tahunan']->average() ?? 0,
        ];
        
        // Paginated orders for the table display below (10 per page)
        $orders = $query->orderBy('order_date', 'desc')->paginate(10)->withQueryString();
        
        return view('pimpinan.report.index', compact('orders', 'totalRevenue', 'chartData', 'chartOrders', 'avgData'));
    }

    public function print(Request $request)
    {
        $query = TransOrder::with(['customer', 'pickup'])
            ->where('order_status', '>=', 1);

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('order_date', [
                $request->start_date . ' 00:00:00',
                $request->end_date . ' 23:59:59'
            ]);
        }

        // Ambil semua data (tanpa pagination) untuk dicetak
        $orders = $query->orderBy('order_date', 'asc')->get();
        $totalRevenue = $orders->sum('total');

        return view('pimpinan.report.print', compact('orders', 'totalRevenue'));
    }

    public function reset()
    {
        // Menghapus semua riwayat transaksi yang ditampilkan di laporan (status >= 1)
        TransOrder::where('order_status', '>=', 1)->delete();

        return redirect()->route('report.index')->with('success', 'Semua riwayat transaksi berhasil di-reset (dihapus).');
    }
}
