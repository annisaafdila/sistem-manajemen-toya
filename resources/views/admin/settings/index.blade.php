@extends('admin.layout')

@section('title', 'Pengaturan')

@section('content')
@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
    $subtitleText = match ($activeTab) {
        'akun' => 'Kelola akun login Admin, Kasir, Staf Pengantar, dan Manager beserta hak aksesnya.',
        'produk' => 'Kelola daftar produk, harga jual terbaru, dan riwayat perubahan harga.',
        'stok' => 'Pantau stok air isi siap jual, galon kosong depot, serta pelacakan galon pinjam.',
        'aktivitas' => 'Buku catatan operasional depot dan riwayat aktivitas audit trail sistem Toya+.',
        'cadangan' => 'Cadangan database otomatis jam 02:00, unduh file SQL manual, dan pemulihan data aman.',
        default => 'Kelola profil usaha, operasional toko, harga dasar, area layanan, dan rekening pembayaran.',
    };
@endphp

<style>
    /* Gaya Halaman Pengaturan Bersih & Minimalis Selaras Desain TOYA+ */
    .set-page-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }
    .set-heading {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.4px;
        line-height: 1.25;
        margin: 0;
    }
    .set-subtitle {
        font-size: 13px;
        color: #64748b;
        margin-top: 4px;
        font-weight: 400;
    }
    .set-tabs-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .set-tab-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 7px 15px;
        border-radius: 999px;
        font-size: 12.5px;
        font-weight: 500;
        color: #475569;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        text-decoration: none;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .set-tab-pill:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    .set-tab-pill.active {
        background: #eff6ff;
        border-color: #60a5fa;
        color: #1d6fe8;
        font-weight: 600;
    }
    .set-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px 22px;
        margin-bottom: 16px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    }
    .set-card-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 14px;
    }
    .set-card-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.2px;
        margin: 0;
    }
    .set-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
        margin-bottom: 16px;
    }
    .set-grid-2 .set-card {
        margin-bottom: 0;
    }
    .set-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
        margin-bottom: 16px;
    }
    .set-grid-5 {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }
    .set-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    }
    .set-kpi-label {
        font-size: 12px;
        font-weight: 500;
        color: #64748b;
        margin-bottom: 6px;
    }
    .set-kpi-value {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 21px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .set-kpi-note {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 6px;
    }
    .set-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 36px;
        padding: 0 15px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #0f172a;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .set-btn:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .set-btn.primary {
        background: #1d6fe8;
        border-color: #1d6fe8;
        color: #ffffff;
    }
    .set-btn.primary:hover {
        background: #1558c0;
    }
    .set-btn.danger {
        color: #dc2626;
        border-color: #fecaca;
    }
    .set-btn.danger:hover {
        background: #fef2f2;
    }
    .set-btn.sm {
        height: 30px;
        padding: 0 11px;
        font-size: 12px;
        border-radius: 7px;
    }
    .set-table-wrap {
        overflow-x: auto;
    }
    table.set-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    table.set-table thead th {
        text-align: left;
        padding: 8px 10px 11px;
        font-size: 11.5px;
        font-weight: 500;
        color: #64748b;
        border-bottom: 1px solid #eef2f6;
        white-space: nowrap;
    }
    table.set-table tbody tr {
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.12s ease;
    }
    table.set-table tbody tr:last-child {
        border-bottom: none;
    }
    table.set-table tbody tr:hover {
        background: #f8fafc;
    }
    table.set-table tbody td {
        padding: 12px 10px;
        color: #0f172a;
        vertical-align: middle;
    }
    @media (max-width: 960px) {
        .set-grid-2,
        .set-grid-3 {
            grid-template-columns: 1fr;
        }
    }
</style>

{{-- Header Halaman Pengaturan --}}
<div class="set-page-header">
    <div>
        <h1 class="set-heading">Pengaturan</h1>
        <p class="set-subtitle">{{ $subtitleText }}</p>
    </div>
</div>

{{-- Pill Tab Navigasi Pengaturan --}}
<div class="set-tabs-row">
    @if($canViewGeneralSettings)
        <a href="{{ route('admin.settings.index', ['tab' => 'umum']) }}"
           class="set-tab-pill {{ $activeTab === 'umum' ? 'active' : '' }}">
            Toko
        </a>
        <a href="{{ route('admin.settings.index', ['tab' => 'akun']) }}"
           class="set-tab-pill {{ $activeTab === 'akun' ? 'active' : '' }}">
            Akun ({{ ($users ?? collect())->count() }})
        </a>
        <a href="{{ route('admin.settings.index', ['tab' => 'cadangan']) }}"
           class="set-tab-pill {{ $activeTab === 'cadangan' ? 'active' : '' }}">
            Cadangan Data
        </a>
    @endif
</div>

