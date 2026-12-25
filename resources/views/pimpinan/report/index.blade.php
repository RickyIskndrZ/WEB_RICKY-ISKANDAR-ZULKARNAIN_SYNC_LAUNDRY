@extends('layouts.app')

@section('title', 'Laporan Omzet - LaundrySync')

@section('content')
<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-end gap-4 print:hidden">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-text-main)] tracking-tight">Laporan Keuangan</h1>
        <p class="text-[var(--color-text-muted)] mt-1 text-sm">Riwayat transaksi selesai dan ringkasan omzet.</p>
    </div>

</div>
<div class="hidden print:block mb-6">
    <h1 class="text-2xl font-bold text-black">Laporan Keuangan</h1>
    <p class="text-gray-600">
        @if(request('start_date') && request('end_date'))
            Periode: {{ \Carbon\Carbon::parse(request('start_date'))->format('d M Y') }} - {{ \Carbon\Carbon::parse(request('end_date'))->format('d M Y') }}
        @else
            Semua Periode
        @endif
    </p>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
    <div class="card bg-[var(--color-bg-light)] relative overflow-hidden">
        <div class="flex flex-col h-full justify-between">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-500/15 text-blue-500 dark:text-blue-400 flex items-center justify-center">
                        <i data-lucide="bar-chart-2" class="w-5 h-5"></i>
                    </div>
                    <p class="text-sm font-medium text-[var(--color-text-muted)]">Rata-rata Penjualan</p>
                </div>
            </div>
            
            <div>
                <p class="text-2xl font-bold text-[var(--color-text-main)] mb-1" id="avgSalesText">Rp 0</p>
                <p class="text-xs text-[var(--color-text-muted)]" id="avgSalesLabel">Per Hari</p>
            </div>
            
            <div class="mt-4 flex gap-1 bg-slate-100 dark:bg-slate-800 p-1 rounded-lg border border-[var(--color-border)] shadow-inner">
                <button class="avg-toggle-btn flex-1 px-2 py-1 text-xs font-medium rounded-md transition-all shadow-sm bg-[var(--color-primary)] text-white" data-mode="harian" onclick="updateAvg('harian')">Hari</button>
                <button class="avg-toggle-btn flex-1 px-2 py-1 text-xs font-medium rounded-md transition-all bg-transparent text-[var(--color-text-muted)] hover:bg-slate-200 dark:hover:bg-slate-700" data-mode="mingguan" onclick="updateAvg('mingguan')">Pekan</button>
                <button class="avg-toggle-btn flex-1 px-2 py-1 text-xs font-medium rounded-md transition-all bg-transparent text-[var(--color-text-muted)] hover:bg-slate-200 dark:hover:bg-slate-700" data-mode="bulanan" onclick="updateAvg('bulanan')">Bulan</button>
                <button class="avg-toggle-btn flex-1 px-2 py-1 text-xs font-medium rounded-md transition-all bg-transparent text-[var(--color-text-muted)] hover:bg-slate-200 dark:hover:bg-slate-700" data-mode="tahunan" onclick="updateAvg('tahunan')">Tahun</button>
            </div>
        </div>
    </div>

    <div class="card bg-gradient-to-br from-[var(--color-primary)] to-emerald-600 text-white border-0">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-[var(--color-bg-light)]/20 flex items-center justify-center">
                <i data-lucide="wallet" class="w-6 h-6 text-white"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-emerald-100">Total Omzet</p>
                <p class="text-3xl font-bold">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
    
    <div class="card bg-[var(--color-bg-light)]">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-500/15 text-blue-500 dark:text-blue-400 flex items-center justify-center">
                <i data-lucide="check-circle" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="text-sm font-medium text-[var(--color-text-muted)]">Total Transaksi Selesai</p>
                <p class="text-2xl font-bold text-[var(--color-text-main)]">{{ $orders->total() }} Transaksi</p>
            </div>
        </div>
    </div>
</div>

