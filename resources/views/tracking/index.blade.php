@extends('layouts.app')

@section('title', 'Tracking Laundry - LaundrySync')

@section('content')
<div class="mb-6 flex justify-between items-end">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-text-main)] tracking-tight">Tracking Laundry</h1>
        <p class="text-[var(--color-text-muted)] mt-1 text-sm">{{ $diterima->total() + $selesai->total() }} order aktif sedang dalam proses pengerjaan</p>
    </div>
    
    <div class="flex items-center gap-3">
        <form action="{{ route('tracking.index') }}" method="GET" class="relative">
            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                <i data-lucide="search" class="w-4 h-4 text-slate-400"></i>
            </div>
            <input type="text" name="search" value="{{ request('search') }}" class="form-input pl-10 py-2 w-64 text-sm" placeholder="Cari nama pelanggan atau order...">
            @if(request('search'))
                <a href="{{ route('tracking.index') }}" class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-red-500">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </a>
            @endif
        </form>
        <a href="{{ route('archive.index') }}" class="btn-secondary py-2 px-4 text-sm font-semibold flex items-center gap-2">
            <i data-lucide="history" class="w-4 h-4"></i> Riwayat Status
        </a>
    </div>
</div>

<div class="grid grid-cols-2 gap-6 items-start">
    
    <!-- KOLOM: DITERIMA -->
    <div class="bg-emerald-50/30 rounded-2xl p-4 border border-emerald-100 min-h-[500px]">
        <div class="flex justify-between items-center mb-4 px-2">
            <h2 class="text-sm font-bold text-emerald-600 uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="inbox" class="w-4 h-4"></i> Diterima
            </h2>
            <span class="bg-emerald-100 text-emerald-600 text-xs font-bold px-2 py-0.5 rounded-full">{{ $diterima->total() }}</span>
        </div>
        
        <div class="space-y-4">
            @forelse($diterima as $order)
                @php
                    $isBayarAkhir = $order->order_pay == 0;
                    $belumDitimbang = str_contains($order->note, '[BELUM_DITIMBANG]');
                @endphp
                <div class="bg-[var(--color-bg-light)] rounded-xl p-5 border border-emerald-100 shadow-sm hover:shadow-md transition-all">
                    <div class="flex justify-between items-start mb-3">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-600 border border-emerald-100">
                            {{ $order->order_code }}
                        </span>
                        <span class="text-xs font-medium text-slate-400 flex items-center gap-1">
                            <i data-lucide="clock" class="w-3 h-3"></i> {{ \Carbon\Carbon::parse($order->created_at)->format('j M') }}
                        </span>
                    </div>
                    
                    <div class="mb-4">
                        <div class="flex items-center gap-2 mb-1">
                            <div class="w-6 h-6 rounded-md bg-[var(--color-primary)] text-white flex items-center justify-center shrink-0">
                                <span class="text-xs font-bold">{{ substr($order->customer?->customer_name ?? '?', 0, 1) }}</span>
                            </div>
                            <h3 class="font-bold text-[var(--color-text-main)]">{{ $order->customer?->customer_name ?? 'Pelanggan Tidak Diketahui' }}</h3>
                        </div>
                        
                        <div class="flex justify-between items-center text-xs pl-8">
                            <span class="text-[var(--color-text-muted)] font-medium">
                                {{ collect($order->details)->map(function($d) { return $d->service?->service_name ?? "Layanan Tidak Diketahui"; })->join(', ') }}
                            </span>
                            @if($isBayarAkhir && $belumDitimbang)
                                <span class="text-slate-400 italic">belum ditimbang</span>
                            @endif
                        </div>
                    </div>
                    
                    <div class="flex gap-2">
                        <!-- Tombol Hapus (Kembali/Batal) -->
                        <form action="{{ route('transaction.destroy', $order->id) }}" method="POST" class="flex-none" onsubmit="return confirm('Hapus/Batalkan pesanan ini secara permanen karena kesalahan input?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2.5 h-full border border-red-200 bg-red-50 hover:bg-red-100 text-red-500 hover:text-red-600 rounded-lg transition-colors flex items-center justify-center" title="Batalkan Pesanan">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>

                        @if($isBayarAkhir && $belumDitimbang)
                            <a href="{{ route('tracking.weighing.edit', $order->id) }}" class="flex-grow py-2.5 bg-[var(--color-primary)] hover:bg-emerald-600 text-white font-bold rounded-lg text-sm transition-colors shadow-sm flex justify-center items-center gap-2">
                                <i data-lucide="scale" class="w-4 h-4"></i> Penimbangan <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </a>
                        @else
                            <!-- Tombol Timbang Ulang -->
                            <a href="{{ route('tracking.weighing.edit', $order->id) }}" class="flex-none p-2.5 border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-600 hover:text-blue-700 rounded-lg transition-colors flex items-center justify-center" title="Kembali ke Proses Penimbangan">
                                <i data-lucide="scale" class="w-4 h-4"></i>
                            </a>
                            
                            <!-- Action to move to Selesai -->
                            <form action="{{ route('tracking.update-status', $order->id) }}" method="POST" class="flex-grow">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="1">
                                <button type="submit" class="w-full py-2.5 bg-[var(--color-bg-muted)] hover:bg-emerald-50 text-[var(--color-text-muted)] hover:text-emerald-600 border border-[var(--color-border)] hover:border-emerald-200 font-bold rounded-lg text-sm transition-all flex justify-center items-center gap-2">
                                    <i data-lucide="check-circle-2" class="w-4 h-4"></i> Tandai Selesai <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-10 px-4 text-slate-400 text-sm">
                    <i data-lucide="inbox" class="w-8 h-8 mx-auto mb-2 opacity-20"></i>
                    Belum ada antrian masuk
                </div>
            @endforelse
        </div>
        
        <!-- Pagination Links Diterima -->
        <div class="mt-4 pt-4 border-t border-emerald-100">
            {{ $diterima->links() }}
        </div>
    </div>
    
    <!-- KOLOM: SELESAI / READY -->
    <div class="bg-emerald-50/30 rounded-2xl p-4 border border-emerald-100 min-h-[500px]">
        <div class="flex justify-between items-center mb-4 px-2">
            <h2 class="text-sm font-bold text-emerald-600 uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="star" class="w-4 h-4"></i> Selesai / Ready
            </h2>
            <span class="bg-emerald-100 text-emerald-600 text-xs font-bold px-2 py-0.5 rounded-full">{{ $selesai->total() }}</span>
        </div>
        
        <div class="space-y-4">
            @forelse($selesai as $order)
                @php
                    $isLunas = $order->order_pay >= $order->total;
                @endphp
                <div class="bg-[var(--color-bg-light)] rounded-xl p-5 border border-emerald-200 shadow-sm hover:shadow-md transition-all">
                    <div class="flex justify-between items-start mb-3">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-600 border border-emerald-100">
                            {{ $order->order_code }}
                        </span>
                        <span class="text-xs font-medium text-slate-400 flex items-center gap-1">
                            <i data-lucide="clock" class="w-3 h-3"></i> {{ \Carbon\Carbon::parse($order->created_at)->format('j M') }}
                        </span>
                    </div>
                    
                    <div class="mb-4">
                        <div class="flex items-center gap-2 mb-1">
                            <div class="w-6 h-6 rounded-md bg-[var(--color-primary)] text-white flex items-center justify-center shrink-0">
                                <span class="text-xs font-bold">{{ substr($order->customer?->customer_name ?? '?', 0, 1) }}</span>
                            </div>
                            <h3 class="font-bold text-[var(--color-text-main)]">{{ $order->customer?->customer_name ?? 'Pelanggan Tidak Diketahui' }}</h3>
                        </div>
                        
                        <div class="pl-8 space-y-1">
                            @foreach($order->details as $detail)
                            <div class="flex justify-between text-xs text-[var(--color-text-muted)]">
                                <span class="font-medium text-[var(--color-text-main)]">{{ $detail->service?->service_name ?? "Layanan Tidak Diketahui" }}</span>
                                <span class="font-bold text-[var(--color-primary)]">{{ $detail->qty }} kg</span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    
                    <div class="bg-green-50 text-green-700 rounded-lg p-3 flex justify-between items-center mb-4 border border-green-100">
                        <span class="text-xs font-medium">Total</span>
                        <span class="font-bold text-base">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                    </div>
                    
                    @if(!$isLunas)
                        <div class="bg-red-50 text-red-500 text-xs font-bold px-3 py-2 rounded-lg border border-red-100 mb-3 flex items-center gap-1.5">
                            <i data-lucide="alert-circle" class="w-4 h-4"></i> Belum Lunas
                        </div>
                    @else
                        <div class="bg-green-50 text-green-600 text-xs font-bold px-3 py-2 rounded-lg border border-green-100 mb-3 flex items-center gap-1.5">
                            <i data-lucide="check-circle-2" class="w-4 h-4"></i> LUNAS
                        </div>
                    @endif
                    
                    <div class="flex gap-2">
                        <!-- Tombol Reset ke Diterima (Proses Cuci) -->
                        <form action="{{ route('tracking.update-status', $order->id) }}" method="POST" class="flex-none" onsubmit="return confirm('Kembalikan pesanan ini ke tahap Proses Cuci?')">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="0">
                            <button type="submit" class="p-2.5 h-full border border-orange-200 bg-orange-50 hover:bg-orange-100 text-orange-500 hover:text-orange-600 rounded-lg transition-colors flex items-center justify-center" title="Kembali ke Proses Cuci">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            </button>
                        </form>

                        @if(!$isLunas)
                            <a href="{{ route('tracking.payment.edit', $order->id) }}" class="flex-grow py-2.5 bg-[var(--color-primary)] hover:bg-emerald-600 text-white font-bold rounded-lg text-sm transition-colors shadow-sm flex justify-center items-center gap-2">
                                <i data-lucide="wallet" class="w-4 h-4"></i> Bayar <i data-lucide="chevron-right" class="w-4 h-4"></i>
                            </a>
                        @else
                            <form action="{{ route('tracking.payment.cancel', $order->id) }}" method="POST" class="flex-none" onsubmit="return confirm('Batalkan status pembayaran lunas untuk pesanan ini?')">
                                @csrf
                                <button type="submit" class="p-2.5 h-full border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-500 hover:text-rose-600 rounded-lg transition-colors flex items-center justify-center" title="Batalkan Pembayaran Lunas">
                                    <i data-lucide="x-circle" class="w-4 h-4"></i>
                                </button>
                            </form>
                            <a href="{{ route('tracking.payment.print', $order->id) }}" target="_blank" class="flex-1 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg text-sm transition-colors flex justify-center items-center gap-2 shadow-sm">
                                <i data-lucide="printer" class="w-4 h-4"></i> Cetak Invoice
                            </a>
                        @endif
                        
                            <form action="{{ route('tracking.update-status', $order->id) }}" method="POST" class="flex-1">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="3">
                                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-lg text-sm transition-colors flex justify-center items-center gap-2 shadow-sm">
                                    <i data-lucide="package-check" class="w-4 h-4"></i> Pengambilan <i data-lucide="chevron-right" class="w-4 h-4"></i>
                                </button>
                            </form>
                    </div>
                </div>
            @empty
                <div class="text-center py-10 px-4 text-emerald-600/40 text-sm">
                    <i data-lucide="star" class="w-8 h-8 mx-auto mb-2 opacity-50"></i>
                    Belum ada laundry selesai
                </div>
            @endforelse
        </div>
        
        <!-- Pagination Links Selesai -->
        <div class="mt-4 pt-4 border-t border-emerald-100">
            {{ $selesai->links() }}
        </div>
    </div>
</div>



@push('scripts')
<script>

</script>
@endpush
@endsection
