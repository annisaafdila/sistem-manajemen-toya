<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Sekarang | TOYA+</title>
    <meta name="description" content="Pesan air minum galon TOYA+ dengan mudah. Isi ulang Rp {{ number_format($priceIsiUlang ?? 8000, 0, ',', '.') }}, Beli Kemasan Rp {{ number_format($priceGalonBaru ?? 10000, 0, ',', '.') }} (sudah termasuk isi + sewa galon). Gratis ongkir min. {{ $freeShippingMinQty ?? 5 }} galon.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if(!empty($turnstileSiteKey))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            background: linear-gradient(160deg, #dfeffe 0%, #eef6ff 55%, #dbeafe 100%);
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            color: #0e2744;
            -webkit-tap-highlight-color: transparent;
        }

        .checkout-shell {
            width: min(460px, 100%);
            height: min(820px, calc(100vh - 48px));
            height: min(820px, calc(100dvh - 48px));
            background: #ffffff;
            border: 1px solid #d9eaf8;
            border-radius: 20px;
            box-shadow: 0 20px 55px rgba(14, 39, 68, 0.14);
            overflow: hidden;
            display: flex;
        }

        @media (max-width: 520px) {
            body {
                padding: 0;
                background: #ffffff;
                align-items: stretch;
            }

            .checkout-shell {
                width: 100%;
                height: 100vh;
                height: 100dvh;
                border: none;
                border-radius: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <main class="checkout-shell">
        @include('components.order-cart-panel', ['mode' => 'page'])
    </main>
</body>
</html>
