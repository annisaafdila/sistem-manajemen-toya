<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TOYA+ | Mata Air Pegunungan</title>
    @if(!empty($turnstileSiteKey))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif

    <style>
        :root {
            --blue: #087bd0;
            --blue-dark: #0564aa;
            --blue-light: #e8f4fe;
            --navy: #102d50;
            --text: #5d6f83;
            --text-light: #6e8299;
            --pale: #f1f8ff;
            --border: #e5edf5;
            --white: #ffffff;
            --radius: 16px;
            --radius-sm: 10px;
            --shadow: 0 6px 24px rgba(16, 45, 80, 0.06);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 95px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            color: var(--navy);
            background: #fff;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* NAVBAR (STICKY / TIDAK IKUT KE SCROLL) */

        .navbar-wrapper {
            position: sticky;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(229, 237, 245, 0.9);
            box-shadow: 0 4px 20px rgba(16, 45, 80, 0.05);
            transition: all 0.25s ease;
        }

        .navbar {
            max-width: 1240px;
            min-height: 84px;
            margin: auto;
            padding: 12px 32px;

            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 28px;
        }

        .logo img {
            display: block;
            width: 145px;
            height: 60px;
            object-fit: contain;
        }

        .menu {
            display: flex;
            align-items: center;
            gap: 32px;
        }

        .menu a {
            position: relative;
            padding: 8px 0;
            color: #4a5d73;
            font-size: 14px;
            font-weight: 500;
            transition: color .2s;
        }

        .menu a:hover,
        .menu a.active {
            color: var(--blue);
            font-weight: 600;
        }

        .menu a.active::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 2px;
            border-radius: 2px;
            background: var(--blue);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;

            padding: 14px 28px;
            border-radius: 30px;

            background: var(--blue);
            color: #fff;
            font-size: 14px;
            font-weight: 600;

            transition: background .2s, transform .2s;
        }

        .btn:hover {
            background: #0564aa;
            transform: translateY(-2px);
        }

        .btn-outline {
            background: var(--pale);
            color: var(--blue);
            border: 1.5px solid var(--border);
        }

        .btn-outline:hover {
            background: var(--blue-light);
        }

        .btn-hero-outline {
            background: #fff;
            color: var(--blue);
            border: 1.5px solid var(--blue);
            padding: 13px 34px;
        }

        .btn-hero-outline:hover {
            background: var(--blue-light);
            color: var(--blue-dark);
        }

        .navbar > .btn,
        .btn-nav-wa {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 22px;
            font-size: 14.5px;
            font-weight: 700;
            border-radius: 999px;
            background: #25d366;
            color: #ffffff;
            text-decoration: none;
            box-shadow: 0 4px 14px rgba(37, 211, 102, 0.35);
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .navbar > .btn:hover,
        .btn-nav-wa:hover {
            background: #1ebe5b;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(37, 211, 102, 0.45);
            color: #ffffff;
        }

        .btn-nav-wa .btn-wa-icon {
            width: 20px;
            height: 20px;
            fill: #ffffff;
            flex-shrink: 0;
            display: inline-block;
        }

        /* HERO SECTION */

        .hero {
            max-width: 1240px;
            min-height: 520px;
            margin: auto;
            padding: 25px 32px 55px;

            display: grid;
            grid-template-columns: 1fr 1.08fr;
            align-items: center;
            gap: 36px;
        }

        .hero-content {
            padding: 15px 0;
        }

        .eyebrow {
            margin-bottom: 18px;

            color: var(--blue);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 3.5px;
        }

        .hero h1 {
            max-width: 560px;
            margin-bottom: 20px;

            color: var(--navy);
            font-size: clamp(42px, 4.5vw, 60px);
            font-weight: 800;
            line-height: 1.12;
            letter-spacing: -1.7px;
        }

        .hero h1 span {
            display: block;
            color: var(--blue);
        }

        .hero-description {
            max-width: 460px;
            margin-bottom: 28px;

            color: var(--text);
            font-size: 16px;
            line-height: 1.75;
        }

        .hero-actions {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .text-link {
            color: var(--blue);
            font-size: 14px;
            font-weight: 600;
        }

        .text-link:hover {
            text-decoration: underline;
        }

        /* GAMBAR GALON */

        .hero-visual {
            min-width: 0;
            position: relative;

            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hero-visual img {
            position: relative;
            z-index: 1;

            display: block;
            width: 100%;
            max-width: 560px;
            height: auto;

            object-fit: contain;
            object-position: center bottom;
            transition: transform .35s ease;
        }

        .hero-visual img:hover {
            transform: translateY(-5px);
        }

        /* PRODUK */

        .product-section {
            max-width: 1180px;
            margin: auto;
            padding: 75px 32px;
            text-align: center;
        }

        .section-label {
            color: var(--blue);
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 3.5px;
            text-transform: uppercase;
        }

        .product-section h2 {
            margin: 10px 0 8px;
            font-size: clamp(32px, 3.6vw, 44px);
            font-weight: 800;
            letter-spacing: -1px;
            color: var(--navy);
        }

        .product-section h2 span {
            color: var(--blue);
        }

        .section-description {
            color: var(--text);
            font-size: 15px;
            line-height: 1.8;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
            margin-top: 38px;
        }

        .product-card {
            padding: 28px 30px;
            display: grid;
            grid-template-columns: 0.92fr 1.08fr;
            align-items: center;
            gap: 22px;

            text-align: left;
            border: 1px solid #eef4fa;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 10px 35px rgba(16, 45, 80, .05);

            transition: box-shadow .2s, transform .2s;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 40px rgba(22, 76, 120, .09);
        }

        .product-image {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-image img {
            width: 100%;
            max-width: 215px;
            height: 265px;
            object-fit: contain;
        }

        .product-badge {
            color: var(--blue);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2.5px;
            text-transform: uppercase;
        }

        .product-accent-line {
            width: 24px;
            height: 2px;
            background: var(--blue);
            border-radius: 2px;
            margin: 10px 0 14px;
        }

        .product-card p.product-desc {
            color: var(--text);
            font-size: 13.5px;
            line-height: 1.65;
            min-height: 66px;
        }

        .product-divider {
            height: 1px;
            background: #edf3f9;
            margin: 14px 0 16px;
        }

        .product-price {
            color: var(--blue);
            font-size: clamp(28px, 2.8vw, 35px);
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -0.8px;
        }

        .product-unit {
            color: var(--text-light);
            font-size: 13.5px;
            margin: 4px 0 18px;
        }

        .product-card .btn {
            width: 100%;
        }

        /* SEKSI AGEN TOYA (DI BAWAH PRODUK) */

        .agen-section {
            padding: 18px 24px 68px;
            background: var(--white);
        }

        .agen-banner {
            max-width: 960px;
            margin: 0 auto;
            border-radius: 20px;
            background: linear-gradient(135deg, #074f78 0%, #096895 60%, #0a749f 100%);
            padding: 38px 42px;
            color: #ffffff;
            box-shadow: 0 16px 36px rgba(7, 79, 120, 0.18);
        }

        .agen-eyebrow {
            display: inline-block;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: #5eead4;
            margin-bottom: 12px;
            background: rgba(94, 234, 212, 0.12);
            padding: 4px 12px;
            border-radius: 999px;
        }

        .agen-title {
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
            font-size: 32px;
            font-weight: 800;
            line-height: 1.22;
            letter-spacing: -0.5px;
            color: #ffffff;
            margin-bottom: 12px;
        }

        .agen-desc {
            font-size: 15px;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 22px;
            max-width: 720px;
        }

        .agen-benefits {
            list-style: none;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 26px;
            padding: 0;
        }

        .agen-benefits li {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 12px;
            padding: 14px 16px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 13.5px;
            line-height: 1.45;
            color: rgba(255, 255, 255, 0.95);
        }

        .agen-check {
            flex-shrink: 0;
            margin-top: 1px;
            color: #5eead4;
            font-weight: 800;
            font-size: 15px;
        }

        .agen-cta-wrapper {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .agen-cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 13px 26px;
            border-radius: 999px;
            background: #22b8cf;
            color: #062c43;
            font-size: 14px;
            font-weight: 800;
            text-decoration: none;
            box-shadow: 0 10px 24px rgba(34, 184, 207, 0.28);
            transition: background 0.2s, transform 0.2s;
        }

        .agen-cta:hover {
            background: #3bc9db;
            transform: translateY(-1px);
        }

        .agen-cta-note {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.82);
        }

        @media (max-width: 850px) {
            .agen-banner {
                padding: 28px 22px;
            }
            .agen-title {
                font-size: 25px;
            }
            .agen-benefits {
                grid-template-columns: 1fr;
                gap: 10px;
            }
        }
                font-size: 27px;
            }
        }

        /* TENTANG KAMI */

        .about-stories {
            background: #f7fbff;
            padding: 38px 32px 46px;
        }

        .about-stories-inner {
            max-width: 1180px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
        }

        .about-card {
            overflow: hidden;
            background: #fff;
            border: 1px solid #e6eef6;
            border-radius: 11px;
            transition: transform .2s, box-shadow .2s;
        }

        .about-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(22,76,120,.09);
        }

        .about-card img {
            display: block;
            width: 100%;
            height: 190px;
            object-fit: cover;
        }

        .about-card img.img-contain {
            object-fit: contain;
            background: linear-gradient(90deg, #dfe8ee 0%, #f9fafc 100%);
        }

        .about-card-content {
            padding: 17px 16px 20px;
        }

        .about-card-content h3 {
            font-size: 15px;
            line-height: 1.4;
            color: var(--blue);
            margin-bottom: 9px;
        }

        .about-card-content p {
            font-size: 12.5px;
            line-height: 1.7;
            color: var(--text);
        }

        .about-stories-dots {
            display: none;
            justify-content: center;
            align-items: center;
            gap: 7px;
            margin-top: 14px;
        }

        .about-story-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            border: none;
            padding: 0;
            background: #cbd5e1;
            cursor: pointer;
            transition: width .22s ease, background-color .22s ease;
        }

        .about-story-dot.is-active {
            width: 22px;
            background: var(--blue);
        }

        /* TENTANG KAMI */

        .about-commitment {
            max-width: 1180px;
            margin: auto;
            padding: 58px 32px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            gap: 45px;
        }

        .about-commitment img {
            display: block;
            width: 100%;
            height: auto;
            object-fit: contain;
            border-radius: 10px;
        }

        .about-commitment .section-label {
            margin-bottom: 12px;
        }

        .about-commitment h2 {
            font-size: clamp(28px, 3vw, 38px);
            line-height: 1.2;
            letter-spacing: -.8px;
            margin-bottom: 16px;
        }

        .about-commitment h2 span {
            color: var(--blue);
        }

        .about-commitment p {
            font-size: 14px;
            line-height: 1.85;
            color: var(--text);
            margin-bottom: 22px;
        }

        /* CARA PESAN (3 LANGKAH SELESAI) */

        .cara-pesan-section {
            background: #f4f8fb;
            border-top: 1px solid #e1edf6;
            border-bottom: 1px solid #e1edf6;
            padding: 76px 32px 84px;
        }

        .cara-pesan-container {
            max-width: 1180px;
            margin: auto;
        }

        .cara-pesan-header {
            margin-bottom: 48px;
            text-align: left;
        }

        .cara-pesan-label {
            color: var(--blue);
            font-size: 11.5px;
            font-weight: 800;
            letter-spacing: 2.2px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .cara-pesan-header h2 {
            color: var(--navy);
            font-size: clamp(32px, 3.8vw, 44px);
            font-weight: 800;
            letter-spacing: -0.8px;
            line-height: 1.18;
            margin-bottom: 10px;
        }

        .cara-pesan-subtitle {
            color: var(--text);
            font-size: 15.5px;
            line-height: 1.6;
        }

        .cara-pesan-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
            align-items: stretch;
            margin-top: 18px;
        }

        .cara-pesan-card {
            position: relative;
            background: #ffffff;
            border: 1px solid #e1ecf5;
            border-radius: 20px;
            padding: 38px 28px 30px;
            box-shadow: 0 4px 18px rgba(16, 45, 80, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            display: flex;
            flex-direction: column;
        }

        .cara-pesan-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(16, 45, 80, 0.08);
        }

        .cara-pesan-badge {
            position: absolute;
            top: -18px;
            left: 28px;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #087bd0;
            color: #ffffff;
            font-size: 15px;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(8, 123, 208, 0.28);
        }

        .cara-pesan-card h3 {
            color: var(--navy);
            font-size: 17.5px;
            font-weight: 800;
            line-height: 1.35;
            margin-bottom: 12px;
        }

        .cara-pesan-card p {
            color: var(--text);
            font-size: 14px;
            line-height: 1.65;
            margin: 0;
        }

        /* TAMBAHAN BAGIAN: ULASAN, FAQ, & KONTAK LOKASI */

        .extra-section {
            padding: 68px 32px;
        }

        .extra-section-alt {
            background: #f4f9ff;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }

        .extra-container {
            max-width: 1180px;
            margin: 0 auto;
        }

        .extra-header {
            max-width: 680px;
            margin: 0 auto 40px;
            text-align: center;
        }

        .extra-header h2 {
            font-size: clamp(26px, 3vw, 34px);
            font-weight: 800;
            letter-spacing: -0.6px;
            margin: 10px 0;
        }

        .extra-header p {
            color: var(--text);
            font-size: 15px;
            line-height: 1.6;
        }

        /* TESTIMONI */

        .testi-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .testi-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px 22px;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .testi-quote {
            font-size: 13.5px;
            color: var(--text);
            line-height: 1.65;
            margin-bottom: 16px;
            font-style: italic;
        }

        .testi-author {
            border-top: 1px solid var(--border);
            padding-top: 12px;
        }

        .testi-name {
            font-size: 14px;
            font-weight: 700;
            color: var(--navy);
        }

        .testi-role {
            font-size: 12px;
            color: var(--text-light);
            margin-top: 2px;
        }

        /* FAQ */

        .faq-list {
            max-width: 780px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .faq-item {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            overflow: hidden;
            transition: border-color .25s ease, box-shadow .25s ease, transform .2s ease;
        }

        .faq-item:hover {
            border-color: #cbd5e1;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        .faq-item.is-open {
            border-color: #93c5fd;
            box-shadow: 0 6px 18px rgba(37, 99, 235, 0.08);
        }

        .faq-trigger {
            width: 100%;
            background: transparent;
            border: none;
            padding: 16px 20px;
            font-family: inherit;
            font-size: 15px;
            font-weight: 700;
            color: var(--navy);
            text-align: left;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            transition: color .2s ease;
        }

        .faq-item.is-open .faq-trigger {
            color: var(--blue);
        }

        .faq-toggle {
            font-size: 20px;
            line-height: 1;
            font-weight: 700;
            color: var(--blue);
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            transition: transform .28s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .faq-item.is-open .faq-toggle {
            transform: rotate(45deg);
        }

        .faq-body {
            display: grid;
            grid-template-rows: 0fr;
            opacity: 0;
            transition: grid-template-rows .3s cubic-bezier(0.22, 1, 0.36, 1), opacity .25s ease;
        }

        .faq-item.is-open .faq-body {
            grid-template-rows: 1fr;
            opacity: 1;
        }

        .faq-body-inner {
            overflow: hidden;
        }

        .faq-answer {
            margin: 0 20px 16px;
            padding-top: 12px;
            border-top: 1px solid var(--border);
            font-size: 13.5px;
            color: var(--text);
            line-height: 1.65;
        }

        /* KONTAK & LOKASI DEPOT */

        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1.15fr;
            gap: 28px;
            align-items: stretch;
        }

        .contact-info-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 28px 26px;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .contact-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
            margin: 18px 0 24px;
        }

        .contact-item-label {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--blue);
            margin-bottom: 3px;
        }

        .contact-item-val {
            font-size: 14.5px;
            font-weight: 600;
            color: var(--navy);
            line-height: 1.5;
        }

        .map-frame {
            border-radius: var(--radius);
            overflow: hidden;
            border: 1px solid var(--border);
            min-height: 360px;
            background: var(--pale);
            box-shadow: var(--shadow);
        }

        .map-frame iframe {
            width: 100%;
            height: 100%;
            min-height: 360px;
            border: 0;
            display: block;
        }

        /* FOOTER */

        .footer {
            background: #0b1325;
            color: #94a3b8;
            padding: 64px 20px 28px;
            font-size: 13px;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
        }

        .footer-container {
            max-width: 1120px;
            margin: 0 auto;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1.6fr 1fr 1fr 1.15fr;
            gap: 40px;
            align-items: start;
        }

        .footer-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }

        .footer-brand-badge {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: #14b8a6;
            color: #ffffff;
            font-weight: 800;
            font-size: 12px;
            letter-spacing: 0.3px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .footer-brand-title {
            color: #ffffff;
            font-size: 16.5px;
            font-weight: 800;
            line-height: 1.25;
        }

        .footer-brand-sub {
            color: #2dd4bf;
            font-size: 12.5px;
            font-weight: 600;
            margin-top: 2px;
        }

        .footer-desc {
            color: #94a3b8;
            font-size: 13px;
            line-height: 1.7;
            margin-bottom: 18px;
            max-width: 390px;
        }

        .footer-meta {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .footer-meta-item {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #94a3b8;
            font-size: 12.5px;
        }

        .footer-meta-item svg {
            width: 16px;
            height: 16px;
            color: #14b8a6;
            flex-shrink: 0;
        }

        .footer-col-title {
            color: #ffffff;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 18px;
        }

        .footer-links {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 11px;
        }

        .footer-links a {
            color: #94a3b8;
            text-decoration: none;
            font-size: 13px;
            transition: color 0.2s ease;
        }

        .footer-links a:hover {
            color: #ffffff;
        }

        .footer-reg-text {
            color: #94a3b8;
            font-size: 13px;
            line-height: 1.7;
        }

        .footer-bottom {
            margin-top: 48px;
            padding-top: 22px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            color: #64748b;
            font-size: 12px;
        }

        @media (max-width: 900px) {
            .footer-grid {
                grid-template-columns: 1fr 1fr;
                gap: 32px;
            }
        }

        @media (max-width: 580px) {
            .footer-grid {
                grid-template-columns: 1fr;
                gap: 28px;
            }
            .footer-bottom {
                flex-direction: column;
                text-align: center;
            }
        }

        /* FLOATING CTA PESAN SEKARANG DI POJOK BAWAH */

        .floating-order-wrapper {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 9999;
        }

        .floating-order-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            border: 0;
            border-radius: 50px;
            background: var(--blue);
            color: #ffffff;
            padding: 13px 22px 13px 18px;
            font-size: 14.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 8px 24px rgba(8, 123, 208, 0.38);
            transition: background .2s, transform .2s, box-shadow .2s;
        }

        .floating-order-btn:hover {
            background: var(--blue-dark);
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(8, 123, 208, 0.48);
            color: #ffffff;
        }

        .floating-order-btn svg {
            width: 20px;
            height: 20px;
            stroke: currentColor;
            stroke-width: 2.2;
            fill: none;
            flex-shrink: 0;
        }

        .floating-cart-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 22px;
            height: 22px;
            padding: 0 6px;
            border-radius: 999px;
            background: #ffffff;
            color: var(--blue);
            font-size: 12px;
            font-weight: 800;
            line-height: 1;
        }

        /* RESPONSIVE */

        @media (max-width: 850px) {
            .navbar {
                gap: 18px;
                padding: 18px 24px;
            }

            .logo img {
                width: 115px;
            }

            .menu {
                gap: 18px;
            }

            .menu a {
                font-size: 13px;
            }

            .navbar > .btn,
            .btn-nav-wa {
                padding: 10px 18px;
                font-size: 13px;
                gap: 7px;
            }

            .btn-nav-wa .btn-wa-icon {
                width: 17px;
                height: 17px;
            }

            .hero {
                gap: 25px;
                padding: 35px 24px 45px;
            }

            .hero h1 {
                font-size: 43px;
            }

            .hero-visual img {
                max-width: 440px;
            }

            .testi-grid,
            .contact-grid,
            .product-grid {
                grid-template-columns: 1fr;
            }

            .about-stories-inner {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            .navbar {
                min-height: auto;
                flex-wrap: wrap;
                padding: 16px 20px;
            }

            .logo img {
                width: 120px;
                height: 48px;
            }

            .menu {
                order: 3;
                width: 100%;
                justify-content: space-between;
                gap: 10px;
            }

            .menu a {
                font-size: 12px;
            }

            .navbar > .btn,
            .btn-nav-wa {
                padding: 8px 14px;
                font-size: 12px;
                gap: 6px;
            }

            .btn-nav-wa .btn-wa-icon {
                width: 15px;
                height: 15px;
            }

            .hero {
                grid-template-columns: 1fr;
                gap: 30px;
                padding: 35px 22px 40px;
            }

            .hero-content {
                padding: 0;
            }

            .hero h1 {
                font-size: clamp(38px, 10vw, 48px);
                letter-spacing: -1px;
            }

            .hero-description {
                font-size: 14px;
            }

            .hero-visual img {
                width: 92%;
                max-width: 380px;
            }

            .product-section,
            .extra-section {
                padding: 55px 22px;
            }

            .product-section h2 {
                font-size: 27px;
            }

            .product-card {
                grid-template-columns: 1fr;
                text-align: center;
                padding: 24px 20px;
            }

            .product-accent-line {
                margin: 10px auto 14px;
            }

            .product-card p.product-desc {
                min-height: auto;
            }

            .agen-cta {
                width: 100%;
            }

            .about-stories {
                padding: 26px 0 30px;
            }

            .about-stories-inner {
                display: flex;
                overflow-x: auto;
                scroll-snap-type: x mandatory;
                scroll-padding-inline: 18px;
                gap: 14px;
                padding: 4px 18px 8px;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
            }

            .about-stories-inner::-webkit-scrollbar {
                display: none;
            }

            .about-card {
                flex: 0 0 82%;
                max-width: 320px;
                scroll-snap-align: center;
                border-radius: 14px;
                box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
            }

            .about-card:hover {
                transform: none;
            }

            .about-card img {
                height: 185px;
            }

            .about-card-content {
                padding: 16px 16px 18px;
            }

            .about-card-content h3 {
                font-size: 15.5px;
                margin-bottom: 6px;
            }

            .about-card-content p {
                font-size: 13px;
                line-height: 1.6;
            }

            .about-stories-dots {
                display: flex;
            }

            .about-commitment {
                grid-template-columns: 1fr;
                gap: 28px;
            }

            .cara-pesan-section {
                padding: 55px 20px 65px;
            }

            .cara-pesan-grid {
                grid-template-columns: 1fr;
                gap: 32px;
            }

            .floating-order-wrapper {
                right: 16px;
                bottom: 16px;
            }

            .floating-order-btn {
                padding: 11px 18px 11px 15px;
                font-size: 13.5px;
                gap: 8px;
            }

            .floating-order-btn svg {
                width: 18px;
                height: 18px;
            }
        }
    </style>
</head>

<body>
@php
    $serviceAreas = $serviceAreas ?? \App\Models\Order::serviceAreas();
    $areaListText = implode(', ', $serviceAreas);
    $priceIsiUlang = (int) ($priceIsiUlang ?? \App\Models\Order::currentPriceIsiUlang());
    $priceGalonBaru = (int) ($priceGalonBaru ?? \App\Models\Order::currentPriceGalonBaru());
    $adminWa = \App\Models\Order::normalizePhone((string) \App\Models\Setting::getValue('admin_wa', env('TOYA_ADMIN_WA', '085176906860')));
    $depotAddress = (string) \App\Models\Setting::getValue('depot_address', env('TOYA_DEPOT_ADDRESS', 'Jl. Wayu, Kecamatan Cilacap Utara, Kabupaten Cilacap'));
    $operationalHours = (string) \App\Models\Setting::getValue('operational_hours', env('TOYA_OPERATIONAL_HOURS', 'Senin – Sabtu, 07.00 – 17.00 WIB'));
@endphp

    <!-- NAVBAR (Komponen - Sticky / Tidak ikut ke-scroll) -->
    @include('komponen.navbar')

    <main>

        <!-- HERO -->
        <section class="hero" id="beranda">

            <div class="hero-content">

                <div class="eyebrow">AIR MINUM</div>

                <h1>
                    Kesegaran Alami
                    <span>untuk Keluarga</span>
                </h1>

                <p class="hero-description">
                    TOYA+ menyediakan air minum berkualitas dari mata air pegunungan. Dengan kandungan mineral dan kesegaran alami, TOYA+ berkomitmen menghadirkan manfaat lebih serta menebarkan kebaikan bagi umat.
                </p>

                <div class="hero-actions">
                    <a href="{{ route('order.create') }}" class="btn" data-open-cart>
                        Pesan Galon Sekarang
                    </a>

                    <a href="#tentang" class="btn btn-hero-outline">
                        Kenali TOYA+
                    </a>
                </div>

            </div>

            <div class="hero-visual">
                <img
                    src="{{ asset('images/galon-hero.png') }}"
                    alt="Galon air minum TOYA+"
                >
            </div>

        </section>

        <!-- TENTANG KAMI -->
        <section id="tentang">

            <div class="about-stories">
                <div class="about-stories-inner" id="aboutStoriesCarousel">

                    <article class="about-card">
                        <img src="{{ asset('images/mata-air-pegunungan.png') }}?v=2" class="img-contain" alt="Air Mineral Berkualitas" loading="lazy">
                        <div class="about-card-content">
                            <h3>Air Mineral Berkualitas</h3>
                            <p>Kami mengutamakan kualitas produk dan proses penanganan yang memperhatikan kebersihan agar air dapat dinikmati dengan nyaman.</p>
                        </div>
                    </article>

                    <article class="about-card">
                        <img src="{{ asset('images/pemberdayaan-ekonomi.jpg') }}" alt="Kegiatan kerja dan usaha" loading="lazy">
                        <div class="about-card-content">
                            <h3>Pemberdayaan Ekonomi Rumah Tangga</h3>
                            <p>TOYA+ ingin tumbuh bersama masyarakat dengan membuka peluang usaha, mendukung ekonomi lokal, dan membangun kerja sama.</p>
                        </div>
                    </article>

                    <article class="about-card">
                        <img src="{{ asset('images/berbagi-pesantren.jpg') }}" alt="Berbagi untuk masjid dan pesantren" loading="lazy">
                        <div class="about-card-content">
                            <h3>Berbagi untuk Masjid dan Pesantren</h3>
                            <p>Usaha juga menjadi jalan untuk berbagi manfaat, termasuk dukungan air minum bagi masjid dan pondok pesantren.</p>
                        </div>
                    </article>

                    <article class="about-card">
                        <img src="{{ asset('images/layanan-antar.jpg') }}" alt="Layanan Antar Galon TOYA+" loading="lazy">
                        <div class="about-card-content">
                            <h3>Layanan Antar</h3>
                            <p>Pemesanan galon lebih praktis dengan layanan pesan antar langsung ke rumah maupun tempat usaha Anda dengan cepat dan ramah.</p>
                        </div>
                    </article>

                </div>
                <div class="about-stories-dots" id="aboutStoriesDots" aria-label="Navigasi kartu keunggulan">
                    <button type="button" class="about-story-dot is-active" data-story-idx="0" aria-label="Kartu 1"></button>
                    <button type="button" class="about-story-dot" data-story-idx="1" aria-label="Kartu 2"></button>
                    <button type="button" class="about-story-dot" data-story-idx="2" aria-label="Kartu 3"></button>
                    <button type="button" class="about-story-dot" data-story-idx="3" aria-label="Kartu 4"></button>
                </div>
            </div>

            <div class="about-commitment">
                <img src="{{ asset('images/depot-toya.jpg') }}" alt="Depot Air Minum TOYA+" loading="lazy">
                <div>
                    <div class="section-label"></div>
                    <h2>Menjaga Sumber Air, <span>Menumbuhkan Manfaat</span></h2>
                    <p>TOYA+ merupakan program pemberdayaan ekonomi LAZ Gerak Sedekah Cilacap (GSC). Melalui usaha air minum ini, kami berupaya membangun kemandirian ekonomi dan mengembangkan usaha yang memberikan manfaat berkelanjutan bagi masyarakat.</p>
                    <div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;padding:10px 14px;background:#f8fbfd;border:1px solid var(--border);border-radius:12px;width:fit-content;">
                        <img src="{{ asset('images/logo-gsc.png') }}" alt="Logo Gerak Sedekah Cilacap (GSC)" style="width:54px;height:54px;object-fit:contain;border-radius:8px;background:#fff;flex-shrink:0;">
                        <div>
                            <div style="font-size:13px;font-weight:800;color:var(--navy);">LAZ Gerak Sedekah Cilacap</div>
                            <div style="font-size:12px;color:var(--text);">Unit Usaha Pemberdayaan Ekonomi Masyarakat</div>
                        </div>
                    </div>

                    <a href="{{ route('order.create') }}" class="btn" data-open-cart>Pesan Sekarang</a>
                </div>
            </div>

        </section>

        <!-- PRODUK -->
        <section class="product-section" id="produk">

            <div class="section-label">PRODUK</div>

            <h2>TOYA+ <span>Galon</span></h2>

            <p class="section-description">
                Satu pilihan galon untuk kebutuhan air minum Anda.
            </p>

            <div class="product-grid">

                <article class="product-card">
                    <div class="product-image">
                        <img
                            src="{{ asset('images/galon-produk.png') }}"
                            alt="Galon Isi Ulang TOYA+"
                        >
                    </div>

                    <div class="product-info">
                        <div class="product-badge">ISI ULANG</div>
                        <div class="product-accent-line"></div>

                        <p class="product-desc">
                            Pilihan praktis untuk Anda yang sudah memiliki galon.
                        </p>

                        <div class="product-divider"></div>

                        <div class="product-price">Rp {{ number_format($priceIsiUlang, 0, ',', '.') }}</div>
                        <div class="product-unit">/ galon</div>

                        <a href="{{ route('order.create', ['produk' => 'isi_ulang']) }}" class="btn" data-open-cart data-product="isi_ulang">
                            Pesan Sekarang
                        </a>
                    </div>
                </article>

                <article class="product-card">
                    <div class="product-image">
                        <img
                            src="{{ asset('images/galon-produk.png') }}"
                            alt="Galon Beli Kemasan TOYA+"
                        >
                    </div>

                    <div class="product-info">
                        <div class="product-badge">BELI KEMASAN</div>
                        <div class="product-accent-line"></div>

                        <p class="product-desc">
                            Termasuk isi + sewa galon, galon dikembalikan saat isi ulang berikutnya.
                        </p>

                        <div class="product-divider"></div>

                        <div class="product-price">Rp {{ number_format($priceGalonBaru, 0, ',', '.') }}</div>
                        <div class="product-unit">/ galon</div>

                        <a href="{{ route('order.create', ['produk' => 'galon_baru']) }}" class="btn btn-hero-outline" data-open-cart data-product="galon_baru">
                            Pesan Sekarang
                        </a>
                    </div>
                </article>

            </div>

        </section>

        <!-- AGEN TOYA -->
        <section class="agen-section" id="agen-toya">
            <div class="agen-banner">
                <div class="agen-eyebrow">AGEN TOYA</div>
                <h2 class="agen-title">Kantor, kos, atau warung?<br>Gabung Agen TOYA saja.</h2>
                <p class="agen-desc">
                    Mulai usaha isi ulang di toko/warung Anda atau penuhi kebutuhan galon rutin kantor &amp; kos dengan harga khusus mitra serta pengantaran terjadwal.
                </p>

                <ul class="agen-benefits">
                    <li>
                        <span class="agen-check">&#10003;</span>
                        <span><strong>Harga Khusus Mitra:</strong> Lebih hemat dibanding beli satuan</span>
                    </li>
                    <li>
                        <span class="agen-check">&#10003;</span>
                        <span><strong>Pengantaran Terjadwal:</strong> Pasokan rutin tiap minggu, tak perlu pesan tiap kali</span>
                    </li>
                    <li>
                        <span class="agen-check">&#10003;</span>
                        <span><strong>Dukungan Wadah Galon:</strong> Hari &amp; jam antar disepakati fleksibel via WA</span>
                    </li>
                </ul>

                <div class="agen-cta-wrapper">
                    <a href="{{ route('agent.create') }}" class="agen-cta">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <line x1="20" y1="8" x2="20" y2="14"></line>
                            <line x1="23" y1="11" x2="17" y2="11"></line>
                        </svg>
                        <span>Daftar Jadi Agen TOYA</span>
                    </a>
                    <span class="agen-cta-note">Pendaftaran cepat langsung online</span>
                </div>
            </div>
        </section>

        <!-- CARA PESAN -->
        <section class="cara-pesan-section" id="cara-pesan">
            <div id="testimoni" style="position:relative;top:-90px;"></div>
            <div class="cara-pesan-container">
                <div class="cara-pesan-header">
                    <div class="cara-pesan-label">CARA PESAN</div>
                    <h2>Tiga langkah, selesai</h2>
                    <p class="cara-pesan-subtitle">Tanpa daftar akun, tanpa aplikasi tambahan.</p>
                </div>

                <div class="cara-pesan-grid">
                    <article class="cara-pesan-card">
                        <div class="cara-pesan-badge">1</div>
                        <h3>Pilih air &amp; masukkan keranjang</h3>
                        <p>Pilih produk Isi Ulang (Rp 8.000) atau Beli Kemasan Baru (Rp 10.000) dan tentukan jumlahnya. Rincian pesanan tetap tersimpan walau halaman ditutup.</p>
                    </article>

                    <article class="cara-pesan-card">
                        <div class="cara-pesan-badge">2</div>
                        <h3>Checkout via WhatsApp</h3>
                        <p>Isi nama dan alamat pengantaran. Pesan WhatsApp berisi rincian pesanan terisi otomatis — tinggal kirim ke Admin Depot TOYA+.</p>
                    </article>

                    <article class="cara-pesan-card">
                        <div class="cara-pesan-badge">3</div>
                        <h3>Kami konfirmasi &amp; antar</h3>
                        <p>Admin konfirmasi pesanan dan kurir segera mengantar sampai depan pintu. Bayar tunai (COD), transfer, atau QRIS.</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- PERTANYAAN UMUM (FAQ) -->
        <section class="extra-section" id="faq">
            <div class="extra-container">
                <div class="extra-header">
                    <div class="section-label">FAQ</div>
                    <h2>Pertanyaan yang sering ditanyakan</h2>
                    <p>Jawaban cepat seputar penukaran galon, cara pembayaran, waktu pengantaran, dan layanan depot TOYA+.</p>
                </div>

                @php
                    $faqItems = \App\Models\Setting::faqItems();
                @endphp
                <div class="faq-list" id="faqAccordion">
                    @foreach($faqItems as $faqIdx => $faq)
                        <div class="faq-item {{ $faqIdx === 0 ? 'is-open' : '' }}">
                            <button type="button" class="faq-trigger" aria-expanded="{{ $faqIdx === 0 ? 'true' : 'false' }}">
                                <span>{{ $faq['question'] }}</span>
                                <span class="faq-toggle" aria-hidden="true">+</span>
                            </button>
                            <div class="faq-body">
                                <div class="faq-body-inner">
                                    <div class="faq-answer">
                                        {!! nl2br(e($faq['answer'])) !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- KONTAK & LOKASI DEPOT -->
        <section class="extra-section extra-section-alt" id="kontak">
            <div class="extra-container">
                <div class="extra-header">
                    <div class="section-label">KONTAK &amp; LOKASI DEPOT</div>
                    <h2>Kunjungi atau Hubungi Depot TOYA+</h2>
                    <p>Informasi alamat resmi, jam operasional, dan peta lokasi Depot Air Minum TOYA+.</p>
                </div>

                <div class="contact-grid">
                    <div class="contact-info-card">
                        <div>
                            <h3 style="font-size:20px;font-weight:800;margin-bottom:6px">Depot Air Minum TOYA+</h3>
                            <p style="font-size:13.5px;color:var(--text)">Silakan hubungi Admin WhatsApp kami atau datang langsung ke depot pada jam operasional.</p>

                            <div class="contact-list">
                                <div>
                                    <div class="contact-item-label">Alamat Depot</div>
                                    <div class="contact-item-val">{{ $depotAddress }}</div>
                                </div>

                                <div>
                                    <div class="contact-item-label">Jam Operasional</div>
                                    <div class="contact-item-val">{{ $operationalHours }}</div>
                                </div>

                                <div>
                                    <div class="contact-item-label">Nomor WhatsApp Layanan Pesan Antar</div>
                                    <div class="contact-item-val">+{{ $adminWa }}</div>
                                </div>
                            </div>
                        </div>

                        <div style="display:flex;gap:12px;flex-wrap:wrap">
                            <a href="{{ route('order.create') }}" class="btn" data-open-cart>
                                Pesan Online Sekarang
                            </a>
                            <a href="https://wa.me/{{ $adminWa }}" target="_blank" rel="noopener" class="btn btn-outline">
                                Hubungi WhatsApp Admin
                            </a>
                        </div>
                    </div>

                    <div class="map-frame">
                        <iframe
                            title="Peta Lokasi Depot TOYA+"
                            src="https://www.google.com/maps?q={{ urlencode($depotAddress) }}&output=embed"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen>
                        </iframe>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-grid">
                <div>
                    <div class="footer-brand">
                        <div class="footer-brand-badge" style="background:#ffffff;width:54px;height:42px;padding:4px 6px;overflow:hidden;">
                            <img src="{{ asset('images/toya.webp') }}" alt="Logo TOYA+" style="width:100%;height:100%;object-fit:contain;">
                        </div>
                        <div>
                            <div class="footer-brand-title">Depot Air Minum TOYA+</div>
                            <div class="footer-brand-sub">Gerak Sedekah Cilacap</div>
                        </div>
                    </div>

                    <p class="footer-desc">
                        TOYA+ menyediakan air minum berkualitas dari mata air pegunungan untuk memenuhi kebutuhan keluarga setiap hari. Dengan kandungan mineral dan kesegaran alami, TOYA+ berkomitmen menghadirkan manfaat lebih serta menebarkan kebaikan bagi umat.
                    </p>

                    <div class="footer-meta">
                        <div class="footer-meta-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <span>{{ $depotAddress }}</span>
                        </div>
                        <div class="footer-meta-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                            </svg>
                            <span>Layanan Pesan Antar &amp; Hotline: +{{ $adminWa }}</span>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="footer-col-title">Navigasi Utama</div>
                    <ul class="footer-links">
                        <li><a href="#beranda">Beranda Utama</a></li>
                        <li><a href="#produk">Katalog Produk</a></li>
                        <li><a href="#tentang">Tentang TOYA+</a></li>
                        <li><a href="#cara">Alur Cara Pemesanan</a></li>
                        <li><a href="{{ route('order.track') }}">Lacak Status Pesanan</a></li>
                    </ul>
                </div>

                <div>
                    <div class="footer-col-title">Produk &amp; Layanan</div>
                    <ul class="footer-links">
                        <li><a href="{{ route('order.create', ['produk' => 'isi_ulang']) }}" data-open-cart data-product="isi_ulang">Isi Ulang Air Galon</a></li>
                        <li><a href="{{ route('order.create', ['produk' => 'galon_baru']) }}" data-open-cart data-product="galon_baru">Beli Kemasan Galon</a></li>
                        <li><a href="{{ route('order.create') }}" data-open-cart>Layanan Pesan Antar</a></li>
                        <li><a href="#kontak">Ambil Sendiri di Depot</a></li>
                        <li><a href="#manfaat">Program Berbagi &amp; Kebaikan</a></li>
                    </ul>
                </div>

                <div>
                    <div class="footer-col-title">Akses &amp; Layanan</div>
                    <p class="footer-reg-text">
                        Pemesanan dan pengantaran galon dilayani setiap hari sesuai wilayah layanan dengan jaminan air higienis, segar, serta gratis ongkos kirim untuk pemesanan minimal {{ \App\Models\Order::freeShippingMinQty() }} galon.
                    </p>
                    <div style="margin-top:16px;display:inline-flex;align-items:center;gap:10px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);padding:8px 12px;border-radius:10px;">
                        <img src="{{ asset('images/logo-gsc.png') }}" alt="Logo Gerak Sedekah Cilacap" style="width:42px;height:42px;object-fit:contain;background:#fff;border-radius:6px;padding:2px;">
                        <div style="font-size:11.5px;line-height:1.35;color:#cbd5e1;">
                            <strong style="color:#fff;display:block;">Gerak Sedekah Cilacap</strong>
                            Unit Usaha Pemberdayaan
                        </div>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <div>&copy; {{ date('Y') }} Depot Air Minum TOYA+ (Gerak Sedekah Cilacap). Hak Cipta Dilindungi Undang-Undang.</div>
                <div>Segar &bull; Higienis &bull; Berkualitas &bull; Penuh Berkah</div>
            </div>
        </div>
    </footer>

    <!-- FLOATING CTA PESAN SEKARANG DI POJOK BAWAH -->
    <aside class="floating-order-wrapper">
        <a href="{{ route('order.create') }}" class="floating-order-btn" data-open-cart aria-label="Pesan Air Minum TOYA+ Sekarang">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="9" cy="21" r="1"></circle>
                <circle cx="20" cy="21" r="1"></circle>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
            </svg>
            <span>Pesan Sekarang</span>
            <span class="floating-cart-badge" id="floatingCartBadge" style="display:none;">0</span>
        </a>
    </aside>

    <!-- DRAWER KERANJANG PEMESANAN -->
    @include('components.order-cart-panel', ['mode' => 'drawer'])

    <script>
        (function () {
            // Scroll spy untuk navbar agar menu aktif sesuai posisi scroll pengguna
            const sections = document.querySelectorAll('section[id], header[id]');
            const navLinks = document.querySelectorAll('#siteNavMenu a[href^="#"]');

            window.addEventListener('scroll', function () {
                let current = '';
                const scrollPos = window.pageYOffset || document.documentElement.scrollTop;

                sections.forEach(function (section) {
                    const sectionTop = section.offsetTop - 110;
                    const sectionHeight = section.offsetHeight;
                    if (scrollPos >= sectionTop && scrollPos < sectionTop + sectionHeight) {
                        current = section.getAttribute('id');
                    }
                });

                if (current) {
                    navLinks.forEach(function (link) {
                        link.classList.remove('active');
                        if (link.getAttribute('href') === '#' + current) {
                            link.classList.add('active');
                        }
                    });
                }
            }, { passive: true });

            // FAQ Accordion dengan animasi halus & otomatis menutup pertanyaan lain
            const faqItems = document.querySelectorAll('#faqAccordion .faq-item');
            faqItems.forEach(function (item) {
                const trigger = item.querySelector('.faq-trigger');
                if (!trigger) return;

                trigger.addEventListener('click', function () {
                    const willOpen = !item.classList.contains('is-open');

                    faqItems.forEach(function (other) {
                        other.classList.remove('is-open');
                        const otherBtn = other.querySelector('.faq-trigger');
                        if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
                    });

                    if (willOpen) {
                        item.classList.add('is-open');
                        trigger.setAttribute('aria-expanded', 'true');
                    }
                });
            });

            // Sinkronisasi indikator titik (dots) untuk carousel kartu di tampilan Android / HP
            const storyTrack = document.getElementById('aboutStoriesCarousel');
            const storyDots = document.querySelectorAll('#aboutStoriesDots .about-story-dot');
            if (storyTrack && storyDots.length > 0) {
                const storyCards = storyTrack.querySelectorAll('.about-card');

                const updateActiveStoryDot = function () {
                    const trackCenter = storyTrack.scrollLeft + storyTrack.clientWidth / 2;
                    let closestIdx = 0;
                    let minDist = Infinity;
                    storyCards.forEach(function (card, idx) {
                        const cardCenter = card.offsetLeft + card.offsetWidth / 2;
                        const dist = Math.abs(cardCenter - trackCenter);
                        if (dist < minDist) {
                            minDist = dist;
                            closestIdx = idx;
                        }
                    });
                    storyDots.forEach(function (dot, idx) {
                        dot.classList.toggle('is-active', idx === closestIdx);
                    });
                };

                storyTrack.addEventListener('scroll', updateActiveStoryDot, { passive: true });

                storyDots.forEach(function (dot, idx) {
                    dot.addEventListener('click', function () {
                        const targetCard = storyCards[idx];
                        if (!targetCard) return;
                        const targetLeft = targetCard.offsetLeft - (storyTrack.clientWidth - targetCard.offsetWidth) / 2;
                        storyTrack.scrollTo({ left: Math.max(0, targetLeft), behavior: 'smooth' });
                    });
                });
            }
        })();
    </script>

</body>
</html>
