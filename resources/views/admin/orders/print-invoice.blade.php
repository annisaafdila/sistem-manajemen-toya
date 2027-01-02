<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota Penjualan {{ $order->ensureInvoiceNumber($petugas ?? null) }} — TOYA+</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            padding: 20px;
            font-size: 13px;
            line-height: 1.5;
        }

        .no-print {
            max-width: 800px;
            margin: 0 auto 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            background: #ffffff;
            padding: 14px 18px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06);
        }

        .no-print-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            background: #005b9f;
            color: #fff;
            border: 1px solid transparent;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            font-size: 12.5px;
            font-family: inherit;
            transition: all 0.15s ease;
        }
        .btn:hover { opacity: 0.92; }
        .btn-secondary { background: #475569; }
        .btn-wa { background: #25D366; color: #fff; }
        .btn-wa:hover { background: #1ebc59; }
        .btn-outline { background: #ffffff; color: #334155; border-color: #cbd5e1; }
        .btn-outline:hover { background: #f8fafc; border-color: #94a3b8; }
        .btn-active { background: #0a2540; color: #fff; border-color: #0a2540; font-weight: 700; }

        /* Format Standar / A5 */
        .sheet-a5 {
            max-width: 760px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 28px 32px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .header-a5 {
            display: flex;
            justify-content: space-between;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .brand-a5 { font-size: 22px; font-weight: 800; color: #005b9f; }
        .doc-title-a5 { font-size: 16px; font-weight: 800; text-align: right; }
        .meta-grid-a5 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 18px;
        }
        .box-a5 {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px;
        }
        .box-title-a5 {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: #475569;
            margin-bottom: 6px;
        }
        table.table-a5 {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        table.table-a5 th, table.table-a5 td {
            border: 1px solid #cbd5e1;
            padding: 9px 10px;
            text-align: left;
        }
        table.table-a5 th { background: #f8fafc; font-weight: 700; font-size: 12px; }
        .sign-grid-a5 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 26px;
            text-align: center;
        }
        .sign-line-a5 {
            margin-top: 50px;
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-weight: 600;
        }

        /* Format Struk Kasir Thermal (58 mm & 80 mm) */
        .sheet-thermal {
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1e293b;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.08);
            line-height: 1.48;
        }
        .sheet-thermal-58 {
            width: 320px;
            max-width: 100%;
            padding: 20px 16px;
            font-size: 11.5px;
        }
        .sheet-thermal-80 {
            width: 400px;
            max-width: 100%;
            padding: 24px 20px;
            font-size: 13px;
        }
        .thermal-center { text-align: center; }
        .thermal-divider {
            border-top: 1px dashed #cbd5e1;
            margin: 9px 0;
        }
        .thermal-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 3px;
            font-variant-numeric: tabular-nums;
        }

        /* Notifikasi Salin */
        #copyToast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #0f172a;
            color: #ffffff;
            padding: 10px 18px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.25s ease;
            pointer-events: none;
            z-index: 9999;
        }
        #copyToast.show {
            opacity: 1;
            transform: translateY(0);
        }

        /* PRINT MEDIA CSS: Didesain untuk segala jenis printer (Thermal 58mm/80mm & Standar) */
        @media print {
            @page {
                size: auto;
                margin: 0mm;
            }
            body {
                background: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }
            .no-print {
                display: none !important;
            }
            .sheet-a5 {
                border: none !important;
                padding: 10mm !important;
                box-shadow: none !important;
                max-width: 100% !important;
            }
            .sheet-thermal {
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                margin: 0 auto !important;
            }
            .sheet-thermal-58 {
                width: 100% !important;
                max-width: 48mm !important;
                padding: 2mm 1mm !important;
                font-size: 10.5px !important;
                line-height: 1.35 !important;
            }
            .sheet-thermal-80 {
                width: 100% !important;
                max-width: 72mm !important;
                padding: 3mm 2mm !important;
                font-size: 12.5px !important;
                line-height: 1.4 !important;
            }
            .thermal-divider {
                border-top: 1px dashed #000000 !important;
                margin: 6px 0 !important;
            }
            #copyToast {
                display: none !important;
            }
            /* Menjamin semua teks dan garis tajam di pemanas printer thermal */
            * {
                color: #000000 !important;
                border-color: #000000 !important;
            }
        }
    </style>
</head>
<body>
    @php
        $activeFormat = request('format', $format ?? 'thermal58');
        $isThermal = in_array($activeFormat, ['thermal58', 'thermal80'], true);
        $invoiceNum = $order->ensureInvoiceNumber($petugas ?? null);
        $invoiceDate = $order->invoice_date ? $order->invoice_date->format('d-m-Y') : now()->format('d-m-Y');
        $operator = $petugas ?? $order->operatorName();
        $waNotaUrl = $whatsappUrl ?? $order->whatsappNotaUrl($operator);
        $notaRawText = $notaMessage ?? $order->whatsappNotaMessage($operator);
        $priceIsiUlang = $order->historicalPriceIsiUlang();
        $priceGalonBaru = $order->historicalPriceGalonBaru();

        $orderDate = $order->created_at ? $order->created_at->toDateString() : now()->toDateString();
        $queueNo = \App\Models\Order::whereDate('created_at', $orderDate)
            ->where('id', '<=', $order->id)
            ->count();
        if ($queueNo <= 0) {
            $queueNo = 1;
        }

        $subIsi = (int) $order->qty_isi_ulang * $priceIsiUlang;
        $subBaru = (int) $order->qty_galon_baru * $priceGalonBaru;
        $itemsSubtotal = ($order->qty_isi_ulang > 0 || $order->qty_galon_baru > 0)
            ? ($subIsi + $subBaru)
            : max(0, (int) $order->total - (int) $order->shipping_cost);

        $payLabel = match(strtolower((string)$order->payment_method)) {
            'cod', 'tunai' => 'Cash',
            'transfer' => 'Transfer',
            'qris' => 'QRIS',
            'piutang' => 'Piutang',
            default => strtoupper((string)$order->payment_method),
        };

        $effectivePaid = ($order->payment_status === 'lunas' || $order->status === 'selesai')
            ? (int) ($order->paid_amount ?: $order->total)
            : (int) $order->effectivePaidAmount();
        $kembali = max(0, $effectivePaid - (int) $order->total);

        $depotAddress = trim((string) ($settings['receipt_address'] ?? ''))
            ?: (trim((string) ($settings['depot_address'] ?? '')) ?: 'Jl. Wayu, Tritih, Cilacap');
        $storePhone = trim((string) ($settings['receipt_phone'] ?? ''))
            ?: (trim((string) ($settings['store_phone'] ?? '')) ?: (trim((string) ($settings['admin_wa'] ?? '')) ?: '0812-0000-0000'));
        $receiptFooter = trim((string) ($settings['receipt_footer_note'] ?? ''))
            ?: 'Terima kasih telah memilih TOYA+';
        $receiptLogo = $settings['app_logo'] ?? 'images/logo-toya-transparan.png';
    @endphp

    {{-- Toolbar Navigasi & Aksi (Tidak Ikut Dicetak) --}}
    <div class="no-print">
        <div class="no-print-row">
            <div class="btn-group">
                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-secondary">
                    &larr; Detail Pesanan
                </a>
                {{-- Pilihan Format Cetak (Thermal 58mm, 80mm, A5 Standar) --}}
                <a href="{{ route('admin.orders.print-invoice', ['order' => $order, 'format' => 'thermal58']) }}"
                   class="btn {{ $activeFormat === 'thermal58' ? 'btn-active' : 'btn-outline' }}"
                   title="Ukuran mini 58mm untuk printer Bluetooth / thermal saku">
                    Struk Thermal 58 mm
                </a>
                <a href="{{ route('admin.orders.print-invoice', ['order' => $order, 'format' => 'thermal80']) }}"
                   class="btn {{ $activeFormat === 'thermal80' ? 'btn-active' : 'btn-outline' }}"
                   title="Ukuran standar kasir 80mm untuk printer POS meja">
                    Struk Thermal 80 mm
                </a>
                <a href="{{ route('admin.orders.print-invoice', ['order' => $order, 'format' => 'a5']) }}"
                   class="btn {{ $activeFormat === 'a5' ? 'btn-active' : 'btn-outline' }}"
                   title="Ukuran lembar A5 / A4 untuk printer biasa / PDF">
                    Format A5 Standar
                </a>
            </div>

            <div class="btn-group">
                {{-- Tombol Kirim ke WhatsApp --}}
                <a href="{{ $waNotaUrl }}" target="_blank" rel="noopener" class="btn btn-wa" title="Kirim nota ke WhatsApp pelanggan">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                    Kirim ke WhatsApp
                </a>

                {{-- Tombol Salin Teks Nota --}}
                <button type="button" class="btn btn-outline" onclick="copyNotaText()" title="Salin teks nota untuk WhatsApp">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    Salin Teks Nota
                </button>

                {{-- Tombol Cetak / PDF --}}
                <button type="button" class="btn" onclick="window.print()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <div style="font-size:11.5px;color:#64748b;border-top:1px dashed #e2e8f0;padding-top:8px;">
            <strong>Tips Cetak Printer Thermal (Bluetooth / USB / POS):</strong> Saat kotak dialog cetak browser muncul, pilih nama printer Anda, lalu pada <em>Margins</em> pilih <strong>"None" (Tanpa Margin)</strong> dan hilangkan centang <em>"Headers and footers"</em> agar struk tercetak pas di kertas roll tanpa terpotong.
        </div>
    </div>

    @if($isThermal)
        {{-- ================= FORMAT STRUK KASIR THERMAL (58 MM / 80 MM) ================= --}}
        <div class="sheet-thermal {{ $activeFormat === 'thermal80' ? 'sheet-thermal-80' : 'sheet-thermal-58' }}">
            <div class="thermal-center" style="margin-bottom:6px;">
                <img src="{{ asset($receiptLogo) }}" alt="TOYA+ Mata Air Pegunungan" style="max-height:44px;width:auto;margin:0 auto 10px;display:block;">
                <div style="font-size:11px;color:#475569;margin-top:2px;">{{ $depotAddress }}</div>
                <div style="font-size:11px;color:#64748b;">{{ $storePhone }}</div>
            </div>

            <div class="thermal-divider"></div>

            <div class="thermal-center" style="font-weight:700;font-size:12px;margin-bottom:4px;">
                Nota Penjualan Galon
            </div>

            <div class="thermal-row">
                <span>{{ $order->created_at ? $order->created_at->translatedFormat('d M Y') : now()->translatedFormat('d M Y') }}</span>
                <span>{{ $order->created_at ? $order->created_at->format('H:i') : now()->format('H:i') }}</span>
            </div>
            <div class="thermal-row">
                <span>Nomor Nota</span>
                <span style="font-weight:700;">{{ $invoiceNum }}</span>
            </div>
            <div class="thermal-row">
                <span>ID Pesanan</span>
                <span>{{ $order->order_number }}</span>
            </div>
            <div class="thermal-row">
                <span>Pelanggan</span>
                <span style="font-weight:600;">{{ $order->customer_name }}</span>
            </div>
            <div class="thermal-row">
                <span>Kasir</span>
                <span>{{ $operator }}</span>
            </div>
            <div class="thermal-row">
                <span>Pengantar</span>
                <span>{{ $order->courier_name ?: ($order->delivery_method === 'ambil_sendiri' ? 'Ambil Sendiri' : 'Belum ditentukan') }}</span>
            </div>

            <div class="thermal-divider"></div>

            <div class="thermal-center" style="margin:4px 0 6px;">
                <div style="font-weight:700;font-size:12px;color:#0f172a;">{{ $order->delivery_method === 'diantar' ? 'Pengantaran Kurir' : 'Ambil Sendiri di Depot' }}</div>
                @if($order->delivery_method === 'diantar')
                    <div style="font-size:11px;color:#475569;margin-top:2px;word-break:break-word;">
                        {{ $order->service_area ? '['.$order->service_area.'] ' : '' }}{{ $order->address ?: '-' }}
                        @if($order->landmark) <br><span style="font-style:italic;">Patokan: {{ $order->landmark }}</span> @endif
                    </div>
                @endif
            </div>

            @php $hasDetailed = false; @endphp
            @if($order->qty_isi_ulang > 0)
                @php $hasDetailed = true; @endphp
                <div style="margin-bottom:5px;">
                    <div style="font-weight:600;color:#0f172a;">Isi Ulang Galon</div>
                    <div class="thermal-row" style="margin-top:1px;">
                        <span>{{ $order->qty_isi_ulang }}x @ {{ number_format($priceIsiUlang, 0, ',', '.') }}</span>
                        <span>{{ number_format($subIsi, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endif

            @if($order->qty_galon_baru > 0)
                @php $hasDetailed = true; @endphp
                <div style="margin-bottom:5px;">
                    <div style="font-weight:600;color:#0f172a;">Beli Kemasan Galon</div>
                    <div class="thermal-row" style="margin-top:1px;">
                        <span>{{ $order->qty_galon_baru }}x @ {{ number_format($priceGalonBaru, 0, ',', '.') }}</span>
                        <span>{{ number_format($subBaru, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endif

            @if(! $hasDetailed)
                <div style="margin-bottom:5px;">
                    <div style="font-weight:600;color:#0f172a;">{{ $order->productSummaryText() }}</div>
                    <div class="thermal-row" style="margin-top:1px;">
                        <span>{{ $order->quantity }}x @ {{ number_format($order->unit_price, 0, ',', '.') }}</span>
                        <span>{{ number_format(max(0, $order->total - $order->shipping_cost), 0, ',', '.') }}</span>
                    </div>
                </div>
            @endif

            <div class="thermal-divider"></div>

            <div class="thermal-row">
                <span>Subtotal</span>
                <span>Rp {{ number_format($itemsSubtotal, 0, ',', '.') }}</span>
            </div>
            <div class="thermal-row">
                <span>Ongkos Kirim</span>
                <span>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
            </div>

            <div class="thermal-divider"></div>

            <div class="thermal-row" style="font-size:13.5px;font-weight:800;color:#0f172a;padding:2px 0;">
                <span>Total Belanja</span>
                <span>Rp {{ number_format($order->total, 0, ',', '.') }}</span>
            </div>

            <div class="thermal-divider"></div>

            <div class="thermal-row">
                <span>Metode ({{ $payLabel }})</span>
                <span>Rp {{ number_format($effectivePaid, 0, ',', '.') }}</span>
            </div>
            <div class="thermal-row">
                <span>Kembali</span>
                <span>Rp {{ number_format($kembali, 0, ',', '.') }}</span>
            </div>
            @if($order->remainingReceivable() > 0)
                <div class="thermal-row" style="color:#b91c1c;font-weight:700;margin-top:2px;">
                    <span>Sisa Piutang</span>
                    <span>Rp {{ number_format($order->remainingReceivable(), 0, ',', '.') }}</span>
                </div>
            @endif

            <div class="thermal-divider"></div>

            <div class="thermal-center" style="font-size:11.5px;color:#1e293b;padding-top:4px;">
                {{ $receiptFooter }}
            </div>
        </div>

    @else
        {{-- ================= FORMAT LEMBAR A5 / A4 STANDAR ================= --}}
        <div class="sheet-a5">
            <div class="header-a5">
                <div>
                    <img src="{{ asset($receiptLogo) }}" alt="TOYA+ Mata Air Pegunungan" style="max-height:44px;width:auto;margin-bottom:6px;display:block;">
                    <div>Alamat Depot: {{ $depotAddress }}</div>
                    <div>No. Telp / WA: {{ $storePhone }}</div>
                </div>
                <div class="doc-title-a5">
                    NOTA PENJUALAN GALON<br>
                    <span style="font-size:14px;color:#005b9f;">{{ $invoiceNum }}</span><br>
                    <span style="font-size:12px;font-weight:500;">Tanggal: {{ $invoiceDate }}</span><br>
                    <span style="font-size:11px;color:#64748b;">(Ref Order: {{ $order->order_number }})</span>
                </div>
            </div>

            <div class="meta-grid-a5">
                <div class="box-a5">
                    <div class="box-title-a5">Penerima / Pelanggan</div>
                    <div><strong>{{ $order->customer_name }}</strong></div>
                    <div>No. WA: {{ $order->customer_phone }}</div>
                    <div>Area: {{ $order->service_area ?: 'Depot TOYA+' }}</div>
                    <div>Alamat: {{ $order->address ?: '-' }}</div>
                    @if($order->landmark)
                        <div>Patokan: {{ $order->landmark }}</div>
                    @endif
                </div>
                <div class="box-a5">
                    <div class="box-title-a5">Informasi Transaksi & Pengiriman</div>
                    <div>Metode Terima: <strong>{{ $order->delivery_method === 'diantar' ? 'Diantar Kurir' : 'Ambil Sendiri di Depot' }}</strong></div>
                    <div>Kurir Pengantar: {{ $order->courier_name ?: 'Kurir Depot TOYA+' }}</div>
                    <div>Metode Bayar: <strong>{{ strtoupper($order->payment_method) }} ({{ $order->paymentMethodLabel() }})</strong></div>
                    <div>Status Pembayaran: <strong style="color:{{ $order->payment_status === 'lunas' ? '#166534' : '#991b1b' }};">{{ strtoupper($order->payment_status === 'lunas' ? 'LUNAS' : $order->paymentStatusLabel()) }}</strong></div>
                    <div>Petugas / Kasir: <strong>{{ $operator }}</strong></div>
                </div>
            </div>

            <table class="table-a5">
                <thead>
                    <tr>
                        <th style="width:40px;text-align:center;">No</th>
                        <th>Deskripsi Item</th>
                        <th style="text-align:center;">Jumlah</th>
                        <th style="text-align:right;">Harga Satuan</th>
                        <th style="text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @php $no = 1; $hasDetailed = false; @endphp
                    @if($order->qty_isi_ulang > 0)
                        @php $hasDetailed = true; @endphp
                        <tr>
                            <td style="text-align:center;">{{ $no++ }}</td>
                            <td>Isi Ulang (Tukar Galon Kosong)</td>
                            <td style="text-align:center;">{{ $order->qty_isi_ulang }} galon</td>
                            <td style="text-align:right;">Rp {{ number_format($priceIsiUlang, 0, ',', '.') }}</td>
                            <td style="text-align:right;">Rp {{ number_format($subIsi, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    @if($order->qty_galon_baru > 0)
                        @php $hasDetailed = true; @endphp
                        <tr>
                            <td style="text-align:center;">{{ $no++ }}</td>
                            <td>Beli Kemasan (Termasuk Isi + Wadah Galon TOYA+)</td>
                            <td style="text-align:center;">{{ $order->qty_galon_baru }} galon</td>
                            <td style="text-align:right;">Rp {{ number_format($priceGalonBaru, 0, ',', '.') }}</td>
                            <td style="text-align:right;">Rp {{ number_format($subBaru, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    @if(! $hasDetailed)
                        <tr>
                            <td style="text-align:center;">1</td>
                            <td>{{ $order->productSummaryText() }}</td>
                            <td style="text-align:center;">{{ $order->quantity }} galon</td>
                            <td style="text-align:right;">Rp {{ number_format($order->unit_price, 0, ',', '.') }}</td>
                            <td style="text-align:right;">Rp {{ number_format(max(0, $order->total - $order->shipping_cost), 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td colspan="4" style="text-align:right;font-weight:700;">Ongkos Kirim</td>
                        <td style="text-align:right;">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="4" style="text-align:right;font-weight:800;font-size:14px;">TOTAL PENJUALAN</td>
                        <td style="text-align:right;font-weight:800;font-size:14px;color:#005b9f;">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="box-a5" style="margin-bottom:14px;background:#f8fafc;">
                <strong>Catatan & Ketentuan Galon:</strong><br>
                - {{ $settings['empty_gallon_terms'] ?? 'Galon kosong diambil atau ditukar langsung oleh kurir saat pengantaran.' }}<br>
                @if($order->qty_galon_baru > 0)
                    - Terdapat <strong>{{ $order->qty_galon_baru }} galon pinjam (Beli Kemasan)</strong> pada nota ini yang wajib dikembalikan saat isi ulang berikutnya.<br>
                @endif
                - Catatan Pesanan: {{ $order->notes ?: '-' }}
            </div>

            <div class="sign-grid-a5">
                <div>
                    <div>Petugas / Kasir</div>
                    <div class="sign-line-a5">{{ $operator }}</div>
                </div>
                <div>
                    <div>Kurir Pengantar</div>
                    <div class="sign-line-a5">{{ $order->courier_name ?: 'Kurir TOYA+' }}</div>
                </div>
                <div>
                    <div>Penerima / Pelanggan</div>
                    <div class="sign-line-a5">{{ $order->customer_name }}</div>
                </div>
            </div>

            <div style="text-align:center;margin-top:24px;font-size:12px;color:#64748b;border-top:1px dashed #cbd5e1;padding-top:10px;">
                Terima kasih telah memesan di TOYA+ &bull; Layanan Air Minum Higienis Terpercaya
            </div>
        </div>
    @endif

    {{-- Elemen Tersembunyi untuk Salin Teks Nota WhatsApp --}}
    <textarea id="rawNotaText" style="display:none;">{{ $notaRawText }}</textarea>
    <div id="copyToast">Teks Nota WhatsApp berhasil disalin ke clipboard!</div>

    <script>
        function copyNotaText() {
            const text = document.getElementById('rawNotaText').value;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function() {
                    showToast();
                }).catch(function() {
                    fallbackCopy();
                });
            } else {
                fallbackCopy();
            }
        }

        function fallbackCopy() {
            const ta = document.getElementById('rawNotaText');
            ta.style.display = 'block';
            ta.select();
            document.execCommand('copy');
            ta.style.display = 'none';
            showToast();
        }

        function showToast() {
            const toast = document.getElementById('copyToast');
            toast.classList.add('show');
            setTimeout(function() {
                toast.classList.remove('show');
            }, 2500);
        }

        @if(request('autoprint') === '1')
            window.addEventListener('load', function() {
                setTimeout(function() {
                    window.print();
                }, 300);
            });
        @endif
    </script>
</body>
</html>