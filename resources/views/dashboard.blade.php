@extends('layouts.app')

@section('title', 'Command Center - LaundrySync')

@section('content')
    <!-- Header -->
    <div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
        <div>
            @php
                $hour = date('H');
                $greeting = 'Malam';
                if ($hour >= 5 && $hour < 11) {
                    $greeting = 'Pagi';
                } elseif ($hour >= 11 && $hour < 15) {
                    $greeting = 'Siang';
                } elseif ($hour >= 15 && $hour < 18) {
                    $greeting = 'Sore';
                }

                $firstName = explode(' ', auth()->user()->name)[0];
            @endphp
            <h1 class="text-3xl font-extrabold text-[var(--color-text-main)] tracking-tight">Selamat {{ $greeting }},
                {{ $firstName }}! 👋</h1>
            <p class="text-[var(--color-text-muted)] mt-2 text-base">Berikut ringkasan operasional laundry hari ini.</p>
        </div>

        <div>
            <button onclick="window.location.reload()"
                class="px-5 py-2.5 text-sm font-semibold text-[var(--color-primary)] bg-[var(--color-secondary)] border border-emerald-100 dark:border-emerald-500/30 rounded-lg hover:bg-emerald-100 dark:hover:bg-emerald-500/20 transition-colors flex items-center gap-2 shadow-sm">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Refresh
            </button>
        </div>
    </div>

    <!-- Kontainer utama untuk AJAX Real-Time Update -->
    <div id="dashboard-content">
        <!-- Summary Cards (6 metrics) -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
        <!-- Card 1 -->
        <div
            class="bg-gradient-to-br from-slate-50 to-white dark:from-slate-900 dark:to-slate-900/80 rounded-2xl p-5 border border-[var(--color-border)] shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
            <div class="flex justify-between items-start mb-2">
                <p class="text-xs font-bold text-[var(--color-text-muted)] uppercase tracking-wider">Total Transaksi</p>
                <div
                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-[var(--color-text-muted)] flex items-center justify-center shrink-0">
                    <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-3xl font-black text-blue-600 dark:text-blue-400">{{ number_format($totalTransaksi, 0, ',', '.') }}
            </p>
            <p class="text-xs text-slate-400 mt-1">Semua waktu</p>
        </div>

        <!-- Card 2 -->
        <div
            class="bg-gradient-to-br from-slate-50 to-white dark:from-slate-900 dark:to-slate-900/80 rounded-2xl p-5 border border-[var(--color-border)] shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
            <div class="flex justify-between items-start mb-2">
                <p class="text-xs font-bold text-[var(--color-text-muted)] uppercase tracking-wider">Antrian (Baru)</p>
                <div
                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-[var(--color-text-muted)] flex items-center justify-center shrink-0">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-3xl font-black text-blue-600 dark:text-blue-400">{{ number_format($antrianBaru, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-400 mt-1">Belum diambil</p>
        </div>

        <!-- Card 3 -->
        <div
            class="bg-gradient-to-br from-slate-50 to-white dark:from-slate-900 dark:to-slate-900/80 rounded-2xl p-5 border border-[var(--color-border)] shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
            <div class="flex justify-between items-start mb-2">
                <p class="text-xs font-bold text-[var(--color-text-muted)] uppercase tracking-wider">Selesai (Diambil)</p>
                <div
                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-[var(--color-text-muted)] flex items-center justify-center shrink-0">
                    <i data-lucide="package-check" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-3xl font-black text-blue-600 dark:text-blue-400">{{ number_format($selesaiDiambil, 0, ',', '.') }}
            </p> <!-- ubah warnanya jadi biru atau hijau -->
            <p class="text-xs text-slate-400 mt-1">Sudah diambil</p>
        </div>

        <!-- Card 4 -->
        <div
            class="bg-gradient-to-br from-slate-50 to-white dark:from-slate-900 dark:to-slate-900/80 rounded-2xl p-5 border border-[var(--color-border)] shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
            <div class="flex justify-between items-start mb-2">
                <p class="text-xs font-bold text-[var(--color-text-muted)] uppercase tracking-wider">Hari Ini</p>
                <div
                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-[var(--color-text-muted)] flex items-center justify-center shrink-0">
                    <i data-lucide="trending-up" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-3xl font-black text-blue-600 dark:text-blue-400">{{ number_format($hariIni, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-400 mt-1">Transaksi masuk</p>
        </div>

        <!-- Card 5 -->
        <div
            class="bg-gradient-to-br from-slate-50 to-white dark:from-slate-900 dark:to-slate-900/80 rounded-2xl p-5 border border-[var(--color-border)] shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
            <div class="flex justify-between items-start mb-2">
                <p class="text-xs font-bold text-[var(--color-text-muted)] uppercase tracking-wider">Total Pelanggan</p>
                <div
                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-[var(--color-text-muted)] flex items-center justify-center shrink-0">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </div>
            </div>

            {{-- <p class="text-3xl font-black text-[var(--color-text-main)]">{{ number_format($totalPelanggan, 0, ',', '.') }}
            </p> --}}

            <p class="text-3xl font-black text-blue-600 dark:text-blue-400">{{ number_format($totalPelanggan, 0, ',', '.') }}
            </p>
            <p class="text-xs text-slate-400 mt-1">Terdaftar</p>
        </div>

        <!-- Card 6 -->
        <div
            class="bg-gradient-to-br from-slate-50 to-white dark:from-slate-900 dark:to-slate-900/80 rounded-2xl p-5 border border-[var(--color-border)] shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
            <div class="flex justify-between items-start mb-2">
                <p class="text-xs font-bold text-[var(--color-text-muted)] uppercase tracking-wider">Pendapatan</p>
                <div
                    class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-[var(--color-text-muted)] flex items-center justify-center shrink-0">
                    <i data-lucide="bar-chart" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-xl lg:text-2xl font-black text-blue-600 dark:text-blue-400 truncate"
                title="Rp {{ number_format($totalPendapatan, 0, ',', '.') }}">Rp
                {{ number_format($totalPendapatan, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-400 mt-1">Semua waktu</p>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-6">

        <!-- Left Col (Transactions) -->
        <div class="md:col-span-2 lg:col-span-3">
            <div
                class="bg-[var(--color-bg-light)] rounded-2xl border border-[var(--color-border)] shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-[var(--color-border)] flex justify-between items-center">
                    <div>
                        <h2 class="text-lg font-bold text-[var(--color-text-main)]">Transaksi Terbaru</h2>
                        <p class="text-xs text-[var(--color-text-muted)]">7 transaksi terakhir</p>
                    </div>
                    @if(in_array(auth()->user()->level?->level_name, ['Administrator', 'Operator']))
                    <a href="{{ route('transaction.index') }}"
                        class="text-sm font-semibold text-[var(--color-primary)] hover:text-emerald-700 flex items-center gap-1 transition-colors">
                        Lihat semua <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="text-xs font-bold text-[var(--color-primary)] uppercase tracking-wider bg-[var(--color-bg-muted)]/50 border-b border-[var(--color-border)]">
                                <th class="py-4 px-6 w-3/12">Kode Order</th>
                                <th class="py-4 px-6 w-3/12">Pelanggan</th>
                                <th class="py-4 px-6 w-2/12">Total</th>
                                <th class="py-4 px-6 w-2/12">Tgl Order</th>
                                <th class="py-4 px-6 w-2/12">Status</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($transaksiTerbaru as $order)
                                <tr class="hover:bg-[var(--color-bg-muted)]/50 transition-colors group">
                                    <td class="py-4 px-6">
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-600 border border-blue-100 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30">
                                            {{ $order->order_code }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-[var(--color-text-main)] font-medium">
                                        {{ $order->customer?->customer_name ?? 'Pelanggan Tidak Diketahui' }}
                                    </td>
                                    <td class="py-4 px-6 font-bold text-[var(--color-primary)]">
                                        Rp {{ number_format($order->total, 0, ',', '.') }}
                                    </td>
                                    <td class="py-4 px-6 text-[var(--color-text-muted)] text-xs">
                                        {{ \Carbon\Carbon::parse($order->order_date)->format('j/n/Y') }}
                                    </td>
                                    <td class="py-4 px-6">
                                        @if ($order->pickup)
                                            <span
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-600 border border-emerald-100 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30">
                                                <i data-lucide="check-circle" class="w-3 h-3"></i> Diambil
                                            </span>
                                        @elseif($order->order_status == 0)
                                            <span
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-600 border border-amber-100 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30">
                                                <i data-lucide="clock" class="w-3 h-3"></i> Baru
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-600 border border-blue-100 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30">
                                                <i data-lucide="play-circle" class="w-3 h-3"></i> Proses
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-10 text-center text-slate-400">Belum ada transaksi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Col (Sidebar Widgets) -->
        <div class="md:col-span-1 lg:col-span-1 space-y-6">

            @if(in_array(auth()->user()->level?->level_name, ['Administrator', 'Operator']))
            <!-- Aksi Cepat -->
            <div class="bg-[var(--color-bg-light)] rounded-2xl border border-[var(--color-border)] shadow-sm p-6">
                <h3 class="text-sm font-bold text-[var(--color-text-main)] mb-4">Aksi Cepat</h3>
                <div class="space-y-3">
                    <a href="{{ route('transaction.create') }}"
                        class="w-full flex items-center justify-center gap-2 py-3 px-4 bg-[var(--color-primary)] text-white font-bold rounded-xl hover:bg-emerald-600 shadow-[0_4px_14px_0_rgba(16,185,129,0.39)] transition-all">
                        <i data-lucide="plus-circle" class="w-5 h-5"></i> Transaksi Baru
                    </a>
                    <a href="{{ route('pickup.index') }}"
                        class="w-full flex items-center justify-center gap-2 py-3 px-4 bg-[var(--color-bg-light)] border border-[var(--color-border)] text-[var(--color-text-main)] font-semibold rounded-xl hover:bg-[var(--color-bg-muted)] transition-colors">
                        <i data-lucide="package" class="w-5 h-5 text-[var(--color-primary)]"></i> Proses Pickup
                    </a>
                    @if(auth()->user()->level?->level_name === 'Administrator')
                    <a href="{{ route('customer.create') }}"
                        class="w-full flex items-center justify-center gap-2 py-3 px-4 bg-[var(--color-bg-light)] border border-[var(--color-border)] text-[var(--color-text-main)] font-semibold rounded-xl hover:bg-[var(--color-bg-muted)] transition-colors">
                        <i data-lucide="user-plus" class="w-5 h-5 text-[var(--color-primary)]"></i> Tambah Pelanggan
                    </a>
                    @endif
                </div>
            </div>
            @elseif(auth()->user()->level?->level_name === 'Pimpinan')
            <!-- Aksi Cepat Pimpinan -->
            <div class="bg-[var(--color-bg-light)] rounded-2xl border border-[var(--color-border)] shadow-sm p-6">
                <h3 class="text-sm font-bold text-[var(--color-text-main)] mb-4">Aksi Cepat</h3>
                <div class="space-y-3">
                    <a href="{{ route('report.index') }}"
                        class="w-full flex items-center justify-center gap-2 py-3 px-4 bg-[var(--color-primary)] text-white font-bold rounded-xl hover:bg-emerald-600 shadow-[0_4px_14px_0_rgba(16,185,129,0.39)] transition-all">
                        <i data-lucide="bar-chart-3" class="w-5 h-5"></i> Lihat Laporan Omzet
                    </a>
                </div>
            </div>
            @endif

            <!-- Info Sistem -->
            <div class="bg-[var(--color-bg-light)] rounded-2xl border border-[var(--color-border)] shadow-sm p-6">
                <h3 class="text-sm font-bold text-[var(--color-text-main)] mb-4">Info Sistem</h3>
                <div class="space-y-3">
                    <div class="flex justify-between items-center gap-3 text-sm py-1">
                        <span class="text-[var(--color-text-muted)] shrink-0">Role</span>
                        <span class="font-bold text-[var(--color-text-main)] text-right truncate">{{ auth()->user()->level?->level_name ?? 'User' }}</span>
                    </div>
                    <div class="flex justify-between items-center gap-3 text-sm py-1">
                        <span class="text-[var(--color-text-muted)] shrink-0">Login sebagai</span>
                        <span class="font-medium text-[var(--color-text-main)] text-right truncate" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</span>
                    </div>
                    <div class="flex justify-between items-center gap-3 text-sm py-1">
                        <span class="text-[var(--color-text-muted)] shrink-0">Versi</span>
                        <span class="font-bold text-[var(--color-primary)] text-right">LaundrySync v2.0</span>
                    </div>
                </div>
            </div>

        </div>
    </div>
    </div> <!-- Tutup id="dashboard-content" -->
    
    <script>
        // Silent Real-Time Update via AJAX
        setInterval(() => {
            fetch(window.location.href, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContent = doc.querySelector('#dashboard-content');
                if (newContent) {
                    document.querySelector('#dashboard-content').innerHTML = newContent.innerHTML;
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                }
            })
            .catch(error => console.error('Gagal mengambil pembaruan real-time:', error));
        }, 10000); // 10 detik sekali
    </script>
@endsection