@if($activeTab === 'umum' && $canViewGeneralSettings)
    {{-- ===================================================================== --}}
    {{-- TAB 1: TOKO, HARGA DASAR, AREA LAYANAN & MANAJEMEN AKUN               --}}
    {{-- ===================================================================== --}}
    @if(auth()->user()?->isOwner())
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 9px 14px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 8px; font-size: 12.5px; color: #166534;">
                <strong style="color: #14532d;">Cadangan Data:</strong>
                <span>Unduh salinan data transaksi, pelanggan, dan keuangan toko.</span>
            </div>
            <a href="{{ route('admin.settings.backup.export.zip') }}" class="set-btn" style="background: #15803d; color: #ffffff; border: 1px solid #15803d; font-weight: 600; font-size: 12px; height: 30px; padding: 0 12px; text-decoration: none; display: inline-flex; align-items: center; border-radius: 6px;">
                Unduh Backup (.ZIP)
            </a>
        </div>
    @endif

    @php
        $initTokoSub = $tokoSubTab ?? 'main';
    @endphp

    {{-- Sub-menu di dalam Tab Toko: Info Toko | Produk | Pertanyaan (FAQ) --}}
    <div style="display:inline-flex;align-items:center;background:#f1f5f9;padding:4px;border-radius:10px;gap:4px;margin-bottom:16px;flex-wrap:wrap;">
        <button type="button"
                id="tokoSubTabMain"
                onclick="switchTokoSubTab('main')"
                style="border:none;border-radius:7px;padding:7px 14px;font-size:12.5px;font-weight:{{ $initTokoSub === 'main' ? '700' : '600' }};cursor:pointer;font-family:inherit;background:{{ $initTokoSub === 'main' ? '#ffffff' : 'transparent' }};color:{{ $initTokoSub === 'main' ? '#1d6fe8' : '#475569' }};box-shadow:{{ $initTokoSub === 'main' ? '0 1px 2px rgba(15,23,42,0.08)' : 'none' }};transition:all 0.15s ease;">
            Info &amp; Operasional Toko
        </button>
        <button type="button"
                id="tokoSubTabProduk"
                onclick="switchTokoSubTab('produk')"
                style="border:none;border-radius:7px;padding:7px 14px;font-size:12.5px;font-weight:{{ $initTokoSub === 'produk' ? '700' : '600' }};cursor:pointer;font-family:inherit;background:{{ $initTokoSub === 'produk' ? '#ffffff' : 'transparent' }};color:{{ $initTokoSub === 'produk' ? '#1d6fe8' : '#475569' }};box-shadow:{{ $initTokoSub === 'produk' ? '0 1px 2px rgba(15,23,42,0.08)' : 'none' }};transition:all 0.15s ease;">
            Produk ({{ $products->count() }})
        </button>
        <button type="button"
                id="tokoSubTabFaq"
                onclick="switchTokoSubTab('faq')"
                style="border:none;border-radius:7px;padding:7px 14px;font-size:12.5px;font-weight:{{ $initTokoSub === 'faq' ? '700' : '600' }};cursor:pointer;font-family:inherit;background:{{ $initTokoSub === 'faq' ? '#ffffff' : 'transparent' }};color:{{ $initTokoSub === 'faq' ? '#1d6fe8' : '#475569' }};box-shadow:{{ $initTokoSub === 'faq' ? '0 1px 2px rgba(15,23,42,0.08)' : 'none' }};transition:all 0.15s ease;">
            Pertanyaan / FAQ ({{ count($faqItems ?? []) }})
        </button>
    </div>

    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div id="tokoPanelMain" style="{{ $initTokoSub === 'main' ? '' : 'display:none;' }}">
        {{-- BARIS 1: Profil Usaha & Operasional Toko + Harga & Ongkir --}}
        <div class="set-grid-2">
            <div class="set-card">
                <div class="set-card-header">
                    <h2 class="set-card-title">Profil Usaha &amp; Operasional Toko</h2>
                </div>

                <div class="form-group">
                    <label class="form-label">Logo Usaha / Depot</label>
                    <div style="display:flex;align-items:center;gap:14px;padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                        <img src="{{ asset($settings['app_logo'] ?? 'images/logo-toya-transparan.png') }}" id="logoPreviewImg" style="height:44px;max-width:130px;object-fit:contain;background:#ffffff;padding:4px 8px;border:1px solid #cbd5e1;border-radius:6px;" alt="Logo Depot">
                        <div style="flex:1;">
                            <input type="file" name="logo_file" id="logoFileInput" accept="image/png,image/jpeg,image/jpg,image/webp,image/svg+xml" class="form-control" style="font-size:11.5px;padding:4px 8px;">
                            <div style="font-size:11px;color:#64748b;margin-top:3px;">Format PNG/JPG/WEBP. Tampil di nota kasir, sidebar, dan faktur.</div>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="business_name">Nama Usaha / Depot *</label>
                    <input type="text" id="business_name" name="business_name" class="form-control" value="{{ old('business_name', $settings['business_name'] ?? 'TOYA+ Air Minum') }}" required>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label" for="admin_wa">Nomor WhatsApp Admin *</label>
                        <input type="text" id="admin_wa" name="admin_wa" class="form-control" value="{{ old('admin_wa', $settings['admin_wa'] ?? '') }}" required placeholder="6281234567890">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="delivery_estimate">Estimasi Waktu Pengantaran</label>
                        <input type="text" id="delivery_estimate" name="delivery_estimate" class="form-control" value="{{ old('delivery_estimate', $settings['delivery_estimate'] ?? '30 - 60 menit') }}" placeholder="30 - 60 menit">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="depot_address">Alamat Lengkap Depot</label>
                    <input type="text" id="depot_address" name="depot_address" class="form-control" value="{{ old('depot_address', $settings['depot_address'] ?? '') }}" placeholder="Jl. Wayu, Tritih, Cilacap">
                </div>

                <div class="form-group">
                    <label class="form-label" for="operational_hours">Jam Operasional Toko</label>
                    <input type="text" id="operational_hours" name="operational_hours" class="form-control" value="{{ old('operational_hours', $settings['operational_hours'] ?? '07.00 - 17.00 WIB (Setiap Hari)') }}" placeholder="07.00 - 17.00 WIB (Setiap Hari)">
                </div>

                <div class="grid-2" style="margin-bottom:0;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" for="hero_tagline">Slogan / Tagline Website</label>
                        <input type="text" id="hero_tagline" name="hero_tagline" class="form-control" value="{{ old('hero_tagline', $settings['hero_tagline'] ?? 'Kesegaran Alami untuk Keluarga') }}">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" for="promo_banner_text">Pengumuman Promo Berjalan</label>
                        <input type="text" id="promo_banner_text" name="promo_banner_text" class="form-control" value="{{ old('promo_banner_text', $settings['promo_banner_text'] ?? '') }}" placeholder="Gratis ongkir minimal 5 galon...">
                    </div>
                </div>
            </div>

            <div class="set-card">
                <div class="set-card-header">
                    <h2 class="set-card-title">Harga Produk, Ongkos Kirim &amp; Anti-Spam</h2>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label" for="price_isi_ulang">Harga Isi Ulang (Rp) *</label>
                        <input type="number" id="price_isi_ulang" name="price_isi_ulang" class="form-control" value="{{ old('price_isi_ulang', $priceIsiUlang) }}" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="price_galon_baru">Harga Beli Kemasan (Rp) *</label>
                        <input type="number" id="price_galon_baru" name="price_galon_baru" class="form-control" value="{{ old('price_galon_baru', $priceGalonBaru) }}" min="0" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label" for="base_shipping_cost">Ongkos Kirim Dasar (Rp) *</label>
                        <input type="number" id="base_shipping_cost" name="base_shipping_cost" class="form-control" value="{{ old('base_shipping_cost', $shippingCost) }}" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="free_shipping_min_qty">Gratis Ongkir Minimal (Galon) *</label>
                        <input type="number" id="free_shipping_min_qty" name="free_shipping_min_qty" class="form-control" value="{{ old('free_shipping_min_qty', $settings['free_shipping_min_qty'] ?? 5) }}" min="1" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label" for="max_daily_orders">Batas Pesanan/Hari (Anti-Spam) *</label>
                        <input type="number" id="max_daily_orders" name="max_daily_orders" class="form-control" value="{{ old('max_daily_orders', $settings['max_daily_orders'] ?? 3) }}" min="1" max="100" required>
                        <div style="font-size:11px;color:#64748b;margin-top:2px;">Maksimal per nomor HP per hari</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="stock_min_alert">Batas Peringatan Stok Minimum</label>
                        <input type="number" id="stock_min_alert" name="stock_min_alert" class="form-control" value="{{ old('stock_min_alert', $settings['stock_min_alert'] ?? 20) }}" min="1">
                        <div style="font-size:11px;color:#64748b;margin-top:2px;">Alarm merah jika stok galon siap jual di bawah ini</div>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label" for="price_note_text">Keterangan Tambahan Harga &amp; Sewa Galon</label>
                    <textarea id="price_note_text" name="price_note_text" class="form-control" rows="2">{{ old('price_note_text', $settings['price_note_text'] ?? 'Isi Ulang Rp 8.000/galon (tukar galon kosong) | Beli Kemasan Rp 10.000/galon (sudah termasuk isi + sewa galon).') }}</textarea>
                </div>
            </div>
        </div>

        {{-- BARIS 3: Metode Pembayaran & Rekening Bank / QRIS --}}
        <div class="set-grid-2">
            <div class="set-card">
                <div class="set-card-header">
                    <h2 class="set-card-title">Metode Pembayaran Aktif</h2>
                </div>

                <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:14px;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                    <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:#0f172a;cursor:pointer;">
                        <input type="checkbox" name="payment_cod_active" value="1" {{ old('payment_cod_active', $settings['payment_cod_active'] ?? '1') === '1' ? 'checked' : '' }} style="width:16px;height:16px;accent-color:#1d6fe8;">
                        <span>Bayar Tunai di Tempat (COD)</span>
                    </label>
                    <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:#0f172a;cursor:pointer;">
                        <input type="checkbox" name="payment_transfer_active" value="1" {{ old('payment_transfer_active', $settings['payment_transfer_active'] ?? '1') === '1' ? 'checked' : '' }} style="width:16px;height:16px;accent-color:#1d6fe8;">
                        <span>Transfer Bank Manual</span>
                    </label>
                    <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:#0f172a;cursor:pointer;">
                        <input type="checkbox" name="payment_qris_active" value="1" {{ old('payment_qris_active', $settings['payment_qris_active'] ?? '0') === '1' ? 'checked' : '' }} style="width:16px;height:16px;accent-color:#1d6fe8;">
                        <span>Pembayaran QRIS Dinamis</span>
                    </label>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label">Foto / Barcode QRIS Toko (Aktif di Checkout &amp; Sukses Pesanan)</label>
                    <div style="display:flex;align-items:flex-start;gap:14px;padding:12px;background:#ffffff;border:1.5px dashed #cbd5e1;border-radius:10px;">
                        <img src="{{ asset($settings['qris_image'] ?? 'images/qris-toya.svg') }}" id="qrisPreviewImg" style="width:100px;height:100px;object-fit:contain;background:#ffffff;padding:4px;border:1px solid #e2e8f0;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,0.05);" alt="Barcode QRIS">
                        <div style="flex:1;">
                            <div style="font-size:12px;font-weight:700;color:#0f172a;margin-bottom:2px;">Unggah Foto QRIS dari m-Banking / E-Wallet</div>
                            <div style="font-size:11.5px;color:#64748b;line-height:1.4;margin-bottom:6px;">
                                Tinggal screenshot atau foto barcode QRIS (BCA, BRI, Mandiri, GoPay, DANA, dll) lalu unggah di sini. Pelanggan akan langsung melihat QRIS ini saat memesan.
                            </div>
                            <input type="file" name="qris_file" id="qrisFileInput" accept="image/png,image/jpeg,image/jpg,image/webp,image/svg+xml" class="form-control" style="font-size:11.5px;padding:4px 8px;">
                            <input type="hidden" name="qris_image" value="{{ $settings['qris_image'] ?? 'images/qris-toya.svg' }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="set-card">
                <div class="set-card-header">
                    <h2 class="set-card-title">Informasi Rekening Bank &amp; E-Wallet</h2>
                </div>

                <div style="font-size:12px;font-weight:700;color:#1e40af;margin-bottom:8px;">Rekening Bank 1 (Utama)</div>
                <div class="grid-3" style="margin-bottom:12px;">
                    <div>
                        <label class="form-label" for="bank_name">Nama Bank</label>
                        <input type="text" id="bank_name" name="bank_name" class="form-control" value="{{ old('bank_name', $settings['bank_name'] ?? 'BCA') }}" placeholder="BCA">
                    </div>
                    <div>
                        <label class="form-label" for="bank_account">Nomor Rekening</label>
                        <input type="text" id="bank_account" name="bank_account" class="form-control" value="{{ old('bank_account', $settings['bank_account'] ?? '') }}" placeholder="1234567890">
                    </div>
                    <div>
                        <label class="form-label" for="bank_holder">Atas Nama</label>
                        <input type="text" id="bank_holder" name="bank_holder" class="form-control" value="{{ old('bank_holder', $settings['bank_holder'] ?? '') }}" placeholder="TOYA+ Air Minum">
                    </div>
                </div>

                <div style="font-size:12px;font-weight:700;color:#475569;margin-bottom:8px;padding-top:6px;border-top:1px dashed #e2e8f0;">Rekening Bank 2 / E-Wallet (Cadangan / Opsional)</div>
                <div class="grid-3" style="margin-bottom:0;">
                    <div>
                        <label class="form-label" for="bank_name_2">Nama Bank / E-Wallet</label>
                        <input type="text" id="bank_name_2" name="bank_name_2" class="form-control" value="{{ old('bank_name_2', $settings['bank_name_2'] ?? '') }}" placeholder="DANA / BRI / Mandiri">
                    </div>
                    <div>
                        <label class="form-label" for="bank_account_2">No. Rekening / No. HP</label>
                        <input type="text" id="bank_account_2" name="bank_account_2" class="form-control" value="{{ old('bank_account_2', $settings['bank_account_2'] ?? '') }}" placeholder="0812-xxxx-xxxx">
                    </div>
                    <div>
                        <label class="form-label" for="bank_holder_2">Atas Nama</label>
                        <input type="text" id="bank_holder_2" name="bank_holder_2" class="form-control" value="{{ old('bank_holder_2', $settings['bank_holder_2'] ?? '') }}" placeholder="Nama Pemilik">
                    </div>
                </div>
            </div>
        </div>

        {{-- BARIS 4: Struk Thermal Kasir & Presensi GPS --}}
        <div class="set-grid-2">
            <div class="set-card">
                <div class="set-card-header">
                    <h2 class="set-card-title">Format Nota &amp; Struk Thermal Kasir</h2>
                </div>

                <div class="form-group">
                    <label class="form-label" for="receipt_header_title">Judul Header Struk Kasir</label>
                    <input type="text" id="receipt_header_title" name="receipt_header_title" class="form-control" value="{{ old('receipt_header_title', $settings['receipt_header_title'] ?? 'TOYA+ Mata Air Pegunungan') }}" placeholder="TOYA+ Mata Air Pegunungan">
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label" for="receipt_address">Alamat pada Struk</label>
                        <input type="text" id="receipt_address" name="receipt_address" class="form-control" value="{{ old('receipt_address', $settings['receipt_address'] ?? $settings['depot_address'] ?? 'Jl. Wayu, Tritih, Cilacap') }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="receipt_phone">No. Telp pada Struk</label>
                        <input type="text" id="receipt_phone" name="receipt_phone" class="form-control" value="{{ old('receipt_phone', $settings['receipt_phone'] ?? $settings['admin_wa'] ?? '0812-0000-0000') }}">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label" for="receipt_footer_note">Pesan Kaki Struk (Ucapan Terima Kasih)</label>
                    <textarea id="receipt_footer_note" name="receipt_footer_note" class="form-control" rows="2">{{ old('receipt_footer_note', $settings['receipt_footer_note'] ?? 'Terima kasih atas pesanan Anda! Air murni, higienis & segar.') }}</textarea>
                </div>
            </div>

            <div class="set-card">
                <div class="set-card-header">
                    <h2 class="set-card-title">Lokasi GPS &amp; Jam Presensi Kerja</h2>
                </div>

                <div class="form-group">
                    <label class="form-label" for="attendance_depot_name">Nama Titik Lokasi Presensi</label>
                    <input type="text" id="attendance_depot_name" name="attendance_depot_name" class="form-control" value="{{ old('attendance_depot_name', $settings['attendance_depot_name'] ?? 'Depot Utama TOYA+ (Tritih Wetan)') }}">
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label" for="attendance_depot_lat">Latitude GPS</label>
                        <input type="text" id="attendance_depot_lat" name="attendance_depot_lat" class="form-control" value="{{ old('attendance_depot_lat', $settings['attendance_depot_lat'] ?? '-7.68412') }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="attendance_depot_lng">Longitude GPS</label>
                        <input type="text" id="attendance_depot_lng" name="attendance_depot_lng" class="form-control" value="{{ old('attendance_depot_lng', $settings['attendance_depot_lng'] ?? '109.02534') }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="attendance_radius_meters">Radius Toleransi (m)</label>
                        <input type="number" id="attendance_radius_meters" name="attendance_radius_meters" class="form-control" value="{{ old('attendance_radius_meters', $settings['attendance_radius_meters'] ?? 150) }}" min="10" max="5000">
                    </div>
                </div>

                <div class="grid-3" style="margin-bottom:0;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" for="attendance_work_start">Jam Masuk</label>
                        <input type="text" id="attendance_work_start" name="attendance_work_start" class="form-control" value="{{ old('attendance_work_start', $settings['attendance_work_start'] ?? '07:00') }}" placeholder="07:00">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" for="attendance_work_end">Jam Pulang</label>
                        <input type="text" id="attendance_work_end" name="attendance_work_end" class="form-control" value="{{ old('attendance_work_end', $settings['attendance_work_end'] ?? '17:00') }}" placeholder="17:00">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" for="attendance_late_tolerance">Toleransi Telat (m)</label>
                        <input type="number" id="attendance_late_tolerance" name="attendance_late_tolerance" class="form-control" value="{{ old('attendance_late_tolerance', $settings['attendance_late_tolerance'] ?? 15) }}" min="0" max="120">
                    </div>
                </div>
            </div>
        </div>
        </div>{{-- /#tokoPanelMain --}}

        {{-- SUB-TAB 2: Pertanyaan Umum (FAQ) Halaman Depan --}}
        <div id="tokoPanelFaq" style="{{ $initTokoSub === 'faq' ? '' : 'display:none;' }}">
        <div class="set-card">
            <input type="hidden" name="faq_form_submitted" value="1">
            <div class="set-card-header" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                <div>
                    <h2 class="set-card-title">Pertanyaan Umum (FAQ) Halaman Depan</h2>
                    <p style="font-size:12px;color:#64748b;margin:3px 0 0 0;">
                        Ubah, tambah, atau hapus daftar pertanyaan yang tampil di bagian FAQ halaman utama website.
                    </p>
                </div>
                @if(! $isManagerReadOnly)
                    <button type="button" class="set-btn sm" onclick="addFaqSettingRow()" style="background:#eff6ff;color:#1d4ed8;border-color:#93c5fd;font-weight:600;">
                        + Tambah Pertanyaan
                    </button>
                @endif
            </div>

            <div id="faqSettingsList" style="display:flex;flex-direction:column;gap:12px;">
                @foreach(($faqItems ?? []) as $faqIdx => $faq)
                    <div class="faq-setting-row" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">
                            <span class="faq-row-number" style="font-size:12px;font-weight:700;color:#1e293b;">Pertanyaan #{{ $faqIdx + 1 }}</span>
                            @if(! $isManagerReadOnly)
                                <button type="button" class="set-btn sm danger" onclick="removeFaqSettingRow(this)" style="padding:3px 9px;font-size:11.5px;">
                                    Hapus
                                </button>
                            @endif
                        </div>
                        <div class="form-group" style="margin-bottom:8px;">
                            <label class="form-label" style="font-size:11.5px;">Pertanyaan</label>
                            <input type="text" name="faq_questions[]" class="form-control" value="{{ $faq['question'] ?? '' }}" placeholder="Tulis pertanyaan..." {{ $isManagerReadOnly ? 'readonly' : '' }}>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:11.5px;">Jawaban</label>
                            <textarea name="faq_answers[]" class="form-control" rows="2" placeholder="Tulis jawaban..." {{ $isManagerReadOnly ? 'readonly' : '' }}>{{ $faq['answer'] ?? '' }}</textarea>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <script>
            function renumberFaqSettingRows() {
                document.querySelectorAll('#faqSettingsList .faq-setting-row').forEach(function (row, idx) {
                    const num = row.querySelector('.faq-row-number');
                    if (num) num.textContent = 'Pertanyaan #' + (idx + 1);
                });
            }

            function addFaqSettingRow() {
                const list = document.getElementById('faqSettingsList');
                if (!list) return;
                const count = list.querySelectorAll('.faq-setting-row').length + 1;
                const div = document.createElement('div');
                div.className = 'faq-setting-row';
                div.style.cssText = 'background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;';
                div.innerHTML = ''
                    + '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">'
                    + '  <span class="faq-row-number" style="font-size:12px;font-weight:700;color:#1e293b;">Pertanyaan #' + count + '</span>'
                    + '  <button type="button" class="set-btn sm danger" onclick="removeFaqSettingRow(this)" style="padding:3px 9px;font-size:11.5px;">Hapus</button>'
                    + '</div>'
                    + '<div class="form-group" style="margin-bottom:8px;">'
                    + '  <label class="form-label" style="font-size:11.5px;">Pertanyaan</label>'
                    + '  <input type="text" name="faq_questions[]" class="form-control" placeholder="Tulis pertanyaan baru...">'
                    + '</div>'
                    + '<div class="form-group" style="margin-bottom:0;">'
                    + '  <label class="form-label" style="font-size:11.5px;">Jawaban</label>'
                    + '  <textarea name="faq_answers[]" class="form-control" rows="2" placeholder="Tulis jawaban..."></textarea>'
                    + '</div>';
                list.appendChild(div);
                const firstInput = div.querySelector('input');
                if (firstInput) firstInput.focus();
            }

            function removeFaqSettingRow(btn) {
                const row = btn.closest('.faq-setting-row');
                if (row) {
                    row.remove();
                    renumberFaqSettingRows();
                }
            }

            function switchTokoSubTab(mode) {
                const panels = {
                    main: document.getElementById('tokoPanelMain'),
                    produk: document.getElementById('tokoPanelProduk'),
                    faq: document.getElementById('tokoPanelFaq'),
                };
                const tabs = {
                    main: document.getElementById('tokoSubTabMain'),
                    produk: document.getElementById('tokoSubTabProduk'),
                    faq: document.getElementById('tokoSubTabFaq'),
                };
                Object.keys(panels).forEach(function (key) {
                    const active = key === mode;
                    if (panels[key]) panels[key].style.display = active ? '' : 'none';
                    if (tabs[key]) {
                        tabs[key].style.background = active ? '#ffffff' : 'transparent';
                        tabs[key].style.color = active ? '#1d6fe8' : '#475569';
                        tabs[key].style.fontWeight = active ? '700' : '600';
                        tabs[key].style.boxShadow = active ? '0 1px 2px rgba(15,23,42,0.08)' : 'none';
                    }
                });
                const saveWrap = document.getElementById('tokoSaveBtnWrap');
                if (saveWrap) {
                    saveWrap.style.display = mode === 'produk' ? 'none' : 'flex';
                }
            }
        </script>
        </div>{{-- /#tokoPanelFaq --}}

        @if(! $isManagerReadOnly)
            <div id="tokoSaveBtnWrap" style="display:{{ $initTokoSub === 'produk' ? 'none' : 'flex' }};justify-content:flex-end;margin-bottom:20px;">
                <button type="submit" class="set-btn primary" style="font-size:13.5px;padding:9px 24px;">Simpan Pengaturan Website</button>
            </div>
        @endif
    </form>

    {{-- SUB-TAB 3: Produk (di luar form utama agar form CRUD produk tidak nested) --}}
    <div id="tokoPanelProduk" style="{{ $initTokoSub === 'produk' ? '' : 'display:none;' }}">
        @if(! $isManagerReadOnly)
            <div class="set-card" id="addProductCard" style="display:none;border-color:#93c5fd;background:#f8fbff;">
                <div class="set-card-header">
                    <h2 class="set-card-title">Tambah Produk Baru</h2>
                    <button type="button" class="set-btn sm" onclick="toggleAddProductForm()">Tutup</button>
                </div>
                <form action="{{ route('admin.catalog.products.store') }}" method="POST">
                    @csrf
                    <div class="grid-4" style="margin-bottom:14px;">
                        <div>
                            <label class="form-label">Nama Produk *</label>
                            <input type="text" name="name" class="form-control" required placeholder="Contoh: Galon Mini / Air Kemasan">
                        </div>
                        <div>
                            <label class="form-label">Harga (Rp) *</label>
                            <input type="number" name="price" class="form-control" min="0" required placeholder="15000">
                        </div>
                        <div>
                            <label class="form-label">Satuan *</label>
                            <input type="text" name="unit" class="form-control" value="galon" required placeholder="galon / dus">
                        </div>
                        <div>
                            <label class="form-label">Status Ketersediaan</label>
                            <select name="is_active" class="form-control">
                                <option value="1" selected>Aktif</option>
                                <option value="0">Tidak Aktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Deskripsi Produk</label>
                        <input type="text" name="price_description" class="form-control" placeholder="Keterangan singkat produk...">
                    </div>
                    <div style="display:flex;gap:8px;justify-content:flex-end;">
                        <button type="button" class="set-btn" onclick="toggleAddProductForm()">Batal</button>
                        <button type="submit" class="set-btn primary">Simpan Produk Baru</button>
                    </div>
                </form>
            </div>
        @endif

        <div class="set-card">
            <div class="set-card-header" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                <div>
                    <h2 class="set-card-title">Daftar Produk</h2>
                    <p style="font-size:12px;color:#64748b;margin:3px 0 0 0;">
                        Perubahan harga produk hanya berlaku untuk pesanan baru. Untuk produk yang pernah dipesan, nonaktifkan daripada menghapus permanen.
                    </p>
                </div>
                @if(! $isManagerReadOnly)
                    <button type="button" class="set-btn primary sm" onclick="toggleAddProductForm()">
                        + Tambah Produk
                    </button>
                @endif
            </div>

            @if($products->isEmpty())
                <div style="padding:20px 8px;text-align:center;font-size:13px;color:#64748b;">
                    Belum ada produk yang terdaftar di database.
                </div>
            @else
                <div class="set-table-wrap">
                    <table class="set-table">
                        <thead>
                            <tr>
                                <th>Nama Produk</th>
                                <th>Harga</th>
                                <th>Deskripsi</th>
                                <th>Status</th>
                                <th>Tanggal Pembaruan</th>
                                @if(! $isManagerReadOnly)
                                    <th style="text-align:right;">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($products as $product)
                                <tr>
                                    <td style="font-weight:600;">{{ $product->name }}</td>
                                    <td style="font-weight:600;white-space:nowrap;font-variant-numeric:tabular-nums;">
                                        Rp {{ number_format($product->price, 0, ',', '.') }}
                                    </td>
                                    <td style="max-width:360px;color:#475569;">
                                        {{ $product->price_description ?: '-' }}
                                    </td>
                                    <td>
                                        @if($product->is_active)
                                            <span class="badge badge-selesai">Aktif</span>
                                        @else
                                            <span class="badge badge-dibatalkan">Tidak Aktif</span>
                                        @endif
                                    </td>
                                    <td style="white-space:nowrap;color:#64748b;font-size:12.5px;">
                                        {{ $product->updated_at ? $product->updated_at->format('d/m/Y H:i') : '-' }}
                                    </td>
                                    @if(! $isManagerReadOnly)
                                        <td style="text-align:right;">
                                            <div style="display:inline-flex;gap:6px;flex-wrap:nowrap;">
                                                <button type="button"
                                                        class="set-btn sm"
                                                        onclick="toggleEditProduct({{ $product->id }})">
                                                    Ubah
                                                </button>
                                                <form id="deleteProductForm-{{ $product->id }}" action="{{ route('admin.catalog.products.delete', $product) }}" method="POST" style="display:inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="set-btn sm danger"
                                                            onclick="openConfirmModal(document.getElementById('deleteProductForm-{{ $product->id }}'), 'Hapus Produk {{ addslashes($product->name) }}?', 'Produk ini akan dihapus secara permanen dari katalog.')">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                                @if(! $isManagerReadOnly)
                                    <tr id="editProductRow-{{ $product->id }}" style="display:none;background:#f8fafc;">
                                        <td colspan="6" style="padding:18px;">
                                            <form action="{{ route('admin.catalog.products.update', $product) }}" method="POST">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="unit" value="{{ $product->unit ?: 'galon' }}">
                                                <input type="hidden" name="sort_order" value="{{ $product->sort_order ?: 1 }}">

                                                <div style="font-size:13.5px;font-weight:700;color:#0f172a;margin-bottom:12px;">
                                                    Edit Produk: {{ $product->name }}
                                                </div>

                                                <div class="grid-3" style="margin-bottom:12px;">
                                                    <div>
                                                        <label class="form-label">Nama Produk *</label>
                                                        <input type="text" name="name" class="form-control" value="{{ $product->name }}" required>
                                                    </div>
                                                    <div>
                                                        <label class="form-label">Harga (Rp) *</label>
                                                        <input type="number" name="price" class="form-control" value="{{ $product->price }}" min="0" required>
                                                    </div>
                                                    <div>
                                                        <label class="form-label">Status Produk</label>
                                                        <select name="is_active" class="form-control">
                                                            <option value="1" {{ $product->is_active ? 'selected' : '' }}>Aktif</option>
                                                            <option value="0" {{ ! $product->is_active ? 'selected' : '' }}>Tidak Aktif</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="form-group">
                                                    <label class="form-label">Deskripsi Produk</label>
                                                    <input type="text" name="price_description" class="form-control" value="{{ $product->price_description }}">
                                                </div>

                                                <div style="display:flex;gap:8px;justify-content:flex-end;">
                                                    <button type="button" class="set-btn sm" onclick="toggleEditProduct({{ $product->id }})">Batal</button>
                                                    <button type="submit" class="set-btn sm primary">Simpan Perubahan</button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        @if($priceHistories->isNotEmpty())
            <div class="set-card" style="margin-bottom:0;">
                <div class="set-card-header">
                    <div>
                        <h2 class="set-card-title">Riwayat Perubahan Harga Produk</h2>
                        <p style="font-size:12px;color:#64748b;margin:3px 0 0 0;">
                            Pesanan lama tetap mempertahankan harga saat transaksi dibuat.
                        </p>
                    </div>
                </div>
                <div class="set-table-wrap">
                    <table class="set-table">
                        <thead>
                            <tr>
                                <th>Tanggal Perubahan</th>
                                <th>Nama Produk</th>
                                <th>Harga Sebelumnya</th>
                                <th>Harga Baru</th>
                                <th>Diubah Oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($priceHistories as $ph)
                                <tr>
                                    <td style="font-size:12.5px;color:#64748b;">{{ $ph->created_at ? $ph->created_at->format('d/m/Y H:i') : '-' }}</td>
                                    <td style="font-weight:600;">{{ $ph->product?->name ?? '-' }}</td>
                                    <td>Rp {{ number_format($ph->old_price, 0, ',', '.') }}</td>
                                    <td style="font-weight:700;color:#059669;">Rp {{ number_format($ph->new_price, 0, ',', '.') }}</td>
                                    <td>{{ $ph->changed_by ?: 'Admin' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>{{-- /#tokoPanelProduk --}}

@elseif($activeTab === 'akun' && $canViewGeneralSettings)
    {{-- ===================================================================== --}}
    {{-- TAB 2: MANAJEMEN AKUN PENGGUNA                                        --}}
    {{-- ===================================================================== --}}
    <div class="set-card" style="margin-bottom:0;">
        <div class="set-card-header">
            <div>
                <h2 class="set-card-title">Manajemen Akun Pengguna (Admin/Pengelola &amp; Akses Manager)</h2>
                <p style="font-size:12px;color:#64748b;margin:3px 0 0 0;">
                    Kelola akun Admin/Pengelola (input operasional &amp; keuangan) serta akun khusus Manager (akses pantau transparan / Read-Only).
                </p>
            </div>
        </div>

        @if(! $isManagerReadOnly)
            <form action="{{ route('admin.settings.users.store') }}" method="POST" style="padding:16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:18px;">
                @csrf
                <div style="font-size:13px;font-weight:700;color:#0f172a;margin-bottom:12px;">+ Tambah Akun Pengguna Baru</div>
                <div class="grid-4" style="margin-bottom:12px;align-items:end;">
                    <div>
                        <label class="form-label">Nama Lengkap *</label>
                        <input type="text" name="name" class="form-control" required placeholder="Contoh: Pak Budi (Manager)">
                    </div>
                    <div>
                        <label class="form-label">Email Login *</label>
                        <input type="email" name="email" class="form-control" required placeholder="manager2@toyaplus.id">
                    </div>
                    <div>
                        <label class="form-label">Peran / Hak Akses *</label>
                        <select name="role" class="form-control" required>
                            <option value="admin">Admin (Akses Penuh Seluruh Sistem)</option>
                            <option value="manager">Manager (Akses Pantau Transparan / Read-Only)</option>
                            <option value="staff">Staff / Pengantar (Antrean Antar &amp; Mode HP Kurir)</option>
                            <option value="kasir">Kasir (Kasir Transaksi &amp; Input Pesanan)</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Password Awal *</label>
                        <input type="password" name="password" class="form-control" required minlength="6" placeholder="Minimal 6 karakter">
                    </div>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                    <span style="font-size:11.5px;color:#64748b;">
                        Akun berperan <strong>Staff / Pengantar</strong> otomatis tersinkron ke daftar Pengantar dan pilihan ganti akun di pojok kanan atas.
                    </span>
                    <button type="submit" class="set-btn primary">Tambah Akun</button>
                </div>
            </form>
        @endif

        <div class="set-table-wrap">
            <table class="set-table">
                <thead>
                    <tr>
                        <th>Nama Pengguna</th>
                        <th>Email Login</th>
                        <th>Peran &amp; Hak Akses</th>
                        <th>Status</th>
                        @if(auth()->user()?->isOwner())
                            <th style="text-align:right;">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach(($users ?? collect()) as $usr)
                        <tr>
                            <td style="font-weight:600;">{{ $usr->name }}</td>
                            <td>{{ $usr->email }}</td>
                            <td>
                                <span class="badge {{ $usr->role === 'manager' ? 'badge-dikonfirmasi' : ($usr->role === 'staff' ? 'badge-diproses' : ($usr->role === 'kasir' ? 'badge-dikirim' : 'badge-selesai')) }}">
                                    {{ $usr->roleLabel() }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ ($usr->is_active ?? true) ? 'badge-lunas' : 'badge-belum' }}">
                                    {{ ($usr->is_active ?? true) ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            @if(auth()->user()?->isOwner())
                                <td style="text-align:right;">
                                    <div style="display:inline-flex;gap:6px;align-items:center;">
                                        <button type="button"
                                                class="set-btn sm"
                                                data-id="{{ $usr->id }}"
                                                data-name="{{ $usr->name }}"
                                                data-email="{{ $usr->email }}"
                                                data-role="{{ $usr->role }}"
                                                data-active="{{ ($usr->is_active ?? true) ? '1' : '0' }}"
                                                data-action="{{ route('admin.settings.users.update', $usr) }}"
                                                onclick="openEditUserModal(this)"
                                                style="padding:4px 10px;font-size:12px;display:inline-flex;align-items:center;gap:4px;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                            </svg>
                                            <span>Edit</span>
                                        </button>

                                        @if($usr->id !== auth()->id())
                                            <form id="deleteUserForm-{{ $usr->id }}" action="{{ route('admin.settings.users.destroy', $usr) }}" method="POST" style="display:inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                        class="set-btn sm danger"
                                                        onclick="openConfirmModal(document.getElementById('deleteUserForm-{{ $usr->id }}'), 'Hapus Akun {{ addslashes($usr->name) }}?', 'Akun ini akan dihapus permanen dari sistem dan tidak dapat login lagi.')"
                                                        style="padding:4px 10px;font-size:12px;display:inline-flex;align-items:center;gap:4px;">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <polyline points="3 6 5 6 21 6"></polyline>
                                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                    </svg>
                                                    <span>Hapus</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Edit Akun Pengguna --}}
    @if(auth()->user()?->isOwner())
        <div id="editUserModal" style="position:fixed;inset:0;background:rgba(15,23,42,0.5);display:none;align-items:center;justify-content:center;z-index:9999;padding:16px;">
            <div style="background:#ffffff;border-radius:12px;max-width:480px;width:100%;padding:22px;box-shadow:0 12px 30px rgba(0,0,0,0.18);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;border-bottom:1px solid #e2e8f0;padding-bottom:12px;">
                    <h3 style="font-size:16px;font-weight:700;color:#0f172a;margin:0;">Edit Akun Pengguna</h3>
                    <button type="button" onclick="closeEditUserModal()" style="border:none;background:none;font-size:22px;color:#64748b;cursor:pointer;line-height:1;padding:0 4px;">&times;</button>
                </div>

                <form id="editUserForm" method="POST" action="">
                    @csrf
                    @method('PUT')

                    <div class="form-group" style="margin-bottom:12px;">
                        <label class="form-label" for="editUserName">Nama Pengguna *</label>
                        <input type="text" id="editUserName" name="name" class="form-control" required>
                    </div>

                    <div class="form-group" style="margin-bottom:12px;">
                        <label class="form-label" for="editUserEmail">Email Login *</label>
                        <input type="email" id="editUserEmail" name="email" class="form-control" required>
                    </div>

                    <div class="form-group" style="margin-bottom:12px;">
                        <label class="form-label" for="editUserRole">Peran &amp; Hak Akses *</label>
                        <select id="editUserRole" name="role" class="form-control" required>
                            <option value="owner">Admin Utama (Owner / Pemilik)</option>
                            <option value="admin">Admin (Akses Penuh Seluruh Sistem)</option>
                            <option value="manager">Manager (Akses Pantau Transparan / Read-Only)</option>
                            <option value="staff">Staff (Operasional Depot &amp; Gudang)</option>
                            <option value="kasir">Kasir (Kasir Transaksi &amp; Input Pesanan)</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom:12px;">
                        <label class="form-label" for="editUserPassword">Password Baru (Opsional)</label>
                        <input type="password" id="editUserPassword" name="password" class="form-control" minlength="6" placeholder="Kosongkan jika tidak ingin mengubah password">
                        <small style="font-size:11.5px;color:#64748b;display:block;margin-top:3px;">Biarkan kosong jika tetap menggunakan password saat ini.</small>
                    </div>

                    <div class="form-group" style="margin-bottom:18px;">
                        <label class="form-label" for="editUserStatus">Status Akun</label>
                        <select id="editUserStatus" name="is_active" class="form-control">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                        <button type="button" class="btn btn-secondary" onclick="closeEditUserModal()">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

@elseif($activeTab === 'stok')
    {{-- ===================================================================== --}}
    {{-- TAB 3: STOK AIR, GALON KOSONG & PELACAKAN GALON PINJAM                --}}
    {{-- ===================================================================== --}}
    @if($stockWaterReady <= $stockMinAlert || $stockEmptyGallons <= $stockMinAlert)
        <div class="alert alert-warning" style="margin-bottom:16px;">
            <strong>Peringatan Stok Menipis:</strong> Saldo stok berada di bawah batas aman ({{ $stockMinAlert }} galon). Segera lakukan pengisian produksi atau tarik galon pinjam pelanggan.
        </div>
    @endif

    {{-- 3 Kartu Ringkasan Stok --}}
    <div class="set-grid-3">
        <div class="set-kpi-card">
            <div class="set-kpi-label">Stok Air Isi Siap Jual</div>
            <div class="set-kpi-value">{{ number_format($stockWaterReady, 0, ',', '.') }} Galon</div>
            <div class="set-kpi-note">Berkurang otomatis saat pesanan berstatus Selesai</div>
        </div>
        <div class="set-kpi-card">
            <div class="set-kpi-label">Stok Galon Kosong TOYA+</div>
            <div class="set-kpi-value">{{ number_format($stockEmptyGallons, 0, ',', '.') }} Galon</div>
            <div class="set-kpi-note">Tersedia di depot untuk produksi isi ulang</div>
        </div>
        <div class="set-kpi-card">
            <div class="set-kpi-label">Galon Dipinjam Pelanggan</div>
            <div class="set-kpi-value" style="color:#d97706;">{{ number_format($totalBorrowedGallons, 0, ',', '.') }} Galon</div>
            <div class="set-kpi-note">Dari skema Beli Kemasan (Isi + Sewa Galon)</div>
        </div>
    </div>

    @if(! $isManagerReadOnly)
        <div class="set-grid-2">
            {{-- Form Mutasi Stok --}}
            <div class="set-card">
                <div class="set-card-header">
                    <h2 class="set-card-title">Input Mutasi / Penyesuaian Stok</h2>
                </div>
                <form action="{{ route('admin.stock.adjust') }}" method="POST">
                    @csrf
                    <div class="grid-2" style="margin-bottom:0;">
                        <div class="form-group">
                            <label class="form-label">Jenis Stok *</label>
                            <select name="stock_type" class="form-control" required>
                                <option value="air_siap_jual">Stok Air Isi Siap Jual</option>
                                <option value="galon_kosong">Stok Galon Kosong TOYA+</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tipe Mutasi *</label>
                            <select name="movement_type" class="form-control" required>
                                <option value="masuk">Stok Masuk (+ Produksi / Pembelian)</option>
                                <option value="keluar">Stok Keluar (- Rusak / Terpakai)</option>
                                <option value="penyesuaian">Penyesuaian Stok Fisik (Set Saldo Akhir)</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid-2" style="margin-bottom:0;">
                        <div class="form-group">
                            <label class="form-label">Jumlah Galon *</label>
                            <input type="number" name="quantity" class="form-control" min="1" required placeholder="Contoh: 50">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Keterangan Mutasi *</label>
                            <input type="text" name="description" class="form-control" required placeholder="Contoh: Produksi pagi 50 galon">
                        </div>
                    </div>
                    <button type="submit" class="set-btn primary">Simpan Mutasi Stok</button>
                </form>
            </div>

            {{-- Form Catat Pinjaman Galon Manual --}}
            <div class="set-card">
                <div class="set-card-header">
                    <h2 class="set-card-title">Catat Pinjaman Galon Baru (Manual)</h2>
                </div>
                <p style="font-size:12px;color:#64748b;margin:-6px 0 12px 0;">
                    Pesanan <em>Beli Kemasan</em> dari website otomatis tercatat di bawah. Gunakan form ini jika ingin mencatat pinjaman galon lama secara manual.
                </p>
                <form action="{{ route('admin.stock.loans.store') }}" method="POST">
                    @csrf
                    <div class="grid-2" style="margin-bottom:0;">
                        <div class="form-group">
                            <label class="form-label">Nama Pelanggan *</label>
                            <input type="text" name="customer_name" class="form-control" required placeholder="Nama peminjam">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nomor WhatsApp *</label>
                            <input type="text" name="customer_phone" class="form-control" required placeholder="081234567890">
                        </div>
                    </div>
                    <div class="grid-3" style="margin-bottom:0;">
                        <div class="form-group">
                            <label class="form-label">Jumlah Galon Dipinjam *</label>
                            <input type="number" name="quantity_loaned" class="form-control" value="1" min="1" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tanggal Pinjam *</label>
                            <input type="date" name="loan_date" class="form-control" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Catatan</label>
                            <input type="text" name="notes" class="form-control" placeholder="Beli Kemasan">
                        </div>
                    </div>
                    <button type="submit" class="set-btn primary">Catat Pinjaman Galon</button>
                </form>
            </div>
        </div>
    @endif

    {{-- Daftar Pelacakan Galon Pinjam --}}
    <div class="set-card">
        <div class="set-card-header">
            <div>
                <h2 class="set-card-title">Daftar Pelacakan Galon Pinjam (Skema Beli Kemasan)</h2>
                <p style="font-size:12px;color:#64748b;margin:3px 0 0 0;">
                    Memantau berapa galon milik TOYA+ yang sedang dipegang pelanggan dan mencatat pengembaliannya.
                </p>
            </div>

            <form action="{{ route('admin.settings.index') }}" method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
                <input type="hidden" name="tab" value="stok">
                <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Cari nama / WA..." style="width:175px;min-height:34px;padding:6px 10px;">
                <select name="loan_status" class="form-control" style="width:auto;min-height:34px;padding:6px 10px;">
                    <option value="">Semua Status</option>
                    <option value="dipinjam" {{ request('loan_status') === 'dipinjam' ? 'selected' : '' }}>Masih Dipinjam</option>
                    <option value="sebagian_kembali" {{ request('loan_status') === 'sebagian_kembali' ? 'selected' : '' }}>Kembali Sebagian</option>
                    <option value="kembali" {{ request('loan_status') === 'kembali' ? 'selected' : '' }}>Sudah Kembali Semua</option>
                </select>
                <button type="submit" class="set-btn sm">Filter</button>
            </form>
        </div>

        <div class="set-table-wrap">
            <table class="set-table">
                <thead>
                    <tr>
                        <th>Pelanggan &amp; WA</th>
                        <th>Tgl Pinjam</th>
                        <th>Dipinjam</th>
                        <th>Sudah Kembali</th>
                        <th>Sisa di Pelanggan</th>
                        <th>Status &amp; Tgl Kembali</th>
                        @if(! $isManagerReadOnly)
                            <th>Catat Pengembalian Galon</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($gallonLoans as $loan)
                        <tr>
                            <td>
                                <strong>{{ $loan->customer_name }}</strong><br>
                                <span style="font-size:12px;color:#64748b;">{{ $loan->customer_phone }}</span>
                                @if($loan->notes)
                                    <div style="font-size:11px;color:#64748b;">{{ $loan->notes }}</div>
                                @endif
                            </td>
                            <td>{{ $loan->loan_date ? $loan->loan_date->format('d/m/Y') : '-' }}</td>
                            <td><strong>{{ $loan->quantity_loaned }} galon</strong></td>
                            <td>{{ $loan->quantity_returned }} galon</td>
                            <td style="font-weight:700;color:{{ $loan->remainingQty() > 0 ? '#d97706' : '#059669' }};">
                                {{ $loan->remainingQty() }} galon
                            </td>
                            <td>
                                <span class="badge {{ $loan->status === 'kembali' ? 'badge-selesai' : 'badge-baru' }}">
                                    {{ $loan->statusLabel() }}
                                </span>
                                @if($loan->returned_date)
                                    <div style="font-size:11px;color:#64748b;margin-top:2px;">Kembali: {{ $loan->returned_date->format('d/m/Y') }}</div>
                                @endif
                            </td>
                            @if(! $isManagerReadOnly)
                                <td>
                                    @if($loan->remainingQty() > 0)
                                        <form action="{{ route('admin.stock.loans.return', $loan) }}" method="POST" style="display:flex;gap:6px;align-items:center;">
                                            @csrf
                                            <input type="number" name="return_qty" value="{{ $loan->remainingQty() }}" min="1" max="{{ $loan->remainingQty() }}" class="form-control" style="width:70px;min-height:32px;padding:4px 8px;">
                                            <button type="submit" class="set-btn sm primary">Terima Kembali</button>
                                        </form>
                                    @else
                                        <span style="font-size:12px;color:#059669;font-weight:600;">Lengkap</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isManagerReadOnly ? 6 : 7 }}" style="text-align:center;padding:24px;color:#64748b;">
                                Belum ada catatan pinjaman galon.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($gallonLoans, 'hasPages') && $gallonLoans->hasPages())
            <div style="margin-top:14px;padding-top:12px;border-top:1px solid #eef2f6;">
                {{ $gallonLoans->links() }}
            </div>
        @endif
    </div>

    {{-- Riwayat Mutasi Stok Terbaru --}}
    <div class="set-card" style="margin-bottom:0;">
        <div class="set-card-header">
            <h2 class="set-card-title">Riwayat Mutasi Stok Terbaru</h2>
        </div>
        <div class="set-table-wrap">
            <table class="set-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Jenis Stok</th>
                        <th>Tipe</th>
                        <th>Perubahan</th>
                        <th>Saldo Akhir</th>
                        <th>Keterangan</th>
                        <th>Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stockLogs as $log)
                        <tr>
                            <td style="font-size:12px;color:#64748b;">{{ $log->created_at ? $log->created_at->format('d/m/Y H:i') : '-' }}</td>
                            <td style="font-weight:600;">{{ $log->stockTypeLabel() }}</td>
                            <td>{{ $log->movementTypeLabel() }}</td>
                            <td style="font-weight:700;color:{{ $log->quantity >= 0 ? '#059669' : '#dc2626' }};">
                                {{ $log->quantity >= 0 ? '+' . $log->quantity : $log->quantity }} galon
                            </td>
                            <td style="font-weight:700;">{{ $log->balance_after }} galon</td>
                            <td>{{ $log->description }}</td>
                            <td>{{ $log->created_by ?: 'Sistem' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:20px;color:#64748b;">
                                Belum ada riwayat mutasi stok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@elseif($activeTab === 'aktivitas')
    {{-- ===================================================================== --}}
    {{-- TAB 4: LOGBOOK & RIWAYAT AKTIVITAS SISTEM                             --}}
    {{-- ===================================================================== --}}

    {{-- Ringkasan Modul Aktivitas --}}
    <div class="set-grid-5">
        <div class="set-kpi-card" style="border-left: 3px solid #2563eb;">
            <div class="set-kpi-label">Total Seluruh Log</div>
            <div class="set-kpi-value">{{ number_format($activityModuleCounts['all'] ?? 0, 0, ',', '.') }}</div>
            <div class="set-kpi-note">Seluruh catatan terekam</div>
        </div>
        <div class="set-kpi-card">
            <div class="set-kpi-label">Catatan Logbook</div>
            <div class="set-kpi-value">{{ number_format($activityModuleCounts['logbook'] ?? 0, 0, ',', '.') }}</div>
            <div class="set-kpi-note">Catatan operasional harian</div>
        </div>
        <div class="set-kpi-card">
            <div class="set-kpi-label">Aktivitas Pesanan</div>
            <div class="set-kpi-value">{{ number_format($activityModuleCounts['pesanan'] ?? 0, 0, ',', '.') }}</div>
            <div class="set-kpi-note">Input, bayar &amp; ubah status</div>
        </div>
        <div class="set-kpi-card">
            <div class="set-kpi-label">Keuangan &amp; Laporan</div>
            <div class="set-kpi-value">{{ number_format($activityModuleCounts['keuangan'] ?? 0, 0, ',', '.') }}</div>
            <div class="set-kpi-note">Pengeluaran &amp; ekspor laporan</div>
        </div>
        <div class="set-kpi-card">
            <div class="set-kpi-label">Mutasi Stok &amp; Presensi</div>
            <div class="set-kpi-value">{{ number_format(($activityModuleCounts['stok'] ?? 0) + ($activityModuleCounts['presensi'] ?? 0), 0, ',', '.') }}</div>
            <div class="set-kpi-note">Perubahan stok &amp; absensi</div>
        </div>
    </div>

    {{-- Filter Riwayat Aktivitas --}}
    <div class="set-card">
        <form action="{{ route('admin.settings.index') }}" method="GET" data-no-loading="true">
            <input type="hidden" name="tab" value="aktivitas">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end;">
                <div>
                    <label class="form-label" for="q" style="font-size:12px;font-weight:600;color:#475569;margin-bottom:4px;display:block;">Cari Pelaksana / Catatan</label>
                    <input type="text" id="q" name="q" class="form-control" value="{{ $activitySearch }}" placeholder="Contoh: Admin / TY- / catatan...">
                </div>
                <div>
                    <label class="form-label" for="module" style="font-size:12px;font-weight:600;color:#475569;margin-bottom:4px;display:block;">Modul / Kategori</label>
                    <select id="module" name="module" class="form-control">
                        <option value="">Semua Modul</option>
                        <option value="logbook" {{ $activityModule === 'logbook' ? 'selected' : '' }}>Catatan Logbook Operasional</option>
                        <option value="pesanan" {{ $activityModule === 'pesanan' ? 'selected' : '' }}>Pesanan &amp; Kasir</option>
                        <option value="keuangan" {{ $activityModule === 'keuangan' ? 'selected' : '' }}>Keuangan &amp; Pengeluaran</option>
                        <option value="stok" {{ $activityModule === 'stok' ? 'selected' : '' }}>Data Stok Galon</option>
                        <option value="presensi" {{ $activityModule === 'presensi' ? 'selected' : '' }}>Presensi Staff</option>
                        <option value="produk" {{ $activityModule === 'produk' ? 'selected' : '' }}>Produk &amp; Katalog</option>
                        <option value="pengaturan" {{ $activityModule === 'pengaturan' ? 'selected' : '' }}>Pengaturan</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="date_from" style="font-size:12px;font-weight:600;color:#475569;margin-bottom:4px;display:block;">Dari Tanggal</label>
                    <input type="date" id="date_from" name="date_from" class="form-control" value="{{ $activityDateFrom }}">
                </div>
                <div>
                    <label class="form-label" for="date_to" style="font-size:12px;font-weight:600;color:#475569;margin-bottom:4px;display:block;">Sampai Tanggal</label>
                    <input type="date" id="date_to" name="date_to" class="form-control" value="{{ $activityDateTo }}">
                </div>
                <div style="display:flex;gap:8px;">
                    <button type="submit" class="set-btn primary" style="flex:1;">Filter</button>
                    <a href="{{ route('admin.settings.index', ['tab' => 'aktivitas']) }}" class="set-btn">Reset</a>
                </div>
            </div>
        </form>
    </div>

    {{-- Tabel Riwayat Logbook & Aktivitas --}}
    <div class="set-card">
        <div class="set-card-header">
            <div>
                <h2 class="set-card-title">Logbook &amp; Riwayat Aktivitas Sistem</h2>
                <p style="font-size:12px;color:#64748b;margin:3px 0 0 0;">Urutan terbaru di atas (Transparansi audit trail untuk Pengelola &amp; Owner)</p>
            </div>
        </div>

        @if($activityLogs->isEmpty())
            <div style="text-align:center;padding:32px 16px;color:#64748b;font-size:13px;">
                Belum ada catatan logbook atau riwayat aktivitas yang sesuai dengan filter pencarian.
            </div>
        @else
            <div class="set-table-wrap">
                <table class="set-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pelaksana / User</th>
                            <th>Peran</th>
                            <th>Modul</th>
                            <th>Tindakan / Kategori</th>
                            <th>Referensi</th>
                            <th>Isi Catatan / Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activityLogs as $log)
                            <tr>
                                <td style="white-space:nowrap;font-size:12px;color:#64748b;">
                                    {{ $log->created_at ? $log->created_at->format('d/m/Y H:i') : '-' }}
                                </td>
                                <td>
                                    <strong>{{ $log->user_name ?: 'Sistem' }}</strong>
                                </td>
                                <td>
                                    <span class="badge {{ $log->user_role === 'owner' ? 'badge-dikonfirmasi' : ($log->user_role === 'staff' ? 'badge-diproses' : 'badge-baru') }}">
                                        {{ strtoupper($log->user_role ?: 'SYSTEM') }}
                                    </span>
                                </td>
                                <td>
                                    @if($log->module === 'logbook')
                                        <span class="badge badge-dikonfirmasi" style="background:#e0f2fe;color:#0369a1;">Logbook</span>
                                    @elseif($log->module === 'presensi')
                                        <span class="badge badge-diproses" style="background:#fef3c7;color:#92400e;">Presensi</span>
                                    @else
                                        <span class="badge badge-selesai">{{ ucfirst($log->module) }}</span>
                                    @endif
                                </td>
                                <td style="font-weight:600;color:#0f172a;">
                                    {{ $log->action }}
                                </td>
                                <td style="white-space:nowrap;font-weight:600;color:#2563eb;">
                                    {{ $log->target_ref ?: '-' }}
                                </td>
                                <td style="color:#334155;">
                                    {{ $log->description }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if(method_exists($activityLogs, 'hasPages') && $activityLogs->hasPages())
                <div style="margin-top:16px;">
                    {{ $activityLogs->links() }}
                </div>
            @endif
        @endif
    </div>

    {{-- Modal Catat Logbook Baru --}}
    @if(! $isManagerReadOnly)
        <div id="logbookModal" style="position:fixed;inset:0;background:rgba(15,23,42,0.45);display:none;align-items:center;justify-content:center;z-index:999;padding:16px;">
            <div style="background:#ffffff;border-radius:12px;max-width:520px;width:100%;padding:24px;box-shadow:0 10px 25px rgba(0,0,0,0.15);">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
                    <h3 style="font-size:16px;font-weight:700;color:#0f172a;margin:0;">Tambah Catatan Logbook</h3>
                    <button type="button" onclick="closeLogbookModal()" style="border:none;background:none;font-size:18px;color:#64748b;cursor:pointer;">&times;</button>
                </div>

                <form action="{{ route('admin.activity.note') }}" method="POST">
                    @csrf
                    <div style="margin-bottom:12px;">
                        <label class="form-label" for="logCategory">Kategori Catatan</label>
                        <select id="logCategory" name="category" class="form-control" required>
                            <option value="Operasional Depot">Operasional Depot</option>
                            <option value="Pemeliharaan Mesin &amp; Filter RO">Pemeliharaan Mesin &amp; Filter RO</option>
                            <option value="Handover Shift / Kasir">Handover Shift / Kasir</option>
                            <option value="Stok &amp; Galon">Stok &amp; Galon</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div style="margin-bottom:16px;">
                        <label class="form-label" for="logDesc">Isi Catatan Logbook</label>
                        <textarea id="logDesc"
                                  name="description"
                                  rows="4"
                                  class="form-control"
                                  required
                                  placeholder="Tuliskan catatan kejadian, kondisi mesin, serah terima shift, atau pengingat operasional..."></textarea>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                        <button type="button" class="btn btn-secondary" onclick="closeLogbookModal()">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Catatan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@elseif($activeTab === 'cadangan' && $canViewGeneralSettings)
    {{-- ===================================================================== --}}
    {{-- TAB CADANGAN DATA RINGKAS & BERSIH                                    --}}
    {{-- ===================================================================== --}}

    {{-- KARTU 1: UNDUH CADANGAN DATA --}}
    <div class="set-card">
        <div class="set-card-header" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <div>
                <h2 class="set-card-title">Unduh Cadangan Data</h2>
                <p style="font-size:12px;color:#64748b;margin:3px 0 0 0;">
                    Simpan salinan data transaksi, pelanggan, dan keuangan ke laptop atau flashdisk.
                </p>
            </div>
            <a href="{{ route('admin.settings.backup.export.zip') }}"
               class="set-btn primary"
               style="background:#16a34a;border-color:#16a34a;height:38px;padding:0 16px;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                <span>Unduh Lengkap (.ZIP)</span>
            </a>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;">
            <a href="{{ route('admin.settings.backup.download') }}"
               class="set-btn"
               style="height:40px;justify-content:center;gap:6px;text-decoration:none;background:#f8fafc;border-color:#e2e8f0;color:#0f172a;font-weight:600;">
                Database (.SQL)
            </a>
            <a href="{{ route('admin.settings.backup.export.orders') }}"
               class="set-btn"
               style="height:40px;justify-content:center;gap:6px;text-decoration:none;background:#f8fafc;border-color:#e2e8f0;color:#0f172a;font-weight:600;">
                Transaksi (Excel)
            </a>
            <a href="{{ route('admin.settings.backup.export.customers') }}"
               class="set-btn"
               style="height:40px;justify-content:center;gap:6px;text-decoration:none;background:#f8fafc;border-color:#e2e8f0;color:#0f172a;font-weight:600;">
                Pelanggan (Excel)
            </a>
            <a href="{{ route('admin.settings.backup.export.finance') }}"
               class="set-btn"
               style="height:40px;justify-content:center;gap:6px;text-decoration:none;background:#f8fafc;border-color:#e2e8f0;color:#0f172a;font-weight:600;">
                Keuangan (Excel)
            </a>
        </div>
    </div>

    {{-- KARTU 2: CADANGAN TERSIMPAN DI SERVER --}}
    <div class="set-card">
        <div class="set-card-header" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <div>
                <h2 class="set-card-title">Cadangan di Server ({{ count($backupList ?? []) }})</h2>
                <p style="font-size:12px;color:#64748b;margin:3px 0 0 0;">
                    Otomatis tiap 02:00 WIB &middot; Disimpan maksimal 30 hari.
                </p>
            </div>
            <form action="{{ route('admin.settings.backup.create') }}" method="POST" style="margin:0;">
                @csrf
                <button type="submit" class="set-btn primary" style="height:36px;font-size:12.5px;">
                    + Buat Cadangan Sekarang
                </button>
            </form>
        </div>

        <div class="set-table-wrap">
            <table class="set-table">
                <thead>
                    <tr>
                        <th>Nama Berkas</th>
                        <th>Waktu</th>
                        <th>Ukuran</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($backupList ?? [] as $b)
                        <tr>
                            <td style="font-weight:600;color:#0f172a;font-family:monospace;font-size:12px;">
                                {{ $b['filename'] }}
                            </td>
                            <td style="color:#475569;font-size:12.5px;">
                                {{ $b['created_at']->format('d/m/Y H:i') }} WIB
                            </td>
                            <td style="font-weight:600;color:#334155;font-size:12px;">
                                {{ $b['size_formatted'] }}
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <a href="{{ route('admin.settings.backup.download-file', $b['filename']) }}"
                                   class="set-btn sm"
                                   style="text-decoration:none;color:#1d4ed8;border-color:#bfdbfe;background:#eff6ff;">
                                    Unduh
                                </a>
                                <form action="{{ route('admin.settings.backup.destroy', $b['filename']) }}"
                                      method="POST"
                                      style="display:inline-block;margin-left:4px;"
                                      onsubmit="return confirm('Hapus berkas cadangan {{ $b['filename'] }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="set-btn sm danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align:center;padding:20px;color:#94a3b8;font-size:12.5px;">
                                Belum ada berkas cadangan di server.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- PANEL LIPAT: PEMULIHAN DATABASE (RESTORE) --}}
    <details class="set-card" style="margin-bottom:0;border-color:#fecaca;">
        <summary style="cursor:pointer;list-style:none;display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:13.5px;font-weight:700;color:#991b1b;">
            <span>Pemulihan Database (Restore dari berkas .SQL)</span>
            <span style="font-size:11.5px;font-weight:600;color:#dc2626;">Klik untuk buka &#9662;</span>
        </summary>

        <div style="margin-top:14px;padding-top:14px;border-top:1px solid #fee2e2;">
            <p style="font-size:12.5px;color:#7f1d1d;margin:0 0 12px 0;">
                Pemulihan akan menimpa seluruh data saat ini dengan berkas cadangan yang diunggah.
            </p>

            <form action="{{ route('admin.settings.backup.restore') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  onsubmit="return confirm('Seluruh data saat ini akan ditimpa dengan berkas cadangan. Lanjutkan?');">
                @csrf

                <div class="set-grid-3">
                    <div class="form-group">
                        <label class="form-label" for="backup_file">Berkas .SQL *</label>
                        <input type="file" id="backup_file" name="backup_file" accept=".sql" class="form-control" required style="height:auto;padding:6px 10px;font-size:12px;">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="password">Kata Sandi Login *</label>
                        <input type="password" id="password" name="password" class="form-control" required placeholder="Masukkan kata sandi">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="confirm_text">Ketik <code style="color:#dc2626;">PULIHKAN</code> *</label>
                        <input type="text" id="confirm_text" name="confirm_text" class="form-control" required placeholder="PULIHKAN">
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;margin-top:8px;">
                    <button type="submit" class="set-btn danger" style="height:36px;padding:0 16px;">
                        Pulihkan Database
                    </button>
                </div>
            </form>
        </div>
    </details>
@endif

<script>
    function toggleAddProductForm() {
        const card = document.getElementById('addProductCard');
        if (!card) return;
        card.style.display = card.style.display === 'none' || card.style.display === '' ? 'block' : 'none';
    }

    function toggleEditProduct(productId) {
        const row = document.getElementById('editProductRow-' + productId);
        if (!row) return;
        row.style.display = row.style.display === 'none' || row.style.display === '' ? 'table-row' : 'none';
    }

    function openLogbookModal() {
        const m = document.getElementById('logbookModal');
        if (m) m.style.display = 'flex';
        const txt = document.getElementById('logDesc');
        if (txt) txt.focus();
    }

    function closeLogbookModal() {
        const m = document.getElementById('logbookModal');
        if (m) m.style.display = 'none';
    }
    function openEditUserModal(btn) {
        const modal = document.getElementById('editUserModal');
        const form = document.getElementById('editUserForm');
        if (!modal || !form || !btn) return;

        form.action = btn.getAttribute('data-action') || '';
        document.getElementById('editUserName').value = btn.getAttribute('data-name') || '';
        document.getElementById('editUserEmail').value = btn.getAttribute('data-email') || '';
        document.getElementById('editUserRole').value = btn.getAttribute('data-role') || 'staff';
        document.getElementById('editUserStatus').value = btn.getAttribute('data-active') || '1';
        document.getElementById('editUserPassword').value = '';

        modal.style.display = 'flex';
    }

    function closeEditUserModal() {
        const modal = document.getElementById('editUserModal');
        if (modal) modal.style.display = 'none';
    }

    document.getElementById('qrisFileInput')?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(evt) {
                const img = document.getElementById('qrisPreviewImg');
                if (img) img.src = evt.target.result;
            };
            reader.readAsDataURL(file);
        }
    });

    document.getElementById('logoFileInput')?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(evt) {
                const img = document.getElementById('logoPreviewImg');
                if (img) img.src = evt.target.result;
            };
            reader.readAsDataURL(file);
        }
    });
</script>
@endsection
