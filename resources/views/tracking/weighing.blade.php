@extends('layouts.app')

@section('title', 'Penimbangan Cucian - LaundrySync')

@php
    $subtotalLama = $order->total - $order->tax;
    $taxPercent = ($subtotalLama > 0 && $order->tax > 0) ? ($order->tax / $subtotalLama) : 0;
    $isTaxEnabled = $order->tax > 0;
@endphp

@section('content')
<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
    <div>
        <h1 class="text-3xl font-bold text-[var(--color-text-main)] tracking-tight flex items-center gap-2">
            <i data-lucide="scale" class="w-8 h-8 text-[var(--color-primary)]"></i> Penimbangan Cucian
        </h1>
        <p class="text-[var(--color-text-muted)] mt-2 text-base">Perbarui berat aktual untuk pesanan <span class="font-bold text-[var(--color-text-main)]">{{ $order->order_code }}</span> - {{ $order->customer?->customer_name ?? 'Pelanggan Tidak Diketahui' }}</p>
    </div>
    
    <div>
        <a href="{{ route('tracking.index') }}" class="px-5 py-2.5 text-base font-medium text-[var(--color-text-muted)] bg-[var(--color-bg-light)] border border-[var(--color-border)] rounded-lg hover:bg-[var(--color-bg-muted)] transition-colors flex items-center gap-2">
            <i data-lucide="arrow-left" class="w-5 h-5"></i> Kembali
        </a>
    </div>
</div>

