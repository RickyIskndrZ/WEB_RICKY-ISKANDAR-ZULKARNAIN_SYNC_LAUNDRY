<?php

namespace App\Http\Controllers;

use App\Models\TransOrder;
use App\Models\TransOrderDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ========================================================================
 * MANDOR CUCIAN (TrackingController)
 * ========================================================================
 */
class TrackingController extends Controller
{
    public function index(Request $request)
    {
        $queryDiterima = TransOrder::with(['customer', 'details.service'])
            ->where('order_status', 0)
            ->whereDoesntHave('pickup');

        $querySelesai = TransOrder::with(['customer', 'details.service'])
            ->where('order_status', 1)
            ->whereDoesntHave('pickup');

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

        $diterima = $queryDiterima->orderBy('created_at', 'desc')->paginate(5, ['*'], 'diterima')->withQueryString();
        $selesai = $querySelesai->orderBy('created_at', 'desc')->paginate(5, ['*'], 'selesai')->withQueryString();

        return view('tracking.index', compact('diterima', 'selesai'));
    }

    public function updateStatus(Request $request, $id)
    {
        $order = TransOrder::with('pickup')->findOrFail($id);

        if ($order->pickup) {
            return back()->withErrors(['Pesanan yang sudah diambil tidak dapat diubah statusnya dari menu ini.']);
        }

        $request->validate([
            'status' => 'required|in:0,1,3',
        ]);

        $order->update([
            'order_status' => (int) $request->status,
        ]);

        return back()->with('success', 'Status laundry berhasil diperbarui.');
    }

    public function weighingEdit($id)
    {
        $order = TransOrder::with(['customer', 'details.service'])->findOrFail($id);

        if ($order->order_pay > 0) {
            return redirect()->route('tracking.index')->withErrors(['Pesanan sudah dibayar dan tidak bisa ditimbang ulang.']);
        }

        return view('tracking.weighing', compact('order'));
    }

    public function weighingStore(Request $request, $id)
    {
        $order = TransOrder::with('details.service')->findOrFail($id);

        if ($order->order_pay > 0) {
            return redirect()->route('tracking.index')->withErrors(['Pesanan sudah dibayar dan tidak bisa ditimbang ulang.']);
        }

        $request->validate([
            'qty' => 'required|array',
            'qty.*' => 'required|numeric|min:0.1',
            'tax' => 'nullable|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            $oldTax = $order->tax;
            $oldSubtotal = $order->total - $oldTax;
            $total = 0;

            foreach ($request->qty as $detailId => $qty) {
                $detail = TransOrderDetail::with('service')
                    ->where('id', $detailId)
                    ->where('id_order', $order->id)
                    ->firstOrFail();

                $unitPrice = $detail->service?->price ?? 0;
                $roundedQty = round((float) $qty, 2);
                $subtotal = (int) round($roundedQty * $unitPrice);

                $detail->update([
                    'qty' => $roundedQty,
                    'subtotal' => $subtotal,
                ]);

                $total += $subtotal;
            }

            if ($request->has('tax')) {
                $taxNominal = (int) round(max(0, (float) $request->input('tax', 0)));
            } elseif ($oldTax > 0) {
                $taxPercentage = $oldSubtotal > 0 ? ($oldTax / $oldSubtotal) : 0;
                $taxNominal = (int) round($total * $taxPercentage);
            } else {
                $taxNominal = 0;
            }

            $finalTotal = $total + $taxNominal;

            $newNote = trim(str_replace('[BELUM_DITIMBANG]', '', $order->note));

            $order->update([
                'total' => $finalTotal,
            ]);

            $firstDetail = $order->details->first();
            if ($firstDetail) {
                $firstDetail->update(['notes' => $newNote]);
            }

            DB::commit();
            return redirect()->route('tracking.index')->with('success', 'Penimbangan berhasil, total biaya diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withErrors(['Gagal menyimpan penimbangan: '.$e->getMessage()]);
        }
    }

    public function paymentEdit(Request $request, $id)
    {
        $order = TransOrder::with(['customer', 'details.service'])->findOrFail($id);

        $source = $request->query('source', 'tracking');

        return view('tracking.payment', compact('order', 'source'));
    }

    public function paymentStore(Request $request, $id)
    {
        $order = TransOrder::findOrFail($id);

        if ($order->total > 0 && $order->order_pay >= $order->total) {
            return redirect()->back()->with('success', 'Pesanan ini sudah lunas.');
        }

        $request->validate([
            'order_pay' => 'required|numeric|min:'.$order->total,
            'payment_method' => 'nullable|in:Cash,Transfer,QRIS',
        ]);

        $orderPay = (int) round((float) $request->order_pay);
        $change = max(0, $orderPay - $order->total);

        $order->update([
            'order_pay' => $orderPay,
            'order_change' => $change,
        ]);

        if ($request->filled('payment_method')) {
            session()->flash('payment_method', $request->payment_method);
        }

        return redirect()->back()->with('success', 'Pembayaran berhasil dikonfirmasi.');
    }

    public function paymentPrint(Request $request, $id)
    {
        $order = TransOrder::with(['customer', 'details.service'])->findOrFail($id);

        $isLunas = $order->order_pay >= $order->total;
        $operatorName = auth()->check() ? auth()->user()->name : 'System';

        $method = $request->query('method', 'Cash');
        $paymentMethod = in_array($method, ['Cash', 'Transfer', 'QRIS'], true) ? $method : 'Cash';

        return view('tracking.print-invoice', compact('order', 'isLunas', 'operatorName', 'paymentMethod'));
    }

    public function paymentCancel($id)
    {
        $order = TransOrder::with('pickup')->findOrFail($id);

        if ($order->pickup) {
            return back()->withErrors(['Pembayaran tidak dapat dibatalkan karena pesanan sudah diambil.']);
        }

        $order->update([
            'order_pay' => 0,
            'order_change' => 0,
        ]);

        return redirect()->back()->with('success', 'Status pembayaran lunas berhasil dibatalkan.');
    }
}
