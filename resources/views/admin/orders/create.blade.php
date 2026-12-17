@extends('admin.layout')

@section('title', 'Input Data Penjualan Baru')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Form Input Data Penjualan Baru</h2>
        <p class="page-subtitle">
            Gunakan formulir ini untuk mencatat penjualan kasir langsung di depot atau pesanan yang masuk melalui WhatsApp agar tersinkronisasi ke Satu Sistem Database TOYA+.
        </p>
    </div>
    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline">&larr; Kembali ke Daftar Pesanan</a>
</div>

@php
    $isWaScenario = old('order_source', request('scenario')) === 'whatsapp';
@endphp

{{-- Kartu Pilihan Cepat Skenario Penjualan --}}
<div class="card" style="margin-bottom:18px;background:#f8fafc;border:1px solid #cbd5e1;">
    <div style="font-size:13px;font-weight:700;color:#0a2540;margin-bottom:10px;">
        PILIH JALUR TRANSAKSI PENJUALAN:
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:12px;">
        <label id="scenarioCardLangsung" style="display:flex;align-items:flex-start;gap:12px;padding:14px;background:#ffffff;border:{{ ! $isWaScenario ? '2px solid #0d9488' : '1px solid #cbd5e1' }};border-radius:8px;cursor:pointer;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
            <input type="radio" name="quick_scenario" value="langsung" {{ ! $isWaScenario ? 'checked' : '' }} onchange="applyScenario('langsung')" style="margin-top:3px;">
            <div>
                <strong style="color:#0a2540;font-size:14px;display:flex;align-items:center;gap:6px;">
                    🏪 Pembelian Langsung di Depot (Kasir)
                </strong>
                <div style="font-size:12px;color:#475569;margin-top:4px;">
                    Pelanggan datang langsung ke depot. Otomatis: <em>Ambil Sendiri, Status Selesai, Bayar Tunai & Lunas, Ongkir Rp 0</em>.
                </div>
            </div>
        </label>

        <label id="scenarioCardWa" style="display:flex;align-items:flex-start;gap:12px;padding:14px;background:#ffffff;border:{{ $isWaScenario ? '2px solid #0d9488' : '1px solid #cbd5e1' }};border-radius:8px;cursor:pointer;">
            <input type="radio" name="quick_scenario" value="whatsapp" {{ $isWaScenario ? 'checked' : '' }} onchange="applyScenario('whatsapp')" style="margin-top:3px;">
            <div>
                <strong style="color:#0a2540;font-size:14px;display:flex;align-items:center;gap:6px;">
                    💬 Pesanan via WhatsApp (Diantar Kurir)
                </strong>
                <div style="font-size:12px;color:#475569;margin-top:4px;">
                    Pelanggan memesan lewat chat WA admin. Otomatis: <em>Diantar ke Alamat, Status Dikonfirmasi, Bayar COD / Transfer</em>.
                </div>
            </div>
        </label>
    </div>
</div>

