<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TransOrder;
use Carbon\Carbon;

/**
 * ========================================================================
 * PETUGAS ARSIP (ArchiveController)
 * ========================================================================
 * Controller ini bertugas menjaga ruang penyimpanan akhir (Arsip).
 * Semua transaksi yang SUDAH SELESAI MUTLAK (sudah diambil) akan muncul di sini.
 * Di sini juga tempat untuk membatalkan pesanan (Mengembalikan status cucian).
 */
class ArchiveController extends Controller
{
    /**
     * Menampilkan daftar semua transaksi yang sudah selesai dan diambil pelanggan.
     */
    public function index(Request $request)
    {
        // Eloquent ORM: Cari semua TransOrder HANYA JIKA mereka sudah punya data Pickup (Pengambilan).
        $query = TransOrder::with(['customer', 'details.service', 'pickup'])
            ->whereHas('pickup'); 

        // 1. FILTER PENCARIAN TEKS (Kotak Search)
        // Jika kasir mengetik nomor TRX atau nama pelanggan...
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($q) use ($search) {
                      $q->where('customer_name', 'like', "%{$search}%");
                  });
            });
        }

        // 2. FILTER TANGGAL
        // Jika kasir memilih tanggal tertentu di kalender...
        if ($request->filled('date')) {
            $query->whereDate('order_date', $request->date);
        }

        // 3. FILTER STATUS PEMBAYARAN (Lunas / Kurang)
        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'lunas') {
                // Rumus Lunas: Uang masuk >= Tagihan
                $query->whereRaw('order_pay >= total');
            } elseif ($request->payment_status === 'kurang') {
                // Rumus Kurang: Uang masuk < Tagihan
                $query->whereRaw('order_pay < total');
            }
        }

        // Tampilkan hasil filter di atas, urutkan dari yang terbaru, dan batasi 10 baris per halaman (Pagination)
        $archives = $query->orderBy('updated_at', 'desc')->paginate(10)->withQueryString();

        return view('archive.index', compact('archives'));
    }

    /**
     * MEMBATALKAN PENYELESAIAN TRANSAKSI (Cancel)
     * Kasus: Kasir tidak sengaja mengeklik tombol "Diambil", padahal pelanggannya belum datang!
     * Fungsi ini akan mengembalikan pakaian dari Arsip kembali ke ruang Mesin Cuci.
     */
    public function cancel($id)
    {
        $order = TransOrder::findOrFail($id);
        
        // 1. Hapus bukti pengambilannya (Tarik kembali Surat Jalan)
        if ($order->pickup) {
            $order->pickup->delete();
        }
        
        // 2. Kembalikan statusnya ke 1 (Selesai Dicuci / Siap Diambil)
        // Bukan ke 0, karena jika masuk arsip berarti sebelumnya sudah selesai dicuci.
        $order->update(['order_status' => 1]);

        return redirect()->route('archive.index')->with('success', 'Status transaksi berhasil dikembalikan.');
    }

    /**
     * MENGHAPUS ARSIP (Tong Sampah)
     * Kasus: Kasir membuang transaksi yang ternyata salah input sejak awal.
     */
    public function destroy($id)
    {
        $order = TransOrder::findOrFail($id);
        
        // Hapus pickup (Surat Jalan) secara fisik jika ada
        \App\Models\TransLaundryPickup::where('id_order', $order->id)->delete();
        
        // Hapus semua rincian layanan (detail) secara fisik
        \App\Models\TransOrderDetail::where('id_order', $order->id)->delete();
        
        // Terakhir, baru hapus order utamanya secara permanen
        $order->forceDelete();

        return redirect()->route('archive.index')->with('success', 'Transaksi berhasil dihapus permanen dari arsip.');
    }

    /**
     * MENGOSONGKAN SELURUH ARSIP
     * Menghapus semua transaksi yang ada di Arsip (Status Diambil) secara permanen.
     */
    public function resetAll()
    {
        $orders = TransOrder::whereHas('pickup')->get();
        
        foreach ($orders as $order) {
            // Hapus anak-anaknya terlebih dahulu untuk menghindari Foreign Key Constraint
            \App\Models\TransLaundryPickup::where('id_order', $order->id)->delete();
            \App\Models\TransOrderDetail::where('id_order', $order->id)->delete();
            
            // Baru hapus ordernya
            $order->forceDelete();
        }

        return redirect()->route('archive.index')->with('success', 'Seluruh data arsip berhasil dikosongkan secara permanen.');
    }
}
