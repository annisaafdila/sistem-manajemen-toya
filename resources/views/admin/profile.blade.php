@extends('admin.layout')

@section('title', 'Profil & Keamanan Akun')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Profil & Ganti Password</h1>
        <p class="page-subtitle">Perbarui informasi akun dan kata sandi keamanan Anda.</p>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Perbarui Data Akun & Password</h2>
            <span class="badge badge-dikonfirmasi">{{ $user->roleLabel() }}</span>
        </div>

        <form action="{{ route('admin.profile.update') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email Login (Tidak dapat diubah)</label>
                <input type="email" class="form-control" value="{{ $user->email }}" disabled style="background:#f1f5f9;">
            </div>
            <div class="form-group">
                <label class="form-label">Nomor WhatsApp Admin/Staff</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}" placeholder="6281234567890">
            </div>

            <hr style="border:none;border-top:1px solid #e2e8f0;margin:18px 0;">
            <div style="font-size:13px;font-weight:700;margin-bottom:12px;color:#0f172a;">Ganti Password (Kosongkan jika tidak ingin mengubah)</div>

            <div class="form-group">
                <label class="form-label">Password Saat Ini</label>
                <input type="password" name="current_password" class="form-control" placeholder="Masukkan password lama">
            </div>
            <div class="form-group">
                <label class="form-label">Password Baru (Minimal 6 karakter)</label>
                <input type="password" name="new_password" class="form-control" placeholder="Masukkan password baru">
            </div>
            <div class="form-group">
                <label class="form-label">Ulangi Password Baru</label>
                <input type="password" name="new_password_confirmation" class="form-control" placeholder="Konfirmasi password baru">
            </div>

            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Hak Akses Peran Anda</h2>
        </div>
        <p style="font-size:13.5px;color:#475569;margin-bottom:14px;">
            Sistem TOYA+ membagi hak akses menjadi dua tingkat peran untuk menjaga keamanan data operasional dan laporan keuangan:
        </p>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Peran</th>
                    <th>Cakupan Hak Akses</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Owner</strong></td>
                    <td>Semua modul operasional, Laporan Keuangan, Pengeluaran, Pengaturan Sistem, Kelola Akun, dan Backup Database.</td>
                </tr>
                <tr>
                    <td><strong>Staff</strong></td>
                    <td>Dashboard, Manajemen Pesanan, Input Pesanan Manual, Pelanggan, Produk & Area, serta Stok & Galon Pinjam (tanpa Laporan Keuangan & Pengaturan).</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
