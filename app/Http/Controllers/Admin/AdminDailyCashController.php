<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DailyCashClosure;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Order;
use App\Support\AdminBootstrap;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminDailyCashController extends Controller
{
    /**
     * Halaman Kas Harian (Tutup Kas & Rekonsiliasi Uang Fisik).
     */
    public function index(Request $request): View
    {
        AdminBootstrap::ensureCatalogAndSettings();

        $selectedDate = $request->query('date') ?: now()->toDateString();
        $dateCarbon = Carbon::parse($selectedDate);

        // Data rekonsiliasi uang seharusnya
        $expectedData = DailyCashClosure::calculateExpectedForDate($dateCarbon);

        // Cek apakah kas tanggal ini sudah pernah ditutup
        $closure = DailyCashClosure::where('closure_date', $selectedDate)->first();

        // Rincian mutasi kas masuk dan keluar tunai hari ini
        $cashOrders = Order::whereDate('created_at', $selectedDate)
            ->where('status', '!=', 'dibatalkan')
            ->whereIn('payment_method', ['tunai', 'cash', 'cod'])
            ->where('payment_status', 'lunas')
            ->latest('id')
            ->get();

        $cashOtherIncomes = Income::whereDate('income_date', $selectedDate)
            ->where(function ($q) {
                $q->whereNull('payment_method')
                    ->orWhere('payment_method', 'tunai')
                    ->orWhere('payment_method', 'cash');
            })
            ->latest('id')
            ->get();

        $cashDebtPayments = DailyCashClosure::debtPaymentOrdersQuery($selectedDate)
            ->latest('id')
            ->get();

        $newReceivableOrders = DailyCashClosure::newReceivableOrdersQuery($selectedDate)
            ->latest('id')
            ->get();

        // Daftar seluruh nota piutang yang masih belum lunas (untuk tombol cepat Terima Bayar Piutang)
        $openReceivables = Order::query()
            ->where('status', '!=', 'dibatalkan')
            ->where('payment_status', '!=', 'lunas')
            ->where('total', '>', 0)
            ->latest('created_at')
            ->limit(150)
            ->get()
            ->filter(fn (Order $o): bool => max(0, (int) $o->total - (int) ($o->paid_amount ?? 0)) > 0)
            ->values();

        $cashExpenses = Expense::whereDate('expense_date', $selectedDate)
            ->where(function ($q) {
                $q->whereNull('payment_method')
                    ->orWhere('payment_method', 'tunai')
                    ->orWhere('payment_method', 'cash');
            })
            ->latest('id')
            ->get();

        // Riwayat penutupan kas sebelumnya
        $closureHistory = DailyCashClosure::orderByDesc('closure_date')
            ->paginate(15);

        return view('admin.daily-cash.index', [
            'selectedDate' => $selectedDate,
            'dateCarbon' => $dateCarbon,
            'expectedData' => $expectedData,
            'closure' => $closure,
            'cashOrders' => $cashOrders,
            'cashOtherIncomes' => $cashOtherIncomes,
            'cashDebtPayments' => $cashDebtPayments,
            'newReceivableOrders' => $newReceivableOrders,
            'openReceivables' => $openReceivables,
            'cashExpenses' => $cashExpenses,
            'closureHistory' => $closureHistory,
            'isClosedAndLocked' => $closure ? $closure->is_locked : false,
        ]);
    }

    /**
     * Menyimpan penutupan kas harian (hitung uang fisik).
     */
    public function closeCash(Request $request): RedirectResponse
    {
        // Normalisasi nominal uang fisik
        if ($request->filled('counted_amount')) {
            $cleaned = (int) preg_replace('/[^\d]/', '', (string) $request->input('counted_amount'));
            $request->merge(['counted_amount' => $cleaned]);
        }

        $request->validate([
            'closure_date' => ['required', 'date'],
            'counted_amount' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'notes' => ['nullable', 'string', 'max:500'],
            'breakdown' => ['nullable', 'array'],
        ], [
            'closure_date.required' => 'Tanggal kas harian wajib dipilih.',
            'counted_amount.required' => 'Nominal uang fisik yang dihitung wajib diisi.',
            'counted_amount.min' => 'Nominal uang fisik tidak boleh negatif.',
        ]);

        $dateStr = Carbon::parse($request->input('closure_date'))->toDateString();
        $countedAmount = (int) $request->input('counted_amount');

        // Hitung ulang uang seharusnya secara akurat dari data real-time
        $calc = DailyCashClosure::calculateExpectedForDate($dateStr);
        $expectedAmount = $calc['expected_amount'];
        $diff = $countedAmount - $expectedAmount;

        $status = match (true) {
            $diff === 0 => 'pas',
            $diff > 0 => 'lebih',
            default => 'kurang',
        };

        $user = Auth::user();
        $operatorName = $user?->name ?? 'Kasir TOYA';

        $closure = DailyCashClosure::updateOrCreate(
            ['closure_date' => $dateStr],
            [
                'expected_amount' => $expectedAmount,
                'counted_amount' => $countedAmount,
                'difference_amount' => $diff,
                'status' => $status,
                'sales_cash' => $calc['sales_cash'],
                'other_income_cash' => $calc['other_income_cash'],
                'debt_payment_cash' => $calc['debt_payment_cash'],
                'expense_cash' => $calc['expense_cash'],
                'breakdown' => $request->input('breakdown'),
                'notes' => $request->input('notes'),
                'closed_by' => $operatorName,
                'closed_by_user_id' => $user?->id,
                'closed_at' => now(),
                'is_locked' => true,
            ]
        );

        // Catat ke log aktivitas sistem
        $diffFormatted = number_format(abs($diff), 0, ',', '.');
        $statusMsg = match ($status) {
            'pas' => 'Uang fisik pas dengan uang seharusnya',
            'lebih' => "Uang fisik LEBIH (+Rp {$diffFormatted})",
            'kurang' => "Uang fisik KURANG (-Rp {$diffFormatted})",
        };

        ActivityLog::record(
            'kas_harian',
            'Tutup Kas Harian',
            "Kas harian tanggal {$dateStr} ditutup oleh {$operatorName}. Total dihitung: Rp ".number_format($countedAmount, 0, ',', '.').' (Seharusnya: Rp '.number_format($expectedAmount, 0, ',', '.').", Status: {$statusMsg})",
            $dateStr
        );

        $feedbackMsg = "Kas harian tanggal {$dateStr} berhasil ditutup! Status uang: {$statusMsg}. Transaksi pada tanggal ini telah dikunci.";

        return redirect()
            ->route('admin.daily-cash.index', ['date' => $dateStr])
            ->with('success', $feedbackMsg);
    }

    /**
     * Membuka kembali kunci kas harian (Hanya Admin / Owner).
     */
    public function unlockCash(DailyCashClosure $closure): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            return back()->with('error', 'Hanya Admin Utama yang berhak membuka kembali kunci kas harian.');
        }

        $closure->update([
            'is_locked' => false,
            'unlocked_by' => $user->name,
            'unlocked_at' => now(),
        ]);

        ActivityLog::record(
            'kas_harian',
            'Buka Kunci Kas',
            "Kunci kas harian tanggal {$closure->closure_date->toDateString()} dibuka kembali oleh Admin {$user->name}",
            $closure->closure_date->toDateString()
        );

        return redirect()
            ->route('admin.daily-cash.index', ['date' => $closure->closure_date->toDateString()])
            ->with('success', "Kunci kas tanggal {$closure->closure_date->toDateString()} telah dibuka oleh Admin. Transaksi dapat disesuaikan kembali.");
    }

    /**
     * Memperbarui nominal uang fisik atau catatan tutup kas.
     */
    public function updateClosure(Request $request, DailyCashClosure $closure): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->canModifyData()) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk mengubah data tutup kas.');
        }

        if ($request->filled('counted_amount')) {
            $cleaned = (int) preg_replace('/[^\d]/', '', (string) $request->input('counted_amount'));
            $request->merge(['counted_amount' => $cleaned]);
        }

        $request->validate([
            'counted_amount' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'counted_amount.required' => 'Nominal uang fisik yang dihitung wajib diisi.',
            'counted_amount.min' => 'Nominal uang fisik tidak boleh negatif.',
        ]);

        $dateStr = $closure->closure_date->toDateString();
        $countedAmount = (int) $request->input('counted_amount');

        // Hitung ulang uang seharusnya secara akurat dari data real-time
        $calc = DailyCashClosure::calculateExpectedForDate($dateStr);
        $expectedAmount = $calc['expected_amount'];
        $diff = $countedAmount - $expectedAmount;

        $status = match (true) {
            $diff === 0 => 'pas',
            $diff > 0 => 'lebih',
            default => 'kurang',
        };

        $closure->update([
            'expected_amount' => $expectedAmount,
            'counted_amount' => $countedAmount,
            'difference_amount' => $diff,
            'status' => $status,
            'sales_cash' => $calc['sales_cash'],
            'other_income_cash' => $calc['other_income_cash'],
            'debt_payment_cash' => $calc['debt_payment_cash'],
            'expense_cash' => $calc['expense_cash'],
            'notes' => $request->input('notes'),
        ]);

        $diffFormatted = number_format(abs($diff), 0, ',', '.');
        $statusMsg = match ($status) {
            'pas' => 'Uang fisik pas',
            'lebih' => "Uang fisik LEBIH (+Rp {$diffFormatted})",
            'kurang' => "Uang fisik KURANG (-Rp {$diffFormatted})",
        };

        ActivityLog::record(
            'kas_harian',
            'Edit Tutup Kas',
            "Tutup kas tanggal {$dateStr} diperbarui oleh {$user->name}. Total dihitung: Rp ".number_format($countedAmount, 0, ',', '.')." ({$statusMsg})",
            $dateStr
        );

        return redirect()
            ->route('admin.daily-cash.index', ['date' => $dateStr])
            ->with('success', "Tutup kas tanggal {$closure->closure_date->format('d/m/Y')} berhasil diperbarui!");
    }

    /**
     * Menghapus rekaman tutup kas fisik (mengembalikan status ke belum ditutup).
     */
    public function destroyClosure(DailyCashClosure $closure): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->canModifyData()) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk menghapus data tutup kas.');
        }

        $dateStr = $closure->closure_date->toDateString();
        $formattedDate = $closure->closure_date->format('d/m/Y');

        $closure->delete();

        ActivityLog::record(
            'kas_harian',
            'Hapus Tutup Kas',
            "Rekaman tutup kas tanggal {$dateStr} dihapus oleh {$user->name}",
            $dateStr
        );

        return redirect()
            ->route('admin.daily-cash.index', ['date' => $dateStr])
            ->with('success', "Rekaman tutup kas tanggal {$formattedDate} berhasil dihapus. Status kas kembali belum ditutup.");
    }

    /**
     * Menerima pembayaran / pelunasan piutang langsung dari halaman Kas Harian.
     * Uang masuk otomatis tercatat di tanggal pembayaran (paid_at), misal utang tgl 1 dibayar tgl 2 => masuk laci tgl 2.
     */
    public function receiveReceivable(Request $request): RedirectResponse
    {
        if ($request->filled('amount')) {
            $cleaned = (int) preg_replace('/[^\d]/', '', (string) $request->input('amount'));
            $request->merge(['amount' => $cleaned]);
        }

        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:tunai,transfer,qris'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $order = Order::findOrFail((int) $data['order_id']);
        $remaining = max(0, (int) $order->total - (int) ($order->paid_amount ?? 0));
        if ($remaining <= 0) {
            return back()->with('error', "Pesanan {$order->order_number} sudah lunas sebelumnya.");
        }

        $payAmount = min((int) $data['amount'], $remaining);
        $newPaid = (int) ($order->paid_amount ?? 0) + $payAmount;
        $isLunas = $newPaid >= (int) $order->total;
        $paymentDateStr = Carbon::parse($data['payment_date'])->toDateString();
        $paidAtCarbon = Carbon::parse($paymentDateStr)->setTimeFrom(now());
        $operatorName = Auth::user()?->name ?? 'Kasir';

        $updatePayload = [
            'paid_amount' => $newPaid,
            'payment_status' => $isLunas ? 'lunas' : 'sebagian',
            'paid_at' => $paidAtCarbon,
        ];

        // Jika dibayar via transfer/qris, tandai agar tidak ikut masuk uang tunai laci
        if (in_array($data['payment_method'], ['transfer', 'qris'], true)) {
            $updatePayload['payment_method'] = $data['payment_method'];
        }

        $noteLine = 'Bayar piutang Rp '.number_format($payAmount, 0, ',', '.').' ('.strtoupper($data['payment_method']).') tgl '.$paidAtCarbon->format('d/m/Y')." oleh {$operatorName}";
        if (filled($data['notes'] ?? null)) {
            $noteLine .= ' — '.trim((string) $data['notes']);
        }
        $updatePayload['payment_notes'] = trim(($order->payment_notes ? $order->payment_notes.' | ' : '').$noteLine);

        $order->update($updatePayload);

        ActivityLog::record(
            'kas_harian',
            'Terima Pembayaran Piutang',
            "Menerima pembayaran piutang {$order->order_number} a.n. {$order->customer_name} sebesar Rp ".number_format($payAmount, 0, ',', '.').' pada '.$paidAtCarbon->format('d/m/Y')." ({$data['payment_method']}).",
            $order->order_number
        );

        return redirect()
            ->route('admin.daily-cash.index', ['date' => $paymentDateStr])
            ->with('success', "Pembayaran piutang {$order->customer_name} sebesar Rp ".number_format($payAmount, 0, ',', '.').' berhasil dicatat masuk pada tanggal '.$paidAtCarbon->format('d/m/Y').'!');
    }
}
