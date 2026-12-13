<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#f7f4ec">
    <title>Verifikasi Email Coffenfo</title>
    <link rel="icon" href="{{ asset('images/coffenfo-logo.jpg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}
        body{min-height:100vh;margin:0;display:grid;place-items:center;padding:24px;background:#f7f4ec;color:#3b2620;font-family:'Plus Jakarta Sans',system-ui,sans-serif}
        main{width:min(100%,480px);padding:48px 36px 42px;border:1px solid #e9dfce;border-radius:22px;background:#fffdf8;text-align:center;box-shadow:0 20px 60px rgba(59,38,32,.09)}
        .brand{display:inline-flex;align-items:center;gap:10px;margin-bottom:32px;color:#3b2620;font-weight:700;letter-spacing:-.03em}
        .brand img{width:34px;height:34px;object-fit:contain}
        .status-icon{width:88px;height:88px;margin:0 auto 24px;display:grid;place-items:center;border-radius:50%;background:#eaffd0;color:#71d900;box-shadow:0 0 0 8px rgba(145,255,26,.12),0 0 32px rgba(145,255,26,.4)}
        .status-icon svg{width:48px;height:48px;filter:drop-shadow(0 0 7px rgba(107,222,0,.5))}
        h1{margin:0 0 12px;font:600 clamp(26px,6vw,34px)/1.2 'Lora',Georgia,serif;letter-spacing:-.03em}
        p{margin:0;color:#786b5f;font-size:14px;line-height:1.75}
        .close-note{margin-top:22px;color:#3b2620;font-size:13px;font-weight:600}
        .failed .status-icon{background:#fff1e8;color:#c66a35;box-shadow:0 0 0 8px rgba(198,106,53,.1)}
        .failed .status-icon svg{filter:none}
        @media(max-width:480px){main{padding:38px 24px 34px;border-radius:18px}}
        @media(prefers-reduced-motion:no-preference){.status-icon{animation:appear .45s ease-out both}@keyframes appear{from{opacity:0;transform:scale(.82)}to{opacity:1;transform:scale(1)}}}
    </style>
</head>
<body>
    <main class="{{ $verified ? 'success' : 'failed' }}" @if($verified) role="status" @else role="alert" @endif>
        <a class="brand" href="{{ url('/') }}" aria-label="Coffenfo">
            <img src="{{ asset('images/coffenfo-logo.jpg') }}" alt="">
            <span>Coffenfo</span>
        </a>

        <div class="status-icon" aria-hidden="true">
            @if ($verified)
                <svg viewBox="0 0 48 48" fill="none"><path d="m12 24.5 8 8L36.5 16" stroke="currentColor" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            @else
                <svg viewBox="0 0 48 48" fill="none"><path d="M24 14v13m0 7h.02M42 24a18 18 0 1 1-36 0 18 18 0 0 1 36 0Z" stroke="currentColor" stroke-width="3.5" stroke-linecap="round"/></svg>
            @endif
        </div>

        @if ($verified)
            <h1>Email berhasil diverifikasi</h1>
            <p>Akun Coffenfo Anda sudah siap digunakan.</p>
            <p class="close-note">Silakan tutup laman ini.</p>
        @else
            <h1>Tautan verifikasi tidak berlaku</h1>
            <p>Tautan ini salah, sudah digunakan, atau telah kedaluwarsa.</p>
            <p class="close-note">Silakan tutup laman ini dan minta tautan verifikasi baru.</p>
        @endif
    </main>
</body>
</html>
