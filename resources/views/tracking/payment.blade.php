@extends('layouts.app')

@php
    $backUrl = route('tracking.index');
    if (isset($source)) {
        if ($source === 'pos') $backUrl = route('transaction.create');
        elseif ($source === 'pickup') $backUrl = route('pickup.index');
    }
@endphp
@section('title', 'Invoice - ' . $order->order_code)

@php
    $isLunas = $order->order_pay >= $order->total;
    // Menentukan nama operator yang sedang aktif
    $operatorName = auth()->check() ? auth()->user()->name : 'System';
@endphp

@section('content')
<!-- ======================================================================= -->
<!-- BAGIAN TOMBOL NAVIGASI (HANYA TAMPIL DI LAYAR, HILANG SAAT DICETAK) -->
<!-- ======================================================================= -->
<!-- Perhatikan kelas Tailwind "print:hidden". 
     Kelas sakti ini bertugas menyembunyikan elemen ini HANYA JIKA halaman ini dicetak ke Printer. 
     Sehingga hasil cetak invoice terlihat bersih tanpa ada gambar tombol "Kembali" atau "Cetak". -->
<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4 print:hidden">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-text-main)] tracking-tight flex items-center gap-2">
            <i data-lucide="receipt" class="w-6 h-6 text-[var(--color-primary)]"></i> Invoice Pembayaran
        </h1>
        <p class="text-[var(--color-text-muted)] mt-1 text-sm">Sistem Point of Sale (POS) & Billing</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ $backUrl }}" class="btn-secondary py-2 px-4 text-sm font-semibold flex items-center gap-2 transition-all hover:bg-slate-200">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali
        </a>
        <a href="{{ route('tracking.payment.print', $order->id) }}" target="_blank" class="py-2 px-4 text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-all shadow-sm flex items-center gap-2">
            <i data-lucide="printer" class="w-4 h-4"></i> Cetak Dokumen / PDF
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start print:block">
    <!-- INVOICE DOCUMENT (Left side on desktop, Full width on print) -->
    <div class="lg:col-span-8 bg-[var(--color-bg-light)] rounded-3xl border border-[var(--color-border)] shadow-sm overflow-hidden print:col-span-12 print:shadow-none print:border-none print:rounded-none">
        
        <!-- INVOICE HEADER -->
        <div class="p-8 md:p-10 border-b border-[var(--color-border)] print:border-b-2 print:border-slate-800">
            <div class="flex flex-col md:flex-row justify-between items-start gap-6 print:flex-row">
                <!-- Company Logo & Info -->
                <div class="flex items-start gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-[var(--color-primary)] flex items-center justify-center text-white font-black text-2xl shadow-lg shadow-emerald-500/20 print:shadow-none print:border print:border-emerald-500">
                        L
                    </div>
                    <div>
                        <h2 class="text-2xl font-black text-[var(--color-text-main)] tracking-tight">Laundry<span class="text-[var(--color-primary)]">Sync</span></h2>
                        <p class="text-[var(--color-text-muted)] text-sm mt-1">Sistem Manajemen Laundry Profesional</p>
                        <p class="text-[var(--color-text-muted)] text-sm mt-1 flex items-center gap-1"><i data-lucide="map-pin" class="w-3 h-3"></i> Pusat Layanan LaundrySync</p>
                    </div>
                </div>
                
                <!-- Invoice Meta -->
                <div class="text-left md:text-right print:text-right">
                    <h1 class="text-4xl font-black text-slate-200 uppercase tracking-widest print:text-[var(--color-text-main)] mb-2">Invoice</h1>
                    <p class="text-sm text-[var(--color-text-muted)] mb-1">No. Order: <span class="font-bold text-[var(--color-text-main)]">{{ $order->order_code }}</span></p>
                    <p class="text-sm text-[var(--color-text-muted)] mb-1">Tanggal: <span class="font-medium text-[var(--color-text-main)]">{{ \Carbon\Carbon::parse($order->created_at)->format('d M Y, H:i') }}</span></p>
                    <p class="text-sm text-[var(--color-text-muted)]">Operator: <span class="font-medium text-[var(--color-text-main)]">{{ $operatorName }}</span></p>
                </div>
            </div>
        </div>

        <!-- CUSTOMER & STATUS INFO -->
        <div class="px-8 md:px-10 py-8 bg-[var(--color-bg-muted)]/50 flex flex-col md:flex-row justify-between gap-6 print:bg-transparent print:flex-row print:py-4 print:border-b print:border-[var(--color-border)]">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Ditagihkan Kepada:</p>
                <h3 class="text-lg font-bold text-[var(--color-text-main)]">{{ $order->customer?->customer_name ?? 'Pelanggan Tidak Diketahui' }}</h3>
                <p class="text-sm text-[var(--color-text-muted)] mt-1 flex items-center gap-2">
                    <i data-lucide="phone" class="w-4 h-4 text-slate-400"></i> {{ $order->customer?->phone ?? '-' }}
                </p>
                <p class="text-sm text-[var(--color-text-muted)] mt-1 flex items-start gap-2 max-w-xs">
                    <i data-lucide="map-pin" class="w-4 h-4 text-slate-400 shrink-0 mt-0.5"></i> {{ $order->customer?->address ?? 'Alamat tidak tersedia' }}
                </p>
            </div>
            <div class="text-left md:text-right flex flex-col items-start md:items-end justify-center print:text-right print:items-end">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Status Pembayaran:</p>
                @if($isLunas)
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-green-50 border border-green-200 text-green-700 font-bold print:border-2 print:border-green-600 print:bg-[var(--color-bg-light)] print:text-green-800">
                        <i data-lucide="check-circle-2" class="w-5 h-5"></i> LUNAS
                    </div>
                @else
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-red-50 border border-red-200 text-red-600 font-bold print:border-2 print:border-red-600 print:bg-[var(--color-bg-light)] print:text-red-800">
                        <i data-lucide="alert-circle" class="w-5 h-5"></i> BELUM LUNAS
                    </div>
                @endif
                <p class="text-xs text-slate-400 mt-2">Metode: <span class="font-bold text-[var(--color-text-muted)]">{{ str_contains($order->note, '[BELUM_DITIMBANG]') ? 'Bayar Nanti (Penimbangan)' : 'Bayar Langsung / Tunai' }}</span></p>
            </div>
        </div>

        <!-- ITEMS TABLE -->
        <div class="px-8 md:px-10 py-6">
            <div class="overflow-x-auto print:overflow-visible">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b-2 border-[var(--color-border)] print:border-slate-800">
                            <th class="py-4 text-xs font-bold text-[var(--color-text-muted)] uppercase tracking-wider w-5/12">Deskripsi Layanan</th>
                            <th class="py-4 text-xs font-bold text-[var(--color-text-muted)] uppercase tracking-wider text-center w-2/12">Qty / Berat</th>
                            <th class="py-4 text-xs font-bold text-[var(--color-text-muted)] uppercase tracking-wider text-right w-2/12">Harga Satuan</th>
                            <th class="py-4 text-xs font-bold text-[var(--color-text-muted)] uppercase tracking-wider text-right w-3/12">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 print:divide-slate-300">
                        @php $subtotalCalculated = 0; @endphp
                        @foreach($order->details as $detail)
                            @php $subtotalCalculated += $detail->subtotal; @endphp
                            <tr class="group hover:bg-[var(--color-bg-muted)] print:hover:bg-transparent transition-colors">
                                <td class="py-4">
                                    <p class="font-bold text-[var(--color-text-main)]">{{ $detail->service?->service_name ?? "Layanan Tidak Diketahui" }}</p>
                                    <p class="text-xs text-[var(--color-text-muted)] line-clamp-1">{{ $detail->service->description ?? '' }}</p>
                                </td>
                                <td class="py-4 text-center">
                                    <span class="inline-block px-2 py-1 bg-slate-100 rounded text-blue-600 font-semibold text-sm print:bg-transparent print:p-0">{{ $detail->qty }} Kg</span>
                                </td> 

                                <!-- [var(--color-text-main)] -->

                                <td class="py-4 text-right text-[var(--color-text-muted)] font-medium">Rp {{ number_format($detail->service?->price ?? 0, 0, ',', '.') }}</td>
                                <td class="py-4 text-right font-bold text-[var(--color-text-main)]">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- FINANCIAL SUMMARY -->
        <div class="px-8 md:px-10 py-8 bg-[var(--color-bg-muted)] print:bg-transparent border-t border-[var(--color-border)]">
            <div class="flex flex-col md:flex-row justify-end print:flex-row">
                <div class="w-full md:w-1/2 space-y-3 print:w-1/2">
                    <div class="flex justify-between items-center text-[var(--color-text-muted)]">
                        <span class="font-medium">Subtotal</span>
                        <span class="font-semibold text-[var(--color-text-main)]">Rp {{ number_format($subtotalCalculated, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-center text-[var(--color-text-muted)] pb-4 border-b border-[var(--color-border)] border-dashed print:border-slate-400">
                        <span class="font-medium">Pajak (Tax)</span>
                        <span class="font-semibold text-[var(--color-text-main)]">Rp {{ number_format($order->tax, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between items-end pt-2">
                        <span class="text-lg font-bold text-[var(--color-text-main)] uppercase tracking-wider">Grand Total</span>
                        <span class="text-3xl font-black text-[var(--color-primary)] tracking-tight print:text-black">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                    </div>
                    
                    @if($isLunas)
                        <div class="flex justify-between items-center text-[var(--color-text-muted)] pt-4 mt-4 border-t border-[var(--color-border)] border-dashed print:border-slate-400">
                            <span class="font-medium">Jumlah Dibayar (Cash)</span>
                            <span class="font-semibold text-[var(--color-text-main)]">Rp {{ number_format($order->order_pay, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-[var(--color-text-muted)]">
                            <span class="font-medium">Kembalian</span>
                            <span class="font-semibold text-[var(--color-text-main)]">Rp {{ number_format($order->order_change, 0, ',', '.') }}</span>
                        </div>
                    @endif
                </div>
            </div>
            
            <div class="mt-12 text-center text-sm text-slate-400 print:text-xs">
                <p>Terima kasih telah menggunakan jasa LaundrySync.</p>
                <p>Syarat dan ketentuan berlaku. Cucian yang tidak diambil dalam 30 hari di luar tanggung jawab kami.</p>
            </div>
        </div>
    </div>

    <!-- PAYMENT INTERACTION PANEL (Right side on desktop, Hidden on print) -->
    <div class="lg:col-span-4 print:hidden">
        @if(!$isLunas)
            <div class="bg-[var(--color-bg-light)] rounded-3xl border border-[var(--color-border)] shadow-xl overflow-hidden sticky top-24">
                <div class="p-6 bg-slate-800 text-white">
                    <h3 class="font-bold text-lg flex items-center gap-2">
                        <i data-lucide="credit-card" class="w-5 h-5"></i> Aksi Pembayaran
                    </h3>
                    <p class="text-slate-400 text-xs mt-1">Selesaikan pelunasan untuk invoice ini.</p>
                </div>
                
                <form action="{{ route('tracking.payment', $order->id) }}" method="POST">
                    @csrf
                    
                    <div class="p-6 space-y-6">
                        <!-- Input Uang Bayar -->
                        <div>
                            <label class="block text-sm font-bold text-[var(--color-text-main)] mb-2">Uang Diterima (Cash) <span class="text-red-500">*</span></label>
                            <div class="relative flex items-center shadow-sm rounded-xl overflow-hidden border-2 border-[var(--color-border)] focus-within:border-[var(--color-primary)] focus-within:ring-4 focus-within:ring-[var(--color-primary)]/20 transition-all bg-[var(--color-bg-light)] group">
                                <div class="px-4 py-4 bg-[var(--color-bg-muted)] text-[var(--color-text-muted)] font-bold border-r border-[var(--color-border)] flex-shrink-0 group-focus-within:text-[var(--color-primary)] transition-colors">
                                    Rp
                                </div>
                                <input type="number" name="order_pay" id="orderPayInput" class="w-full px-4 py-4 text-[var(--color-text-main)] font-black outline-none bg-transparent text-2xl" value="{{ $order->total }}" min="0" required autofocus>
                            </div>
                        </div>

                        <!-- Pilihan Metode Pembayaran -->
                        <div>
                            <label class="block text-sm font-bold text-[var(--color-text-main)] mb-2">Metode Pembayaran</label>
                            <select name="payment_method" class="w-full px-4 py-3 rounded-xl border-2 border-[var(--color-border)] focus:border-[var(--color-primary)] focus:ring-4 focus:ring-[var(--color-primary)]/20 transition-all bg-[var(--color-bg-light)] text-[var(--color-text-main)] font-semibold outline-none cursor-pointer">
                                <option value="Cash">Cash (Tunai)</option>
                                <option value="Transfer">Transfer Bank</option>
                                <option value="QRIS">QRIS</option>
                            </select>
                        </div>
                        
                        <!-- Real-time Kalkulasi -->
                        <div class="bg-[var(--color-bg-muted)] rounded-xl p-4 border border-[var(--color-border)]">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-[var(--color-text-muted)]">Tagihan</span>
                                <span class="font-bold text-[var(--color-text-main)]">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-2 border-t border-[var(--color-border)] border-dashed">
                                <span class="text-sm font-bold text-[var(--color-text-muted)] uppercase tracking-wider">Kembalian</span>
                                <span id="changeDisplay" class="font-black text-xl text-emerald-600">Rp 0</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6 bg-[var(--color-bg-muted)] border-t border-[var(--color-border)] flex flex-col gap-3">
                        <button type="submit" id="submitPaymentBtn" class="w-full py-4 text-sm font-bold text-white bg-[var(--color-primary)] hover:bg-emerald-600 rounded-xl transition-all shadow-md hover:shadow-lg flex justify-center items-center gap-2">
                            <i data-lucide="check-circle" class="w-5 h-5"></i> Konfirmasi Pembayaran
                        </button>
                        <a href="{{ $backUrl }}" class="w-full py-3 text-sm font-semibold text-[var(--color-text-muted)] hover:text-[var(--color-text-main)] hover:bg-slate-200 rounded-xl transition-colors text-center">
                            Kembali
                        </a>
                    </div>
                </form>
            </div>
        @else
            <!-- Lunas State -->
            <div class="bg-gradient-to-br from-emerald-500 to-teal-600 rounded-3xl shadow-xl overflow-hidden sticky top-24 text-white text-center p-8">
                <div class="w-20 h-20 bg-[var(--color-bg-light)]/20 rounded-full flex items-center justify-center mx-auto mb-4 backdrop-blur-sm shadow-inner">
                    <i data-lucide="check-circle-2" class="w-10 h-10 text-white"></i>
                </div>
                <h3 class="text-2xl font-black mb-2 tracking-tight">Invoice Lunas!</h3>
                <p class="text-emerald-100 text-sm mb-8 leading-relaxed">Pembayaran telah diterima dan tercatat sah di sistem keuangan.</p>
                
                <div class="space-y-3">
                    <div class="text-left bg-white/10 p-3 rounded-xl border border-white/20 mb-3">
                        <label class="block text-xs font-bold text-emerald-100 uppercase tracking-wider mb-2">Metode Pembayaran (Untuk Cetak)</label>
                        <select id="printMethodSelect" class="w-full px-3 py-2.5 rounded-lg border-0 bg-[var(--color-bg-light)] text-emerald-900 font-bold outline-none cursor-pointer" onchange="updatePrintUrl()">
                            <option value="Cash" {{ session('payment_method') == 'Cash' ? 'selected' : '' }}>Cash (Tunai)</option>
                            <option value="Transfer" {{ session('payment_method') == 'Transfer' ? 'selected' : '' }}>Transfer Bank</option>
                            <option value="QRIS" {{ session('payment_method') == 'QRIS' ? 'selected' : '' }}>QRIS</option>
                        </select>
                    </div>

                    <a href="{{ route('tracking.payment.print', $order->id) }}?method={{ session('payment_method', 'Cash') }}" id="printBtn" target="_blank" class="w-full py-4 text-sm font-bold text-emerald-700 bg-[var(--color-bg-light)] hover:bg-[var(--color-bg-muted)] rounded-xl transition-all shadow-lg shadow-emerald-900/20 flex justify-center items-center gap-2">
                        <i data-lucide="printer" class="w-5 h-5"></i> Cetak Dokumen / PDF
                    </a>
                    <a href="{{ $backUrl }}" class="w-full py-3 text-sm font-semibold text-white hover:bg-[var(--color-bg-light)]/10 rounded-xl transition-colors text-center block border border-white/20">
                        Kembali
                    </a>
                </div>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    const orderTotal = {{ $order->total }};
    const orderPayInput = document.getElementById('orderPayInput');
    const changeDisplay = document.getElementById('changeDisplay');
    const submitBtn = document.getElementById('submitPaymentBtn');
    
    function formatRupiah(number) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);
    }
    
    if (orderPayInput) {
        orderPayInput.addEventListener('input', function() {
            const pay = parseFloat(this.value) || 0;
            const change = pay - orderTotal;
            
            if (change >= 0) {
                changeDisplay.textContent = formatRupiah(change);
                changeDisplay.classList.remove('text-red-500');
                changeDisplay.classList.add('text-emerald-600');
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'cursor-not-allowed', 'bg-slate-400');
                submitBtn.classList.add('bg-[var(--color-primary)]', 'hover:bg-emerald-600');
            } else {
                changeDisplay.textContent = 'Kurang ' + formatRupiah(Math.abs(change));
                changeDisplay.classList.add('text-red-500');
                changeDisplay.classList.remove('text-emerald-600');
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed', 'bg-slate-400');
                submitBtn.classList.remove('bg-[var(--color-primary)]', 'hover:bg-emerald-600');
            }
        });
        
        // trigger calculation on load
        orderPayInput.dispatchEvent(new Event('input'));
    }

    function updatePrintUrl() {
        const select = document.getElementById('printMethodSelect');
        const printBtn = document.getElementById('printBtn');
        if(select && printBtn) {
            const method = select.value;
            const baseUrl = "{{ route('tracking.payment.print', $order->id) }}";
            printBtn.href = baseUrl + "?method=" + encodeURIComponent(method);
        }
    }
</script>
@endpush
@endsection
