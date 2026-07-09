@extends('layouts.app')

@section('title', 'Daftar Pengambilan - LaundrySync')

@section('content')
<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-text-main)] tracking-tight">Pengambilan Laundry</h1>
        <p class="text-[var(--color-text-muted)] mt-1 text-sm">Daftar cucian yang belum diambil oleh pelanggan.</p>
    </div>
    <div class="w-full md:w-auto">
        <form action="{{ route('pickup.index') }}" method="GET" class="flex items-center gap-2">
            <div class="relative w-full md:w-72">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i data-lucide="search" class="w-4 h-4 text-[var(--color-text-muted)]"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Kode Order / Pelanggan..." class="w-full pl-9 pr-4 py-2 bg-[var(--color-bg-light)] border border-[var(--color-border)] rounded-lg text-sm focus:ring-2 focus:ring-[var(--color-primary)] focus:border-[var(--color-primary)] text-[var(--color-text-main)] transition-all">
            </div>
            <button type="submit" class="btn-primary py-2 px-4 text-sm rounded-lg whitespace-nowrap hidden md:inline-flex">Cari</button>
            @if(request('search'))
                <a href="{{ route('pickup.index') }}" class="p-2 border border-red-200 bg-red-50 rounded-lg text-red-500 hover:text-red-700 transition-colors" title="Reset Pencarian">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </a>
            @endif
        </form>
    </div>
</div>

@if(session('success'))
<div class="bg-emerald-50 text-emerald-600 p-4 rounded-lg text-sm mb-6 flex gap-3 items-start border border-emerald-100">
    <i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>
    <span>{{ session('success') }}</span>
</div>
@endif

@if($errors->any())
<div class="bg-red-50 text-red-500 p-4 rounded-lg text-sm mb-6 flex gap-3 items-start border border-red-100">
    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
    <span>{{ $errors->first() }}</span>
</div>
@endif

<div class="card overflow-hidden p-0">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[var(--color-bg-muted)] border-b border-[var(--color-border)] text-sm text-[var(--color-text-muted)]">
                    <th class="py-3 px-6 font-medium">Kode Order</th>
                    <th class="py-3 px-6 font-medium">Pelanggan</th>
                    <th class="py-3 px-6 font-medium">Tgl Masuk</th>
                    <th class="py-3 px-6 font-medium">Status Pembayaran</th>
                    <th class="py-3 px-6 font-medium text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-sm">
                @forelse($orders as $order)
                <tr class="border-b border-slate-50 last:border-0 hover:bg-[var(--color-bg-muted)]/50 transition-colors">
                    <td class="py-4 px-6 font-medium text-[var(--color-text-main)]">{{ $order->order_code }}</td>
                    <td class="py-4 px-6">
                        <p class="font-medium text-[var(--color-text-main)]">{{ $order->customer->customer_name }}</p>
                        <p class="text-xs text-[var(--color-text-muted)]">{{ $order->customer->phone }}</p>
                    </td>
                    <td class="py-4 px-6">{{ \Carbon\Carbon::parse($order->order_date)->format('d M Y, H:i') }}</td>
                    <td class="py-4 px-6">
                        @if($order->order_pay >= $order->total)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-600 border border-emerald-100/50">Lunas</span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 text-red-600 border border-red-100/50">Belum Lunas</span>
                        @endif
                    </td>
                    <td class="py-4 px-6 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <!-- Tombol Reset (Kembalikan ke antrean cuci) -->
                            <form action="{{ route('tracking.update-status', $order->id) }}" method="POST" class="inline" onsubmit="return confirm('Kembalikan status cucian ke Sedang Diproses?')">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="0">
                                <button type="submit" class="p-1.5 text-orange-400 hover:text-orange-600 hover:bg-orange-50 rounded-lg transition-colors" title="Kembalikan ke Proses Cuci">
                                    <i data-lucide="rotate-ccw" class="w-5 h-5"></i>
                                </button>
                            </form>
                            
                            <!-- Tombol Hapus (Soft Delete transaksi) -->
                            <form action="{{ route('transaction.destroy', $order->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus/Batalkan pesanan ini secara permanen?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 text-red-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus Transaksi">
                                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                                </button>
                            </form>

                            <!-- Tombol Proses sesuai Status Pembayaran -->
                            @if($order->order_pay >= $order->total)
                                <a href="{{ route('pickup.create', $order->id) }}" class="btn-primary text-xs py-1.5 px-3 whitespace-nowrap flex items-center gap-1">
                                    Proses <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                                </a>
                            @else
                                <a href="{{ route('tracking.payment.edit', ['id' => $order->id, 'source' => 'pickup']) }}" class="inline-flex items-center gap-1 bg-yellow-500 hover:bg-yellow-600 text-white text-xs font-bold py-1.5 px-3 rounded-lg transition-colors whitespace-nowrap">
                                    <i data-lucide="wallet" class="w-3.5 h-3.5"></i> Bayar
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="py-8 text-center text-[var(--color-text-muted)]">
                        <i data-lucide="check-circle" class="w-12 h-12 mx-auto text-slate-300 mb-3"></i>
                        <p>Tidak ada cucian yang menunggu untuk diambil.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <!-- Pagination Links -->
    <div class="p-4 border-t border-[var(--color-border)]">
        {{ $orders->links() }}
    </div>
</div>
@endsection
