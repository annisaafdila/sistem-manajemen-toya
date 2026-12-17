<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DatabaseBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        // Bersihkan file backup hasil testing
        $backupDir = DatabaseBackupService::getBackupDir();
        $files = File::glob($backupDir.DIRECTORY_SEPARATOR.'*.{sql,zip}', GLOB_BRACE);
        foreach ($files as $file) {
            File::delete($file);
        }

        parent::tearDown();
    }

    protected function createAdmin(string $role = 'owner'): User
    {
        return User::create([
            'name' => ucfirst($role).' Tester',
            'email' => "{$role}.backup@toya.id",
            'password' => Hash::make('password123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_artisan_backup_command_creates_backup_file_and_runs_retention(): void
    {
        $this->artisan('app:backup-database')
            ->assertExitCode(0);

        $backupService = new DatabaseBackupService;
        $backups = $backupService->listBackups();

        $this->assertNotEmpty($backups);
        $this->assertStringContainsString('backup-toya-', $backups[0]['filename']);
        $this->assertFileExists($backups[0]['path']);
    }

    public function test_owner_can_download_direct_backup(): void
    {
        $owner = $this->createAdmin('owner');

        $response = $this->actingAs($owner)->get(route('admin.settings.backup.download'));

        $response->assertOk();
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.sql', (string) $response->headers->get('content-disposition'));
    }

    public function test_owner_can_create_backup_file_on_server(): void
    {
        $owner = $this->createAdmin('owner');

        $response = $this->actingAs($owner)->post(route('admin.settings.backup.create'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $backupService = new DatabaseBackupService;
        $backups = $backupService->listBackups();

        $this->assertNotEmpty($backups);
    }

    public function test_owner_can_download_and_delete_stored_backup_file(): void
    {
        $owner = $this->createAdmin('owner');

        $backupService = new DatabaseBackupService;
        $created = $backupService->createBackupFile('manual');

        // Download file
        $dlResponse = $this->actingAs($owner)->get(route('admin.settings.backup.download-file', $created['filename']));
        $dlResponse->assertOk();

        // Delete file
        $delResponse = $this->actingAs($owner)->delete(route('admin.settings.backup.destroy', $created['filename']));
        $delResponse->assertRedirect();
        $delResponse->assertSessionHas('success');

        $this->assertFileDoesNotExist($created['path']);
    }

    public function test_restore_database_requires_valid_password_and_confirmation_word(): void
    {
        $owner = $this->createAdmin('owner');

        $sqlContent = "-- Dummy SQL for testing\nSELECT 1;\n";
        $file = UploadedFile::fake()->createWithContent('backup.sql', $sqlContent);

        // 1. Gagal jika kata konfirmasi salah
        $resWrongConfirm = $this->actingAs($owner)->post(route('admin.settings.backup.restore'), [
            'backup_file' => $file,
            'password' => 'password123',
            'confirm_text' => 'SALAH',
        ]);
        $resWrongConfirm->assertSessionHas('error');

        // 2. Gagal jika kata sandi salah
        $resWrongPassword = $this->actingAs($owner)->post(route('admin.settings.backup.restore'), [
            'backup_file' => $file,
            'password' => 'wrong_password',
            'confirm_text' => 'PULIHKAN',
        ]);
        $resWrongPassword->assertSessionHas('error');

        // 3. Berhasil jika password & kata konfirmasi PULIHKAN benar
        $resSuccess = $this->actingAs($owner)->post(route('admin.settings.backup.restore'), [
            'backup_file' => $file,
            'password' => 'password123',
            'confirm_text' => 'PULIHKAN',
        ]);
        $resSuccess->assertRedirect();
        $resSuccess->assertSessionHas('success');
    }

    public function test_staff_cannot_access_backup_and_restore_endpoints(): void
    {
        $staff = $this->createAdmin('staff');

        $resDownload = $this->actingAs($staff)->get(route('admin.settings.backup.download'));
        $resDownload->assertRedirect(route('admin.orders.index'));

        $resCreate = $this->actingAs($staff)->post(route('admin.settings.backup.create'));
        $resCreate->assertRedirect(route('admin.orders.index'));

        $resRestore = $this->actingAs($staff)->post(route('admin.settings.backup.restore'), [
            'confirm_text' => 'PULIHKAN',
            'password' => 'password123',
        ]);
        $resRestore->assertRedirect(route('admin.orders.index'));
    }

    public function test_owner_can_export_orders_customers_and_finance_csv(): void
    {
        $owner = $this->createAdmin('owner');

        // Test Export Orders CSV
        $resOrders = $this->actingAs($owner)->get(route('admin.settings.backup.export.orders'));
        $resOrders->assertOk();
        $this->assertStringContainsString('text/csv', (string) $resOrders->headers->get('content-type'));
        $this->assertStringContainsString('cadangan-transaksi-toya-', (string) $resOrders->headers->get('content-disposition'));

        // Test Export Customers CSV
        $resCustomers = $this->actingAs($owner)->get(route('admin.settings.backup.export.customers'));
        $resCustomers->assertOk();
        $this->assertStringContainsString('text/csv', (string) $resCustomers->headers->get('content-type'));
        $this->assertStringContainsString('cadangan-pelanggan-toya-', (string) $resCustomers->headers->get('content-disposition'));

        // Test Export Finance CSV
        $resFinance = $this->actingAs($owner)->get(route('admin.settings.backup.export.finance'));
        $resFinance->assertOk();
        $this->assertStringContainsString('text/csv', (string) $resFinance->headers->get('content-type'));
        $this->assertStringContainsString('cadangan-keuangan-toya-', (string) $resFinance->headers->get('content-disposition'));
    }

    public function test_owner_can_export_full_zip_package(): void
    {
        $owner = $this->createAdmin('owner');

        $response = $this->actingAs($owner)->get(route('admin.settings.backup.export.zip'));

        $response->assertOk();
        $this->assertStringContainsString('application/zip', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('backup-paket-lengkap-toya-', (string) $response->headers->get('content-disposition'));
    }
}
