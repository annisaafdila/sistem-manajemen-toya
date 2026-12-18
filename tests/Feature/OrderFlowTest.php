<?php

namespace Tests\Feature;

use App\Models\AgentRegistration;
use App\Models\Order;
use App\Models\User;
use App\Support\AdminBootstrap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_page_shows_clarified_beli_kemasan_price_and_service_areas(): void
    {
        $response = $this->get(route('order.create'));

        $response->assertStatus(200);
        $response->assertSee('sudah termasuk isi + sewa galon');
        $response->assertSee('qty_isi_ulang');
        $response->assertSee('qty_galon_baru');
        $response->assertSee('landmark');
        $response->assertSee('maps_link');
        $response->assertSee(Order::serviceAreas()[0]);
    }

    public function test_public_checkout_and_home_hide_qris_and_hero_order_button(): void
    {
        $checkout = $this->get(route('order.create'));
        $checkout->assertOk();
        $checkout->assertDontSee('pay_qris');
        $checkout->assertDontSee('Scan QR');

        $home = $this->get(route('home'));
        $home->assertOk();
        $home->assertDontSee('Pesan Galon Sekarang');
        $home->assertDontSee('class="btn" data-open-cart>Pesan Sekarang</a>', false);
        $home->assertSee('class="btn btn-hero-outline" data-open-cart data-product="isi_ulang"', false);
        $home->assertSee('kebaikan bagi masyarakat');
        $home->assertDontSee('kebaikan bagi umat');
        $home->assertDontSee('pay_qris');
        $home->assertDontSee('Scan QR');
    }

    public function test_can_order_mixed_products_with_landmark_maps_and_saves_to_db_first(): void
    {
        $area = Order::serviceAreas()[0];

        $response = $this->post(route('order.store'), [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'qty_isi_ulang' => 2, // 2 x 8.000 = 16.000
            'qty_galon_baru' => 1, // 1 x 10.000 = 10.000
            'delivery_method' => 'diantar',
            'service_area' => $area,
            'address' => 'Jl. Merdeka No. 10 RT 02 RW 03',
            'landmark' => 'Pagar hijau sebelah Masjid Al-Ikhlas',
            'maps_link' => 'https://maps.google.com/?q=-7.257472,112.752088',
            'delivery_date' => now()->toDateString(),
            'payment_method' => 'transfer',
            'notes' => 'Taruh di teras',
        ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertSame('6281234567890', $order->customer_phone);
        $this->assertSame(2, $order->qty_isi_ulang);
        $this->assertSame(1, $order->qty_galon_baru);
        $this->assertSame(3, $order->quantity);
        $this->assertSame('campuran', $order->product_type);
        $this->assertSame('Pagar hijau sebelah Masjid Al-Ikhlas', $order->landmark);
        $this->assertSame('https://maps.google.com/?q=-7.257472,112.752088', $order->maps_link);
        $this->assertSame(0, $order->shipping_cost);
        $this->assertSame(26000, $order->total);

        // Pastikan diarahkan ke halaman sukses dulu, bukan langsung ke wa.me
        $response->assertRedirect(route('order.success', ['orderNumber' => $order->order_number]));

        $successPage = $this->get(route('order.success', ['orderNumber' => $order->order_number]));
        $successPage->assertStatus(200);
        $successPage->assertSee($order->order_number);
        $successPage->assertSee('Pratinjau Pesan WhatsApp');
        $successPage->assertSee('Cek Status Pesanan');
        $successPage->assertSee('Ketentuan Galon Kosong');
        $successPage->assertSee('Instruksi Pembayaran Transfer Bank');
        $successPage->assertSee(Order::bankInfo()['account_number']);
        $successPage->assertSee('Kirim ke WhatsApp');

        // Cek halaman status pesanan
        $trackPage = $this->get(route('order.track', ['orderNumber' => $order->order_number]));
        $trackPage->assertStatus(200);
        $trackPage->assertSee($order->order_number);
        $trackPage->assertSee('Menunggu Konfirmasi');
    }

    public function test_free_shipping_when_ordering_5_or_more_gallons_or_pickup(): void
    {
        $area = Order::serviceAreas()[0];

        // 5 galon diantar -> Gratis ongkir (Rp 0)
        $this->post(route('order.store'), [
            'customer_name' => 'Pelanggan Grosir',
            'customer_phone' => '081234567800',
            'qty_isi_ulang' => 4, // 32.000
            'qty_galon_baru' => 1, // 10.000
            'delivery_method' => 'diantar',
            'service_area' => $area,
            'address' => 'Jl. Raya Desa No. 5',
            'payment_method' => 'qris',
        ])->assertRedirect();

        $order = Order::first();
        $this->assertSame(5, $order->quantity);
        $this->assertSame(0, $order->shipping_cost);
        $this->assertSame(42000, $order->total);
    }

    public function test_customer_lookup_returns_saved_customer_data_by_whatsapp_number(): void
    {
        $area = Order::serviceAreas()[0];

        Order::create([
            'order_number' => 'TY-20261026-ABCDEF',
            'customer_name' => 'Langganan Setia',
            'customer_phone' => '6281234567899',
            'service_area' => $area,
            'address' => 'Jl. Kenanga No. 8',
            'landmark' => 'Depan Balai Desa',
            'maps_link' => 'https://maps.google.com/?q=-7.1,112.1',
            'product_type' => 'isi_ulang',
            'qty_isi_ulang' => 2,
            'qty_galon_baru' => 0,
            'quantity' => 2,
            'unit_price' => 8000,
            'shipping_cost' => 2000,
            'total' => 18000,
            'delivery_method' => 'diantar',
            'payment_method' => 'cod',
            'status' => 'menunggu_konfirmasi',
            'payment_status' => 'belum_dibayar',
        ]);

        $res = $this->getJson(route('order.customer-lookup', ['phone' => '081234567899']));
        $res->assertOk()
            ->assertJson([
                'found' => true,
                'customer_name' => 'Langganan Setia',
                'service_area' => $area,
                'address' => 'Jl. Kenanga No. 8',
                'landmark' => 'Depan Balai Desa',
            ]);
    }

    public function test_homepage_renders_cart_drawer_with_toya_prices_and_triggers(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Keranjang');
        $response->assertSee('Rp 8.000');
        $response->assertSee('Rp 10.000');
        $response->assertSee('Pesan via WhatsApp');
        $response->assertSee('data-open-cart', false);
        $response->assertSee('toyaCartDrawer');
        $response->assertSeeInOrder([
            'id="tentang"',
            'LAZ Gerak Sedekah Cilacap',
            'id="produk"',
            'id="agen-toya"',
            'AGEN TOYA',
            'Kantor, kos, atau warung?',
            route('agent.create'),
            'Daftar Jadi Agen TOYA',
            'Pendaftaran cepat langsung online',
            'id="cara-pesan"',
        ], false);
        $response->assertDontSee('Tambah Paket ke Keranjang');
    }

    public function test_checkout_page_renders_cart_panel_and_preselects_requested_product(): void
    {
        $response = $this->get(route('order.create', ['produk' => 'galon_baru']));

        $response->assertOk();
        $response->assertSee('Keranjang');
        $response->assertSee('Rp 8.000');
        $response->assertSee('Rp 10.000');
        $response->assertSee('Pesan via WhatsApp');
        $response->assertSeeInOrder(['id="qty_isi_ulang"', 'value="0"', 'id="qty_galon_baru"', 'value="1"'], false);

        $packageResponse = $this->get(route('order.create', ['produk' => 'isi_ulang', 'jumlah' => 10]));
        $packageResponse->assertOk();
        $packageResponse->assertSeeInOrder(['id="qty_isi_ulang"', 'value="10"', 'id="qty_galon_baru"', 'value="0"'], false);
    }

    public function test_agent_registration_form_saves_to_admin_and_redirects_to_whatsapp_confirmation(): void
    {
        AdminBootstrap::ensureCatalogAndSettings();

        $formResponse = $this->get(route('agent.create'));
        $formResponse->assertOk();
        $formResponse->assertSee('Formulir Pendaftaran Agen TOYA');
        $formResponse->assertSee('Daftar Jadi Agen TOYA');

        $storeResponse = $this->post(route('agent.store'), [
            'applicant_name' => 'Pak Hendra',
            'business_name' => 'Kos Sejahtera',
            'business_type' => 'kos',
            'phone' => '081234567890',
            'service_area' => 'Desa Sukamaju',
            'address' => 'Jl. Merpati No. 12 RT 02 RW 03',
            'weekly_estimate' => 10,
            'notes' => 'Antar rutin setiap Senin pagi',
        ]);

        $registration = AgentRegistration::first();
        $this->assertNotNull($registration);
        $this->assertSame('6281234567890', $registration->phone);
        $this->assertSame('menunggu_verifikasi', $registration->status);

        $storeResponse->assertRedirect(route('agent.success', ['registrationCode' => $registration->registration_code]));

        $successResponse = $this->get(route('agent.success', ['registrationCode' => $registration->registration_code]));
        $successResponse->assertOk();
        $successResponse->assertSee($registration->registration_code);
        $successResponse->assertSee('Kos Sejahtera');
        $successResponse->assertSee('Kirim Pendaftaran ke WhatsApp Admin');
        $successResponse->assertSee('https://wa.me/', false);

        $admin = User::create([
            'name' => 'Owner TOYA',
            'email' => 'owner-agen@toya.id',
            'password' => Hash::make('SecretPass123!'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        $adminIndex = $this->actingAs($admin)->get(route('admin.agents.index'));
        $adminIndex->assertOk();
        $adminIndex->assertSee('Kos Sejahtera');
        $adminIndex->assertSee($registration->registration_code);

        $approveResponse = $this->actingAs($admin)->post(route('admin.agents.status', $registration), [
            'status' => 'disetujui',
        ]);
        $approveResponse->assertRedirect();

        $this->assertDatabaseHas('agent_registrations', [
            'id' => $registration->id,
            'status' => 'disetujui',
        ]);

        $this->assertDatabaseHas('customers', [
            'phone' => '6281234567890',
        ]);
    }
}
