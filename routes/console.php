<?php

use App\Models\User;
use App\Support\AdminBootstrap;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('toya:create-admin {--name= : Nama lengkap admin} {--email= : Email login admin} {--password= : Password admin} {--role=owner : Peran admin (owner/staff)}', function () {
    AdminBootstrap::ensureCatalogAndSettings();

    $name = (string) ($this->option('name') ?: $this->ask('Nama Lengkap Admin', 'Admin TOYA'));
    $email = (string) ($this->option('email') ?: $this->ask('Alamat Email Admin'));
    $password = (string) ($this->option('password') ?: $this->secret('Password Admin (minimal 8 karakter)'));
    $role = (string) ($this->option('role') ?: 'owner');

    if (empty($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Alamat email tidak valid.');

        return self::FAILURE;
    }

    if (strlen($password) < 6) {
        $this->error('Password minimal harus 6 karakter.');

        return self::FAILURE;
    }

    $attrs = [
        'name' => $name,
        'password' => Hash::make($password),
    ];

    if (Schema::hasColumn('users', 'role')) {
        $attrs['role'] = in_array($role, ['owner', 'staff'], true) ? $role : 'owner';
        $attrs['is_active'] = true;
    }

    $user = User::updateOrCreate(['email' => $email], $attrs);

    $this->info("Akun admin [{$user->email}] berhasil dibuat/diperbarui.");

    return self::SUCCESS;
})->purpose('Membuat akun admin TOYA secara aman melalui CLI');

// Penjadwalan cadangan database otomatis setiap malam pukul 02:00 WIB (Retensi 30 hari)
Schedule::command('app:backup-database')->dailyAt('02:00');
