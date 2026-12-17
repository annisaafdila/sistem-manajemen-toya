<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil Disimpan | TOYA+</title>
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
            --green-dark: #15803d;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', Arial, sans-serif;
            background: linear-gradient(160deg, #e8f4fe 0%, #f0f7ff 100%);
            color: var(--navy);
            min-height: 100vh;
            padding: 28px 14px 60px;
        }
        .card {
            max-width: 580px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 28px 24px;
            box-shadow: 0 12px 40px rgba(8, 123, 208, 0.12);
            text-align: center;
        }
        .badge-icon {
            width: 58px;
            height: 58px;
            margin: 0 auto 14px;
            border-radius: 50%;
            background: #dcfce7;
            color: var(--green);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .badge-icon svg {
            width: 28px;
            height: 28px;
        }
        h1 {
            font-size: 23px;
            font-weight: 800;
            margin-bottom: 8px;
        }
        .subtitle {
            color: var(--text);
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 18px;
        }
        .order-box {
            background: var(--pale);
            border: 1.5px dashed var(--blue);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 18px;
        }
        .order-box small {
            display: block;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--text);
            margin-bottom: 4px;
        }
        .order-number {
            font-size: 22px;
            font-weight: 800;
            color: var(--blue);
            letter-spacing: 0.5px;
        }
        .details {
            text-align: left;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 18px;
            font-size: 13.5px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 7px 0;
            border-bottom: 1px solid #eef5fc;
            gap: 12px;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label { color: var(--text); }
        .detail-val { font-weight: 600; text-align: right; word-break: break-word; }
        .total-row {
            font-size: 16px;
            font-weight: 800;
            color: var(--blue);
            padding-top: 10px;
        }
        .galon-rule-note {
            text-align: left;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 12.5px;
            line-height: 1.55;
            margin-bottom: 18px;
        }
        /* Payment instruction card */
        .payment-box {
            text-align: left;
            background: var(--pale);
            border: 1.5px solid var(--border);
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 18px;
        }
        .payment-box-title {
            font-size: 14px;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 10px;
        }
        .bank-account-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }
        .bank-number {
            font-size: 18px;
            font-weight: 800;
            color: var(--blue);
            letter-spacing: 0.5px;
        }
        .btn-copy {
            background: var(--blue-light);
            color: var(--blue);
            border: 1px solid var(--border);
            padding: 9px 14px;
            min-height: 40px;
            border-radius: 8px;
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            touch-action: manipulation;
        }
        .btn-copy:hover {
            background: #dbeafe;
        }
        .qris-wrap {
            text-align: center;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 10px;
        }
        .qris-wrap img {
            max-width: 220px;
            height: auto;
            display: inline-block;
            border-radius: 8px;
        }
        .payment-proof-note {
            font-size: 12.5px;
            color: var(--text);
            line-height: 1.55;
        }
        /* WhatsApp Preview Bubble */
        .wa-preview-box {
            text-align: left;
            background: #e5ddd5;
            border: 1px solid #d1c7bd;
            border-radius: 14px;
            padding: 14px;
            margin-bottom: 18px;
        }
        .wa-preview-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 12px;
            font-weight: 700;
            color: #075e54;
        }
        .wa-bubble {
            background: #dcf8c6;
            color: #111b21;
            border-radius: 10px 10px 2px 10px;
            padding: 12px 14px;
            font-size: 12.5px;
            line-height: 1.55;
            white-space: pre-wrap;
            word-break: break-word;
            box-shadow: 0 1px 2px rgba(0,0,0,0.08);
            font-family: 'Inter', Arial, sans-serif;
        }
        .btn-wa {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            min-height: 52px;
            padding: 16px 20px;
            background: var(--green);
            color: #fff;
            font-size: 15.5px;
            font-weight: 700;
            border-radius: 30px;
            text-decoration: none;
            box-shadow: 0 6px 20px rgba(22, 163, 74, 0.3);
            transition: all 0.2s;
            margin-bottom: 12px;
            touch-action: manipulation;
        }
        .btn-wa:hover {
            background: var(--green-dark);
            transform: translateY(-2px);
        }
        .btn-dl-img {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 46px;
            padding: 12px 18px;
            background: #fff;
            color: var(--blue);
            border: 1.5px solid var(--border);
            font-size: 14px;
            font-weight: 700;
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 12px;
            touch-action: manipulation;
            font-family: inherit;
        }
        .btn-dl-img:hover {
            background: var(--blue-light);
            border-color: #93c5fd;
        }
        .btn-track {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 48px;
            padding: 13px 18px;
            background: var(--blue-light);
            color: var(--blue);
            border: 1.5px solid var(--border);
            font-size: 14px;
            font-weight: 700;
            border-radius: 30px;
            text-decoration: none;
            margin-bottom: 14px;
            touch-action: manipulation;
        }
        .btn-track:hover {
            background: #dbeafe;
        }
        .btn-home {
            display: inline-block;
            color: var(--text);
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            padding: 8px;
        }
        .btn-home:hover { color: var(--blue); text-decoration: underline; }
        .notice {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            border-radius: 10px;
            padding: 12px;
            font-size: 12.5px;
            line-height: 1.5;
            margin-bottom: 16px;
        }
        @media (max-width: 480px) {
            .card { padding: 22px 16px; }
            h1 { font-size: 20px; }
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="badge-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>
        <h1>Pesanan Berhasil Disimpan</h1>
        @if($order->payment_method === 'cod')
            <div style="margin: 6px 0 14px;">
                <span style="background:#dcfce7;color:#166534;border:1px solid #86efac;font-size:12.5px;font-weight:700;padding:5px 14px;border-radius:20px;display:inline-block;">
                    ✓ Status: Langsung Dikonfirmasi (Siap Diantar)
                </span>
            </div>
            <p class="subtitle">
                Terima kasih, <strong>{{ $order->customer_name }}</strong>. Pesanan COD Anda telah otomatis <strong>dikonfirmasi</strong> oleh sistem dan siap disiapkan oleh petugas depot TOYA+.
            </p>
        @else
            <div style="margin: 6px 0 14px;">
                <span style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;font-size:12.5px;font-weight:700;padding:5px 14px;border-radius:20px;display:inline-block;">
                    ⏳ Status: Menunggu Pembayaran ({{ strtoupper($order->payment_method) }})
                </span>
            </div>
            <p class="subtitle">
                Terima kasih, <strong>{{ $order->customer_name }}</strong>. Data pesanan Anda sudah tercatat. Silakan selesaikan pembayaran di bawah agar pesanan segera dikonfirmasi.
            </p>
        @endif

        <div class="order-box">
            <small>Nomor Pesanan</small>
            <div class="order-number">{{ $order->order_number }}</div>
        </div>

        <div class="details">
            <div class="detail-row">
                <span class="detail-label">WhatsApp Pelanggan</span>
                <span class="detail-val">{{ $order->customer_phone }}</span>
            </div>
            @if($order->qty_isi_ulang > 0)
                <div class="detail-row">
                    <span class="detail-label">Isi Ulang ({{ $order->qty_isi_ulang }} galon x Rp 8.000)</span>
                    <span class="detail-val">Rp {{ number_format($order->qty_isi_ulang * 8000, 0, ',', '.') }}</span>
                </div>
            @endif
            @if($order->qty_galon_baru > 0)
                <div class="detail-row">
                    <span class="detail-label">Beli Kemasan [Isi + Sewa Galon] ({{ $order->qty_galon_baru }} galon x Rp 10.000)</span>
                    <span class="detail-val">Rp {{ number_format($order->qty_galon_baru * 10000, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="detail-row">
                <span class="detail-label">Total Jumlah</span>
                <span class="detail-val">{{ $order->quantity }} galon</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Metode Penerimaan</span>
                <span class="detail-val">{{ $order->delivery_method === 'diantar' ? 'Diantar ke Alamat' : 'Ambil Sendiri di Depot' }}</span>
            </div>
            @if($order->delivery_method === 'diantar')
                @if($order->service_area)
                    <div class="detail-row">
                        <span class="detail-label">Area Layanan</span>
                        <span class="detail-val">{{ $order->service_area }}</span>
                    </div>
                @endif
                <div class="detail-row">
                    <span class="detail-label">Alamat</span>
                    <span class="detail-val">{{ $order->address }}</span>
                </div>
                @if($order->landmark)
                    <div class="detail-row">
                        <span class="detail-label">Patokan Rumah</span>
                        <span class="detail-val">{{ $order->landmark }}</span>
                    </div>
                @endif
                @if($order->maps_link)
                    <div class="detail-row">
                        <span class="detail-label">Lokasi Maps</span>
                        <span class="detail-val">
                            <a href="{{ $order->maps_link }}" target="_blank" rel="noopener" style="color:var(--blue)">Lihat Titik Maps</a>
                        </span>
                    </div>
                @endif
                <div class="detail-row">
                    <span class="detail-label">Tanggal Antar</span>
                    <span class="detail-val">
                        {{ $order->delivery_date ? $order->delivery_date->format('d/m/Y') : 'Hari ini' }}
                    </span>
                </div>
            @endif
            <div class="detail-row">
                <span class="detail-label">Ongkos Kirim</span>
                <span class="detail-val">
                    @if($order->delivery_method !== 'diantar')
                        Rp 0 (Ambil Sendiri)
                    @elseif($order->shipping_cost === 0)
                        GRATIS (Promo &ge; {{ \App\Models\Order::freeShippingMinQty() }} galon)
                    @else
                        Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}
                    @endif
                </span>
            </div>
            <div class="detail-row total-row">
                <span>Total Bayar</span>
                <span>Rp {{ number_format($order->total, 0, ',', '.') }}</span>
            </div>
        </div>

        @if($order->qty_isi_ulang > 0)
            <div class="galon-rule-note">
                <strong>Ketentuan Galon Kosong:</strong> Mohon siapkan <strong>{{ $order->qty_isi_ulang }} galon kosong</strong>. Galon kosong akan diambil/ditukar langsung oleh kurir saat {{ $order->delivery_method === 'diantar' ? 'pengantaran ke alamat Anda' : 'pengambilan di depot' }}.
            </div>
        @endif

        {{-- Info Pembayaran Jelas berdasarkan metode --}}
        @php
            $bank = $bankInfo ?? \App\Models\Order::bankInfo();
            $qris = $qrisImage ?? \App\Models\Order::qrisImagePath();
            $waText = $whatsappMessage ?? $order->whatsappMessage();
        @endphp

        @if($order->payment_method === 'transfer')
            <div class="payment-box">
                <div class="payment-box-title">Instruksi Pembayaran Transfer Bank</div>
                <div class="bank-account-card">
                    <div>
                        <div style="font-size:12px;color:var(--text);font-weight:600">Bank {{ $bank['bank_name'] }} &mdash; a.n. {{ $bank['account_holder'] }}</div>
                        <div class="bank-number" id="rekNumber">{{ $bank['account_number'] }}</div>
                    </div>
                    <button type="button" class="btn-copy" id="btnCopyRek" onclick="copyRek()">Salin No. Rekening</button>
                </div>
                <div class="payment-proof-note">
                    Silakan transfer sejumlah <strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong>, lalu <strong>kirimkan foto/tangkapan layar bukti pembayaran di ruang percakapan WhatsApp</strong> setelah menekan tombol di bawah.
                </div>
            </div>
        @elseif($order->payment_method === 'qris')
            <div class="payment-box">
                <div class="payment-box-title">Instruksi Pembayaran QRIS</div>
                <div class="qris-wrap">
                    <img src="{{ asset($qris) }}" alt="Kode QRIS TOYA+">
                </div>
                <div class="payment-proof-note">
                    Scan kode QRIS di atas dengan nominal <strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong>, lalu <strong>kirimkan tangkapan layar bukti pembayaran melalui ruang percakapan WhatsApp</strong> di bawah ini.
                </div>
            </div>
        @else
            <div class="payment-box">
                <div class="payment-box-title">Pembayaran di Tempat (COD)</div>
                <div class="payment-proof-note">
                    Mohon siapkan uang tunai sebesar <strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong> saat kurir tiba atau saat mengambil di depot.
                </div>
            </div>
        @endif

        {{-- Pratinjau Pesan WhatsApp sebelum dikirim --}}
        <div class="wa-preview-box">
            <div class="wa-preview-header">
                <span>Pratinjau Pesan WhatsApp:</span>
                <button type="button" class="btn-copy" id="btnCopyWa" onclick="copyWaText()" style="padding:4px 10px;min-height:28px;font-size:11px">Salin Teks</button>
            </div>
            <div class="wa-bubble" id="waBubbleText">{{ $waText }}</div>
        </div>

        @if(!empty($whatsappUrl))
            <a href="{{ $whatsappUrl }}" class="btn-wa" id="btnSendWaNow" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" style="flex-shrink:0;">
                    <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                </svg>
                <span>Kirim ke WhatsApp Sekarang</span>
            </a>
        @else
            <div class="notice">
                Nomor WhatsApp admin belum diatur di konfigurasi <code>.env</code> (<code>TOYA_ADMIN_WA</code>). Pesanan Anda tetap sudah tersimpan dengan nomor <strong>{{ $order->order_number }}</strong>.
            </div>
        @endif

        {{-- Tombol Unduh Nota Pesanan --}}
        <button type="button" class="btn-dl-img" id="btnDownloadImg" onclick="downloadOrderImage()">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="7 10 12 15 17 10"></polyline>
                <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            <span>Unduh Gambar Nota (.PNG)</span>
        </button>

        {{-- Tautan Cek Status Pesanan --}}
        <a href="{{ route('order.track', ['orderNumber' => $order->order_number]) }}" class="btn-track">
            Cek Status Pesanan ({{ $order->order_number }})
        </a>

        <div>
            <a href="{{ route('home') }}" class="btn-home">&larr; Kembali ke Beranda</a>
        </div>
    </main>

    {{-- Logo TOYA+ untuk render Canvas --}}
    <img id="orderThermalLogoImg" src="{{ asset('images/logo-toya-transparan.png') }}" style="display:none;" alt="TOYA+">

    <script>
        function copyRek() {
            const rek = document.getElementById('rekNumber')?.innerText;
            const btn = document.getElementById('btnCopyRek');
            if (!rek || !navigator.clipboard) return;
            navigator.clipboard.writeText(rek).then(() => {
                btn.textContent = 'Tersalin';
                setTimeout(() => { btn.textContent = 'Salin No. Rekening'; }, 2000);
            });
        }
        function copyWaText() {
            const txt = document.getElementById('waBubbleText')?.innerText;
            const btn = document.getElementById('btnCopyWa');
            if (!txt || !navigator.clipboard) return;
            navigator.clipboard.writeText(txt).then(() => {
                btn.textContent = 'Tersalin';
                setTimeout(() => { btn.textContent = 'Salin Teks'; }, 2000);
            });
        }

        @if(session('success'))
            try { localStorage.removeItem('toya_cart_v1'); } catch (e) {}
        @endif

        // Data Pesanan untuk Gambar Nota Canvas
        const orderData = {
            order_number: @json($order->order_number),
            date_str: @json($order->created_at ? $order->created_at->format('d M Y') : now()->format('d M Y')),
            time_str: @json($order->created_at ? $order->created_at->format('H:i') : now()->format('H:i')),
            customer_name: @json($order->customer_name),
            customer_phone: @json($order->customer_phone),
            delivery_method: @json($order->delivery_method),
            delivery_method_label: @json($order->delivery_method === 'diantar' ? 'Diantar ke Alamat' : 'Ambil Sendiri di Depot'),
            service_area: @json($order->service_area ?: ''),
            address: @json($order->address ?: ''),
            landmark: @json($order->landmark ?: ''),
            delivery_date: @json($order->delivery_date ? $order->delivery_date->format('d/m/Y') : now()->format('d/m/Y')),
            depot_address: @json($depotAddress ?? 'Jl. Wayu, Tritih, Cilacap'),
            store_phone: @json($storePhone ?? '0812-0000-0000'),
            items: [
                @if($order->qty_isi_ulang > 0)
                {
                    name: 'Isi Ulang Galon 19L',
                    qty: {{ (int) $order->qty_isi_ulang }},
                    price: 8000,
                    subtotal: {{ (int) ($order->qty_isi_ulang * 8000) }}
                },
                @endif
                @if($order->qty_galon_baru > 0)
                {
                    name: 'Beli Kemasan [Isi + Sewa]',
                    qty: {{ (int) $order->qty_galon_baru }},
                    price: 10000,
                    subtotal: {{ (int) ($order->qty_galon_baru * 10000) }}
                },
                @endif
            ],
            qty_isi_ulang: {{ (int) $order->qty_isi_ulang }},
            total_gallons: {{ (int) $order->quantity }},
            subtotal: {{ (int) (($order->qty_isi_ulang * 8000) + ($order->qty_galon_baru * 10000)) }},
            shipping_cost: {{ (int) $order->shipping_cost }},
            total: {{ (int) $order->total }},
            payment_method: @json($order->payment_method),
            payment_method_label: @json(
                $order->payment_method === 'cod' ? 'Bayar di Tempat (COD)' : 
                ($order->payment_method === 'transfer' ? 'Transfer Bank' : 
                ($order->payment_method === 'qris' ? 'QRIS' : strtoupper($order->payment_method)))
            ),
            is_cod: {{ $order->payment_method === 'cod' ? 'true' : 'false' }},
            notes: @json($order->notes ?: ''),
            wa_url: @json($whatsappUrl ?? '')
        };

        // Generator Nota Gambar Menggunakan HTML5 Canvas (High-DPI 2x)
        function generateOrderNotaCanvas() {
            const scale = 2;
            const width = 380;
            const padX = 22;

            const isDiantar = orderData.delivery_method === 'diantar';
            const items = (orderData.items && orderData.items.length) ? orderData.items : [{ name: 'Pesanan Air Galon', qty: orderData.total_gallons || 1, price: orderData.total, subtotal: orderData.total }];
            const hasGalonKosong = (orderData.qty_isi_ulang || 0) > 0;
            const hasShipping = Number(orderData.shipping_cost || 0) > 0;
            const hasLandmark = Boolean(orderData.landmark && orderData.landmark !== '-');

            // Estimasi tinggi canvas dinamis
            let estHeight = 490 + (items.length * 38) + (isDiantar ? 65 : 18) + (hasGalonKosong ? 26 : 0) + (hasShipping ? 18 : 0) + (hasLandmark ? 18 : 0);

            const canvas = document.createElement('canvas');
            canvas.width = width * scale;
            canvas.height = estHeight * scale;
            const ctx = canvas.getContext('2d');
            ctx.scale(scale, scale);

            // Background Putih Bersih
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, width, estHeight);

            let curY = 26;

            function drawDashedLine(y) {
                ctx.save();
                ctx.beginPath();
                ctx.setLineDash([4, 4]);
                ctx.strokeStyle = '#cbd5e1';
                ctx.lineWidth = 1;
                ctx.moveTo(padX, y);
                ctx.lineTo(width - padX, y);
                ctx.stroke();
                ctx.restore();
            }

            function drawTwoCol(label, val, y, isBold = false, color = '#1e293b') {
                ctx.fillStyle = color;
                ctx.font = isBold 
                    ? '600 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif'
                    : '400 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText(label, padX, y);
                ctx.textAlign = 'right';
                ctx.fillText(val, width - padX, y);
            }

            function drawWrappedAddress(text, startY) {
                ctx.font = '400 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
                ctx.fillStyle = '#334155';
                ctx.textAlign = 'left';
                const words = String(text || '').split(' ');
                let line = '';
                let y = startY;
                const maxWidth = width - (padX * 2);
                for (let n = 0; n < words.length; n++) {
                    const test = line + (line ? ' ' : '') + words[n];
                    if (ctx.measureText(test).width > maxWidth && n > 0) {
                        ctx.fillText(line, padX, y);
                        line = words[n];
                        y += 16;
                    } else {
                        line = test;
                    }
                }
                ctx.fillText(line, padX, y);
                return y + 16;
            }

            // 1. Header Logo TOYA+
            const logoImg = document.getElementById('orderThermalLogoImg');
            if (logoImg && logoImg.complete && logoImg.naturalWidth > 0) {
                const logoW = 100;
                const logoH = Math.round((logoImg.naturalHeight / logoImg.naturalWidth) * logoW);
                ctx.drawImage(logoImg, (width - logoW) / 2, curY, logoW, logoH);
                curY += logoH + 6;
            } else {
                ctx.fillStyle = '#087bd0';
                ctx.font = '800 22px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('toya+', width / 2, curY + 16);
                curY += 26;

                ctx.fillStyle = '#475569';
                ctx.font = '500 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
                ctx.fillText('Mata Air Pegunungan', width / 2, curY);
                curY += 16;
            }

            // Alamat Depot & Telepon
            ctx.fillStyle = '#475569';
            ctx.font = '400 11px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(orderData.depot_address || 'Jl. Wayu, Tritih, Cilacap', width / 2, curY);
            curY += 15;
            ctx.fillText(orderData.store_phone || '0812-0000-0000', width / 2, curY);
            curY += 12;

            // Divider
            drawDashedLine(curY);
            curY += 16;

            // Sub-Judul Pesanan Baru
            ctx.fillStyle = '#0284c7';
            ctx.font = '700 12.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('PESANAN BARU TOYA+', width / 2, curY);
            curY += 10;

            drawDashedLine(curY);
            curY += 16;

            // 2. Detail Metadata Dua Kolom
            drawTwoCol(orderData.date_str || '-', orderData.time_str || '', curY);
            curY += 17;
            drawTwoCol('No. Pesanan', orderData.order_number || '-', curY, true);
            curY += 17;
            drawTwoCol('Nama', orderData.customer_name || 'Pelanggan', curY);
            curY += 17;
            drawTwoCol('WA Pelanggan', orderData.customer_phone || '-', curY);
            curY += 12;

            // Divider
            drawDashedLine(curY);
            curY += 16;

            // 3. Pengiriman
            ctx.fillStyle = '#0f172a';
            ctx.font = '700 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.textAlign = 'left';
            ctx.fillText('PENGIRIMAN', padX, curY);
            curY += 16;

            drawTwoCol('Metode', orderData.delivery_method_label, curY);
            curY += 17;

            if (isDiantar) {
                if (orderData.service_area) {
                    drawTwoCol('Area Layanan', orderData.service_area, curY);
                    curY += 17;
                }

                ctx.fillStyle = '#1e293b';
                ctx.font = '400 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText('Alamat :', padX, curY);
                curY += 15;

                const fullAddr = (orderData.service_area ? '[' + orderData.service_area + '] ' : '') + (orderData.address || '-');
                curY = drawWrappedAddress(fullAddr, curY);

                if (hasLandmark) {
                    drawTwoCol('Patokan', orderData.landmark, curY);
                    curY += 17;
                }

                drawTwoCol('Tgl Kirim', orderData.delivery_date || '-', curY);
                curY += 17;
            }
            curY += 4;

            // Divider
            drawDashedLine(curY);
            curY += 16;

            // 4. Rincian Produk
            ctx.fillStyle = '#0f172a';
            ctx.font = '700 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.textAlign = 'left';
            ctx.fillText('RINCIAN PRODUK', padX, curY);
            curY += 16;

            items.forEach((item) => {
                ctx.fillStyle = '#0f172a';
                ctx.font = '600 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText(item.name, padX, curY);
                curY += 15;

                ctx.font = '400 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
                ctx.fillStyle = '#334155';
                ctx.textAlign = 'left';
                ctx.fillText(item.qty + ' galon x Rp ' + Number(item.price).toLocaleString('id-ID'), padX, curY);
                ctx.textAlign = 'right';
                ctx.fillText('Rp ' + Number(item.subtotal).toLocaleString('id-ID'), width - padX, curY);
                curY += 18;
            });

            drawTwoCol('Total Galon', (orderData.total_gallons || 1) + ' galon', curY);
            curY += 17;

            if (hasGalonKosong) {
                ctx.fillStyle = '#64748b';
                ctx.font = 'italic 10.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText('Ketentuan: ' + orderData.qty_isi_ulang + ' galon kosong ditukar saat ' + (isDiantar ? 'antar.' : 'ambil.'), padX, curY);
                curY += 16;
            }

            // Divider
            drawDashedLine(curY);
            curY += 16;

            // 5. Perhitungan Subtotal & Ongkir
            drawTwoCol('Subtotal', 'Rp ' + Number(orderData.subtotal).toLocaleString('id-ID'), curY);
            curY += 17;

            const ongkirText = (!isDiantar) 
                ? 'Rp 0 (Ambil Sendiri)' 
                : (orderData.shipping_cost === 0 ? 'GRATIS (Promo)' : 'Rp ' + Number(orderData.shipping_cost).toLocaleString('id-ID'));
            drawTwoCol('Ongkos Kirim', ongkirText, curY);
            curY += 14;

            // Divider
            drawDashedLine(curY);
            curY += 16;

            // 6. TOTAL BAYAR
            ctx.fillStyle = '#087bd0';
            ctx.font = '700 14.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.textAlign = 'left';
            ctx.fillText('Total Bayar', padX, curY);
            ctx.textAlign = 'right';
            ctx.fillText('Rp ' + Number(orderData.total).toLocaleString('id-ID'), width - padX, curY);
            curY += 14;

            // Divider
            drawDashedLine(curY);
            curY += 16;

            // 7. Pembayaran
            drawTwoCol('Pembayaran', orderData.payment_method_label, curY);
            curY += 17;
            drawTwoCol('Status', orderData.is_cod ? 'Menunggu Pengantaran (COD)' : 'Menunggu Konfirmasi', curY);
            curY += 14;

            // Divider
            drawDashedLine(curY);
            curY += 20;

            // 8. Footer Bersih
            ctx.textAlign = 'center';
            ctx.font = '400 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.fillStyle = '#475569';
            ctx.fillText('Terimakasih telah memilih toya', width / 2, curY);
            curY += 20;

            // Resize canvas final jika perlu
            if (curY < estHeight) {
                const finalCanvas = document.createElement('canvas');
                finalCanvas.width = width * scale;
                finalCanvas.height = Math.round(curY * scale);
                const fCtx = finalCanvas.getContext('2d');
                fCtx.drawImage(canvas, 0, 0);
                return finalCanvas;
            }

            return canvas;
        }

        // Unduh Gambar Nota Langsung (.PNG)
        function downloadOrderImage() {
            const btn = document.getElementById('btnDownloadImg');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.innerHTML = '<span>⏳ Menyiapkan & mengunduh nota...</span>';
                btn.disabled = true;
            }

            try {
                const canvas = generateOrderNotaCanvas();
                canvas.toBlob((blob) => {
                    if (!blob) {
                        alert('Gagal mengunduh gambar nota.');
                        if (btn) { btn.innerHTML = origHtml; btn.disabled = false; }
                        return;
                    }
                    const safeOrderNum = (orderData.order_number || 'TOYA').replace(/[^a-zA-Z0-9_-]/g, '');
                    const fileName = `Nota-${safeOrderNum}.png`;
                    const dUrl = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = dUrl;
                    a.download = fileName;
                    document.body.appendChild(a);
                    a.click();
                    setTimeout(() => URL.revokeObjectURL(dUrl), 1000);

                    if (btn) {
                        btn.innerHTML = '<span>✓ Berhasil Diunduh!</span>';
                        setTimeout(() => { btn.innerHTML = origHtml; btn.disabled = false; }, 2500);
                    }
                }, 'image/png');
            } catch (err) {
                console.error(err);
                if (btn) { btn.innerHTML = origHtml; btn.disabled = false; }
            }
        }
    </script>
</body>
</html>
