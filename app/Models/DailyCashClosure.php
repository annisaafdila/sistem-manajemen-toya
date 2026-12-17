<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class DailyCashClosure extends Model
{
    protected $fillable = [
        'closure_date',
        'expected_amount',
        'counted_amount',
        'difference_amount',
        'status',
        'sales_cash',
        'other_income_cash',
        'debt_payment_cash',
        'expense_cash',
        'breakdown',
        'notes',
        'closed_by',
        'closed_by_user_id',
        'closed_at',
        'is_locked',
        'unlocked_by',
        'unlocked_at',
    ];

    protected function casts(): array
    {
        return [
            'closure_date' => 'date',
            'expected_amount' => 'integer',
            'counted_amount' => 'integer',
            'difference_amount' => 'integer',
            'sales_cash' => 'integer',
            'other_income_cash' => 'integer',
            'debt_payment_cash' => 'integer',
            'expense_cash' => 'integer',
            'breakdown' => 'array',
            'closed_at' => 'datetime',
            'is_locked' => 'boolean',
            'unlocked_at' => 'datetime',
        ];
    }

    /**
     * Hitung total uang tunai yang seharusnya ada pada tanggal tertentu (berbasis kas / cash-basis):
     * - Uang Seharusnya di Laci = (Penjualan Tunai/COD hari itu + Penerimaan Piutang dibayar hari itu + Pemasukan Lain Tunai) - Pengeluaran Tunai
     * - Misal pelanggan berutang tgl 1 lalu membayar tgl 2 => tgl 1 tercatat sebagai Tambah Piutang (belum masuk laci), tgl 2 masuk ke Penerimaan Piutang (menambah uang laci tgl 2).
     */
    public static function calculateExpectedForDate(string|Carbon $date): array
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : Carbon::parse($date)->toDateString();

        // 1. Penjualan Tunai Galon (Cash / Tunai / COD) yang dibuat & lunas di tanggal tersebut
        $salesCash = (int) Order::whereDate('created_at', $dateStr)
            ->where('status', '!=', 'dibatalkan')
            ->whereIn('payment_method', ['tunai', 'cash', 'cod'])
            ->where('payment_status', 'lunas')
            ->sum('total');

        // 2. Pemasukan Lain Tunai
        $otherIncomeCash = (int) Income::whereDate('income_date', $dateStr)
            ->where(function ($q) {
                $q->whereNull('payment_method')
                    ->orWhere('payment_method', 'tunai')
                    ->orWhere('payment_method', 'cash');
            })
            ->sum('amount');

        // 3. Penerimaan Pembayaran / Pelunasan Piutang Tunai pada tanggal tsb (utang tgl sebelumnya yg dibayar tgl ini)
        $debtPaymentOrders = self::debtPaymentOrdersQuery($dateStr)->get();
        $debtPaymentCash = (int) $debtPaymentOrders->sum(function (Order $order): int {
            if ($order->payment_status === 'sebagian') {
                return max(0, (int) ($order->paid_amount ?? 0));
            }

            return max(0, (int) ($order->paid_amount ?: $order->total));
        });

        // 4. Tambah Piutang Hari Ini (pesanan dibuat di tanggal tsb yang belum lunas; TIDAK menambah laci tunai hari ini)
        $newReceivableOrders = self::newReceivableOrdersQuery($dateStr)->get();
        $newReceivables = (int) $newReceivableOrders->sum(function (Order $order): int {
            return max(0, (int) $order->total - (int) ($order->paid_amount ?? 0));
        });

        // 5. Pengeluaran Tunai
        $expenseCash = (int) Expense::whereDate('expense_date', $dateStr)
            ->where(function ($q) {
                $q->whereNull('payment_method')
                    ->orWhere('payment_method', 'tunai')
                    ->orWhere('payment_method', 'cash');
            })
            ->sum('amount');

        $expectedAmount = ($salesCash + $otherIncomeCash + $debtPaymentCash) - $expenseCash;

        return [
            'sales_cash' => $salesCash,
            'other_income_cash' => $otherIncomeCash,
            'debt_payment_cash' => $debtPaymentCash,
            'debt_payment_count' => $debtPaymentOrders->count(),
            'new_receivables' => $newReceivables,
            'new_receivables_count' => $newReceivableOrders->count(),
            'expense_cash' => $expenseCash,
            'expected_amount' => $expectedAmount,
        ];
    }

    /**
     * Query pesanan piutang dari hari sebelumnya yang dibayar/dilunasi secara tunai pada tanggal $dateStr.
     */
    public static function debtPaymentOrdersQuery(string $dateStr)
    {
        return Order::query()
            ->where('status', '!=', 'dibatalkan')
            ->whereNotIn('payment_method', ['transfer', 'qris'])
            ->whereIn('payment_status', ['lunas', 'sebagian'])
            ->whereDate('created_at', '!=', $dateStr)
            ->where(function ($q) use ($dateStr): void {
                $q->whereDate('paid_at', $dateStr)
                    ->orWhere(function ($q2) use ($dateStr): void {
                        $q2->whereNull('paid_at')
                            ->whereDate('updated_at', $dateStr);
                    });
            });
    }

    /**
     * Query pesanan yang dibuat pada tanggal $dateStr namun belum lunas (Tambah Piutang Hari Ini).
     */
    public static function newReceivableOrdersQuery(string $dateStr)
    {
        return Order::query()
            ->where('status', '!=', 'dibatalkan')
            ->whereDate('created_at', $dateStr)
            ->where('payment_status', '!=', 'lunas')
            ->where('total', '>', 0);
    }

    /**
     * Cek apakah kas harian untuk tanggal tertentu sudah ditutup dan terkunci.
     */
    public static function isDateClosedAndLocked(string|Carbon $date): bool
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : Carbon::parse($date)->toDateString();

        return self::where('closure_date', $dateStr)
            ->where('is_locked', true)
            ->exists();
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'pas' => 'badge-lunas',
            'lebih' => 'badge-dikonfirmasi',
            'kurang' => 'badge-belum',
            default => 'badge-baru',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pas' => 'Pas (Cocok)',
            'lebih' => 'Lebih (+Rp '.number_format(abs($this->difference_amount), 0, ',', '.').')',
            'kurang' => 'Kurang (-Rp '.number_format(abs($this->difference_amount), 0, ',', '.').')',
            default => ucfirst($this->status),
        };
    }
}
