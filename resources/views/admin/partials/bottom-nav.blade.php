{{-- Bilah Navigasi Bawah di Layar HP (Mobile Bottom Bar) --}}
@php
    $mbbUser = auth()->user();
    $isMbbStaff = $mbbUser && method_exists($mbbUser, 'isStaff') && $mbbUser->isStaff();
    $isMbbKasir = $mbbUser && method_exists($mbbUser, 'isKasir') && $mbbUser->isKasir();
    $isMbbManager = $mbbUser && method_exists($mbbUser, 'isManager') && $mbbUser->isManager();
@endphp

<nav class="mobile-bottom-bar" id="mobileBottomBar" aria-label="Navigasi Bawah Ponsel">
    @if($isMbbKasir)
        {{-- Khusus Peran Kasir: Kasir, Pesanan, Pelanggan, Kas Harian, Lainnya --}}
        <a href="{{ route('admin.kasir.index') }}" class="mbb-item {{ request()->routeIs('admin.kasir.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                    <line x1="6" y1="12" x2="10" y2="12"></line>
                    <line x1="8" y1="10" x2="8" y2="14"></line>
                    <line x1="15" y1="11" x2="15.01" y2="11"></line>
                    <line x1="18" y1="11" x2="18.01" y2="11"></line>
                    <line x1="15" y1="14" x2="15.01" y2="14"></line>
                    <line x1="18" y1="14" x2="18.01" y2="14"></line>
                </svg>
            </div>
            <span class="mbb-label">Kasir</span>
        </a>

        <a href="{{ route('admin.orders.index') }}" class="mbb-item {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                @if(($pendingOrdersCount ?? 0) > 0)
                    <span class="mbb-badge">{{ $pendingOrdersCount }}</span>
                @endif
            </div>
            <span class="mbb-label">Pesanan</span>
        </a>

        <a href="{{ route('admin.customers.index') }}" class="mbb-item {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
            <span class="mbb-label">Pelanggan</span>
        </a>

        <a href="{{ route('admin.daily-cash.index') }}" class="mbb-item {{ request()->routeIs('admin.daily-cash.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                    <circle cx="12" cy="12" r="3"></circle>
                    <line x1="6" y1="8" x2="6.01" y2="8"></line>
                    <line x1="18" y1="16" x2="18.01" y2="16"></line>
                </svg>
            </div>
            <span class="mbb-label">Kas Harian</span>
        </a>

    @elseif($isMbbStaff)
        {{-- Khusus Peran Staf: Pengantar, Pesanan, Pelanggan, Logbook, Lainnya --}}
        <a href="{{ route('admin.couriers.index') }}" class="mbb-item {{ request()->routeIs('admin.couriers.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="1" y="3" width="15" height="13"></rect>
                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                    <circle cx="5.5" cy="18.5" r="2.5"></circle>
                    <circle cx="18.5" cy="18.5" r="2.5"></circle>
                </svg>
                @if(($pendingDeliveriesCount ?? 0) > 0)
                    <span class="mbb-badge" style="background:#0284c7;">{{ $pendingDeliveriesCount }}</span>
                @endif
            </div>
            <span class="mbb-label">Pengantar</span>
        </a>

        <a href="{{ route('admin.orders.index') }}" class="mbb-item {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                @if(($pendingOrdersCount ?? 0) > 0)
                    <span class="mbb-badge">{{ $pendingOrdersCount }}</span>
                @endif
            </div>
            <span class="mbb-label">Pesanan</span>
        </a>

        <a href="{{ route('admin.agents.index') }}" class="mbb-item {{ request()->routeIs('admin.agents.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                @if(($pendingAgentsCount ?? 0) > 0)
                    <span class="mbb-badge">{{ $pendingAgentsCount }}</span>
                @endif
            </div>
            <span class="mbb-label">Agen</span>
        </a>

        <a href="{{ route('admin.attendance.index') }}" class="mbb-item {{ request()->routeIs('admin.attendance.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
            </div>
            <span class="mbb-label">Presensi</span>
        </a>

    @elseif($isMbbManager)
        {{-- Khusus Peran Manajemen (Read-Only): Laporan, Pengantar, Pesanan, Beranda, Lainnya --}}
        <a href="{{ route('admin.reports.index') }}" class="mbb-item {{ request()->routeIs('admin.reports.*', 'admin.finance.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="20" x2="18" y2="10"></line>
                    <line x1="12" y1="20" x2="12" y2="4"></line>
                    <line x1="6" y1="20" x2="6" y2="14"></line>
                </svg>
            </div>
            <span class="mbb-label">Laporan</span>
        </a>

        <a href="{{ route('admin.couriers.index') }}" class="mbb-item {{ request()->routeIs('admin.couriers.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="1" y="3" width="15" height="13"></rect>
                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                    <circle cx="5.5" cy="18.5" r="2.5"></circle>
                    <circle cx="18.5" cy="18.5" r="2.5"></circle>
                </svg>
                @if(($pendingDeliveriesCount ?? 0) > 0)
                    <span class="mbb-badge" style="background:#0284c7;">{{ $pendingDeliveriesCount }}</span>
                @endif
            </div>
            <span class="mbb-label">Pengantar</span>
        </a>

        <a href="{{ route('admin.orders.index') }}" class="mbb-item {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                @if(($pendingOrdersCount ?? 0) > 0)
                    <span class="mbb-badge">{{ $pendingOrdersCount }}</span>
                @endif
            </div>
            <span class="mbb-label">Pesanan</span>
        </a>

        <a href="{{ route('admin.dashboard') }}" class="mbb-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
            </div>
            <span class="mbb-label">Beranda</span>
        </a>

    @else
        {{-- Sesuai Spesifikasi Dokumen Bagian 4 (Admin / Owner): Kasir, Pengantar, Pesanan, Beranda, Lainnya --}}
        <a href="{{ route('admin.kasir.index') }}" class="mbb-item {{ request()->routeIs('admin.kasir.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                    <line x1="6" y1="12" x2="10" y2="12"></line>
                    <line x1="8" y1="10" x2="8" y2="14"></line>
                    <line x1="15" y1="11" x2="15.01" y2="11"></line>
                    <line x1="18" y1="11" x2="18.01" y2="11"></line>
                    <line x1="15" y1="14" x2="15.01" y2="14"></line>
                    <line x1="18" y1="14" x2="18.01" y2="14"></line>
                </svg>
            </div>
            <span class="mbb-label">Kasir</span>
        </a>

        <a href="{{ route('admin.couriers.index') }}" class="mbb-item {{ request()->routeIs('admin.couriers.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="1" y="3" width="15" height="13"></rect>
                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                    <circle cx="5.5" cy="18.5" r="2.5"></circle>
                    <circle cx="18.5" cy="18.5" r="2.5"></circle>
                </svg>
                @if(($pendingDeliveriesCount ?? 0) > 0)
                    <span class="mbb-badge" style="background:#0284c7;">{{ $pendingDeliveriesCount }}</span>
                @endif
            </div>
            <span class="mbb-label">Pengantar</span>
        </a>

        <a href="{{ route('admin.orders.index') }}" class="mbb-item {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                @if(($pendingOrdersCount ?? 0) > 0)
                    <span class="mbb-badge">{{ $pendingOrdersCount }}</span>
                @endif
            </div>
            <span class="mbb-label">Pesanan</span>
        </a>

        <a href="{{ route('admin.dashboard') }}" class="mbb-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <div class="mbb-icon-wrapper">
                <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
            </div>
            <span class="mbb-label">Beranda</span>
        </a>
    @endif

    {{-- Tombol Ke-5 Selalu "Lainnya" untuk Membuka Drawer Sidebar Menu Lengkap --}}
    <button type="button" class="mbb-item" onclick="toggleAdminSidebar()" aria-label="Buka Menu Lainnya">
        <div class="mbb-icon-wrapper">
            <svg class="mbb-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
            </svg>
        </div>
        <span class="mbb-label">Lainnya</span>
    </button>
</nav>

