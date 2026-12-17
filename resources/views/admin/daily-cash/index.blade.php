@extends('admin.layout')

@section('title', 'Kas Harian & Tutup Kas Fisik')

@section('content')
@php
    $isAdmin = auth()->user() && method_exists(auth()->user(), 'isAdmin') && auth()->user()->isAdmin();
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
    $expected = (int) ($expectedData['expected_amount'] ?? 0);
    $salesCash = (int) ($expectedData['sales_cash'] ?? 0);
    $otherIncomeCash = (int) ($expectedData['other_income_cash'] ?? 0);
    $debtPaymentCash = (int) ($expectedData['debt_payment_cash'] ?? 0);
    $newReceivables = (int) ($expectedData['new_receivables'] ?? 0);
    $expenseCash = (int) ($expectedData['expense_cash'] ?? 0);
    $newReceivableOrders = $newReceivableOrders ?? collect();
    $totalTxCount = count($cashOrders) + count($cashOtherIncomes) + count($cashDebtPayments) + count($newReceivableOrders) + count($cashExpenses);
@endphp

<style>
    .dc-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .dc-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 21px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 2px 0;
        letter-spacing: -0.3px;
    }
    .dc-subtitle {
        font-size: 12.5px;
        color: #64748b;
        margin: 0;
    }
    .dc-date-bar {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 4px 10px;
        height: 38px;
    }
    .dc-date-bar input[type="date"] {
        border: none;
        background: transparent;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        color: #0f172a;
        cursor: pointer;
        outline: none;
    }

    /* 4 Kartu Ringkasan KPI Kas & Piutang */
    .dc-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }
    .dc-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .dc-kpi-card.accent-blue { border-left: 3px solid #1d6fe8; }
    .dc-kpi-card.accent-green { border-left: 3px solid #16a34a; }
    .dc-kpi-card.accent-amber { border-left: 3px solid #d97706; }
    .dc-kpi-card.accent-red { border-left: 3px solid #dc2626; }
    .dc-kpi-lbl {
        font-size: 11.5px;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 4px;
    }
    .dc-kpi-val {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .dc-kpi-sub {
        font-size: 11px;
        color: #64748b;
        margin-top: 3px;
    }

    /* Grid 2 Kolom Utama */
    .dc-main-grid {
        display: grid;
        grid-template-columns: 1.15fr 1fr;
        gap: 16px;
        margin-bottom: 16px;
        align-items: start;
    }
    .dc-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 18px 20px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .dc-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 14px;
        padding-bottom: 10px;
        border-bottom: 1px solid #f1f5f9;
    }
    .dc-card-title {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }

    /* Tabel Neraca Ringkas Kas */
    .dc-ledger {
        display: flex;
        flex-direction: column;
        gap: 7px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        margin-bottom: 16px;
        font-size: 12.5px;
    }
    .dc-ledger-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: #475569;
    }
    .dc-ledger-row.total {
        margin-top: 4px;
        padding-top: 8px;
        border-top: 1px dashed #cbd5e1;
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
    }

    .dc-input-money {
        height: 42px;
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
        padding: 0 12px;
        border-radius: 8px;
    }
    .dc-input-money::placeholder {
        font-size: 13.5px;
        font-weight: 500;
        color: #94a3b8;
    }
    .dc-diff-box {
        padding: 9px 12px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 8px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #64748b;
    }
    .dc-tab-btn {
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 600;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .dc-tab-btn.active {
        background: #1d6fe8;
        border-color: #1d6fe8;
        color: #ffffff;
    }
    .dc-icon-btn {
        width: 28px;
        height: 28px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        cursor: pointer;
    }
    .dc-icon-btn:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .dc-icon-btn.is-del {
        border-color: #fecaca;
        color: #dc2626;
    }
    .dc-icon-btn.is-del:hover {
        background: #fef2f2;
    }
    @media (max-width: 960px) {
        .dc-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dc-main-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 520px) {
        .dc-kpi-grid { grid-template-columns: 1fr; }
    }
</style>

{{-- Header & Pilih Tanggal --}}
<div class="dc-header" style="margin-bottom:12px;">
    <div>
        <h1 class="dc-title">Kas Harian &amp; Tutup Kas Fisik</h1>
        <p class="dc-subtitle">Pencocokan uang tunai di laci dengan transaksi sistem tanggal {{ $dateCarbon->translatedFormat('d F Y') }}.</p>
    </div>

    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        @if(! $isManagerReadOnly)
            <button type="button"
                    class="btn btn-primary"
                    style="height:38px;padding:0 14px;font-size:12.5px;font-weight:600;border-radius:8px;background:#15803d;border-color:#15803d;"
                    onclick="openReceiveDebtModal()">
                + Bayar Piutang
            </button>
        @endif

        <form action="{{ route('admin.daily-cash.index') }}" method="GET" class="dc-date-bar" data-no-loading="true">
            <span style="font-size:12px;font-weight:600;color:#64748b;">Tanggal:</span>
            <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()">
            <a href="{{ route('admin.daily-cash.index') }}" class="btn btn-sm btn-outline" style="height:26px;padding:0 9px;font-size:11.5px;display:inline-flex;align-items:center;">
                Hari Ini
            </a>
        </form>
    </div>
</div>

{{-- Tab Navigasi Utama: Kasir Penjualan & Kas Harian (Tutup Kas) --}}
<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:16px;padding:6px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;">
    <a href="{{ route('admin.kasir.index') }}"
       style="display:inline-flex;align-items:center;gap:7px;padding:9px 16px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;background:#f8fafc;color:#475569;border:1px solid #e2e8f0;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line><line x1="6" y1="15" x2="10" y2="15"></line></svg>
        <span>Kasir Penjualan</span>
    </a>
    <a href="{{ route('admin.daily-cash.index') }}"
       style="display:inline-flex;align-items:center;gap:7px;padding:9px 16px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;background:#1d6fe8;color:#ffffff;box-shadow:0 1px 3px rgba(29,111,232,0.22);">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
        <span>Kas Harian &amp; Tutup Kas</span>
    </a>
</div>

{{-- Grid 2 Kolom Utama (Sederhana seperti awal + Ringkasan Piutang) --}}
<div class="dc-main-grid">
    {{-- KOLOM KIRI: Target Uang & Formulir Tutup Kas --}}
    <div class="dc-card">
        <div style="padding-bottom:14px;border-bottom:1px solid #f1f5f9;margin-bottom:16px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:4px;">
                <span style="font-size:11.5px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.4px;">
                    Uang Tunai Seharusnya di Laci
                </span>
                @if($closure)
                    <div style="display:flex;align-items:center;gap:6px;">
                        <span class="badge {{ $closure->statusBadgeClass() }}" style="font-size:11px;">{{ $closure->statusLabel() }}</span>
                        @if($closure->is_locked)
                            <span class="badge" style="background:#f1f5f9;color:#475569;font-size:11px;">Terkunci</span>
                        @endif
                    </div>
                @else
                    <span class="badge badge-baru" style="font-size:11px;">Belum Ditutup</span>
                @endif
            </div>

            <div style="font-family:'Plus Jakarta Sans','Inter',sans-serif;font-size:30px;font-weight:800;color:#0f172a;line-height:1.15;">
                Rp {{ number_format($expected, 0, ',', '.') }}
            </div>

            {{-- Ringkasan 1 Baris Minimalis --}}
            <div style="font-size:12px;color:#64748b;margin-top:8px;display:flex;flex-wrap:wrap;gap:10px;">
                <span style="color:#059669;">+ Jual Tunai: <strong>Rp {{ number_format($salesCash, 0, ',', '.') }}</strong></span>
                <span style="color:#15803d;">+ Piutang Masuk: <strong>Rp {{ number_format($debtPaymentCash, 0, ',', '.') }}</strong></span>
                @if($otherIncomeCash > 0)
                    <span style="color:#0284c7;">+ Lain: <strong>Rp {{ number_format($otherIncomeCash, 0, ',', '.') }}</strong></span>
                @endif
                @if($expenseCash > 0)
                    <span style="color:#dc2626;">- Keluar: <strong>Rp {{ number_format($expenseCash, 0, ',', '.') }}</strong></span>
                @endif
            </div>

            <div style="font-size:11.5px;color:#b45309;margin-top:6px;">
                Tambah Piutang Hari Ini: <strong>Rp {{ number_format($newReceivables, 0, ',', '.') }}</strong>
                <span style="color:#64748b;">({{ count($newReceivableOrders) }} nota belum dibayar)</span>
            </div>
        </div>

        @if($closure)
            <div style="font-size:12px;color:#475569;background:#f8fafc;padding:9px 12px;border-radius:8px;border:1px solid #e2e8f0;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                <div>
                    Ditutup oleh <strong>{{ $closure->closed_by }}</strong> &bull; Fisik: <strong>Rp {{ number_format($closure->counted_amount, 0, ',', '.') }}</strong>
                    @if($closure->notes) &middot; <em>"{{ $closure->notes }}"</em>@endif
                </div>
                @if($isAdmin && $closure->is_locked)
                    <form action="{{ route('admin.daily-cash.unlock', $closure) }}" method="POST" style="margin:0;" onsubmit="return confirm('Buka kunci kas tanggal ini?');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline" style="font-size:11px;padding:2px 8px;height:26px;">Buka Kunci</button>
                    </form>
                @endif
            </div>
        @endif

        @if(! $isManagerReadOnly)
            <form action="{{ route('admin.daily-cash.close') }}" method="POST">
                @csrf
                <input type="hidden" name="closure_date" value="{{ $selectedDate }}">

                <div class="form-group" style="margin-bottom:10px;">
                    <label class="form-label" for="countedAmountInput" style="font-size:12.5px;font-weight:600;color:#334155;">
                        Jumlah Uang Fisik di Laci (Rp) *
                    </label>
                    <input type="text"
                           id="countedAmountInput"
                           name="counted_amount"
                           class="form-control dc-input-money"
                           placeholder="Masukkan nominal uang tunai di laci"
                           value="{{ old('counted_amount', $closure ? number_format($closure->counted_amount, 0, ',', '.') : '') }}"
                           required
                           oninput="handleCountedAmountChange(this.value)">
                </div>

                <div id="differenceLiveBox" class="dc-diff-box">
                    <span id="diffStatusText">Selisih otomatis muncul saat nominal diisi</span>
                    <span id="diffAmountText">Rp 0</span>
                </div>

                <div class="form-group" style="margin-top:10px;margin-bottom:14px;">
                    <input type="text"
                           id="notesInput"
                           name="notes"
                           class="form-control"
                           style="height:38px;font-size:12.5px;"
                           placeholder="Catatan kasir (opsional, misal: Uang pas / setor ke owner)"
                           value="{{ old('notes', $closure?->notes) }}">
                </div>

                <button type="submit"
                        class="btn btn-primary"
                        style="height:40px;width:100%;font-size:13px;font-weight:600;background:#1d6fe8;border-color:#1d6fe8;border-radius:8px;"
                        onclick="return confirm('Pastikan uang fisik sudah dihitung dengan benar. Setelah ditutup, kas tanggal ini akan dikunci.')">
                    {{ $closure ? 'Perbarui Tutup Kas' : 'Simpan & Kunci Tutup Kas' }}
                </button>
            </form>
        @else
            <div style="font-size:12.5px;color:#64748b;background:#f8fafc;padding:10px 12px;border-radius:8px;border:1px solid #e2e8f0;">
                Mode Manager (Pantau): Penutupan kas harian dilakukan oleh Kasir atau Admin Operasional.
            </div>
        @endif
    </div>

    {{-- KOLOM KANAN: Riwayat Tutup Kas --}}
    <div class="dc-card">
        <div class="dc-card-head">
            <h2 class="dc-card-title">Riwayat Tutup Kas Terakhir</h2>
            <span style="font-size:11.5px;color:#64748b;">Hari-hari sebelumnya</span>
        </div>

        <div class="table-responsive">
            <table class="admin-table" style="font-size:12px;">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th style="text-align:right;">Uang Fisik</th>
                        <th>Status</th>
                        <th>Petugas</th>
                        @if(auth()->user()?->canModifyData())
                            <th style="text-align:right;">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($closureHistory->take(8) as $item)
                        <tr>
                            <td>
                                <a href="{{ route('admin.daily-cash.index', ['date' => $item->closure_date->toDateString()]) }}" style="color:#1d6fe8;font-weight:600;text-decoration:none;">
                                    {{ $item->closure_date->format('d/m/Y') }}
                                </a>
                            </td>
                            <td style="text-align:right;font-weight:700;">
                                Rp {{ number_format($item->counted_amount, 0, ',', '.') }}
                            </td>
                            <td>
                                <span class="badge {{ $item->statusBadgeClass() }}" style="font-size:10.5px;padding:2px 7px;">
                                    {{ $item->statusLabel() }}
                                </span>
                            </td>
                            <td style="color:#64748b;">{{ $item->closed_by }}</td>
                            @if(auth()->user()?->canModifyData())
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;gap:4px;">
                                        <button type="button"
                                                class="dc-icon-btn"
                                                title="Edit Tutup Kas"
                                                onclick="openEditClosureModal(this)"
                                                data-id="{{ $item->id }}"
                                                data-date="{{ $item->closure_date->format('d/m/Y') }}"
                                                data-amount="{{ $item->counted_amount }}"
                                                data-notes="{{ $item->notes }}"
                                                data-update-url="{{ route('admin.daily-cash.update', $item) }}">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                        </button>
                                        <form action="{{ route('admin.daily-cash.destroy', $item) }}" method="POST" style="margin:0;" onsubmit="return confirm('Hapus rekaman tutup kas tanggal {{ $item->closure_date->format('d/m/Y') }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dc-icon-btn is-del" title="Hapus Tutup Kas">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;padding:24px;color:#64748b;">Belum ada riwayat penutupan kas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- BAGIAN BAWAH: Rincian Transaksi & Piutang Hari Ini --}}
<div class="dc-card" style="padding:16px 20px;">
    <div style="display:flex;align-items:center;justify-content:space-between;cursor:pointer;gap:12px;" onclick="toggleDetailsSection()">
        <div>
            <strong style="font-size:13.5px;color:#0f172a;">
                Rincian Transaksi Kas &amp; Piutang Hari Ini ({{ $totalTxCount }} Data)
            </strong>
            <div style="font-size:12px;color:#64748b;margin-top:2px;">
                Lihat detail penjualan tunai, penerimaan pembayaran piutang, tambah piutang baru, pemasukan lain, dan pengeluaran tunai.
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-outline" id="btnToggleDetails" style="font-size:12px;white-space:nowrap;">
            Buka Rincian ▾
        </button>
    </div>

    <div id="sectionTxDetails" style="display:none;margin-top:14px;padding-top:14px;border-top:1px solid #f1f5f9;">
        <div style="display:flex;gap:6px;margin-bottom:12px;flex-wrap:wrap;">
            <button type="button" class="dc-tab-btn active" id="tabBtn_sales" onclick="switchCashTab('sales')">
                Penjualan Tunai ({{ count($cashOrders) }})
            </button>
            <button type="button" class="dc-tab-btn" id="tabBtn_debt" onclick="switchCashTab('debt')">
                Piutang Masuk ({{ count($cashDebtPayments) }})
            </button>
            <button type="button" class="dc-tab-btn" id="tabBtn_newdebt" onclick="switchCashTab('newdebt')">
                Tambah Piutang ({{ count($newReceivableOrders) }})
            </button>
            <button type="button" class="dc-tab-btn" id="tabBtn_other" onclick="switchCashTab('other')">
                Pemasukan Lain ({{ count($cashOtherIncomes) }})
            </button>
            <button type="button" class="dc-tab-btn" id="tabBtn_expense" onclick="switchCashTab('expense')">
                Pengeluaran Tunai ({{ count($cashExpenses) }})
            </button>
        </div>

        {{-- 1. Penjualan Tunai --}}
        <div id="cashTab_sales" class="table-responsive">
            <table class="admin-table" style="font-size:12.5px;">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Metode</th>
                        <th style="text-align:right;">Nominal Masuk</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cashOrders as $ord)
                        <tr>
                            <td style="color:#64748b;white-space:nowrap;">{{ $ord->created_at ? $ord->created_at->format('d/m/Y H:i') : '-' }}</td>
                            <td><a href="{{ route('admin.orders.show', $ord) }}" style="font-weight:600;color:#1d6fe8;">{{ $ord->order_number }}</a></td>
                            <td>{{ $ord->customer_name }}</td>
                            <td>{{ strtoupper($ord->payment_method) }}</td>
                            <td style="text-align:right;font-weight:700;color:#059669;">+ Rp {{ number_format($ord->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align:center;padding:18px;color:#64748b;">Tidak ada penjualan tunai/COD lunas pada tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- 2. Piutang Masuk Hari Ini (Utang tgl sebelumnya, dibayar tgl ini) --}}
        <div id="cashTab_debt" class="table-responsive" style="display:none;">
            <table class="admin-table" style="font-size:12.5px;">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Tgl Utang Asli</th>
                        <th>Status Bayar</th>
                        <th style="text-align:right;">Uang Masuk Tgl Ini</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cashDebtPayments as $dOrd)
                        @php
                            $paidVal = $dOrd->payment_status === 'sebagian'
                                ? max(0, (int) ($dOrd->paid_amount ?? 0))
                                : max(0, (int) ($dOrd->paid_amount ?: $dOrd->total));
                        @endphp
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $dOrd) }}" style="font-weight:600;color:#1d6fe8;">{{ $dOrd->order_number }}</a></td>
                            <td>{{ $dOrd->customer_name }}</td>
                            <td style="color:#64748b;">{{ $dOrd->created_at ? $dOrd->created_at->format('d/m/Y') : '-' }}</td>
                            <td><span class="badge badge-selesai">{{ $dOrd->payment_status === 'lunas' ? 'Lunas' : 'Cicilan' }}</span></td>
                            <td style="text-align:right;font-weight:700;color:#059669;">+ Rp {{ number_format($paidVal, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align:center;padding:18px;color:#64748b;">Belum ada pembayaran piutang yang diterima pada tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- 3. Tambah Piutang Hari Ini (Belum Dibayar) --}}
        <div id="cashTab_newdebt" class="table-responsive" style="display:none;">
            <table class="admin-table" style="font-size:12.5px;">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Total Pesanan</th>
                        <th style="text-align:right;">Sisa Piutang</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($newReceivableOrders as $rOrd)
                        @php $remVal = max(0, (int) $rOrd->total - (int) ($rOrd->paid_amount ?? 0)); @endphp
                        <tr>
                            <td style="color:#64748b;white-space:nowrap;">{{ $rOrd->created_at ? $rOrd->created_at->format('d/m/Y') : '-' }}</td>
                            <td><a href="{{ route('admin.orders.show', $rOrd) }}" style="font-weight:600;color:#1d6fe8;">{{ $rOrd->order_number }}</a></td>
                            <td>{{ $rOrd->customer_name }}</td>
                            <td>Rp {{ number_format($rOrd->total, 0, ',', '.') }}</td>
                            <td style="text-align:right;font-weight:700;color:#b45309;">Rp {{ number_format($remVal, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="text-align:center;padding:18px;color:#64748b;">Tidak ada tambahan piutang baru pada tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- 4. Pemasukan Lain --}}
        <div id="cashTab_other" class="table-responsive" style="display:none;">
            <table class="admin-table" style="font-size:12.5px;">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th style="text-align:right;">Nominal Masuk</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cashOtherIncomes as $inc)
                        <tr>
                            <td>{{ $inc->categoryLabel() }}</td>
                            <td>{{ $inc->description ?: '-' }}</td>
                            <td style="text-align:right;font-weight:700;color:#0284c7;">+ Rp {{ number_format($inc->amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="text-align:center;padding:18px;color:#64748b;">Tidak ada pemasukan lain tunai pada tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- 5. Pengeluaran Tunai --}}
        <div id="cashTab_expense" class="table-responsive" style="display:none;">
            <table class="admin-table" style="font-size:12.5px;">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Keterangan</th>
                        <th style="text-align:right;">Nominal Keluar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cashExpenses as $exp)
                        <tr>
                            <td>{{ $exp->categoryLabel() }}</td>
                            <td>{{ $exp->description ?: '-' }}</td>
                            <td style="text-align:right;font-weight:700;color:#dc2626;">− Rp {{ number_format($exp->amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="text-align:center;padding:18px;color:#64748b;">Tidak ada pengeluaran tunai pada tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    const expectedAmount = {{ (int) $expected }};

    function handleCountedAmountChange(val) {
        const raw = val.replace(/[^0-9]/g, '');
        const num = raw ? parseInt(raw, 10) : 0;
        document.getElementById('countedAmountInput').value = num > 0 ? num.toLocaleString('id-ID') : '';
        updateDifferenceDisplay(num);
    }

    function updateDifferenceDisplay(counted) {
        const diff = counted - expectedAmount;
        const statusBox = document.getElementById('differenceLiveBox');
        const statusText = document.getElementById('diffStatusText');
        const amountText = document.getElementById('diffAmountText');
        if (!statusBox || !statusText || !amountText) return;

        if (counted === 0 && expectedAmount !== 0) {
            statusBox.style.background = '#f8fafc';
            statusBox.style.borderColor = '#e2e8f0';
            statusText.textContent = 'Selisih otomatis muncul saat nominal diisi';
            statusText.style.color = '#64748b';
            amountText.textContent = 'Rp 0';
            amountText.style.color = '#64748b';
            return;
        }

        if (diff === 0) {
            statusBox.style.background = '#ecfdf5';
            statusBox.style.borderColor = '#a7f3d0';
            statusText.textContent = 'Pas (Sesuai catatan sistem)';
            statusText.style.color = '#059669';
            amountText.textContent = 'Rp 0 (Pas)';
            amountText.style.color = '#059669';
        } else if (diff > 0) {
            statusBox.style.background = '#eff6ff';
            statusBox.style.borderColor = '#bfdbfe';
            statusText.textContent = 'Uang Lebih';
            statusText.style.color = '#1d6fe8';
            amountText.textContent = '+ Rp ' + diff.toLocaleString('id-ID');
            amountText.style.color = '#1d6fe8';
        } else {
            statusBox.style.background = '#fef2f2';
            statusBox.style.borderColor = '#fecaca';
            statusText.textContent = 'Uang Kurang';
            statusText.style.color = '#dc2626';
            amountText.textContent = '- Rp ' + Math.abs(diff).toLocaleString('id-ID');
            amountText.style.color = '#dc2626';
        }
    }

    function toggleDetailsSection() {
        const sec = document.getElementById('sectionTxDetails');
        const btn = document.getElementById('btnToggleDetails');
        const isHidden = sec.style.display === 'none';
        sec.style.display = isHidden ? 'block' : 'none';
        btn.textContent = isHidden ? 'Tutup Rincian ▴' : 'Buka Rincian ▾';
    }

    function switchCashTab(tab) {
        ['sales', 'debt', 'newdebt', 'other', 'expense'].forEach(t => {
            const content = document.getElementById('cashTab_' + t);
            const btn = document.getElementById('tabBtn_' + t);
            if (content && btn) {
                content.style.display = (t === tab) ? 'block' : 'none';
                btn.classList.toggle('active', t === tab);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        const input = document.getElementById('countedAmountInput');
        if (input && input.value) {
            handleCountedAmountChange(input.value);
        }
    });

    function openEditClosureModal(btn) {
        const form = document.getElementById('editClosureForm');
        const modal = document.getElementById('editClosureModal');
        document.getElementById('modalClosureDate').textContent = 'Tanggal: ' + btn.getAttribute('data-date');
        document.getElementById('modalCountedAmount').value = btn.getAttribute('data-amount');
        document.getElementById('modalNotes').value = btn.getAttribute('data-notes') || '';
        form.action = btn.getAttribute('data-update-url');
        modal.style.display = 'flex';
    }

    function closeEditClosureModal() {
        const modal = document.getElementById('editClosureModal');
        if (modal) modal.style.display = 'none';
    }

    function openReceiveDebtModal() {
        const modal = document.getElementById('receiveDebtModal');
        if (!modal) return;
        syncReceiveDebtAmount();
        modal.style.display = 'flex';
    }

    function closeReceiveDebtModal() {
        const modal = document.getElementById('receiveDebtModal');
        if (modal) modal.style.display = 'none';
    }

    function syncReceiveDebtAmount() {
        const sel = document.getElementById('receiveDebtOrderSelect');
        const amtInp = document.getElementById('receiveDebtAmount');
        const infoEl = document.getElementById('receiveDebtInfo');
        if (!sel || !amtInp) return;

        const opt = sel.options[sel.selectedIndex];
        if (!opt || !opt.value) {
            amtInp.value = '';
            if (infoEl) infoEl.textContent = '';
            return;
        }
        const rem = parseInt(opt.getAttribute('data-remaining') || '0', 10);
        const origDate = opt.getAttribute('data-date') || '-';
        amtInp.value = rem;
        amtInp.max = rem;
        if (infoEl) {
            infoEl.textContent = 'Tgl utang asli: ' + origDate + ' • Sisa piutang: Rp ' + rem.toLocaleString('id-ID');
        }
    }
</script>

{{-- Modal Terima Pembayaran Piutang --}}
@if(! $isManagerReadOnly)
<div id="receiveDebtModal" class="modal-backdrop" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.45);z-index:9999;align-items:center;justify-content:center;backdrop-filter:blur(2px);">
    <div style="background:#fff;border-radius:12px;width:100%;max-width:460px;box-shadow:0 20px 25px -5px rgba(0,0,0,0.12);overflow:hidden;margin:16px;">
        <div style="padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0;">Terima Pembayaran Piutang</h3>
                <span style="font-size:12px;color:#64748b;">Uang masuk otomatis tercatat di tanggal bayar yang dipilih.</span>
            </div>
            <button type="button" onclick="closeReceiveDebtModal()" style="border:none;background:transparent;font-size:20px;color:#94a3b8;cursor:pointer;line-height:1;">&times;</button>
        </div>

        @if(($openReceivables ?? collect())->isEmpty())
            <div style="padding:24px 20px;text-align:center;color:#64748b;font-size:13px;">
                Tidak ada nota piutang yang belum lunas saat ini.
                <div style="margin-top:14px;">
                    <button type="button" class="btn btn-sm btn-secondary" onclick="closeReceiveDebtModal()">Tutup</button>
                </div>
            </div>
        @else
            <form method="POST" action="{{ route('admin.daily-cash.receive-receivable') }}">
                @csrf
                <div style="padding:16px 20px;display:flex;flex-direction:column;gap:12px;">
                    <div>
                        <label style="display:block;font-size:12px;font-weight:600;color:#334155;margin-bottom:5px;">
                            Pilih Pelanggan / Nota Piutang <span style="color:#ef4444;">*</span>
                        </label>
                        <select name="order_id" id="receiveDebtOrderSelect" class="form-control" style="height:38px;font-size:12.5px;" onchange="syncReceiveDebtAmount()" required>
                            @foreach($openReceivables as $recOrd)
                                @php $remAmt = max(0, (int) $recOrd->total - (int) ($recOrd->paid_amount ?? 0)); @endphp
                                <option value="{{ $recOrd->id }}"
                                        data-remaining="{{ $remAmt }}"
                                        data-date="{{ $recOrd->created_at ? $recOrd->created_at->format('d/m/Y') : '-' }}">
                                    {{ $recOrd->customer_name }} — Tgl {{ $recOrd->created_at ? $recOrd->created_at->format('d/m/Y') : '-' }} — {{ $recOrd->order_number }} (Sisa Rp {{ number_format($remAmt, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                        <div id="receiveDebtInfo" style="font-size:11.5px;color:#0284c7;font-weight:600;margin-top:4px;"></div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                        <div>
                            <label style="display:block;font-size:12px;font-weight:600;color:#334155;margin-bottom:5px;">
                                Tanggal Bayar <span style="color:#ef4444;">*</span>
                            </label>
                            <input type="date" name="payment_date" value="{{ $selectedDate }}" class="form-control" style="height:38px;font-size:12.5px;" required>
                        </div>
                        <div>
                            <label style="display:block;font-size:12px;font-weight:600;color:#334155;margin-bottom:5px;">
                                Metode Bayar
                            </label>
                            <select name="payment_method" class="form-control" style="height:38px;font-size:12.5px;">
                                <option value="tunai" selected>Tunai (Masuk Laci)</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="qris">QRIS</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label style="display:block;font-size:12px;font-weight:600;color:#334155;margin-bottom:5px;">
                            Nominal Dibayar (Rp) <span style="color:#ef4444;">*</span>
                        </label>
                        <input type="number" name="amount" id="receiveDebtAmount" min="1" class="form-control" style="height:38px;font-size:14px;font-weight:700;" required>
                    </div>

                    <div>
                        <label style="display:block;font-size:12px;font-weight:600;color:#334155;margin-bottom:5px;">
                            Catatan (Opsional)
                        </label>
                        <input type="text" name="notes" class="form-control" style="height:36px;font-size:12.5px;" placeholder="Contoh: Lunas dibayar tunai ke kasir">
                    </div>
                </div>

                <div style="padding:12px 20px;background:#f8fafc;border-top:1px solid #f1f5f9;display:flex;justify-content:flex-end;gap:8px;">
                    <button type="button" onclick="closeReceiveDebtModal()" style="padding:7px 14px;font-size:12px;border:1px solid #cbd5e1;background:#fff;border-radius:6px;cursor:pointer;color:#475569;font-weight:600;">Batal</button>
                    <button type="submit" style="padding:7px 16px;font-size:12px;border:none;background:#15803d;color:#fff;border-radius:6px;cursor:pointer;font-weight:600;">Simpan Pembayaran</button>
                </div>
            </form>
        @endif
    </div>
</div>
@endif

{{-- Modal Edit Tutup Kas --}}
<div id="editClosureModal" class="modal-backdrop" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.45);z-index:9999;align-items:center;justify-content:center;backdrop-filter:blur(2px);">
    <div style="background:#fff;border-radius:12px;width:100%;max-width:400px;box-shadow:0 20px 25px -5px rgba(0,0,0,0.1);overflow:hidden;margin:16px;">
        <div style="padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <h3 style="font-size:14px;font-weight:700;color:#0f172a;margin:0;">Edit Tutup Kas</h3>
                <span id="modalClosureDate" style="font-size:12px;color:#64748b;">Tanggal: -</span>
            </div>
            <button type="button" onclick="closeEditClosureModal()" style="border:none;background:transparent;font-size:18px;color:#94a3b8;cursor:pointer;line-height:1;">&times;</button>
        </div>
        <form id="editClosureForm" method="POST" action="">
            @csrf
            @method('PUT')
            <div style="padding:16px 20px;display:flex;flex-direction:column;gap:14px;">
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">
                        Jumlah Uang Fisik di Laci (Rp) <span style="color:#ef4444;">*</span>
                    </label>
                    <input type="number" name="counted_amount" id="modalCountedAmount" min="0" required class="admin-input" style="width:100%;font-size:13px;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block;font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">
                        Catatan (Opsional)
                    </label>
                    <textarea name="notes" id="modalNotes" rows="2" class="admin-input" style="width:100%;font-size:12.5px;padding:8px 12px;border:1px solid #cbd5e1;border-radius:6px;resize:vertical;box-sizing:border-box;" placeholder="Misal: Koreksi uang fisik"></textarea>
                </div>
            </div>
            <div style="padding:12px 20px;background:#f8fafc;border-top:1px solid #f1f5f9;display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" onclick="closeEditClosureModal()" style="padding:7px 14px;font-size:12px;border:1px solid #cbd5e1;background:#fff;border-radius:6px;cursor:pointer;color:#475569;font-weight:600;">Batal</button>
                <button type="submit" style="padding:7px 16px;font-size:12px;border:none;background:#1d6fe8;color:#fff;border-radius:6px;cursor:pointer;font-weight:600;">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
