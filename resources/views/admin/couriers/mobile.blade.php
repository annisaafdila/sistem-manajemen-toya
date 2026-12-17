<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Mode Kurir HP (Pengantaran Galon) | TOYA+</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --blue: #087bd0;
            --blue-dark: #0369a1;
            --blue-light: #e0f2fe;
            --navy: #0f172a;
            --gray-bg: #f1f5f9;
            --card-bg: #ffffff;
            --border: #cbd5e1;
            --green: #16a34a;
            --green-dark: #15803d;
            --green-light: #dcfce7;
            --orange: #ea580c;
            --orange-light: #ffedd5;
            --text-dark: #1e293b;
            --text-muted: #64748b;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--gray-bg);
            color: var(--text-dark);
            min-height: 100vh;
            padding-bottom: 70px;
        }
        /* Top Navigation Header */
        .app-header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #ffffff;
            border-bottom: 1px solid var(--border);
            padding: 12px 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
        }
        .header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .brand-logo {
            height: 28px;
            width: auto;
            object-fit: contain;
        }
        .brand-title {
            font-size: 15px;
            font-weight: 800;
            color: var(--blue-dark);
            line-height: 1.1;
        }
        .brand-sub {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
        }
        .btn-desktop-link {
            font-size: 11.5px;
            font-weight: 700;
            color: var(--blue-dark);
            background: var(--blue-light);
            border: 1px solid #bae6fd;
            padding: 6px 12px;
            border-radius: 20px;
            text-decoration: none;
            white-space: nowrap;
        }

        /* Container */
        .main-container {
            max-width: 580px;
            margin: 0 auto;
            padding: 14px 14px 30px;
        }

        /* Courier Horizontal Pills */
        .courier-bar {
            margin-bottom: 14px;
        }
        .courier-bar-label {
            font-size: 11.5px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .courier-pills {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 4px;
            scrollbar-width: none;
        }
        .courier-pills::-webkit-scrollbar { display: none; }
        .pill-item {
            padding: 8px 14px;
            border-radius: 24px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            background: #ffffff;
            color: var(--text-dark);
            border: 1.5px solid var(--border);
            transition: all 0.15s;
        }
        .pill-item.active {
            background: var(--blue);
            color: #ffffff;
            border-color: var(--blue-dark);
            box-shadow: 0 2px 8px rgba(8,123,208,0.25);
        }

        /* Summary Badges (KPI Ringkas) */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }
        .stat-card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 10px 8px;
            text-align: center;
        }
        .stat-val {
            font-size: 17px;
            font-weight: 800;
            line-height: 1.2;
            color: var(--navy);
        }
        .stat-val.blue { color: var(--blue); }
        .stat-val.green { color: var(--green); }
        .stat-val.orange { color: var(--orange); }
        .stat-lbl {
            font-size: 10px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-top: 2px;
        }

        /* Tab Switcher */
        .tab-bar {
            display: flex;
            background: #e2e8f0;
            padding: 3px;
            border-radius: 10px;
            margin-bottom: 14px;
        }
        .tab-btn {
            flex: 1;
            text-align: center;
            padding: 9px 6px;
            font-size: 12.5px;
            font-weight: 700;
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-muted);
            transition: all 0.15s;
        }
        .tab-btn.active {
            background: #ffffff;
            color: var(--blue-dark);
            box-shadow: 0 2px 6px rgba(0,0,0,0.06);
        }

        /* Search input */
        .search-box {
            margin-bottom: 14px;
        }
        .search-box input {
            width: 100%;
            height: 42px;
            padding: 8px 14px;
            border-radius: 10px;
            border: 1.5px solid var(--border);
            background: #ffffff;
            font-family: inherit;
            font-size: 13.5px;
            outline: none;
        }
        .search-box input:focus {
            border-color: var(--blue);
        }

        /* Delivery Card */
        .delivery-card {
            background: var(--card-bg);
            border-radius: 16px;
            border: 1.5px solid var(--border);
            margin-bottom: 14px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            position: relative;
        }
        .delivery-card.status-active {
            border-left: 5px solid var(--blue);
        }
        .delivery-card.status-done {
            border-left: 5px solid var(--green);
            background: #fafdfb;
        }
        .card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
            gap: 8px;
        }
        .card-seq-num {
            font-size: 13px;
            font-weight: 800;
            color: var(--blue-dark);
        }
        .badge-status {
            font-size: 10.5px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 12px;
            text-transform: uppercase;
        }
        .badge-status.dikirim { background: #dbeafe; color: #1e40af; }
        .badge-status.diproses { background: #fef3c7; color: #92400e; }
        .badge-status.dikonfirmasi { background: #e0f2fe; color: #0369a1; }
        .badge-status.selesai { background: var(--green-light); color: var(--green-dark); }

        .customer-name {
            font-size: 17px;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 4px;
        }
        .customer-phone {
            font-size: 12px;
            color: var(--text-muted);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Alamat Highlight */
        .address-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 10px;
        }
        .address-text {
            font-size: 13.5px;
            font-weight: 600;
            color: #0f172a;
            line-height: 1.45;
            margin-bottom: 4px;
        }
        .landmark-badge {
            display: inline-block;
            background: #fef08a;
            color: #713f12;
            font-size: 11.5px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 6px;
            margin-top: 4px;
        }
        .order-notes {
            font-size: 12px;
            color: #b45309;
            background: #fef3c7;
            padding: 4px 8px;
            border-radius: 6px;
            margin-top: 6px;
            font-style: italic;
        }

        /* Payload / Galon */
        .payload-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 10px;
            background: #eff6ff;
            border-radius: 8px;
            margin-bottom: 10px;
            font-size: 13px;
        }
        .payload-qty {
            font-weight: 800;
            color: var(--blue-dark);
        }
        .payload-tukar {
            font-size: 11px;
            font-weight: 700;
            color: #b91c1c;
            background: #fee2e2;
            padding: 2px 6px;
            border-radius: 4px;
        }

        /* Payment Tag */
        .payment-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 9px 12px;
            border-radius: 8px;
            margin-bottom: 12px;
            font-size: 13px;
        }
        .payment-row.is-cod {
            background: #fef2f2;
            border: 1.5px solid #fca5a5;
            color: #991b1b;
        }
        .payment-row.is-paid {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }
        .payment-amount {
            font-size: 15px;
            font-weight: 800;
        }

        /* Card Action Buttons (2 Kolom + 1 Tombol Besar) */
        .actions-two {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 8px;
        }
        .btn-sub-action {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 44px;
            padding: 8px 10px;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: none;
            touch-action: manipulation;
        }
        .btn-sub-maps {
            background: #0284c7;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(2,132,199,0.25);
        }
        .btn-sub-wa {
            background: #16a34a;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(22,163,74,0.25);
        }

        /* Tombol Mulai Antar (Dikirim) Full Width */
        .btn-ship-full {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 46px;
            background: #1d6fe8;
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 3px 10px rgba(29, 111, 232, 0.3);
            touch-action: manipulation;
            margin-bottom: 10px;
        }
        .btn-ship-full:active {
            transform: scale(0.98);
            background: #1558c0;
        }

        /* Tombol Selesai Diantar Full Width */
        .btn-complete-full {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 50px;
            background: #16a34a;
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-family: inherit;
            font-size: 14.5px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(22,163,74,0.35);
            touch-action: manipulation;
        }
        .btn-complete-full:active {
            transform: scale(0.98);
            background: #15803d;
        }
        .badge-done-banner {
            text-align: center;
            padding: 10px;
            background: #dcfce7;
            color: #166534;
            font-size: 13px;
            font-weight: 700;
            border-radius: 10px;
            border: 1px solid #86efac;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background: #ffffff;
            border: 1px dashed var(--border);
            border-radius: 16px;
            margin-top: 10px;
        }
        .empty-icon {
            font-size: 40px;
            margin-bottom: 10px;
        }
        .empty-title {
            font-size: 16px;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 4px;
        }
        .empty-text {
            font-size: 13px;
            color: var(--text-muted);
            line-height: 1.5;
        }

        /* Flash Message */
        .toast-msg {
            background: #dcfce7;
            border: 1px solid #86efac;
            color: #166534;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
    </style>
</head>
<body>

    <!-- Top Sticky Header -->
    <header class="app-header">
        <div class="header-row">
            <a href="{{ route('admin.couriers.mobile') }}" class="brand">
                <img src="{{ asset('images/logo-toya-transparan.png') }}" class="brand-logo" alt="TOYA+">
                <div>
                    <div class="brand-title">MODE KURIR HP</div>
                    <div class="brand-sub">TOYA+ Pengantaran Galon</div>
                </div>
            </a>
            <div style="display:flex;align-items:center;gap:6px;">
                @if(auth()->user() && method_exists(auth()->user(), 'isStaff') && auth()->user()->isStaff())
                    <a href="{{ route('admin.orders.index') }}" class="btn-desktop-link">
                        &larr; Kembali
                    </a>
                @else
                    <a href="{{ route('admin.couriers.index') }}" class="btn-desktop-link">
                        &larr; Panel Admin
                    </a>
                @endif
            </div>
        </div>
    </header>

    <main class="main-container">
        @if(session('success'))
            <div class="toast-msg">
                <span>{{ session('success') }}</span>
                <span style="cursor:pointer;" onclick="this.parentElement.remove()">&times;</span>
            </div>
        @endif
        @if(session('error'))
            <div class="toast-msg" style="background:#fee2e2;border-color:#fca5a5;color:#991b1b;">
                <span>{{ session('error') }}</span>
                <span style="cursor:pointer;" onclick="this.parentElement.remove()">&times;</span>
            </div>
        @endif

        <!-- Filter Pilih Kurir (Horizontal Pills) -->
        <div class="courier-bar">
            <div class="courier-bar-label">Pilih Pengantar:</div>
            <div class="courier-pills">
                <a href="{{ route('admin.couriers.mobile', array_merge(request()->query(), ['courier' => 'all'])) }}" 
                   class="pill-item {{ ($selectedCourier === '' || $selectedCourier === 'all') ? 'active' : '' }}">
                   Semua Kurir
                </a>
                @foreach($couriers as $c)
                    <a href="{{ route('admin.couriers.mobile', array_merge(request()->query(), ['courier' => $c->name])) }}" 
                       class="pill-item {{ (strcasecmp($selectedCourier, $c->name) === 0) ? 'active' : '' }}">
                       {{ $c->name }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Summary KPI Ringkas -->
        <div class="summary-grid">
            <div class="stat-card">
                <div class="stat-val blue">{{ $pendingCount }}</div>
                <div class="stat-lbl">Antrean</div>
            </div>
            <div class="stat-card">
                <div class="stat-val orange">{{ $pendingGallons }}</div>
                <div class="stat-lbl">Galon Antar</div>
            </div>
            <div class="stat-card">
                <div class="stat-val green">Rp {{ number_format($codCollectedToday, 0, ',', '.') }}</div>
                <div class="stat-lbl">COD Masuk</div>
            </div>
        </div>

        <!-- Tab Antrean vs Selesai -->
        <div class="tab-bar">
            <a href="{{ route('admin.couriers.mobile', array_merge(request()->query(), ['tab' => 'antrean'])) }}" 
               class="tab-btn {{ $tab === 'antrean' ? 'active' : '' }}">
               Antrean ({{ $pendingCount }})
            </a>
            <a href="{{ route('admin.couriers.mobile', array_merge(request()->query(), ['tab' => 'selesai'])) }}" 
               class="tab-btn {{ $tab === 'selesai' ? 'active' : '' }}">
               Selesai ({{ $completedTodayCount }})
            </a>
            <a href="{{ route('admin.couriers.mobile', array_merge(request()->query(), ['tab' => 'semua'])) }}" 
               class="tab-btn {{ $tab === 'semua' ? 'active' : '' }}">
               Semua
            </a>
        </div>

        <!-- Search Input -->
        <form method="GET" action="{{ route('admin.couriers.mobile') }}" class="search-box">
            @if(request('courier')) <input type="hidden" name="courier" value="{{ request('courier') }}"> @endif
            @if(request('tab')) <input type="hidden" name="tab" value="{{ request('tab') }}"> @endif
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama pelanggan atau alamat..." onchange="this.form.submit()">
        </form>

        <!-- Daftar Kartu Pengantaran -->
        @forelse($orders as $order)
            @php
                $isDone = $order->status === 'selesai';
                $isCod = $order->payment_method === 'cod';
                $courierDisplayName = $selectedCourier ?: ($order->courier_name ?: (Auth::user()?->name ?? 'Kurir'));
                
                // URL Google Maps Cerdas
                $mapsUrl = $order->maps_link ?: ('https://www.google.com/maps/search/?api=1&query=' . urlencode(trim(($order->service_area ? '['.$order->service_area.'] ' : '') . $order->address . ($order->landmark ? ' (dekat '.$order->landmark.')' : '') . ', Cilacap')));
                
                // Pesan WhatsApp Cerdas
                $custPhone = \App\Models\Order::normalizePhone($order->customer_phone);
                $waMsg = "Halo Kak {$order->customer_name}, saya {$courierDisplayName} kurir dari Depot TOYA+. Saya sedang dalam perjalanan mengantarkan pesanan air galon ({$order->quantity} galon) ke alamat: {$order->address}. " . ($order->qty_isi_ulang > 0 ? "Mohon disiapkan {$order->qty_isi_ulang} galon kosong ya Kak. " : "") . ($isCod ? "Total tagihan COD: Rp " . number_format($order->total, 0, ',', '.') . ". " : "Status pesanan sudah Lunas. ") . "Terima kasih!";
                $waChatUrl = "https://wa.me/{$custPhone}?text=" . urlencode($waMsg);
            @endphp

            <div class="delivery-card {{ $isDone ? 'status-done' : 'status-active' }}" id="order-card-{{ $order->id }}">
                <div class="card-top">
                    <span class="card-seq-num">#{{ $loop->iteration }} • {{ $order->order_number }}</span>
                    <span class="badge-status {{ $order->status }}">
                        {{ $isDone ? 'SELESAI' : ($order->status === 'dikirim' ? 'SEDANG DIANTAR' : 'SIAP DIANTAR') }}
                    </span>
                </div>

                <div class="customer-name">{{ $order->customer_name }}</div>
                <div class="customer-phone">
                    <span>{{ $order->customer_phone }}</span>
                    @if($order->courier_name)
                        <span>• Kurir: <strong>{{ $order->courier_name }}</strong></span>
                    @endif
                </div>

                @php
                    $normPhone = \App\Models\Order::normalizePhone($order->customer_phone);
                    $activeLoanCount = $activeLoansMap[$normPhone] ?? 0;
                @endphp

                @if($activeLoanCount > 0)
                    <div style="background:#fffbeb;border:1.5px solid #f59e0b;color:#92400e;border-radius:10px;padding:9px 12px;margin-bottom:10px;display:flex;align-items:center;justify-content:space-between;gap:8px;">
                        <div style="display:flex;align-items:center;gap:6px;font-size:12.5px;font-weight:700;">
                            <span>Pelanggan meminjam {{ $activeLoanCount }} galon kosong!</span>
                        </div>
                        @if(!$isDone)
                            <button type="button" onclick="openCourierReturnModal('{{ $order->customer_name }}', '{{ $normPhone }}', {{ $activeLoanCount }})" style="background:#d97706;color:#ffffff;border:none;padding:5px 10px;border-radius:6px;font-size:11.5px;font-weight:700;cursor:pointer;white-space:nowrap;">
                                Diterima
                            </button>
                        @endif
                    </div>
                @endif

                <!-- Box Alamat & Patokan -->
                <div class="address-box">
                    <div class="address-text">
                        {{ $order->address }}
                        @if($order->service_area)
                            <span style="color:var(--blue-dark);font-weight:700;">({{ $order->service_area }})</span>
                        @endif
                    </div>
                    @if($order->landmark)
                        <div class="landmark-badge">Patokan: {{ $order->landmark }}</div>
                    @endif
                    @if($order->notes)
                        <div class="order-notes">Catatan: {{ $order->notes }}</div>
                    @endif
                </div>

                <!-- Box Muatan Galon -->
                <div class="payload-box">
                    <span class="payload-qty">
                        {{ $order->quantity }} Galon Total
                        <span style="font-size:11.5px;font-weight:500;color:#475569;">
                            ({{ $order->qty_isi_ulang }} Isi Ulang{{ $order->qty_galon_baru > 0 ? ', ' . $order->qty_galon_baru . ' Baru' : '' }})
                        </span>
                    </span>
                    @if($order->qty_isi_ulang > 0)
                        <span class="payload-tukar">Ambil {{ $order->qty_isi_ulang }} Kosong</span>
                    @endif
                </div>

                <!-- Tagihan & Metode Pembayaran -->
                @if($isCod)
                    <div class="payment-row is-cod">
                        <div>
                            <div style="font-weight:700;">COD (Bayar di Tempat)</div>
                            <div style="font-size:11px;">
                                {{ $order->payment_status === 'lunas' ? 'Sudah Lunas' : 'Wajib Tagih Tunai ke Pelanggan' }}
                            </div>
                        </div>
                        <div class="payment-amount">
                            Rp {{ number_format($order->total, 0, ',', '.') }}
                        </div>
                    </div>
                @else
                    <div class="payment-row is-paid">
                        <div>
                            <div style="font-weight:700;">{{ strtoupper($order->payment_method) }} (LUNAS)</div>
                            <div style="font-size:11px;">Tidak perlu menagih uang tunai</div>
                        </div>
                        <div class="payment-amount" style="color:var(--green);">
                            Rp 0
                        </div>
                    </div>
                @endif

                <!-- 2 Tombol Bantuan Lapangan -->
                <div class="actions-two">
                    <!-- 1. BUKA GOOGLE MAPS -->
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="btn-sub-action btn-sub-maps">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                            <line x1="8" y1="2" x2="8" y2="18"></line>
                            <line x1="16" y1="6" x2="16" y2="22"></line>
                        </svg>
                        <span>Buka Maps</span>
                    </a>

                    <!-- 2. KABARI VIA WHATSAPP -->
                    <a href="{{ $waChatUrl }}" target="_blank" rel="noopener" class="btn-sub-action btn-sub-wa">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                        </svg>
                        <span>Kabari via WA</span>
                    </a>
                </div>

                <!-- 3. TOMBOL DIKIRIM & SELESAI DIANTAR -->
                @if(!$isDone)
                    @php
                        $activeCourierForOrder = ($selectedCourier && $selectedCourier !== 'all')
                            ? $selectedCourier
                            : ($order->courier_name ?: (auth()->user()?->name ?: 'Eko'));
                    @endphp

                    @if($order->status !== 'dikirim')
                        <form action="{{ route('admin.couriers.assign') }}" method="POST" style="margin:0;">
                            @csrf
                            <input type="hidden" name="order_id" value="{{ $order->id }}">
                            <input type="hidden" name="courier_name" value="{{ $activeCourierForOrder }}">
                            <input type="hidden" name="next_status" value="dikirim">
                            <button type="submit" class="btn-ship-full">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="1" y="3" width="15" height="13"></rect>
                                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                    <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                    <circle cx="18.5" cy="18.5" r="2.5"></circle>
                                </svg>
                                <span>Dikirim (Mulai Antar)</span>
                            </button>
                        </form>
                    @endif

                    <form action="{{ route('admin.couriers.mobile.complete', $order) }}" method="POST" onsubmit="return confirmSelesai(event, '{{ $order->order_number }}', '{{ $order->customer_name }}', '{{ $isCod ? 'Rp ' . number_format($order->total, 0, ',', '.') : 'Lunas' }}')">
                        @csrf
                        <input type="hidden" name="courier_name" value="{{ $activeCourierForOrder }}">

                        <!-- Opsi Pinjam Galon Kosong jika pelanggan belum tukar -->
                        <div style="background:#f8fafc;border:1.5px dashed #cbd5e1;border-radius:10px;padding:9px 12px;margin-bottom:10px;">
                            <label style="display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#475569;cursor:pointer;">
                                <input type="checkbox" name="loan_gallon" value="1" id="chk_loan_{{ $order->id }}" onchange="toggleCourierLoan('{{ $order->id }}', this.checked)" style="width:16px;height:16px;accent-color:#d97706;">
                                <span>Pelanggan belum tukar galon (Catat Pinjam)</span>
                            </label>
                            <div id="sec_loan_{{ $order->id }}" style="display:none;margin-top:6px;padding-top:6px;border-top:1px dashed #e2e8f0;align-items:center;justify-content:space-between;">
                                <span style="font-size:11.5px;color:#64748b;">Jumlah galon pinjam:</span>
                                <input type="number" name="loan_quantity" value="{{ $order->qty_isi_ulang ?: 1 }}" min="1" max="20" style="width:65px;padding:4px 6px;text-align:center;font-weight:700;border:1px solid #cbd5e1;border-radius:6px;font-size:12px;">
                            </div>
                        </div>

                        <button type="submit" class="btn-complete-full">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            <span>Selesai Diantar &amp; {{ $isCod ? 'Terima COD (Rp ' . number_format($order->total, 0, ',', '.') . ')' : 'Selesai' }}</span>
                        </button>
                    </form>
                @else
                    <div class="badge-done-banner">
                        Beres Diantar {{ ($order->delivered_at ?? $order->completed_at) ? '(' . ($order->delivered_at ?? $order->completed_at)->format('H:i') . ')' : '' }}
                    </div>
                @endif
            </div>
        @empty
            <div class="empty-state">
                <div class="empty-icon">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </div>
                <div class="empty-title">
                    {{ $tab === 'antrean' ? 'Tidak Ada Antrean Pengantaran' : 'Belum Ada Data' }}
                </div>
                <div class="empty-text">
                    @if($tab === 'antrean')
                        Semua tugas antar galon hari ini sudah beres! Istirahat sejenak atau cek tab Selesai.
                    @else
                        Tidak ditemukan pesanan dengan filter saat ini.
                    @endif
                </div>
            </div>
        @endforelse
    </main>

    <script>
        function toggleCourierLoan(orderId, checked) {
            const sec = document.getElementById('sec_loan_' + orderId);
            if (sec) sec.style.display = checked ? 'flex' : 'none';
        }

        function openCourierReturnModal(custName, custPhone, activeLoans) {
            const inputQty = prompt(`Konfirmasi Pengembalian Galon Kosong:\n\nPelanggan: ${custName}\nJumlah galon dipinjam: ${activeLoans} galon.\n\nMasukkan jumlah galon kosong yang diterima kurir hari ini:`, activeLoans);
            if (inputQty === null) return;
            const qty = parseInt(inputQty);
            if (isNaN(qty) || qty <= 0) {
                alert('Jumlah galon tidak valid.');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("admin.couriers.mobile.return-loan") }}';

            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = '{{ csrf_token() }}';
            form.appendChild(tokenInput);

            const phoneInput = document.createElement('input');
            phoneInput.type = 'hidden';
            phoneInput.name = 'customer_phone';
            phoneInput.value = custPhone;
            form.appendChild(phoneInput);

            const qtyInput = document.createElement('input');
            qtyInput.type = 'hidden';
            qtyInput.name = 'return_qty';
            qtyInput.value = qty;
            form.appendChild(qtyInput);

            document.body.appendChild(form);
            form.submit();
        }

        function confirmSelesai(event, orderNumber, customerName, codAmount) {
            const confirmed = confirm(`Konfirmasi Selesai Antar:\n\nPesanan: ${orderNumber}\nPelanggan: ${customerName}\nStatus Bayar: ${codAmount}\n\nPastikan galon sudah diturunkan & uang tunai (jika COD) sudah diterima. Lanjutkan?`);
            if (!confirmed) {
                event.preventDefault();
                return false;
            }
            return true;
        }
    </script>
</body>
</html>
