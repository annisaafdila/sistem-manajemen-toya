<?php

use App\Http\Controllers\Admin\AdminActivityLogController;
use App\Http\Controllers\Admin\AdminAgentController;
use App\Http\Controllers\Admin\AdminAttendanceController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminBackupController;
use App\Http\Controllers\Admin\AdminCatalogController;
use App\Http\Controllers\Admin\AdminCourierController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminDailyCashController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminExpenseController;
use App\Http\Controllers\Admin\AdminFinanceReportController;
use App\Http\Controllers\Admin\AdminKasirController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminStockController;
use App\Http\Controllers\Admin\AdminTankMonitoringController;
use App\Http\Controllers\AgentRegistrationController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

// Halaman utama TOYA+
Route::get('/', [OrderController::class, 'home'])->name('home');

// Halaman formulir pemesanan
Route::get('/pesan', [OrderController::class, 'create'])
    ->name('order.create');

// Endpoint autofill data pelanggan lama berdasarkan nomor WhatsApp
Route::get('/pesan/pelanggan', [OrderController::class, 'lookupCustomer'])
    ->middleware('throttle:30,1')
    ->name('order.customer-lookup');

// Menyimpan pesanan (dilengkapi throttle anti-spam)
Route::post('/pesan', [OrderController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('order.store');

// Halaman konfirmasi pesanan (sebelum kirim ke WhatsApp)
Route::get('/pesanan/berhasil/{orderNumber}', [OrderController::class, 'success'])
    ->name('order.success');

// Halaman cek status pesanan
Route::get('/pesanan/status/{orderNumber?}', [OrderController::class, 'track'])
    ->name('order.track');

// Tautan singkat mode kurir di HP
Route::get('/kurir', function () {
    return redirect()->route('admin.couriers.mobile');
})->name('kurir.shortcut');

// Halaman formulir pendaftaran Agen TOYA (Kantor, Kos, atau Warung)
Route::get('/daftar-agen', [AgentRegistrationController::class, 'create'])
    ->name('agent.create');
Route::post('/daftar-agen', [AgentRegistrationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('agent.store');
Route::get('/daftar-agen/berhasil/{registrationCode}', [AgentRegistrationController::class, 'success'])
    ->name('agent.success');

/*
|--------------------------------------------------------------------------
| Rute Panel Admin TOYA (/admin/*)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    // Autentikasi Admin
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    Route::post('/switch-role', [AdminAuthController::class, 'switchRole'])->name('switch-role');

    // Semua route di bawah dilindungi middleware autentikasi admin
    Route::middleware('admin')->group(function () {
        // Redirect /admin ke /admin/dashboard
        Route::redirect('/', '/admin/dashboard');

        // 1. Dashboard (/admin/dashboard)
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/impor-ekspor', [AdminDashboardController::class, 'importExport'])->name('import-export.index');
        Route::get('/dashboard/template-impor', [AdminDashboardController::class, 'downloadImportTemplate'])->name('dashboard.import-template');
        Route::post('/dashboard/pratinjau-impor', [AdminDashboardController::class, 'previewImportSpreadsheet'])->name('dashboard.import-preview');
        Route::post('/dashboard/impor-spreadsheet', [AdminDashboardController::class, 'importSpreadsheet'])->name('dashboard.import');
        Route::post('/dashboard/reset-data', [AdminDashboardController::class, 'resetData'])->name('dashboard.reset-data');
        Route::delete('/impor-ekspor/riwayat/{activityLog}', [AdminDashboardController::class, 'destroyImportBatch'])->name('import-export.destroy-batch');
        Route::get('/poll-new-orders', [AdminDashboardController::class, 'pollNewOrders'])->name('poll-orders');

        // Profil Admin
        Route::get('/profil', [AdminAuthController::class, 'profile'])->name('profile');
        Route::post('/profil', [AdminAuthController::class, 'updatePassword'])->name('profile.update');

        // Menu Kasir POS Depot TOYA+ (/admin/kasir)
        Route::get('/kasir', [AdminKasirController::class, 'index'])->name('kasir.index');
        Route::post('/kasir', [AdminKasirController::class, 'store'])->name('kasir.store');
        Route::post('/kasir/kembalikan-galon', [AdminKasirController::class, 'returnLoanKasir'])->name('kasir.return-loan');
        Route::get('/kasir/cari-pelanggan', [AdminKasirController::class, 'searchCustomers'])->name('kasir.search-customers');

        // 2. Manajemen Pesanan (/admin/pesanan & /admin/pesanan/{order})
        Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/buat', [AdminOrderController::class, 'createManual'])->name('orders.create');
        Route::post('/pesanan/buat', [AdminOrderController::class, 'storeManual'])->name('orders.store');
        Route::post('/pesanan/aksi-massal', [AdminOrderController::class, 'bulkAction'])->name('orders.bulk');
        Route::get('/pesanan/cetak-daftar-antar', [AdminOrderController::class, 'printManifest'])->name('orders.print-manifest');
        Route::get('/pesanan/ekspor', [AdminOrderController::class, 'exportExcel'])->name('orders.export');
        Route::delete('/pesanan/dibatalkan/reset', [AdminOrderController::class, 'clearCancelled'])->name('orders.clear-cancelled');
        Route::get('/pesanan/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::put('/pesanan/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
        Route::delete('/pesanan/{order}', [AdminOrderController::class, 'destroy'])->name('orders.destroy');
        Route::post('/pesanan/{order}/status', [AdminOrderController::class, 'quickStatus'])->name('orders.quick-status');
        Route::post('/pesanan/{order}/terima', [AdminOrderController::class, 'acceptIncomingOrder'])->name('orders.accept');
        Route::post('/pesanan/{order}/tolak', [AdminOrderController::class, 'rejectIncomingOrder'])->name('orders.reject');
        Route::post('/pesanan/{order}/pembayaran', [AdminOrderController::class, 'updatePayment'])->name('orders.payment');
        Route::post('/pesanan/{order}/tandai', [AdminOrderController::class, 'toggleFlag'])->name('orders.flag');
        Route::get('/pesanan/{order}/cetak-nota', [AdminOrderController::class, 'printInvoice'])->name('orders.print-invoice');
        Route::get('/pesanan/{order}/kirim-nota-wa', [AdminOrderController::class, 'sendNotaWhatsapp'])->name('orders.whatsapp-nota');

        // 3. Manajemen Produk & Stok (/admin/produk-stok, /admin/produk, /admin/stok)
        Route::get('/produk-stok', [AdminStockController::class, 'productsAndStock'])->name('products-stock.index');
        Route::post('/produk-stok/stok-langsung', [AdminStockController::class, 'updateDirectStock'])->name('products-stock.direct-update');
        Route::post('/produk-stok/reset-fisik', [AdminStockController::class, 'resetPhysicalStock'])->name('products-stock.reset-physical');
        Route::post('/produk-stok/harga', [AdminStockController::class, 'updateQuickPrices'])->name('products-stock.prices');
        Route::post('/produk-stok/mutasi', [AdminStockController::class, 'recordStockChange'])->name('products-stock.mutate');
        Route::post('/produk-stok/barang', [AdminStockController::class, 'storeInventoryItem'])->name('products-stock.items.store');
        Route::put('/produk-stok/barang/{item}', [AdminStockController::class, 'updateInventoryItem'])->name('products-stock.items.update');
        Route::delete('/produk-stok/barang/{item}', [AdminStockController::class, 'destroyInventoryItem'])->name('products-stock.items.destroy');
        Route::delete('/produk-stok/riwayat/{stockLog}', [AdminStockController::class, 'destroyStockLog'])->name('products-stock.logs.destroy');
        Route::delete('/produk-stok/riwayat', [AdminStockController::class, 'resetStockLogs'])->name('products-stock.logs.reset');
        Route::get('/produk', [AdminCatalogController::class, 'index'])->name('products.index');
        Route::get('/katalog', [AdminCatalogController::class, 'index'])->name('catalog.index');
        Route::post('/produk', [AdminCatalogController::class, 'storeProduct'])->name('catalog.products.store');
        Route::put('/produk/{product}', [AdminCatalogController::class, 'updateProduct'])->name('catalog.products.update');
        Route::delete('/produk/{product}', [AdminCatalogController::class, 'deleteProduct'])->name('catalog.products.delete');
        Route::post('/katalog/ongkir', [AdminCatalogController::class, 'updateShippingRules'])->name('catalog.shipping.update');
        Route::post('/katalog/area', [AdminCatalogController::class, 'storeArea'])->name('catalog.areas.store');
        Route::put('/katalog/area/{area}', [AdminCatalogController::class, 'updateArea'])->name('catalog.areas.update');
        Route::delete('/katalog/area/{area}', [AdminCatalogController::class, 'deleteArea'])->name('catalog.areas.delete');

        // 4. Manajemen Pelanggan (/admin/pelanggan)
        Route::get('/pelanggan', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('/pelanggan/cek-duplikat', [AdminCustomerController::class, 'checkDuplicate'])->name('customers.check-duplicate');
        Route::post('/pelanggan', [AdminCustomerController::class, 'store'])->name('customers.store');
        Route::post('/pelanggan/{customer}/ingatkan', [AdminCustomerController::class, 'markReminded'])->name('customers.mark-reminded');
        Route::put('/pelanggan/{customer}', [AdminCustomerController::class, 'update'])->name('customers.update');
        Route::delete('/pelanggan/{customer}', [AdminCustomerController::class, 'destroy'])->name('customers.destroy');
        Route::get('/pelanggan/ekspor-kontak', [AdminCustomerController::class, 'exportCsv'])->name('customers.export');

        // 4b. Manajemen Pengantar & Staff (/admin/pengantar)
        Route::get('/pengantar', [AdminCourierController::class, 'index'])->name('couriers.index');
        Route::post('/pengantar', [AdminCourierController::class, 'store'])->name('couriers.store');
        Route::put('/pengantar/{courier}', [AdminCourierController::class, 'update'])->name('couriers.update');
        Route::delete('/pengantar/{courier}', [AdminCourierController::class, 'destroy'])->name('couriers.destroy');
        Route::post('/pengantar/tugaskan', [AdminCourierController::class, 'assignOrder'])->name('couriers.assign');
        Route::post('/pengantar/selesaikan/{order}', [AdminCourierController::class, 'completeDelivery'])->name('couriers.complete');
        Route::get('/pengantar/mobile', [AdminCourierController::class, 'mobile'])->name('couriers.mobile');
        Route::post('/pengantar/mobile/{order}/selesai', [AdminCourierController::class, 'completeDeliveryMobile'])->name('couriers.mobile.complete');
        Route::post('/pengantar/mobile/kembalikan-galon', [AdminCourierController::class, 'returnLoanMobile'])->name('couriers.mobile.return-loan');
        Route::post('/pengantar/payroll/simpan', [AdminCourierController::class, 'savePayroll'])->name('couriers.payroll.save');
        Route::get('/pengantar/payroll/slip', [AdminCourierController::class, 'printSlip'])->name('couriers.payroll.slip');
        Route::get('/pengantar/whatsapp-manifest', [AdminCourierController::class, 'whatsappManifest'])->name('couriers.whatsapp-manifest');

        // 4b-2. Presensi Staff (/admin/presensi)
        Route::get('/presensi', [AdminAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/presensi/absen', [AdminAttendanceController::class, 'clockAction'])->name('attendance.clock');
        Route::post('/presensi/pengaturan', [AdminAttendanceController::class, 'updateSettings'])->name('attendance.settings');
        Route::post('/presensi/tandai-alpa', [AdminAttendanceController::class, 'markAbsentToday'])->name('attendance.mark-absent');
        Route::post('/presensi/reset', [AdminAttendanceController::class, 'reset'])->name('attendance.reset');
        Route::get('/presensi/ekspor', [AdminAttendanceController::class, 'exportMonthly'])->name('attendance.export');
        Route::post('/presensi/cepat', [AdminAttendanceController::class, 'quickMark'])->name('attendance.quick');
        Route::post('/presensi', [AdminAttendanceController::class, 'store'])->name('attendance.store');
        Route::delete('/presensi/{attendance}', [AdminAttendanceController::class, 'destroy'])->name('attendance.destroy');

        // 4c. Manajemen Agen (/admin/agen-toya)
        Route::get('/agen-toya', [AdminAgentController::class, 'index'])->name('agents.index');
        Route::post('/agen-toya', [AdminAgentController::class, 'store'])->name('agents.store');
        Route::post('/agen-toya/reset', [AdminAgentController::class, 'reset'])->name('agents.reset');
        Route::post('/agen-toya/pesanan', [AdminAgentController::class, 'storeOrder'])->name('agents.orders.store');
        Route::put('/agen-toya/{agent}', [AdminAgentController::class, 'update'])->name('agents.update');
        Route::delete('/agen-toya/{agent}', [AdminAgentController::class, 'destroy'])->name('agents.destroy');
        Route::post('/agen-toya/{agent}/status', [AdminAgentController::class, 'updateStatus'])->name('agents.status');
        Route::put('/agen-toya/permohonan/{registration}', [AdminAgentController::class, 'updateRegistration'])->name('agents.registrations.update');
        Route::delete('/agen-toya/permohonan/{registration}', [AdminAgentController::class, 'destroyRegistration'])->name('agents.registrations.destroy');

        // Stok (opsional pendukung)
        Route::get('/stok', [AdminStockController::class, 'index'])->name('stock.index');
        Route::post('/stok/mutasi', [AdminStockController::class, 'adjustStock'])->name('stock.adjust');
        Route::post('/stok/pinjaman', [AdminStockController::class, 'storeLoan'])->name('stock.loans.store');
        Route::post('/stok/pinjaman/{loan}/kembali', [AdminStockController::class, 'returnLoan'])->name('stock.loans.return');

        // Monitoring Pengisian Tangki & Hasil Produksi Galon (/admin/monitoring-tangki)
        Route::get('/monitoring-tangki', [AdminTankMonitoringController::class, 'index'])->name('tank-monitoring.index');
        Route::post('/monitoring-tangki', [AdminTankMonitoringController::class, 'store'])->name('tank-monitoring.store');
        Route::put('/monitoring-tangki/{tankRefill}', [AdminTankMonitoringController::class, 'update'])->name('tank-monitoring.update');
        Route::delete('/monitoring-tangki/{tankRefill}', [AdminTankMonitoringController::class, 'destroy'])->name('tank-monitoring.destroy');
        Route::post('/monitoring-tangki/sinkron-pengeluaran', [AdminTankMonitoringController::class, 'syncFromExpenses'])->name('tank-monitoring.sync-expenses');

        // 5. Laporan Penjualan & Keuangan (/admin/laporan) — Dapat diakses oleh Admin/Pengelola, Owner, dan Manager (Read-Only)
        Route::get('/laporan', [AdminFinanceReportController::class, 'index'])->name('reports.index');
        Route::post('/laporan/target-laba', [AdminFinanceReportController::class, 'saveProfitTarget'])->name('reports.save-target');
        Route::get('/keuangan-laporan', [AdminFinanceReportController::class, 'index'])->name('finance.index');
        Route::get('/laporan/ekspor-csv', [AdminFinanceReportController::class, 'exportExcel'])->name('reports.export');
        Route::get('/keuangan-laporan/ekspor-excel', [AdminFinanceReportController::class, 'exportExcel'])->name('finance.export-excel');
        Route::get('/keuangan-laporan/cetak-pdf', [AdminFinanceReportController::class, 'printReport'])->name('finance.print-report');
        Route::post('/keuangan-laporan/pengeluaran', [AdminFinanceReportController::class, 'storeExpense'])->name('finance.expenses.store');
        Route::post('/keuangan-laporan/pemasukan', [AdminFinanceReportController::class, 'storeIncome'])->name('finance.incomes.store');
        Route::delete('/keuangan-laporan/pengeluaran/{expense}', [AdminFinanceReportController::class, 'deleteExpense'])->name('finance.expenses.delete');
        Route::post('/keuangan-laporan/rekonsiliasi-cod', [AdminFinanceReportController::class, 'reconcileCod'])->name('finance.reconcile-cod');

        // 5b. Pemasukan & Pengeluaran (/admin/pengeluaran)
        Route::get('/pengeluaran', [AdminExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/pengeluaran/ekspor', [AdminExpenseController::class, 'export'])->name('expenses.export');
        Route::post('/pengeluaran', [AdminExpenseController::class, 'store'])->name('expenses.store');
        Route::put('/pengeluaran/{expense}', [AdminExpenseController::class, 'update'])->name('expenses.update');
        Route::post('/pengeluaran/{expense}/upload-nota', [AdminExpenseController::class, 'uploadReceipt'])->name('expenses.upload-receipt');
        Route::delete('/pengeluaran/{expense}', [AdminExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::post('/pemasukan', [AdminExpenseController::class, 'storeIncome'])->name('incomes.store');
        Route::put('/pemasukan/{income}', [AdminExpenseController::class, 'updateIncome'])->name('incomes.update');
        Route::post('/pemasukan/{income}/upload-nota', [AdminExpenseController::class, 'uploadReceiptIncome'])->name('incomes.upload-receipt');
        Route::delete('/pemasukan/{income}', [AdminExpenseController::class, 'destroyIncome'])->name('incomes.destroy');

        // 5c. Kas Harian (Tutup Kas & Rekonsiliasi Uang Fisik)
        Route::get('/kas-harian', [AdminDailyCashController::class, 'index'])->name('daily-cash.index');
        Route::post('/kas-harian/tutup', [AdminDailyCashController::class, 'closeCash'])->name('daily-cash.close');
        Route::post('/kas-harian/terima-piutang', [AdminDailyCashController::class, 'receiveReceivable'])->name('daily-cash.receive-receivable');
        Route::post('/kas-harian/{closure}/buka-kunci', [AdminDailyCashController::class, 'unlockCash'])->name('daily-cash.unlock');
        Route::put('/kas-harian/{closure}', [AdminDailyCashController::class, 'updateClosure'])->name('daily-cash.update');
        Route::delete('/kas-harian/{closure}', [AdminDailyCashController::class, 'destroyClosure'])->name('daily-cash.destroy');

        // 6. Riwayat Aktivitas Sistem (/admin/aktivitas) — Menu Logbook dinonaktifkan
        Route::get('/logbook', fn () => redirect()->route('admin.dashboard'))->name('logbook.index');
        Route::get('/aktivitas', fn () => redirect()->route('settings.index', ['tab' => 'aktivitas']))->name('activity.index');
        Route::post('/aktivitas/catatan', [AdminActivityLogController::class, 'storeNote'])->name('activity.note');

        // 7. Pengaturan (/admin/pengaturan — memuat Umum & Akun, Produk, serta Stok & Galon Pinjam)
        Route::get('/pengaturan', [AdminSettingController::class, 'index'])->name('settings.index');

        Route::middleware('admin:owner')->group(function () {
            Route::post('/pengaturan', [AdminSettingController::class, 'updateSettings'])->name('settings.update');
            Route::post('/pengaturan/akun', [AdminSettingController::class, 'storeUser'])->name('settings.users.store');
            Route::put('/pengaturan/akun/{user}', [AdminSettingController::class, 'updateUser'])->name('settings.users.update');
            Route::delete('/pengaturan/akun/{user}', [AdminSettingController::class, 'destroyUser'])->name('settings.users.destroy');
            Route::get('/pengaturan/backup-db', [AdminSettingController::class, 'downloadBackup'])->name('settings.backup');
            Route::get('/pengaturan/cadangan/unduh-langsung', [AdminBackupController::class, 'downloadDirect'])->name('settings.backup.download');
            Route::get('/pengaturan/cadangan/ekspor/transaksi', [AdminBackupController::class, 'exportOrdersCsv'])->name('settings.backup.export.orders');
            Route::get('/pengaturan/cadangan/ekspor/pelanggan', [AdminBackupController::class, 'exportCustomersCsv'])->name('settings.backup.export.customers');
            Route::get('/pengaturan/cadangan/ekspor/keuangan', [AdminBackupController::class, 'exportFinanceCsv'])->name('settings.backup.export.finance');
            Route::get('/pengaturan/cadangan/ekspor/paket-lengkap-zip', [AdminBackupController::class, 'exportFullZip'])->name('settings.backup.export.zip');
            Route::post('/pengaturan/cadangan/buat', [AdminBackupController::class, 'create'])->name('settings.backup.create');
            Route::get('/pengaturan/cadangan/{filename}/unduh', [AdminBackupController::class, 'downloadFile'])->name('settings.backup.download-file');
            Route::delete('/pengaturan/cadangan/{filename}', [AdminBackupController::class, 'destroy'])->name('settings.backup.destroy');
            Route::post('/pengaturan/cadangan/pulihkan', [AdminBackupController::class, 'restore'])->name('settings.backup.restore');
        });
    });
});