<div class="card p-0 mb-6 print:hidden">
    <div class="p-5 border-b border-[var(--color-border)] flex flex-col sm:flex-row justify-between items-start sm:items-center bg-[var(--color-bg-muted)]/50 gap-4">
        <div>
            <h2 class="font-semibold text-[var(--color-text-main)] flex items-center gap-2">
                <i data-lucide="trending-up" class="w-5 h-5 text-emerald-500"></i> Tren Pendapatan
            </h2>
        </div>
        
        <!-- Toggle Buttons -->
        <div class="flex sm:inline-flex w-full sm:w-auto bg-slate-100 dark:bg-slate-800 p-1 rounded-lg border border-[var(--color-border)] shadow-inner">
            <button class="chart-toggle-btn flex-1 sm:flex-none px-2 sm:px-4 py-1.5 text-xs sm:text-sm font-medium rounded-md transition-all shadow-sm bg-[var(--color-primary)] text-white" data-mode="harian" onclick="initChart('harian')">Harian</button>
            <button class="chart-toggle-btn flex-1 sm:flex-none px-2 sm:px-4 py-1.5 text-xs sm:text-sm font-medium rounded-md transition-all bg-transparent text-[var(--color-text-muted)] hover:bg-slate-200 dark:hover:bg-slate-700" data-mode="mingguan" onclick="initChart('mingguan')">Mingguan</button>
            <button class="chart-toggle-btn flex-1 sm:flex-none px-2 sm:px-4 py-1.5 text-xs sm:text-sm font-medium rounded-md transition-all bg-transparent text-[var(--color-text-muted)] hover:bg-slate-200 dark:hover:bg-slate-700" data-mode="bulanan" onclick="initChart('bulanan')">Bulanan</button>
            <button class="chart-toggle-btn flex-1 sm:flex-none px-2 sm:px-4 py-1.5 text-xs sm:text-sm font-medium rounded-md transition-all bg-transparent text-[var(--color-text-muted)] hover:bg-slate-200 dark:hover:bg-slate-700" data-mode="tahunan" onclick="initChart('tahunan')">Tahunan</button>
        </div>
    </div>
    
    <div class="p-5">
        <div class="relative h-[450px] w-full">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>
</div>

