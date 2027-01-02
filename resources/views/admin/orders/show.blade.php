@extends('admin.layout')

@section('title', 'Detail Pesanan ' . $order->order_number)

@section('content')
<style>
    .ord-show-container {
        display: flex;
        flex-direction: column;
        gap: 16px;
        margin-top: 4px;
    }
    .ord-show-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 20px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .ord-show-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.25fr) minmax(320px, 0.95fr);
        gap: 16px;
    }
    @media (max-width: 900px) {
        .ord-show-grid {
            grid-template-columns: 1fr;
        }
    }
    .ord-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 18px 20px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .ord-card-title {
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .ord-info-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
    }
    .ord-info-row:last-child {
        border-bottom: none;
    }
    .ord-info-label {
        color: #64748b;
        font-weight: 500;
        width: 38%;
    }
    .ord-info-val {
        color: #0f172a;
        font-weight: 600;
        width: 62%;
        text-align: right;
        word-break: break-word;
    }
    .ord-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .ord-table th {
        text-align: left;
        padding: 8px 10px;
        color: #64748b;
        font-size: 11.5px;
        font-weight: 600;
        border-bottom: 1px solid #e2e8f0;
    }
    .ord-table td {
        padding: 10px 10px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    /* Thermal Modal */
    .ord-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(2px);
        z-index: 999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    /* Nota Receipt Card Styling Sesuai Mockup Referensi Pengguna */
    .nota-receipt-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 22px 24px;
        max-width: 380px;
        margin: 0 auto;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        color: #0f172a;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        font-size: 13.5px;
        line-height: 1.5;
    }
    .nota-receipt-divider {
        border: none;
        border-top: 1px dashed #cbd5e1;
        margin: 12px 0;
    }
    .btn-nota-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 38px;
        padding: 0 16px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
        border: 1px solid transparent;
        font-family: inherit;
        box-sizing: border-box;
    }
    .btn-nota-primary {
        background: #0077cc;
        color: #ffffff;
        border-color: #0077cc;
        font-weight: 600;
    }
    .btn-nota-primary:hover {
        background: #0066b3;
        border-color: #0066b3;
        color: #ffffff;
    }
    .btn-nota-chat {
        background: #ffffff;
        color: #0077cc;
        border-color: #cbd5e1;
        font-weight: 500;
    }
    .btn-nota-chat:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #005fa3;
    }
    .btn-nota-outline {
        background: #ffffff;
        color: #0f172a;
        border-color: #cbd5e1;
        font-weight: 500;
    }
    .btn-nota-outline:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .ord-thermal-paper {
        background: #ffffff;
        font-family: 'Courier Prime', Courier, monospace;
        font-size: 13px;
        color: #000000;
        line-height: 1.4;
        padding: 18px 22px;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        width: 100%;
        max-width: 330px;
        margin: 0 auto;
    }
    .ord-thermal-divider {
        border-top: 1px dashed #000000;
        margin: 8px 0;
    }
    .ord-thermal-row {
        display: flex;
        justify-content: space-between;
        font-size: 12px;
        margin-bottom: 2px;
    }
    /* Sleek Icon Buttons in Header */
    .ord-header-btn-icon {
        width: 36px;
        height: 36px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        transition: all 0.15s ease;
        box-sizing: border-box;
    }
    .ord-header-btn-icon:hover {
        transform: translateY(-1px);
    }
    /* Realtime Status Timeline */
    .ord-status-timeline {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        width: 100%;
        margin-top: 14px;
        padding: 10px 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }
    .ord-timeline-step {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .ord-timeline-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #cbd5e1;
        flex-shrink: 0;
    }
    .ord-timeline-step.is-done .ord-timeline-dot {
        background: #0284c7;
        box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.2);
    }
    .ord-timeline-info {
        display: flex;
        flex-direction: column;
        line-height: 1.25;
    }
    .ord-timeline-label {
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
    }
    .ord-timeline-step.is-done .ord-timeline-label {
        color: #0f172a;
    }
    .ord-timeline-time {
        font-size: 11.5px;
        font-weight: 700;
        color: #0284c7;
    }
    .ord-timeline-step:not(.is-done) .ord-timeline-time {
        color: #94a3b8;
        font-weight: 500;
    }
    .ord-timeline-line {
        flex: 1;
        height: 2px;
        background: #e2e8f0;
        margin: 0 4px;
    }
    .ord-timeline-line.is-done {
        background: #0284c7;
    }
</style>