<form action="{{ route('tracking.weighing', $order->id) }}" method="POST">
    @csrf
    
    <div class="card space-y-8">
        
        <div class="bg-blue-50/50 p-6 border border-blue-100 rounded-2xl flex gap-4 text-sm text-blue-800">
            <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center shrink-0">
                <i data-lucide="info" class="w-5 h-5 text-blue-600"></i>
            </div>
            <p class="leading-relaxed mt-1">Masukkan berat aktual cucian setelah ditimbang. Sistem akan otomatis menghitung ulang subtotal & tagihan akhir sebelum pesanan diproses.</p>
        </div>

        <!-- Bagian 3: Rincian Layanan & Kalkulasi (Persis seperti POS) -->
        <div class="pt-6 border-t border-[var(--color-border)]">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold">1</div>
                <h3 class="text-xl font-bold text-[var(--color-text-main)] tracking-tight">Rincian Layanan & Penyelesaian</h3>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <!-- Rincian Layanan -->
                <div class="lg:col-span-12" id="serviceDetailsWrapper">
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="text-sm font-bold text-[var(--color-text-muted)] uppercase tracking-wider">Daftar Item</h4>
                    </div>
                    
                    <div class="overflow-x-auto rounded-xl shadow-sm border border-[var(--color-border)]">
                        <table class="w-full text-left" id="orderItemsTable">
                            <thead class="bg-emerald-50 border-b border-emerald-100">
                                <tr class="text-sm text-emerald-700 font-bold uppercase tracking-wider">
                                    <th class="py-4 px-5 w-5/12">Jenis Layanan</th>
                                    <th class="py-4 px-5 w-3/12 text-center col-qty">Qty / Kg</th>
                                    <th class="py-4 px-5 w-2/12 text-right">Harga</th>
                                    <th class="py-4 px-5 w-2/12 text-right col-subtotal">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="itemsContainer">
                                @foreach($order->details as $index => $detail)
                                <tr class="border-b border-slate-50 last:border-0 weighing-item" data-price="{{ $detail->service?->price ?? 0 }}">
                                    <td class="py-4 px-5 font-semibold text-[var(--color-text-main)]">
                                        {{ $detail->service?->service_name ?? "Layanan Tidak Diketahui" }}
                                    </td>
                                    <td class="py-4 px-5 text-center col-qty">
                                        <div class="flex items-center justify-center gap-2">
                                            <input type="number" step="0.1" name="qty[{{ $detail->id }}]" class="form-input qty-input py-2 px-2 text-base text-center w-24" value="{{ $detail->qty }}" min="0.1" required>
                                            <button type="button" class="unit-toggle text-xs font-bold bg-emerald-100 text-emerald-700 px-2 py-1.5 rounded-md hover:bg-emerald-200 transition-colors w-12" data-unit="KG">KG</button>
                                        </div>
                                    </td>
                                    <td class="py-4 px-5 text-right font-medium text-[var(--color-text-muted)]">
                                        Rp {{ number_format($detail->service?->price ?? 0, 0, ',', '.') }}
                                    </td>
                                    <td class="py-4 px-5 text-right font-bold text-[var(--color-primary)] subtotal-text">
                                        Rp {{ number_format($detail->qty * ($detail->service?->price ?? 0), 0, ',', '.') }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Kalkulasi & Pembayaran -->
                <div class="lg:col-span-12" id="kalkulasiSection">
                    <div class="bg-emerald-600 rounded-2xl p-6 lg:p-8 text-white shadow-xl shadow-emerald-600/20 relative overflow-hidden">
                        <!-- Ornamen background minimalis -->
                        <div class="absolute -right-10 -top-10 w-40 h-40 bg-[var(--color-bg-light)] opacity-10 rounded-full blur-3xl"></div>
                        <div class="absolute -left-10 -bottom-10 w-40 h-40 bg-emerald-900 opacity-30 rounded-full blur-2xl"></div>
                        
                        <div class="relative z-10 flex flex-col sm:flex-row gap-8 justify-between">
                            <!-- Detail Angka -->
                            <div class="flex-1 space-y-4">
                                <div class="flex justify-between items-center text-emerald-100 border-b border-emerald-500/50 pb-3">
                                    <span class="text-sm font-medium">Subtotal</span>
                                    <span class="font-bold tracking-wide text-white" id="displaySubtotal">Rp 0</span>
                                </div>
                                
                                <div class="flex justify-between items-center text-emerald-100 border-b border-emerald-500/50 pb-3">
                                    <div class="flex items-center gap-3">
                                        <span class="text-sm font-medium">Pajak (%)</span>
                                        <label class="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox" id="taxToggle" class="sr-only peer" {{ $isTaxEnabled ? 'checked' : '' }}>
                                            <div class="w-9 h-5 bg-emerald-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-[var(--color-bg-light)] after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-400"></div>
                                        </label>
                                    </div>
                                    <div class="flex items-center gap-3 transition-opacity duration-300 {{ !$isTaxEnabled ? 'opacity-50 pointer-events-none' : '' }}" id="taxInputWrapper">
                                        <input type="number" id="taxPercent" class="w-16 bg-emerald-700/50 border border-emerald-500/50 rounded px-2 py-1 text-sm text-center font-bold text-white focus:outline-none focus:border-white transition-colors" value="{{ $taxPercent > 0 ? round($taxPercent * 100) : 10 }}" min="0" max="100">
                                        <span class="font-bold text-emerald-200" id="displayTax">+ Rp {{ number_format($order->tax, 0, ',', '.') }}</span>
                                        <input type="hidden" name="tax" id="taxInput" value="{{ $order->tax }}">
                                    </div>
                                </div>
                                
                                <div class="pt-2">
                                    <p class="text-emerald-100 text-sm font-medium mb-1">Total Tagihan</p>
                                    <p class="text-4xl font-black tracking-tight text-white drop-shadow-sm" id="displayTotal">Rp 0</p>
                                    <input type="hidden" name="total" id="totalInput" value="{{ $order->total }}">
                                </div>
                            </div>
                            
                            <div class="flex-1"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Submit Button -->
            <div class="mt-10 pt-8 border-t border-[var(--color-border)] flex justify-end">
                <button type="submit" id="submitBtn" class="bg-[var(--color-primary)] hover:bg-emerald-600 text-white py-4 px-10 rounded-xl font-bold text-lg shadow-lg shadow-emerald-600/30 transition-all flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-6 h-6"></i>
                    Simpan Penimbangan & Lanjut
                </button>
            </div>
        </div>

    </div>
</form>

@push('scripts')
<script>
    function formatRupiah(number) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);
    }

    // ====================================================================
    // FUNGSI KALKULATOR PENIMBANGAN (calculateTotals)
    // ====================================================================
    // Berbeda dengan Kasir (POS), di halaman ini pegawai tidak bisa menambah
    // jasa baru. Mereka HANYA BISA mengganti angka berat (Kg).
    // Fungsi ini menghitung ulang total harga secara real-time.
    function calculateTotals() {
        let subtotal = 0; // Keranjang subtotal awal = 0
        const items = document.querySelectorAll('.weighing-item'); // Ambil semua baris jasa di tabel
        
        // Putar untuk setiap baris jasa
        items.forEach(item => {
            // Ambil harga asli jasa yang disembunyikan di atribut data-price HTML
            const price = parseFloat(item.getAttribute('data-price')) || 0;
            const qtyInput = item.querySelector('.qty-input');
            const qty = parseFloat(qtyInput.value) || 0; // Ambil berat ketikan pegawai
            
            // Rumus: Berat x Harga Jasa
            const itemSubtotal = price * qty;
            subtotal += itemSubtotal;
            
            // Tampilkan angka subtotal per baris
            item.querySelector('.subtotal-text').textContent = formatRupiah(itemSubtotal);
        });
        
        // ==========================================
        // MENGHITUNG PAJAK DINAMIS
        // ==========================================
        const isTaxEnabled = document.getElementById('taxToggle').checked;
        const taxPercent = isTaxEnabled ? (parseFloat(document.getElementById('taxPercent').value) || 0) : 0;
        
        // Hitung nominal pajak (dibagi 100 karena bentuknya persentase)
        const taxNominal = (subtotal * taxPercent) / 100;
        
        // Total Bersih yang harus dibayar pelanggan nanti
        const total = subtotal + taxNominal;
        
        // Cetak hasil perhitungan ke layar hijau di sebelah kanan
        document.getElementById('displaySubtotal').textContent = formatRupiah(subtotal);
        document.getElementById('displayTax').textContent = '+ ' + formatRupiah(taxNominal);
        document.getElementById('taxInput').value = taxNominal;

        document.getElementById('displayTotal').textContent = formatRupiah(total);
        document.getElementById('totalInput').value = total;
    }

    // Event listener untuk input quantity
    document.querySelectorAll('.weighing-item').forEach(item => {
        const qtyInput = item.querySelector('.qty-input');
        const unitToggle = item.querySelector('.unit-toggle');
        
        // Logic Ganti Satuan KG / QTY (PCS)
        unitToggle.addEventListener('click', function() {
            if (this.getAttribute('data-unit') === 'KG') {
                // Switch to QTY (Pcs)
                this.setAttribute('data-unit', 'QTY');
                this.textContent = 'QTY';
                this.className = "unit-toggle text-xs font-bold bg-blue-100 text-blue-700 px-2 py-1.5 rounded-md hover:bg-blue-200 transition-colors w-12";
                
                qtyInput.setAttribute('step', '1');
                qtyInput.setAttribute('min', '1');
                // Bulatkan angka jika sebelumnya desimal
                qtyInput.value = Math.max(1, Math.round(parseFloat(qtyInput.value) || 1));
            } else {
                // Switch back to KG
                this.setAttribute('data-unit', 'KG');
                this.textContent = 'KG';
                this.className = "unit-toggle text-xs font-bold bg-emerald-100 text-emerald-700 px-2 py-1.5 rounded-md hover:bg-emerald-200 transition-colors w-12";
                
                qtyInput.setAttribute('step', '0.1');
                qtyInput.setAttribute('min', '0.1');
            }
            calculateTotals();
        });

        qtyInput.addEventListener('input', function() {
            // Jika dalam mode QTY, buang desimal
            if (unitToggle.getAttribute('data-unit') === 'QTY') {
                if (this.value.includes('.') || this.value.includes(',')) {
                    this.value = parseInt(this.value) || 1;
                }
            }
            calculateTotals();
        });
    });

    // Event listener untuk pajak
    document.getElementById('taxPercent').addEventListener('input', calculateTotals);
    document.getElementById('taxToggle').addEventListener('change', function() {
        const wrapper = document.getElementById('taxInputWrapper');
        if (this.checked) {
            wrapper.classList.remove('opacity-50', 'pointer-events-none');
        } else {
            wrapper.classList.add('opacity-50', 'pointer-events-none');
        }
        calculateTotals();
    });

    // Initial calculation on load
    calculateTotals();
</script>
@endpush
@endsection
