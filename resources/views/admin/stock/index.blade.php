@extends('admin.layout')

@section('title', 'Stok & Pelacakan Galon Pinjam')

@section('content')
<div style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;">
    <a href="{{ route('admin.products.index') }}" class="btn btn-outline" style="border-radius:8px;background:#ffffff;">
        Produk & Ongkos Kirim
    </a>
    <a href="{{ route('admin.stock.index') }}" class="btn btn-primary" style="border-radius:8px;">
        Stok Air & Galon Pinjam
    </a>
</div>

<div class="page-header">
    <div>
        <h1 class="page-title">Stok Air, Galon Kosong & Pelacakan Galon Pinjam</h1>
        <p class="page-subtitle">Pantau ketersediaan stok air siap jual, galon kosong milik depot, serta galon yang masih dipinjam pelanggan Beli Kemasan.</p>
    </div>
</div>

@if($stockWaterReady <= $stockMinAlert || $stockEmptyGallons <= $stockMinAlert)
    <div class="alert alert-warning">
        <strong>Peringatan Stok Menipis:</strong> Saldo stok berada di bawah batas aman ({{ $stockMinAlert }} galon). Segera lakukan pengisian produksi atau tarik galon pinjam pelanggan.
    </div>
@endif

{{-- RINGKASAN STOK --}}
<div class="grid-3">
    <div class="stat-card" style="border-left:4px solid #005b9f;">
        <div class="stat-label">Stok Air Isi Siap Jual</div>
        <div class="stat-value">{{ $stockWaterReady }} Galon</div>
        <div class="stat-note">Berkurang otomatis saat pesanan berstatus Selesai</div>
    </div>
    <div class="stat-card" style="border-left:4px solid #0284c7;">
        <div class="stat-label">Stok Galon Kosong TOYA+</div>
        <div class="stat-value">{{ $stockEmptyGallons }} Galon</div>
        <div class="stat-note">Tersedia di depot untuk produksi isi ulang</div>
    </div>
    <div class="stat-card" style="border-left:4px solid #d97706;">
        <div class="stat-label">Galon Dipinjam Pelanggan</div>
        <div class="stat-value" style="color:#b45309;">{{ $totalBorrowedGallons }} Galon</div>
        <div class="stat-note">Dari skema Beli Kemasan (Isi + Sewa Galon)</div>
    </div>
</div>

<div class="grid-2">
    {{-- FORM MUTASI STOK --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Input Mutasi / Penyesuaian Stok</h2>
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
            <button type="submit" class="btn btn-primary">Simpan Mutasi Stok</button>
        </form>
    </div>

    {{-- FORM CATAT PINJAMAN GALON MANUAL --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Catat Pinjaman Galon Baru (Manual)</h2>
        </div>
        <p style="font-size:12px;color:#64748b;margin-bottom:12px;">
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
            <button type="submit" class="btn btn-primary">Catat Pinjaman Galon</button>
        </form>
    </div>
</div>

{{-- TABEL PELACAKAN GALON PINJAM --}}
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Daftar Pelacakan Galon Pinjam (Skema Beli Kemasan)</h2>
            <p style="font-size:12px;color:#64748b;">Memantau berapa galon milik TOYA+ yang sedang dipegang pelanggan dan mencatat pengembaliannya.</p>
        </div>
        <form action="{{ route('admin.stock.index') }}" method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
            <input type="text" name="q" class="form-control" value="{{ request('q') }}" placeholder="Cari nama / WA..." style="width:180px;min-height:36px;padding:6px 10px;">
            <select name="loan_status" class="form-control" style="width:auto;min-height:36px;padding:6px 10px;">
                <option value="">Semua Status</option>
                <option value="dipinjam" {{ request('loan_status') === 'dipinjam' ? 'selected' : '' }}>Masih Dipinjam</option>
                <option value="sebagian_kembali" {{ request('loan_status') === 'sebagian_kembali' ? 'selected' : '' }}>Kembali Sebagian</option>
                <option value="kembali" {{ request('loan_status') === 'kembali' ? 'selected' : '' }}>Sudah Kembali Semua</option>
            </select>
            <button type="submit" class="btn btn-sm btn-outline">Filter</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Pelanggan & WA</th>
                    <th>Tgl Pinjam</th>
                    <th>Dipinjam</th>
                    <th>Sudah Kembali</th>
                    <th>Sisa di Pelanggan</th>
                    <th>Status & Tgl Kembali</th>
                    <th>Catat Pengembalian Galon</th>
                </tr>
            </thead>
            <tbody>
                @forelse($gallonLoans as $loan)
                    <tr>
                        <td>
                            <strong>{{ $loan->customer_name }}</strong><br>
                            <span style="font-size:12px;color:#475569;">{{ $loan->customer_phone }}</span>
                            @if($loan->notes)
                                <div style="font-size:11px;color:#64748b;">{{ $loan->notes }}</div>
                            @endif
                        </td>
                        <td>{{ $loan->loan_date ? $loan->loan_date->format('d/m/Y') : '-' }}</td>
                        <td><strong>{{ $loan->quantity_loaned }} galon</strong></td>
                        <td>{{ $loan->quantity_returned }} galon</td>
                        <td style="font-weight:800;color:{{ $loan->remainingQty() > 0 ? '#b45309' : '#15803d' }};">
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
                        <td>
                            @if($loan->remainingQty() > 0)
                                <form action="{{ route('admin.stock.loans.return', $loan) }}" method="POST" style="display:flex;gap:6px;align-items:center;">
                                    @csrf
                                    <input type="number" name="return_qty" value="{{ $loan->remainingQty() }}" min="1" max="{{ $loan->remainingQty() }}" class="form-control" style="width:70px;min-height:34px;padding:4px 8px;">
                                    <button type="submit" class="btn btn-sm btn-success">Terima Kembali</button>
                                </form>
                            @else
                                <span style="font-size:12px;color:#15803d;font-weight:600;">Lengkap</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;padding:24px;color:#64748b;">Belum ada catatan pinjaman galon.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- RIWAYAT MUTASI STOK --}}
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Riwayat Mutasi Stok Terbaru</h2>
    </div>
    <div class="table-responsive">
        <table class="admin-table">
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
                        <td style="font-size:12px;">{{ $log->created_at ? $log->created_at->format('d/m/Y H:i') : '-' }}</td>
                        <td><strong>{{ $log->stockTypeLabel() }}</strong></td>
                        <td>{{ $log->movementTypeLabel() }}</td>
                        <td style="font-weight:700;color:{{ $log->quantity >= 0 ? '#15803d' : '#b91c1c' }};">
                            {{ $log->quantity >= 0 ? '+' . $log->quantity : $log->quantity }} galon
                        </td>
                        <td><strong>{{ $log->balance_after }} galon</strong></td>
                        <td>{{ $log->description }}</td>
                        <td>{{ $log->created_by ?: 'Sistem' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;padding:20px;color:#64748b;">Belum ada riwayat mutasi stok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