@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
    $canEditOrder = auth()->user() && method_exists(auth()->user(), 'canEditOrder') ? auth()->user()->canEditOrder() : ! $isManagerReadOnly;
    $canDeleteOrder = auth()->user() && method_exists(auth()->user(), 'canDeleteOrder') ? auth()->user()->canDeleteOrder() : (auth()->user()?->isAdmin() ?? false);
    $notaPetugas = $order->operatorName();
    $order->ensureInvoiceNumber($notaPetugas);

    $hasValidOrderCustName = ! empty($order->customer_name) && ! preg_match('/^CU-\d+$/i', trim((string) $order->customer_name));
    $hasValidCustomerCustName = $order->customer?->name && ! preg_match('/^CU-\d+$/i', trim((string) $order->customer->name));

    $resolvedCustomerName = $hasValidOrderCustName
        ? $order->customer_name
        : ($hasValidCustomerCustName ? $order->customer->name : ($order->customer_name ?: 'Pelanggan'));

    $notaItems = [];
    if ($order->qty_isi_ulang > 0 && $order->qty_galon_baru > 0) {
        $priceIsi = $order->price_isi_ulang ?: ($order->unit_price ?: 7000);
        $notaItems[] = [
            'name' => 'Isi Ulang',
            'qty' => $order->qty_isi_ulang,
            'price' => $priceIsi,
            'subtotal' => $order->qty_isi_ulang * $priceIsi,
        ];
        $priceGalon = $order->price_galon_baru ?: 45000;
        $notaItems[] = [
            'name' => 'Beli Kemasan Galon',
            'qty' => $order->qty_galon_baru,
            'price' => $priceGalon,
            'subtotal' => $order->qty_galon_baru * $priceGalon,
        ];
    } elseif ($order->qty_galon_baru > 0) {
        $priceGalon = $order->price_galon_baru ?: ($order->unit_price ?: 45000);
        $notaItems[] = [
            'name' => 'Beli Kemasan Galon',
            'qty' => $order->qty_galon_baru,
            'price' => $priceGalon,
            'subtotal' => $order->qty_galon_baru * $priceGalon,
        ];
    } elseif ($order->qty_isi_ulang > 0) {
        $priceIsi = $order->price_isi_ulang ?: ($order->unit_price ?: 7000);
        $notaItems[] = [
            'name' => 'Isi Ulang',
            'qty' => $order->qty_isi_ulang,
            'price' => $priceIsi,
            'subtotal' => $order->qty_isi_ulang * $priceIsi,
        ];
    } elseif ($order->items->isNotEmpty()) {
        foreach ($order->items as $it) {
            $notaItems[] = [
                'name' => $it->product_name,
                'qty' => (int) $it->quantity,
                'price' => (int) $it->unit_price,
                'subtotal' => (int) $it->subtotal,
            ];
        }
    } else {
        $qty = max(1, (int) ($order->quantity ?: 1));
        $price = $order->unit_price ?: (int) round($order->total / $qty);
        $notaItems[] = [
            'name' => 'Isi Ulang',
            'qty' => $qty,
            'price' => $price,
            'subtotal' => $qty * $price,
        ];
    }

    $orderDate = $order->created_at ? $order->created_at->toDateString() : now()->toDateString();
    $queueNo = \App\Models\Order::whereDate('created_at', $orderDate)
        ->where('id', '<=', $order->id)
        ->count();
    if ($queueNo <= 0) {
        $queueNo = 1;
    }

    $notaSettings = \App\Models\Setting::getAllMerged();
    $depotAddress = trim((string) ($notaSettings['receipt_address'] ?? ''))
        ?: (trim((string) ($notaSettings['depot_address'] ?? '')) ?: 'Jl. Wayu, Tritih, Cilacap');
    $storePhone = trim((string) ($notaSettings['receipt_phone'] ?? ''))
        ?: (trim((string) ($notaSettings['store_phone'] ?? '')) ?: (trim((string) ($notaSettings['admin_wa'] ?? '')) ?: '0812-0000-0000'));
    $receiptFooterText = trim((string) ($notaSettings['receipt_footer_note'] ?? ''))
        ?: 'Terimakasih telah memilih toya';
    $notaLogoPath = $notaSettings['app_logo'] ?? 'images/logo-toya-transparan.png';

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

    $itemsSubtotal = 0;
    foreach ($notaItems as $it) {
        $itemsSubtotal += $it['subtotal'];
    }
    if ($itemsSubtotal <= 0) {
        $itemsSubtotal = max(0, (int) $order->total - (int) $order->shipping_cost);
    }

    $notaData = [
        'order_number' => $order->order_number,
        'invoice_number' => $order->ensureInvoiceNumber($notaPetugas),
        'queue_no' => $queueNo,
        'date_str' => ($order->created_at ?? now())->translatedFormat('d M Y'),
        'time_str' => ($order->created_at ?? now())->format('H:i'),
        'customer_name' => $resolvedCustomerName,
        'customer_phone' => $order->customer_phone,
        'operator' => $notaPetugas,
        'courier_name' => $order->courier_name ?: ($order->delivery_method === 'ambil_sendiri' ? 'Ambil Sendiri' : 'Belum ditentukan'),
        'delivery_method' => $order->delivery_method,
        'delivery_method_label' => $order->delivery_method === 'diantar' ? 'Diantar' : 'Ambil Sendiri',
        'destination' => $order->service_area ?: ($order->address ?: '-'),
        'items' => $notaItems,
        'subtotal' => $itemsSubtotal,
        'shipping_cost' => (int) $order->shipping_cost,
        'total' => (int) $order->total,
        'total_formatted' => number_format($order->total, 0, ',', '.'),
        'payment_method_label' => $payLabel,
        'paid_amount' => $effectivePaid,
        'change_amount' => $kembali,
        'remaining_receivable' => (int) $order->remainingReceivable(),
        'depot_address' => $depotAddress,
        'store_phone' => $storePhone,
        'footer_text' => $receiptFooterText,
        'payment_status' => $order->payment_status,
        'print_url' => route('admin.orders.print-invoice', ['order' => $order, 'format' => 'thermal58']),
        'wa_url' => $order->whatsappNotaUrl($notaPetugas),
    ];
@endphp

