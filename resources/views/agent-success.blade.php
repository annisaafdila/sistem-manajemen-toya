<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Agen TOYA Berhasil — TOYA+</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --blue: #1a73e8;
            --blue-light: #e8f1fd;
            --navy: #0f2942;
            --text: #334e68;
            --green: #16a34a;
            --green-dark: #15803d;
            --border: #d9e6f6;
            --pale: #f2f7fd;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--pale);
            color: var(--navy);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .card {
            background: #fff;
            border: 1.5px solid var(--border);
            border-radius: 22px;
            max-width: 580px;
            width: 100%;
            padding: 32px 26px;
            box-shadow: 0 18px 45px rgba(26, 115, 232, 0.12);
            text-align: center;
        }
        .check-circle {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            background: #dcfce7;
            color: var(--green);
            font-size: 32px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
        }
        h1 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 8px;
        }
        .subtitle {
            font-size: 14px;
            color: var(--text);
            margin-bottom: 16px;
            line-height: 1.6;
        }
        .reg-code {
            display: inline-block;
            background: var(--blue-light);
            color: var(--blue);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 17px;
            padding: 8px 18px;
            border-radius: 999px;
            margin-bottom: 14px;
            letter-spacing: 0.4px;
        }
        .status-badge {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            font-size: 12px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 999px;
            margin-bottom: 18px;
        }
        .summary-box {
            text-align: left;
            background: #f8fbff;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 16px;
            margin-bottom: 18px;
            font-size: 13.5px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 7px 0;
            border-bottom: 1px solid #eef5fc;
            gap: 12px;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label { color: var(--text); }
        .detail-val { font-weight: 600; text-align: right; word-break: break-word; }
        .wa-preview-box {
            text-align: left;
            background: #e5ddd5;
            border: 1px solid #d1c7bd;
            border-radius: 14px;
            padding: 14px;
            margin-bottom: 18px;
        }
        .wa-preview-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 12px;
            font-weight: 700;
            color: #075e54;
        }
        .wa-bubble {
            background: #dcf8c6;
            color: #111b21;
            border-radius: 10px 10px 2px 10px;
            padding: 12px 14px;
            font-size: 12.5px;
            line-height: 1.55;
            white-space: pre-wrap;
            word-break: break-word;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
        }
        .btn-wa {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            min-height: 50px;
            padding: 14px 20px;
            background: var(--green);
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            border-radius: 30px;
            text-decoration: none;
            box-shadow: 0 6px 20px rgba(22, 163, 74, 0.28);
            transition: all 0.2s;
            margin-bottom: 12px;
        }
        .btn-wa:hover {
            background: var(--green-dark);
            transform: translateY(-1px);
        }
        .btn-home {
            display: inline-block;
            color: var(--text);
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            padding: 8px;
        }
        .btn-home:hover {
            color: var(--blue);
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="check-circle">&check;</div>
        <h1>Pendaftaran Agen TOYA Tercatat</h1>
        <p class="subtitle">
            Data pendaftaran Anda sudah tersimpan ke Admin TOYA+. Silakan kirim konfirmasi ke WhatsApp Admin agar jadwal pengantaran mingguan segera disepakati.
        </p>

        <div class="reg-code">{{ $registration->registration_code }}</div>
        <div>
            <span class="status-badge">{{ $registration->statusLabel() }}</span>
        </div>

        <div class="summary-box">
            <div class="detail-row">
                <span class="detail-label">Penanggung Jawab</span>
                <span class="detail-val">{{ $registration->applicant_name }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Nama Usaha / Tempat</span>
                <span class="detail-val">{{ $registration->business_name }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Kategori</span>
                <span class="detail-val">{{ $registration->businessTypeLabel() }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Nomor WhatsApp</span>
                <span class="detail-val">{{ $registration->phone }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Wilayah</span>
                <span class="detail-val">{{ $registration->service_area }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Alamat</span>
                <span class="detail-val">{{ $registration->address }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Estimasi Kebutuhan</span>
                <span class="detail-val">{{ $registration->weekly_estimate }} galon / minggu</span>
            </div>
            @if($registration->notes)
                <div class="detail-row">
                    <span class="detail-label">Catatan</span>
                    <span class="detail-val">{{ $registration->notes }}</span>
                </div>
            @endif
        </div>

        <div class="wa-preview-box">
            <div class="wa-preview-header">
                <span>Pratinjau Pesan WhatsApp Admin</span>
            </div>
            <div class="wa-bubble">{{ $whatsappMessage }}</div>
        </div>

        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn-wa">
            Kirim Pendaftaran ke WhatsApp Admin
        </a>

        <div>
            <a href="{{ route('home') }}" class="btn-home">&larr; Kembali ke Beranda</a>
        </div>
    </div>
</body>
</html>

