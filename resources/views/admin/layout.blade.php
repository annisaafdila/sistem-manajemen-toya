<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — Admin TOYA+</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --primary-soft: #ebf3fe;
            --primary-subtle: #eff6ff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --text-light: #94a3b8;
            --bg-page: #f8fafc;
            --bg-card: #ffffff;
            --border: #f1f5f9;
            --border-strong: #e2e8f0;
            --radius-sm: 6px;
            --radius-md: 8px;
            --radius-lg: 10px;
            --radius-xl: 12px;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.03);
            --shadow-card: 0 1px 3px 0 rgba(15, 23, 42, 0.03), 0 1px 2px -1px rgba(15, 23, 42, 0.02);
            --shadow-dropdown: 0 10px 25px -5px rgba(15, 23, 42, 0.08), 0 8px 10px -6px rgba(15, 23, 42, 0.04);
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-page);
            color: var(--text-main);
            font-size: 13px;
            line-height: 1.45;
            min-height: 100vh;
            font-variant-numeric: tabular-nums;
            -webkit-font-smoothing: antialiased;
        }
        a { text-decoration: none; color: inherit; }

        .sr-only {
            position: absolute !important;
            width: 1px !important;
            height: 1px !important;
            padding: 0 !important;
            margin: -1px !important;
            overflow: hidden !important;
            clip: rect(0, 0, 0, 0) !important;
            white-space: nowrap !important;
            border: 0 !important;
        }

        /* Struktur Layout Utama */
        .admin-layout {
            display: flex;
            min-height: 100vh;
            background: var(--bg-page);
        }

        /* Sidebar Kiri - Tampilan Minimalis Bersih & Berkelompok dengan Background Biru Muda */
        .admin-sidebar {
            width: 216px;
            background: #f0f7ff;
            border-right: 1px solid #d0e3f8;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex-shrink: 0;
            position: sticky;
            top: 0;
            height: 100vh;
            padding: 18px 12px;
            box-sizing: border-box;
            z-index: 50;
        }
        .sidebar-scroll-area {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 2px;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }
        .sidebar-scroll-area::-webkit-scrollbar {
            width: 4px;
        }
        .sidebar-scroll-area::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        .sidebar-scroll-area::-webkit-scrollbar-track {
            background: transparent;
        }
        .sidebar-logo-area {
            padding: 4px 10px 14px 10px;
        }
        .sidebar-brand {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
        }
        .sidebar-logo-img {
            height: 42px;
            width: auto;
            max-width: 150px;
            object-fit: contain;
            display: block;
        }
        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .sidebar-group {
            margin-top: 10px;
        }
        .sidebar-group-header {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: transparent;
            border: none;
            padding: 8px 10px 4px 10px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: #0369a1;
            cursor: pointer;
            font-family: inherit;
            text-align: left;
            transition: color 0.15s ease;
        }
        .sidebar-group-header:hover {
            color: #0284c7;
        }
        .sidebar-group-arrow {
            width: 12px;
            height: 12px;
            color: #0284c7;
            transition: transform 0.2s ease;
            flex-shrink: 0;
        }
        .sidebar-group-header.collapsed .sidebar-group-arrow {
            transform: rotate(-90deg);
        }
        .sidebar-group-items {
            display: flex;
            flex-direction: column;
            gap: 2px;
            margin-top: 2px;
        }
        .sidebar-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            color: #334155;
            transition: all 0.15s ease;
        }
        .sidebar-link:hover {
            background: #e0f2fe;
            color: #0284c7;
        }
        .sidebar-link.active {
            background: #ffffff;
            color: #0284c7;
            box-shadow: 0 1px 3px rgba(2, 132, 199, 0.12);
            font-weight: 700;
        }
        .sidebar-link-content {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            min-width: 0;
        }
        .sidebar-link-icon {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            color: #64748b;
            transition: color 0.15s ease, transform 0.15s ease;
        }
        .sidebar-link:hover .sidebar-link-icon {
            color: #0284c7;
            transform: scale(1.06);
        }
        .sidebar-link.active .sidebar-link-icon {
            color: #0284c7;
        }
        .sidebar-badge {
            background: #0284c7;
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 999px;
        }
        .sidebar-bottom {
            padding-top: 10px;
            border-top: 1px solid #dbeafe;
        }
        .sidebar-logout-btn {
            width: 100%;
            display: flex;
            align-items: center;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 500;
            color: #64748b;
            background: transparent;
            border: none;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.15s ease;
            text-align: left;
        }
        .sidebar-logout-btn:hover {
            background: #fef2f2;
            color: #dc2626;
        }
        .sidebar-logout-btn .sidebar-link-icon {
            color: #94a3b8;
        }
        .sidebar-logout-btn:hover .sidebar-link-icon {
            color: #dc2626;
        }

        /* Kolom Konten & Header Atas */
        .admin-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .admin-header {
            padding: 16px 28px 8px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: transparent;
        }
        @media (min-width: 901px) {
            .admin-header.is-dashboard-header {
                display: none;
            }
            .admin-main.is-dashboard-main {
                padding-top: 24px;
            }
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .mobile-menu-btn {
            display: none;
            padding: 6px 8px;
            background: #ffffff;
            border: 1px solid var(--border-strong);
            border-radius: 8px;
            color: #0f172a;
            cursor: pointer;
        }
        .mobile-menu-btn svg {
            width: 18px;
            height: 18px;
        }
        .header-greeting {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.2px;
            line-height: 1.2;
        }
        .header-subgreeting {
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
            margin-top: 2px;
        }
        .header-right {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .header-notif-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            border-radius: 999px;
            color: #2563eb;
            font-size: 11.5px;
            font-weight: 600;
        }
        .header-notif-pill svg {
            width: 14px;
            height: 14px;
        }
        .user-avatar-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px;
            background: transparent;
            border: none;
            cursor: pointer;
            border-radius: 999px;
        }
        .user-avatar-circle {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #e2e8f0;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.15s ease;
        }
        .user-avatar-circle svg {
            width: 16px;
            height: 16px;
        }
        .user-avatar-btn:hover .user-avatar-circle {
            background: #cbd5e1;
        }
        .chevron-icon {
            color: #64748b;
            transition: transform 0.2s ease;
            width: 12px;
            height: 12px;
        }
        .user-dropdown-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 6px);
            width: 200px;
            background: #ffffff;
            border: 1px solid var(--border-strong);
            border-radius: 12px;
            box-shadow: var(--shadow-dropdown);
            padding: 6px;
            z-index: 100;
        }
        .dropdown-header {
            padding: 8px 10px 6px;
        }
        .dropdown-user-name {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
        }
        .dropdown-user-role {
            font-size: 11px;
            color: #64748b;
            margin-top: 1px;
        }
        .dropdown-divider {
            height: 1px;
            background: var(--border);
            margin: 5px 0;
        }
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 7px 10px;
            border-radius: 7px;
            font-size: 12.5px;
            font-weight: 500;
            color: #334155;
            transition: background 0.15s ease;
        }
        .dropdown-item svg {
            width: 14px;
            height: 14px;
        }
        .dropdown-item:hover {
            background: #f8fafc;
            color: #0f172a;
        }
        .dropdown-logout-btn {
            width: 100%;
            border: none;
            background: transparent;
            font-family: inherit;
            cursor: pointer;
            text-align: left;
            color: #dc2626;
        }
        .dropdown-logout-btn:hover {
            background: #fef2f2;
            color: #b91c1c;
        }

        /* Area Konten Utama */
        .admin-main {
            flex: 1;
            padding: 12px 28px 32px 28px;
            max-width: 100%;
            width: 100%;
            box-sizing: border-box;
        }
        .page-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }
        .page-title {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.2px;
        }
        .page-subtitle {
            font-size: 12px;
            color: #64748b;
            margin-top: 2px;
        }

        /* 4 Kartu Statistik Atas Sesuai Gambar */
        .stats-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 14px;
        }
        .stat-card-clean {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 14px 16px;
            box-shadow: var(--shadow-card);
            display: flex;
            flex-direction: column;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .stat-card-clean:hover {
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        }
        .stat-card-icon {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 8px;
        }
        .stat-card-icon svg {
            width: 18px;
            height: 18px;
        }
        .bg-blue-soft { background: #eff6ff; }
        .text-blue { color: #2563eb; }
        .bg-mint-soft { background: #ecfdf5; }
        .text-mint { color: #10b981; }
        .bg-purple-soft { background: #f5f3ff; }
        .text-purple { color: #8b5cf6; }
        .bg-orange-soft { background: #fff7ed; }
        .text-orange { color: #f97316; }

        .stat-card-value {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.15;
            letter-spacing: -0.3px;
            margin-bottom: 2px;
        }
        .stat-card-label {
            font-size: 11.5px;
            font-weight: 500;
            color: #64748b;
        }

        /* Kartu Pesanan Terbaru Sesuai Gambar */
        .recent-orders-card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 16px 18px;
            box-shadow: var(--shadow-card);
        }
        .view-all-link {
            font-size: 12.5px;
            font-weight: 600;
            color: #2563eb;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: gap 0.15s ease;
        }
        .view-all-link:hover {
            gap: 6px;
        }
        .empty-state-modern {
            padding: 24px 16px 28px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .empty-state-illustration {
            margin-bottom: 6px;
        }
        .empty-state-text {
            font-size: 12.5px;
            font-weight: 500;
            color: #64748b;
        }

        /* Kartu & Grid Umum */
        .card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 14px 18px;
            margin-bottom: 14px;
            box-shadow: var(--shadow-card);
        }
        .card-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 10px;
        }
        .card-title {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.2px;
        }
        .grid-5 {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            margin-bottom: 12px;
        }
        .grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 12px;
        }
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 12px;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 12px;
        }

        /* Kartu Mini Sekunder */
        .stat-card-mini {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 10px 12px;
            box-shadow: var(--shadow-card);
        }
        .stat-mini-label {
            font-size: 11px;
            font-weight: 500;
            color: #64748b;
            margin-bottom: 3px;
        }
        .stat-mini-value {
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
        }
        .stat-mini-note {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 2px;
        }

        /* Kartu Statistik Klasik Kompatibel */
        .stat-card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 12px 14px;
            box-shadow: var(--shadow-card);
        }
        .stat-card-highlight {
            border-color: #bfdbfe;
            background: #f8fafc;
        }
        .stat-label {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 4px;
        }
        .stat-value {
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
        }
        .stat-note {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 3px;
        }

        /* Tombol Modern */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: 6px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid transparent;
            cursor: pointer;
            min-height: 32px;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .btn:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }
        .btn-sm {
            padding: 3px 8px;
            font-size: 11px;
            min-height: 25px;
            border-radius: 5px;
        }
        .btn-primary {
            background: #2563eb;
            color: #ffffff;
        }
        .btn-primary:hover:not(:disabled) {
            background: #1d4ed8;
        }
        .btn-teal, .btn-success, .btn-wa {
            background: #0d9488;
            color: #ffffff;
        }
        .btn-teal:hover:not(:disabled), .btn-success:hover:not(:disabled), .btn-wa:hover:not(:disabled) {
            background: #0f766e;
        }
        .btn-warning {
            background: #d97706;
            color: #ffffff;
        }
        .btn-warning:hover:not(:disabled) {
            background: #b45309;
        }
        .btn-danger {
            background: #dc2626;
            color: #ffffff;
        }
        .btn-danger:hover:not(:disabled) {
            background: #b91c1c;
        }
        .btn-outline {
            background: #ffffff;
            border-color: #cbd5e1;
            color: #334155;
        }
        .btn-outline:hover:not(:disabled) {
            background: #f8fafc;
            border-color: #94a3b8;
        }

        /* Badge Status Pesanan Bersih */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 600;
            white-space: nowrap;
        }
        .badge-baru { background: #fef3c7; color: #92400e; }
        .badge-dikonfirmasi { background: #e0f2fe; color: #0369a1; }
        .badge-diproses { background: #e0e7ff; color: #4338ca; }
        .badge-dikirim { background: #f3e8ff; color: #7e22ce; }
        .badge-selesai { background: #dcfce7; color: #15803d; }
        .badge-dibatalkan { background: #fee2e2; color: #b91c1c; }
        .badge-lunas { background: #dcfce7; color: #15803d; }
        .badge-belum { background: #fee2e2; color: #b91c1c; }

        /* Form & Input */
        .form-group { margin-bottom: 10px; }
        .form-label {
            display: block;
            font-size: 11.5px;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .form-control {
            width: 100%;
            padding: 5px 9px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            font-family: inherit;
            font-size: 12px;
            color: #0f172a;
            background: #ffffff;
            min-height: 32px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .form-control:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        textarea.form-control { min-height: 64px; resize: vertical; }

        /* Tabel Data Bersih */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }
        table.admin-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        table.admin-table th {
            text-align: left;
            padding: 7px 10px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            white-space: nowrap;
        }
        table.admin-table td {
            padding: 7px 10px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #334155;
        }
        table.admin-table tbody tr:hover td {
            background: #f8fafc;
        }

        /* Empty State */
        .empty-state {
            padding: 20px 14px;
            text-align: center;
            color: #64748b;
            font-size: 12.5px;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
        }

        /* Alert */
        .alert {
            padding: 8px 12px;
            border-radius: 8px;
            margin-bottom: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .alert-warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }

        /* Modal Konfirmasi */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(2px);
            z-index: 200;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .modal-card {
            background: #ffffff;
            border-radius: 12px;
            max-width: 400px;
            width: 100%;
            padding: 18px;
            box-shadow: var(--shadow-dropdown);
            border: 1px solid #e2e8f0;
        }
        .modal-title {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .modal-message {
            font-size: 12.5px;
            color: #64748b;
            margin-bottom: 16px;
            line-height: 1.45;
        }
        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        /* Pagination */
        nav[role="navigation"] svg { width: 14px; height: 14px; vertical-align: middle; }
        nav[role="navigation"] {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 12px;
            color: #64748b;
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(2px);
            z-index: 90;
        }
        .sidebar-overlay.open { display: block; }

        /* Bilah Navigasi Bawah Layar HP (Mobile Bottom Bar) */
        .mobile-bottom-bar {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 60px;
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            z-index: 85;
            box-shadow: 0 -3px 12px rgba(15, 23, 42, 0.06);
            align-items: center;
            justify-content: space-around;
            padding: 0 4px;
            padding-bottom: env(safe-area-inset-bottom, 0);
        }
        .mbb-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 3px;
            height: 100%;
            text-decoration: none;
            color: #64748b;
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 4px 2px;
            font-family: inherit;
            position: relative;
            transition: color 0.15s ease;
            -webkit-tap-highlight-color: transparent;
        }
        .mbb-item:hover, .mbb-item:focus {
            color: #1d6fe8;
            outline: none;
        }
        .mbb-item.active {
            color: #1d6fe8;
            font-weight: 700;
        }
        .mbb-icon-wrapper {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
        }
        .mbb-icon {
            width: 20px;
            height: 20px;
        }
        .mbb-label {
            font-size: 11px;
            font-weight: 600;
            line-height: 1.1;
            text-align: center;
            white-space: nowrap;
        }
        .mbb-badge {
            position: absolute;
            top: -3px;
            right: -7px;
            min-width: 15px;
            height: 15px;
            border-radius: 999px;
            background: #ef4444;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 3px;
            box-shadow: 0 0 0 1.5px #ffffff;
        }

        /* Responsif */
        @media (max-width: 1100px) {
            .stats-grid-4 { grid-template-columns: repeat(2, 1fr); }
            .grid-5 { grid-template-columns: repeat(3, 1fr); }
            .grid-4 { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 900px) {
            .grid-3, .grid-2 { grid-template-columns: 1fr; }
            .mobile-menu-btn { display: inline-flex; }
            .admin-sidebar {
                position: fixed;
                left: 0;
                top: 0;
                bottom: 0;
                z-index: 100;
                background: #f0f7ff;
                transform: translateX(-100%);
                transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
                box-shadow: 4px 0 24px rgba(0, 0, 0, 0.08);
            }
            .admin-sidebar.open { transform: translateX(0); }
            .admin-header { padding: 12px 16px 8px 16px; }
            .admin-main { padding: 8px 16px 82px 16px; }
            .mobile-bottom-bar { display: flex !important; }
        }
        @media (max-width: 768px) {
            html, body, .admin-layout, .admin-body, .admin-main {
                max-width: 100vw;
                overflow-x: clip;
            }
            .admin-main {
                padding: 10px 12px 84px 12px !important;
            }
            .stats-grid-4,
            .cust-kpi-grid,
            .courier-kpi-grid,
            .tank-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 8px !important;
            }
        }
        @media (max-width: 576px) {
            .grid-5, .grid-4 { grid-template-columns: 1fr; }
            .form-control { font-size: 13px; }
            .header-greeting { font-size: 16px; }
        }
    </style>
</head>
<body>
    @php
        $authUser = auth()->user();
        $pendingOrdersCount = 0;
        $pendingAgentsCount = 0;
        $pendingDeliveriesCount = 0;
        try {
            $pendingOrdersCount = \App\Models\Order::where('status', 'menunggu_konfirmasi')->count();
        } catch (\Throwable $e) {}
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('orders') && \Illuminate\Support\Facades\Schema::hasColumn('orders', 'courier_name')) {
                $pendingDeliveriesCount = \App\Models\Order::where('delivery_method', 'diantar')
                    ->whereIn('status', ['menunggu_konfirmasi', 'dikonfirmasi', 'diproses', 'dikirim'])
                    ->where(function ($q): void {
                        $q->whereNull('courier_name')
                            ->orWhere('courier_name', '')
                            ->orWhere('courier_name', 'Belum ditentukan');
                    })
                    ->count();
            }
        } catch (\Throwable) {
        }
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('agent_registrations')) {
                $pendingAgentsCount = \App\Models\AgentRegistration::where('status', 'menunggu_verifikasi')->count();
            }
        } catch (\Throwable $e) {}
    @endphp

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleAdminSidebar()"></div>

    <div class="admin-layout">
        @include('komponen.sidebar')

        <div class="admin-body">
            @include('admin.partials.header')

            <main class="admin-main {{ request()->routeIs('admin.*') ? 'is-dashboard-main' : '' }}">
                @if(session('success'))
                    <div class="alert alert-success" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                        <span>{{ session('success') }}</span>
                        @if(session('imported_expense_url'))
                            <a href="{{ session('imported_expense_url') }}"
                               style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:7px;background:#059669;color:#ffffff;font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap;">
                                Buka Kas Harian (Pengeluaran) &rarr;
                            </a>
                        @elseif(session('imported_report_url'))
                            <a href="{{ session('imported_report_url') }}"
                               style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:7px;background:#059669;color:#ffffff;font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap;">
                                Lihat di Laporan &rarr;
                            </a>
                        @endif
                    </div>
                @endif
                @if(session('error'))
                    <div class="alert alert-error">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-error">
                        <div style="font-weight:700;margin-bottom:4px;">Periksa kembali input Anda:</div>
                        <ul style="padding-left:18px;">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Bilah Navigasi Bawah di Layar HP (Mobile Bottom Bar) --}}
    @include('admin.partials.bottom-nav')

    @include('admin.partials.confirm-modal')

    <script>
        function toggleSidebarGroup(groupName) {
            const el = document.getElementById('sidebarGroup_' + groupName);
            if (!el) return;
            const btn = document.getElementById('sidebarBtn_' + groupName);
            const isHidden = el.style.display === 'none';
            el.style.display = isHidden ? 'flex' : 'none';
            if (btn) {
                btn.classList.toggle('collapsed', !isHidden);
                btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            }
            try {
                localStorage.setItem('sidebar_group_' + groupName, isHidden ? 'open' : 'closed');
            } catch (e) {}
        }

        // Restore status collapse sidebar group
        document.addEventListener('DOMContentLoaded', function () {
            ['data', 'operasional', 'laporan'].forEach(function (groupName) {
                const el = document.getElementById('sidebarGroup_' + groupName);
                if (!el) return;
                const hasActive = el.querySelector('.sidebar-link.active') !== null;
                const btn = document.getElementById('sidebarBtn_' + groupName);
                if (hasActive) {
                    el.style.display = 'flex';
                    if (btn) {
                        btn.classList.remove('collapsed');
                        btn.setAttribute('aria-expanded', 'true');
                    }
                    return;
                }
                try {
                    const state = localStorage.getItem('sidebar_group_' + groupName);
                    if (state === 'closed') {
                        el.style.display = 'none';
                        if (btn) {
                            btn.classList.add('collapsed');
                            btn.setAttribute('aria-expanded', 'false');
                        }
                    }
                } catch (e) {}
            });
        });

        function toggleAdminSidebar() {
            document.getElementById('adminSidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('open');
        }

        function toggleUserDropdown(event) {
            if (event) event.stopPropagation();
            const menu = document.getElementById('userDropdownMenu');
            const isShown = menu.style.display === 'block';
            menu.style.display = isShown ? 'none' : 'block';
            const btn = document.getElementById('userMenuBtn');
            btn.setAttribute('aria-expanded', !isShown);
        }

        // Tutup dropdown saat klik di luar
        document.addEventListener('click', function(e) {
            const menu = document.getElementById('userDropdownMenu');
            const btn = document.getElementById('userMenuBtn');
            if (menu && menu.style.display === 'block') {
                if (!menu.contains(e.target) && !btn.contains(e.target)) {
                    menu.style.display = 'none';
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                }
            }
        });

        let targetConfirmForm = null;

        function openConfirmModal(formElement, title, message) {
            targetConfirmForm = formElement;
            document.getElementById('confirmModalTitle').textContent = title || 'Konfirmasi Tindakan';
            document.getElementById('confirmModalMessage').textContent = message || 'Apakah Anda yakin ingin melanjutkan?';
            document.getElementById('confirmModalBackdrop').style.display = 'flex';
        }

        function closeConfirmModal() {
            targetConfirmForm = null;
            document.getElementById('confirmModalBackdrop').style.display = 'none';
        }

        document.getElementById('confirmModalSubmitBtn').addEventListener('click', function () {
            if (targetConfirmForm) {
                this.disabled = true;
                this.textContent = 'Memproses...';
                targetConfirmForm.submit();
            }
        });

        // Loading state saat form disubmit
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || form.hasAttribute('data-no-loading')) return;
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;
                submitBtn.dataset.originalText = submitBtn.textContent;
                submitBtn.textContent = 'Memproses...';
            }
        });
    </script>
</body>
</html>
