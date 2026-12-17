@php
    $mode = $mode ?? 'page';
    $isDrawer = $mode === 'drawer';

    $serviceAreas = $serviceAreas ?? \App\Models\Order::serviceAreas();
    $areaShippingCosts = $areaShippingCosts ?? [];
    $freeShippingMinQty = (int) ($freeShippingMinQty ?? \App\Models\Order::freeShippingMinQty());
    $baseShippingCost = (int) ($baseShippingCost ?? \App\Models\Order::baseShippingCost());
    $priceIsiUlang = (int) ($priceIsiUlang ?? \App\Models\Order::currentPriceIsiUlang());
    $priceGalonBaru = (int) ($priceGalonBaru ?? \App\Models\Order::currentPriceGalonBaru());
    $bankInfo = $bankInfo ?? \App\Models\Order::bankInfo();
    $turnstileSiteKey = $turnstileSiteKey ?? config('services.turnstile.site_key');
    $maxDailyOrders = (int) ($maxDailyOrders ?? \App\Models\Order::MAX_ORDERS_PER_PHONE_PER_DAY);
    $storeIsOpen = $storeIsOpen ?? true;
    $storeClosedMessage = $storeClosedMessage ?? '';
    $preselectedProduct = $preselectedProduct ?? null;
    $preselectedQty = max(1, min(1000, (int) ($preselectedQty ?? request()->query('jumlah', 1))));

    $hasOldQty = old('qty_isi_ulang') !== null || old('qty_galon_baru') !== null;
    if ($hasOldQty || $errors->any()) {
        $initQtyIsiUlang = max(0, (int) old('qty_isi_ulang', 0));
        $initQtyGalonBaru = max(0, (int) old('qty_galon_baru', 0));
    } elseif ($preselectedProduct === 'galon_baru') {
        $initQtyIsiUlang = 0;
        $initQtyGalonBaru = $preselectedQty;
    } else {
        $initQtyIsiUlang = $preselectedQty;
        $initQtyGalonBaru = 0;
    }

    $todayStr = now()->toDateString();
    $openExtraDelivery = filled(old('landmark'))
        || filled(old('maps_link'))
        || (filled(old('delivery_date')) && old('delivery_date') !== $todayStr)
        || $errors->hasAny(['landmark', 'maps_link', 'delivery_date']);

    // Sinkronisasi produk aktif dari Pengaturan → Toko → Produk
    $isiUlangProd = null;
    $galonBaruProd = null;
    $extraCatalogProducts = collect();
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('products')) {
            $allActiveProducts = \App\Models\Product::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
            foreach ($allActiveProducts as $ap) {
                $codeLower = strtolower((string) ($ap->code ?? ''));
                $nameLower = strtolower((string) $ap->name);
                if (! $isiUlangProd && ($codeLower === 'isi_ulang' || str_contains($nameLower, 'isi ulang'))) {
                    $isiUlangProd = $ap;
                    $priceIsiUlang = (int) $ap->price;
                } elseif (! $galonBaruProd && ($codeLower === 'galon_baru' || str_contains($nameLower, 'kemasan') || str_contains($nameLower, 'galon baru'))) {
                    $galonBaruProd = $ap;
                    $priceGalonBaru = (int) $ap->price;
                } else {
                    $extraCatalogProducts->push($ap);
                }
            }
        }
    } catch (\Throwable) {
    }

    $isiUlangTitle = $isiUlangProd?->name ?: 'Galon 19 Liter — Isi Ulang';
    $isiUlangDesc = $isiUlangProd?->price_description ?: '19 liter — tukar galon kosong';
    $galonBaruTitle = $galonBaruProd?->name ?: 'Galon 19 Liter — Beli Kemasan';
    $galonBaruDesc = $galonBaruProd?->price_description ?: '19 liter — sudah termasuk isi + sewa galon';

    // Konfigurasi kolom Formulir Pesanan dari Pengaturan → Toko → Formulir Pesanan
    $orderFormFields = \App\Models\Setting::orderFormFields();
    $fieldMap = [];
    $customOrderFields = [];
    foreach ($orderFormFields as $of) {
        $fieldMap[$of['key']] = $of;
        if (! in_array($of['key'], ['customer_name', 'customer_phone', 'address', 'landmark', 'delivery_date', 'notes'], true)) {
            $customOrderFields[] = $of;
        }
    }
    $fName = $fieldMap['customer_name'] ?? ['label' => 'Nama', 'placeholder' => 'Nama lengkap Anda', 'required' => true];
    $fPhone = $fieldMap['customer_phone'] ?? ['label' => 'Nomor WhatsApp', 'placeholder' => 'Contoh: 081234567890', 'required' => true];
    $fAddress = $fieldMap['address'] ?? ['label' => 'Alamat antar', 'placeholder' => 'Jalan, nomor rumah, patokan', 'required' => true];
    $fLandmark = $fieldMap['landmark'] ?? null;
    $fDeliveryDate = $fieldMap['delivery_date'] ?? null;
    $fNotes = $fieldMap['notes'] ?? null;
@endphp

