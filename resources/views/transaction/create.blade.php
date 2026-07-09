@extends('layouts.app')

@section('title', 'POS Kasir - LaundrySync')

@section('content')
<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
    <div>
        <h1 class="text-3xl font-bold text-[var(--color-text-main)] tracking-tight">Transaksi Baru (POS)</h1>
        <p class="text-[var(--color-text-muted)] mt-2 text-base">Masukan data pelanggan dan rincian layanan laundry.</p>
    </div>
    
    <div>
        <a href="{{ route('transaction.index') }}" class="px-5 py-2.5 text-base font-medium text-[var(--color-text-muted)] bg-[var(--color-bg-light)] border border-[var(--color-border)] rounded-lg hover:bg-[var(--color-bg-muted)] transition-colors flex items-center gap-2">
            <i data-lucide="arrow-left" class="w-5 h-5"></i> Kembali
        </a>
    </div>
</div>

<form action="{{ route('transaction.store') }}" method="POST">
    @csrf
    
    <div class="card space-y-8">
        
        <!-- Header Pembayaran -->
        <div class="flex justify-between items-center border-b border-[var(--color-border)] pb-4">
            <h2 class="text-xl font-bold flex items-center gap-2">
                <i data-lucide="receipt" class="w-6 h-6 text-[var(--color-primary)]"></i>
                Form Pembayaran
            </h2>
            <div class="text-right text-sm text-[var(--color-text-muted)]">
                <p>Tanggal Hari Ini:</p>
                <p class="font-medium text-[var(--color-text-main)]">{{ \Carbon\Carbon::now()->format('d M Y, H:i') }}</p>
            </div>
        </div>

        <!-- Bagian 1: Informasi Dasar -->
        <div class="card rounded-2xl border-b border-[var(--color-border)] shadow-sm">
            <h3 class="text-sm font-bold text-emerald-600 uppercase tracking-wider mb-5 px-3 py-1 bg-emerald-50 border border-emerald-100 inline-block rounded-md">1. Informasi Dasar</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-1">
                    <label class="form-label">Pilih Pelanggan <span class="text-red-500">*</span></label>
                    <select name="id_customer" id="customer-select" class="form-input bg-[var(--color-bg-light)] cursor-pointer" required>
                        <option value="">-- Cari atau Pilih Pelanggan --</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->customer_name }} - {{ $customer->phone }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-1">
                    <label class="form-label">Tanggal Masuk <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="order_date" class="form-input bg-[var(--color-bg-muted)] text-[var(--color-text-muted)] cursor-not-allowed border-[var(--color-border)]" required readonly value="{{ \Carbon\Carbon::now()->format('Y-m-d\TH:i') }}">
                </div>
                <div class="md:col-span-1">
                    <label class="form-label">Estimasi Selesai</label>
                    <input type="datetime-local" name="order_end_date" class="form-input bg-[var(--color-bg-light)] cursor-pointer" value="{{ \Carbon\Carbon::now()->addDays(3)->format('Y-m-d\TH:i') }}">
                </div>
                <div class="md:col-span-3">
                    <label class="form-label">Catatan Tambahan</label>
                    <textarea name="note" class="form-input bg-[var(--color-bg-light)]" rows="2" placeholder="Contoh: Pisahkan cucian putih, ada noda luntur..."></textarea>
                </div>
            </div>
        </div>

        <style>
            .mode-akhir .col-qty,
            .mode-akhir .col-subtotal {
                /* Sembunyikan hanya input qty dan subtotal */
                display: none !important;
            }
        </style>

        <!-- Bagian 2: Metode Pembayaran -->
        <div class="pt-6 border-t border-[var(--color-border)]">
            <h3 class="text-sm font-bold text-emerald-600 uppercase tracking-wider mb-5 px-3 py-1 bg-emerald-50 border border-emerald-100 inline-block rounded-md">2. Metode Pembayaran</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-2">
                <input type="hidden" name="payment_method" id="paymentMethodInput" value="awal">
                
                <!-- Bayar di Awal -->
                <button type="button" id="btnMethodAwal" onclick="setPaymentMethod('awal')" class="w-full text-left flex items-center justify-between rounded-xl border border-emerald-500 bg-emerald-50/50 p-5 shadow-sm ring-1 ring-emerald-500 transition-all">
                    <div class="flex items-center gap-4">
                        <div id="iconMethodAwal" class="w-10 h-10 rounded-full bg-emerald-500 flex items-center justify-center text-white transition-colors">
                            <i data-lucide="wallet" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-[var(--color-text-main)]">Bayar Langsung (Awal)</p>
                            <p class="text-xs text-[var(--color-text-muted)] mt-1">Customer membayar lunas hari ini</p>
                        </div>
                    </div>
                    <i data-lucide="check-circle-2" id="checkMethodAwal" class="w-5 h-5 text-emerald-500 opacity-100 transition-opacity"></i>
                </button>
                
                <!-- Bayar di Akhir -->
                <button type="button" id="btnMethodAkhir" onclick="setPaymentMethod('akhir')" class="w-full text-left flex items-center justify-between rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-light)] p-5 shadow-sm hover:border-emerald-200 transition-all">
                    <div class="flex items-center gap-4">
                        <div id="iconMethodAkhir" class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-[var(--color-text-muted)] transition-colors">
                            <i data-lucide="scale" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-[var(--color-text-main)]">Bayar Nanti (Penimbangan)</p>
                            <p class="text-xs text-[var(--color-text-muted)] mt-1">Estimasi berat, dibayar saat pengambilan</p>
                        </div>
                    </div>
                    <i data-lucide="check-circle-2" id="checkMethodAkhir" class="w-5 h-5 text-emerald-500 opacity-0 transition-opacity"></i>
                </button>
            </div>
        </div>

        <!-- Bagian 3: Rincian Layanan & Kalkulasi -->
        <div class="pt-10 mt-10 border-t border-[var(--color-border)]">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold">3</div>
                <h3 class="text-xl font-bold text-[var(--color-text-main)] tracking-tight">Rincian Layanan & Penyelesaian</h3>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <!-- Kiri: Rincian Layanan -->
                <div class="lg:col-span-12" id="serviceDetailsWrapper">
                    <div class="flex justify-between items-center mb-4">
                        <h4 class="text-sm font-bold text-[var(--color-text-muted)] uppercase tracking-wider">Daftar Item</h4>
                        <button type="button" id="addItemBtn" class="btn-secondary py-1.5 px-3 text-xs flex items-center gap-1.5">
                            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Item
                        </button>
                    </div>
                    
                    <div class="overflow-x-auto rounded-xl shadow-sm border border-[var(--color-border)]">
                        <table class="w-full text-left" id="orderItemsTable">
                            <thead class="bg-emerald-50 border-b border-emerald-100">
                                <tr class="text-sm text-emerald-700 font-bold uppercase tracking-wider">
                                    <th class="py-4 px-5 w-4/12 text-left">Jenis Layanan</th>
                                    <th class="py-4 px-4 w-2/12 text-center col-qty">Qty / Kg</th>
                                    <th class="py-4 px-4 w-2/12 text-right col-price">Tarif Layanan</th>
                                    <th class="py-4 px-4 w-3/12 text-right col-subtotal">Subtotal</th>
                                    <th class="py-4 px-4 w-1/12 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="itemsContainer">
                                <!-- Items will be injected here via JS -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Kanan: Kalkulasi & Pembayaran -->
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
                                    <span class="font-bold tracking-wide text-white" id="subtotalOrderDisplay">Rp 0</span>
                                </div>
                                
                                <div class="flex justify-between items-center text-emerald-100 border-b border-emerald-500/50 pb-3">
                                    <div class="flex items-center gap-3">
                                        <span class="text-sm font-medium">Pajak (%)</span>
                                        <label class="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox" id="taxToggle" class="sr-only peer" checked>
                                            <div class="w-9 h-5 bg-emerald-800 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-[var(--color-bg-light)] after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-400"></div>
                                        </label>
                                    </div>
                                    <div class="flex items-center gap-3 transition-opacity duration-300" id="taxInputWrapper">
                                        <input type="number" id="taxPercent" class="w-16 bg-emerald-700/50 border border-emerald-500/50 rounded px-2 py-1 text-sm text-center font-bold text-white focus:outline-none focus:border-white transition-colors" value="10" min="0" max="100">
                                        <span class="font-bold text-emerald-200" id="taxNominalDisplay">+ Rp 0</span>
                                        <input type="hidden" name="tax" id="taxInput" value="0">
                                    </div>
                                </div>
                                
                                <div class="pt-2">
                                    <p class="text-emerald-100 text-sm font-medium mb-1">Total Tagihan</p>
                                    <p class="text-4xl font-black tracking-tight text-white drop-shadow-sm" id="totalDisplay">Rp 0</p>
                                    <input type="hidden" name="total" id="totalInput" value="0">
                                </div>
                            </div>
                            
                            <div class="flex-1"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Submit Button -->
            <div class="mt-10 pt-8 border-t border-[var(--color-border)] flex justify-end">
                <button type="submit" id="submitBtn" class="bg-[var(--color-primary)] hover:bg-emerald-600 text-white py-4 px-10 rounded-xl font-bold text-lg shadow-lg shadow-emerald-600/30 transition-all flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                    <i data-lucide="check-circle" class="w-6 h-6"></i>
                    Proses Transaksi Sekarang
                </button>
            </div>
        </div>

    </div>
</form>

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
<script>
    // Inisialisasi fitur pencarian pelanggan (Tom Select)
    new TomSelect('#customer-select', {
        create: false,
        sortField: {
            field: "text",
            direction: "asc"
        },
        placeholder: '-- Cari atau Pilih Pelanggan --'
    });
    const services = @json($services);
    const itemsContainer = document.getElementById('itemsContainer');
    const addItemBtn = document.getElementById('addItemBtn');
    const totalDisplay = document.getElementById('totalDisplay');
    const totalInput = document.getElementById('totalInput');
    const submitBtn = document.getElementById('submitBtn');
    const orderDateInput = document.querySelector('input[name="order_date"]');
    const orderEndDateInput = document.querySelector('input[name="order_end_date"]');

    if (orderDateInput && orderEndDateInput) {
        // Set initial min value
        orderEndDateInput.min = orderDateInput.value;
        
        orderDateInput.addEventListener('change', function() {
            orderEndDateInput.min = this.value;
            // Jika tanggal selesai sebelumnya lebih kecil dari tanggal masuk yang baru, sesuaikan
            if (orderEndDateInput.value && orderEndDateInput.value < this.value) {
                orderEndDateInput.value = this.value;
            }
        });
    }

    let itemCounter = 0;

    function formatRupiah(number) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);
    }

    // ====================================================================
    // FUNGSI KALKULATOR (calculateTotals)
    // ====================================================================
    // Setiap kali kasir mengganti berat (Kg) atau menggeser tombol Pajak,
    // fungsi ini akan dipanggil untuk menghitung ulang semua angka di layar.
    function calculateTotals() {
        let subtotalOrder = 0; // Siapkan keranjang kosong untuk menjumlahkan subtotal
        const rows = itemsContainer.querySelectorAll('tr'); // Ambil semua baris cucian
        
        // Looping (Putar) ke setiap baris cucian
        rows.forEach(row => {
            const qtyInput = row.querySelector('.qty-input');
            const priceInput = row.querySelector('.price-input');
            const subtotalDisplay = row.querySelector('.subtotal-display');
            const subtotalInput = row.querySelector('.subtotal-input');

            // Ambil angka berat dan harga. Jika kosong, anggap 0.
            const qty = parseFloat(qtyInput.value) || 0;
            const price = parseFloat(priceInput.value) || 0;
            
            // Rumus Matematika SD: Berat x Harga
            const subtotal = qty * price;

            // Tampilkan ke layar (format Rupiah) dan simpan ke form tersembunyi (untuk dikirim ke database)
            subtotalDisplay.textContent = formatRupiah(subtotal);
            subtotalInput.value = subtotal;
            
            // Masukkan ke keranjang total
            subtotalOrder += subtotal;
        });

        // ==========================================
        // MENGHITUNG PAJAK
        // ==========================================
        const isTaxEnabled = document.getElementById('taxToggle').checked;
        const taxPercent = isTaxEnabled ? (parseFloat(document.getElementById('taxPercent').value) || 0) : 0;
        
        // Rumus Pajak: (Total Sementara x Persen) dibagi 100
        const taxNominal = (subtotalOrder * taxPercent) / 100;
        
        // TAGIHAN AKHIR = Subtotal + Pajak
        const total = subtotalOrder + taxNominal;

        // Cetak semua hasil rumus ke layar hijau
        document.getElementById('subtotalOrderDisplay').textContent = formatRupiah(subtotalOrder);
        document.getElementById('taxNominalDisplay').textContent = '+ ' + formatRupiah(taxNominal);
        document.getElementById('taxInput').value = taxNominal;

        totalInput.value = total;
        totalDisplay.textContent = formatRupiah(total);
        
        // Cegah tombol simpan ditekan jika totalnya 0 (Belum ada cucian)
        if (total > 0) {
            submitBtn.disabled = false;
        } else {
            submitBtn.disabled = true;
        }
    }

    // ====================================================================
    // FUNGSI MENAMBAH BARIS CUCIAN
    // ====================================================================
    // Fungsi ini akan mencetak kode HTML baru ke dalam tabel setiap kali 
    // tombol "Tambah Item" ditekan.
    function createRow() {
        itemCounter++; // Tambah nomor urut agar nama formnya tidak bentrok
        const tr = document.createElement('tr');
        tr.className = "border-b border-slate-50 last:border-0";
        
        let optionsHtml = '<option value="">-- Pilih Jasa --</option>';
        services.forEach(s => {
            optionsHtml += `<option value="${s.id}" data-price="${s.price}">${s.service_name}</option>`;
        });

        tr.innerHTML = `
            <td class="py-4 px-5">
                <select name="items[${itemCounter}][id_service]" class="form-input service-select bg-[var(--color-bg-light)] cursor-pointer py-2 px-3 text-base" required>
                    ${optionsHtml}
                </select>
            </td>
            <td class="py-4 px-4 text-center col-qty">
                <div class="flex items-center justify-center gap-2">
                    <input type="number" step="0.1" name="items[${itemCounter}][qty]" class="form-input qty-input py-2 px-2 text-base text-center w-20" value="1" min="0.1" required>
                    <button type="button" class="unit-toggle text-xs font-bold bg-emerald-100 text-emerald-700 px-2 py-1.5 rounded-md hover:bg-emerald-200 transition-colors w-12" data-unit="KG">KG</button>
                </div>
            </td>
            <td class="py-4 px-4 text-right col-price">
                <div class="flex flex-col items-end justify-center">
                    <span class="price-display font-medium text-[var(--color-text-main)]">Rp 0</span>
                    <span class="text-[10px] text-slate-500 bg-slate-100 px-2 py-0.5 rounded mt-1 border border-slate-200">/ Kg atau Satuan</span>
                </div>
                <input type="hidden" class="price-input" value="0">
            </td>
            <td class="py-4 px-4 text-right col-subtotal">
                <span class="subtotal-display font-bold text-lg text-[var(--color-primary)]">Rp 0</span>
                <input type="hidden" name="items[${itemCounter}][subtotal]" class="subtotal-input" value="0">
            </td>
            <td class="py-4 px-4 text-center">
                <button type="button" class="text-slate-400 hover:text-red-500 hover:bg-red-50 p-2 rounded-lg transition-colors remove-btn inline-flex justify-center">
                    <i data-lucide="trash-2" class="w-5 h-5"></i>
                </button>
            </td>
        `;

        const serviceSelect = tr.querySelector('.service-select');
        const priceInput = tr.querySelector('.price-input');
        const priceDisplay = tr.querySelector('.price-display');
        const qtyInput = tr.querySelector('.qty-input');
        const removeBtn = tr.querySelector('.remove-btn');
        const unitToggle = tr.querySelector('.unit-toggle');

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

        serviceSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const price = selectedOption.getAttribute('data-price') || 0;
            priceInput.value = price;
            priceDisplay.textContent = formatRupiah(price);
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
        
        removeBtn.addEventListener('click', function() {
            tr.remove();
            calculateTotals();
        });

        itemsContainer.appendChild(tr);
        lucide.createIcons();
    }

    addItemBtn.addEventListener('click', createRow);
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

    // Initial empty row
    createRow();

    window.setPaymentMethod = function(method) {
        document.getElementById('paymentMethodInput').value = method;
        
        const kalkulasiSection = document.getElementById('kalkulasiSection');
        
        const btnAwal = document.getElementById('btnMethodAwal');
        const iconAwal = document.getElementById('iconMethodAwal');
        const checkAwal = document.getElementById('checkMethodAwal');
        
        const btnAkhir = document.getElementById('btnMethodAkhir');
        const iconAkhir = document.getElementById('iconMethodAkhir');
        const checkAkhir = document.getElementById('checkMethodAkhir');
        
        // Setup class template
        const activeBtnClass = "w-full text-left flex items-center justify-between rounded-xl border border-emerald-500 bg-emerald-50/50 p-5 shadow-sm ring-1 ring-emerald-500 transition-all";
        const inactiveBtnClass = "w-full text-left flex items-center justify-between rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-light)] p-5 shadow-sm hover:border-emerald-200 transition-all";
        
        const activeIconClass = "w-10 h-10 rounded-full bg-emerald-500 flex items-center justify-center text-white transition-colors";
        const inactiveIconClass = "w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-[var(--color-text-muted)] transition-colors";
        
        if (method === 'awal') {
            document.body.classList.remove('mode-akhir');
            
            btnAwal.className = activeBtnClass;
            iconAwal.className = activeIconClass;
            checkAwal.classList.replace('opacity-0', 'opacity-100');
            
            btnAkhir.className = inactiveBtnClass;
            iconAkhir.className = inactiveIconClass;
            checkAkhir.classList.replace('opacity-100', 'opacity-0');
            
            kalkulasiSection.style.display = 'block';
            submitBtn.innerHTML = '<i data-lucide="receipt" class="w-6 h-6"></i> Proses Pesanan & Lanjut Invoice';
        } else {
            document.body.classList.add('mode-akhir');
            
            btnAkhir.className = activeBtnClass;
            iconAkhir.className = activeIconClass;
            checkAkhir.classList.replace('opacity-0', 'opacity-100');
            
            btnAwal.className = inactiveBtnClass;
            iconAwal.className = inactiveIconClass;
            checkAwal.classList.replace('opacity-100', 'opacity-0');
            
            kalkulasiSection.style.display = 'none';
            submitBtn.innerHTML = '<i data-lucide="check-circle" class="w-6 h-6"></i> Proses Transaksi Sekarang';
        }
        lucide.createIcons();
    };
    
    // Inisialisasi awal
    setPaymentMethod('awal');
</script>
@endpush
@endsection
