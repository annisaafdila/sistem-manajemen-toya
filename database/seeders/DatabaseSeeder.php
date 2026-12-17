<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AdminBootstrap;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     * Akun admin pertama membaca konfigurasi dari variabel environment (.env)
     * ADMIN_NAME, ADMIN_EMAIL, dan ADMIN_PASSWORD agar tidak ada password
     * yang ditanam langsung di dalam source code.
     */
    public function run(): void
    {
        AdminBootstrap::ensureCatalogAndSettings();

        $adminEmail = (string) env('ADMIN_EMAIL', '');
        $adminPassword = (string) env('ADMIN_PASSWORD', '');
        $adminName = (string) env('ADMIN_NAME', 'Administrator TOYA');

        if ($adminEmail !== '' && $adminPassword !== '' && Schema::hasTable('users')) {
            $attrs = [
                'name' => $adminName,
                'password' => Hash::make($adminPassword),
            ];

            if (Schema::hasColumn('users', 'role')) {
                $attrs['role'] = 'owner';
                $attrs['is_active'] = true;
            }

            User::updateOrCreate(['email' => $adminEmail], $attrs);
        }
    }
}
