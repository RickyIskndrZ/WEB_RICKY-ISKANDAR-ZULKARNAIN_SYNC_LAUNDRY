<?php

namespace App\Http\Controllers;

use App\Models\TransLaundryPickup;
use App\Models\TransOrder;
use App\Models\TransOrderDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ========================================================================
 * PETUGAS ARSIP (ArchiveController)
 * ========================================================================
 */
class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $query = TransOrder::with(['customer', 'details.service', 'pickup'])
            ->whereHas('pickup');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($q) use ($search) {
                        $q->where('customer_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('order_date', $request->date);
        }

        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'lunas') {
                $query->whereRaw('order_pay >= total');
            } elseif ($request->payment_status === 'kurang') {
                $query->whereRaw('order_pay < total');
            }
        }

        $archives = $query->orderBy('updated_at', 'desc')->paginate(10)->withQueryString();

        return view('archive.index', compact('archives'));
    }

    public function cancel($id)
    {
        try {
            DB::beginTransaction();

            $order = TransOrder::with('pickup')->findOrFail($id);

            if ($order->pickup) {
                $order->pickup->delete();
            }

            $order->update(['order_status' => 1]);

            DB::commit();
            return redirect()->route('archive.index')->with('success', 'Status transaksi berhasil dikembalikan.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['Gagal mengembalikan transaksi dari arsip.']);
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $order = TransOrder::findOrFail($id);

            TransLaundryPickup::where('id_order', $order->id)->delete();
            TransOrderDetail::where('id_order', $order->id)->delete();
            $order->forceDelete();

            DB::commit();
            return redirect()->route('archive.index')->with('success', 'Transaksi berhasil dihapus permanen dari arsip.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['Gagal menghapus transaksi dari arsip.']);
        }
    }

    public function resetAll()
    {
        try {
            DB::beginTransaction();

            $orders = TransOrder::whereHas('pickup')->get();

            foreach ($orders as $order) {
                TransLaundryPickup::where('id_order', $order->id)->delete();
                TransOrderDetail::where('id_order', $order->id)->delete();
                $order->forceDelete();
            }

            DB::commit();
            return redirect()->route('archive.index')->with('success', 'Seluruh data arsip berhasil dikosongkan secara permanen.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['Gagal mengosongkan arsip.']);
        }
    }
}