<style>
    .toya-cart-panel {
        --tcp-navy: #0e2744;
        --tcp-blue: #087bd0;
        --tcp-blue-dark: #0564aa;
        --tcp-blue-soft: #eef6ff;
        --tcp-slate: #64748b;
        --tcp-border: #d7e2ee;
        --tcp-border-light: #edf2f7;
        --tcp-green: #16a34a;
        --tcp-green-hover: #15803d;
        --tcp-red: #dc2626;
        display: flex;
        flex-direction: column;
        background: #ffffff;
        color: var(--tcp-navy);
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
        width: 100%;
        height: 100%;
        overflow: hidden;
    }

    @if($isDrawer)
    .toya-drawer-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(12, 31, 56, 0.45);
        backdrop-filter: blur(2px);
        -webkit-backdrop-filter: blur(2px);
        z-index: 10050;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.25s ease, visibility 0.25s ease;
    }

    .toya-drawer-backdrop.is-open {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .toya-drawer-shell {
        position: fixed;
        top: 0;
        right: 0;
        bottom: 0;
        width: min(440px, 100vw);
        z-index: 10060;
        transform: translateX(100%);
        transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
        box-shadow: -10px 0 36px rgba(14, 39, 68, 0.18);
        display: flex;
    }

    .toya-drawer-shell.is-open {
        transform: translateX(0);
    }
    @endif

    .toya-cart-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 22px;
        border-bottom: 1px solid var(--tcp-border-light);
        background: #ffffff;
        flex-shrink: 0;
    }

    .toya-cart-title {
        font-size: 19px;
        font-weight: 800;
        color: var(--tcp-navy);
        letter-spacing: -0.3px;
        margin: 0;
    }

    .toya-cart-close {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: #334155;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        text-decoration: none;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .toya-cart-close:hover {
        background: #f1f5f9;
        color: var(--tcp-navy);
    }

    .toya-cart-close svg {
        width: 20px;
        height: 20px;
    }

    .toya-cart-body {
        flex: 1;
        overflow-y: auto;
        padding: 14px 22px 22px;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .toya-cart-body::-webkit-scrollbar {
        width: 8px;
    }

    .toya-cart-body::-webkit-scrollbar-track {
        background: transparent;
    }

    .toya-cart-body::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 999px;
    }

    /* Alert banners */
    .toya-alert {
        border-radius: 12px;
        padding: 11px 14px;
        font-size: 12.5px;
        line-height: 1.5;
        margin-bottom: 14px;
    }

    .toya-alert-warn {
        background: #fef3c7;
        border: 1px solid #fde68a;
        color: #92400e;
    }

    .toya-alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    .toya-alert-error ul {
        margin: 4px 0 0 18px;
    }

    /* Cart items */
    .toya-cart-items {
        display: flex;
        flex-direction: column;
    }

    .toya-cart-item {
        padding: 12px 0 14px;
        border-bottom: 1px solid var(--tcp-border-light);
    }

    .toya-cart-item.is-hidden {
        display: none;
    }

    .toya-item-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
    }

    .toya-item-name {
        font-size: 14.5px;
        font-weight: 700;
        color: var(--tcp-navy);
        line-height: 1.35;
    }

    .toya-item-price {
        font-size: 14.5px;
        font-weight: 800;
        color: var(--tcp-navy);
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .toya-item-sub {
        font-size: 12.5px;
        color: var(--tcp-slate);
        margin-top: 3px;
        line-height: 1.45;
    }

    .toya-item-controls {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 11px;
    }

    .toya-stepper {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .toya-qty-btn {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: none;
        background: #f1f5f9;
        color: var(--tcp-navy);
        font-size: 17px;
        font-weight: 700;
        line-height: 1;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background 0.15s ease;
        touch-action: manipulation;
        user-select: none;
    }

    .toya-qty-btn:hover {
        background: #e2e8f0;
    }

    .toya-qty-btn:active {
        background: #cbd5e1;
    }

    .toya-qty-input {
        width: 38px;
        border: none;
        background: transparent;
        text-align: center;
        font-family: inherit;
        font-size: 14.5px;
        font-weight: 700;
        color: var(--tcp-navy);
        padding: 2px 0;
        -moz-appearance: textfield;
        font-variant-numeric: tabular-nums;
    }

    .toya-qty-input::-webkit-outer-spin-button,
    .toya-qty-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .toya-qty-input:focus {
        outline: none;
        background: #f8fafc;
        border-radius: 6px;
    }

    .toya-remove-btn {
        background: none;
        border: none;
        padding: 4px 2px;
        color: var(--tcp-red);
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 500;
        cursor: pointer;
        transition: opacity 0.15s ease;
    }

    .toya-remove-btn:hover {
        opacity: 0.78;
        text-decoration: underline;
    }

    .toya-empty-cart {
        display: none;
        padding: 14px;
        border-radius: 12px;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        text-align: center;
        font-size: 12.5px;
        color: var(--tcp-slate);
        margin-bottom: 10px;
    }

    .toya-empty-cart.is-visible {
        display: block;
    }

    .toya-quick-add-list {
        display: flex;
        flex-direction: column;
        gap: 7px;
        margin-top: 10px;
    }

    .toya-quick-add-list.is-empty {
        display: none;
    }

    .toya-quick-add-btn {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 9px 12px;
        border-radius: 10px;
        border: 1px dashed #c7d9ec;
        background: #f8fbff;
        color: var(--tcp-blue);
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        text-align: left;
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .toya-quick-add-btn:hover {
        background: #eaf4ff;
        border-color: var(--tcp-blue);
    }

    .toya-quick-add-btn.is-hidden {
        display: none;
    }

    /* Summary */
    .toya-cart-summary {
        margin-top: 12px;
        padding-top: 12px;
        padding-bottom: 14px;
        border-top: 1px solid var(--tcp-border-light);
        border-bottom: 1px solid var(--tcp-border-light);
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .toya-summary-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 13.5px;
        color: #475569;
    }

    .toya-summary-row .val {
        font-weight: 600;
        color: var(--tcp-navy);
        font-variant-numeric: tabular-nums;
        text-align: right;
    }

    .toya-summary-row .val.is-free {
        color: var(--tcp-green);
    }

    .toya-summary-total {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-top: 4px;
        font-size: 16.5px;
        font-weight: 800;
        color: var(--tcp-navy);
        font-variant-numeric: tabular-nums;
    }

    .toya-shipping-tip {
        margin-top: 4px;
        font-size: 11.5px;
        color: var(--tcp-blue);
        background: var(--tcp-blue-soft);
        padding: 6px 10px;
        border-radius: 8px;
        line-height: 1.4;
    }

    .toya-shipping-tip.is-free {
        color: #166534;
        background: #dcfce7;
    }

    /* Form Fields */
    .toya-form-fields {
        margin-top: 14px;
        display: flex;
        flex-direction: column;
        gap: 13px;
    }

    .toya-autofill-banner {
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        background: #dcfce7;
        border: 1px solid #86efac;
        color: #166534;
        padding: 9px 12px;
        border-radius: 10px;
        font-size: 12px;
        line-height: 1.4;
    }

    .toya-autofill-reset {
        background: none;
        border: none;
        color: #15803d;
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        text-decoration: underline;
        cursor: pointer;
        flex-shrink: 0;
    }

    .toya-field label.toya-label {
        display: block;
        font-size: 12.5px;
        font-weight: 700;
        color: var(--tcp-navy);
        margin-bottom: 6px;
    }

    .toya-label .opt {
        color: var(--tcp-slate);
        font-weight: 500;
    }

    .toya-input,
    .toya-select,
    .toya-textarea {
        width: 100%;
        min-height: 44px;
        padding: 10px 13px;
        border: 1px solid var(--tcp-border);
        border-radius: 12px;
        background: #ffffff;
        font-family: inherit;
        font-size: 14px;
        color: var(--tcp-navy);
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .toya-input::placeholder,
    .toya-textarea::placeholder {
        color: #94a3b8;
    }

    .toya-input:focus,
    .toya-select:focus,
    .toya-textarea:focus {
        outline: none;
        border-color: var(--tcp-blue);
        box-shadow: 0 0 0 3px rgba(8, 123, 208, 0.12);
    }

    .toya-textarea {
        min-height: 76px;
        resize: vertical;
        line-height: 1.45;
    }

    .toya-hint {
        font-size: 11.5px;
        color: var(--tcp-slate);
        margin-top: 4px;
        line-height: 1.4;
    }

    .toya-error-msg {
        color: var(--tcp-red);
        font-size: 12px;
        font-weight: 500;
        margin-top: 4px;
    }

    /* Segmented pills (Delivery & Payment) */
    .toya-pill-grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }

    .toya-pill-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
    }

    .toya-pill-option {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 9px 10px;
        min-height: 44px;
        border: 1px solid var(--tcp-border);
        border-radius: 12px;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.16s ease;
        user-select: none;
        touch-action: manipulation;
    }

    .toya-pill-option input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .toya-pill-option:hover {
        border-color: var(--tcp-blue);
        background: #f8fbff;
    }

    .toya-pill-option.active {
        border-color: var(--tcp-blue);
        background: var(--tcp-blue-soft);
        box-shadow: 0 0 0 1px var(--tcp-blue);
    }

    .toya-pill-title {
        font-size: 13px;
        font-weight: 700;
        color: var(--tcp-navy);
        line-height: 1.25;
    }

    .toya-pill-sub {
        font-size: 11px;
        color: var(--tcp-slate);
        margin-top: 2px;
        line-height: 1.2;
    }

    .toya-address-section {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .toya-address-section.hidden {
        display: none;
    }

    .toya-pickup-note {
        padding: 10px 12px;
        border-radius: 12px;
        background: var(--tcp-blue-soft);
        border: 1px solid #d2e7fb;
        font-size: 12px;
        color: #1e3a5f;
        line-height: 1.5;
    }

    /* Extra delivery details collapsible */
    .toya-extra-details {
        border: 1px solid var(--tcp-border-light);
        border-radius: 12px;
        background: #f8fbff;
        padding: 9px 12px;
    }

    .toya-extra-details summary {
        cursor: pointer;
        font-size: 12px;
        font-weight: 600;
        color: var(--tcp-blue);
        list-style: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
        user-select: none;
    }

    .toya-extra-details summary::-webkit-details-marker {
        display: none;
    }

    .toya-extra-body {
        margin-top: 10px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .toya-maps-row {
        display: flex;
        gap: 6px;
    }

    .toya-btn-gps {
        flex-shrink: 0;
        min-height: 44px;
        padding: 0 12px;
        border: 1px solid var(--tcp-border);
        border-radius: 12px;
        background: #ffffff;
        color: var(--tcp-blue);
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.15s ease, border-color 0.15s ease;
        white-space: nowrap;
    }

    .toya-btn-gps:hover {
        background: var(--tcp-blue-soft);
        border-color: var(--tcp-blue);
    }

    .toya-payment-box {
        display: none;
        margin-top: 8px;
        padding: 10px 12px;
        border-radius: 10px;
        background: #f8fbff;
        border: 1px solid #d9eaf8;
        font-size: 12px;
        color: var(--tcp-navy);
        line-height: 1.5;
    }

    .toya-meta-links {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        padding-top: 4px;
        font-size: 12px;
        color: var(--tcp-slate);
    }

    .toya-meta-links a {
        color: var(--tcp-blue);
        font-weight: 600;
        text-decoration: none;
    }

    .toya-meta-links a:hover {
        text-decoration: underline;
    }

    /* Sticky Footer */
    .toya-cart-footer {
        padding: 13px 22px 16px;
        background: #ffffff;
        border-top: 1px solid var(--tcp-border-light);
        flex-shrink: 0;
    }

    .toya-btn-wa {
        width: 100%;
        min-height: 48px;
        padding: 12px 20px;
        border: none;
        border-radius: 9999px;
        background: #16a34a;
        color: #ffffff;
        font-family: inherit;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        box-shadow: 0 6px 18px rgba(22, 163, 74, 0.25);
        transition: background 0.18s ease, transform 0.15s ease, box-shadow 0.18s ease;
        touch-action: manipulation;
    }

    .toya-btn-wa:hover:not(:disabled) {
        background: #15803d;
        transform: translateY(-1px);
        box-shadow: 0 8px 22px rgba(22, 163, 74, 0.32);
    }

    .toya-btn-wa:disabled {
        opacity: 0.52;
        cursor: not-allowed;
        box-shadow: none;
    }

    .toya-btn-wa svg {
        width: 20px;
        height: 20px;
        flex-shrink: 0;
    }

    @media (max-width: 640px) {
        .toya-cart-header {
            padding: 14px 18px;
        }

        .toya-cart-body {
            padding: 12px 18px 20px;
        }

        .toya-cart-footer {
            padding: 12px 18px 14px;
        }

        .toya-input,
        .toya-select,
        .toya-textarea {
            font-size: 16px;
        }

        .toya-maps-row {
            flex-direction: column;
        }

        .toya-btn-gps {
            width: 100%;
        }
    }
</style>

@if($isDrawer)
<div class="toya-drawer-backdrop" id="toyaCartBackdrop" aria-hidden="true"></div>
<aside class="toya-drawer-shell" id="toyaCartDrawer" role="dialog" aria-modal="true" aria-labelledby="toyaCartTitle" aria-hidden="true">
@endif

<div class="toya-cart-panel" id="toyaCartPanel">
    <div class="toya-cart-header">
        <h2 class="toya-cart-title" id="toyaCartTitle">Keranjang</h2>
        @if($isDrawer)
            <button type="button" class="toya-cart-close" id="toyaCartCloseBtn" aria-label="Tutup keranjang">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        @else
            <a href="{{ route('home') }}" class="toya-cart-close" aria-label="Tutup dan kembali ke beranda">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </a>
        @endif
    </div>

    <div class="toya-cart-body" id="toyaCartBody">
        @if (!$storeIsOpen)
            <div class="toya-alert toya-alert-warn">
                <strong>Depot Sedang Tutup Sementara:</strong>
                {{ $storeClosedMessage ?: 'Mohon maaf, Depot TOYA+ sedang tutup sementara. Silakan hubungi WhatsApp Admin.' }}
            </div>
        @endif

        @if ($errors->any())
            <div class="toya-alert toya-alert-error">
                <strong>Mohon periksa kembali data pesanan Anda:</strong>
                <ul>
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('order.store') }}" method="POST" id="orderForm">
            @csrf

            {{-- Honeypot anti-spam --}}
            <div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true">
                <label for="website">Jangan diisi</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            {{-- Daftar Item Keranjang --}}
            <div class="toya-cart-items">
                {{-- Item 1: Isi Ulang --}}
                <div class="toya-cart-item {{ $initQtyIsiUlang < 1 ? 'is-hidden' : '' }}" id="cartRowIsiUlang">
                    <div class="toya-item-top">
                        <div class="toya-item-name">{{ $isiUlangTitle }}</div>
                        <div class="toya-item-price" id="lineTotalIsiUlang">Rp {{ number_format($initQtyIsiUlang * $priceIsiUlang, 0, ',', '.') }}</div>
                    </div>
                    <div class="toya-item-sub">{{ $isiUlangDesc }} · Rp {{ number_format($priceIsiUlang, 0, ',', '.') }}</div>
                    <div class="toya-item-controls">
                        <div class="toya-stepper">
                            <button type="button" class="toya-qty-btn" data-target="qty_isi_ulang" data-delta="-1" aria-label="Kurangi {{ $isiUlangTitle }}">&minus;</button>
                            <input class="toya-qty-input" id="qty_isi_ulang" name="qty_isi_ulang" type="number"
                                   inputmode="numeric" min="0" max="1000"
                                   value="{{ $initQtyIsiUlang }}" aria-label="Jumlah {{ $isiUlangTitle }}" required>
                            <button type="button" class="toya-qty-btn" data-target="qty_isi_ulang" data-delta="1" aria-label="Tambah {{ $isiUlangTitle }}">+</button>
                        </div>
                        <button type="button" class="toya-remove-btn" data-remove-target="qty_isi_ulang">Hapus</button>
                    </div>
                </div>

                {{-- Item 2: Beli Kemasan --}}
                <div class="toya-cart-item {{ $initQtyGalonBaru < 1 ? 'is-hidden' : '' }}" id="cartRowGalonBaru">
                    <div class="toya-item-top">
                        <div class="toya-item-name">{{ $galonBaruTitle }}</div>
                        <div class="toya-item-price" id="lineTotalGalonBaru">Rp {{ number_format($initQtyGalonBaru * $priceGalonBaru, 0, ',', '.') }}</div>
                    </div>
                    <div class="toya-item-sub">{{ $galonBaruDesc }} · Rp {{ number_format($priceGalonBaru, 0, ',', '.') }}</div>
                    <div class="toya-item-controls">
                        <div class="toya-stepper">
                            <button type="button" class="toya-qty-btn" data-target="qty_galon_baru" data-delta="-1" aria-label="Kurangi {{ $galonBaruTitle }}">&minus;</button>
                            <input class="toya-qty-input" id="qty_galon_baru" name="qty_galon_baru" type="number"
                                   inputmode="numeric" min="0" max="1000"
                                   value="{{ $initQtyGalonBaru }}" aria-label="Jumlah {{ $galonBaruTitle }}" required>
                            <button type="button" class="toya-qty-btn" data-target="qty_galon_baru" data-delta="1" aria-label="Tambah {{ $galonBaruTitle }}">+</button>
                        </div>
                        <button type="button" class="toya-remove-btn" data-remove-target="qty_galon_baru">Hapus</button>
                    </div>
                </div>

                {{-- Produk Tambahan Dinamis dari Pengaturan → Toko → Produk --}}
                @foreach($extraCatalogProducts as $ep)
                    @php
                        $epInitQty = max(0, (int) old('extra_products.'.$ep->id, 0));
                        $epPrice = (int) $ep->price;
                    @endphp
                    <div class="toya-cart-item {{ $epInitQty < 1 ? 'is-hidden' : '' }}" id="cartRowExtra_{{ $ep->id }}" data-extra-prod-row="{{ $ep->id }}">
                        <div class="toya-item-top">
                            <div class="toya-item-name">{{ $ep->name }}</div>
                            <div class="toya-item-price" id="lineTotalExtra_{{ $ep->id }}">Rp {{ number_format($epInitQty * $epPrice, 0, ',', '.') }}</div>
                        </div>
                        <div class="toya-item-sub">{{ $ep->price_description ?: ('Satuan: '.($ep->unit ?: 'pcs')) }} · Rp {{ number_format($epPrice, 0, ',', '.') }}</div>
                        <div class="toya-item-controls">
                            <div class="toya-stepper">
                                <button type="button" class="toya-qty-btn" data-target="extra_prod_{{ $ep->id }}" data-delta="-1" aria-label="Kurangi {{ $ep->name }}">&minus;</button>
                                <input class="toya-qty-input toya-extra-qty-input" id="extra_prod_{{ $ep->id }}" name="extra_products[{{ $ep->id }}]" type="number"
                                       data-extra-id="{{ $ep->id }}" data-extra-price="{{ $epPrice }}"
                                       inputmode="numeric" min="0" max="1000"
                                       value="{{ $epInitQty }}" aria-label="Jumlah {{ $ep->name }}">
                                <button type="button" class="toya-qty-btn" data-target="extra_prod_{{ $ep->id }}" data-delta="1" aria-label="Tambah {{ $ep->name }}">+</button>
                            </div>
                            <button type="button" class="toya-remove-btn" data-remove-target="extra_prod_{{ $ep->id }}">Hapus</button>
                        </div>
                    </div>
                @endforeach

                <div class="toya-empty-cart" id="cartEmptyBox">
                    Keranjang masih kosong. Pilih produk TOYA+ di bawah untuk menambahkan ke pesanan.
                </div>

                <div class="toya-quick-add-list" id="quickAddList">
                    <button type="button" class="toya-quick-add-btn {{ $initQtyIsiUlang > 0 ? 'is-hidden' : '' }}" id="btnAddIsiUlang" data-add-target="qty_isi_ulang">
                        <span>+ Tambah {{ $isiUlangTitle }}</span>
                        <strong>Rp {{ number_format($priceIsiUlang, 0, ',', '.') }}</strong>
                    </button>
                    <button type="button" class="toya-quick-add-btn {{ $initQtyGalonBaru > 0 ? 'is-hidden' : '' }}" id="btnAddGalonBaru" data-add-target="qty_galon_baru">
                        <span>+ Tambah {{ $galonBaruTitle }}</span>
                        <strong>Rp {{ number_format($priceGalonBaru, 0, ',', '.') }}</strong>
                    </button>
                    @foreach($extraCatalogProducts as $ep)
                        @php $epInitQty = max(0, (int) old('extra_products.'.$ep->id, 0)); @endphp
                        <button type="button" class="toya-quick-add-btn {{ $epInitQty > 0 ? 'is-hidden' : '' }}" id="btnAddExtra_{{ $ep->id }}" data-add-target="extra_prod_{{ $ep->id }}" data-extra-add-btn="{{ $ep->id }}">
                            <span>+ Tambah {{ $ep->name }}</span>
                            <strong>Rp {{ number_format((int) $ep->price, 0, ',', '.') }}</strong>
                        </button>
                    @endforeach
                </div>

                <div class="toya-error-msg" id="qtyClientError" style="display:none;margin-top:8px;">
                    Pilih minimal 1 galon (Isi Ulang atau Beli Kemasan).
                </div>
                @error('qty_isi_ulang')
                    <div class="toya-error-msg">{{ $message }}</div>
                @enderror
                @error('qty_galon_baru')
                    <div class="toya-error-msg">{{ $message }}</div>
                @enderror
            </div>

            {{-- Ringkasan Harga --}}
            <div class="toya-cart-summary">
                <div class="toya-summary-row">
                    <span>Subtotal</span>
                    <span class="val" id="sumSubtotal">Rp {{ number_format($priceIsiUlang, 0, ',', '.') }}</span>
                </div>
                <div class="toya-summary-row">
                    <span id="labelShipping">Ongkir</span>
                    <span class="val" id="sumShipping">Rp {{ number_format($baseShippingCost, 0, ',', '.') }}</span>
                </div>
                <div class="toya-summary-total">
                    <span>Total</span>
                    <span id="sumTotal">Rp {{ number_format($priceIsiUlang + $baseShippingCost, 0, ',', '.') }}</span>
                </div>
                <div class="toya-shipping-tip" id="shippingPromoTip">
                    Tambah {{ max(1, $freeShippingMinQty - 1) }} galon lagi untuk gratis ongkir (min. {{ $freeShippingMinQty }} galon).
                </div>
            </div>

            {{-- Formulir Checkout --}}
            <div class="toya-form-fields">
                <div class="toya-autofill-banner" id="autofillBanner">
                    <span id="autofillText">Data pelanggan langganan diisi otomatis.</span>
                    <button type="button" class="toya-autofill-reset" id="btnResetAutofill">Ganti Data</button>
                </div>

                <div class="toya-field">
                    <label class="toya-label" for="customer_name">{{ $fName['label'] }}</label>
                    <input class="toya-input" id="customer_name" name="customer_name" type="text"
                           value="{{ old('customer_name') }}"
                           placeholder="{{ $fName['placeholder'] ?: 'Nama lengkap Anda' }}" required>
                    @error('customer_name')
                        <div class="toya-error-msg">{{ $message }}</div>
                    @enderror
                </div>

                <div class="toya-field">
                    <label class="toya-label" for="customer_phone">{{ $fPhone['label'] }}</label>
                    <input class="toya-input" id="customer_phone" name="customer_phone" type="tel"
                           inputmode="numeric" pattern="[0-9]{10,15}"
                           minlength="10" maxlength="15"
                           value="{{ old('customer_phone') }}"
                           placeholder="{{ $fPhone['placeholder'] ?: 'Contoh: 081234567890' }}" required>
                    <div class="toya-hint" id="phoneHint">
                        Hanya angka (08xxx otomatis menjadi 628xxx). Pelanggan lama terisi otomatis.
                    </div>
                    @error('customer_phone')
                        <div class="toya-error-msg">{{ $message }}</div>
                    @enderror
                </div>

                <div class="toya-field">
                    <label class="toya-label">Cara penerimaan</label>
                    <div class="toya-pill-grid-2" role="radiogroup" aria-label="Cara penerimaan">
                        <label class="toya-pill-option {{ old('delivery_method', 'diantar') === 'diantar' ? 'active' : '' }}" for="del_diantar">
                            <input type="radio" id="del_diantar" name="delivery_method" value="diantar"
                                   @checked(old('delivery_method', 'diantar') === 'diantar')>
                            <span class="toya-pill-title">Antar ke Alamat</span>
                            <span class="toya-pill-sub">Gratis &ge;{{ $freeShippingMinQty }} galon</span>
                        </label>
                        <label class="toya-pill-option {{ old('delivery_method') === 'ambil_sendiri' ? 'active' : '' }}" for="del_ambil_sendiri">
                            <input type="radio" id="del_ambil_sendiri" name="delivery_method" value="ambil_sendiri"
                                   @checked(old('delivery_method') === 'ambil_sendiri')>
                            <span class="toya-pill-title">Ambil Sendiri</span>
                            <span class="toya-pill-sub">Gratis ongkir (Rp 0)</span>
                        </label>
                    </div>
                </div>

                <div class="toya-address-section {{ old('delivery_method', 'diantar') === 'diantar' ? '' : 'hidden' }}" id="addressSection">
                    <div class="toya-field">
                        <label class="toya-label" for="address">{{ $fAddress['label'] }}</label>
                        <textarea class="toya-textarea" id="address" name="address"
                                  placeholder="{{ $fAddress['placeholder'] ?: 'Jalan, nomor rumah, patokan' }}">{{ old('address') }}</textarea>
                        @error('address')
                            <div class="toya-error-msg">{{ $message }}</div>
                        @enderror
                    </div>

                    <details class="toya-extra-details" id="extraDeliveryDetails" {{ $openExtraDelivery ? 'open' : '' }}>
                        <summary>
                            <span>+ {{ $fLandmark ? $fLandmark['label'].', ' : '' }}Titik GPS{{ $fDeliveryDate ? ' & '.$fDeliveryDate['label'] : '' }}</span>
                            <span class="opt">(opsional)</span>
                        </summary>
                        <div class="toya-extra-body">
                            @if($fLandmark)
                                <div class="toya-field">
                                    <label class="toya-label" for="landmark">{{ $fLandmark['label'] }} @if(empty($fLandmark['required']))<span class="opt">(opsional)</span>@endif</label>
                                    <input class="toya-input" id="landmark" name="landmark" type="text"
                                           value="{{ old('landmark') }}"
                                           placeholder="{{ $fLandmark['placeholder'] ?: 'Mis. pagar hitam, depan masjid' }}"
                                           {{ ! empty($fLandmark['required']) ? 'required' : '' }}>
                                    @error('landmark')
                                        <div class="toya-error-msg">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endif

                            <div class="toya-field">
                                <label class="toya-label" for="maps_link">Titik Google Maps <span class="opt">(opsional)</span></label>
                                <div class="toya-maps-row">
                                    <input class="toya-input" id="maps_link" name="maps_link" type="text"
                                           value="{{ old('maps_link') }}"
                                           placeholder="Tempel link Maps / klik GPS">
                                    <button type="button" class="toya-btn-gps" id="btnGetLocation">Lokasi GPS</button>
                                </div>
                                <div class="toya-hint" id="gpsStatus">Bantu kurir menemukan rumah Anda lebih cepat.</div>
                                @error('maps_link')
                                    <div class="toya-error-msg">{{ $message }}</div>
                                @enderror
                            </div>

                            @if($fDeliveryDate)
                                <div class="toya-field">
                                    <label class="toya-label" for="delivery_date">{{ $fDeliveryDate['label'] }}</label>
                                    <input class="toya-input" id="delivery_date" name="delivery_date" type="date"
                                           min="{{ $todayStr }}"
                                           value="{{ old('delivery_date', $todayStr) }}"
                                           {{ ! empty($fDeliveryDate['required']) ? 'required' : '' }}>
                                    @error('delivery_date')
                                        <div class="toya-error-msg">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endif
                        </div>
                    </details>
                </div>

                <div class="toya-pickup-note" id="pickupNote" style="display:{{ old('delivery_method') === 'ambil_sendiri' ? 'block' : 'none' }}">
                    <strong>Ambil Sendiri di Depot TOYA+:</strong> Bebas ongkir (Rp 0). Jangan lupa bawa galon kosong bila memesan Isi Ulang.
                </div>

                @php
                    $qrisActive = \App\Models\Setting::getValue('payment_qris_active', '0') === '1';
                @endphp
                <div class="toya-field">
                    <label class="toya-label">Metode pembayaran</label>
                    <div class="toya-pill-grid-3" style="grid-template-columns:repeat({{ $qrisActive ? 3 : 2 }}, 1fr);" role="radiogroup" aria-label="Metode pembayaran">
                        <label class="toya-pill-option {{ old('payment_method', 'cod') === 'cod' ? 'active' : '' }}" for="pay_cod">
                            <input type="radio" id="pay_cod" name="payment_method" value="cod"
                                   @checked(old('payment_method', 'cod') === 'cod')>
                            <span class="toya-pill-title">COD</span>
                            <span class="toya-pill-sub">Tunai</span>
                        </label>
                        <label class="toya-pill-option {{ old('payment_method') === 'transfer' ? 'active' : '' }}" for="pay_transfer">
                            <input type="radio" id="pay_transfer" name="payment_method" value="transfer"
                                   @checked(old('payment_method') === 'transfer')>
                            <span class="toya-pill-title">Transfer</span>
                            <span class="toya-pill-sub">{{ $bankInfo['bank_name'] }}</span>
                        </label>
                        @if($qrisActive)
                            <label class="toya-pill-option {{ old('payment_method') === 'qris' ? 'active' : '' }}" for="pay_qris">
                                <input type="radio" id="pay_qris" name="payment_method" value="qris"
                                       @checked(old('payment_method') === 'qris')>
                                <span class="toya-pill-title">QRIS</span>
                                <span class="toya-pill-sub">Scan QR</span>
                            </label>
                        @endif
                    </div>

                    @php
                        $bankCodeUpper = strtoupper(trim((string) ($bankInfo['bank_name'] ?? 'BRI')));
                    @endphp
                    <div class="toya-payment-box" id="transferInfoBox" style="padding:12px 14px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:12px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                            <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                                @if(str_contains($bankCodeUpper, 'BCA'))
                                    <div style="display:inline-flex;align-items:center;gap:6px;padding:6px 11px;background:#ffffff;border:1.5px solid #bfdbfe;border-radius:9px;flex-shrink:0;" aria-label="Logo BCA">
                                        <svg width="22" height="20" viewBox="0 0 36 32" fill="none" aria-hidden="true">
                                            <circle cx="18" cy="16" r="13" stroke="#005DAA" stroke-width="2.4" fill="#eff6ff"/>
                                            <path d="M18 6.5C15.5 10 15.5 22 18 25.5M18 6.5C20.5 10 20.5 22 18 25.5M8.5 16C12 13.5 24 13.5 27.5 16M8.5 16C12 18.5 24 18.5 27.5 16" stroke="#005DAA" stroke-width="1.8" stroke-linecap="round"/>
                                        </svg>
                                        <span style="font-family:'Plus Jakarta Sans','Inter',sans-serif;font-weight:900;font-style:italic;font-size:17px;color:#005DAA;letter-spacing:-0.4px;line-height:1;">BCA</span>
                                    </div>
                                @elseif(str_contains($bankCodeUpper, 'BRI'))
                                    <div style="display:inline-flex;align-items:center;gap:6px;padding:6px 11px;background:#ffffff;border:1.5px solid #bfdbfe;border-radius:9px;flex-shrink:0;" aria-label="Logo BRI">
                                        <svg width="20" height="20" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                                            <rect x="2" y="2" width="24" height="24" rx="5.5" stroke="#00529C" stroke-width="2.4" fill="#eff6ff"/>
                                            <path d="M9 8h6.2a3.3 3.3 0 0 1 0 6.6H9V8Zm0 6.6h6.8a3.4 3.4 0 0 1 0 6.8H9v-6.8Z" stroke="#00529C" stroke-width="2.2" stroke-linejoin="round"/>
                                        </svg>
                                        <span style="font-family:'Plus Jakarta Sans','Inter',sans-serif;font-weight:900;font-size:16px;color:#00529C;letter-spacing:0.3px;line-height:1;">BRI</span>
                                    </div>
                                @else
                                    <div style="display:inline-flex;align-items:center;gap:6px;padding:6px 10px;background:#ffffff;border:1.5px solid #0e2744;border-radius:8px;flex-shrink:0;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0e2744" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                            <line x1="2" y1="10" x2="22" y2="10"></line>
                                        </svg>
                                        <span style="font-weight:800;font-size:13px;color:#0e2744;letter-spacing:0.3px;">{{ $bankCodeUpper }}</span>
                                    </div>
                                @endif
                                <div style="min-width:0;">
                                    <div style="font-size:10.5px;font-weight:700;color:#64748b;letter-spacing:0.4px;text-transform:uppercase;">BANK {{ $bankCodeUpper }}</div>
                                    <div id="toyaTransferAccountNum" style="font-size:15.5px;font-weight:800;color:#0f172a;letter-spacing:0.4px;font-variant-numeric:tabular-nums;line-height:1.25;margin:2px 0;">{{ $bankInfo['account_number'] }}</div>
                                    <div style="font-size:11.5px;color:#475569;font-weight:500;">a.n {{ $bankInfo['account_holder'] }}</div>
                                </div>
                            </div>
                            <button type="button"
                                    id="btnCopyBankAccount"
                                    onclick="(function(btn){ const txt = '{{ preg_replace('/[^0-9A-Za-z]/', '', (string) $bankInfo['account_number']) }}'; const done = () => { const orig = btn.innerHTML; btn.innerHTML = '&#10003; Tersalin'; btn.style.background = '#15803d'; setTimeout(() => { btn.innerHTML = orig; btn.style.background = '#1e293b'; }, 1800); }; if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(txt).then(done).catch(done); } else { const ta = document.createElement('textarea'); ta.value = txt; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); done(); } })(this)"
                                    style="display:inline-flex;align-items:center;gap:6px;padding:7px 12px;background:#1e293b;color:#ffffff;border:none;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;flex-shrink:0;transition:background 0.15s ease;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                </svg>
                                <span>Salin</span>
                            </button>
                        </div>
                        <div style="font-size:11.5px;color:#64748b;margin-top:8px;padding-top:7px;border-top:1px dashed #e2e8f0;">
                            Bukti transfer bisa dikirim via chat WhatsApp.
                        </div>
                    </div>
                    <div class="toya-payment-box" id="qrisInfoBox">
                        <strong>Pembayaran QRIS:</strong> Kode QRIS TOYA+ tampil setelah pesanan disimpan. Bukti pembayaran bisa dikirim via WhatsApp.
                    </div>
                    @error('payment_method')
                        <div class="toya-error-msg">{{ $message }}</div>
                    @enderror
                </div>

                @if($fNotes)
                    <div class="toya-field">
                        <label class="toya-label" for="notes">{{ $fNotes['label'] }} @if(empty($fNotes['required']))<span class="opt">(opsional)</span>@endif</label>
                        @if(($fNotes['type'] ?? 'textarea') === 'textarea')
                            <textarea class="toya-textarea" id="notes" name="notes" rows="2"
                                      placeholder="{{ $fNotes['placeholder'] ?: 'Mis. antar setelah jam 2 siang' }}"
                                      {{ ! empty($fNotes['required']) ? 'required' : '' }}>{{ old('notes') }}</textarea>
                        @else
                            <input class="toya-input" id="notes" name="notes" type="text"
                                   value="{{ old('notes') }}"
                                   placeholder="{{ $fNotes['placeholder'] ?: 'Mis. antar setelah jam 2 siang' }}"
                                   {{ ! empty($fNotes['required']) ? 'required' : '' }}>
                        @endif
                        @error('notes')
                            <div class="toya-error-msg">{{ $message }}</div>
                        @enderror
                    </div>
                @endif

                {{-- Kolom Kustom Tambahan dari Pengaturan → Toko → Formulir Pesanan --}}
                @foreach($customOrderFields as $cf)
                    <div class="toya-field">
                        <label class="toya-label" for="custom_field_{{ $cf['key'] }}">
                            {{ $cf['label'] }}
                            @if(empty($cf['required']))<span class="opt">(opsional)</span>@endif
                        </label>
                        @if(($cf['type'] ?? 'text') === 'textarea')
                            <textarea class="toya-textarea" id="custom_field_{{ $cf['key'] }}" name="custom_fields[{{ $cf['key'] }}]" rows="2"
                                      placeholder="{{ $cf['placeholder'] ?? '' }}"
                                      {{ ! empty($cf['required']) ? 'required' : '' }}>{{ old('custom_fields.'.$cf['key']) }}</textarea>
                        @else
                            <input class="toya-input" id="custom_field_{{ $cf['key'] }}" name="custom_fields[{{ $cf['key'] }}]"
                                   type="{{ $cf['type'] ?? 'text' }}"
                                   value="{{ old('custom_fields.'.$cf['key']) }}"
                                   placeholder="{{ $cf['placeholder'] ?? '' }}"
                                   {{ ! empty($cf['required']) ? 'required' : '' }}>
                        @endif
                        @error('custom_fields.'.$cf['key'])
                            <div class="toya-error-msg">{{ $message }}</div>
                        @enderror
                    </div>
                @endforeach

                @if(!empty($turnstileSiteKey))
                    <div class="toya-field">
                        <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}"></div>
                        @error('captcha')
                            <div class="toya-error-msg">{{ $message }}</div>
                        @enderror
                    </div>
                @endif

                <div class="toya-meta-links">
                    <span>Maks. {{ $maxDailyOrders }} pesanan/hari per no. WA.</span>
                    <a href="{{ route('order.track') }}">Cek Status Pesanan</a>
                </div>
            </div>
        </form>
    </div>

    <div class="toya-cart-footer">
        <button type="submit" form="orderForm" class="toya-btn-wa" id="btnSubmit">
            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
            <span id="btnSubmitText">Pesan via WhatsApp</span>
        </button>
    </div>
</div>

@if($isDrawer)
</aside>
@endif

<script>
(function () {
    const PRICE_ISI_ULANG         = {{ $priceIsiUlang }};
    const PRICE_GALON_BARU        = {{ $priceGalonBaru }};
    const BASE_SHIPPING_COST      = {{ $baseShippingCost }};
    const AREA_SHIPPING_COSTS     = @json($areaShippingCosts);
    const FREE_SHIPPING_MIN_QTY   = {{ $freeShippingMinQty }};
    const CUSTOMER_STORAGE_KEY    = 'toya_saved_customer_v1';
    const CART_STORAGE_KEY        = 'toya_cart_v1';
    const LOOKUP_URL              = "{{ route('order.customer-lookup') }}";
    const TODAY_STR               = "{{ $todayStr }}";
    const IS_DRAWER_MODE          = {{ $isDrawer ? 'true' : 'false' }};
    const HAS_VALIDATION_ERRORS   = {{ $errors->any() ? 'true' : 'false' }};
    const HAS_PRESELECTED_PRODUCT = {{ $preselectedProduct ? 'true' : 'false' }};

    function fmt(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    }

    const $nameInput            = document.getElementById('customer_name');
    const $phoneInput           = document.getElementById('customer_phone');
    const $phoneHint            = document.getElementById('phoneHint');
    const $serviceAreaSel       = document.getElementById('service_area');
    const $addressTA            = document.getElementById('address');
    const $landmarkInput        = document.getElementById('landmark');
    const $mapsInput            = document.getElementById('maps_link');
    const $deliveryDate         = document.getElementById('delivery_date');
    const $notesInput           = document.getElementById('notes');
    const $extraDeliveryDetails = document.getElementById('extraDeliveryDetails');

    const $qtyIsiUlang          = document.getElementById('qty_isi_ulang');
    const $qtyGalonBaru         = document.getElementById('qty_galon_baru');
    const $cartRowIsiUlang      = document.getElementById('cartRowIsiUlang');
    const $cartRowGalonBaru     = document.getElementById('cartRowGalonBaru');
    const $lineTotalIsiUlang    = document.getElementById('lineTotalIsiUlang');
    const $lineTotalGalonBaru   = document.getElementById('lineTotalGalonBaru');
    const $cartEmptyBox         = document.getElementById('cartEmptyBox');
    const $quickAddList         = document.getElementById('quickAddList');
    const $btnAddIsiUlang       = document.getElementById('btnAddIsiUlang');
    const $btnAddGalonBaru      = document.getElementById('btnAddGalonBaru');
    const $sumSubtotal          = document.getElementById('sumSubtotal');
    const $labelShipping        = document.getElementById('labelShipping');
    const $sumShipping          = document.getElementById('sumShipping');
    const $shippingPromoTip     = document.getElementById('shippingPromoTip');
    const $sumTotal             = document.getElementById('sumTotal');
    const $qtyClientError       = document.getElementById('qtyClientError');
    const $btnSubmit            = document.getElementById('btnSubmit');
    const $btnSubmitText        = document.getElementById('btnSubmitText');
    const $floatingCartBadge    = document.getElementById('floatingCartBadge');

    let isCartCustomized = false;

    function getShippingRateForSelectedArea() {
        const areaName = $serviceAreaSel ? $serviceAreaSel.value : '';
        if (areaName && Object.prototype.hasOwnProperty.call(AREA_SHIPPING_COSTS, areaName)) {
            return Math.max(0, parseInt(AREA_SHIPPING_COSTS[areaName], 10) || 0);
        }
        return BASE_SHIPPING_COST;
    }

    function persistCart(customizedFlag) {
        if (customizedFlag) {
            isCartCustomized = true;
        }
        try {
            localStorage.setItem(CART_STORAGE_KEY, JSON.stringify({
                qty_isi_ulang: Math.max(0, parseInt($qtyIsiUlang.value, 10) || 0),
                qty_galon_baru: Math.max(0, parseInt($qtyGalonBaru.value, 10) || 0),
                customized: isCartCustomized,
            }));
        } catch (e) {}
    }

    function updateSummary() {
        const qIsi = Math.max(0, Math.min(1000, parseInt($qtyIsiUlang.value, 10) || 0));
        const qBaru = Math.max(0, Math.min(1000, parseInt($qtyGalonBaru.value, 10) || 0));

        let extraQty = 0;
        let extraSub = 0;
        let anyExtraHiddenInQuickAdd = true;
        document.querySelectorAll('.toya-extra-qty-input').forEach(function (inp) {
            const eid = inp.dataset.extraId;
            const ePrice = Math.max(0, parseInt(inp.dataset.extraPrice, 10) || 0);
            const eQty = Math.max(0, Math.min(1000, parseInt(inp.value, 10) || 0));
            extraQty += eQty;
            extraSub += eQty * ePrice;

            const rowEl = document.getElementById('cartRowExtra_' + eid);
            const totalEl = document.getElementById('lineTotalExtra_' + eid);
            const addBtn = document.getElementById('btnAddExtra_' + eid);
            if (rowEl) rowEl.classList.toggle('is-hidden', eQty < 1);
            if (totalEl) totalEl.textContent = fmt(eQty * ePrice);
            if (addBtn) addBtn.classList.toggle('is-hidden', eQty > 0);
            if (eQty < 1) anyExtraHiddenInQuickAdd = false;
        });

        const totalQty = qIsi + qBaru + extraQty;

        $cartRowIsiUlang.classList.toggle('is-hidden', qIsi < 1);
        $cartRowGalonBaru.classList.toggle('is-hidden', qBaru < 1);
        $cartEmptyBox.classList.toggle('is-visible', totalQty < 1);

        $btnAddIsiUlang.classList.toggle('is-hidden', qIsi > 0);
        $btnAddGalonBaru.classList.toggle('is-hidden', qBaru > 0);
        $quickAddList.classList.toggle('is-empty', qIsi > 0 && qBaru > 0 && anyExtraHiddenInQuickAdd);

        const subIsi = qIsi * PRICE_ISI_ULANG;
        const subBaru = qBaru * PRICE_GALON_BARU;
        const subtotal = subIsi + subBaru + extraSub;

        $lineTotalIsiUlang.textContent = fmt(subIsi);
        $lineTotalGalonBaru.textContent = fmt(subBaru);

        const delRadio = document.querySelector('input[name="delivery_method"]:checked');
        const isDiantar = !delRadio || delRadio.value === 'diantar';

        let shipping = 0;
        if (isDiantar && totalQty > 0 && totalQty < FREE_SHIPPING_MIN_QTY) {
            shipping = getShippingRateForSelectedArea();
        }

        const total = subtotal + shipping;
        $sumSubtotal.textContent = fmt(subtotal);
        $sumShipping.classList.remove('is-free');

        if (totalQty < 1) {
            $labelShipping.textContent = 'Ongkir';
            $sumShipping.textContent = `Gratis mulai ${FREE_SHIPPING_MIN_QTY} galon`;
            $shippingPromoTip.className = 'toya-shipping-tip';
            $shippingPromoTip.textContent = `Gratis ongkir otomatis untuk minimal ${FREE_SHIPPING_MIN_QTY} galon.`;
        } else if (!isDiantar) {
            $labelShipping.textContent = 'Ongkir';
            $sumShipping.textContent = 'Rp 0 (Ambil sendiri)';
            $sumShipping.classList.add('is-free');
            $shippingPromoTip.className = 'toya-shipping-tip is-free';
            $shippingPromoTip.textContent = 'Ambil Sendiri di Depot TOYA+: bebas ongkos kirim (Rp 0).';
        } else if (totalQty >= FREE_SHIPPING_MIN_QTY) {
            $labelShipping.textContent = 'Ongkir';
            $sumShipping.textContent = `GRATIS (min. ${FREE_SHIPPING_MIN_QTY} galon)`;
            $sumShipping.classList.add('is-free');
            $shippingPromoTip.className = 'toya-shipping-tip is-free';
            $shippingPromoTip.textContent = `Gratis ongkir aktif! Pesanan memenuhi minimal ${FREE_SHIPPING_MIN_QTY} galon.`;
        } else {
            const diff = Math.max(1, FREE_SHIPPING_MIN_QTY - totalQty);
            $labelShipping.textContent = 'Ongkir';
            $sumShipping.textContent = shipping === 0 ? 'GRATIS' : fmt(shipping);
            if (shipping === 0) {
                $sumShipping.classList.add('is-free');
            }
            $shippingPromoTip.className = 'toya-shipping-tip';
            $shippingPromoTip.textContent = `Tambah ${diff} galon lagi untuk gratis ongkir (min. ${FREE_SHIPPING_MIN_QTY} galon).`;
        }

        $sumTotal.textContent = fmt(total);

        if ($floatingCartBadge) {
            $floatingCartBadge.textContent = String(totalQty);
            $floatingCartBadge.style.display = totalQty > 0 ? 'inline-flex' : 'none';
        }

        const isEmpty = totalQty < 1;
        $qtyClientError.style.display = isEmpty ? 'block' : 'none';
        $btnSubmit.disabled = isEmpty;
    }

    // Load saved cart unless form is restoring old input from validation or ?produk=
    if (!HAS_VALIDATION_ERRORS && !HAS_PRESELECTED_PRODUCT) {
        try {
            const savedCartRaw = localStorage.getItem(CART_STORAGE_KEY);
            if (savedCartRaw) {
                const savedCart = JSON.parse(savedCartRaw);
                const savedIsi = Math.max(0, parseInt(savedCart.qty_isi_ulang, 10) || 0);
                const savedBaru = Math.max(0, parseInt(savedCart.qty_galon_baru, 10) || 0);
                if (savedIsi + savedBaru > 0) {
                    $qtyIsiUlang.value = savedIsi;
                    $qtyGalonBaru.value = savedBaru;
                    isCartCustomized = Boolean(savedCart.customized);
                }
            }
        } catch (e) {}
    }

    // Stepper buttons
    document.querySelectorAll('.toya-qty-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target');
            const delta = parseInt(btn.getAttribute('data-delta'), 10);
            const input = document.getElementById(targetId);
            if (!input) return;

            const current = parseInt(input.value, 10) || 0;
            input.value = Math.min(1000, Math.max(0, current + delta));
            persistCart(true);
            updateSummary();
        });
    });

    // Remove item ("Hapus")
    document.querySelectorAll('[data-remove-target]').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-remove-target');
            const input = document.getElementById(targetId);
            if (!input) return;

            input.value = 0;
            persistCart(true);
            updateSummary();
        });
    });

    // Quick add item
    document.querySelectorAll('[data-add-target]').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-add-target');
            const input = document.getElementById(targetId);
            if (!input) return;

            const current = parseInt(input.value, 10) || 0;
            input.value = Math.max(1, current);
            persistCart(true);
            updateSummary();
        });
    });

    [$qtyIsiUlang, $qtyGalonBaru, ...document.querySelectorAll('.toya-extra-qty-input')].forEach(el => {
        if (!el) return;
        el.addEventListener('input', () => {
            persistCart(true);
            updateSummary();
        });
        el.addEventListener('blur', () => {
            const val = Math.max(0, Math.min(1000, parseInt(el.value, 10) || 0));
            el.value = val;
            persistCart(true);
            updateSummary();
        });
    });

    if ($serviceAreaSel) {
        $serviceAreaSel.addEventListener('change', updateSummary);
    }

    // Autofill Pelanggan Lama (LocalStorage + Database Lookup)
    const $autofillBanner = document.getElementById('autofillBanner');
    const $autofillText = document.getElementById('autofillText');

    function applyCustomerData(data, sourceLabel) {
        let filled = false;
        if (data.customer_name && !$nameInput.value) {
            $nameInput.value = data.customer_name;
            filled = true;
        }
        if (data.customer_phone && !$phoneInput.value) {
            $phoneInput.value = data.customer_phone;
            filled = true;
        }
        if (data.service_area && $serviceAreaSel && !$serviceAreaSel.value) {
            const optExists = Array.from($serviceAreaSel.options).some(o => o.value === data.service_area);
            if (optExists) {
                $serviceAreaSel.value = data.service_area;
                filled = true;
            }
        }
        if (data.address && $addressTA && !$addressTA.value) {
            $addressTA.value = data.address;
            filled = true;
        }
        if (data.landmark && $landmarkInput && !$landmarkInput.value) {
            $landmarkInput.value = data.landmark;
            if ($extraDeliveryDetails) $extraDeliveryDetails.open = true;
            filled = true;
        }
        if (data.maps_link && $mapsInput && !$mapsInput.value) {
            $mapsInput.value = data.maps_link;
            if ($extraDeliveryDetails) $extraDeliveryDetails.open = true;
            filled = true;
        }

        if (filled) {
            $autofillText.textContent = sourceLabel;
            $autofillBanner.style.display = 'flex';
            updateSummary();
        }
    }

    try {
        const savedRaw = localStorage.getItem(CUSTOMER_STORAGE_KEY);
        if (savedRaw) {
            const saved = JSON.parse(savedRaw);
            applyCustomerData(saved, 'Data pesanan terakhir Anda diisi otomatis.');
        }
    } catch (e) {}

    const $btnResetAutofill = document.getElementById('btnResetAutofill');
    if ($btnResetAutofill) {
        $btnResetAutofill.addEventListener('click', () => {
            try { localStorage.removeItem(CUSTOMER_STORAGE_KEY); } catch (e) {}
            $nameInput.value = '';
            $phoneInput.value = '';
            if ($serviceAreaSel) $serviceAreaSel.value = '';
            if ($addressTA) $addressTA.value = '';
            if ($landmarkInput) $landmarkInput.value = '';
            if ($mapsInput) $mapsInput.value = '';
            $autofillBanner.style.display = 'none';
            updateSummary();
            $nameInput.focus();
        });
    }

    async function lookupCustomerByPhone(normalizedPhone) {
        if (normalizedPhone.length < 11 || !normalizedPhone.startsWith('628')) return;
        try {
            const res = await fetch(`${LOOKUP_URL}?phone=${encodeURIComponent(normalizedPhone)}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!res.ok) return;
            const data = await res.json();
            if (data && data.found) {
                applyCustomerData(data, 'Pelanggan terdaftar ditemukan. Nama dan alamat diisi otomatis.');
            }
        } catch (e) {}
    }

    function sanitizePhoneInput() {
        let digits = $phoneInput.value.replace(/\D+/g, '');
        if (digits.startsWith('08')) {
            digits = '628' + digits.slice(2);
        } else if (digits.startsWith('8')) {
            digits = '628' + digits.slice(1);
        }
        $phoneInput.value = digits;

        if (digits.length > 0 && digits.length < 11) {
            $phoneHint.innerHTML = '<span style="color:#dc2626">Nomor terlalu pendek (minimal 10 digit saat diawali 08).</span>';
        } else if (digits.startsWith('628')) {
            $phoneHint.innerHTML = 'Format WhatsApp terverifikasi: <strong>' + digits + '</strong>';
            lookupCustomerByPhone(digits);
        } else {
            $phoneHint.innerHTML = 'Hanya angka (08xxx otomatis menjadi 628xxx). Pelanggan lama terisi otomatis.';
        }
    }

    $phoneInput.addEventListener('input', () => {
        $phoneInput.value = $phoneInput.value.replace(/\D+/g, '');
    });
    $phoneInput.addEventListener('blur', sanitizePhoneInput);

    // Kunci tanggal pengiriman
    if ($deliveryDate) {
        $deliveryDate.setAttribute('min', TODAY_STR);
        $deliveryDate.addEventListener('change', () => {
            if ($deliveryDate.value && $deliveryDate.value < TODAY_STR) {
                $deliveryDate.value = TODAY_STR;
            }
        });
    }

    // GPS Lokasi
    const $btnGetLocation = document.getElementById('btnGetLocation');
    const $gpsStatus = document.getElementById('gpsStatus');
    if ($btnGetLocation) {
        $btnGetLocation.addEventListener('click', () => {
            if (!navigator.geolocation) {
                $gpsStatus.textContent = 'Browser tidak mendukung GPS. Tempel link Google Maps secara manual.';
                return;
            }
            $btnGetLocation.disabled = true;
            $btnGetLocation.textContent = 'Mengambil...';
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    const lat = pos.coords.latitude.toFixed(6);
                    const lng = pos.coords.longitude.toFixed(6);
                    $mapsInput.value = `https://maps.google.com/?q=${lat},${lng}`;
                    $gpsStatus.innerHTML = '<span style="color:#16a34a">Titik GPS berhasil diisi.</span>';
                    $btnGetLocation.disabled = false;
                    $btnGetLocation.textContent = 'Lokasi GPS';
                },
                () => {
                    $gpsStatus.textContent = 'Gagal mengambil lokasi (izin ditolak). Anda bisa tempel link Maps manual.';
                    $btnGetLocation.disabled = false;
                    $btnGetLocation.textContent = 'Lokasi GPS';
                },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        });
    }

    // Metode Pengiriman
    const $addressSection = document.getElementById('addressSection');
    const $pickupNote = document.getElementById('pickupNote');

    function syncDeliveryFields() {
        const checked = document.querySelector('input[name="delivery_method"]:checked');
        const isDiantar = !checked || checked.value === 'diantar';

        $addressSection.classList.toggle('hidden', !isDiantar);
        $pickupNote.style.display = isDiantar ? 'none' : 'block';
        if ($addressTA) $addressTA.required = isDiantar;
        if ($serviceAreaSel) $serviceAreaSel.required = isDiantar;

        updateSummary();
    }

    document.querySelectorAll('input[name="delivery_method"]').forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('input[name="delivery_method"]').forEach(r => {
                r.closest('.toya-pill-option')?.classList.remove('active');
            });
            radio.closest('.toya-pill-option')?.classList.add('active');
            syncDeliveryFields();
        });
    });

    // Metode Pembayaran
    const $transferInfoBox = document.getElementById('transferInfoBox');
    const $qrisInfoBox = document.getElementById('qrisInfoBox');

    function syncPaymentInfo() {
        const checked = document.querySelector('input[name="payment_method"]:checked');
        const val = checked ? checked.value : 'cod';
        $transferInfoBox.style.display = val === 'transfer' ? 'block' : 'none';
        $qrisInfoBox.style.display = val === 'qris' ? 'block' : 'none';
    }

    document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('input[name="payment_method"]').forEach(r => {
                r.closest('.toya-pill-option')?.classList.remove('active');
            });
            radio.closest('.toya-pill-option')?.classList.add('active');
            syncPaymentInfo();
        });
    });

    // Submit form
    document.getElementById('orderForm').addEventListener('submit', (e) => {
        sanitizePhoneInput();
        const totalQty = (parseInt($qtyIsiUlang.value, 10) || 0) + (parseInt($qtyGalonBaru.value, 10) || 0);
        if (totalQty < 1) {
            e.preventDefault();
            $qtyClientError.style.display = 'block';
            return;
        }

        try {
            localStorage.setItem(CUSTOMER_STORAGE_KEY, JSON.stringify({
                customer_name: $nameInput.value.trim(),
                customer_phone: $phoneInput.value.trim(),
                service_area: $serviceAreaSel ? $serviceAreaSel.value : '',
                address: $addressTA ? $addressTA.value.trim() : '',
                landmark: $landmarkInput ? $landmarkInput.value.trim() : '',
                maps_link: $mapsInput ? $mapsInput.value.trim() : '',
            }));
        } catch (err) {}

        $btnSubmit.disabled = true;
        if ($btnSubmitText) {
            $btnSubmitText.textContent = 'Menyimpan & Membuka WhatsApp...';
        }
    });

    // Drawer controls (only when mode === 'drawer')
    if (IS_DRAWER_MODE) {
        const $drawer = document.getElementById('toyaCartDrawer');
        const $backdrop = document.getElementById('toyaCartBackdrop');
        const $closeBtn = document.getElementById('toyaCartCloseBtn');

        function openCartDrawer(productCode, forcedQty, forcedNote) {
            const qtyNum = parseInt(forcedQty, 10);
            if (productCode === 'isi_ulang' || productCode === 'galon_baru') {
                const targetInput = productCode === 'galon_baru' ? $qtyGalonBaru : $qtyIsiUlang;
                const otherInput = productCode === 'galon_baru' ? $qtyIsiUlang : $qtyGalonBaru;

                if (!Number.isNaN(qtyNum) && qtyNum >= 1) {
                    targetInput.value = Math.min(1000, qtyNum);
                    otherInput.value = 0;
                    isCartCustomized = true;
                } else if (!isCartCustomized) {
                    targetInput.value = 1;
                    otherInput.value = 0;
                } else if ((parseInt(targetInput.value, 10) || 0) < 1) {
                    targetInput.value = 1;
                }

                if (forcedNote && $notesInput && !$notesInput.value.trim()) {
                    $notesInput.value = forcedNote;
                }

                persistCart(true);
                updateSummary();
            } else {
                const qTotal = (parseInt($qtyIsiUlang.value, 10) || 0) + (parseInt($qtyGalonBaru.value, 10) || 0);
                if (!HAS_VALIDATION_ERRORS && qTotal < 1) {
                    $qtyIsiUlang.value = 1;
                    persistCart(false);
                    updateSummary();
                }
            }

            $backdrop.classList.add('is-open');
            $drawer.classList.add('is-open');
            $backdrop.setAttribute('aria-hidden', 'false');
            $drawer.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }

        function closeCartDrawer() {
            $backdrop.classList.remove('is-open');
            $drawer.classList.remove('is-open');
            $backdrop.setAttribute('aria-hidden', 'true');
            $drawer.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        if ($closeBtn) {
            $closeBtn.addEventListener('click', closeCartDrawer);
        }
        if ($backdrop) {
            $backdrop.addEventListener('click', closeCartDrawer);
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && $drawer.classList.contains('is-open')) {
                closeCartDrawer();
            }
        });

        document.querySelectorAll('[data-open-cart]').forEach(trigger => {
            trigger.addEventListener('click', (e) => {
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
                    return;
                }
                e.preventDefault();
                openCartDrawer(
                    trigger.getAttribute('data-product'),
                    trigger.getAttribute('data-qty'),
                    trigger.getAttribute('data-note')
                );
            });
        });

        window.ToyaCartDrawer = {
            open: openCartDrawer,
            close: closeCartDrawer,
        };

        const urlParams = new URLSearchParams(window.location.search);
        if (HAS_VALIDATION_ERRORS || urlParams.get('pesan') === '1' || HAS_PRESELECTED_PRODUCT) {
            openCartDrawer(HAS_PRESELECTED_PRODUCT ? "{{ $preselectedProduct }}" : null);
        }
    }

    // Init
    syncDeliveryFields();
    syncPaymentInfo();

    const $firstError = document.querySelector('#toyaCartPanel .toya-alert-error, #toyaCartPanel .toya-error-msg');
    if ($firstError && $firstError.style.display !== 'none') {
        $firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
})();
</script>
