{{-- 
    Komponen Navbar Website TOYA+
    Fitur: Sticky / Fixed Header (Tidak ikut ke-scroll saat halaman digulir),
    Logo Resmi, Navigasi Menu Halus, dan Tombol CTA "Chat WhatsApp" dengan ikon WhatsApp.
--}}
@php
    $navAdminWa = \App\Models\Order::normalizePhone((string) \App\Models\Setting::getValue('admin_wa', $adminWa ?? env('TOYA_ADMIN_WA', '085176906860')));
    $navWaUrl = "https://wa.me/{$navAdminWa}?text=" . urlencode('Halo Admin TOYA+, saya ingin pesan galon air minum.');
@endphp
<header class="navbar-wrapper" id="siteNavbar">
    <div class="navbar">
        <a href="{{ route('home') }}#beranda" class="logo" aria-label="Beranda TOYA+">
            <img src="{{ asset('images/TOYA.webp') }}" alt="Logo TOYA+">
        </a>

        <nav class="menu" id="siteNavMenu" aria-label="Navigasi Utama">
            <a href="#beranda" class="active">Beranda</a>
            <a href="#produk">Produk</a>
            <a href="#cara-pesan">Cara Pesan</a>
            <a href="#faq">FAQ</a>
            <a href="#kontak">Kontak</a>
        </nav>

        <a href="{{ $navWaUrl }}" target="_blank" rel="noopener" class="btn btn-nav-wa" id="navWaBtn" aria-label="Chat WhatsApp Admin TOYA+">
            <svg viewBox="0 0 32 32" class="btn-wa-icon" aria-hidden="true">
                <path fill="currentColor" d="M16.004 3.2c-7.068 0-12.8 5.732-12.8 12.8 0 2.257.59 4.46 1.71 6.404L3.2 28.8l6.564-1.722a12.74 12.74 0 0 0 6.24 1.63h.005c7.068 0 12.8-5.732 12.8-12.8 0-3.42-1.332-6.636-3.75-9.054A12.715 12.715 0 0 0 16.004 3.2zm0 23.344h-.004a10.6 10.6 0 0 1-5.404-1.48l-.388-.23-3.895 1.022 1.04-3.797-.252-.402a10.596 10.596 0 0 1-1.627-5.657c0-5.862 4.769-10.63 10.634-10.63 2.84 0 5.51 1.106 7.517 3.115a10.562 10.562 0 0 1 3.113 7.519c0 5.863-4.77 10.64-10.734 10.64zm5.833-7.957c-.32-.16-1.89-.933-2.183-1.04-.292-.106-.505-.16-.718.16-.213.32-.825 1.04-1.012 1.252-.186.213-.372.24-.692.08-.32-.16-1.35-.498-2.572-1.587-.95-.848-1.592-1.896-1.778-2.216-.186-.32-.02-.493.14-.652.144-.143.32-.373.48-.56.16-.186.213-.32.32-.533.106-.213.053-.4-.027-.56-.08-.16-.718-1.732-.984-2.372-.26-.622-.524-.538-.718-.548l-.612-.01c-.213 0-.56.08-.852.4-.293.32-1.118 1.093-1.118 2.665s1.145 3.092 1.304 3.305c.16.213 2.252 3.438 5.456 4.82.762.33 1.357.526 1.82.673.765.243 1.462.208 2.012.126.614-.092 1.89-.773 2.156-1.52.266-.746.266-1.386.186-1.52-.08-.133-.293-.213-.612-.373z"/>
            </svg>
            <span>Chat WhatsApp</span>
        </a>
    </div>
</header>
