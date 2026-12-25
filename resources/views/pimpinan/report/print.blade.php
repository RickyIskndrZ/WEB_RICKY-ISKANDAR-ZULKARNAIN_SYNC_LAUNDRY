<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Omzet - LaundrySync</title>
    <style>
        /* CSS KHUSUS UNTUK CETAK (PRINT) */
        @page {
            size: A4 portrait;
            margin: 20mm;
        }
        
        body {
            font-family: 'Times New Roman', Times, serif; /* Font resmi untuk laporan */
            font-size: 12pt;
            color: #000;
            background-color: #fff;
            margin: 0;
            padding: 0;
        }

        /* HEADER LAPORAN */
        .header {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        
        .header h1 {
            font-size: 18pt;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .header p {
            margin: 5px 0 0 0;
            font-size: 11pt;
            color: #333;
        }

        /* KONTEN UTAMA */
        .report-title {
            text-align: center;
            font-size: 14pt;
            font-weight: bold;
            margin-bottom: 5px;
            text-decoration: underline;
        }

        .report-period {
            text-align: center;
            font-size: 11pt;
            margin-bottom: 20px;
        }

        /* TABEL DATA */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        th, td {
            border: 1px solid #000;
            padding: 8px 12px;
            text-align: left;
            font-size: 11pt;
        }
        
        th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
        }

        td.text-center { text-align: center; }
        td.text-right { text-align: right; }
        
        .total-row th {
            text-align: right;
            font-size: 12pt;
        }

        /* BAGIAN TANDA TANGAN (SIGNATURE) */
        .signature-container {
            margin-top: 50px;
            width: 100%;
        }

        .signature {
            float: right;
            width: 300px;
            text-align: center;
        }

        .signature p {
            margin: 0 0 70px 0;
        }
        
        .signature .name {
            font-weight: bold;
            text-decoration: underline;
        }

        /* SEMBUNYIKAN ELEMEN SAAT TIDAK DICETAK (OPSIONAL) */
        @media print {
            .no-print {
                display: none !important;
            }
        }
        
        /* TOMBOL CETAK MANUAL DI LAYAR (SEBELUM DIPRINT) */
        .btn-print {
            display: inline-block;
            background-color: #2563eb;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            font-family: Arial, sans-serif;
            border-radius: 5px;
            margin-bottom: 20px;
            cursor: pointer;
            border: none;
        }
    </style>
</head>
<body onload="window.print()">

    <!-- Tombol ini hanya muncul di layar, akan hilang saat masuk mode print -->
    <div class="no-print" style="text-align: center; padding: 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; margin-bottom: 20px;">
        <p style="font-family: Arial; color: #64748b; margin-top: 0;">Pratinjau Cetak. Jika dialog cetak tidak muncul otomatis, klik tombol di bawah.</p>
        <button class="btn-print" onclick="window.print()">Cetak Laporan Sekarang</button>
    </div>

    <!-- HEADER SURAT/LAPORAN -->
    <div class="header">
        <h1>LAUNDRYSYNC INDONESIA</h1>
        <p>Jl. Jenderal Sudirman No. 123, Jakarta Pusat</p>
        <p>Telp: (021) 1234567 | Email: laporan@laundrysync.com</p>
    </div>

    <div class="report-title">LAPORAN OMZET TRANSAKSI</div>
    <div class="report-period">
        @if(request('start_date') && request('end_date'))
            Periode: {{ \Carbon\Carbon::parse(request('start_date'))->format('d F Y') }} s/d {{ \Carbon\Carbon::parse(request('end_date'))->format('d F Y') }}
        @else
            Periode: Keseluruhan Transaksi
        @endif
    </div>

    <!-- TABEL DATA -->
    <table>
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 20%;">Tanggal Selesai</th>
                <th style="width: 25%;">Kode Order</th>
                <th style="width: 25%;">Nama Pelanggan</th>
                <th style="width: 25%;">Total Transaksi (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $index => $order)
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="text-center">
                    {{ optional($order->pickup)->pickup_date ? \Carbon\Carbon::parse($order->pickup->pickup_date)->format('d/m/Y H:i') : \Carbon\Carbon::parse($order->updated_at)->format('d/m/Y H:i') }}
                </td>
                <td class="text-center">{{ $order->order_code }}</td>
                <td>{{ $order->customer?->customer_name ?? 'Pelanggan Tidak Diketahui' }}</td>
                <td class="text-right">{{ number_format($order->total, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-center" style="padding: 20px;">Tidak ada transaksi pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="total-row">
                <th colspan="4">TOTAL KESELURUHAN PENDAPATAN</th>
                <th class="text-right">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>

    <!-- TANDA TANGAN -->
    <div class="signature-container">
        <div class="signature">
            <p>Jakarta, {{ \Carbon\Carbon::now()->format('d F Y') }}<br>Mengetahui,</p>
            <div class="name">Pimpinan LaundrySync</div>
            <div>( _____________________ )</div>
        </div>
    </div>

</body>
</html>
