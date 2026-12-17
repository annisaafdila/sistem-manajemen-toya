<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Agen TOYA — TOYA+ Air Minum Isi Ulang</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --blue: #1a73e8;
            --blue-dark: #0c56b8;
            --blue-light: #e8f1fd;
            --navy: #0f2942;
            --slate: #475569;
            --border: #d9e6f6;
            --pale: #f2f7fd;
            --danger: #dc2626;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(180deg, #eff6ff 0%, #f8fbff 100%);
            color: var(--navy);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }
        .topbar {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 20;
        }
        .topbar-inner {
            max-width: 980px;
            margin: 0 auto;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .brand {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 20px;
            font-weight: 800;
            color: var(--navy);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .brand span {
            color: var(--blue);
        }
        .back-link {
            font-size: 13.5px;
            font-weight: 600;
            color: var(--blue);
            text-decoration: none;
            padding: 7px 13px;
            border-radius: 999px;
            background: var(--blue-light);
            transition: background 0.15s;
        }
        .back-link:hover {
            background: #dbeafe;
        }
        .page-wrap {
            max-width: 980px;
            margin: 0 auto;
            padding: 28px 20px 56px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1.35fr);
            gap: 24px;
            align-items: start;
        }
        .info-card {
            background: linear-gradient(160deg, #0b4f78 0%, #096996 100%);
            color: #ffffff;
            border-radius: 20px;
            padding: 28px 24px;
            box-shadow: 0 16px 36px rgba(11, 79, 120, 0.22);
        }
        .info-eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: #7dd3fc;
            margin-bottom: 10px;
        }
        .info-card h1 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 25px;
            line-height: 1.25;
            font-weight: 800;
            margin-bottom: 12px;
        }
        .info-desc {
            font-size: 13.5px;
            line-height: 1.65;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 18px;
        }
        .benefit-list {
            list-style: none;
            display: grid;
            gap: 10px;
            margin-bottom: 20px;
        }
        .benefit-list li {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            font-size: 13.5px;
            line-height: 1.5;
            color: #f0f9ff;
        }
        .benefit-check {
            flex-shrink: 0;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: rgba(56, 189, 248, 0.24);
            color: #7dd3fc;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            margin-top: 1px;
        }
        .sample-box {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 14px;
            padding: 14px 16px;
        }
        .sample-box-photo {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
            display: block;
            margin-bottom: 12px;
        }
        .sample-label {
            font-size: 12px;
            color: #bae6fd;
            font-weight: 600;
            margin-bottom: 3px;
        }
        .sample-price {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 21px;
            font-weight: 800;
            color: #ffffff;
        }
        .sample-note {
            font-size: 12.5px;
            color: rgba(255, 255, 255, 0.85);
            margin-top: 4px;
        }
        .form-card {
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 28px 26px;
            box-shadow: 0 12px 32px rgba(26, 115, 232, 0.08);
        }
        .form-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 20px;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 6px;
        }
        .form-subtitle {
            font-size: 13.5px;
            color: var(--slate);
            line-height: 1.55;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 13px;
            margin-bottom: 18px;
        }
        .alert-error ul {
            margin: 6px 0 0 18px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .form-group.full {
            grid-column: 1 / -1;
        }
        label {
            font-size: 13px;
            font-weight: 600;
            color: var(--navy);
        }
        .req {
            color: var(--danger);
        }
        input[type="text"],
        input[type="tel"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            border: 1.5px solid #dbe4f0;
            border-radius: 11px;
            padding: 10px 13px;
            font-family: inherit;
            font-size: 14px;
            color: var(--navy);
            background: #ffffff;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.12);
        }
        textarea {
            resize: vertical;
            min-height: 82px;
        }
        .field-hint {
            font-size: 12px;
            color: #64748b;
            line-height: 1.45;
        }
        .field-error {
            font-size: 12px;
            color: var(--danger);
            font-weight: 500;
        }
        .submit-wrap {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .btn-submit {
            width: 100%;
            min-height: 48px;
            border: none;
            border-radius: 999px;
            background: var(--blue);
            color: #ffffff;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(26, 115, 232, 0.28);
            transition: background 0.15s, transform 0.15s;
        }
        .btn-submit:hover {
            background: var(--blue-dark);
            transform: translateY(-1px);
        }
        .submit-note {
            text-align: center;
            font-size: 12px;
            color: #64748b;
            line-height: 1.5;
        }
        @media (max-width: 820px) {
            .page-wrap {
                grid-template-columns: 1fr;
                padding: 20px 16px 44px;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
            .form-card,
            .info-card {
                padding: 22px 18px;
            }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a href="{{ route('home') }}" class="brand">TOYA<span>+</span></a>
            <a href="{{ route('home') }}#agen-toya" class="back-link">&larr; Kembali ke Beranda</a>
        </div>
    </header>

    <main class="page-wrap">
        <aside class="info-card">
            <div class="info-eyebrow">AGEN TOYA</div>
            <h1>Kantor, kos, atau warung? Agen TOYA saja.</h1>
            <p class="info-desc">
                Isi formulir di samping terlebih dahulu agar data usaha/tempat Anda tercatat di sistem Admin TOYA+, lalu Anda dapat langsung mengonfirmasi jadwal pengantaran lewat WhatsApp Admin.
            </p>
            <ul class="benefit-list">
                <li>
                    <span class="benefit-check">&check;</span>
                    <span>Antar terjadwal tiap minggu — tak perlu pesan tiap kali</span>
                </li>
                <li>
                    <span class="benefit-check">&check;</span>
                    <span>Harga paket lebih hemat dari beli satuan</span>
                </li>
                <li>
                    <span class="benefit-check">&check;</span>
                    <span>Hari &amp; jam antar disepakati lewat WA</span>
                </li>
            </ul>
        </aside>

        <section class="form-card">
            <h2 class="form-title">Formulir Pendaftaran Agen TOYA</h2>
            <p class="form-subtitle">
                Lengkapi data penanggung jawab dan lokasi tempat Anda untuk diverifikasi oleh Admin TOYA+.
            </p>

            @if($errors->any())
                <div class="alert-error">
                    <strong>Mohon periksa kembali isian formulir Anda:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('agent.store') }}">
                @csrf

                <div class="form-grid">
                    <div class="form-group">
                        <label for="applicant_name">Nama Penanggung Jawab <span class="req">*</span></label>
                        <input type="text"
                               id="applicant_name"
                               name="applicant_name"
                               value="{{ old('applicant_name') }}"
                               placeholder="Contoh: Budi Santoso"
                               required>
                        @error('applicant_name')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="phone">Nomor WhatsApp Aktif <span class="req">*</span></label>
                        <input type="tel"
                               id="phone"
                               name="phone"
                               value="{{ old('phone') }}"
                               placeholder="Contoh: 081234567890"
                               required>
                        @error('phone')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="business_name">Nama Kantor / Kos / Warung <span class="req">*</span></label>
                        <input type="text"
                               id="business_name"
                               name="business_name"
                               value="{{ old('business_name') }}"
                               placeholder="Contoh: Kos Melati / Warung Berkah"
                               required>
                        @error('business_name')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="business_type">Kategori Tempat <span class="req">*</span></label>
                        <select id="business_type" name="business_type" required>
                            <option value="">-- Pilih kategori --</option>
                            @foreach($businessTypes as $typeKey => $typeLabel)
                                <option value="{{ $typeKey }}" @selected(old('business_type') === $typeKey)>
                                    {{ $typeLabel }}
                                </option>
                            @endforeach
                        </select>
                        @error('business_type')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="service_area">Wilayah / Desa Pengantaran <span class="req">*</span></label>
                        @php
                            $oldArea = old('service_area', '');
                            $allAreaOptions = collect($serviceAreas ?? [])->map(fn ($area) => trim((string) $area))->filter()->values();
                        @endphp
                        <select id="service_area" name="service_area" required>
                            <option value="">-- Pilih wilayah --</option>
                            @foreach($allAreaOptions as $areaOption)
                                <option value="{{ $areaOption }}" @selected($oldArea === $areaOption)>
                                    {{ $areaOption }}
                                </option>
                            @endforeach
                            <option value="Wilayah Lainnya (Sekitar Cilacap)" @selected($oldArea === 'Wilayah Lainnya (Sekitar Cilacap)')>
                                Wilayah Lainnya (Sekitar Cilacap)
                            </option>
                        </select>
                        @error('service_area')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="weekly_estimate">Perkiraan Kebutuhan / Minggu <span class="req">*</span></label>
                        <input type="number"
                               id="weekly_estimate"
                               name="weekly_estimate"
                               value="{{ old('weekly_estimate', 10) }}"
                               min="1"
                               max="500"
                               required>
                        <span class="field-hint">Perkiraan jumlah galon per minggu (harga khusus mitra disepakati lewat WA).</span>
                        @error('weekly_estimate')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group full">
                        <label for="address">Alamat Lengkap Lokasi <span class="req">*</span></label>
                        <textarea id="address"
                                  name="address"
                                  placeholder="Tulis nama jalan, nomor bangunan, RT/RW, dan patokan lokasi"
                                  required>{{ old('address') }}</textarea>
                        @error('address')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group full">
                        <label for="notes">Catatan &amp; Hari Pengantaran yang Diinginkan</label>
                        <textarea id="notes"
                                  name="notes"
                                  placeholder="Contoh: Mohon diantar setiap hari Senin &amp; Kamis pukul 09.00 WIB">{{ old('notes') }}</textarea>
                        @error('notes')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="submit-wrap">
                    <button type="submit" class="btn-submit">Daftar Jadi Agen TOYA</button>
                    <p class="submit-note">
                        Setelah dikirim, data pendaftaran akan masuk ke dashboard Admin TOYA+ dan siap diteruskan ke WhatsApp Admin.
                    </p>
                </div>
            </form>
        </section>
    </main>
</body>
</html>

