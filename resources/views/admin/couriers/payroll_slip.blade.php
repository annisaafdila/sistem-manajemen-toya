<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slip Upah - {{ $courierName }} - {{ $monthName }} {{ $year }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            padding: 30px 15px;
            font-size: 13px;
            line-height: 1.5;
        }
        .slip-actions-bar {
            max-width: 680px;
            margin: 0 auto 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .btn-print {
            background: #1d6fe8;
            color: #ffffff;
            border: none;
            padding: 10px 20px;
            font-size: 13px;
            font-weight: 700;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 6px rgba(29, 111, 232, 0.25);
            transition: background 0.15s;
        }
        .btn-print:hover {
            background: #1557b0;
        }
        .btn-back {
            background: #ffffff;
            color: #475569;
            border: 1px solid #cbd5e1;
            padding: 9px 16px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-back:hover {
            background: #f8fafc;
        }

        .slip-container {
            max-width: 680px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 36px 40px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }

        /* Header Slip */
        .slip-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 18px;
            margin-bottom: 20px;
        }
        .depot-logo-wrap img {
            max-height: 48px;
            width: auto;
            object-fit: contain;
        }
        .depot-info {
            text-align: right;
        }
        .depot-name {
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.02em;
        }
        .depot-meta {
            font-size: 11.5px;
            color: #64748b;
            margin-top: 2px;
        }

        .slip-title-box {
            text-align: center;
            margin-bottom: 24px;
        }
        .slip-title {
            font-size: 16px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #0f172a;
        }
        .slip-period {
            font-size: 13px;
            font-weight: 600;
            color: #1d6fe8;
            margin-top: 3px;
        }

        /* Grid Data Pengantar */
        .courier-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px 24px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 24px;
            font-size: 12.5px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
        }
        .info-label {
            color: #64748b;
        }
        .info-val {
            font-weight: 700;
            color: #0f172a;
            text-align: right;
        }

        /* Rincian Upah Table */
        .wage-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        .wage-table th {
            text-align: left;
            padding: 8px 12px;
            background: #f1f5f9;
            color: #475569;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }
        .wage-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 12.5px;
        }
        .wage-table tr.section-head td {
            background: #fafafa;
            font-weight: 700;
            color: #1e293b;
            font-size: 12px;
            padding: 6px 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        .text-right {
            text-align: right !important;
        }

        /* Highlight Net Wage */
        .net-wage-box {
            background: #eff6ff;
            border: 1.5px solid #bfdbfe;
            border-radius: 10px;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .net-wage-label {
            font-size: 13px;
            font-weight: 700;
            color: #1e40af;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .net-wage-note {
            font-size: 11px;
            color: #3b82f6;
            margin-top: 2px;
        }
        .net-wage-val {
            font-size: 22px;
            font-weight: 800;
            color: #1d4ed8;
            letter-spacing: -0.02em;
        }

        /* Signatures */
        .signatures-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
        }
        .sig-col {
            padding-top: 10px;
        }
        .sig-space {
            height: 65px;
        }
        .sig-name {
            font-weight: 700;
            color: #0f172a;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            display: inline-block;
            min-width: 170px;
        }
        .sig-title {
            font-size: 11px;
            color: #64748b;
            margin-top: 2px;
        }

        .slip-footer-note {
            margin-top: 25px;
            padding-top: 15px;
            border-top: 1px dashed #e2e8f0;
            text-align: center;
            font-size: 10.5px;
            color: #94a3b8;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .slip-actions-bar {
                display: none !important;
            }
            .slip-container {
                border: none;
                box-shadow: none;
                padding: 10px 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

    <div class="slip-actions-bar">
        <a href="{{ route('admin.couriers.index', ['tab' => 'rekap', 'month' => $month, 'year' => $year]) }}" class="btn-back">
            &larr; Kembali ke Daftar Pengantar
        </a>
        <button type="button" class="btn-print" onclick="window.print()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            <span>Cetak Slip Upah (Print)</span>
        </button>
    </div>

    <div class="slip-container">
        <!-- Header Usaha -->
        <div class="slip-header">
            <div class="depot-logo-wrap">
                <img src="{{ asset($appLogo) }}" alt="{{ $depotName }}">
            </div>
            <div class="depot-info">
                <div class="depot-name">{{ $depotName }}</div>
                <div class="depot-meta">{{ $depotAddress }}</div>
                <div class="depot-meta">WhatsApp / CS: {{ $depotPhone }}</div>
            </div>
        </div>

        <!-- Judul Dokumen -->
        <div class="slip-title-box">
            <h1 class="slip-title">Slip Upah &amp; Gaji Pengantar</h1>
            <div class="slip-period">Periode: {{ $monthName }} {{ $year }}</div>
        </div>

        <!-- Informasi Pengantar -->
        <div class="courier-info-grid">
            <div class="info-row">
                <span class="info-label">Nama Pengantar:</span>
                <span class="info-val">{{ $courierName }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Nomor Dokumen:</span>
                <span class="info-val">SLIP/{{ $year }}/{{ str_pad($month, 2, '0', STR_PAD_LEFT) }}/{{ $courier?->id ? str_pad($courier->id, 3, '0', STR_PAD_LEFT) : '001' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Jabatan / Peran:</span>
                <span class="info-val">{{ $courier?->role_title ?? 'Pengantar Galon' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Tanggal Cetak:</span>
                <span class="info-val">{{ now()->translatedFormat('d F Y') }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Kendaraan:</span>
                <span class="info-val">{{ $courier?->vehicle_info ?? 'Motor Roda 2' }}</span>
            </div>
        </div>

        <!-- Tabel Rincian Upah -->
        <table class="wage-table">
            <thead>
                <tr>
                    <th style="width: 55%;">Komponen Pendapatan &amp; Potongan</th>
                    <th style="width: 20%;" class="text-right">Volume / Kuantitas</th>
                    <th style="width: 25%;" class="text-right">Jumlah (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <!-- Bagian 1: Komisi Antar -->
                <tr class="section-head">
                    <td colspan="3">A. KOMISI PENGANTARAN AIR GALON</td>
                </tr>
                <tr>
                    <td>
                        <strong>Komisi Pengantaran Galon Selesai</strong>
                        <div style="font-size:11px;color:#64748b;margin-top:2px;">
                            Tarif standar: Rp {{ number_format($ratePerGallon, 0, ',', '.') }} per galon terkirim
                        </div>
                    </td>
                    <td class="text-right">
                        <strong>{{ number_format($totalGallons, 0, ',', '.') }}</strong> galon
                        <div style="font-size:11px;color:#64748b;">{{ $totalOrders }} pengantaran</div>
                    </td>
                    <td class="text-right" style="font-weight: 700; color:#0f172a;">
                        Rp {{ number_format($baseWage, 0, ',', '.') }}
                    </td>
                </tr>

                <!-- Bagian 2: Tambahan Upah -->
                <tr class="section-head">
                    <td colspan="3">B. TAMBAHAN PENDAPATAN / BONUS (+)</td>
                </tr>
                @forelse($additions as $add)
                    <tr>
                        <td style="padding-left: 20px;">
                            + {{ $add['title'] ?? 'Tambahan' }}
                        </td>
                        <td class="text-right" style="color:#64748b;font-size:11.5px;">Tambahan</td>
                        <td class="text-right" style="font-weight: 600; color:#16a34a;">
                            + Rp {{ number_format($add['amount'] ?? 0, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="padding-left: 20px; color:#94a3b8; font-style:italic;">
                            Tidak ada tambahan pendapatan pada periode ini.
                        </td>
                    </tr>
                @endforelse
                @if(!empty($additions))
                    <tr style="background:#f8fafc;font-weight:700;">
                        <td colspan="2" style="text-align:right;">Subtotal Tambahan (+):</td>
                        <td class="text-right" style="color:#16a34a;">+ Rp {{ number_format($totalAdditions, 0, ',', '.') }}</td>
                    </tr>
                @endif

                <!-- Bagian 3: Potongan Upah -->
                <tr class="section-head">
                    <td colspan="3">C. POTONGAN / KASBON (-)</td>
                </tr>
                @forelse($deductions as $ded)
                    <tr>
                        <td style="padding-left: 20px;">
                            - {{ $ded['title'] ?? 'Potongan' }}
                        </td>
                        <td class="text-right" style="color:#64748b;font-size:11.5px;">Potongan</td>
                        <td class="text-right" style="font-weight: 600; color:#dc2626;">
                            - Rp {{ number_format($ded['amount'] ?? 0, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="padding-left: 20px; color:#94a3b8; font-style:italic;">
                            Tidak ada potongan gaji pada periode ini.
                        </td>
                    </tr>
                @endforelse
                @if(!empty($deductions))
                    <tr style="background:#f8fafc;font-weight:700;">
                        <td colspan="2" style="text-align:right;">Subtotal Potongan (-):</td>
                        <td class="text-right" style="color:#dc2626;">- Rp {{ number_format($totalDeductions, 0, ',', '.') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <!-- Highlight Total Bersih -->
        <div class="net-wage-box">
            <div>
                <div class="net-wage-label">Total Upah Bersih Diterima (Take Home Pay)</div>
                <div class="net-wage-note">Komisi Galon + Total Tambahan - Total Potongan</div>
            </div>
            <div class="net-wage-val">
                Rp {{ number_format($netWage, 0, ',', '.') }}
            </div>
        </div>

        @if(!empty($payroll?->notes))
            <div style="font-size:11.5px;color:#475569;margin-bottom:20px;background:#f8fafc;padding:10px 14px;border-radius:6px;border-left:3px solid #cbd5e1;">
                <strong>Catatan:</strong> {{ $payroll->notes }}
            </div>
        @endif

        <!-- Tanda Tangan -->
        <div class="signatures-row">
            <div class="sig-col">
                <div>Penerima Upah / Pengantar,</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $courierName }}</div>
                <div class="sig-title">Staff Pengantar TOYA+</div>
            </div>
            <div class="sig-col">
                <div>Yang Menyerahkan,</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $payroll?->created_by ?? 'Kasir / Pengelola' }}</div>
                <div class="sig-title">Pengelola Depot TOYA+</div>
            </div>
        </div>

        <div class="slip-footer-note">
            Dokumen ini dicetak otomatis dari Sistem Manajemen Operasional {{ $depotName }} pada {{ now()->translatedFormat('d F Y, H:i') }} WIB.
        </div>
    </div>

</body>
</html>
