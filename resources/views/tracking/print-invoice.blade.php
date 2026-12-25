<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota - {{ $order->order_code }}</title>
    <style>
        /* CSS KHUSUS CETAK THERMAL (NOTA) */
        @page {
            margin: 0;
            size: auto;
        }
        
        body {
            font-family: 'Courier New', Courier, monospace;
            background-color: #f0f0f0;
            margin: 0;
            padding: 20px;
            color: #000;
            font-size: 12px;
            line-height: 1.2;
        }

        .receipt-box {
            width: 80mm; /* Standard 80mm thermal paper */
            margin: 0 auto;
            background: #ffffff;
            padding: 10px;
            box-shadow: 0 0 5px rgba(0, 0, 0, 0.2);
        }

        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        
        .divider {
            border-top: 1px dashed #000;
            margin: 8px 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        td {
            vertical-align: top;
            padding: 2px 0;
        }

        .title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .subtitle {
            font-size: 12px;
            margin-bottom: 2px;
        }

        /* MEDIA PRINT */
        @media print {
            body {
                background-color: transparent;
                padding: 0;
                margin: 0;
            }
            .receipt-box {
                box-shadow: none;
                width: 100%; /* Take full width of paper */
                max-width: 80mm;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }

        .btn-print {
            display: block;
            width: 100%;
            max-width: 80mm;
            margin: 0 auto 20px auto;
            background-color: #3b82f6;
            color: white;
            padding: 10px;
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            border-radius: 5px;
            cursor: pointer;
            border: none;
            font-family: sans-serif;
        }
    </style>
</head>
<body onload="window.print()">

    <button class="no-print btn-print" onclick="window.print()">Cetak Nota</button>

    <div class="receipt-box">
        <div class="text-center">
            <div class="title">LAUNDRYSYNC</div>
            <div class="subtitle">Jl. Jenderal Sudirman No. 123</div>
            <div class="subtitle">Jakarta Pusat</div>
            <div class="subtitle">Telp: (021) 1234567</div>
        </div>
        
        <div class="divider"></div>
        
        <table>
            <tr>
                <td style="width: 25%;">No</td>
                <td>: {{ $order->order_code }}</td>
            </tr>
            <tr>
                <td>Tgl</td>
                <td>: {{ \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <td>Kasir</td>
                <td>: {{ $operatorName }}</td>
            </tr>
            <tr>
                <td>Plg</td>
                <td>: {{ substr($order->customer?->customer_name ?? '-', 0, 15) }}{{ strlen($order->customer?->customer_name ?? '-') > 15 ? '...' : '' }}</td>
            </tr>
        </table>
        
        <div class="divider"></div>
        
        <table>
            @php $subtotalCalculated = 0; @endphp
            @foreach($order->details as $detail)
            @php $subtotalCalculated += $detail->subtotal; @endphp
            <tr>
                <td colspan="3" class="font-bold">{{ $detail->service?->service_name ?? 'Layanan' }}</td>
            </tr>
            <tr>
                <td style="width: 25%;">{{ $detail->qty }} Kg</td>
                <td style="width: 35%;">x {{ number_format($detail->service?->price ?? 0, 0, ',', '.') }}</td>
                <td style="width: 40%;" class="text-right">{{ number_format($detail->subtotal, 0, ',', '.') }}</td>
            </tr>
            @endforeach
        </table>
        
        <div class="divider"></div>
        
        <table>
            <tr>
                <td class="font-bold">Subtotal</td>
                <td class="text-right">{{ number_format($subtotalCalculated, 0, ',', '.') }}</td>
            </tr>
            @if($order->tax > 0)
            <tr>
                <td>Pajak</td>
                <td class="text-right">{{ number_format($order->tax, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr>
                <td class="font-bold" style="font-size: 14px;">TOTAL</td>
                <td class="text-right font-bold" style="font-size: 14px;">{{ number_format($order->total, 0, ',', '.') }}</td>
            </tr>
        </table>
        
        <div class="divider"></div>
        
        @if($isLunas)
        <table>
            <tr>
                <td style="width: 40%;">Status</td>
                <td class="text-right font-bold">LUNAS</td>
            </tr>
            @if(isset($paymentMethod))
            <tr>
                <td>Metode</td>
                <td class="text-right">{{ $paymentMethod }}</td>
            </tr>
            @endif
            <tr>
                <td>Tunai</td>
                <td class="text-right">{{ number_format($order->order_pay, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Kembali</td>
                <td class="text-right">{{ number_format($order->order_change, 0, ',', '.') }}</td>
            </tr>
        </table>
        @else
        <div class="text-center font-bold" style="font-size: 14px; margin: 5px 0;">
            *** BELUM LUNAS ***
        </div>
        @endif
        
        <div class="divider"></div>
        
        <div class="text-center" style="font-size: 10px; margin-top: 10px;">
            <p style="margin: 2px 0;">Terima kasih atas kunjungan Anda.</p>
            <p style="margin: 2px 0;">Cucian tidak diambil >30 hari di luar tanggung jawab kami.</p>
        </div>
    </div>

</body>
</html>
