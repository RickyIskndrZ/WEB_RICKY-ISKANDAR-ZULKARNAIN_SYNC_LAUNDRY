<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\TransOrder;
use App\Models\TransLaundryPickup;
use Illuminate\Support\Facades\DB;

/**
 * ========================================================================
 * PETUGAS PENGAMBILAN CUCIAN (PickupController)
 * ========================================================================
 * Controller ini bertugas mengurus pelanggan yang datang untuk mengambil
 * cucian mereka yang sudah selesai dan sudah lunas.
 */
class PickupController extends Controller
{
    /**
     * Menampilkan daftar cucian yang "Siap Diambil".
     */
    public function index(Request $request)
    {
        // Cari semua pesanan yang statusnya 3 (Dipindah ke menu Pengambilan)
        $query = TransOrder::with('customer')
            ->where('order_status', 3);
            
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                  ->orWhereHas('customer', function($q2) use ($search) {
                      $q2->where('customer_name', 'like', "%{$search}%");
                  });
            });
        }

        $orders = $query->orderBy('order_date', 'asc')
            ->paginate(10)
            ->withQueryString();
            
        return view('operator.pickup.index', compact('orders'));
    }

    /**
     * Membuka form konfirmasi pengambilan cucian.
     */
    public function create(TransOrder $order)
    {
        // 1. Validasi Status: Cek apakah pesanan sudah berada di menu Pengambilan (Status 3)?
        if ($order->order_status != 3) {
            return redirect()->route('pickup.index')->withErrors(['Pesanan ini belum dipindahkan ke Pengambilan atau sudah diambil.']);
        }
        
        // 2. Validasi Pembayaran: Cek apakah uang bayar sudah sama atau lebih dari tagihan?
        // Ingat prinsip dasar: Tidak Boleh Ambil Baju Kalau Belum Lunas!
        if ($order->order_pay < $order->total) {
            return redirect()->route('pickup.index')->withErrors(['Pembayaran harus diselesaikan terlebih dahulu.']);
        }
        
        $order->load('customer', 'details.service');
        return view('operator.pickup.create', compact('order'));
    }

    /**
     * Menyimpan data pengambilan cucian ke database (Pakaian resmi diserahkan).
     */
    public function store(Request $request, TransOrder $order)
    {
        // Validasi ganda (Double check) untuk keamanan
        if ($order->order_status != 3) {
            return redirect()->route('pickup.index')->withErrors(['Pesanan ini belum siap diambil atau sudah diambil.']);
        }
        if ($order->order_pay < $order->total) {
            return redirect()->route('pickup.index')->withErrors(['Pembayaran harus diselesaikan terlebih dahulu.']);
        }

        $request->validate([
            'notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // 1. Buat Bukti Pengambilan (Surat Jalan/Tanda Terima) di tabel khusus
            TransLaundryPickup::create([
                'id_order' => $order->id,
                'id_customer' => $order->id_customer,
                'pickup_date' => now(), // Catat tanggal dan jam saat ini!
                'notes' => $request->notes, // Catatan (misal: "Diambil oleh suaminya")
            ]);

            // 2. Ubah status pesanan menjadi "Tamat/Sudah Diambil" (Angka 2)
            $order->update(['order_status' => 2]);

            DB::commit();
            return redirect()->route('pickup.index')->with('success', 'Pengambilan laundry berhasil diproses.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['Error: ' . $e->getMessage()]);
        }
    }
}
