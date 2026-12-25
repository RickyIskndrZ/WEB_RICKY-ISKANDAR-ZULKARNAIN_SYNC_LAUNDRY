@extends('layouts.app')

@section('title', 'Proses Pengambilan - LaundrySync')

@section('content')
<div class="mb-6 flex justify-between items-end">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-text-main)] tracking-tight">Proses Pengambilan</h1>
        <p class="text-[var(--color-text-muted)] mt-1 text-sm">Verifikasi pesanan dan catat waktu pengambilan.</p>
    </div>
    <a href="{{ route('pickup.index') }}" class="btn-secondary">
        <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i> Kembali
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="card">
            <h2 class="text-lg font-semibold border-b border-[var(--color-border)] pb-4 mb-4">Detail Nota: {{ $order->order_code }}</h2>
            
            <div class="grid grid-cols-2 gap-4 mb-6 text-sm">
                <div>
                    <p class="text-[var(--color-text-muted)] mb-1">Pelanggan</p>
                    <p class="font-medium text-[var(--color-text-main)]">{{ $order->customer?->customer_name ?? 'Pelanggan Tidak Diketahui' }}</p>
                    <p class="text-[var(--color-text-muted)]">{{ $order->customer?->phone ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-[var(--color-text-muted)] mb-1">Waktu Masuk</p>
                    <p class="font-medium text-[var(--color-text-main)]">{{ \Carbon\Carbon::parse($order->order_date)->format('d M Y, H:i') }}</p>
                </div>
            </div>

            <h3 class="font-medium text-[var(--color-text-main)] mb-3">Rincian Layanan</h3>
            <table class="w-full text-left text-sm mb-4">
                <thead class="bg-[var(--color-bg-muted)] text-[var(--color-text-muted)]">
                    <tr>
                        <th class="py-2 px-3 font-medium rounded-l-lg">Layanan</th>
                        <th class="py-2 px-3 font-medium">Qty/Berat</th>
                        <th class="py-2 px-3 font-medium text-right rounded-r-lg">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->details as $item)
                    <tr class="border-b border-slate-50 last:border-0">
                        <td class="py-3 px-3">{{ $item->service?->service_name ?? "Layanan Tidak Diketahui" }}</td>
                        <td class="py-3 px-3">{{ $item->qty }}</td>
                        <td class="py-3 px-3 text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            
            <div class="flex justify-end pt-4 border-t border-[var(--color-border)]">
                <div class="text-right">
                    <p class="text-[var(--color-text-muted)] mb-1">Total Tagihan</p>
                    <p class="text-xl font-bold text-[var(--color-primary)]">Rp {{ number_format($order->total, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
    </div>

    <div>
        <div class="card sticky top-24">
            <form action="{{ route('pickup.store', $order->id) }}" method="POST" class="space-y-5">
                @csrf
                
                <div>
                    <label class="form-label">Tanggal Pengambilan</label>
                    <input type="text" class="form-input bg-slate-100 text-[var(--color-text-muted)]" readonly value="{{ now()->format('d F Y, H:i') }}">
                </div>
                
                <div>
                    <label class="form-label">Catatan Pengambilan (Opsional)</label>
                    <textarea name="notes" rows="3" class="form-input" placeholder="Kondisi barang saat diambil, diserahkan ke siapa, dll..."></textarea>
                </div>
                
                <div class="pt-4">
                    <button type="submit" class="btn-primary w-full py-3 text-base justify-center shadow-[0_4px_14px_0_rgba(16,185,129,0.39)]">
                        Konfirmasi Diambil
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
