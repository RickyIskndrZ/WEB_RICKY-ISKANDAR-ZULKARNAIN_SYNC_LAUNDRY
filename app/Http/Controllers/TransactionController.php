<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\TransOrder;
use App\Models\TransOrderDetail;
use App\Models\TypeOfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ========================================================================
 * MESIN KASIR (TransactionController)
 * ========================================================================
 */
class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = TransOrder::with(['customer', 'details.service']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($qCust) use ($search) {
                        $qCust->where('customer_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status') && $request->status !== '') {
            $query->where('order_status', $request->status);
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        return view('transaction.index', compact('orders'));
    }

    public function create()
    {
        $customers = Customer::orderBy('customer_name')->get();
        $services = TypeOfService::all();
        return view('transaction.create', compact('customers', 'services'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_customer' => 'required|exists:customer,id',
            'order_date' => 'required|date',
            'order_end_date' => 'nullable|date|after_or_equal:order_date',
            'note' => 'nullable|string',
            'payment_method' => 'nullable|in:awal,akhir',
            'tax' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.id_service' => 'required|exists:type_of_service,id',
            'items.*.qty' => 'required|numeric|min:0.1',
        ]);

        try {
            DB::beginTransaction();

            $paymentMethod = $request->input('payment_method', 'awal');
            $finalNote = trim((string) $request->input('note', ''));
            if ($paymentMethod === 'akhir') {
                $finalNote = trim('[BELUM_DITIMBANG] '.$finalNote);
            }

            // Recalculate subtotals & total strictly on the server from DB prices.
            $computedItems = [];
            $subtotalOrder = 0;

            foreach ($request->items as $item) {
                $service = TypeOfService::findOrFail($item['id_service']);
                $qty = round((float) $item['qty'], 2);
                $subtotal = (int) round($qty * $service->price);
                $subtotalOrder += $subtotal;

                $computedItems[] = [
                    'id_service' => $service->id,
                    'qty' => $qty,
                    'subtotal' => $subtotal,
                ];
            }

            $taxNominal = (int) round(max(0, (float) $request->input('tax', 0)));
            $computedTotal = $subtotalOrder + $taxNominal;

            $order = TransOrder::create([
                'id_customer' => $request->id_customer,
                'order_code' => 'LAUNDRY-'.date('Ymd').'-'.strtoupper(Str::random(6)),
                'order_date' => $request->order_date,
                'order_end_date' => $request->order_end_date ?: null,
                'order_status' => 0,
                'total' => $computedTotal,
                'order_pay' => 0,
                'order_change' => 0,
            ]);

            $firstDetail = true;
            foreach ($computedItems as $item) {
                TransOrderDetail::create([
                    'id_order' => $order->id,
                    'id_service' => $item['id_service'],
                    'qty' => $item['qty'],
                    'subtotal' => $item['subtotal'],
                    'notes' => $firstDetail ? $finalNote : null,
                ]);
                $firstDetail = false;
            }

            DB::commit();

            $order->load('customer', 'details.service');
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Transaksi berhasil disimpan!',
                    'data' => $order,
                ]);
            }

            if ($paymentMethod === 'awal') {
                return redirect()->route('tracking.payment.edit', ['id' => $order->id, 'source' => 'pos'])
                    ->with('success', 'Transaksi tersimpan. Silakan periksa invoice dan lanjutkan pembayaran.');
            }

            return redirect()->route('transaction.index')->with('success', 'Transaksi berhasil disimpan!');
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat menyimpan transaksi.',
                ], 500);
            }
            return back()->withInput()->withErrors(['Gagal menyimpan transaksi: '.$e->getMessage()]);
        }
    }

    public function edit($id)
    {
        $order = TransOrder::with('details.service')->findOrFail($id);
        $customers = Customer::withTrashed()
            ->where(function ($q) use ($order) {
                $q->whereNull('deleted_at')->orWhere('id', $order->id_customer);
            })
            ->orderBy('customer_name')
            ->get();

        $usedServiceIds = $order->details->pluck('id_service')->unique()->all();
        $services = TypeOfService::withTrashed()
            ->where(function ($q) use ($usedServiceIds) {
                $q->whereNull('deleted_at');
                if (! empty($usedServiceIds)) {
                    $q->orWhereIn('id', $usedServiceIds);
                }
            })
            ->get();

        return view('transaction.edit', compact('order', 'customers', 'services'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'id_customer' => 'required|exists:customer,id',
            'order_date' => 'required|date',
            'order_end_date' => 'nullable|date|after_or_equal:order_date',
            'note' => 'nullable|string',
            'payment_method' => 'nullable|in:awal,akhir',
            'tax' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.id_service' => 'required|exists:type_of_service,id',
            'items.*.qty' => 'required|numeric|min:0.1',
        ]);

        try {
            DB::beginTransaction();

            $order = TransOrder::findOrFail($id);

            $paymentMethod = $request->input('payment_method', 'awal');
            $finalNote = trim((string) $request->input('note', ''));
            if ($paymentMethod === 'akhir') {
                if (! str_contains($finalNote, '[BELUM_DITIMBANG]')) {
                    $finalNote = trim('[BELUM_DITIMBANG] '.$finalNote);
                }
            } else {
                $finalNote = trim(str_replace(['[BELUM_DITIMBANG] ', '[BELUM_DITIMBANG]'], '', $finalNote));
            }

            // Recalculate subtotals & total strictly on the server (allowing soft-deleted services already used).
            $computedItems = [];
            $subtotalOrder = 0;

            foreach ($request->items as $item) {
                $service = TypeOfService::withTrashed()->findOrFail($item['id_service']);
                $qty = round((float) $item['qty'], 2);
                $subtotal = (int) round($qty * $service->price);
                $subtotalOrder += $subtotal;

                $computedItems[] = [
                    'id_service' => $service->id,
                    'qty' => $qty,
                    'subtotal' => $subtotal,
                ];
            }

            $taxNominal = (int) round(max(0, (float) $request->input('tax', 0)));
            $computedTotal = $subtotalOrder + $taxNominal;

            $order->update([
                'id_customer' => $request->id_customer,
                'order_date' => $request->order_date,
                'order_end_date' => $request->order_end_date ?: null,
                'total' => $computedTotal,
                'order_change' => $order->order_pay > 0 ? max(0, $order->order_pay - $computedTotal) : 0,
            ]);

            TransOrderDetail::where('id_order', $order->id)->delete();

            $firstDetail = true;
            foreach ($computedItems as $item) {
                TransOrderDetail::create([
                    'id_order' => $order->id,
                    'id_service' => $item['id_service'],
                    'qty' => $item['qty'],
                    'subtotal' => $item['subtotal'],
                    'notes' => $firstDetail ? $finalNote : null,
                ]);
                $firstDetail = false;
            }

            DB::commit();

            if ($paymentMethod === 'awal') {
                return redirect()->route('tracking.payment.edit', ['id' => $order->id, 'source' => 'pos'])
                    ->with('success', 'Transaksi diperbarui. Silakan periksa invoice dan lanjutkan pembayaran.');
            }

            return redirect()->route('transaction.index')->with('success', 'Transaksi berhasil diperbarui!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->withErrors(['Gagal memperbarui transaksi: '.$e->getMessage()]);
        }
    }

    public function destroy(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            $order = TransOrder::findOrFail($id);

            TransOrderDetail::where('id_order', $order->id)->delete();
            $order->delete();

            DB::commit();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Transaksi berhasil dihapus.',
                ]);
            }
            return back()->with('success', 'Transaksi berhasil dihapus.');
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus transaksi.',
                ], 500);
            }
            return back()->withErrors(['Gagal menghapus transaksi.']);
        }
    }
}
