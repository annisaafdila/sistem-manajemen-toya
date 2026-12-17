<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — TOYA+</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            -webkit-font-smoothing: antialiased;
        }
        .login-container {
            background: #ffffff;
            width: 100%;
            max-width: 420px;
            border-radius: 20px;
            padding: 36px 32px;
            border: 1px solid #f1f5f9;
            box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05);
        }
        .brand {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 26px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
            margin-bottom: 4px;
            text-align: center;
        }
        .brand span {
            color: #2563eb;
        }
        .subtitle {
            font-size: 13.5px;
            color: #64748b;
            margin-bottom: 24px;
            text-align: center;
        }
        .form-group { margin-bottom: 16px; }
        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 6px;
        }
        input[type="email"], input[type="password"] {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-family: inherit;
            font-size: 14px;
            min-height: 42px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        .btn-submit {
            width: 100%;
            padding: 11px 16px;
            background: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            min-height: 44px;
            margin-top: 8px;
            transition: background 0.15s ease;
        }
        .btn-submit:hover {
            background: #1d4ed8;
        }
        .alert {
            padding: 11px 14px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 16px;
        }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .cred-box {
            margin-top: 20px;
            padding: 12px 14px;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            border-radius: 12px;
            font-size: 12.5px;
            color: #1e40af;
            line-height: 1.6;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: #2563eb;
            font-weight: 600;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="brand">TOYA<span>+</span></div>
        <p class="subtitle">Masuk ke Panel Administrasi TOYA+</p>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('admin.login.submit') }}" method="POST" id="loginForm">
            @csrf
            <div class="form-group">
                <label for="email">Email Admin</label>
                <input type="email" id="email" name="email" value="{{ old('email', 'admin@toya.id') }}" required autofocus placeholder="admin@toya.id">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" value="admin123" required placeholder="Masukkan password">
            </div>

            <div class="form-group" style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" id="remember" name="remember" value="1">
                <label for="remember" style="margin:0;font-weight:400;color:#64748b;">Ingat sesi masuk saya</label>
            </div>

            <button type="submit" class="btn-submit" id="loginSubmitBtn">Masuk</button>
        </form>

        <div class="cred-box">
            <strong style="display:block;margin-bottom:8px;font-size:13px;color:#1e3a8a;">Akun Login 4 Role TOYA+:</strong>
            <div style="margin-bottom:6px;">
                <span style="font-weight:700;color:#1e3a8a;">1. Admin (Akses Penuh):</span><br>
                Email: <code>admin@toyaplus.id</code> <i>(atau <code>admin@toya.id</code> / <code>owner@toyaplus.id</code>)</i><br>
                Password: <code>admin123</code>
            </div>
            <div style="margin-bottom:6px;">
                <span style="font-weight:700;color:#1e3a8a;">2. Manager (Monitoring / Read-Only):</span><br>
                Email: <code>manager@toyaplus.id</code><br>
                Password: <code>manager123</code>
            </div>
            <div style="margin-bottom:6px;">
                <span style="font-weight:700;color:#1e3a8a;">3. Staff (Operasional &amp; Gudang):</span><br>
                Email: <code>staff@toyaplus.id</code><br>
                Password: <code>staff123</code>
            </div>
            <div>
                <span style="font-weight:700;color:#1e3a8a;">4. Kasir (POS Kasir &amp; Transaksi):</span><br>
                Email: <code>kasir@toyaplus.id</code><br>
                Password: <code>kasir123</code>
            </div>
        </div>

        <a href="{{ route('home') }}" class="back-link">&larr; Kembali ke Halaman Pelanggan</a>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', function () {
            const btn = document.getElementById('loginSubmitBtn');
            btn.disabled = true;
            btn.textContent = 'Memproses...';
        });
    </script>
</body>
</html>
