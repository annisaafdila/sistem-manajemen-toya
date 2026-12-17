<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Agent;
use App\Models\AgentRegistration;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\Order;
use App\Support\AdminBootstrap;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminAgentController extends Controller
{
    /**
     * Menampilkan daftar Agen (pengecer) dengan harga khusus per galon.
     */
    public function index(Request $request): View
    {
        AdminBootstrap::ensureCatalogAndSettings();

        // 1. Data Agen Pengecer
        $agents = Agent::where('is_active', true)->orderBy('id')->get();

        // Hubungkan dengan pesanan berstatus piutang yang belum lunas
        $unpaidOrders = Schema::hasTable('orders')
            ? Order::query()
                ->where('status', '!=', 'dibatalkan')
                ->where(function ($q): void {
                    $q->whereIn('payment_status', ['belum_dibayar', 'sebagian'])
                        ->orWhere(function ($sub): void {
                            $sub->where('payment_method', 'piutang')
                                ->where('payment_status', '!=', 'lunas');
                        });
                })
                ->get(['id', 'customer_id', 'customer_name', 'customer_phone', 'total', 'paid_amount', 'payment_status', 'status'])
            : collect();

        foreach ($agents as $agent) {
            $cleanAgentPhone = Order::normalizePhone($agent->phone);
            $cleanAgentName = strtolower(trim((string) $agent->name));

            $orderDebt = (int) $unpaidOrders->filter(function (Order $o) use ($cleanAgentPhone, $cleanAgentName): bool {
                $orderPhone = Order::normalizePhone($o->customer_phone);
                $orderName = strtolower(trim((string) $o->customer_name));

                $phoneMatch = $cleanAgentPhone !== '' && $orderPhone === $cleanAgentPhone;
                $nameMatch = $cleanAgentName !== '' && ($orderName === $cleanAgentName || str_contains($orderName, $cleanAgentName));

                return $phoneMatch || $nameMatch;
            })->sum(fn (Order $o) => $o->remainingReceivable());

            $agent->calculated_debt = (int) $agent->debt + $orderDebt;
        }

        // KPI Ringkasan
        $stats = [
            'total_agents' => $agents->count(),
            'total_gallons' => (int) $agents->sum('monthly_gallons'),
            'total_loaned_gallons' => (int) $agents->sum('loaned_gallons'),
            'total_debt' => (int) $agents->sum(fn (Agent $a) => $a->calculated_debt ?? $a->debt),
        ];

        // 2. Data Pendaftaran Calon Agen Online (jika ada yang mendaftar online)
        $registrations = Schema::hasTable('agent_registrations')
            ? AgentRegistration::latest('id')->get()
            : collect();

        $pendingRegistrationsCount = $registrations->where('status', 'menunggu_verifikasi')->count();

        // Parameter Tab Aktif: 'agen' (Daftar Agen), 'pelanggan' (Pelanggan Agen), 'pesanan' (Pesanan Agen)
        $activeTab = (string) $request->query('tab', 'agen');
        if (! in_array($activeTab, ['agen', 'pelanggan', 'pesanan'], true)) {
            $activeTab = 'agen';
        }

        // Kumpulkan identifier unik agen untuk filter relasi
        $agentPhones = $agents->map(fn (Agent $a) => Order::normalizePhone($a->phone))->filter()->unique()->values()->all();
        $agentNames = $agents->map(fn (Agent $a) => strtolower(trim((string) $a->name)))->filter()->unique()->values()->all();

        // 3. Data Pelanggan Agen (tampil kosong jika belum ada agen aktif)
        $agentCustomersQuery = Customer::query();
        if ($agents->isEmpty()) {
            $agentCustomersQuery->whereRaw('1 = 0');
        } else {
            $agentCustomersQuery
                ->where(function ($q) use ($agentPhones, $agentNames): void {
                    $q->where('special_notes', 'like', '%agen%')
                        ->orWhere('name', 'like', '%agen%');

                    if (! empty($agentPhones)) {
                        $q->orWhereIn('phone', $agentPhones);
                    }

                    foreach ($agentNames as $aName) {
                        $q->orWhereRaw('LOWER(name) = ?', [$aName]);
                    }
                })
                ->orderByDesc('total_orders')
                ->orderBy('name');
        }

        if ($request->filled('q_customer')) {
            $qc = trim((string) $request->query('q_customer'));
            $agentCustomersQuery->where(function ($q) use ($qc): void {
                $q->where('name', 'like', "%{$qc}%")
                    ->orWhere('phone', 'like', "%{$qc}%")
                    ->orWhere('customer_code', 'like', "%{$qc}%");
            });
        }

        $agentCustomers = $agentCustomersQuery->paginate(20, ['*'], 'customers_page');

        // 4. Data Pesanan Agen (tampil kosong jika belum ada agen aktif)
        $agentOrdersQuery = Order::query();
        if ($agents->isEmpty()) {
            $agentOrdersQuery->whereRaw('1 = 0');
        } else {
            $agentCustomerIds = Customer::query()
                ->where(function ($q) use ($agentPhones, $agentNames): void {
                    $q->where('special_notes', 'like', '%agen%')
                        ->orWhere('name', 'like', '%agen%');
                    if (! empty($agentPhones)) {
                        $q->orWhereIn('phone', $agentPhones);
                    }
                    foreach ($agentNames as $aName) {
                        $q->orWhereRaw('LOWER(name) = ?', [$aName]);
                    }
                })
                ->pluck('id')
                ->all();

            $agentOrdersQuery
                ->where(function ($q) use ($agentCustomerIds, $agentPhones, $agentNames): void {
                    if (! empty($agentCustomerIds)) {
                        $q->whereIn('customer_id', $agentCustomerIds);
                    }
                    if (! empty($agentPhones)) {
                        $q->orWhereIn('customer_phone', $agentPhones);
                    }
                    $q->orWhere('customer_name', 'like', '%agen%')
                        ->orWhere('notes', 'like', '%agen%');

                    foreach ($agentNames as $aName) {
                        $q->orWhereRaw('LOWER(customer_name) = ?', [$aName]);
                    }
                })
                ->orderByDesc('created_at')
                ->orderByDesc('id');
        }

        if ($request->filled('q_order')) {
            $qo = trim((string) $request->query('q_order'));
            $agentOrdersQuery->where(function ($q) use ($qo): void {
                $q->where('order_number', 'like', "%{$qo}%")
                    ->orWhere('customer_name', 'like', "%{$qo}%")
                    ->orWhere('customer_phone', 'like', "%{$qo}%");
            });
        }

        if ($request->filled('order_status')) {
            $agentOrdersQuery->where('status', (string) $request->query('order_status'));
        }

        $agentOrders = $agentOrdersQuery->paginate(20, ['*'], 'orders_page');

        $agentOrderStats = [
            'total_orders' => (clone $agentOrdersQuery)->count(),
            'total_sales' => (int) (clone $agentOrdersQuery)->where('status', '!=', 'dibatalkan')->sum('total'),
            'total_gallons' => (int) (clone $agentOrdersQuery)->where('status', '!=', 'dibatalkan')->sum('quantity'),
        ];

        return view('admin.agents.index', [
            'agents' => $agents,
            'stats' => $stats,
            'registrations' => $registrations,
            'pendingRegistrationsCount' => $pendingRegistrationsCount,
            'activeTab' => $activeTab,
            'agentCustomers' => $agentCustomers,
            'agentOrders' => $agentOrders,
            'agentOrderStats' => $agentOrderStats,
            'couriers' => Schema::hasTable('couriers') ? Courier::where('is_active', true)->get() : collect(),
        ]);
    }

    /**
     * Tambah agen baru secara manual.
     */
    public function store(Request $request): RedirectResponse
    {
        if (Auth::user() && method_exists(Auth::user(), 'canManageAgents') && ! Auth::user()->canManageAgents()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk menambah data agen.');
        }

        foreach (['special_price', 'debt', 'monthly_gallons', 'loaned_gallons'] as $numField) {
            if ($request->has($numField)) {
                $cleaned = (int) preg_replace('/[^\d]/', '', (string) $request->input($numField));
                $request->merge([$numField => $cleaned]);
            }
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:25'],
            'service_area' => ['nullable', 'string', 'max:100'],
            'special_price' => ['required', 'integer', 'min:0', 'max:1000000'],
            'monthly_gallons' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'loaned_gallons' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'debt' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $agent = Agent::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'service_area' => trim((string) ($data['service_area'] ?? '')),
            'special_price' => (int) $data['special_price'],
            'monthly_gallons' => (int) ($data['monthly_gallons'] ?? 0),
            'loaned_gallons' => (int) ($data['loaned_gallons'] ?? 0),
            'debt' => (int) ($data['debt'] ?? 0),
            'address' => $data['address'] ?? null,
            'notes' => $data['notes'] ?? null,
            'is_active' => true,
        ]);

        // Otomatis sinkronkan sebagai data pelanggan (Customer) agar mudah dicari di kasir
        // Sesuai Aturan Bisnis 7: Menambah agen dengan nama yang sudah ada menandai pelanggan tersebut sebagai agen, bukan membuat baru.
        if (Schema::hasTable('customers')) {
            $normalizedAgentPhone = Order::normalizePhone($agent->phone) ?: $agent->phone;
            $customer = Customer::whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($agent->name))])
                ->orWhere('phone', $agent->phone)
                ->orWhere('phone', $normalizedAgentPhone)
                ->first();

            if (! $customer) {
                $customer = new Customer(['phone' => $normalizedAgentPhone]);
            } elseif (! $customer->hasRealPhone() && $normalizedAgentPhone !== '') {
                $customer->phone = $normalizedAgentPhone;
            }

            $customer->name = $agent->name;
            if (empty($customer->service_area) && ! empty($agent->service_area)) {
                $customer->service_area = $agent->service_area;
            }
            if (empty($customer->address) && ! empty($agent->address)) {
                $customer->address = $agent->address;
            }
            if (! str_contains(strtolower((string) $customer->special_notes), 'agen')) {
                $customer->special_notes = trim(($customer->special_notes ? $customer->special_notes.' | ' : '').'Agen (Harga khusus Rp '.number_format($agent->special_price, 0, ',', '.').')');
            }
            $customer->save();
        }

        $adminName = Auth::user()?->name ?? 'Admin';
        ActivityLog::record(
            'agen',
            'Tambah Agen',
            "Menambahkan agen {$agent->name} dengan harga khusus Rp ".number_format($agent->special_price, 0, ',', '.')." oleh {$adminName}."
        );

        return redirect()->route('admin.agents.index')->with('success', "Agen {$agent->name} berhasil ditambahkan.");
    }

    /**
     * Ubah data agen.
     */
    public function update(Request $request, Agent $agent): RedirectResponse
    {
        if (Auth::user() && method_exists(Auth::user(), 'canManageAgents') && ! Auth::user()->canManageAgents()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk mengubah data agen.');
        }

        foreach (['special_price', 'debt', 'monthly_gallons', 'loaned_gallons'] as $numField) {
            if ($request->has($numField)) {
                $cleaned = (int) preg_replace('/[^\d]/', '', (string) $request->input($numField));
                $request->merge([$numField => $cleaned]);
            }
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:25'],
            'service_area' => ['nullable', 'string', 'max:100'],
            'special_price' => ['required', 'integer', 'min:0', 'max:1000000'],
            'monthly_gallons' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'loaned_gallons' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'debt' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $agent->update([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'service_area' => $data['service_area'] ?? $agent->service_area,
            'special_price' => (int) $data['special_price'],
            'monthly_gallons' => (int) ($data['monthly_gallons'] ?? $agent->monthly_gallons),
            'loaned_gallons' => (int) ($data['loaned_gallons'] ?? $agent->loaned_gallons),
            'debt' => (int) ($data['debt'] ?? $agent->debt),
            'address' => $data['address'] ?? $agent->address,
            'notes' => $data['notes'] ?? $agent->notes,
        ]);

        $adminName = Auth::user()?->name ?? 'Admin';
        ActivityLog::record(
            'agen',
            'Ubah Agen',
            "Memperbarui data agen {$agent->name} oleh {$adminName}."
        );

        return redirect()->route('admin.agents.index')->with('success', "Data agen {$agent->name} berhasil diperbarui.");
    }

    /**
     * Hapus agen.
     */
    public function destroy(Agent $agent): RedirectResponse
    {
        if (Auth::user() && method_exists(Auth::user(), 'canManageAgents') && ! Auth::user()->canManageAgents()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk menghapus data agen.');
        }

        $name = $agent->name;
        $agent->delete();

        $adminName = Auth::user()?->name ?? 'Admin';
        ActivityLog::record(
            'agen',
            'Hapus Agen',
            "Menghapus agen {$name} oleh {$adminName}."
        );

        return redirect()->route('admin.agents.index')->with('success', 'Data agen berhasil dihapus.');
    }

    /**
     * Menyimpan input pesanan khusus mitra agen.
     */
    public function storeOrder(Request $request): RedirectResponse
    {
        if (Auth::user() && method_exists(Auth::user(), 'canManageAgents') && ! Auth::user()->canManageAgents()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk menambah pesanan agen.');
        }

        $validated = $request->validate([
            'agent_id' => ['required', 'exists:agents,id'],
            'qty_isi_ulang' => ['required', 'integer', 'min:0'],
            'qty_galon_baru' => ['nullable', 'integer', 'min:0'],
            'unit_price' => ['required', 'integer', 'min:1'],
            'delivery_method' => ['required', Rule::in(['diantar', 'ambil_sendiri'])],
            'courier_name' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['required', Rule::in(['cod', 'tunai', 'transfer', 'qris', 'piutang'])],
            'payment_status' => ['required', Rule::in(['lunas', 'belum_dibayar', 'sebagian'])],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['diproses', 'dikirim', 'selesai'])],
            'order_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $agent = Agent::findOrFail((int) $validated['agent_id']);
        $qtyIsi = (int) $validated['qty_isi_ulang'];
        $qtyBaru = (int) ($validated['qty_galon_baru'] ?? 0);
        $totalQty = $qtyIsi + $qtyBaru;

        if ($totalQty <= 0) {
            return back()->withErrors(['qty_isi_ulang' => 'Jumlah galon yang dipesan minimal 1.'])->withInput();
        }

        $unitPrice = (int) $validated['unit_price'];
        $priceGalonBaru = 45000;
        $total = ($qtyIsi * $unitPrice) + ($qtyBaru * $priceGalonBaru);

        $payStatus = (string) $validated['payment_status'];
        $paidAmount = 0;
        if ($payStatus === 'lunas') {
            $paidAmount = $total;
        } elseif ($payStatus === 'sebagian') {
            $paidAmount = min($total, max(0, (int) ($validated['paid_amount'] ?? 0)));
        }

        // Cari atau buat profil Customer untuk agen ini
        $normalizedAgentPhone = Order::normalizePhone($agent->phone) ?: $agent->phone;
        $customer = Customer::whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($agent->name))])
            ->orWhere('phone', $agent->phone)
            ->orWhere('phone', $normalizedAgentPhone)
            ->first();

        if (! $customer) {
            $customer = new Customer;
            $customer->phone = $normalizedAgentPhone;
            $customer->name = $agent->name;
            $customer->service_area = $agent->service_area ?: null;
            $customer->address = $agent->address ?: '-';
            $customer->special_notes = 'Mitra Agen TOYA';
        } else {
            if (! str_contains(strtolower((string) $customer->special_notes), 'agen')) {
                $customer->special_notes = trim(($customer->special_notes ? $customer->special_notes.' | ' : '').'Mitra Agen TOYA');
            }
        }
        $customer->total_orders = (int) $customer->total_orders + 1;
        $customer->total_spent = (int) $customer->total_spent + $total;
        $customer->save();

        $orderDate = ! empty($validated['order_date']) ? Carbon::parse($validated['order_date']) : now();
        $adminName = Auth::user()?->name ?? 'Admin';
        $orderNumber = 'TY-'.$orderDate->format('Ymd').'-'.Str::upper(Str::random(6));

        $order = new Order;
        $order->order_number = $orderNumber;
        $order->customer_id = $customer->id;
        $order->customer_name = $agent->name;
        $order->customer_phone = $agent->phone;
        $order->service_area = $agent->service_area ?: ($customer->service_area ?: 'Dusun 1');
        $order->address = $agent->address ?: ($customer->address ?: '-');
        $order->notes = trim('Pesanan Agen: '.($validated['notes'] ?? ''));
        $order->product_type = ($qtyIsi > 0 && $qtyBaru > 0) ? 'isi_ulang' : ($qtyBaru > 0 ? 'galon_baru' : 'isi_ulang');
        $order->qty_isi_ulang = $qtyIsi;
        $order->qty_galon_baru = $qtyBaru;
        $order->quantity = $totalQty;
        $order->unit_price = $unitPrice;
        $order->shipping_cost = 0;
        $order->total = $total;
        $order->delivery_method = $validated['delivery_method'];
        $order->delivery_date = $orderDate->toDateString();
        $order->courier_name = $validated['delivery_method'] === 'diantar' ? ($validated['courier_name'] ?? 'Belum ditentukan') : 'Ambil Sendiri';
        $order->cashier_name = $adminName;
        $order->payment_method = $validated['payment_method'];
        $order->status = $validated['status'];
        $order->is_manual = true;
        $order->order_source = 'langsung';
        $order->payment_status = $payStatus;
        $order->paid_amount = $paidAmount;
        if ($paidAmount > 0) {
            $order->paid_at = now();
        }
        $order->created_at = $orderDate;
        $order->updated_at = now();
        $order->save();

        // Tambah item detail order_items
        if ($qtyIsi > 0) {
            $order->items()->create([
                'product_code' => 'TY-101',
                'product_name' => 'Air Galon Isi Ulang (Harga Agen)',
                'quantity' => $qtyIsi,
                'unit_price' => $unitPrice,
                'subtotal' => $qtyIsi * $unitPrice,
            ]);
        }
        if ($qtyBaru > 0) {
            $order->items()->create([
                'product_code' => 'TY-201',
                'product_name' => 'Galon Baru + Air',
                'quantity' => $qtyBaru,
                'unit_price' => $priceGalonBaru,
                'subtotal' => $qtyBaru * $priceGalonBaru,
            ]);
        }

        // Update akumulasi bulanan agen
        $agent->increment('monthly_gallons', $totalQty);
        if ($payStatus !== 'lunas') {
            $sisaHutang = max(0, $total - $paidAmount);
            $agent->increment('debt', $sisaHutang);
        }

        ActivityLog::record(
            'agen',
            'Input Pesanan Agen',
            "Membuat pesanan agen {$order->order_number} a.n. {$agent->name} sebanyak {$totalQty} galon (Rp ".number_format($total, 0, ',', '.').") oleh {$adminName}.",
            $order->order_number
        );

        return redirect()->route('admin.agents.index', ['tab' => 'pesanan'])->with('success', "Pesanan agen {$agent->name} ({$order->order_number}) berhasil dibuat!");
    }

    /**
     * Memperbarui status verifikasi pendaftar Agen TOYA online (Setujui / Tolak / Menunggu).
     */
    public function updateStatus(Request $request, AgentRegistration $agent): RedirectResponse
    {
        if (Auth::user() && method_exists(Auth::user(), 'canManageAgents') && ! Auth::user()->canManageAgents()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk memproses permohonan agen.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(AgentRegistration::STATUSES))],
            'admin_notes' => ['nullable', 'string', 'max:255'],
            'special_price' => ['nullable', 'integer', 'min:0'],
        ]);

        $adminName = Auth::user()?->name ?? 'Admin';
        $agent->update([
            'status' => $data['status'],
            'admin_notes' => filled($data['admin_notes'] ?? null) ? trim((string) $data['admin_notes']) : $agent->admin_notes,
            'reviewed_by' => $adminName,
            'reviewed_at' => now(),
        ]);

        if ($data['status'] === 'disetujui') {
            // Tambahkan ke tabel Agen jika belum ada
            $existing = Agent::where('phone', $agent->phone)->first();
            if (! $existing) {
                Agent::create([
                    'name' => $agent->business_name,
                    'phone' => $agent->phone,
                    'service_area' => $agent->service_area ?: 'Dusun 1',
                    'special_price' => (int) ($data['special_price'] ?? 6000),
                    'monthly_gallons' => 0,
                    'debt' => 0,
                    'address' => $agent->address,
                    'notes' => "Pendaftar: {$agent->applicant_name}",
                    'is_active' => true,
                ]);
            }

            if (Schema::hasTable('customers')) {
                $customer = Customer::firstOrNew(['phone' => $agent->phone]);
                $customer->name = $agent->business_name.' ('.$agent->applicant_name.')';
                if (empty($customer->service_area)) {
                    $customer->service_area = $agent->service_area;
                }
                if (empty($customer->address) || $customer->address === 'Ambil sendiri di depot') {
                    $customer->address = $agent->address;
                }
                $agentNote = "Agen TOYA ({$agent->businessTypeLabel()} • ±{$agent->weekly_estimate} galon/minggu)";
                if (! str_contains((string) $customer->special_notes, 'Agen TOYA')) {
                    $customer->special_notes = trim(($customer->special_notes ? $customer->special_notes.' | ' : '').$agentNote);
                }
                $customer->save();
            }
        }

        ActivityLog::record(
            'agen',
            'Verifikasi Agen TOYA',
            "Status pendaftaran {$agent->registration_code} ({$agent->business_name}) diubah menjadi {$agent->statusLabel()} oleh {$adminName}.",
            $agent->registration_code
        );

        return back()->with('success', "Status Agen TOYA {$agent->business_name} diperbarui menjadi: {$agent->statusLabel()}.");
    }

    /**
     * Memperbarui data permohonan calon agen online.
     */
    public function updateRegistration(Request $request, AgentRegistration $registration): RedirectResponse
    {
        if (Auth::user() && method_exists(Auth::user(), 'canManageAgents') && ! Auth::user()->canManageAgents()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk mengubah permohonan agen.');
        }

        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:120'],
            'applicant_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'min:8', 'max:30'],
            'service_area' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(array_keys(AgentRegistration::STATUSES))],
        ]);

        $adminName = Auth::user()?->name ?? 'Admin';
        $registration->update([
            'business_name' => trim($data['business_name']),
            'applicant_name' => trim($data['applicant_name']),
            'phone' => Order::normalizePhone($data['phone']),
            'service_area' => trim((string) ($data['service_area'] ?? '')),
            'address' => trim((string) ($data['address'] ?? $registration->address)),
            'status' => $data['status'],
            'reviewed_by' => $adminName,
            'reviewed_at' => now(),
        ]);

        ActivityLog::record(
            'agen',
            'Edit Permohonan Calon Agen',
            "Memperbarui permohonan {$registration->registration_code} ({$registration->business_name}) oleh {$adminName}.",
            $registration->registration_code
        );

        return back()->with('success', "Data permohonan calon agen {$registration->business_name} berhasil diperbarui.");
    }

    /**
     * Menghapus data permohonan calon agen online.
     */
    public function destroyRegistration(AgentRegistration $registration): RedirectResponse
    {
        if (Auth::user() && method_exists(Auth::user(), 'canManageAgents') && ! Auth::user()->canManageAgents()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk menghapus permohonan agen.');
        }

        $code = $registration->registration_code;
        $businessName = $registration->business_name;
        $adminName = Auth::user()?->name ?? 'Admin';

        $registration->delete();

        ActivityLog::record(
            'agen',
            'Hapus Permohonan Calon Agen',
            "Menghapus permohonan calon agen {$code} ({$businessName}) oleh {$adminName}.",
            $code
        );

        return back()->with('success', "Permohonan calon agen {$businessName} ({$code}) berhasil dihapus.");
    }

    /**
     * Mengosongkan data agen sementara atau mereset hitungan galon bulanan agen.
     */
    public function reset(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'canManageAgents') && ! $user->canManageAgents()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk mereset data agen.');
        }

        $scope = (string) $request->input('scope', 'all_agents');
        $adminName = $user?->name ?? 'Admin';

        if ($scope === 'monthly_only') {
            $updated = Agent::query()->update(['monthly_gallons' => 0]);

            ActivityLog::record(
                'agen',
                'Reset Galon Bulanan Agen',
                "Mereset hitungan galon bulanan menjadi 0 untuk {$updated} agen oleh {$adminName}."
            );

            return redirect()
                ->route('admin.agents.index')
                ->with('success', "Hitungan galon bulanan untuk {$updated} agen berhasil direset ke 0.");
        }

        $deletedAgents = Agent::query()->count();
        Agent::query()->delete();

        $deletedRegs = 0;
        if (Schema::hasTable('agent_registrations')) {
            $deletedRegs = AgentRegistration::query()->count();
            AgentRegistration::query()->delete();
        }

        ActivityLog::record(
            'agen',
            'Kosongkan Data Agen',
            "Mengosongkan {$deletedAgents} daftar agen dan {$deletedRegs} permohonan calon agen oleh {$adminName}."
        );

        return redirect()
            ->route('admin.agents.index')
            ->with('success', 'Data menu Agen berhasil dikosongkan. Anda dapat mulai mengisi agen baru kapan saja.');
    }
}
