<header class="admin-header {{ request()->routeIs('admin.*') ? 'is-dashboard-header' : '' }}">
    <div class="header-left">
        <button type="button" class="mobile-menu-btn" onclick="toggleAdminSidebar()" aria-label="Buka Menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
    </div>

    <div class="header-right">
        {{-- Tombol Cepat Beralih Peran (khusus Admin) & Keluar --}}
        <div style="display:flex;align-items:center;gap:8px;">
            @if(($authUser && $authUser->isAdmin()) || session('role_switch_from_admin') === true)
                @php
                    $switchStaffUsers = collect();
                    $switchManagerUsers = collect();
                    $switchKasirUsers = collect();
                    try {
                        if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                            $switchStaffUsers = \App\Models\User::where('role', 'staff')->where('is_active', true)->orderBy('id')->get(['id', 'name']);
                            $switchManagerUsers = \App\Models\User::where('role', 'manager')->where('is_active', true)->orderBy('id')->get(['id', 'name']);
                            $switchKasirUsers = \App\Models\User::where('role', 'kasir')->where('is_active', true)->orderBy('id')->get(['id', 'name']);
                        }
                    } catch (\Throwable) {
                    }
                @endphp
                <form action="{{ route('admin.switch-role') }}" method="POST" style="margin:0;display:inline-flex;" data-no-loading="true">
                    @csrf
                    <select name="target_role" onchange="this.form.submit()" style="height:34px;padding:0 26px 0 10px;border:1px solid #cbd5e1;border-radius:8px;background:#ffffff;font-size:12.5px;font-weight:600;color:#1e293b;cursor:pointer;">
                        <option value="owner" {{ ($authUser?->isAdmin()) ? 'selected' : '' }}>Ganti ke Admin</option>
                        @forelse($switchStaffUsers as $stafAcc)
                            <option value="user:{{ $stafAcc->id }}" {{ ($authUser?->id === $stafAcc->id) ? 'selected' : '' }}>
                                Ganti ke Pengantar {{ $loop->iteration }} ({{ $stafAcc->name }})
                            </option>
                        @empty
                            <option value="staff" {{ ($authUser?->isStaff()) ? 'selected' : '' }}>Ganti ke Pengantar 1</option>
                        @endforelse
                        @if($switchManagerUsers->count() > 1)
                            @foreach($switchManagerUsers as $mgrAcc)
                                <option value="user:{{ $mgrAcc->id }}" {{ ($authUser?->id === $mgrAcc->id) ? 'selected' : '' }}>
                                    Ganti ke Manager {{ $loop->iteration }} ({{ $mgrAcc->name }})
                                </option>
                            @endforeach
                        @else
                            <option value="manager" {{ ($authUser?->isManager()) ? 'selected' : '' }}>Ganti ke Manager</option>
                        @endif
                        @if($switchKasirUsers->count() > 1)
                            @foreach($switchKasirUsers as $kasirAcc)
                                <option value="user:{{ $kasirAcc->id }}" {{ ($authUser?->id === $kasirAcc->id) ? 'selected' : '' }}>
                                    Ganti ke Kasir {{ $loop->iteration }} ({{ $kasirAcc->name }})
                                </option>
                            @endforeach
                        @else
                            <option value="kasir" {{ ($authUser?->isKasir()) ? 'selected' : '' }}>Ganti ke Kasir</option>
                        @endif
                    </select>
                </form>
            @endif

            <form action="{{ route('admin.logout') }}" method="POST" style="margin:0;display:inline-flex;">
                @csrf
                <button type="submit" style="height:34px;padding:0 14px;border:1px solid #cbd5e1;border-radius:8px;background:#ffffff;font-size:12.5px;font-weight:600;color:#0f172a;cursor:pointer;transition:all 0.15s ease;" title="Keluar / Logout">
                    Keluar
                </button>
            </form>
        </div>

        @if(($pendingOrdersCount ?? 0) > 0)
            <a href="{{ route('admin.orders.index', ['status' => 'menunggu_konfirmasi']) }}"
               class="header-notif-pill"
               title="Pesanan Baru Menunggu Konfirmasi">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="8" cy="21" r="1"></circle>
                    <circle cx="19" cy="21" r="1"></circle>
                    <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                </svg>
                <span>{{ $pendingOrdersCount }} Baru</span>
            </a>
        @endif

        <div class="user-menu-wrapper" style="position:relative;">
            <button type="button" class="user-avatar-btn" id="userMenuBtn" onclick="toggleUserDropdown(event)" aria-label="Menu Admin" aria-expanded="false">
                <div class="user-avatar-circle">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 1 1 9 0 4.5 4.5 0 0 1-9 0ZM3.751 20.105a8.25 8.25 0 0 1 16.498 0 .75.75 0 0 1-.437.695A18.683 18.683 0 0 1 12 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 0 1-.437-.695Z" clip-rule="evenodd" />
                    </svg>
                </div>
                <svg class="chevron-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
            </button>

            <div class="user-dropdown-menu" id="userDropdownMenu" style="display:none;">
                <div class="dropdown-header">
                    <div class="dropdown-user-name">{{ $authUser->name ?? 'Admin TOYA' }}</div>
                    <div class="dropdown-user-role">
                        {{ isset($authUser) && method_exists($authUser, 'roleLabel') ? $authUser->roleLabel() : 'Administrator' }}
                    </div>
                </div>
                <div class="dropdown-divider"></div>
                <a href="{{ route('admin.profile') }}" class="dropdown-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <span>Profil & Password</span>
                </a>
                @if(isset($authUser) && ($authUser->isAdmin() || $authUser->isOwner() || $authUser->isManager()))
                    <a href="{{ route('admin.settings.index') }}" class="dropdown-item">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="3"></circle>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                        </svg>
                        <span>Pengaturan Toko</span>
                    </a>
                @endif
                <div class="dropdown-divider"></div>
                <form action="{{ route('admin.logout') }}" method="POST" style="margin:0;">
                    @csrf
                    <button type="submit" class="dropdown-item dropdown-logout-btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        <span>Keluar (Logout)</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