<form action="{{ route('admin.orders.store') }}" method="POST" id="formPenjualanManual">
    @csrf
    <input type="hidden" name="order_source" id="inputOrderSource" value="{{ old('order_source', $isWaScenario ? 'whatsapp' : 'langsung') }}">

    <div class="grid-2">
        {{-- KOLOM KIRI: Data Pelanggan & Pengiriman --}}
        <div class="card" style="margin-bottom:0;">
            <div class="card-header" style="margin-bottom:14px;">
                <h3 class="card-title">1. Data Pelanggan & Pengiriman</h3>
                <button type="button" class="btn btn-sm btn-outline" onclick="fillGeneralCustomer()" id="btnPelangganUmum" style="font-size:11.5px;color:#0d9488;border-color:#99f6e4;">
                    + Isi Pembeli Umum Depot
                </button>
            </div>

            <input type="hidden" id="customer_code" name="customer_code" value="{{ old('customer_code', request('customer_code')) }}">

            <div class="form-group">
                <label class="form-label" for="customer_gender">Jenis Kelamin</label>
                <select name="customer_gender" id="customer_gender" class="form-control">
                    <option value="">-- Belum diisi --</option>
                    <option value="laki_laki" {{ old('customer_gender', request('customer_gender')) === 'laki_laki' ? 'selected' : '' }}>Laki-laki</option>
                    <option value="perempuan" {{ old('customer_gender', request('customer_gender')) === 'perempuan' ? 'selected' : '' }}>Perempuan</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="customer_name">Nama Lengkap Pelanggan *</label>
                <input type="text" id="customer_name" name="customer_name" class="form-control" value="{{ old('customer_name', request('customer_name', 'Pelanggan Umum Depot')) }}" required placeholder="Contoh: Ibu Siti / Bapak Budi" onblur="checkOrderDuplicateCustomer()">
            </div>

            <div class="form-group">
                <label class="form-label" for="customer_phone">
                    Nomor WhatsApp / HP *
                    <span style="font-size:11.5px;font-weight:400;color:#64748b;">(Gunakan 080000000000 jika pembeli langsung tanpa nomor WA)</span>
                </label>
                <input type="text" id="customer_phone" name="customer_phone" class="form-control" value="{{ old('customer_phone', request('customer_phone', '080000000000')) }}" required placeholder="081234567890" onblur="checkOrderDuplicateCustomer()">
            </div>

            <div class="grid-2" style="margin-bottom:0;">
                <div class="form-group">
                    <label class="form-label" for="delivery_method">Metode Pengiriman *</label>
                    <select name="delivery_method" id="delivery_method" class="form-control" required onchange="handleDeliveryMethodChange(this.value)">
                        <option value="ambil_sendiri" {{ old('delivery_method', $isWaScenario ? 'diantar' : 'ambil_sendiri') === 'ambil_sendiri' ? 'selected' : '' }}>Ambil Sendiri di Depot</option>
                        <option value="diantar" {{ old('delivery_method', $isWaScenario ? 'diantar' : 'ambil_sendiri') === 'diantar' ? 'selected' : '' }}>Diantar Kurir ke Alamat</option>
                    </select>
                </div>

                <div class="form-group" id="groupAreaLayanan" style="display:none;">
                    <label class="form-label" for="service_area">Area / Desa Layanan *</label>
                    <select name="service_area" id="service_area" class="form-control" onchange="recalculateTotal()">
                        @foreach($serviceAreas as $area)
                            <option value="{{ $area }}" {{ old('service_area', request('service_area')) === $area ? 'selected' : '' }}>{{ $area }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div id="sectionAlamatAntar" style="display:none;">
                <div class="form-group">
                    <label class="form-label" for="address">Alamat Lengkap Pengantaran *</label>
                    <textarea name="address" id="address" class="form-control" rows="2" placeholder="Nama jalan, RT/RW, nomor rumah atau gedung">{{ old('address', request('address')) }}</textarea>
                </div>

                <div class="grid-2" style="margin-bottom:0;">
                    <div class="form-group">
                        <label class="form-label" for="landmark">Patokan Rumah / Lokasi (Opsional)</label>
                        <input type="text" id="landmark" name="landmark" class="form-control" value="{{ old('landmark') }}" placeholder="Depan Masjid / Warung...">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="courier_name">Nama Kurir Pengantar (Opsional)</label>
                        <input list="courierListOptions" id="courier_name" name="courier_name" class="form-control" value="{{ old('courier_name') }}" placeholder="Pilih atau ketik nama pengantar" oninput="recalculateTotal()">
                        <datalist id="courierListOptions">
                            @foreach($courierOptions ?? [] as $courierOpt)
                                <option value="{{ $courierOpt }}">
                            @endforeach
                        </datalist>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="notes">Catatan Tambahan (Opsional)</label>
                <input type="text" id="notes" name="notes" class="form-control" value="{{ old('notes') }}" placeholder="Contoh: Langganan kantor / Titip di pos">
            </div>
        </div>

        {{-- KOLOM KANAN: Produk, Pembayaran & Kasir Live Calculator --}}
        <div class="card" style="margin-bottom:0;">
            <div class="card-header" style="margin-bottom:14px;">
                <h3 class="card-title">2. Rincian Produk, Pembayaran & Kasir</h3>
                <span class="badge badge-baru">Kasir Depot TOYA+</span>
            </div>

            {{-- Input Jumlah Galon & Kode Barang --}}
            @php
                $isiUlangItems = ($inventoryItems ?? collect())->filter(fn ($i) => str_starts_with((string) $i->code, 'TY-1'));
                $galonBaruItems = ($inventoryItems ?? collect())->filter(fn ($i) => str_starts_with((string) $i->code, 'TY-2'));
            @endphp
            <div class="grid-2" style="margin-bottom:14px;">
                <div style="background:#f0fdfa;border:1px solid #99f6e4;padding:12px;border-radius:6px;">
                    <label class="form-label" style="color:#0f766e;font-weight:700;">
                        Isi Ulang Air Galon
                    </label>
                    <select id="item_isi_ulang_code" name="item_isi_ulang_code" class="form-control" style="margin-bottom:8px;font-size:12.5px;" onchange="handleInventoryItemPriceChange()">
                        <option value="" data-price="{{ $priceIsiUlang }}">Default (Rp {{ number_format($priceIsiUlang, 0, ',', '.') }})</option>
                        @foreach($isiUlangItems as $item)
                            <option value="{{ $item->code }}" data-price="{{ (int) $item->selling_price }}" {{ old('item_isi_ulang_code') === $item->code ? 'selected' : '' }}>
                                {{ $item->code }} — {{ $item->name }} (Rp {{ number_format((int) $item->selling_price, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <input type="number" id="qty_isi_ulang" name="qty_isi_ulang" class="form-control" value="{{ old('qty_isi_ulang', 1) }}" min="0" required oninput="recalculateTotal()" style="font-size:16px;font-weight:700;">
                        <span style="font-weight:600;color:#475569;">Galon</span>
                    </div>
                </div>

                <div style="background:#eff6ff;border:1px solid #bfdbfe;padding:12px;border-radius:6px;">
                    <label class="form-label" style="color:#1d4ed8;font-weight:700;">
                        Beli Kemasan Galon
                    </label>
                    <select id="item_galon_baru_code" name="item_galon_baru_code" class="form-control" style="margin-bottom:8px;font-size:12.5px;" onchange="handleInventoryItemPriceChange()">
                        <option value="" data-price="{{ $priceGalonBaru }}">Default (Rp {{ number_format($priceGalonBaru, 0, ',', '.') }})</option>
                        @foreach($galonBaruItems as $item)
                            <option value="{{ $item->code }}" data-price="{{ (int) $item->selling_price }}" {{ old('item_galon_baru_code') === $item->code ? 'selected' : '' }}>
                                {{ $item->code }} — {{ $item->name }} (Rp {{ number_format((int) $item->selling_price, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <input type="number" id="qty_galon_baru" name="qty_galon_baru" class="form-control" value="{{ old('qty_galon_baru', 0) }}" min="0" required oninput="recalculateTotal()" style="font-size:16px;font-weight:700;">
                        <span style="font-weight:600;color:#475569;">Galon</span>
                    </div>
                </div>
            </div>

            {{-- Status & Metode Pembayaran --}}
            <div class="grid-3" style="margin-bottom:12px;">
                <div class="form-group">
                    <label class="form-label" for="payment_method">Metode Bayar *</label>
                    <select name="payment_method" id="payment_method" class="form-control" required onchange="handlePaymentMethodChange(this.value)">
                        <option value="tunai" {{ old('payment_method', 'tunai') === 'tunai' ? 'selected' : '' }}>Tunai / Cash</option>
                        <option value="cod" {{ old('payment_method') === 'cod' ? 'selected' : '' }}>COD (Bayar di Tempat)</option>
                        <option value="transfer" {{ old('payment_method') === 'transfer' ? 'selected' : '' }}>Transfer Bank BCA</option>
                        <option value="qris" {{ old('payment_method') === 'qris' ? 'selected' : '' }}>QRIS</option>
                        <option value="piutang" {{ old('payment_method') === 'piutang' ? 'selected' : '' }}>Piutang (Tempo)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="payment_status">Status Bayar *</label>
                    <select name="payment_status" id="payment_status" class="form-control" required onchange="togglePartialInput(this.value)">
                        <option value="lunas" {{ old('payment_status', 'lunas') === 'lunas' ? 'selected' : '' }}>Sudah Lunas</option>
                        <option value="belum_dibayar" {{ old('payment_status') === 'belum_dibayar' ? 'selected' : '' }}>Piutang</option>
                        <option value="sebagian" {{ old('payment_status') === 'sebagian' ? 'selected' : '' }}>Piutang Sebagian</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="order_status">Status Pesanan *</label>
                    <select name="status" id="order_status" class="form-control" required>
                        <option value="selesai" {{ old('status', 'selesai') === 'selesai' ? 'selected' : '' }}>Selesai (Diterima)</option>
                        <option value="dikonfirmasi" {{ old('status') === 'dikonfirmasi' ? 'selected' : '' }}>Dikonfirmasi</option>
                        <option value="diproses" {{ old('status') === 'diproses' ? 'selected' : '' }}>Diproses (Disiapkan)</option>
                        <option value="dikirim" {{ old('status') === 'dikirim' ? 'selected' : '' }}>Sedang Dikirim Kurir</option>
                    </select>
                </div>
            </div>

            <div class="form-group" id="partialPaidGroup" style="display:none;">
                <label class="form-label">Nominal Uang yang Sudah Diterima (Rp) *</label>
                <input type="number" name="paid_amount" id="paid_amount" class="form-control" value="{{ old('paid_amount', 0) }}" min="0" placeholder="Masukkan jumlah yang sudah dibayar">
            </div>

            {{-- KOTAK KASIR RINGKASAN & TOTAL LIVE --}}
            <div style="background:#0a2540;color:#ffffff;border-radius:8px;padding:16px 18px;margin-top:10px;">
                <div style="font-size:12px;text-transform:uppercase;letter-spacing:1px;color:#94a3b8;font-weight:700;margin-bottom:8px;">
                    RINGKASAN TOTAL PENJUALAN
                </div>
                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px;color:#cbd5e1;">
                    <span>Subtotal Produk (<span id="calcTotalQty">1</span> Galon):</span>
                    <span id="calcSubtotal">Rp 8.000</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px;color:#cbd5e1;">
                    <span>Pengantar:</span>
                    <span id="calcCourierName" style="color:#38bdf8;font-weight:600;">Belum ditentukan</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;color:#cbd5e1;">
                    <span>Ongkos Kirim:</span>
                    <span id="calcShipping">Rp 0 (Ambil Sendiri)</span>
                </div>
                <div style="border-top:1px dashed #334155;padding-top:10px;display:flex;justify-content:space-between;align-items:baseline;">
                    <span style="font-weight:700;font-size:15px;color:#ffffff;">TOTAL BAYAR:</span>
                    <span id="calcGrandTotal" style="font-size:22px;font-weight:800;color:#2dd4bf;">Rp 8.000</span>
                </div>
                <div style="font-size:11.5px;color:#94a3b8;margin-top:6px;border-top:1px solid rgba(255,255,255,0.08);padding-top:6px;">
                    ✓ Nomor nota otomatis <code>NOTA/TOYA/{{ now()->format('Y/m') }}/...</code> diterbitkan saat status Lunas / Selesai.
                </div>
            </div>
        </div>
    </div>

    {{-- Tombol Aksi Simpan --}}
    <div style="margin-top:18px;display:flex;justify-content:flex-end;align-items:center;gap:12px;background:#ffffff;padding:14px 20px;border-radius:8px;border:1px solid #cbd5e1;">
        <a href="{{ route('admin.orders.index') }}" class="btn btn-outline">Batal</a>
        <button type="submit" class="btn btn-primary" style="padding:10px 24px;font-size:14px;font-weight:700;">
            Simpan & Terbitkan Penjualan
        </button>
    </div>
</form>

<script>
    const PRICE_ISI_ULANG = {{ (int) $priceIsiUlang }};
    const PRICE_GALON_BARU = {{ (int) $priceGalonBaru }};
    const FREE_SHIPPING_MIN = {{ (int) $freeShippingMinQty }};
    const BASE_SHIPPING = 2000;

    function applyScenario(scenario) {
        const cardLangsung = document.getElementById('scenarioCardLangsung');
        const cardWa = document.getElementById('scenarioCardWa');
        const inputSource = document.getElementById('inputOrderSource');
        const delivMethod = document.getElementById('delivery_method');
        const payMethod = document.getElementById('payment_method');
        const payStatus = document.getElementById('payment_status');
        const orderStatus = document.getElementById('order_status');

        if (scenario === 'langsung') {
            cardLangsung.style.borderColor = '#0d9488';
            cardLangsung.style.borderWidth = '2px';
            cardWa.style.borderColor = '#cbd5e1';
            cardWa.style.borderWidth = '1px';

            inputSource.value = 'langsung';
            delivMethod.value = 'ambil_sendiri';
            payMethod.value = 'tunai';
            payStatus.value = 'lunas';
            orderStatus.value = 'selesai';
            handleDeliveryMethodChange('ambil_sendiri');
        } else {
            cardWa.style.borderColor = '#0d9488';
            cardWa.style.borderWidth = '2px';
            cardLangsung.style.borderColor = '#cbd5e1';
            cardLangsung.style.borderWidth = '1px';

            inputSource.value = 'whatsapp';
            delivMethod.value = 'diantar';
            payMethod.value = 'cod';
            payStatus.value = 'belum_dibayar';
            orderStatus.value = 'dikonfirmasi';
            handleDeliveryMethodChange('diantar');
        }
        recalculateTotal();
    }

    function handleDeliveryMethodChange(method) {
        const sectionAlamat = document.getElementById('sectionAlamatAntar');
        const groupArea = document.getElementById('groupAreaLayanan');
        const addrInput = document.getElementById('address');

        if (method === 'diantar') {
            sectionAlamat.style.display = 'block';
            groupArea.style.display = 'block';
            if (addrInput.value === 'Ambil sendiri di depot') {
                addrInput.value = '';
            }
            addrInput.required = true;
        } else {
            sectionAlamat.style.display = 'none';
            groupArea.style.display = 'none';
            addrInput.required = false;
        }
        recalculateTotal();
    }

    function fillGeneralCustomer() {
        document.getElementById('customer_name').value = 'Pelanggan Umum Depot';
        document.getElementById('customer_phone').value = '080000000000';
    }

    function togglePartialInput(status) {
        const grp = document.getElementById('partialPaidGroup');
        if (grp) {
            grp.style.display = status === 'sebagian' ? 'block' : 'none';
        }
    }

    function handlePaymentMethodChange(method) {
        const payStatus = document.getElementById('payment_status');
        if (!payStatus) return;
        if (method === 'piutang' || method === 'cod') {
            payStatus.value = 'belum_dibayar';
            togglePartialInput('belum_dibayar');
        } else if (payStatus.value === 'belum_dibayar') {
            payStatus.value = 'lunas';
            togglePartialInput('lunas');
        }
    }

    function formatRupiah(num) {
        return 'Rp ' + (num || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    function handleInventoryItemPriceChange() {
        recalculateTotal();
    }

    function recalculateTotal() {
        const qtyIsi = parseInt(document.getElementById('qty_isi_ulang').value) || 0;
        const qtyBaru = parseInt(document.getElementById('qty_galon_baru').value) || 0;
        const totalQty = qtyIsi + qtyBaru;

        const isiSel = document.getElementById('item_isi_ulang_code');
        const baruSel = document.getElementById('item_galon_baru_code');
        const activePriceIsi = isiSel && isiSel.selectedOptions[0]
            ? (parseInt(isiSel.selectedOptions[0].getAttribute('data-price') || '', 10) || PRICE_ISI_ULANG)
            : PRICE_ISI_ULANG;
        const activePriceBaru = baruSel && baruSel.selectedOptions[0]
            ? (parseInt(baruSel.selectedOptions[0].getAttribute('data-price') || '', 10) || PRICE_GALON_BARU)
            : PRICE_GALON_BARU;

        const subtotal = (qtyIsi * activePriceIsi) + (qtyBaru * activePriceBaru);

        const method = document.getElementById('delivery_method').value;
        let shipping = 0;
        let shippingText = 'Rp 0 (Ambil Sendiri)';

        if (method === 'diantar') {
            if (totalQty >= FREE_SHIPPING_MIN) {
                shipping = 0;
                shippingText = 'Gratis Ongkir (≥ ' + FREE_SHIPPING_MIN + ' Galon)';
            } else {
                shipping = BASE_SHIPPING;
                shippingText = formatRupiah(BASE_SHIPPING);
            }
        }

        const grandTotal = subtotal + shipping;

        document.getElementById('calcTotalQty').innerText = totalQty;
        document.getElementById('calcSubtotal').innerText = formatRupiah(subtotal);
        document.getElementById('calcShipping').innerText = shippingText;
        document.getElementById('calcGrandTotal').innerText = formatRupiah(grandTotal);

        const courierInput = document.getElementById('courier_name');
        const calcCourier = document.getElementById('calcCourierName');
        if (calcCourier) {
            if (method === 'ambil_sendiri') {
                calcCourier.textContent = 'Ambil Sendiri di Depot';
            } else {
                calcCourier.textContent = (courierInput && courierInput.value.trim()) ? courierInput.value.trim() : 'Belum ditentukan';
            }
        }
    }

    // Jalankan kalkulasi saat halaman selesai dimuat
    document.addEventListener('DOMContentLoaded', function () {
        @if($isWaScenario)
            applyScenario('whatsapp');
        @else
            handleDeliveryMethodChange(document.getElementById('delivery_method').value);
            recalculateTotal();
        @endif
    });

    let orderMatchedDuplicate = null;
    let orderIgnoredDuplicate = false;

    function checkOrderDuplicateCustomer() {
        if (orderIgnoredDuplicate) return;
        const nameInput = document.getElementById('customer_name');
        const phoneInput = document.getElementById('customer_phone');
        const nameVal = nameInput ? nameInput.value.trim() : '';
        const phoneVal = phoneInput ? phoneInput.value.trim() : '';

        // Abaikan jika masih placeholder atau pelanggan umum
        if (!nameVal && !phoneVal) return;
        if (nameVal.toLowerCase() === 'pelanggan umum depot' || phoneVal === '080000000000') return;

        const params = new URLSearchParams();
        if (nameVal) params.append('name', nameVal);
        if (phoneVal) params.append('phone', phoneVal);

        fetch('{{ route('admin.customers.check-duplicate') }}?' + params.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.exists && data.customer) {
                orderMatchedDuplicate = data.customer;
                document.getElementById('orderDupMessage').innerHTML = data.message;
                document.getElementById('orderDupDetailBox').innerHTML = `
                    <div style="font-weight:700;color:#0f172a;font-size:13px;">${data.customer.name} (${data.customer.customer_code})</div>
                    <div style="color:#64748b;margin-top:2px;">
                        No. HP: <strong>${data.customer.phone || '-'}</strong> &middot; Area: <strong>${data.customer.service_area || '-'}</strong>
                    </div>
                    ${data.customer.address ? `<div style="color:#64748b;margin-top:2px;">Alamat: ${data.customer.address}</div>` : ''}
                    <div style="color:#2563eb;margin-top:4px;font-size:11.5px;font-weight:600;">
                        Riwayat: ${data.customer.total_orders} transaksi sebelumnya
                    </div>
                `;
                document.getElementById('orderDuplicateCustomerModal').style.display = 'flex';
            }
        })
        .catch(err => console.error(err));
    }

    function resolveOrderDuplicate(action) {
        document.getElementById('orderDuplicateCustomerModal').style.display = 'none';
        if (action === 'use') {
            if (orderMatchedDuplicate) {
                const nameInput = document.getElementById('customer_name');
                const phoneInput = document.getElementById('customer_phone');
                const codeInput = document.getElementById('customer_code');
                const genderInput = document.getElementById('customer_gender');
                const areaInput = document.getElementById('service_area');
                const addrInput = document.getElementById('address');

                if (nameInput) nameInput.value = orderMatchedDuplicate.name;
                if (phoneInput && orderMatchedDuplicate.phone) phoneInput.value = orderMatchedDuplicate.phone;
                if (codeInput && orderMatchedDuplicate.customer_code) codeInput.value = orderMatchedDuplicate.customer_code;
                if (genderInput && orderMatchedDuplicate.gender) genderInput.value = orderMatchedDuplicate.gender;
                if (areaInput && orderMatchedDuplicate.service_area) areaInput.value = orderMatchedDuplicate.service_area;
                if (addrInput && orderMatchedDuplicate.address) addrInput.value = orderMatchedDuplicate.address;
            }
        } else {
            orderIgnoredDuplicate = true;
        }
    }
</script>

{{-- Modal Interaktif Cegah Pelanggan Dobel di Form Pesanan (Aturan Bisnis No. 7) --}}
<div id="orderDuplicateCustomerModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.5);backdrop-filter:blur(2px);align-items:center;justify-content:center;z-index:9999;padding:16px;">
    <div style="max-width:440px;width:100%;background:#ffffff;border-radius:14px;padding:22px;box-shadow:0 20px 25px -5px rgba(0,0,0,0.15);border:1px solid #e2e8f0;">
        <div style="display:flex;align-items:flex-start;gap:12px;margin-bottom:14px;">
            <div style="width:40px;height:40px;border-radius:50%;background:#eff6ff;color:#2563eb;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <div>
                <h3 style="font-size:16px;font-weight:700;color:#0f172a;margin:0 0 4px 0;">Pelanggan Sudah Terdaftar</h3>
                <p id="orderDupMessage" style="font-size:13px;color:#475569;margin:0;line-height:1.45;">
                    Sudah ada pelanggan. Pakai pelanggan ini?
                </p>
            </div>
        </div>

        <div id="orderDupDetailBox" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;margin-bottom:18px;font-size:12.5px;color:#334155;line-height:1.5;">
            <!-- Rincian -->
        </div>

        <div style="display:flex;gap:10px;justify-content:flex-end;">
            <button type="button" class="btn btn-outline" onclick="resolveOrderDuplicate('ignore')" style="height:36px;font-size:12.5px;">
                Bukan, Daftarkan Baru
            </button>
            <button type="button" class="btn btn-primary" onclick="resolveOrderDuplicate('use')" style="height:36px;font-size:12.5px;background:#2563eb;border-color:#2563eb;">
                ✓ Ya, Pakai Pelanggan Ini
            </button>
        </div>
    </div>
</div>
@endsection
