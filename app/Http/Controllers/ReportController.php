<?php

namespace App\Http\Controllers;

use App\Models\TransOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function baseQuery(Request $request)
    {
        $query = TransOrder::with(['customer', 'pickup'])
            ->where('order_status', '>=', 1)
            ->whereRaw('order_pay >= total')
            ->where('total', '>', 0);

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereDate('order_date', '>=', $request->start_date)
                ->whereDate('order_date', '<=', $request->end_date);
        }

        return $query;
    }

    public function index(Request $request)
    {
        if ($request->filled('start_date') || $request->filled('end_date')) {
            $request->validate([
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);
        }

        $query = $this->baseQuery($request);

        $chartOrders = (clone $query)->orderBy('order_date', 'asc')->get();
        $totalRevenue = $chartOrders->sum('total');

        $chartData = [
            'harian' => $chartOrders->groupBy(function ($item) {
                return Carbon::parse($item->order_date)->format('Y-m-d');
            })->map->sum('total'),

            'mingguan' => $chartOrders->groupBy(function ($item) {
                return Carbon::parse($item->order_date)->startOfWeek()->format('Y-m-d');
            })->map->sum('total'),

            'bulanan' => $chartOrders->groupBy(function ($item) {
                return Carbon::parse($item->order_date)->format('Y-m');
            })->map->sum('total'),

            'tahunan' => $chartOrders->groupBy(function ($item) {
                return Carbon::parse($item->order_date)->format('Y');
            })->map->sum('total'),
        ];

        $avgData = [
            'harian' => $chartData['harian']->average() ?? 0,
            'mingguan' => $chartData['mingguan']->average() ?? 0,
            'bulanan' => $chartData['bulanan']->average() ?? 0,
            'tahunan' => $chartData['tahunan']->average() ?? 0,
        ];

        $orders = $query->orderBy('order_date', 'desc')->paginate(10)->withQueryString();

        return view('pimpinan.report.index', compact('orders', 'totalRevenue', 'chartData', 'chartOrders', 'avgData'));
    }

    public function print(Request $request)
    {
        if ($request->filled('start_date') || $request->filled('end_date')) {
            $request->validate([
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);
        }

        $orders = $this->baseQuery($request)->orderBy('order_date', 'asc')->get();
        $totalRevenue = $orders->sum('total');

        return view('pimpinan.report.print', compact('orders', 'totalRevenue'));
    }

    public function reset()
    {
        TransOrder::where('order_status', '>=', 1)
            ->whereRaw('order_pay >= total')
            ->where('total', '>', 0)
            ->delete();

        return redirect()->route('report.index')->with('success', 'Semua riwayat transaksi lunas pada laporan berhasil di-reset (dihapus).');
    }
}
