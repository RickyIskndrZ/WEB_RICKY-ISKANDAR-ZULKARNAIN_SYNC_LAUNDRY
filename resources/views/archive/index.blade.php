@extends('layouts.app')

@section('title', 'Arsip Keamanan - LaundrySync')

@section('content')
<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
    <div>
        <h1 class="text-3xl font-bold text-[var(--color-text-main)] tracking-tight">Arsip Keamanan</h1>
        <p class="text-[var(--color-text-muted)] mt-2 text-base">Log histori permanen transaksi pakaian yang sudah diambil oleh pelanggan.</p>
    </div>
    
    <div class="flex items-center gap-3">
        <form action="{{ route('archive.resetAll') }}" method="POST" onsubmit="return confirm('PERINGATAN: Anda akan menghapus SELURUH data arsip keamanan secara permanen. Tindakan ini tidak dapat dibatalkan. Lanjutkan?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="px-5 py-2.5 text-base font-medium text-red-600 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 transition-colors flex items-center gap-2">
                <i data-lucide="trash-2" class="w-5 h-5"></i>
                Kosongkan Arsip
            </button>
        </form>
        
        <button class="px-5 py-2.5 text-base font-medium text-white bg-[var(--color-primary)] rounded-lg hover:bg-[var(--color-primary-hover)] shadow-[0_4px_14px_0_rgba(16,185,129,0.39)] transition-colors flex items-center gap-2">
            <i data-lucide="download" class="w-5 h-5"></i>
            Unduh CSV
        </button>
    </div>
</div>

