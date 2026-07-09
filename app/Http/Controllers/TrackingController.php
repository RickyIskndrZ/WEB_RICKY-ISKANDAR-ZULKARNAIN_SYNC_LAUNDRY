<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TransOrder;
use App\Models\TransOrderDetail;
use Illuminate\Support\Facades\DB;

/**
 * ========================================================================
 * MANDOR CUCIAN (TrackingController)
 * ========================================================================
 * Controller ini adalah "Mandor" yang bertugas mengawasi cucian di ruang belakang.
 * Ia mengurus:
 * 1. Melihat status cucian (Baru masuk atau sudah selesai?).
 * 2. Mengubah status cucian.
 * 3. Menimbang ulang cucian (jika pelanggan menggunakan opsi Bayar di Akhir).
 * 4. Menerima pelunasan pembayaran.
 */
class TrackingController extends Controller
{
    /**
     * Menampilkan daftar semua cucian yang sedang diproses.
     * Hanya menampilkan yang berstatus 0 (Diterima) dan 1 (Selesai),
     * dan belum diambil (whereDoesntHave('pickup')).
     */
    public function index(Request $request)
    {
        // Siapkan query dasar untuk Diterima (Status 0)
        $queryDiterima = TransOrder::with(['customer', 'details.service'])
            ->where('order_status', 0)
            ->whereDoesntHave('pickup');

        // Siapkan query dasar untuk Selesai (Status 1)
        $querySelesai = TransOrder::with(['customer', 'details.service'])
            ->where('order_status', 1)
            ->whereDoesntHave('pickup');

        // Jika user mengetik sesuatu di kotak pencarian...
        if ($request->filled('search')) {
            $search = $request->search;
            $searchClosure = function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($qCust) use ($search) {
                      $qCust->where('customer_name', 'like', "%{$search}%");
                  });
            };
            $queryDiterima->where($searchClosure);
            $querySelesai->where($searchClosure);
        }

        // Eksekusi dengan pagination terpisah (maks 5 per kolom)
        $diterima = $queryDiterima->orderBy('created_at', 'desc')->paginate(5, ['*'], 'diterima')->withQueryString();
        $selesai = $querySelesai->orderBy('created_at', 'desc')->paginate(5, ['*'], 'selesai')->withQueryString();

        return view('tracking.index', compact('diterima', 'selesai'));
    }

    /**
     * Memperbarui status cucian (Tombol "Tandai Selesai" atau "Tandai Proses").
     */
    public function updateStatus(Request $request, $id)
    {
        $order = TransOrder::findOrFail($id);
        
        // 0: Proses Cuci, 1: Selesai Cuci, 3: Dipindah ke Pengambilan
        $request->validate([
            'status' => 'required|in:0,1,3'
        ]);

        // Hapus blokir: sekarang pesanan belum lunas BISA dipindah ke Pengambilan

        $order->update([
            'order_status' => $request->status
        ]);

        return back()->with('success', 'Status laundry berhasil diperbarui.');
    }

    /**
     * Menampilkan form penimbangan cucian (Bayar di Akhir).
     */
    public function weighingEdit($id)
    {
        $order = TransOrder::with(['customer', 'details.service'])->findOrFail($id);
        
        // Syarat bisa ditimbang: Belum dibayar lunas (atau order_pay == 0)
        $isBayarAkhir = $order->order_pay == 0;
        
        if (!$isBayarAkhir) {
            // Jika sudah dibayar, tolak!
            return redirect()->route('tracking.index')->withErrors(['Pesanan sudah dibayar dan tidak bisa ditimbang ulang.']);
        }

        return view('tracking.weighing', compact('order'));
    }

    /**
     * Menyimpan hasil penimbangan (Berat/KG yang baru) dan menghitung ulang harga.
     */
    public function weighingStore(Request $request, $id)
    {
        $order = TransOrder::findOrFail($id);

        // Pastikan input berupa array angka (karena jasanya bisa lebih dari satu)
        $request->validate([
            'qty' => 'required|array',
            'qty.*' => 'required|numeric|min:0.1'
        ]);

        try {
            DB::beginTransaction();

            $total = 0; // Siapkan penampung total harga dasar
            
            // Putar (Looping) satu-satu setiap jasa yang ditimbang
            foreach ($request->qty as $detailId => $qty) {
                // Cari rincian jasanya di database
                $detail = TransOrderDetail::where('id', $detailId)
                    ->where('id_order', $order->id)
                    ->firstOrFail();
                
                // Hitung ulang: Berat Baru x Harga Jasa
                $subtotal = $qty * $detail->service->price;
                
                // Simpan ke database
                $detail->update([
                    'qty' => $qty,
                    'subtotal' => $subtotal
                ]);

                // Tambahkan ke penampung total
                $total += $subtotal;
            }

            // HITUNG PAJAK ULANG (Jika awalnya dipajak, maka pakai persentase yang sama)
            $taxNominal = 0;
            if ($order->tax > 0) {
                $oldSubtotal = $order->total - $order->tax;
                $taxPercentage = $oldSubtotal > 0 ? ($order->tax / $oldSubtotal) : 0;
                // Membulatkan nilai pajak agar pas (tidak koma)
                $taxNominal = (int) round($total * $taxPercentage);
            }

            // Inilah uang yang harus ditagih ke pelanggan nanti
            $finalTotal = $total + $taxNominal;

            // Karena sudah ditimbang, hapus flag (tanda) rahasianya dari catatan
            $newNote = str_replace('[BELUM_DITIMBANG]', '', $order->note);
            $newNote = trim($newNote);

            // Simpan pembaruan total harga ke nota Induk
            $order->update([
                'total' => $finalTotal
            ]);

            // Update catatan di detail layanan pertama
            $firstDetail = $order->details->first();
            if ($firstDetail) {
                $firstDetail->update(['notes' => $newNote]);
            }



            DB::commit();
            return redirect()->route('tracking.index')->with('success', 'Penimbangan berhasil, total biaya diperbarui.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['Error: ' . $e->getMessage()]);
        }
    }

    /**
     * Menampilkan Halaman Invoice / Tagihan untuk dilunasi.
     */
    public function paymentEdit(Request $request, $id)
    {
        $order = TransOrder::with(['customer', 'details.service'])->findOrFail($id);
        
        // Logika Lunas: Uang Masuk >= Total Tagihan
        $isLunas = $order->order_pay >= $order->total;
        
        // Cek darimana kita berasal (dari Tracking atau dari POS?)
        // Ini menentukan tombol "Kembali" nanti akan kembali ke mana.
        $source = $request->query('source', 'tracking');
        
        if ($isLunas) {
            return redirect()->route('tracking.index')->withErrors(['Pesanan ini sudah lunas.']);
        }

        return view('tracking.payment', compact('order', 'source'));
    }

    /**
     * Menyimpan pelunasan tagihan.
     */
    public function paymentStore(Request $request, $id)
    {
        $order = TransOrder::findOrFail($id);

        // Uang yang dibayar tidak boleh kurang dari total tagihan! (Tidak boleh ngutang)
        $request->validate([
            'order_pay' => 'required|numeric|min:' . $order->total,
            'payment_method' => 'nullable|string'
        ]);

        // Hitung uang kembalian
        $change = $request->order_pay - $order->total;

        $order->update([
            'order_pay' => $request->order_pay,
            'order_change' => $change
        ]);

        if($request->has('payment_method')) {
            session()->flash('payment_method', $request->payment_method);
        }

        return redirect()->back()->with('success', 'Pembayaran berhasil dikonfirmasi.');
    }

    /**
     * Mencetak Invoice Struk
     */
    public function paymentPrint(Request $request, $id)
    {
        $order = TransOrder::with(['customer', 'details.service'])->findOrFail($id);
        
        $isLunas = $order->order_pay >= $order->total;
        $operatorName = auth()->check() ? auth()->user()->name : 'System';
        
        $paymentMethod = $request->query('method', 'Cash');

        return view('tracking.print-invoice', compact('order', 'isLunas', 'operatorName', 'paymentMethod'));
    }

    /**
     * Membatalkan Pembayaran (Reset Tagihan)
     */
    public function paymentCancel($id)
    {
        $order = TransOrder::findOrFail($id);

        $order->update([
            'order_pay' => 0,
            'order_change' => 0
        ]);

        return redirect()->back()->with('success', 'Status pembayaran lunas berhasil dibatalkan.');
    }
}
