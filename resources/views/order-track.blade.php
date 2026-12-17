<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status Pesanan | TOYA+</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --blue: #087bd0;
            --blue-light: #e8f4fe;
            --navy: #0e2744;
            --text: #4a5e74;
            --pale: #f0f7ff;
            --border: #d9eaf8;
            --green: #16a34a;
            --green-light: #dcfce7;
            --orange: #ea580c;
            --orange-light: #fff7ed;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(160deg, #e8f4fe 0%, #f0f7ff 100%);
            color: var(--navy);
            min-height: 100vh;
            padding: 28px 16px 60px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
        }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--blue);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 16px;
            min-height: 40px;
        }
        .card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 26px 24px;
            box-shadow: 0 12px 40px rgba(8, 123, 208, 0.10);
            margin-bottom: 20px;
        }
        h1 {
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 6px;
        }
        .subtitle {
            color: var(--text);
            font-size: 13.5px;
            line-height: 1.5;
            margin-bottom: 18px;
        }
        .search-form {
            display: flex;
            gap: 10px;
        }
        .search-input {
            flex: 1;
            padding: 13px 15px;
            border: 1.5px solid var(--border);
            border-radius: 12px;
            font-family: inherit;
            font-size: 16px;
            color: var(--navy);
        }
        .search-input:focus {
            outline: none;
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(8,123,208,0.12);
        }
        .btn-search {
            background: var(--blue);
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 0 20px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            min-height: 48px;
            white-space: nowrap;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12.5px;
            font-weight: 700;
        }
        .status-badge.pending {
            background: var(--orange-light);
            color: var(--orange);
        }
        .status-badge.active {
            background: var(--blue-light);
            color: var(--blue);
        }
        .status-badge.done {
            background: var(--green-light);
            color: var(--green);
        }
        .timeline {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin: 18px 0;
        }
        .step {
            text-align: center;
            padding: 12px 8px;
            border-radius: 12px;
            background: var(--pale);
            border: 1.5px solid var(--border);
            font-size: 12px;
            font-weight: 600;
            color: var(--text);
        }
        .step.active {
            border-color: var(--blue);
            background: var(--blue-light);
            color: var(--navy);
            font-weight: 700;
        }
        .step.completed {
            border-color: var(--green);
            background: var(--green-light);
            color: #166534;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eef5fc;
            font-size: 13.5px;
            gap: 12px;
        }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { color: var(--text); }
        .detail-val { font-weight: 600; text-align: right; }
        .btn-wa {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 48px;
            padding: 14px 18px;
            background: var(--green);
            color: #fff;
            font-size: 14.5px;
            font-weight: 700;
            border-radius: 30px;
            text-decoration: none;
            margin-top: 16px;
        }
        .recent-list {
            margin-top: 14px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .recent-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            text-decoration: none;
            color: var(--navy);
            font-size: 13px;
            background: var(--pale);
        }
        @media (max-width: 520px) {
            .search-form { flex-direction: column; }
            .timeline { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="{{ route('order.create') }}" class="back-link">&larr; Kembali ke Form Pemesanan</a>

        <div class="card">
            <h1>Cek Status Pesanan</h1>
            <p class="subtitle">
                Masukkan <strong>Nomor Pesanan</strong> (contoh: <code>TY-20261026-XXXXXX</code>) atau <strong>Nomor WhatsApp</strong> yang Anda gunakan saat memesan.
            </p>

            <form action="{{ route('order.track') }}" method="GET" class="search-form">
                <input type="text" name="q" class="search-input"
                       value="{{ $query }}"
                       placeholder="Nomor Pesanan (TY-...) atau No. WA (08...)" required>
                <button type="submit" class="btn-search">Cek Status</button>
            </form>
        </div>

        @if($query !== '' && !$order)
            <div class="card" style="text-align:center">
                <h2 style="font-size:18px;margin-bottom:6px">Pesanan Tidak Ditemukan</h2>
                <p style="font-size:13.5px;color:var(--text)">
                    Kami tidak menemukan pesanan dengan kata kunci <strong>"{{ $query }}"</strong>. Pastikan Nomor Pesanan atau Nomor WhatsApp sudah benar.
                </p>
            </div>
        @endif

        @if($order)
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px">
                    <div>
                        <div style="font-size:11px;font-weight:700;color:var(--text);text-transform:uppercase;letter-spacing:1px">Nomor Pesanan</div>
                        <div style="font-size:20px;font-weight:800;color:var(--blue)">{{ $order->order_number }}</div>
                    </div>
                    <span class="status-badge {{ $order->status === 'selesai' ? 'done' : ($order->status === 'diproses' ? 'active' : 'pending') }}">
                        {{ $order->statusLabel() }}
                    </span>
                </div>

                <div class="timeline">
                    <div class="step {{ in_array($order->status, ['diproses', 'selesai']) ? 'completed' : 'active' }}">
                        1. Menunggu Konfirmasi
                    </div>
                    <div class="step {{ $order->status === 'selesai' ? 'completed' : ($order->status === 'diproses' ? 'active' : '') }}">
                        2. Diproses / Diantar
                    </div>
                    <div class="step {{ $order->status === 'selesai' ? 'completed' : '' }}">
                        3. Selesai Diterima
                    </div>
                </div>

                <div style="margin-top:14px">
                    <div class="detail-row">
                        <span class="detail-label">Nama Pelanggan</span>
                        <span class="detail-val">{{ $order->customer_name }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Waktu Pesan</span>
                        <span class="detail-val">{{ $order->created_at?->format('d/m/Y H:i') }} WIB</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Rincian Produk</span>
                        <span class="detail-val">{{ $order->productSummaryText() }}</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Metode Penerimaan</span>
                        <span class="detail-val">{{ $order->delivery_method === 'diantar' ? 'Diantar ke Alamat' : 'Ambil Sendiri di Depot' }}</span>
                    </div>
                    @if($order->delivery_method === 'diantar')
                        <div class="detail-row">
                            <span class="detail-label">Area &amp; Alamat</span>
                            <span class="detail-val">{{ $order->service_area ? '['.$order->service_area.'] ' : '' }}{{ $order->address }}</span>
                        </div>
                    @endif
                    <div class="detail-row">
                        <span class="detail-label">Status Pembayaran</span>
                        <span class="detail-val">{{ $order->paymentStatusLabel() }}</span>
                    </div>
                    <div class="detail-row" style="font-size:15px;font-weight:800;color:var(--blue)">
                        <span>Total Bayar</span>
                        <span>Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                    </div>
                </div>

                {{-- Fitur Cerdas: Estimasi Kebutuhan & Kapan Galon Habis --}}
                @php
                    $orderGalon = max(1, (int) (($order->qty_isi_ulang + $order->qty_galon_baru) ?: $order->quantity));
                    $estDays = max(1, (int) round($orderGalon * 3.5));
                    $estDate = $order->created_at ? $order->created_at->copy()->addDays($estDays) : now();
                    $daysDiff = (int) now()->startOfDay()->diffInDays($estDate->copy()->startOfDay(), false);
                @endphp
                <div style="margin-top:16px;padding:12px 14px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;">
                    <div style="display:flex;align-items:center;gap:6px;font-weight:700;color:#166534;font-size:13px;margin-bottom:3px;">
                        <span>💧 Estimasi Pemakaian Air Rumah Anda:</span>
                    </div>
                    <div style="font-size:12px;color:#1e3a8a;line-height:1.5;">
                        Dengan <strong>{{ $orderGalon }} Galon</strong> ini, persediaan air bersih di rumah diperkirakan mencukupi hingga 
                        <strong>{{ $estDate->translatedFormat('d F Y') }}</strong>
                        @if($daysDiff > 0)
                            (sekitar <strong>{{ $daysDiff }} hari</strong> lagi).
                        @elseif($daysDiff === 0)
                            (<strong>diperkirakan habis hari ini</strong>).
                        @else
                            (sudah melampaui jadwal rutin).
                        @endif
                    </div>
                    <div style="margin-top:8px;">
                        <a href="{{ route('order.create') }}" style="display:inline-flex;align-items:center;gap:5px;background:#059669;color:#fff;font-size:11.5px;font-weight:700;padding:5px 12px;border-radius:20px;text-decoration:none;">
                            + Pesan Galon Baru Sekarang
                        </a>
                    </div>
                </div>

                @if($order->whatsappUrl())
                    <a href="{{ $order->whatsappUrl() }}" class="btn-wa" target="_blank" rel="noopener">
                        Hubungi / Konfirmasi ke WhatsApp Admin
                    </a>
                @endif
            </div>

            @if($ordersByPhone->count() > 1)
                <div class="card">
                    <div style="font-size:14px;font-weight:700;margin-bottom:6px">Riwayat Pesanan Nomor Ini</div>
                    <div class="recent-list">
                        @foreach($ordersByPhone as $item)
                            <a href="{{ route('order.track', ['orderNumber' => $item->order_number]) }}" class="recent-item">
                                <div>
                                    <strong>{{ $item->order_number }}</strong>
                                    <div style="font-size:11.5px;color:var(--text)">{{ $item->created_at?->format('d/m/Y H:i') }} &bull; {{ $item->quantity }} galon</div>
                                </div>
                                <div style="font-weight:700;color:var(--blue)">
                                    Rp {{ number_format($item->total, 0, ',', '.') }} &rarr;
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
    </div>
</body>
</html>