<div class="card p-0 overflow-hidden shadow-sm border border-[var(--color-border)]">
    <!-- Toolbar -->
    <form action="{{ route('archive.index') }}" method="GET" class="p-6 border-b border-[var(--color-border)] flex flex-col sm:flex-row gap-4">
        <div class="relative w-full sm:w-96 flex-grow">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <i data-lucide="search" class="w-5 h-5 text-slate-400"></i>
            </div>
            <input type="text" name="search" value="{{ request('search') }}" class="w-full pl-12 pr-4 py-3 border border-[var(--color-border)] rounded-lg text-base focus:outline-none focus:border-[var(--color-primary)] focus:ring-1 focus:ring-[var(--color-primary)] bg-[var(--color-bg-muted)]" placeholder="Cari kode order, pelanggan, atau petugas...">
        </div>
        
        <div class="w-full sm:w-64">
            <input type="date" name="date" value="{{ request('date') }}" class="w-full px-4 py-3 border border-[var(--color-border)] rounded-lg text-base focus:outline-none focus:border-[var(--color-primary)] bg-[var(--color-bg-light)] text-[var(--color-text-muted)]" onchange="this.form.submit()">
        </div>

        <div class="w-full sm:w-64">
            <select name="payment_status" class="w-full px-4 py-3 border border-[var(--color-border)] rounded-lg text-base focus:outline-none focus:border-[var(--color-primary)] bg-[var(--color-bg-light)] text-[var(--color-text-muted)]" onchange="this.form.submit()">
                <option value="">Semua Status Bayar</option>
                <option value="lunas" {{ request('payment_status') == 'lunas' ? 'selected' : '' }}>Lunas</option>
                <option value="kurang" {{ request('payment_status') == 'kurang' ? 'selected' : '' }}>Kurang Bayar</option>
            </select>
        </div>
        
        <div class="flex items-center w-full sm:w-auto">
            <button type="button" onclick="window.location.href='{{ route('archive.index') }}'" class="w-full sm:w-auto px-4 py-3 {{ request('search') || request('date') || request('payment_status') ? 'text-rose-500 bg-rose-50 border-rose-200 hover:bg-rose-100' : 'text-[var(--color-text-muted)] bg-[var(--color-bg-muted)] border-[var(--color-border)] hover:bg-slate-100' }} border rounded-lg transition-colors flex items-center justify-center gap-2" title="Reset Filter">
                <i data-lucide="filter-x" class="w-5 h-5"></i>
                <span class="hidden xl:inline">Reset Filter</span>
            </button>
        </div>
        <noscript>
            <button type="submit" class="hidden"></button>
        </noscript>
    </form>

    <!-- Table -->
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse min-w-[1000px]">
            <thead>
                <tr class="text-xs sm:text-sm font-bold text-slate-400 uppercase tracking-wider border-b border-[var(--color-border)] bg-[var(--color-bg-light)]">
                    <th class="py-5 px-6">DETAIL ORDER</th>
                    <th class="py-5 px-6">TANGGAL MASUK</th>
                    <th class="py-5 px-6">PETUGAS (PIC)</th>
                    <th class="py-5 px-6">TANGGAL PENGAMBILAN</th>
                    <th class="py-5 px-6">CATATAN</th>
                    <th class="py-5 px-6 text-center">AKSI</th>
                </tr>
            </thead>
            <tbody class="text-base divide-y divide-slate-100">
                @forelse($archives as $order)
                <tr class="hover:bg-[var(--color-bg-muted)]/50 transition-colors group">
                    <td class="py-5 px-6">
                        <div class="flex items-center gap-3">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[var(--color-secondary)] text-[var(--color-primary)] border border-emerald-100">
                                        {{ $order->order_code }}
                                    </span>
                                    <span class="font-bold text-[var(--color-text-main)] text-sm">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex items-center gap-1.5 text-sm text-[var(--color-text-muted)]">
                                    <i data-lucide="user" class="w-4 h-4"></i>
                                    <span>{{ $order->customer?->customer_name ?? 'Pelanggan Tidak Diketahui' }}</span>
                                </div>
                            </div>
                        </div>
                    </td>
                    
                    <td class="py-5 px-6 text-[var(--color-text-muted)] text-sm">
                        <p class="font-semibold">{{ \Carbon\Carbon::parse($order->order_date)->format('j/n/Y') }}</p>
                        <p class="text-slate-400 text-xs">{{ \Carbon\Carbon::parse($order->order_date)->format('H:i:s') }}</p>
                    </td>
                    
                    <td class="py-5 px-6">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded bg-blue-600 flex items-center justify-center text-white text-[10px] font-bold">
                                S
                            </div>
                            <span class="font-medium text-sm text-[var(--color-text-main)]">Sistem</span>
                        </div>
                    </td>
                    
                    <td class="py-5 px-6 text-[var(--color-text-muted)] text-sm">
                        @if($order->pickup?->pickup_date)
                            <p class="font-semibold">{{ \Carbon\Carbon::parse($order->pickup->pickup_date)->format('j/n/Y') }}</p>
                            <p class="text-slate-400 text-xs">{{ \Carbon\Carbon::parse($order->pickup->pickup_date)->format('H:i:s') }}</p>
                        @else
                            <p class="text-slate-400">—</p>
                        @endif
                    </td>

                    <td class="py-5 px-6 text-[var(--color-text-muted)] text-sm">
                        {{ $order->pickup->notes ?? '—' }}
                    </td>
                    
                    <td class="py-5 px-6 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <form action="{{ route('archive.cancel', $order->id) }}" method="POST" onsubmit="return confirm('Batalkan status diambil untuk transaksi ini?')">
                                @csrf
                                <button type="submit" class="p-2 text-orange-400 hover:text-orange-600 hover:bg-orange-50 rounded-lg transition-colors" title="Batalkan Pengambilan">
                                    <i data-lucide="rotate-ccw" class="w-5 h-5"></i>
                                </button>
                            </form>
                            <form action="{{ route('archive.destroy', $order->id) }}" method="POST" onsubmit="return confirm('Hapus permanen transaksi ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-2 text-red-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus Permanen">
                                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-12 text-center text-slate-400">
                        <div class="flex flex-col items-center justify-center">
                            <i data-lucide="archive-x" class="w-10 h-10 mb-3 text-slate-200"></i>
                            <p>Belum ada histori arsip keamanan.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <div class="p-4 border-t border-[var(--color-border)]">
        {{ $archives->links() }}
    </div>
</div>
@endsection
