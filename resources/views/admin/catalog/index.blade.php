@extends('admin.layout')

@section('title', 'Manajemen Produk')

@section('content')
<div style="display:flex;gap:8px;margin-bottom:14px;flex-wrap:wrap;">
    <a href="{{ route('admin.products.index') }}" class="btn btn-primary" style="border-radius:8px;">
        Produk & Ongkos Kirim
    </a>
    <a href="{{ route('admin.stock.index') }}" class="btn btn-outline" style="border-radius:8px;background:#ffffff;">
        Stok Air & Galon Pinjam
    </a>
</div>

<div class="page-header">
    <div>
        <h2 class="page-title">Manajemen Produk TOYA</h2>
        <p class="page-subtitle">
            Kelola daftar produk, tambah produk baru, ubah harga/deskripsi, atau hapus produk. Perubahan harga hanya berlaku untuk pesanan baru.
        </p>
    </div>
    <div>
        <button type="button" class="btn btn-teal" onclick="toggleAddProductForm()">
            + Tambah Produk
        </button>
    </div>
</div>

{{-- Form Tambah Produk Baru --}}
<div class="card" id="addProductCard" style="display:none;border-color:#0d9488;">
    <div class="card-header">
        <div class="card-title">Tambah Produk Baru</div>
        <button type="button" class="btn btn-sm btn-outline" onclick="toggleAddProductForm()">Tutup</button>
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
            <button type="button" class="btn btn-outline" onclick="toggleAddProductForm()">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Produk Baru</button>
        </div>
    </form>
</div>

{{-- Tabel Daftar Produk --}}
<div class="card">
    <div class="card-header">
        <div class="card-title">Daftar Produk</div>
        <div style="font-size:12.5px;color:#475569;">Untuk produk yang sudah pernah dipesan, gunakan fitur nonaktifkan daripada menghapus permanen</div>
    </div>

    @if($products->isEmpty())
        <div class="empty-state">
            Belum ada produk yang terdaftar di database.
        </div>
    @else
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Nama Produk</th>
                        <th>Harga</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                        <th>Tanggal Pembaruan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $product)
                        <tr>
                            <td style="font-weight:700;color:#0a2540;">
                                {{ $product->name }}
                            </td>
                            <td style="font-weight:700;white-space:nowrap;">
                                Rp {{ number_format($product->price, 0, ',', '.') }}
                            </td>
                            <td style="max-width:380px;">
                                {{ $product->price_description ?: '-' }}
                            </td>
                            <td>
                                @if($product->is_active)
                                    <span class="badge badge-selesai">Aktif</span>
                                @else
                                    <span class="badge badge-dibatalkan">Tidak Aktif</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">
                                {{ $product->updated_at ? $product->updated_at->format('d/m/Y H:i') : '-' }}
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:nowrap;">
                                    <button type="button"
                                            class="btn btn-sm btn-outline"
                                            style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:7px;"
                                            title="Ubah Produk"
                                            aria-label="Ubah"
                                            onclick="toggleEditProduct({{ $product->id }})">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display:block;">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                    </button>
                                    <form id="deleteProductForm-{{ $product->id }}" action="{{ route('admin.catalog.products.delete', $product) }}" method="POST" style="display:inline;margin:0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button"
                                                class="btn btn-sm btn-danger"
                                                style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:7px;border-color:#fca5a5;background:#ffffff;color:#dc2626;"
                                                title="Hapus Produk"
                                                aria-label="Hapus"
                                                onclick="openConfirmModal(document.getElementById('deleteProductForm-{{ $product->id }}'), 'Hapus Produk {{ addslashes($product->name) }}?', 'Produk ini akan dihapus secara permanen dari katalog.')">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display:block;">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                                <line x1="14" y1="11" x2="14" y2="17"></line>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr id="editProductRow-{{ $product->id }}" style="display:none;background:#f8fafc;">
                            <td colspan="6" style="padding:18px;">
                                <form action="{{ route('admin.catalog.products.update', $product) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="unit" value="{{ $product->unit ?: 'galon' }}">
                                    <input type="hidden" name="sort_order" value="{{ $product->sort_order ?: 1 }}">

                                    <div style="font-size:14px;font-weight:700;color:#0a2540;margin-bottom:12px;">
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
                                        <button type="button" class="btn btn-sm btn-outline" onclick="toggleEditProduct({{ $product->id }})">Batal</button>
                                        <button type="submit" class="btn btn-sm btn-primary">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Riwayat Perubahan Harga --}}
@if($priceHistories->isNotEmpty())
    <div class="card">
        <div class="card-header">
            <div class="card-title">Riwayat Perubahan Harga Produk</div>
            <div style="font-size:12.5px;color:#475569;">Pesanan lama tetap mempertahankan harga saat transaksi dibuat</div>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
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
                            <td>{{ $ph->created_at ? $ph->created_at->format('d/m/Y H:i') : '-' }}</td>
                            <td><strong>{{ $ph->product?->name ?? '-' }}</strong></td>
                            <td>Rp {{ number_format($ph->old_price, 0, ',', '.') }}</td>
                            <td style="font-weight:700;color:#0d9488;">Rp {{ number_format($ph->new_price, 0, ',', '.') }}</td>
                            <td>{{ $ph->changed_by ?: 'Admin' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<script>
    function toggleAddProductForm() {
        const card = document.getElementById('addProductCard');
        if (!card) return;
        card.style.display = card.style.display === 'none' ? 'block' : 'none';
    }

    function toggleEditProduct(productId) {
        const row = document.getElementById('editProductRow-' + productId);
        if (!row) return;
        row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }
</script>
@endsection
