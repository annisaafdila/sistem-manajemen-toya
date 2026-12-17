<?php

use App\Models\Customer;
use App\Models\InventoryItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('customers') && Schema::hasTable('orders') && Schema::hasColumn('customers', 'customer_code')) {
            $maxCu = 10065;

            foreach (DB::table('customers')->where('customer_code', 'like', 'CU-%')->pluck('customer_code') as $code) {
                if (preg_match('/^CU-(\d+)$/i', trim((string) $code), $m)) {
                    $maxCu = max($maxCu, (int) $m[1]);
                }
            }

            foreach (DB::table('orders')->where('customer_name', 'like', 'CU-%')->distinct()->pluck('customer_name') as $nameCode) {
                if (preg_match('/^CU-(\d+)$/i', trim((string) $nameCode), $m)) {
                    $maxCu = max($maxCu, (int) $m[1]);
                }
            }

            $unlinkedCuOrders = DB::table('orders')
                ->whereNull('customer_id')
                ->where('customer_name', 'like', 'CU-%')
                ->get(['id', 'customer_name', 'customer_phone', 'service_area', 'address', 'total', 'status', 'created_at', 'updated_at']);

            $grouped = [];
            foreach ($unlinkedCuOrders as $row) {
                $trimmed = Str::upper(trim((string) $row->customer_name));
                if (! preg_match('/^CU-(\d+)$/', $trimmed, $m)) {
                    continue;
                }
                $maxCu = max($maxCu, (int) $m[1]);
                $grouped[$trimmed][] = $row;
            }

            ksort($grouped);

            foreach ($grouped as $cuCode => $rows) {
                $existingCustomer = DB::table('customers')->where('customer_code', $cuCode)->first();
                $realPhone = null;
                $serviceArea = null;
                $address = null;
                $earliestAt = null;
                $latestAt = null;
                $activeCount = 0;
                $activeSpent = 0;
                $orderIds = [];

                foreach ($rows as $row) {
                    $orderIds[] = $row->id;
                    $phone = trim((string) $row->customer_phone);
                    if ($realPhone === null && Customer::isRealPhone($phone)) {
                        $realPhone = $phone;
                    }
                    if ($serviceArea === null && ! empty($row->service_area) && $row->service_area !== 'x') {
                        $serviceArea = (string) $row->service_area;
                    }
                    if ($address === null && ! empty($row->address) && $row->address !== 'x' && $row->address !== 'Diantar ke alamat pelanggan') {
                        $address = (string) $row->address;
                    }
                    if ($row->status !== 'dibatalkan') {
                        $activeCount++;
                        $activeSpent += (int) $row->total;
                    }
                    if (! empty($row->created_at)) {
                        if ($earliestAt === null || $row->created_at < $earliestAt) {
                            $earliestAt = $row->created_at;
                        }
                        if ($latestAt === null || $row->created_at > $latestAt) {
                            $latestAt = $row->created_at;
                        }
                    }
                }

                if ($existingCustomer) {
                    $customerId = (int) $existingCustomer->id;
                    DB::table('customers')->where('id', $customerId)->update([
                        'total_orders' => (int) $existingCustomer->total_orders + $activeCount,
                        'total_spent' => (int) $existingCustomer->total_spent + $activeSpent,
                        'updated_at' => now(),
                    ]);
                } else {
                    $phoneToUse = $realPhone ?: Customer::makePlaceholderPhone($cuCode);
                    if (DB::table('customers')->where('phone', $phoneToUse)->exists()) {
                        $existingByPhone = DB::table('customers')->where('phone', $phoneToUse)->first();
                        if ($existingByPhone && $realPhone !== null) {
                            $customerId = (int) $existingByPhone->id;
                            DB::table('orders')->whereIn('id', $orderIds)->update(['customer_id' => $customerId]);

                            continue;
                        }
                        $phoneToUse = 'WALKIN-'.substr($cuCode.'-'.Str::upper(Str::random(4)), 0, 17);
                    }

                    $now = now();
                    $customerId = (int) DB::table('customers')->insertGetId([
                        'customer_code' => $cuCode,
                        'name' => $cuCode,
                        'phone' => $phoneToUse,
                        'service_area' => $serviceArea,
                        'address' => $address,
                        'total_orders' => $activeCount,
                        'total_spent' => $activeSpent,
                        'created_at' => $earliestAt ?? $now,
                        'updated_at' => $latestAt ?? $now,
                    ]);
                }

                DB::table('orders')->whereIn('id', $orderIds)->update(['customer_id' => $customerId]);
            }

            $customersToRenumber = DB::table('customers')
                ->orderBy('id')
                ->get(['id', 'customer_code']);

            foreach ($customersToRenumber as $cust) {
                $curCode = trim((string) ($cust->customer_code ?? ''));
                if ($curCode === '' || preg_match('/^PLG-\d+$/i', $curCode)) {
                    $maxCu++;
                    $nextCode = 'CU-'.str_pad((string) $maxCu, 5, '0', STR_PAD_LEFT);
                    while (DB::table('customers')->where('customer_code', $nextCode)->exists()) {
                        $maxCu++;
                        $nextCode = 'CU-'.str_pad((string) $maxCu, 5, '0', STR_PAD_LEFT);
                    }
                    DB::table('customers')->where('id', $cust->id)->update(['customer_code' => $nextCode]);
                }
            }
        }

        if (Schema::hasTable('order_items')) {
            $catalog = Schema::hasTable('inventory_items')
                ? DB::table('inventory_items')->orderBy('sort_order')->get(['code', 'name', 'selling_price'])
                : collect();

            if ($catalog->isEmpty()) {
                $catalog = collect(InventoryItem::defaultItems())->map(fn (array $row): object => (object) $row);
            }

            $refillByPrice = [];
            $packageByPrice = [];
            foreach ($catalog as $item) {
                $code = Str::upper(trim((string) $item->code));
                $price = (int) $item->selling_price;
                if (Str::startsWith($code, 'TY-1') && ! isset($refillByPrice[$price])) {
                    $refillByPrice[$price] = ['code' => $code, 'name' => (string) $item->name];
                } elseif (Str::startsWith($code, 'TY-2') && ! isset($packageByPrice[$price])) {
                    $packageByPrice[$price] = ['code' => $code, 'name' => (string) $item->name];
                }
            }

            foreach ($refillByPrice as $price => $meta) {
                DB::table('order_items')
                    ->where('product_code', 'isi_ulang')
                    ->where('unit_price', $price)
                    ->update([
                        'product_code' => $meta['code'],
                        'product_name' => $meta['name'],
                    ]);
            }

            foreach ($packageByPrice as $price => $meta) {
                DB::table('order_items')
                    ->where('product_code', 'galon_baru')
                    ->where('unit_price', $price)
                    ->update([
                        'product_code' => $meta['code'],
                        'product_name' => $meta['name'],
                    ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
