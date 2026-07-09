<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Customer;
use App\Models\TypeOfService;
use App\Models\TransOrder;
use App\Models\TransOrderDetail;
use Illuminate\Support\Facades\DB;

/**
 * ========================================================================
 * MESIN KASIR (TransactionController)
 * ========================================================================
 * Controller ini bertugas mengatur segala hal yang terjadi di meja Kasir (POS).
 * Mulai dari membuka halaman transaksi baru, menghitung total belanja, hingga
 * mencetak nota pembayaran (Invoice).
 */
class TransactionController extends Controller
{
    /**
     * Menampilkan daftar semua transaksi yang pernah dibuat.
     * Halaman: Transaksi Masuk
     */
    public function index(Request $request)
    {
        $query = TransOrder::with(['customer', 'details.service']);

        // 1. Pencarian
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                  ->orWhereHas('customer', function($qCust) use ($search) {
                      $qCust->where('customer_name', 'like', "%{$search}%");
                  });
            });
        }

        // 2. Filter Status
        if ($request->filled('status') && $request->status !== '') {
            $query->where('order_status', $request->status);
        }

        // Eloquent ORM: "Tolong ambil semua TransOrder, sekalian bawa data Customer dan rincian Service-nya"
        // Pagination membatasi 10 data per halaman.
        $orders = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
            
        return view('transaction.index', compact('orders'));
    }

    /**
     * Membuka halaman "Transaksi Baru (POS)".
     * Disini kita harus mengirim daftar Pelanggan dan daftar Jasa (Cuci/Setrika) 
     * agar kasir bisa memilihnya dari menu dropdown.
     */
    public function create()
    {
        $customers = Customer::orderBy('customer_name')->get();
        $services = TypeOfService::all();
        return view('transaction.create', compact('customers', 'services'));
    }

    /**
     * MENYIMPAN TRANSAKSI BARU (Tombol Simpan ditekan!)
     * Ini adalah fungsi paling krusial. Hati-hati mengubah logika di sini!
     */
    public function store(Request $request)
    {
        // 1. VALIDASI DATA
        // Jangan percaya user! Pastikan id_customer benar-benar ada di tabel, total adalah angka, dll.
        $request->validate([
            'id_customer' => 'required|exists:customer,id',
            'order_date' => 'required|date',
            'order_end_date' => 'nullable|date|after_or_equal:order_date',
            'note' => 'nullable|string',
            'tax' => 'nullable|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'items' => 'required|array|min:1', // Harus ada minimal 1 cucian!
            'items.*.id_service' => 'required|exists:type_of_service,id',
            'items.*.qty' => 'required|numeric|min:0.1',
            'items.*.subtotal' => 'required|numeric|min:0',
        ]);

        try {
            // 2. MULAI TRANSAKSI DATABASE (Aturan "Berhasil Semua atau Batal Semua")
            DB::beginTransaction();

            // 3. TANDAI METODE PEMBAYARAN
            // Jika Kasir memilih "Bayar di Akhir", kita selipkan tanda [BELUM_DITIMBANG] ke dalam Catatan.
            $finalNote = $request->note;
            if ($request->payment_method === 'akhir') {
                $finalNote = '[BELUM_DITIMBANG] ' . $finalNote;
            }

            // 4. SIMPAN NOTA INDUK (Kertas Struk)
            $order = TransOrder::create([
                'id_customer' => $request->id_customer,
                'order_code' => 'LAUNDRY-' . date('Ymd') . '-' . strtoupper(uniqid()), // Membuat kode unik otomatis
                'order_date' => $request->order_date,
                'order_end_date' => $request->order_end_date,
                'order_status' => 0, // 0 = Pakaian Baru Diterima/Sedang Dicuci
                'total' => $request->total,
                'order_pay' => 0,    // Belum dibayar
                'order_change' => 0,
            ]);

            // 5. SIMPAN RINCIAN CUCIAAN (Isi Struk)
            // Karena satu nota bisa berisi banyak jasa (misal: Cuci Kering + Setrika), kita gunakan perulangan.
            $firstDetail = true;
            foreach ($request->items as $item) {
                TransOrderDetail::create([
                    'id_order' => $order->id, // Hubungkan ke nota yang baru saja dibuat di atas!
                    'id_service' => $item['id_service'],
                    'qty' => $item['qty'],
                    'subtotal' => $item['subtotal'],
                    'notes' => $firstDetail ? $finalNote : null, // Catatan global disimpan di rincian pertama
                ]);
                $firstDetail = false;
            }



            // 6. KUNCI TRANSAKSI (Berhasil Semua!)
            DB::commit();
            
            // =========================================================
            // BAGIAN RESPONS (API & REDIRECT)
            // =========================================================
            
            // Jika ditembak melalui API (oleh Mobile App misalnya), kembalikan dalam bentuk JSON
            $order->load('customer', 'details.service');
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Transaksi berhasil disimpan!',
                    'data' => $order
                ]);
            }

            // Jika Kasir pilih "Bayar di Awal", lempar (redirect) mereka langsung ke halaman Invoice/Pembayaran!
            if ($request->payment_method === 'awal') {
                // parameter source=pos digunakan agar tombol "Kembali" di invoice tahu harus kembali ke mana.
                return redirect()->route('tracking.payment.edit', ['id' => $order->id, 'source' => 'pos'])
                                 ->with('success', 'Transaksi tersimpan. Silakan periksa invoice dan lanjutkan pembayaran.');
            }

            // Jika "Bayar di Akhir", kembalikan ke halaman daftar transaksi
            return redirect()->route('transaction.index')->with('success', 'Transaksi berhasil disimpan!');
            
        } catch (\Exception $e) {
            // Jika ada error (misal MySQL mati di tengah jalan), BATALKAN SEMUA PERUBAHAN TADI!
            DB::rollBack();
            
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ], 500);
            }
            return back()->withErrors(['Error: ' . $e->getMessage()]);
        }
    }

    /**
     * Membuka halaman Edit Transaksi (Jika kasir salah ketik berat/nama pelanggan).
     */
    public function edit($id)
    {
        // Cari nota berdasarkan ID. Kalau tidak ada, batalkan (findOrFail akan memicu error 404).
        $order = TransOrder::with('details.service')->findOrFail($id);
        $customers = Customer::orderBy('customer_name')->get();
        $services = TypeOfService::all();
        
        return view('transaction.edit', compact('order', 'customers', 'services'));
    }

    /**
     * MENYIMPAN PERUBAHAN TRANSAKSI (Tombol Update ditekan!)
     */
    public function update(Request $request, $id)
    {
        // Validasi sama persis dengan metode store()
        $request->validate([
            'id_customer' => 'required|exists:customer,id',
            'order_date' => 'required|date',
            'order_end_date' => 'nullable|date|after_or_equal:order_date',
            'note' => 'nullable|string',
            'tax' => 'nullable|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.id_service' => 'required|exists:type_of_service,id',
            'items.*.qty' => 'required|numeric|min:0.1',
            'items.*.subtotal' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            $order = TransOrder::findOrFail($id);

            // MANIPULASI TANDA BAYAR DI CATATAN
            $finalNote = $request->note ?? '';
            if ($request->payment_method === 'akhir') {
                // Jika ganti ke bayar akhir, pastikan ada tanda [BELUM_DITIMBANG]
                if (strpos($finalNote, '[BELUM_DITIMBANG]') === false) {
                    $finalNote = '[BELUM_DITIMBANG] ' . $finalNote;
                }
            } else {
                // Jika ganti ke bayar awal, hapus tandanya!
                $finalNote = str_replace('[BELUM_DITIMBANG] ', '', $finalNote);
                $finalNote = str_replace('[BELUM_DITIMBANG]', '', $finalNote);
            }

            // Update isi nota Induk
            $order->update([
                'id_customer' => $request->id_customer,
                'order_date' => $request->order_date,
                'order_end_date' => $request->order_end_date,
                'total' => $request->total,
            ]);

            // TRIK CEPAT UPDATE RINCIAN:
            // Daripada pusing mengecek mana jasa yang dihapus/ditambah/diedit kasir,
            // HAPUS SAJA SEMUA rincian lamanya, lalu...
            TransOrderDetail::where('id_order', $order->id)->delete();

            // ...BUAT ULANG rincian barunya dari form! (Lebih aman dan praktis).
            $firstDetail = true;
            foreach ($request->items as $item) {
                TransOrderDetail::create([
                    'id_order' => $order->id,
                    'id_service' => $item['id_service'],
                    'qty' => $item['qty'],
                    'subtotal' => $item['subtotal'],
                    'notes' => $firstDetail ? trim($finalNote) : null,
                ]);
                $firstDetail = false;
            }


            DB::commit();

            if ($request->payment_method === 'awal') {
                return redirect()->route('tracking.payment.edit', ['id' => $order->id, 'source' => 'pos'])
                                 ->with('success', 'Transaksi diperbarui. Silakan periksa invoice dan lanjutkan pembayaran.');
            }

            return redirect()->route('transaction.index')->with('success', 'Transaksi berhasil diperbarui!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['Error: ' . $e->getMessage()]);
        }
    }

    /**
     * MENGHAPUS TRANSAKSI (Akan masuk ke keranjang sampah / Soft Deletes)
     */
    public function destroy(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            $order = TransOrder::findOrFail($id);
            
            // Hapus rinciannya dulu...
            TransOrderDetail::where('id_order', $order->id)->delete();
            // ...baru hapus nota induknya.
            $order->delete();
            
            DB::commit();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Transaksi berhasil dihapus.'
                ]);
            }
            return back()->with('success', 'Transaksi berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus transaksi.'
                ], 500);
            }
            return back()->withErrors(['Gagal menghapus transaksi.']);
        }
    }
}
