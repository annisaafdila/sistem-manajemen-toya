<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan & Keuangan TOYA+ ({{ $dateFrom }} s/d {{ $dateTo }})</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            padding: 20px;
            font-size: 12px;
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
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            margin-bottom: 18px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            text-align: left;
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
        <a href="{{ route('admin.finance.index', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'period' => 'custom']) }}" class="btn" style="background:#475569;">&larr; Kembali ke Laporan</a>
        <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <div style="display:flex;justify-content:space-between;border-bottom:2px solid #0f172a;padding-bottom:12px;margin-bottom:16px;">
            <div>
                <h1 style="font-size:18px;color:#005b9f;">LAPORAN PENJUALAN & KEUANGAN — TOYA+</h1>
                <div>{{ $settings['depot_address'] ?? 'Jl. Wayu, Cilacap Utara' }}</div>
            </div>
            <div style="text-align:right;">
                <div><strong>Periode:</strong> {{ $dateFrom }} s/d {{ $dateTo }}</div>
                <div><strong>Dicetak pada:</strong> {{ now()->format('d/m/Y H:i') }} WIB</div>
            </div>
        </div>

        @php
            $totalSales = (int) $orders->sum('total');
            $totalPaid = 0;
            $totalPiutang = 0;
            foreach ($orders as $o) {
                $rec = (int) $o->remainingReceivable();
                $totalPiutang += $rec;
                $totalPaid += max(0, (int) $o->total - $rec);
            }
            $totalExp = (int) $expenses->sum('amount');
            $labaKas = $totalPaid - $totalExp;
            $labaSetelahPiutang = ($totalPaid + $totalPiutang) - $totalExp;
        @endphp

        <div style="display:grid;grid-template-columns:repeat(6,1fr);gap:10px;margin-bottom:18px;">
            <div style="border:1px solid #cbd5e1;padding:8px 10px;border-radius:6px;background:#f8fafc;">
                <div style="font-size:11px;color:#64748b;">Total Omzet ({{ $orders->count() }} Order)</div>
                <strong style="font-size:14px;color:#0f172a;">Rp {{ number_format($totalSales, 0, ',', '.') }}</strong>
            </div>
            <div style="border:1px solid #bbf7d0;padding:8px 10px;border-radius:6px;background:#f0fdf4;">
                <div style="font-size:11px;color:#166534;">Pemasukan Real (Kas)</div>
                <strong style="font-size:14px;color:#15803d;">Rp {{ number_format($totalPaid, 0, ',', '.') }}</strong>
            </div>
            <div style="border:1px solid #fde68a;padding:8px 10px;border-radius:6px;background:#fffbeb;">
                <div style="font-size:11px;color:#92400e;">Piutang Berjalan</div>
                <strong style="font-size:14px;color:#d97706;">Rp {{ number_format($totalPiutang, 0, ',', '.') }}</strong>
            </div>
            <div style="border:1px solid #fecaca;padding:8px 10px;border-radius:6px;background:#fef2f2;">
                <div style="font-size:11px;color:#991b1b;">Total Pengeluaran</div>
                <strong style="font-size:14px;color:#b91c1c;">Rp {{ number_format($totalExp, 0, ',', '.') }}</strong>
            </div>
            <div style="border:1px solid #cbd5e1;padding:8px 10px;border-radius:6px;background:#ffffff;">
                <div style="font-size:11px;color:#64748b;">Laba Kas Real</div>
                <strong style="font-size:14px;color:{{ $labaKas >= 0 ? '#15803d' : '#b91c1c' }};">Rp {{ number_format($labaKas, 0, ',', '.') }}</strong>
            </div>
            <div style="border:1px solid #bfdbfe;padding:8px 10px;border-radius:6px;background:#eff6ff;">
                <div style="font-size:11px;color:#1e40af;">Laba Setelah Piutang</div>
                <strong style="font-size:14px;color:{{ $labaSetelahPiutang >= 0 ? '#1d4ed8' : '#b91c1c' }};">Rp {{ number_format($labaSetelahPiutang, 0, ',', '.') }}</strong>
            </div>
        </div>

        <h3 style="margin-bottom:4px;">Rincian Transaksi Penjualan</h3>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kode</th>
                    <th>Sumber</th>
                    <th>Pelanggan</th>
                    <th>Desa / Area</th>
                    <th>Galon</th>
                    <th>Metode & Status</th>
                    <th>Total (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $o)
                    @php $oRec = (int) $o->remainingReceivable(); @endphp
                    <tr>
                        <td>{{ $o->created_at ? $o->created_at->format('d/m/Y H:i') : '-' }}</td>
                        <td>
                            <strong>{{ $o->order_number }}</strong>
                            @if($o->invoice_number)
                                <div style="font-size:10px;color:#005b9f;">{{ $o->invoice_number }}</div>
                            @endif
                        </td>
                        <td>{{ $o->orderSourceLabel() }}</td>
                        <td>{{ $o->customer_name }} ({{ $o->customer_phone }})</td>
                        <td>{{ $o->service_area ?: 'Depot' }}</td>
                        <td>{{ $o->quantity }} galon</td>
                        <td>{{ strtoupper($o->payment_method) }} - {{ $o->paymentStatusLabel() }}</td>
                        <td style="font-weight:700;">
                            Rp {{ number_format($o->total, 0, ',', '.') }}
                            @if($oRec > 0)
                                <div style="font-size:10px;color:#d97706;font-weight:600;">(Piutang: Rp {{ number_format($oRec, 0, ',', '.') }})</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;padding:16px;">Tidak ada transaksi penjualan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <h3 style="margin-bottom:4px;">Rincian Pengeluaran Operasional</h3>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Keterangan</th>
                    <th>Nominal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($expenses as $e)
                    <tr>
                        <td>{{ $e->expense_date ? $e->expense_date->format('d/m/Y') : '-' }}</td>
                        <td>{{ $e->categoryLabel() }}</td>
                        <td>{{ $e->description }}</td>
                        <td style="font-weight:700;">Rp {{ number_format($e->amount, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center;padding:16px;">Tidak ada pengeluaran tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
