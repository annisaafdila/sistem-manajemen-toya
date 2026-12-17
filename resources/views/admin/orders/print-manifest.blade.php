<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Antar Harian ({{ $date }}) — TOYA+</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            padding: 20px;
            font-size: 12.5px;
        }
        .sheet {
            max-width: 1000px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 24px;
        }
        .no-print {
            max-width: 1000px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .btn {
            padding: 8px 14px;
            background: #005b9f;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            font-size: 12.5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 8px;
            text-align: left;
            vertical-align: top;
        }
        th { background: #f8fafc; font-weight: 700; }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none; }
            .sheet { border: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <form action="{{ route('admin.orders.print-manifest') }}" method="GET" style="display:flex;gap:8px;align-items:center;">
            <label style="font-weight:700;">Tanggal Antar:</label>
            <input type="date" name="date" value="{{ $date }}" style="padding:6px 10px;border:1px solid #cbd5e1;border-radius:6px;">
            <input type="text" name="courier" value="{{ $courier }}" placeholder="Filter Nama Kurir (Opsional)" style="padding:6px 10px;border:1px solid #cbd5e1;border-radius:6px;">
            <button type="submit" class="btn">Tampilkan</button>
        </form>
        <div style="display:flex;gap:8px;">
            <a href="{{ route('admin.orders.index') }}" class="btn" style="background:#475569;">&larr; Kembali</a>
            <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="sheet">
        <div style="display:flex;justify-content:space-between;border-bottom:2px solid #0f172a;padding-bottom:12px;">
            <div>
                <h1 style="font-size:18px;color:#005b9f;">DAFTAR ANTAR HARIAN & REKAP KURIR — TOYA+</h1>
                <div>Alamat Depot: {{ $settings['depot_address'] ?? 'Jl. Wayu, Cilacap Utara' }}</div>
            </div>
            <div style="text-align:right;">
                <div><strong>Tanggal Pengantaran:</strong> {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</div>
                <div><strong>Kurir:</strong> {{ $courier ?: 'Semua Kurir' }}</div>
                <div><strong>Total Alamat:</strong> {{ $orders->count() }} pesanan ({{ $orders->sum('quantity') }} galon)</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width:32px;">No</th>
                    <th>Kode & Pelanggan</th>
                    <th>Desa & Alamat Lengkap</th>
                    <th>Isi Ulang</th>
                    <th>Kemasan</th>
                    <th>Total Galon</th>
                    <th>Tagihan & Metode</th>
                    <th>Galon Kosong Kembali</th>
                    <th>Paraf Penerima</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $idx => $order)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $order->order_number }}</strong>
                            @if($order->courier_name && $order->courier_name !== 'Belum ditentukan')
                                <br><span style="font-size:11px;color:#005b9f;font-weight:700;">Kurir: {{ $order->courier_name }}</span>
                            @endif
                            <br>
                            {{ $order->customer_name }}<br>
                            WA: {{ $order->customer_phone }}
                        </td>
                        <td>
                            <strong>{{ $order->service_area ?: '-' }}</strong><br>
                            {{ $order->address }}
                            @if($order->landmark)
                                <br><em>Patokan: {{ $order->landmark }}</em>
                            @endif
                        </td>
                        <td style="text-align:center;">{{ $order->qty_isi_ulang }}</td>
                        <td style="text-align:center;">{{ $order->qty_galon_baru }}</td>
                        <td style="text-align:center;font-weight:700;">{{ $order->quantity }}</td>
                        <td>
                            <strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong><br>
                            {{ strtoupper($order->payment_method) }} ({{ $order->payment_status === 'lunas' ? 'LUNAS' : 'TAGIH DI TEMPAT' }})
                        </td>
                        <td style="text-align:center;">....... gln</td>
                        <td></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align:center;padding:24px;">Tidak ada jadwal pengantaran untuk tanggal ini.</td>
                    </tr>
                @endforelse
            </tbody>
            @if($orders->isNotEmpty())
                <tfoot>
                    <tr style="background:#f8fafc;font-weight:700;">
                        <td colspan="3" style="text-align:right;">TOTAL MUATAN & TAGIHAN:</td>
                        <td style="text-align:center;">{{ $orders->sum('qty_isi_ulang') }}</td>
                        <td style="text-align:center;">{{ $orders->sum('qty_galon_baru') }}</td>
                        <td style="text-align:center;">{{ $orders->sum('quantity') }}</td>
                        <td>Rp {{ number_format($orders->sum('total'), 0, ',', '.') }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</body>
</html>