<div class="ord-show-container">
    {{-- Header Sederhana & Tombol Aksi Simbol --}}
    <div class="ord-show-header">
        <div style="flex:1;min-width:280px;">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline" style="font-size:12px;padding:5px 10px;">
                    &larr; Kembali
                </a>
                <h2 style="font-size:18px;font-weight:800;color:#0f172a;margin:0;">
                    Pesanan {{ $order->order_number }}
                </h2>
                @include('admin.partials.status-badge', ['status' => $order->status])
                <span class="badge {{ $order->payment_status === 'lunas' ? 'badge-lunas' : 'badge-belum' }}">
                    {{ $order->paymentStatusLabel() }}
                </span>
            </div>
            <div style="font-size:12px;color:#64748b;margin-top:4px;">
                Tanggal: {{ $order->created_at ? $order->created_at->format('d/m/Y H:i') : '-' }} WIB &middot;
                Sumber: <strong>{{ $order->orderSourceLabel() }}</strong>
                @if($order->delivery_method === 'diantar' && $order->courier_name && $order->courier_name !== 'Belum ditentukan')
                    &middot; Pengantar: <strong style="color:#0369a1;background:#e0f2fe;padding:2px 8px;border-radius:4px;">{{ $order->courier_name }}</strong>
                @elseif($order->delivery_method === 'diantar')
                    &middot; Pengantar: <span style="color:#94a3b8;font-style:italic;">Belum ditentukan</span>
                @else
                    &middot; <span style="color:#059669;font-weight:600;">Ambil Sendiri di Depot</span>
                @endif
            </div>
        </div>

        {{-- Action Buttons Menggunakan Simbol --}}
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button"
                    class="btn btn-outline ord-header-btn-icon"
                    title="Cetak nota (Struk Thermal)"
                    aria-label="Cetak nota"
                    onclick="openNotaModal({{ json_encode($notaData) }})">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                    <rect x="6" y="14" width="12" height="8"></rect>
                </svg>
                <span class="sr-only">Cetak nota</span>
            </button>

            @if($order->customer_phone)
                <a href="{{ $order->adminConfirmationWhatsappUrl() }}"
                   target="_blank"
                   rel="noopener"
                   class="btn btn-outline ord-header-btn-icon"
                   title="Chat WA Pelanggan"
                   aria-label="Chat WA">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                    </svg>
                    <span class="sr-only">Chat WA</span>
                </a>

                <a href="{{ $order->whatsappNotaUrl() }}"
                   target="_blank"
                   rel="noopener"
                   class="btn btn-wa ord-header-btn-icon"
                   title="Kirim Nota WA ke Pelanggan"
                   aria-label="Kirim Nota WA">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"></path>
                        <polyline points="16 6 12 2 8 6"></polyline>
                        <line x1="12" y1="2" x2="12" y2="15"></line>
                    </svg>
                    <span class="sr-only">Kirim Nota WA</span>
                </a>
            @endif

            @if($canEditOrder)
                <button type="button"
                        class="btn btn-primary ord-header-btn-icon"
                        title="Ubah Pesanan"
                        aria-label="Ubah"
                        onclick="toggleEditOrderDetail()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    <span class="sr-only">Ubah</span>
                </button>
            @endif

            @if($canDeleteOrder)
                <form id="deleteOrderShowForm" action="{{ route('admin.orders.destroy', $order) }}" method="POST" style="display:inline;margin:0;">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="redirect_to_index" value="1">
                    <button type="button"
                            class="btn btn-danger ord-header-btn-icon"
                            title="Hapus Pesanan"
                            aria-label="Hapus"
                            onclick="openConfirmModal(document.getElementById('deleteOrderShowForm'), 'Hapus Pesanan {{ $order->order_number }}?', 'Pesanan ini akan dihapus secara permanen.')">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                            <line x1="10" y1="11" x2="10" y2="17"/>
                            <line x1="14" y1="11" x2="14" y2="17"/>
                        </svg>
                        <span class="sr-only">Hapus</span>
                    </button>
                </form>
            @endif
        </div>

        {{-- Tracking Jam Status Real-Time --}}
        <div class="ord-status-timeline">
            <div class="ord-timeline-step is-done">
                <div class="ord-timeline-dot"></div>
                <div class="ord-timeline-info">
                    <span class="ord-timeline-label">1. Dibuat</span>
                    <span class="ord-timeline-time">{{ $order->created_at ? $order->created_at->format('H:i \W\I\B') : '-' }}</span>
                </div>
            </div>
            <div class="ord-timeline-line {{ $order->processed_at || in_array($order->status, ['diproses', 'dikirim', 'selesai']) ? 'is-done' : '' }}"></div>
            <div class="ord-timeline-step {{ $order->processed_at || in_array($order->status, ['diproses', 'dikirim', 'selesai']) ? 'is-done' : '' }}">
                <div class="ord-timeline-dot"></div>
                <div class="ord-timeline-info">
                    <span class="ord-timeline-label">2. Diproses</span>
                    <span class="ord-timeline-time">{{ $order->processed_at ? $order->processed_at->format('H:i \W\I\B') : ($order->status !== 'menunggu_konfirmasi' && $order->status !== 'dikonfirmasi' ? ($order->updated_at ? $order->updated_at->format('H:i \W\I\B') : '-') : 'Menunggu') }}</span>
                </div>
            </div>
            <div class="ord-timeline-line {{ $order->shipped_at || in_array($order->status, ['dikirim', 'selesai']) ? 'is-done' : '' }}"></div>
            <div class="ord-timeline-step {{ $order->shipped_at || in_array($order->status, ['dikirim', 'selesai']) ? 'is-done' : '' }}">
                <div class="ord-timeline-dot"></div>
                <div class="ord-timeline-info">
                    <span class="ord-timeline-label">3. {{ $order->delivery_method === 'ambil_sendiri' ? 'Ambil Sendiri' : 'Diantar' }}</span>
                    <span class="ord-timeline-time">
                        @if($order->delivery_method === 'ambil_sendiri')
                            Langsung
                        @else
                            {{ $order->shipped_at ? $order->shipped_at->format('H:i \W\I\B') : (in_array($order->status, ['dikirim', 'selesai']) ? ($order->updated_at ? $order->updated_at->format('H:i \W\I\B') : '-') : 'Menunggu') }}
                            @if($order->courier_name && $order->courier_name !== 'Belum ditentukan')
                                <span style="display:block;font-size:11px;color:#0369a1;font-weight:700;margin-top:2px;">Kurir: {{ $order->courier_name }}</span>
                            @endif
                        @endif
                    </span>
                </div>
            </div>
            <div class="ord-timeline-line {{ $order->completed_at || $order->status === 'selesai' ? 'is-done' : '' }}"></div>
            <div class="ord-timeline-step {{ $order->completed_at || $order->status === 'selesai' ? 'is-done' : '' }}">
                <div class="ord-timeline-dot"></div>
                <div class="ord-timeline-info">
                    <span class="ord-timeline-label">4. Selesai</span>
                    <span class="ord-timeline-time">{{ $order->completed_at ? $order->completed_at->format('H:i \W\I\B') : ($order->status === 'selesai' ? ($order->updated_at ? $order->updated_at->format('H:i \W\I\B') : '-') : 'Menunggu') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Form Edit Pesanan (Drawer Sederhana) --}}
    @if($canEditOrder)
        <div class="ord-card" id="editOrderDetailCard" style="display:none;border-color:#0d9488;">
            <div class="ord-card-title">
                <span>Ubah Pesanan: {{ $order->order_number }}</span>
                <button type="button" class="btn btn-sm btn-outline" onclick="toggleEditOrderDetail()">Tutup</button>
            </div>
            <form action="{{ route('admin.orders.update', $order) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="grid-4" style="margin-bottom:12px;gap:10px;">
                    <div>
                        <label class="form-label" style="font-size:12px;">ID Pelanggan</label>
                        <input type="text" name="customer_code" class="form-control" value="{{ $order->customer?->customer_code }}">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:12px;">Jenis Kelamin</label>
                        <select name="customer_gender" class="form-control">
                            <option value="">-- Belum Diisi --</option>
                            <option value="laki_laki" {{ ($order->customer?->gender ?? '') === 'laki_laki' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="perempuan" {{ ($order->customer?->gender ?? '') === 'perempuan' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" style="font-size:12px;">Nama Pelanggan *</label>
                        <input type="text" name="customer_name" class="form-control" value="{{ $order->customer_name }}" required>
                    </div>
                    <div>
                        <label class="form-label" style="font-size:12px;">Nomor WhatsApp *</label>
                        <input type="text" name="customer_phone" class="form-control" value="{{ $order->customer_phone }}" required>
                    </div>
                </div>

                <div class="grid-4" style="margin-bottom:12px;gap:10px;">
                    <div>
                        <label class="form-label" style="font-size:12px;">Jumlah Isi Ulang</label>
                        <input type="number" name="qty_isi_ulang" class="form-control" value="{{ $order->qty_isi_ulang }}" min="0">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:12px;">Jumlah Kemasan Baru</label>
                        <input type="number" name="qty_galon_baru" class="form-control" value="{{ $order->qty_galon_baru }}" min="0">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:12px;">Pengiriman</label>
                        <select name="delivery_method" class="form-control">
                            <option value="ambil_sendiri" {{ $order->delivery_method === 'ambil_sendiri' ? 'selected' : '' }}>Ambil Sendiri</option>
                            <option value="diantar" {{ $order->delivery_method === 'diantar' ? 'selected' : '' }}>Diantar Kurir</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" style="font-size:12px;">Metode Bayar</label>
                        <select name="payment_method" class="form-control">
                            <option value="tunai" {{ in_array($order->payment_method, ['tunai', 'cod']) ? 'selected' : '' }}>Cash / Tunai</option>
                            <option value="transfer" {{ $order->payment_method === 'transfer' ? 'selected' : '' }}>Transfer</option>
                            <option value="qris" {{ $order->payment_method === 'qris' ? 'selected' : '' }}>QRIS</option>
                            <option value="piutang" {{ $order->payment_method === 'piutang' ? 'selected' : '' }}>Piutang</option>
                        </select>
                    </div>
                </div>

                <div class="grid-3" style="margin-bottom:14px;gap:10px;">
                    <div>
                        <label class="form-label" style="font-size:12px;">Pengantar / Kurir</label>
                        <select name="courier_name" class="form-control">
                            <option value="">Belum ditentukan</option>
                            @foreach($courierOptions ?? [] as $courierOpt)
                                <option value="{{ $courierOpt }}" {{ ($order->courier_name === $courierOpt) ? 'selected' : '' }}>
                                    {{ $courierOpt }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" style="font-size:12px;">Alamat Lengkap</label>
                        <input type="text" name="address" class="form-control" value="{{ $order->address }}">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:12px;">Catatan</label>
                        <input type="text" name="notes" class="form-control" value="{{ $order->notes }}">
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;">
                    <button type="button" class="btn btn-outline" onclick="toggleEditOrderDetail()">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Konten Utama 2 Kolom Bersih --}}
    <div class="ord-show-grid">
        {{-- KOLOM KIRI: Rincian Produk & Total Pembayaran --}}
        <div class="ord-card">
            <h3 class="ord-card-title">Rincian Barang & Pembayaran</h3>

            <div style="overflow-x:auto;margin-bottom:14px;">
                <table class="ord-table">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th style="width:70px;text-align:center;">Qty</th>
                            <th style="width:100px;text-align:right;">Harga</th>
                            <th style="width:110px;text-align:right;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($order->items->isNotEmpty())
                            @foreach($order->items as $it)
                                <tr>
                                    <td>
                                        <div style="font-weight:600;color:#0f172a;">{{ $it->product_name }}</div>
                                        @if($it->product_code)
                                            <span style="font-size:10.5px;color:#64748b;background:#f1f5f9;padding:1px 5px;border-radius:4px;">{{ $it->product_code }}</span>
                                        @endif
                                    </td>
                                    <td style="text-align:center;font-weight:600;">{{ (int) $it->quantity }}</td>
                                    <td style="text-align:right;color:#64748b;">Rp {{ number_format((int) $it->unit_price, 0, ',', '.') }}</td>
                                    <td style="text-align:right;font-weight:700;color:#0f172a;">Rp {{ number_format((int) $it->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        @else
                            @if($order->qty_isi_ulang > 0)
                                <tr>
                                    <td><span style="font-weight:600;">Isi Ulang Air Galon</span> <span style="font-size:10.5px;color:#64748b;background:#f1f5f9;padding:1px 5px;border-radius:4px;">TY-101</span></td>
                                    <td style="text-align:center;font-weight:600;">{{ $order->qty_isi_ulang }}</td>
                                    <td style="text-align:right;color:#64748b;">Rp {{ number_format($priceIsiUlang, 0, ',', '.') }}</td>
                                    <td style="text-align:right;font-weight:700;color:#0f172a;">Rp {{ number_format($order->qty_isi_ulang * $priceIsiUlang, 0, ',', '.') }}</td>
                                </tr>
                            @endif
                            @if($order->qty_galon_baru > 0)
                                <tr>
                                    <td><span style="font-weight:600;">Beli Kemasan Galon</span> <span style="font-size:10.5px;color:#64748b;background:#f1f5f9;padding:1px 5px;border-radius:4px;">TY-202</span></td>
                                    <td style="text-align:center;font-weight:600;">{{ $order->qty_galon_baru }}</td>
                                    <td style="text-align:right;color:#64748b;">Rp {{ number_format($priceGalonBaru, 0, ',', '.') }}</td>
                                    <td style="text-align:right;font-weight:700;color:#0f172a;">Rp {{ number_format($order->qty_galon_baru * $priceGalonBaru, 0, ',', '.') }}</td>
                                </tr>
                            @endif
                        @endif

                        @if($order->shipping_cost > 0)
                            <tr>
                                <td colspan="3" style="text-align:right;color:#64748b;">Ongkir Pengantaran</td>
                                <td style="text-align:right;font-weight:600;">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</td>
                            </tr>
                        @endif

                        <tr style="background:#f8fafc;">
                            <td colspan="3" style="text-align:right;font-weight:700;font-size:14px;color:#0f172a;">Total</td>
                            <td style="text-align:right;font-weight:800;font-size:16px;color:#0f172a;">
                                Rp {{ number_format($order->total, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                    <span style="font-size:12.5px;color:#64748b;">Metode & Status Bayar:</span>
                    <span style="font-size:13px;font-weight:700;color:#0f172a;">
                        {{ $order->paymentMethodLabel() }} &middot;
                        <span style="color:{{ $order->payment_status === 'lunas' ? '#16a34a' : '#dc2626' }};">
                            {{ $order->paymentStatusLabel() }}
                        </span>
                    </span>
                </div>

                @if($canEditOrder && $order->payment_status !== 'lunas')
                    <form action="{{ route('admin.orders.payment', $order) }}" method="POST" style="margin-top:8px;display:flex;gap:8px;align-items:center;">
                        @csrf
                        <input type="hidden" name="payment_status" value="lunas">
                        <input type="hidden" name="payment_method" value="{{ $order->payment_method === 'piutang' ? 'tunai' : $order->payment_method }}">
                        <button type="submit" class="btn btn-sm" style="background:#16a34a;color:#fff;border:none;border-radius:6px;font-size:12px;font-weight:600;padding:6px 12px;cursor:pointer;">
                            &check; Terima Bayar (Tandai Lunas)
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- KOLOM KANAN: Data Pelanggan & Pengiriman --}}
        <div class="ord-card">
            <h3 class="ord-card-title">Informasi Pelanggan & Pengiriman</h3>

            <div>
                <div class="ord-info-row">
                    <span class="ord-info-label">Nama Pelanggan</span>
                    <span class="ord-info-val">{{ $order->customer_name }}</span>
                </div>
                <div class="ord-info-row">
                    <span class="ord-info-label">ID Pelanggan</span>
                    <span class="ord-info-val">
                        <span style="background:#f1f5f9;padding:1px 6px;border-radius:4px;font-family:monospace;">
                            {{ $order->customer?->customer_code ?: '-' }}
                        </span>
                    </span>
                </div>
                <div class="ord-info-row">
                    <span class="ord-info-label">Jenis Kelamin</span>
                    <span class="ord-info-val">{{ $order->customer?->genderLabel() ?: '-' }}</span>
                </div>
                <div class="ord-info-row">
                    <span class="ord-info-label">Nomor WhatsApp</span>
                    <span class="ord-info-val">{{ $order->customer_phone }}</span>
                </div>
                <div class="ord-info-row">
                    <span class="ord-info-label">Pengiriman</span>
                    <span class="ord-info-val">{{ $order->deliveryMethodLabel() }}</span>
                </div>
                <div class="ord-info-row">
                    <span class="ord-info-label">Pengantar / Kurir</span>
                    <span class="ord-info-val">
                        @if($order->courier_name && $order->courier_name !== 'Belum ditentukan')
                            <span style="font-weight:600;color:#0369a1;background:#e0f2fe;padding:2px 8px;border-radius:4px;">
                                {{ $order->courier_name }}
                            </span>
                        @else
                            <span style="color:#94a3b8;font-style:italic;">Belum ditentukan</span>
                        @endif
                    </span>
                </div>
                <div class="ord-info-row">
                    <span class="ord-info-label">Area / Desa</span>
                    <span class="ord-info-val">{{ $order->service_area ?: 'Depot TOYA' }}</span>
                </div>
                <div class="ord-info-row">
                    <span class="ord-info-label">Alamat Lengkap</span>
                    <span class="ord-info-val">{{ $order->address ?: '-' }}</span>
                </div>
                @if($order->notes)
                    <div class="ord-info-row">
                        <span class="ord-info-label">Catatan</span>
                        <span class="ord-info-val">{{ $order->notes }}</span>
                    </div>
                @endif
            </div>

            {{-- Update Cepat Status Pesanan --}}
            @if($canEditOrder && ! in_array($order->status, ['selesai', 'dibatalkan'], true))
                <div style="margin-top:14px;padding-top:12px;border-top:1px solid #e2e8f0;">
                    <div style="font-size:12px;font-weight:600;color:#64748b;margin-bottom:8px;">Ubah Status:</div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        @if($order->canTransitionTo('diproses'))
                            <form action="{{ route('admin.orders.quick-status', $order) }}" method="POST" style="margin:0;">
                                @csrf
                                <input type="hidden" name="status" value="diproses">
                                <button type="submit" class="btn btn-sm btn-outline" style="display:inline-flex;align-items:center;gap:6px;" title="Tandai Diproses">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="3"></circle>
                                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                    </svg>
                                    <span>Tandai Diproses</span>
                                </button>
                            </form>
                        @endif

                        @if($order->canTransitionTo('dikirim') && $order->delivery_method === 'diantar')
                            <form action="{{ route('admin.orders.quick-status', $order) }}" method="POST" style="margin:0;">
                                @csrf
                                <input type="hidden" name="status" value="dikirim">
                                <button type="submit" class="btn btn-sm btn-primary" style="display:inline-flex;align-items:center;gap:6px;" title="Tandai Diantar">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="1" y="3" width="15" height="13"></rect>
                                        <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                        <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                        <circle cx="18.5" cy="18.5" r="2.5"></circle>
                                    </svg>
                                    <span>Tandai Diantar</span>
                                </button>
                            </form>
                        @endif

                        @if($order->canTransitionTo('selesai'))
                            <form action="{{ route('admin.orders.quick-status', $order) }}" method="POST" style="margin:0;">
                                @csrf
                                <input type="hidden" name="status" value="selesai">
                                <button type="submit" class="btn btn-sm btn-teal" style="display:inline-flex;align-items:center;gap:6px;" title="Tandai Selesai">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <span>Tandai Selesai</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Modal Nota Penjualan Sesuai Mockup Referensi Pengguna --}}
<div id="orderNotaModal" class="ord-modal-backdrop" style="display:none;" onclick="if(event.target === this) closeNotaModal()">
    <div style="background:#ffffff;border-radius:14px;max-width:440px;width:100%;padding:22px;box-shadow:0 10px 25px rgba(0,0,0,0.15);position:relative;max-height:94vh;overflow-y:auto;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <h3 id="notaModalTitle" style="font-size:16px;font-weight:700;color:#0f172a;margin:0;">Nota {{ $order->order_number }}</h3>
            <button type="button" onclick="closeNotaModal()" style="border:none;background:none;font-size:22px;color:#94a3b8;cursor:pointer;line-height:1;padding:0 4px;" title="Tutup">&times;</button>
        </div>

        {{-- Kartu Struk Penjualan Sesuai Mockup Referensi Pengguna --}}
        <div class="nota-receipt-card" id="notaThermalPaper" style="font-family:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12.5px;color:#1e293b;letter-spacing:-0.01em;line-height:1.45;background:#ffffff;padding:20px 18px;border-radius:10px;border:1px solid #e2e8f0;box-shadow:0 4px 14px rgba(0,0,0,0.05);">
            {{-- Header Struk --}}
            <div style="text-align:center;margin-bottom:6px;">
                <img id="notaThermalLogoImg" src="{{ asset($notaLogoPath) }}" alt="TOYA+ Mata Air Pegunungan" style="max-height:46px;width:auto;margin:0 auto 10px;display:block;">
                <div style="font-size:11.5px;color:#475569;margin-top:2px;" id="notaReceiptAddress">{{ $notaData['depot_address'] }}</div>
                <div style="font-size:11.5px;color:#64748b;" id="notaReceiptPhone">{{ $notaData['store_phone'] }}</div>
            </div>

            <div class="nota-receipt-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Metadata Baris-baris Sesuai Mockup --}}
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span id="notaReceiptDate">{{ $notaData['date_str'] }}</span>
                <span id="notaReceiptTime">{{ $notaData['time_str'] }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Nomor Nota</span>
                <span id="notaReceiptNo">{{ $notaData['invoice_number'] }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>ID Pesanan</span>
                <span id="notaReceiptOrderId">{{ $notaData['order_number'] }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Nama Pelanggan</span>
                <span id="notaReceiptCustomer">{{ $notaData['customer_name'] }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Kasir</span>
                <span id="notaReceiptCashier">{{ $notaData['operator'] }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Pengantar</span>
                <span id="notaReceiptCourier">{{ $notaData['courier_name'] }}</span>
            </div>

            <div class="nota-receipt-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Pengantaran & Alamat --}}
            <div style="text-align:center;margin:4px 0 6px;">
                <div style="font-weight:600;font-size:12.5px;color:#0f172a;"><span id="notaReceiptDeliveryMode">{{ $notaData['delivery_method_label'] }}</span></div>
                <div id="notaReceiptDestinationWrap" style="font-size:11.5px;color:#475569;margin-top:2px;{{ $notaData['delivery_method'] === 'diantar' ? '' : 'display:none;' }}">
                    Antar ke: <span id="notaReceiptDestination">{{ $notaData['destination'] }}</span>
                </div>
            </div>

            {{-- Daftar Rincian Barang --}}
            <div id="notaReceiptItems">
                @foreach($notaData['items'] as $item)
                    <div style="margin-bottom:5px;">
                        <div style="font-weight:500;color:#0f172a;">{{ $item['name'] }}</div>
                        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-top:1px;">
                            <span>{{ $item['qty'] }}x &nbsp; @{{ number_format($item['price'], 0, ',', '.') }}</span>
                            <span>{{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="nota-receipt-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Subtotal & Ongkir --}}
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Subtotal</span>
                <span>Rp <span id="notaReceiptSubtotal">{{ number_format($notaData['subtotal'], 0, ',', '.') }}</span></span>
            </div>
            <div id="notaReceiptShippingRow" style="{{ $notaData['shipping_cost'] > 0 ? 'display:flex;' : 'display:none;' }}justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Ongkir antar</span>
                <span>Rp <span id="notaReceiptShippingVal">{{ number_format($notaData['shipping_cost'], 0, ',', '.') }}</span></span>
            </div>

            <div class="nota-receipt-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Total Besar --}}
            <div style="display:flex;justify-content:space-between;align-items:baseline;font-size:14px;font-weight:600;color:#0f172a;padding:2px 0;">
                <span>Total</span>
                <span>Rp <span id="notaReceiptTotal">{{ number_format($notaData['total'], 0, ',', '.') }}</span></span>
            </div>

            <div class="nota-receipt-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Pembayaran & Kembalian --}}
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span id="notaReceiptPayMethodLabel">{{ $notaData['payment_method_label'] }}</span>
                <span>Rp <span id="notaReceiptPaid">{{ number_format($notaData['paid_amount'], 0, ',', '.') }}</span></span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Kembali</span>
                <span>Rp <span id="notaReceiptChange">{{ number_format($notaData['change_amount'], 0, ',', '.') }}</span></span>
            </div>
            <div id="notaReceiptPiutangRow" style="{{ ($notaData['remaining_receivable'] ?? 0) > 0 ? 'display:flex;' : 'display:none;' }}justify-content:space-between;align-items:baseline;color:#b91c1c;font-weight:700;margin-top:2px;">
                <span>Sisa Piutang</span>
                <span>Rp <span id="notaReceiptPiutang">{{ number_format($notaData['remaining_receivable'] ?? 0, 0, ',', '.') }}</span></span>
            </div>

            <div class="nota-receipt-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Footer Teks Sesuai Pengaturan Struk --}}
            <div id="notaReceiptFooter" style="text-align:center;font-size:12px;color:#1e293b;padding-top:4px;">
                {{ $notaData['footer_text'] }}
            </div>
        </div>

        {{-- Action Buttons Sesuai Mockup Referensi Pengguna --}}
        <div style="margin-top:18px;">
            {{-- Baris 1: Bagikan gambar ke WhatsApp & Buka chat Pelanggan --}}
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="button"
                        id="notaShareImgBtn"
                        class="btn-nota-action btn-nota-primary"
                        onclick="shareNotaImageToWhatsApp()">
                    Bagikan gambar ke WhatsApp
                </button>

                @php
                    $cleanPhone = preg_replace('/[^0-9]/', '', (string) ($notaData['customer_phone'] ?? ''));
                    if (str_starts_with($cleanPhone, '0')) {
                        $cleanPhone = '62'.substr($cleanPhone, 1);
                    }
                    $openChatUrl = $cleanPhone ? 'https://wa.me/'.$cleanPhone : ($notaData['wa_url'] ?? '#');
                @endphp
                <a id="notaOpenChatBtn"
                   href="{{ $openChatUrl }}"
                   target="_blank"
                   rel="noopener"
                   class="btn-nota-action btn-nota-chat">
                    <span id="notaChatBtnLabel">Buka chat {{ $notaData['customer_name'] }}</span>
                </a>
            </div>

            {{-- Baris 2: Cetak nota & Tutup --}}
            <div style="display:flex;gap:10px;margin-top:10px;flex-wrap:wrap;">
                <button type="button"
                        class="btn-nota-action btn-nota-outline"
                        onclick="printNotaFromModal()">
                    Cetak nota
                </button>

                <button type="button"
                        class="btn-nota-action btn-nota-outline"
                        onclick="closeNotaModal()">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let currentNotaData = @json($notaData);

    function toggleEditOrderDetail() {
        const card = document.getElementById('editOrderDetailCard');
        if (!card) return;
        card.style.display = card.style.display === 'none' ? 'block' : 'none';
    }

    function wrapNotaCanvasLines(ctx, text, maxWidth) {
        const clean = String(text || '').trim();
        if (!clean) return [];
        const words = clean.split(/\s+/);
        const lines = [];
        let current = '';
        words.forEach((w) => {
            const candidate = current ? (current + ' ' + w) : w;
            if (ctx.measureText(candidate).width > maxWidth && current) {
                lines.push(current);
                current = w;
            } else {
                current = candidate;
            }
        });
        if (current) lines.push(current);
        return lines;
    }

    function generateNotaCanvas(data) {
        const scale = 2; // High-DPI 2x scale
        const width = 360;
        const padX = 20;

        const itemCount = (data.items && data.items.length) ? data.items.length : 1;
        const hasShipping = Number(data.shipping_cost || 0) > 0;
        const hasPiutang = Number(data.remaining_receivable || 0) > 0;
        const isDiantar = data.delivery_method === 'diantar' || (data.delivery_method_label && data.delivery_method_label.toLowerCase().includes('antar'));
        const footerRaw = data.footer_text || 'Terimakasih telah memilih toya';

        const measureCanvas = document.createElement('canvas');
        const measureCtx = measureCanvas.getContext('2d');
        measureCtx.font = '400 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        const footerLines = wrapNotaCanvasLines(measureCtx, footerRaw, width - padX * 2);

        let height = 462 + (itemCount * 40) + (isDiantar ? 24 : 0) + (hasShipping ? 18 : 0) + (hasPiutang ? 20 : 0) + (Math.max(1, footerLines.length) - 1) * 16;

        const canvas = document.createElement('canvas');
        canvas.width = width * scale;
        canvas.height = height * scale;
        const ctx = canvas.getContext('2d');
        ctx.scale(scale, scale);
        ctx.textBaseline = 'alphabetic';

        // Background Putih Bersih
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);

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

        // 1. Header Logo TOYA+
        const logoImg = document.getElementById('notaThermalLogoImg');
        if (logoImg && logoImg.complete && logoImg.naturalWidth > 0) {
            const logoW = 92;
            const logoH = Math.round((logoImg.naturalHeight / logoImg.naturalWidth) * logoW);
            ctx.drawImage(logoImg, (width - logoW) / 2, curY, logoW, logoH);
            curY += logoH + 16;
        } else {
            ctx.fillStyle = '#0077cc';
            ctx.font = '700 20px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('TOYA+', width / 2, curY + 12);
            curY += 24;

            ctx.fillStyle = '#475569';
            ctx.font = '500 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.fillText('Mata Air Pegunungan', width / 2, curY);
            curY += 16;
        }

        // Alamat & No Telp (Selalu center di tengah struk)
        ctx.textAlign = 'center';
        ctx.fillStyle = '#475569';
        ctx.font = '400 11px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillText(data.depot_address || 'Jl. Wayu, Tritih, Cilacap', width / 2, curY);
        curY += 15;
        ctx.fillText(data.store_phone || '0812-0000-0000', width / 2, curY);
        curY += 12;

        // Divider
        drawDashedLine(curY);
        curY += 18;

        // 2. Metadata Dua Kolom
        ctx.font = '400 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillStyle = '#1e293b';

        // Tanggal & Jam
        ctx.textAlign = 'left';
        ctx.fillText(data.date_str || '-', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText(data.time_str || '', width - padX, curY);
        curY += 17;

        // Nomor Nota
        ctx.textAlign = 'left';
        ctx.fillText('Nomor Nota', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText(data.invoice_number || data.order_number || '-', width - padX, curY);
        curY += 17;

        // ID Pesanan
        ctx.textAlign = 'left';
        ctx.fillText('ID Pesanan', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText(data.order_number || '-', width - padX, curY);
        curY += 17;

        // Nama Pelanggan
        ctx.textAlign = 'left';
        ctx.fillText('Nama Pelanggan', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText(data.customer_name || 'Pelanggan', width - padX, curY);
        curY += 17;

        // Kasir
        ctx.textAlign = 'left';
        ctx.fillText('Kasir', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText(data.operator || 'Admin TOYA', width - padX, curY);
        curY += 17;

        // Pengantar
        ctx.textAlign = 'left';
        ctx.fillText('Pengantar', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText(data.courier_name || 'Belum ditentukan', width - padX, curY);
        curY += 12;

        // Divider
        drawDashedLine(curY);
        curY += 16;

        // 3. Pengantaran & Alamat (Tengah)
        ctx.textAlign = 'center';
        ctx.font = '600 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillStyle = '#0f172a';
        const deliveryLabel = (data.delivery_method_label || (data.delivery_method === 'ambil_sendiri' ? 'Ambil Sendiri' : 'Diantar'));
        ctx.fillText(deliveryLabel, width / 2, curY);
        curY += 15;

        if (isDiantar && data.destination && data.destination !== '-') {
            ctx.font = '400 11px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.fillStyle = '#475569';
            ctx.fillText('Antar ke: ' + data.destination, width / 2, curY);
            curY += 14;
        }
        curY += 4;

        // 4. Rincian Item
        ctx.fillStyle = '#0f172a';
        if (data.items && data.items.length > 0) {
            data.items.forEach((item) => {
                ctx.font = '500 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText(item.name, padX, curY);
                curY += 16;

                ctx.font = '400 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText(item.qty + 'x     @' + Number(item.price).toLocaleString('id-ID'), padX, curY);

                ctx.textAlign = 'right';
                ctx.fillText(Number(item.subtotal).toLocaleString('id-ID'), width - padX, curY);
                curY += 18;
            });
        }
        curY += 2;

        // Divider
        drawDashedLine(curY);
        curY += 18;

        // 5. Subtotal & Ongkir
        ctx.font = '400 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillStyle = '#1e293b';
        ctx.textAlign = 'left';
        ctx.fillText('Subtotal', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText('Rp ' + Number(data.subtotal || data.total).toLocaleString('id-ID'), width - padX, curY);
        curY += 17;

        if (hasShipping) {
            ctx.textAlign = 'left';
            ctx.fillText('Ongkir antar', padX, curY);
            ctx.textAlign = 'right';
            ctx.fillText('Rp ' + Number(data.shipping_cost).toLocaleString('id-ID'), width - padX, curY);
            curY += 17;
        }

        // Divider
        drawDashedLine(curY);
        curY += 18;

        // 6. TOTAL
        ctx.font = '600 14px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillStyle = '#0f172a';
        ctx.textAlign = 'left';
        ctx.fillText('Total', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText('Rp ' + Number(data.total).toLocaleString('id-ID'), width - padX, curY);
        curY += 14;

        // Divider
        drawDashedLine(curY);
        curY += 18;

        // 7. Cash & Kembali
        ctx.font = '400 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillStyle = '#1e293b';
        ctx.textAlign = 'left';
        ctx.fillText(data.payment_method_label || 'Cash', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText('Rp ' + Number(data.paid_amount || data.total).toLocaleString('id-ID'), width - padX, curY);
        curY += 17;

        ctx.textAlign = 'left';
        ctx.fillText('Kembali', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText('Rp ' + Number(data.change_amount || 0).toLocaleString('id-ID'), width - padX, curY);
        curY += 17;

        if (hasPiutang) {
            ctx.fillStyle = '#b91c1c';
            ctx.font = '600 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.textAlign = 'left';
            ctx.fillText('Sisa Piutang', padX, curY);
            ctx.textAlign = 'right';
            ctx.fillText('Rp ' + Number(data.remaining_receivable).toLocaleString('id-ID'), width - padX, curY);
            curY += 17;
            ctx.fillStyle = '#1e293b';
        }

        // Divider
        drawDashedLine(curY);
        curY += 20;

        // 8. Footer (Tengah)
        ctx.textAlign = 'center';
        ctx.font = '400 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillStyle = '#475569';
        footerLines.forEach((fLine) => {
            ctx.fillText(fLine, width / 2, curY);
            curY += 15;
        });

        return canvas;
    }

    async function shareNotaImageToWhatsApp() {
        if (!currentNotaData) return;
        const btn = document.getElementById('notaShareImgBtn');
        const origText = btn ? btn.textContent : '';
        if (btn) {
            btn.textContent = 'Menyiapkan gambar...';
            btn.disabled = true;
        }

        try {
            const canvas = generateNotaCanvas(currentNotaData);
            canvas.toBlob(async (blob) => {
                if (!blob) {
                    alert('Gagal membuat gambar nota.');
                    if (btn) { btn.textContent = origText; btn.disabled = false; }
                    return;
                }

                const safeOrderNum = (currentNotaData.order_number || 'TOYA').replace(/[^a-zA-Z0-9_-]/g, '');
                const fileName = `Nota-${safeOrderNum}.png`;
                const file = new File([blob], fileName, { type: 'image/png' });

                let phone = (currentNotaData.customer_phone || '').replace(/[^0-9]/g, '');
                if (phone.startsWith('0')) phone = '62' + phone.substring(1);
                const custName = currentNotaData.customer_name || 'Pelanggan';
                const shareText = `Halo ${custName}, berikut nota pembelian galon Anda dari TOYA+.`;
                const waUrl = phone
                    ? `https://wa.me/${phone}?text=${encodeURIComponent(shareText)}`
                    : (currentNotaData.wa_url || 'https://web.whatsapp.com/');

                // 1. Coba Web Share API (Mobile / Perangkat yang mendukung file share)
                if (navigator.canShare && navigator.canShare({ files: [file] })) {
                    try {
                        await navigator.share({
                            files: [file],
                            title: `Nota TOYA+ ${currentNotaData.order_number || ''}`,
                            text: shareText,
                        });
                        if (btn) { btn.textContent = origText; btn.disabled = false; }
                        return;
                    } catch (shareErr) {
                        if (shareErr.name === 'AbortError') {
                            if (btn) { btn.textContent = origText; btn.disabled = false; }
                            return;
                        }
                    }
                }

                // 2. Fallback Desktop / Browser Umum
                let copied = false;
                if (navigator.clipboard && window.ClipboardItem) {
                    try {
                        await navigator.clipboard.write([
                            new ClipboardItem({ 'image/png': blob })
                        ]);
                        copied = true;
                    } catch (e) {
                        console.log('Clipboard note:', e);
                    }
                }

                // Download gambar otomatis
                const dUrl = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = dUrl;
                a.download = fileName;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                setTimeout(() => URL.revokeObjectURL(dUrl), 3000);

                // Buka WhatsApp
                window.open(waUrl, '_blank');

                if (btn) { btn.textContent = origText; btn.disabled = false; }

                const alertMsg = copied
                    ? 'Gambar nota telah disalin ke clipboard dan diunduh ke folder Downloads!\n\nSilakan tekan Tempel (Ctrl + V) pada chat WhatsApp yang terbuka.'
                    : 'Gambar nota telah diunduh ke folder Downloads.\n\nSilakan lampirkan gambar tersebut pada chat WhatsApp yang terbuka.';
                alert(alertMsg);
            }, 'image/png');
        } catch (e) {
            console.error('Error share nota:', e);
            alert('Terjadi kesalahan: ' + e.message);
            if (btn) { btn.textContent = origText; btn.disabled = false; }
        }
    }

    function openNotaModal(data) {
        if (data) {
            currentNotaData = data;
        } else {
            data = currentNotaData;
        }
        const ordNum = data.order_number || data.invoice_number || '';
        document.getElementById('notaModalTitle').textContent = 'Nota ' + ordNum;

        if (document.getElementById('notaReceiptQueue')) {
            document.getElementById('notaReceiptQueue').textContent = data.queue_no || '1';
        }
        if (document.getElementById('notaReceiptDate')) {
            document.getElementById('notaReceiptDate').textContent = data.date_str || '';
        }
        if (document.getElementById('notaReceiptTime')) {
            document.getElementById('notaReceiptTime').textContent = data.time_str || '';
        }
        if (document.getElementById('notaReceiptNo')) {
            document.getElementById('notaReceiptNo').textContent = data.invoice_number || ordNum;
        }
        if (document.getElementById('notaReceiptOrderId')) {
            document.getElementById('notaReceiptOrderId').textContent = data.order_number || ordNum;
        }

        const custName = data.customer_name || 'Pelanggan';
        if (document.getElementById('notaReceiptCustomer')) {
            document.getElementById('notaReceiptCustomer').textContent = custName;
        }
        if (document.getElementById('notaReceiptCashier')) {
            document.getElementById('notaReceiptCashier').textContent = data.operator || 'Admin TOYA';
        }
        if (document.getElementById('notaReceiptCourier')) {
            document.getElementById('notaReceiptCourier').textContent = data.courier_name || 'Belum ditentukan';
        }

        if (document.getElementById('notaReceiptDeliveryMode')) {
            document.getElementById('notaReceiptDeliveryMode').textContent = data.delivery_method_label || (data.delivery_method === 'ambil_sendiri' ? 'Ambil Sendiri' : 'Diantar');
        }

        const destWrap = document.getElementById('notaReceiptDestinationWrap');
        const destEl = document.getElementById('notaReceiptDestination');
        if (destWrap && destEl) {
            const isDiantar = data.delivery_method === 'diantar' || (data.delivery_method_label && data.delivery_method_label.toLowerCase().includes('antar'));
            if (isDiantar && data.destination && data.destination !== '-') {
                destEl.textContent = data.destination;
                destWrap.style.display = 'block';
            } else {
                destWrap.style.display = 'none';
            }
        }

        const itemsContainer = document.getElementById('notaReceiptItems');
        if (itemsContainer) {
            itemsContainer.innerHTML = '';
            if (data.items && data.items.length > 0) {
                data.items.forEach((item) => {
                    const itemDiv = document.createElement('div');
                    itemDiv.style.marginBottom = '5px';
                    itemDiv.innerHTML = `
                        <div style="font-weight:700;">${item.name}</div>
                        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-top:1px;">
                            <span>${item.qty}x &nbsp; @${Number(item.price).toLocaleString('id-ID')}</span>
                            <span>${Number(item.subtotal).toLocaleString('id-ID')}</span>
                        </div>
                    `;
                    itemsContainer.appendChild(itemDiv);
                });
            }
        }

        if (document.getElementById('notaReceiptSubtotal')) {
            document.getElementById('notaReceiptSubtotal').textContent = Number(data.subtotal || data.total).toLocaleString('id-ID');
        }

        const shippingRow = document.getElementById('notaReceiptShippingRow');
        const shippingVal = document.getElementById('notaReceiptShippingVal');
        if (shippingRow && shippingVal) {
            if (Number(data.shipping_cost || 0) > 0) {
                shippingRow.style.display = 'flex';
                shippingVal.textContent = Number(data.shipping_cost).toLocaleString('id-ID');
            } else {
                shippingRow.style.display = 'none';
            }
        }

        if (document.getElementById('notaReceiptTotal')) {
            document.getElementById('notaReceiptTotal').textContent = Number(data.total).toLocaleString('id-ID');
        }

        if (document.getElementById('notaReceiptPayMethodLabel')) {
            document.getElementById('notaReceiptPayMethodLabel').textContent = data.payment_method_label || 'Cash';
        }

        if (document.getElementById('notaReceiptPaid')) {
            document.getElementById('notaReceiptPaid').textContent = Number(data.paid_amount || data.total).toLocaleString('id-ID');
        }

        if (document.getElementById('notaReceiptChange')) {
            document.getElementById('notaReceiptChange').textContent = Number(data.change_amount || 0).toLocaleString('id-ID');
        }

        const piutangRow = document.getElementById('notaReceiptPiutangRow');
        const piutangVal = document.getElementById('notaReceiptPiutang');
        if (piutangRow && piutangVal) {
            if (Number(data.remaining_receivable || 0) > 0) {
                piutangRow.style.display = 'flex';
                piutangVal.textContent = Number(data.remaining_receivable).toLocaleString('id-ID');
            } else {
                piutangRow.style.display = 'none';
            }
        }

        const chatBtn = document.getElementById('notaOpenChatBtn');
        const chatBtnLabel = document.getElementById('notaChatBtnLabel');
        if (chatBtn && chatBtnLabel) {
            chatBtnLabel.textContent = `Buka chat ${custName}`;
            let phone = (data.customer_phone || '').replace(/[^0-9]/g, '');
            if (phone.startsWith('0')) phone = '62' + phone.substring(1);
            if (phone) {
                chatBtn.href = `https://wa.me/${phone}`;
            } else {
                chatBtn.href = data.wa_url || '#';
            }
        }

        document.getElementById('orderNotaModal').style.display = 'flex';
    }

    function closeNotaModal() {
        document.getElementById('orderNotaModal').style.display = 'none';
    }

    function printNotaFromModal() {
        if (!currentNotaData) return;
        if (currentNotaData.print_url) {
            window.open(currentNotaData.print_url, '_blank');
        } else {
            window.print();
        }
    }
</script>
@endsection