<div class="card overflow-hidden p-0">
    <div class="p-5 border-b border-[var(--color-border)] flex flex-col md:flex-row justify-between items-start md:items-center bg-[var(--color-bg-muted)]/50 gap-4">
        <h2 class="font-semibold text-[var(--color-text-main)]">Detail Riwayat Transaksi</h2>
        
        <div class="flex flex-wrap items-center gap-3">
            <form action="{{ route('report.index') }}" method="GET" class="flex flex-wrap items-center gap-2 print:hidden">
                <div class="flex items-center bg-[var(--color-bg-light)] rounded-lg px-3 py-1.5 border border-[var(--color-border)]">
                    <i data-lucide="calendar" class="w-4 h-4 text-slate-400 mr-2"></i>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" class="bg-transparent border-0 p-0 text-xs focus:ring-0 text-[var(--color-text-main)] w-auto" required>
                    <span class="text-slate-400 mx-2 text-xs font-semibold">-</span>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="bg-transparent border-0 p-0 text-xs focus:ring-0 text-[var(--color-text-main)] w-auto" required>
                </div>
                <button type="submit" class="btn-primary text-xs py-1.5 px-3 flex items-center gap-1.5 rounded-lg">
                    <i data-lucide="filter" class="w-4 h-4"></i> Filter
                </button>
            </form>
            
            @if(auth()->user()->level?->level_name === 'Administrator')
            <form action="{{ route('report.reset') }}" method="POST" class="print:hidden" onsubmit="return confirm('PERINGATAN BAHAYA: Apakah Anda yakin ingin mereset/menghapus SEMUA data riwayat transaksi? Tindakan ini akan mengosongkan laporan omzet dan tidak dapat dibatalkan!')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-secondary text-xs py-1.5 px-3 flex items-center gap-1.5 rounded-lg text-rose-600 border-rose-200 hover:bg-rose-50 transition-colors" title="Reset (Hapus Semua) Riwayat">
                    <i data-lucide="trash-2" class="w-4 h-4"></i> Reset Data
                </button>
            </form>
            @endif

            <a href="{{ route('report.print', request()->query()) }}" target="_blank" class="btn-secondary text-xs py-1.5 px-3 flex items-center gap-1.5 print:hidden">
                <i data-lucide="printer" class="w-4 h-4"></i> Cetak Dokumen
            </a>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[var(--color-bg-muted)] border-b border-[var(--color-border)] text-sm text-[var(--color-text-muted)]">
                    <th class="py-3 px-6 font-medium">Tanggal Selesai (Pickup)</th>
                    <th class="py-3 px-6 font-medium">Kode Order</th>
                    <th class="py-3 px-6 font-medium">Pelanggan</th>
                    <th class="py-3 px-6 font-medium text-right">Nilai Transaksi (Rp)</th>
                    @if(in_array(auth()->user()->level?->level_name, ['Administrator', 'Operator']))
                    <th class="py-3 px-6 font-medium text-center print:hidden">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="text-sm">
                @forelse($orders as $order)
                <tr class="border-b border-slate-100 dark:border-slate-800 last:border-0 hover:bg-[var(--color-bg-muted)]/50 transition-colors">
                    <td class="py-4 px-6 text-[var(--color-text-muted)]">{{ optional($order->pickup)->pickup_date ? \Carbon\Carbon::parse($order->pickup->pickup_date)->format('d M Y, H:i') : '-' }}</td>
                    <td class="py-4 px-6 font-medium text-[var(--color-text-main)]">{{ $order->order_code }}</td>
                    <td class="py-4 px-6">{{ $order->customer?->customer_name ?? 'Pelanggan Tidak Diketahui' }}</td>
                    <td class="py-4 px-6 text-right font-medium text-[var(--color-primary)]">{{ number_format($order->total, 0, ',', '.') }}</td>
                    @if(in_array(auth()->user()->level?->level_name, ['Administrator', 'Operator']))
                    <td class="py-4 px-6 text-center print:hidden">
                        <form action="{{ route('transaction.destroy', $order->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus/membatalkan data riwayat transaksi ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1.5 text-red-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus Riwayat">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="{{ in_array(auth()->user()->level?->level_name, ['Administrator', 'Operator']) ? 5 : 4 }}" class="py-8 text-center text-[var(--color-text-muted)]">
                        Belum ada transaksi yang selesai.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if($orders->hasPages())
    <div class="p-5 border-t border-[var(--color-border)] print:hidden">
        {{ $orders->links() }}
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const chartData = @json($chartData);
    const avgData = @json($avgData);
    let revenueChart;
    let currentChartMode = 'harian';

    function updateAvg(mode) {
        let value = avgData[mode] || 0;
        let label = 'Per Hari';
        
        if (mode === 'mingguan') label = 'Per Pekan';
        else if (mode === 'bulanan') label = 'Per Bulan';
        else if (mode === 'tahunan') label = 'Per Tahun';

        document.getElementById('avgSalesText').innerText = 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(value));
        document.getElementById('avgSalesLabel').innerText = label;

        document.querySelectorAll('.avg-toggle-btn').forEach(btn => {
            if(btn.dataset.mode === mode) {
                btn.classList.add('bg-[var(--color-primary)]', 'text-white', 'shadow-sm');
                btn.classList.remove('bg-transparent', 'text-[var(--color-text-muted)]', 'hover:bg-slate-200', 'dark:hover:bg-slate-700');
            } else {
                btn.classList.remove('bg-[var(--color-primary)]', 'text-white', 'shadow-sm');
                btn.classList.add('bg-transparent', 'text-[var(--color-text-muted)]', 'hover:bg-slate-200', 'dark:hover:bg-slate-700');
            }
        });
    }

    function initChart(mode = 'harian') {
        currentChartMode = mode;
        const isDark = document.documentElement.classList.contains('dark');
        const gridColor = isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.18)';
        const tickColor = isDark ? '#94a3b8' : '#64748b';
        const pointBg = isDark ? '#0f172a' : '#ffffff';

        const ctx = document.getElementById('revenueChart').getContext('2d');
        const data = chartData[mode];
        
        const labels = Object.keys(data);
        const values = Object.values(data);

        // Format label sumbu X berdasarkan mode agar lebih estetik
        let formattedLabels = labels.map(dateStr => {
            const date = new Date(dateStr);
            if (isNaN(date)) return dateStr;

            if (mode === 'harian') {
                // Contoh: 10 Jun
                return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
            } else if (mode === 'mingguan') {
                // Contoh: Pekan 10 Jun
                return 'Pekan ' + date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
            } else if (mode === 'bulanan') {
                // Contoh: Jun 2026
                return date.toLocaleDateString('id-ID', { month: 'short', year: 'numeric' });
            } else if (mode === 'tahunan') {
                // Contoh: 2026
                return date.getFullYear().toString();
            }
            return dateStr;
        });

        // Buat Gradient untuk area bawah garis (Glassmorphism effect)
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(16, 185, 129, 0.4)'); // emerald-500 transparan
        gradient.addColorStop(1, 'rgba(16, 185, 129, 0.0)'); // pudar ke bawah

        // Hancurkan grafik lama jika ada
        if (revenueChart) {
            revenueChart.destroy();
        }

        revenueChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: formattedLabels,
                datasets: [{
                    label: 'Omzet (Rp)',
                    data: values,
                    borderColor: '#10b981', // emerald-500
                    backgroundColor: gradient,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4, // Kurva mulus
                    pointBackgroundColor: pointBg,
                    pointBorderColor: '#10b981',
                    pointBorderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 6,
                    pointHoverBackgroundColor: '#10b981',
                    pointHoverBorderColor: '#ffffff',
                    pointHoverBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)', // slate-900
                        titleColor: '#f8fafc',
                        bodyColor: '#f1f5f9',
                        titleFont: { size: 13, family: "'Inter', sans-serif", weight: 'bold' },
                        bodyFont: { size: 14, family: "'Inter', sans-serif", weight: 'bold' },
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            title: function(context) {
                                // Tampilkan label yang sudah diformat estetik pada tooltip
                                return formattedLabels[context[0].dataIndex];
                            },
                            label: function(context) {
                                let val = context.parsed.y;
                                return 'Omzet: Rp ' + new Intl.NumberFormat('id-ID').format(val);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: gridColor,
                            drawBorder: false,
                        },
                        ticks: {
                            font: { family: "'Inter', sans-serif", size: 11 },
                            color: tickColor,
                            callback: function(value) {
                                if (value >= 1000000) {
                                    return 'Rp ' + (value / 1000000) + ' Jt';
                                } else if (value >= 1000) {
                                    return 'Rp ' + (value / 1000) + ' Rb';
                                }
                                return 'Rp ' + value;
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false,
                        },
                        ticks: {
                            font: { family: "'Inter', sans-serif", size: 11 },
                            color: tickColor,
                            maxRotation: 45,
                            minRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 12 // Batasi jumlah label agar tidak menumpuk
                        }
                    }
                }
            }
        });
        
        // Update active button styling
        document.querySelectorAll('.chart-toggle-btn').forEach(btn => {
            if(btn.dataset.mode === mode) {
                btn.classList.add('bg-[var(--color-primary)]', 'text-white', 'shadow-sm');
                btn.classList.remove('bg-transparent', 'text-[var(--color-text-muted)]', 'hover:bg-slate-200', 'dark:hover:bg-slate-700');
            } else {
                btn.classList.remove('bg-[var(--color-primary)]', 'text-white', 'shadow-sm');
                btn.classList.add('bg-transparent', 'text-[var(--color-text-muted)]', 'hover:bg-slate-200', 'dark:hover:bg-slate-700');
            }
        });
    }

    // Initialize chart on page load and keep colors synced with dark mode toggle
    document.addEventListener('DOMContentLoaded', function() {
        initChart('harian');
        updateAvg('harian');

        const observer = new MutationObserver(() => {
            initChart(currentChartMode);
        });
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    });
</script>
@endpush
