@extends('layouts.app')

@section('title', 'Transaksi Masuk - LaundrySync')

@section('content')
<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
    <div>
        <h1 class="text-3xl font-bold text-[var(--color-text-main)] tracking-tight">Transaksi Masuk</h1>
        <p class="text-[var(--color-text-muted)] mt-2 text-base">Riwayat semua order laundry</p>
    </div>
    
    <div class="flex items-center gap-3">
        <!-- <button class="px-5 py-2.5 text-base font-medium text-red-500 border border-red-200 rounded-lg hover:bg-red-50 transition-colors flex items-center gap-2">
            <i data-lucide="rotate-ccw" class="w-5 h-5"></i>
            Reset Semua
        </button> -->
        <a href="{{ route('transaction.create') }}" class="px-5 py-2.5 text-base font-medium text-white bg-[var(--color-primary)] rounded-lg hover:bg-[var(--color-primary-hover)] shadow-[0_4px_14px_0_rgba(0,98,255,0.39)] transition-colors flex items-center gap-2">
            <i data-lucide="plus" class="w-5 h-5"></i>
            Terima Laundry
        </a>
    </div>
</div>

<div class="card p-0 overflow-hidden shadow-sm border border-[var(--color-border)]">
    <!-- Toolbar -->
    <form action="{{ route('transaction.index') }}" method="GET" class="p-6 border-b border-[var(--color-border)] flex flex-col sm:flex-row gap-4">
        <div class="relative w-full sm:w-96">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <i data-lucide="search" class="w-5 h-5 text-slate-400"></i>
            </div>
            <input type="text" name="search" value="{{ request('search') }}" class="w-full pl-12 pr-4 py-3 border border-[var(--color-border)] rounded-lg text-base focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] bg-[var(--color-bg-muted)]" placeholder="Cari kode order atau pelanggan..." onchange="this.form.submit()">
        </div>
        
        <div class="w-full sm:w-64">
            <select name="status" class="w-full px-4 py-3 border border-[var(--color-border)] rounded-lg text-base focus:outline-none focus:border-[var(--color-primary)] bg-[var(--color-bg-light)] text-[var(--color-text-muted)]" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>Diterima (Sedang Dicuci)</option>
                <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>Selesai Cuci</option>
                <option value="3" {{ request('status') === '3' ? 'selected' : '' }}>Siap Diambil (Pengambilan)</option>
                <option value="2" {{ request('status') === '2' ? 'selected' : '' }}>Sudah Diambil (Arsip)</option>
            </select>
        </div>
        <noscript><button type="submit" class="hidden"></button></noscript>
    </form>

    <!-- Table -->
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse min-w-[800px]">
            <thead>
                <tr class="text-xs sm:text-sm font-bold text-slate-400 uppercase tracking-wider border-b border-[var(--color-border)] bg-[var(--color-bg-light)]">
                    <th class="py-5 px-6 w-16 text-center">#</th>
                    <th class="py-5 px-6">KODE ORDER</th>
                    <th class="py-5 px-6">PELANGGAN</th>
                    <th class="py-5 px-6">LAYANAN</th>
                    <th class="py-5 px-6">TOTAL</th>
                    <th class="py-5 px-6">TGL MASUK</th>
                    <th class="py-5 px-6">EST. SELESAI</th>
                    <th class="py-5 px-6 text-center">STATUS</th>
                    <th class="py-5 px-6 text-center">AKSI</th>
                </tr>
            </thead>
            <tbody class="text-base divide-y divide-slate-100">
                @forelse($orders as $index => $order)
                <tr class="hover:bg-[var(--color-bg-muted)]/50 transition-colors group">
                    <td class="py-5 px-6 text-center text-slate-400">{{ $orders->firstItem() + $index }}</td>
                    
                    <td class="py-5 px-6">
                        <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold bg-[var(--color-secondary)] text-[var(--color-primary)] border border-emerald-100 mb-2">
                            {{ $order->order_code }}
                        </span>
                        <div>
                            @if(strpos($order->note, '[BELUM_DITIMBANG]') !== false)
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-600 bg-amber-50 px-2 py-1 rounded border border-amber-200 uppercase tracking-wider">
                                    <i data-lucide="scale" class="w-3 h-3"></i> Bayar Akhir
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded border border-blue-200 uppercase tracking-wider">
                                    <i data-lucide="wallet" class="w-3 h-3"></i> Bayar Awal
                                </span>
                            @endif
                        </div>
                    </td>
                    
                    <td class="py-5 px-6">
                        <p class="font-semibold text-[var(--color-text-main)] text-base">{{ $order->customer?->customer_name ?? 'Pelanggan Tidak Diketahui' }}</p>
                        <p class="text-sm text-slate-400 mt-1">{{ $order->customer?->phone ?? '-' }}</p>
                    </td>
                    
                    <td class="py-5 px-6 text-[var(--color-text-muted)] text-sm">
                        {{ collect($order->details)->map(function($d) { return $d->service?->service_name ?? "Layanan Tidak Diketahui"; })->join(', ') }}
                    </td>
                    
                    <td class="py-5 px-6 font-bold text-[var(--color-text-main)] text-lg">
                        Rp {{ number_format($order->total, 0, ',', '.') }}
                    </td>
                    
                    <td class="py-5 px-6 text-[var(--color-text-muted)] text-sm">
                        {{ \Carbon\Carbon::parse($order->order_date)->format('j/n/Y') }}
                    </td>
                    
                    <td class="py-5 px-6 text-[var(--color-text-muted)] text-sm">
                        {{ $order->order_end_date ? \Carbon\Carbon::parse($order->order_end_date)->format('j/n/Y') : '—' }}
                    </td>
                    
                    <td class="py-5 px-6 text-center">
                        @if($order->order_status == 0)
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold bg-[var(--color-secondary)] text-[var(--color-primary)]">
                                Diterima
                            </span>
                        @elseif($order->order_status == 1)
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-500">
                                Selesai
                            </span>
                        @elseif($order->order_status == 3)
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold bg-blue-50 text-blue-500">
                                Siap Diambil
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold bg-green-50 text-green-500">
                                Diambil
                            </span>
                        @endif
                    </td>
                    
                    <td class="py-5 px-6 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <!-- Tombol Edit -->
                            <a href="{{ route('transaction.edit', $order->id) }}" class="p-2 text-blue-500 hover:text-blue-700 hover:bg-blue-50 rounded-lg transition-colors" title="Edit Transaksi">
                                <i data-lucide="edit" class="w-5 h-5"></i>
                            </a>
                            <!-- Tombol Hapus -->
                            <form action="{{ route('transaction.destroy', $order->id) }}" method="POST" onsubmit="return confirm('Hapus transaksi ini?')" class="inline-block">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-2 text-red-500 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors" title="Hapus Transaksi">
                                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="py-12 text-center text-slate-400">
                        <div class="flex flex-col items-center justify-center">
                            <i data-lucide="inbox" class="w-10 h-10 mb-3 text-slate-200"></i>
                            <p>Belum ada transaksi masuk.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <div class="p-4 border-t border-[var(--color-border)]">
        {{ $orders->links() }}
    </div>
</div>
@endsection
