{{--
    Komponen Sidebar Admin Panel TOYA+
    - Untuk Kasir: OPERASIONAL (Kasir, Presensi), DATA (Pesanan, Pelanggan), LAPORAN DAN CATATAN (Kas harian, Pemasukan & Pengeluaran)
    - Untuk Staf: OPERASIONAL (Pengantar, Presensi), DATA (Pesanan, Agen), LAPORAN DAN CATATAN (Logbook harian)
    - Untuk Admin & Role Lain: Menu lengkap sesuai hak akses
--}}
@php
    $authUser = auth()->user();
    $isStaff = $authUser && method_exists($authUser, 'isStaff') && $authUser->isStaff();
    $isKasir = $authUser && method_exists($authUser, 'isKasir') && $authUser->isKasir();
@endphp
<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-scroll-area">
        <div class="sidebar-logo-area">
            @php
                $appLogoUrl = asset(\App\Models\Setting::getValue('app_logo', 'images/logo-toya-transparan.png'));
            @endphp
            @if($isKasir)
                <div style="font-size:12px;font-weight:700;color:#0f172a;margin-bottom:4px;">{{ $authUser->name }} Kasir</div>
                <a href="{{ route('admin.kasir.index') }}" class="sidebar-brand">
                    <img src="{{ $appLogoUrl }}" alt="TOYA+ Mata Air Pegunungan" class="sidebar-logo-img">
                </a>
            @elseif($isStaff)
                <div style="font-size:12px;font-weight:700;color:#0f172a;margin-bottom:4px;">{{ $authUser->name }} Staf</div>
                <a href="{{ route('admin.orders.index') }}" class="sidebar-brand">
                    <img src="{{ $appLogoUrl }}" alt="TOYA+ Mata Air Pegunungan" class="sidebar-logo-img">
                </a>
            @else
                <a href="{{ route('admin.dashboard') }}" class="sidebar-brand">
                    <img src="{{ $appLogoUrl }}" alt="TOYA+ Mata Air Pegunungan" class="sidebar-logo-img">
                </a>
            @endif
        </div>

        <nav class="sidebar-nav" aria-label="Menu Utama Admin">
            @if($isKasir)
                {{-- KHUSUS KASIR SESUAI MOCKUP REFERENSI --}}

                {{-- 1. GRUP OPERASIONAL --}}
                <div class="sidebar-group" data-group="operasional">
                    <button type="button" class="sidebar-group-header" id="sidebarBtn_operasional" onclick="toggleSidebarGroup('operasional')" aria-expanded="true">
                        <span>OPERASIONAL</span>
                        <svg class="sidebar-group-arrow" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                        </svg>
                    </button>
                    <div class="sidebar-group-items" id="sidebarGroup_operasional">
                        <a href="{{ route('admin.kasir.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.kasir.*', 'admin.daily-cash.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                    <line x1="2" y1="10" x2="22" y2="10"></line>
                                    <line x1="6" y1="15" x2="10" y2="15"></line>
                                </svg>
                                <span>Kasir &amp; Tutup Kas</span>
                            </span>
                        </a>

                        <a href="{{ route('admin.attendance.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.attendance.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="8.5" cy="7" r="4"></circle>
                                    <polyline points="17 11 19 13 23 9"></polyline>
                                </svg>
                                <span>Presensi</span>
                            </span>
                        </a>
                    </div>
                </div>

                {{-- 2. GRUP DATA --}}
                <div class="sidebar-group" data-group="data">
                    <button type="button" class="sidebar-group-header" id="sidebarBtn_data" onclick="toggleSidebarGroup('data')" aria-expanded="true">
                        <span>DATA</span>
                        <svg class="sidebar-group-arrow" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                        </svg>
                    </button>
                    <div class="sidebar-group-items" id="sidebarGroup_data">
                        <a href="{{ route('admin.orders.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                                    <line x1="3" y1="6" x2="21" y2="6"></line>
                                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                                </svg>
                                <span>Pesanan</span>
                            </span>
                            @if(($pendingOrdersCount ?? 0) > 0)
                                <span class="sidebar-badge">{{ $pendingOrdersCount }}</span>
                            @endif
                        </a>

                        <a href="{{ route('admin.customers.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                                <span>Pelanggan</span>
                            </span>
                        </a>
                    </div>
                </div>

            @elseif($isStaff)
                {{-- KHUSUS STAFF SESUAI MOCKUP REFERENSI + PRESENSI --}}

                {{-- 1. GRUP OPERASIONAL --}}
                <div class="sidebar-group" data-group="operasional">
                    <button type="button" class="sidebar-group-header" id="sidebarBtn_operasional" onclick="toggleSidebarGroup('operasional')" aria-expanded="true">
                        <span>OPERASIONAL</span>
                        <svg class="sidebar-group-arrow" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                        </svg>
                    </button>
                    <div class="sidebar-group-items" id="sidebarGroup_operasional">
                        <a href="{{ route('admin.couriers.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.couriers.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="1" y="3" width="15" height="13"></rect>
                                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                    <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                    <circle cx="18.5" cy="18.5" r="2.5"></circle>
                                </svg>
                                <span>Pengantar</span>
                            </span>
                            @if(($pendingDeliveriesCount ?? 0) > 0)
                                <span class="sidebar-badge" style="background:#0284c7;">{{ $pendingDeliveriesCount }}</span>
                            @endif
                        </a>

                        <a href="{{ route('admin.attendance.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.attendance.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="8.5" cy="7" r="4"></circle>
                                    <polyline points="17 11 19 13 23 9"></polyline>
                                </svg>
                                <span>Presensi</span>
                            </span>
                        </a>
                    </div>
                </div>

                {{-- 2. GRUP DATA --}}
                <div class="sidebar-group" data-group="data">
                    <button type="button" class="sidebar-group-header" id="sidebarBtn_data" onclick="toggleSidebarGroup('data')" aria-expanded="true">
                        <span>DATA</span>
                        <svg class="sidebar-group-arrow" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                        </svg>
                    </button>
                    <div class="sidebar-group-items" id="sidebarGroup_data">
                        <a href="{{ route('admin.orders.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                                    <line x1="3" y1="6" x2="21" y2="6"></line>
                                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                                </svg>
                                <span>Pesanan</span>
                            </span>
                            @if(($pendingOrdersCount ?? 0) > 0)
                                <span class="sidebar-badge">{{ $pendingOrdersCount }}</span>
                            @endif
                        </a>

                        <a href="{{ route('admin.agents.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.agents.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 9l1-5h16l1 5"></path>
                                    <path d="M21 9v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9"></path>
                                    <path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"></path>
                                    <line x1="9" y1="15" x2="15" y2="15"></line>
                                </svg>
                                <span>Agen</span>
                            </span>
                            @if(($pendingAgentsCount ?? 0) > 0)
                                <span class="sidebar-badge">{{ $pendingAgentsCount }}</span>
                            @endif
                        </a>
                    </div>
                </div>

            @else
                {{-- Sidebar untuk Admin / Owner, Manager --}}
                <a href="{{ route('admin.dashboard') }}"
                   class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <span class="sidebar-link-content">
                        <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        <span>Dashboard</span>
                    </span>
                </a>

                {{-- 1. GRUP DATA --}}
                <div class="sidebar-group" data-group="data">
                    <button type="button" class="sidebar-group-header" id="sidebarBtn_data" onclick="toggleSidebarGroup('data')" aria-expanded="true">
                        <span>DATA</span>
                        <svg class="sidebar-group-arrow" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                        </svg>
                    </button>
                    <div class="sidebar-group-items" id="sidebarGroup_data">
                        <a href="{{ route('admin.orders.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                                    <line x1="3" y1="6" x2="21" y2="6"></line>
                                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                                </svg>
                                <span>Pesanan</span>
                            </span>
                            @if(($pendingOrdersCount ?? 0) > 0)
                                <span class="sidebar-badge">{{ $pendingOrdersCount }}</span>
                            @endif
                        </a>

                        <a href="{{ route('admin.customers.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                                <span>Pelanggan</span>
                            </span>
                        </a>

                        <a href="{{ route('admin.agents.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.agents.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 9l1-5h16l1 5"></path>
                                    <path d="M21 9v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9"></path>
                                    <path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"></path>
                                    <line x1="9" y1="15" x2="15" y2="15"></line>
                                </svg>
                                <span>Agen</span>
                            </span>
                            @if(($pendingAgentsCount ?? 0) > 0)
                                <span class="sidebar-badge">{{ $pendingAgentsCount }}</span>
                            @endif
                        </a>

                        <a href="{{ route('admin.products-stock.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.products-stock.*', 'admin.products.*', 'admin.catalog.*', 'admin.stock.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                                    <line x1="12" y1="22.08" x2="12" y2="12"></line>
                                </svg>
                                <span>Inventaris galon</span>
                            </span>
                        </a>

                        <a href="{{ route('admin.tank-monitoring.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.tank-monitoring.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                                    <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
                                    <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                                </svg>
                                <span>Monitoring tangki</span>
                            </span>
                        </a>
                    </div>
                </div>

                {{-- 2. GRUP OPERASIONAL --}}
                <div class="sidebar-group" data-group="operasional">
                    <button type="button" class="sidebar-group-header" id="sidebarBtn_operasional" onclick="toggleSidebarGroup('operasional')" aria-expanded="true">
                        <span>OPERASIONAL</span>
                        <svg class="sidebar-group-arrow" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                        </svg>
                    </button>
                    <div class="sidebar-group-items" id="sidebarGroup_operasional">
                        <a href="{{ route('admin.kasir.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.kasir.*', 'admin.daily-cash.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                    <line x1="2" y1="10" x2="22" y2="10"></line>
                                    <line x1="6" y1="15" x2="10" y2="15"></line>
                                </svg>
                                <span>Kasir &amp; Tutup Kas</span>
                            </span>
                        </a>

                        <a href="{{ route('admin.couriers.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.couriers.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="1" y="3" width="15" height="13"></rect>
                                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                    <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                    <circle cx="18.5" cy="18.5" r="2.5"></circle>
                                </svg>
                                <span>Pengantar</span>
                            </span>
                            @if(($pendingDeliveriesCount ?? 0) > 0)
                                <span class="sidebar-badge" style="background:#0284c7;">{{ $pendingDeliveriesCount }}</span>
                            @endif
                        </a>

                        <a href="{{ route('admin.attendance.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.attendance.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="8.5" cy="7" r="4"></circle>
                                    <polyline points="17 11 19 13 23 9"></polyline>
                                </svg>
                                <span>Presensi staff</span>
                            </span>
                        </a>
                    </div>
                </div>

                {{-- 3. GRUP LAPORAN DAN CATATAN --}}
                <div class="sidebar-group" data-group="laporan">
                    <button type="button" class="sidebar-group-header" id="sidebarBtn_laporan" onclick="toggleSidebarGroup('laporan')" aria-expanded="true">
                        <span>LAPORAN DAN CATATAN</span>
                        <svg class="sidebar-group-arrow" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                        </svg>
                    </button>
                    <div class="sidebar-group-items" id="sidebarGroup_laporan">
                        <a href="{{ route('admin.reports.index') }}"
                           class="sidebar-link {{ (request()->routeIs('admin.reports.*', 'admin.finance.*') && request('section') !== 'pengeluaran') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="20" x2="18" y2="10"></line>
                                    <line x1="12" y1="20" x2="12" y2="4"></line>
                                    <line x1="6" y1="20" x2="6" y2="14"></line>
                                </svg>
                                <span>Laporan</span>
                            </span>
                        </a>

                        <a href="{{ route('admin.expenses.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.expenses.*', 'admin.incomes.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M7 16V4m0 0L3 8m4-4l4 4m6 4v12m0 0l4-4m-4 4l-4-4"></path>
                                </svg>
                                <span>Pemasukan &amp; pengeluaran</span>
                            </span>
                        </a>

                        <a href="{{ route('admin.import-export.index') }}"
                           class="sidebar-link {{ request()->routeIs('admin.import-export.*') ? 'active' : '' }}">
                            <span class="sidebar-link-content">
                                <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                <span>Impor / ekspor</span>
                            </span>
                        </a>
                    </div>
                </div>
            @endif
        </nav>
    </div>

    <div class="sidebar-bottom">
        @if($isKasir)
            <div style="padding:10px 12px;margin-bottom:6px;border-top:1px solid #dbeafe;">
                <div style="font-size:13px;font-weight:700;color:#0f172a;line-height:1.3;">{{ $authUser->name }}</div>
                <div style="font-size:11.5px;color:#0369a1;font-weight:600;">Kasir</div>
            </div>
            <div style="display:flex;align-items:center;gap:6px;margin-top:2px;">
                <a href="{{ url('/') }}"
                   target="_blank"
                   rel="noopener"
                   class="sidebar-link"
                   style="flex:1;justify-content:center;padding:7px 8px;font-size:11.5px;font-weight:600;background:#ffffff;border:1px solid #cbd5e1;color:#1d4ed8;white-space:nowrap;"
                   title="Buka Website Pemesanan Pelanggan">
                    <span class="sidebar-link-content" style="gap:5px;">
                        <svg class="sidebar-link-icon" style="width:14px;height:14px;color:#1d4ed8;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="2" y1="12" x2="22" y2="12"></line>
                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                        </svg>
                        <span>Web</span>
                    </span>
                </a>
                <form action="{{ route('admin.logout') }}" method="POST" style="flex:1;margin:0;">
                    @csrf
                    <button type="submit" class="sidebar-logout-btn" style="justify-content:center;padding:7px 8px;font-size:11.5px;border:1px solid #e2e8f0;background:#ffffff;white-space:nowrap;">
                        <span class="sidebar-link-content" style="gap:5px;">
                            <svg class="sidebar-link-icon" style="width:14px;height:14px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                <polyline points="16 17 21 12 16 7"></polyline>
                                <line x1="21" y1="12" x2="9" y2="12"></line>
                            </svg>
                            <span>Keluar</span>
                        </span>
                    </button>
                </form>
            </div>
        @elseif($isStaff)
            <div style="padding:10px 12px;margin-bottom:6px;border-top:1px solid #dbeafe;">
                <div style="font-size:13px;font-weight:700;color:#0f172a;line-height:1.3;">{{ $authUser->name }}</div>
                <div style="font-size:11.5px;color:#0369a1;font-weight:600;">Staf Pengantar</div>
            </div>
            <div style="display:flex;align-items:center;gap:6px;margin-top:2px;">
                <a href="{{ url('/') }}"
                   target="_blank"
                   rel="noopener"
                   class="sidebar-link"
                   style="flex:1;justify-content:center;padding:7px 8px;font-size:11.5px;font-weight:600;background:#ffffff;border:1px solid #cbd5e1;color:#1d4ed8;white-space:nowrap;"
                   title="Buka Website Pemesanan Pelanggan">
                    <span class="sidebar-link-content" style="gap:5px;">
                        <svg class="sidebar-link-icon" style="width:14px;height:14px;color:#1d4ed8;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="2" y1="12" x2="22" y2="12"></line>
                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                        </svg>
                        <span>Web</span>
                    </span>
                </a>
                <form action="{{ route('admin.logout') }}" method="POST" style="flex:1;margin:0;">
                    @csrf
                    <button type="submit" class="sidebar-logout-btn" style="justify-content:center;padding:7px 8px;font-size:11.5px;border:1px solid #e2e8f0;background:#ffffff;white-space:nowrap;">
                        <span class="sidebar-link-content" style="gap:5px;">
                            <svg class="sidebar-link-icon" style="width:14px;height:14px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                <polyline points="16 17 21 12 16 7"></polyline>
                                <line x1="21" y1="12" x2="9" y2="12"></line>
                            </svg>
                            <span>Keluar</span>
                        </span>
                    </button>
                </form>
            </div>
        @else
            <a href="{{ route('admin.settings.index') }}"
               class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}"
               style="margin-bottom:4px;font-size:12.5px;">
                <span class="sidebar-link-content">
                    <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                    </svg>
                    <span>Pengaturan</span>
                </span>
            </a>
            @if(isset($authUser))
                <a href="{{ route('admin.profile') }}"
                   class="sidebar-link {{ request()->routeIs('admin.profile') ? 'active' : '' }}"
                   style="margin-bottom:4px;font-size:12.5px;"
                   title="Profil & Ganti Password">
                    <span class="sidebar-link-content">
                        <svg class="sidebar-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $authUser->name }}</span>
                    </span>
                </a>
            @endif
            <div style="display:flex;align-items:center;gap:6px;margin-top:2px;">
                <a href="{{ url('/') }}"
                   target="_blank"
                   rel="noopener"
                   class="sidebar-link"
                   style="flex:1;justify-content:center;padding:7px 8px;font-size:11.5px;font-weight:600;background:#ffffff;border:1px solid #cbd5e1;color:#1d4ed8;white-space:nowrap;"
                   title="Buka Website Pemesanan Pelanggan">
                    <span class="sidebar-link-content" style="gap:5px;">
                        <svg class="sidebar-link-icon" style="width:14px;height:14px;color:#1d4ed8;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="2" y1="12" x2="22" y2="12"></line>
                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                        </svg>
                        <span>Web</span>
                    </span>
                </a>
                <form action="{{ route('admin.logout') }}" method="POST" style="flex:1;margin:0;">
                    @csrf
                    <button type="submit" class="sidebar-logout-btn" style="justify-content:center;padding:7px 8px;font-size:11.5px;border:1px solid #e2e8f0;background:#ffffff;white-space:nowrap;">
                        <span class="sidebar-link-content" style="gap:5px;">
                            <svg class="sidebar-link-icon" style="width:14px;height:14px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                <polyline points="16 17 21 12 16 7"></polyline>
                                <line x1="21" y1="12" x2="9" y2="12"></line>
                            </svg>
                            <span>Keluar</span>
                        </span>
                    </button>
                </form>
            </div>
        @endif
    </div>
</aside>
