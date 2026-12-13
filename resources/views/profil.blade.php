@extends('layouts.app')

@section('title', 'Profil Saya')

{{-- Header putih dengan lonceng dan kartu profil --}}
@section('header')
<header class="pf-bar">
    <div class="wrap pf-bar-in">
        <a href="{{ route('explore') }}" class="pf-logo"><img src="{{ asset('images/coffenfo-logo.jpg') }}" alt="">Coffenfo</a>
        <div class="pf-right">
            <div class="pf-notif-wrap">
                <button type="button" class="pf-bell" id="pf-bell" aria-label="Notifikasi" aria-expanded="false" aria-controls="pf-notif-menu">
                    <svg class="pf-bell-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 17V11a6 6 0 0 1 12 0v6l1.5 2h-15L6 17ZM10 21h4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span class="pf-notif-count" id="pf-notif-count" hidden></span>
                </button>
                <section class="pf-notif-menu" id="pf-notif-menu" aria-label="Notifikasi masuk" hidden>
                    <div class="pf-notif-head"><b>Notifikasi</b><button type="button" id="pf-notif-read-all" hidden>Tandai semua dibaca</button></div>
                    <div class="pf-notif-list" id="pf-notif-list"><p class="pf-notif-empty">Memuat notifikasi…</p></div>
                </section>
            </div>
            <div class="pf-menuwrap">
                <button type="button" class="pf-pill" id="pf-pill" aria-haspopup="true" aria-expanded="false" aria-controls="pf-menu">
                    <span class="pf-av sm" id="pf-hav"></span>
                    <div><b id="pf-hname">Tamu</b><small>Pengguna</small></div>
                    <svg class="icon"><use href="#pf-down"/></svg>
                </button>
                <div class="pf-menu" id="pf-menu" role="menu" hidden>
                    <a href="{{ Route::has('profile') ? route('profile') : '#' }}" role="menuitem"><svg class="icon"><use href="#pf-user"/></svg>Profil Saya</a>
                    <hr>
                    <button type="button" class="out" role="menuitem" data-open="out"><svg class="icon"><use href="#pf-logout"/></svg>Keluar</button>
                </div>
            </div>
        </div>
    </div>
</header>
@endsection

@section('content')
@php
    // Profil dan URL aksi dikirim route; pilihan master diisi dari API saat halaman dibuka.
    $beans = [];
    $roasts = [];
@endphp

{{-- Ikon khusus halaman ini --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="pf-lock" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M8 11V8a4 4 0 018 0v3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
    <symbol id="pf-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
    <symbol id="pf-logout" viewBox="0 0 24 24"><path d="M10 4H6a2 2 0 00-2 2v12a2 2 0 002 2h4M16 8l4 4-4 4M20 12H9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="pf-down" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
</svg>

<style>
    /* ===== Halaman Profil (kelas diawali "pf-") ===== */
    .pf-bar{background:#fff;border-bottom:1px solid #eae2d3}
    .pf-bar-in{display:flex;justify-content:space-between;align-items:center;height:60px}
    .pf-logo{display:flex;align-items:center;gap:8px;font-weight:700;font-size:15px}
    .pf-logo img{width:32px;height:32px;object-fit:contain}
    [hidden]{display:none!important}   /* atribut hidden harus selalu menyembunyikan (pesan galat tidak boleh tampil sebelum waktunya) */
    .pf-menuwrap{position:relative}
    .pf-pill{border:0;font-family:inherit;color:#3b2620;text-align:left;cursor:pointer}
    .pf-pill:focus-visible{outline:2px solid #3b2620;outline-offset:2px}
    .pf-menu{position:absolute;right:0;top:calc(100% + 8px);z-index:50;min-width:190px;padding:6px;border:1px solid #eae2d3;border-radius:12px;background:#fff;box-shadow:0 12px 30px rgba(59,38,32,.14)}
    .pf-menu a,.pf-menu button{display:flex;align-items:center;gap:10px;width:100%;padding:10px 12px;border:0;border-radius:8px;background:none;font:500 11px 'Plus Jakarta Sans',sans-serif;color:#3b2620;text-align:left;text-decoration:none;cursor:pointer}
    .pf-menu a:hover,.pf-menu button:hover{background:#f4ede2}
    .pf-menu .icon{font-size:14px}
    .pf-menu .out{color:#c0392b}.pf-menu .out:hover{background:#fdeceb}
    .pf-menu hr{margin:4px 0;border:0;border-top:1px solid #eae2d3}
    .pf-right{display:flex;align-items:center;gap:12px}
    .pf-notif-wrap{position:relative}
    .pf-bell{position:relative;display:flex;align-items:center;justify-content:center;flex:none;width:34px;height:34px;padding:0;border:1px solid #eae2d3;border-radius:50%;background:#fff;color:#3b2620;cursor:pointer}
    .pf-bell[aria-expanded=true]{background:#f4ede2}
    .pf-bell-icon{display:block;width:19px;height:19px;margin:0;flex:none;overflow:visible}
    .pf-notif-count{position:absolute;top:-3px;right:-3px;min-width:10px;height:10px;padding:0 2px;border:2px solid #fff;border-radius:99px;background:#e32636;color:#fff;font:700 6px/6px 'Plus Jakarta Sans',sans-serif;text-align:center;box-shadow:0 1px 4px rgba(59,38,32,.25)}
    .pf-notif-menu{position:absolute;top:calc(100% + 10px);right:-44px;z-index:100;display:flex;flex-direction:column;width:min(360px,calc(100vw - 28px));max-height:min(440px,calc(100vh - 90px));overflow:hidden;border:1px solid #eae2d3;border-radius:14px;background:#fff;box-shadow:0 16px 42px rgba(59,38,32,.18)}
    .pf-notif-menu[hidden]{display:none}
    .pf-notif-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:15px 16px;border-bottom:1px solid #f0eadf}
    .pf-notif-head b{font:600 15px 'Lora',Georgia,serif}
    .pf-notif-head button{border:0;background:none;color:#a45c28;font:600 9px 'Plus Jakarta Sans',sans-serif;cursor:pointer}
    .pf-notif-list{overflow-y:auto;padding:6px}
    .pf-notif-empty{padding:24px 12px;color:#8a7f74;font-size:11px;text-align:center}
    .pf-notif-item{display:block;width:100%;padding:12px 10px;border:0;border-radius:9px;background:#fff;color:#3b2620;text-align:left;cursor:pointer}
    .pf-notif-item:hover{background:#faf6ef}
    .pf-notif-item.unread{background:#fff8ed}
    .pf-notif-item b{display:block;margin-bottom:4px;font-size:10.5px}
    .pf-notif-item p{margin:0;color:#6b5f54;font-size:9.5px;line-height:1.5}
    .pf-notif-item time{display:block;margin-top:6px;color:#a79d90;font-size:8px}
    @media(max-width:620px){.pf-notif-menu{position:fixed;top:68px;right:14px;width:calc(100vw - 28px);max-height:calc(100dvh - 82px)}}
    @media(max-width:380px){.pf-bar-in{gap:8px}.pf-logo{gap:5px;font-size:13px}.pf-logo img{width:28px;height:28px}.pf-right{gap:7px}.pf-pill{gap:5px;padding-right:8px}.pf-pill>div{max-width:74px;overflow:hidden}.pf-pill b{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}}
    .pf-pill{display:flex;align-items:center;gap:8px;padding:4px 12px 4px 4px;border-radius:99px;background:#f1e9dc;font-size:10px}
    .pf-pill b{display:block;font-size:10px}.pf-pill small{display:block;font-size:8.5px;color:#8a7f74}
    .pf-pill .icon{font-size:11px;color:#8a7f74}
    .pf-av{display:grid;place-items:center;flex:none;width:44px;height:44px;border-radius:50%;background:#3b2620 center/cover;color:#fff;font-size:14px;font-weight:700}
    .pf-av .icon{font-size:20px}.pf-av.sm .icon{font-size:14px}
    .pf-muted{color:#a79d90!important;font-weight:500!important}
    .pf-av.sm{width:26px;height:26px;font-size:9px}

    .pf-wrap{max-width:700px;margin:0 auto}
    .pf-title{font-family:'Lora',Georgia,serif;font-size:28px;font-weight:500;color:#3b2620}
    .pf-sub{margin:6px 0 22px;font-size:10.5px;color:#8a7f74}
    .pf-card{margin-bottom:18px;padding:22px 24px;border:1px solid #eae2d3;border-radius:14px;background:#fff}
    .pf-card h2{margin-bottom:16px;font-family:'Lora',Georgia,serif;font-size:15px;font-weight:600}
    .pf-who{display:flex;align-items:center;gap:14px;margin-bottom:18px}
    .pf-who b{display:block;font-size:13px}.pf-who small{font-size:10px;color:#8a7f74}
    .pf-who .pf-btn{margin-left:auto}
    .pf-btn{padding:8px 16px;border:1px solid #d8cdb8;border-radius:8px;background:#fff;font:600 10.5px 'Plus Jakarta Sans',sans-serif;color:#3b2620;cursor:pointer}
    .pf-btn:hover{background:#f4ede2}
    .pf-btn.dark{background:#3b2620;border-color:#3b2620;color:#fff}
    .pf-btn.dark:hover{background:#523830}
    .pf-btn.red{border-color:#ecc2bb;color:#c0392b}
    .pf-btn.red:hover{background:#fdeceb}
    .pf-btn.solid-red{background:#c0392b;border-color:#c0392b;color:#fff}
    .pf-btn.solid-red:hover{background:#a52f22}
    .pf-two{display:grid;grid-template-columns:1fr 1fr;gap:18px}
    .pf-f label{display:block;margin-bottom:6px;font-size:9.5px;font-weight:700}
    .pf-in{display:flex;align-items:center;gap:8px;height:38px;padding:0 12px;border:1px solid #eae2d3;border-radius:8px;background:#fffdf8}
    .pf-in:focus-within{border-color:#3b2620}
    .pf-in input{flex:1;min-width:0;border:0;background:none;font:11px 'Plus Jakarta Sans',sans-serif;color:#3b2620;outline:0}
    .pf-in.ro{background:#f1ebe0;color:#8a7f74}
    .pf-in.ro input{color:#8a7f74;cursor:not-allowed}
    .pf-in .icon{font-size:12px;color:#a79d90}
    .pf-hint{display:block;margin-top:6px;font-size:8.5px;color:#a79d90}
    .pf-err{display:block;margin-top:6px;font-size:9px;color:#b03a3a}
    .pf-pass{display:flex;justify-content:space-between;align-items:center;margin-top:18px;padding-top:16px;border-top:1px solid #eae2d3}
    .pf-verify{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-top:14px;padding-top:14px;border-top:1px solid #f0eadf}
    .pf-verify b{display:block;font-size:10px;margin-bottom:3px}.pf-verify small{font-size:9px;color:#8a7f74}
    .pf-verify-status{display:flex;align-items:center;gap:5px}
    .pf-email-verified-text{color:#65c900!important;font-weight:700;text-shadow:0 0 8px rgba(112,230,0,.25)}
    .pf-verified-mark{width:15px;height:15px;flex:none;color:#65c900;filter:drop-shadow(0 0 4px rgba(112,230,0,.55))}
    .pf-pass span{display:block;font-size:9.5px;font-weight:700;margin-bottom:5px}
    .pf-pass em{font-style:normal;font-size:12px;letter-spacing:2px}
    .pf-link{border:0;background:none;font:600 10px 'Plus Jakarta Sans',sans-serif;color:#cd7f3a;cursor:pointer}
    .pf-sel{width:100%;height:38px;padding:0 34px 0 12px;border:1px solid #eae2d3;border-radius:8px;background:#fffdf8 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%237d7266' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E") no-repeat right 12px center;appearance:none;font:11px 'Plus Jakarta Sans',sans-serif;color:#3b2620;cursor:pointer}
    .pf-sel:focus{outline:2px solid #3b2620;outline-offset:1px}
    .pf-prefs{display:flex;align-items:center;gap:8px;margin-top:16px;font-size:9px;color:#8a7f74}
    .pf-prefs i{font-style:normal;padding:3px 10px;border-radius:99px;background:#f7e5cf;color:#8a5a22;font-size:8.5px;font-weight:600}
    .pf-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
    .pf-stat{padding:14px 16px;border:1px solid #eae2d3;border-radius:10px;background:#faf6ef}
    .pf-stat b{display:block;font-family:'Lora',Georgia,serif;font-size:21px;font-weight:500}
    .pf-stat small{display:block;margin-top:4px;font-size:8.5px;color:#8a7f74}
    .pf-danger{display:flex;justify-content:space-between;align-items:center;gap:16px}
    .pf-danger b{display:block;font-size:10.5px;margin-bottom:3px}.pf-danger small{font-size:9px;color:#8a7f74}
    .pf-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:4px}
    .pf-actions .pf-btn{padding:10px 20px}
    .pf-change-list{margin:14px 0 4px;padding-left:20px;color:#6b5f54;font-size:11px;line-height:1.8}
    .pf-change-list li{padding-left:3px}

    /* modal kecil (kata sandi & hapus akun) */
    .pf-modal{position:fixed;inset:0;z-index:9999;display:grid;place-items:center;padding:16px;background:rgba(59,38,32,.42);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);overflow-y:auto}
    .pf-modal[hidden]{display:none}
    .pf-box{width:min(400px,100%);padding:24px;border-radius:14px;background:#fff;box-shadow:0 24px 60px rgba(0,0,0,.3)}
    .pf-box h3{font-family:'Lora',Georgia,serif;font-size:18px;font-weight:600;margin-bottom:6px}
    .pf-box p{margin-bottom:16px;font-size:10.5px;line-height:1.6;color:#6b5f54}
    .pf-box .pf-f{margin-bottom:12px}
    .pf-mf{display:flex;justify-content:flex-end;gap:10px;margin-top:18px}
    .pf-toast{position:fixed;left:50%;top:28px;z-index:10000;transform:translateX(-50%);padding:11px 18px;border-radius:99px;background:#3b2620;color:#fff;font-size:11px;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,.25)}
    .pf-toast[hidden]{display:none}
    @media(max-width:620px){.pf-two,.pf-stats{grid-template-columns:1fr}.pf-danger{flex-direction:column;align-items:flex-start}}
</style>

<div class="pf-wrap">
    <h1 class="pf-title">Profil Saya</h1>
    <p class="pf-sub">Kelola data akun dan preferensi kopimu.</p>

    <form id="pf-form" novalidate>
        {{-- ===== Informasi Akun ===== --}}
        <section class="pf-card">
            <h2>Informasi Akun</h2>
            <div class="pf-who">
                <span class="pf-av" id="pf-av"></span>
                <div><b id="pf-name"></b><small id="pf-mail"></small></div>
                <button type="button" class="pf-btn" id="pf-photo-btn">Ubah foto</button>
                <input type="file" id="pf-photo" accept="image/jpeg,image/png,image/webp" hidden>
            </div>
            <small class="pf-err" id="err-photo" hidden></small>

            <div class="pf-two">
                <div class="pf-f">
                    <label for="pf-fullname">Nama Lengkap</label>
                    <div class="pf-in"><input type="text" id="pf-fullname" placeholder="Nama lengkap kamu" autocomplete="name"></div>
                    <small class="pf-err" id="err-name" hidden>Nama minimal 2 karakter.</small>
                </div>
                <div class="pf-f">
                    <label for="pf-email">Alamat Email</label>
                    <div class="pf-in"><input type="email" id="pf-email" placeholder="Email aktif" autocomplete="email" inputmode="email"></div>
                    <small class="pf-hint">Mengubah email akan meminta verifikasi ulang.</small>
                    <small class="pf-err" id="err-email" hidden></small>
                </div>
                <div class="pf-f" id="pf-username-field"><label for="pf-username">Username</label><div class="pf-in"><input type="text" id="pf-username" placeholder="Username" autocomplete="username"></div><small class="pf-err" id="err-username" hidden></small></div>
                <div class="pf-f" id="pf-email-password-field" hidden><label for="pf-email-password">Kata sandi saat ini untuk mengubah email</label><div class="pf-in"><input type="password" id="pf-email-password" autocomplete="current-password"></div></div>
            </div>

            <div class="pf-pass">
                <div><span>Kata Sandi</span><em>••••••••••</em></div>
                <button type="button" class="pf-link" data-open="pass">Ubah kata sandi</button>
            </div>
            <div class="pf-verify">
                <b>Verifikasi email</b>
                <span class="pf-verify-status"><small id="pf-email-status">Memuat status email…</small><svg id="pf-email-verified-mark" class="pf-verified-mark" viewBox="0 0 20 20" fill="none" role="img" aria-label="Email terverifikasi" hidden><circle cx="10" cy="10" r="8.5" fill="currentColor"/><path d="m5.8 10.1 2.7 2.7 5.8-6" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <button type="button" class="pf-btn" id="pf-verify-btn" hidden>Kirim tautan verifikasi</button>
            </div>
        </section>

        {{-- ===== Preferensi Kopi ===== --}}
        <section class="pf-card">
            <h2>Preferensi Kopi</h2>
            <div class="pf-two">
                <div class="pf-f">
                    <label for="pf-bean">Preferensi Beans Favorit</label>
                    <select class="pf-sel" id="pf-bean"></select>
                    <small class="pf-hint">Pilihan: Single Origin, Blend, Semua.</small>
                </div>
                <div class="pf-f">
                    <label for="pf-roast">Roasting Profile Favorit</label>
                    <select class="pf-sel" id="pf-roast"></select>
                    <small class="pf-hint">Pilihan: Light, Medium, Dark.</small>
                </div>
            </div>
            <div class="pf-prefs">Preferensi: <i id="chip-bean">Beans: —</i><i id="chip-roast">Roast: —</i></div>
        </section>

        {{-- ===== Aktivitas ===== --}}
        <section class="pf-card">
            <h2>Aktivitas Saya</h2>
            <div class="pf-stats">
                <div class="pf-stat"><b id="pf-review">0</b><small>Review Ditulis</small></div>
                <div class="pf-stat"><b id="pf-fav">0</b><small>Cafe Favorit</small></div>
                <div class="pf-stat"><b id="pf-since">—</b><small>Bergabung Sejak</small></div>
            </div>
        </section>

        {{-- ===== Sesi akun ===== --}}
        <section class="pf-card">
            <h2>Sesi Akun</h2>
            <div class="pf-danger">
                <div><b>Keluar dari akun</b><small>Kamu akan keluar dari akun ini di perangkat ini.</small></div>
                <button type="button" class="pf-btn" data-open="out">Keluar</button>
            </div>
        </section>

        {{-- ===== Zona Berbahaya ===== --}}
        <section class="pf-card">
            <h2>Zona Berbahaya</h2>
            <div class="pf-danger">
                <div><b>Hapus akun</b><small>Akun dan semua review milikmu akan dihapus permanen.</small></div>
                <button type="button" class="pf-btn red" data-open="del">Hapus akun</button>
            </div>
        </section>

        <div class="pf-actions">
            <button type="button" class="pf-btn" id="pf-back">Kembali</button>
            <button type="submit" class="pf-btn dark">Simpan perubahan</button>
        </div>
    </form>
</div>

{{-- ===== Modal: konfirmasi perubahan profil ===== --}}
<div class="pf-modal" id="m-confirm-changes" role="dialog" aria-modal="true" aria-labelledby="mc-t" aria-describedby="mc-desc" hidden>
    <div class="pf-box">
        <h3 id="mc-t">Konfirmasi perubahan</h3>
        <p id="mc-desc">Perubahan berikut akan disimpan ke profilmu:</p>
        <ul class="pf-change-list" id="mc-list"></ul>
        <div class="pf-mf"><button type="button" class="pf-btn" id="mc-cancel">Batal</button><button type="button" class="pf-btn dark" id="mc-confirm">Konfirmasi perubahan</button></div>
    </div>
</div>

<div class="pf-modal" id="m-discard-changes" role="dialog" aria-modal="true" aria-labelledby="mdc-t" aria-describedby="mdc-desc" hidden>
    <div class="pf-box">
        <h3 id="mdc-t">Buang perubahan?</h3>
        <p id="mdc-desc">Perubahan berikut belum disimpan. Yakin ingin membuang semua perubahan?</p>
        <ul class="pf-change-list" id="mdc-list"></ul>
        <div class="pf-mf"><button type="button" class="pf-btn" id="mdc-cancel">Lanjut mengubah</button><button type="button" class="pf-btn dark" id="mdc-confirm">Ya, buang perubahan</button></div>
    </div>
</div>

{{-- ===== Modal: ubah kata sandi (tidak ada di Figma, dibuat sederhana) ===== --}}
<div class="pf-modal" id="m-pass" role="dialog" aria-modal="true" aria-labelledby="mp-t" hidden>
    <form class="pf-box" id="pass-form" novalidate>
        <h3 id="mp-t">Ubah kata sandi</h3>
        <p>Gunakan minimal 8 karakter agar akunmu aman.</p>
        <div class="pf-f"><label for="pw-old">Kata sandi saat ini</label><div class="pf-in"><input type="password" id="pw-old" autocomplete="current-password"></div></div>
        <div class="pf-f"><label for="pw-new">Kata sandi baru</label><div class="pf-in"><input type="password" id="pw-new" autocomplete="new-password"></div></div>
        <div class="pf-f"><label for="pw-new2">Ulangi kata sandi baru</label><div class="pf-in"><input type="password" id="pw-new2" autocomplete="new-password"></div></div>
        <small class="pf-err" id="err-pass" hidden></small>
        <div class="pf-mf"><button type="button" class="pf-btn" data-close>Batal</button><button type="submit" class="pf-btn dark">Simpan</button></div>
    </form>
</div>

{{-- ===== Modal: konfirmasi keluar ===== --}}
<div class="pf-modal" id="m-out" role="dialog" aria-modal="true" aria-labelledby="mo-t" hidden>
    <div class="pf-box">
        <h3 id="mo-t">Keluar dari akun?</h3>
        <p>Kamu perlu masuk lagi untuk memesan dan menulis review.</p>
        <div class="pf-mf" style="margin-top:6px"><button type="button" class="pf-btn" data-close>Batal</button><button type="button" class="pf-btn dark" id="out-ok">Ya, keluar</button></div>
    </div>
</div>

{{-- ===== Modal: konfirmasi hapus akun ===== --}}
<div class="pf-modal" id="m-del" role="dialog" aria-modal="true" aria-labelledby="md-t" hidden>
    <div class="pf-box">
        <h3 id="md-t">Hapus akun?</h3>
        <p>Akun dan semua review milikmu akan dihapus permanen dan tidak bisa dikembalikan.</p>
        <div class="pf-f"><label for="delete-password">Kata sandi</label><div class="pf-in"><input type="password" id="delete-password" autocomplete="current-password"></div></div>
        <div class="pf-mf" style="margin-top:6px"><button type="button" class="pf-btn" data-close>Batal</button><button type="button" class="pf-btn solid-red" id="del-ok">Ya, hapus akun</button></div>
    </div>
</div>
<div class="pf-toast" id="pf-toast" hidden></div>

<script id="profile-js">
    (function () {
        const $ = id => document.getElementById(id);
        const TOKEN = @json(csrf_token());
        const API = '/api/v1';
        const VERIFY_EMAIL_URL = `${API}/auth/resend-verification`;
        const API_LOGOUT_URL = `${API}/auth/logout`;
        const initialsOf = n => n.trim().split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('');
        const USER_ICON = '<svg class="icon"><use href="#pf-user"/></svg>';
        let notifications = [], unreadCount = 0;

        // Data akun dari server (database)
        let saved = { name: '', email: '', username: '', bean: 'Semua', beanId: '', roast: 'Medium', roastId: '', review: 0, fav: 0, since: '', photo: '', emailVerified: false };
        let pendingPhoto = '';

        // Kirim data ke server (Laravel), jawabannya JSON
        async function api(url, method, body) {
            const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': TOKEN };
            if (body !== undefined) headers['Content-Type'] = 'application/json';
            const res = await fetch(url, {
                method, credentials: 'same-origin', headers,
                ...(body === undefined ? {} : { body: JSON.stringify(body) })
            });
            let data = {};
            try { data = await res.json(); } catch (e) {}
            return { ok: res.ok, status: res.status, data };
        }
        const firstError = (data, key) => data.errors?.[key]?.[0] || data.error?.details?.find(item => item.field === key)?.message || '';

        function toast(msg) {
            const t = $('pf-toast'); t.textContent = msg; t.hidden = false;
            clearTimeout(toast.t); toast.t = setTimeout(() => t.hidden = true, 2800);
        }
        function paintAvatars(photo, name) {
            [$('pf-av'), $('pf-hav')].forEach(el => {
                el.style.backgroundImage = photo ? `url('${photo}')` : '';
                if (photo) el.textContent = '';
                else if (name.trim()) el.textContent = initialsOf(name);
                else el.innerHTML = USER_ICON;
            });
        }
        const chips = () => { $('chip-bean').textContent = 'Beans: ' + ($('pf-bean').selectedOptions[0]?.textContent || 'Semua'); $('chip-roast').textContent = 'Roast: ' + ($('pf-roast').selectedOptions[0]?.textContent || 'Medium'); };
        function render() {
            $('pf-name').textContent = saved.name || 'Nama belum diisi';
            $('pf-name').classList.toggle('pf-muted', !saved.name);
            $('pf-mail').textContent = saved.email || 'Email belum diisi';
            $('pf-email-status').textContent = saved.emailVerified ? 'Email sudah terverifikasi.' : 'Email belum terverifikasi.';
            $('pf-email-status').classList.toggle('pf-email-verified-text', saved.emailVerified);
            $('pf-email-verified-mark').hidden = !saved.emailVerified;
            $('pf-verify-btn').hidden = saved.emailVerified;
            $('pf-hname').textContent = saved.name || 'Tamu';
            $('pf-review').textContent = saved.review;
            $('pf-fav').textContent = saved.fav;
            $('pf-since').textContent = saved.since || '—';
            $('pf-fullname').value = saved.name;
            $('pf-email').value = saved.email;
            $('pf-username').value = saved.username || '';
            $('pf-bean').value = saved.beanId || '';
            $('pf-roast').value = saved.roastId || '';
            $('chip-bean').textContent = 'Beans: ' + (saved.bean || 'Semua');
            $('chip-roast').textContent = 'Roast: ' + (saved.roast || 'Medium');
            paintAvatars(saved.photo, saved.name);
        }

        async function loadProfile() {
            const [profileResponse, beansResponse, roastsResponse] = await Promise.all([
                api(`${API}/me`, 'GET'), api(`${API}/master/beans`, 'GET'), api(`${API}/master/roast-levels`, 'GET')
            ]);
            if (!profileResponse.ok || !beansResponse.ok || !roastsResponse.ok) throw new Error('Profil tidak dapat dimuat.');
            const profile = profileResponse.data.data, prefs = profile.preferences || {};
            saved = { name: profile.full_name || '', email: profile.email || '', username: profile.username || '', bean: prefs.bean_type || 'Semua', beanId: prefs.bean_type_id || '', roast: prefs.roast_level || 'Medium', roastId: prefs.roast_level_id || '', review: profile.review_count || 0, fav: profile.wishlist_count || 0, since: profile.created_at ? new Date(profile.created_at).toLocaleDateString('id-ID', { month: 'short', year: 'numeric' }) : '', photo: profile.avatar_url || '', emailVerified: Boolean(profile.email_verified_at) };
            const fill = (select, items, selectedId) => {
                select.replaceChildren(new Option('Semua', ''));
                items.forEach(item => select.add(new Option(item.name, item.id, false, String(item.id) === String(selectedId))));
            };
            fill($('pf-bean'), beansResponse.data.data, saved.beanId);
            fill($('pf-roast'), roastsResponse.data.data, saved.roastId);
            render();
        }

        const modals = { changes: $('m-confirm-changes'), discard: $('m-discard-changes'), pass: $('m-pass'), del: $('m-del'), out: $('m-out') };
        document.body.append(modals.changes, modals.pass, modals.del, modals.out, $('pf-toast'));

        const notifButton = $('pf-bell'), notifMenu = $('pf-notif-menu'), notifList = $('pf-notif-list');
        function updateUnreadCount(count) {
            unreadCount = Math.max(0, Number(count) || 0);
            const badge = $('pf-notif-count'); badge.hidden = unreadCount < 1; badge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
            $('pf-notif-read-all').hidden = unreadCount < 1;
        }
        function renderNotifications(message = '') {
            notifList.replaceChildren();
            if (!notifications.length) {
                const empty = document.createElement('p'); empty.className = 'pf-notif-empty'; empty.textContent = message || 'Belum ada notifikasi.'; notifList.append(empty); return;
            }
            notifications.forEach(item => {
                const button = document.createElement('button'); button.type = 'button'; button.className = `pf-notif-item${item.read_at ? '' : ' unread'}`; button.dataset.notificationId = item.id;
                const title = document.createElement('b'); title.textContent = item.title || 'Notifikasi';
                const body = document.createElement('p'); body.textContent = item.body || '';
                const time = document.createElement('time'); time.dateTime = item.created_at || ''; time.textContent = item.created_at ? new Date(item.created_at).toLocaleString('id-ID') : '';
                button.append(title, body, time); notifList.append(button);
            });
        }
        async function loadNotifications() {
            notifList.replaceChildren(Object.assign(document.createElement('p'), { className: 'pf-notif-empty', textContent: 'Memuat notifikasi…' }));
            const result = await api(`${API}/me/notifications?limit=20`, 'GET');
            if (!result.ok || !result.data.success) throw new Error(result.data.error?.message || 'Notifikasi tidak dapat dimuat.');
            notifications = result.data.data.items || []; updateUnreadCount(result.data.data.unread_count || 0); renderNotifications();
        }
        async function refreshNotificationBadge() {
            try {
                if (!notifMenu.hidden) { await loadNotifications(); return; }
                const result = await api(`${API}/me/notifications?limit=1&unread_only=1`, 'GET');
                if (result.ok && result.data.success) updateUnreadCount(result.data.data.unread_count || 0);
            } catch (_) { /* Biarkan ikon tetap berfungsi saat notifikasi tidak bisa dimuat. */ }
        }
        notifButton.addEventListener('click', async () => {
            const opening = notifMenu.hidden; notifMenu.hidden = !opening; notifButton.setAttribute('aria-expanded', String(opening));
            if (opening) { try { await loadNotifications(); } catch (error) { notifications = []; renderNotifications(error.message); } }
        });
        $('pf-notif-read-all').addEventListener('click', async () => {
            const result = await api(`${API}/me/notifications/read-all`, 'POST');
            if (!result.ok || !result.data.success) { toast(result.data.error?.message || 'Notifikasi gagal diperbarui.'); return; }
            notifications = notifications.map(item => ({ ...item, read_at: item.read_at || new Date().toISOString() })); updateUnreadCount(0); renderNotifications();
        });
        notifList.addEventListener('click', async event => {
            const button = event.target.closest('[data-notification-id]'); if (!button) return;
            const item = notifications.find(notification => String(notification.id) === button.dataset.notificationId); if (!item) return;
            if (!item.read_at) {
                const result = await api(`${API}/me/notifications/${item.id}/read`, 'PATCH');
                if (!result.ok || !result.data.success) { toast(result.data.error?.message || 'Notifikasi gagal diperbarui.'); return; }
                item.read_at = new Date().toISOString(); updateUnreadCount(unreadCount - 1); button.classList.remove('unread');
            }
            if (item.deep_link) {
                const url = new URL(item.deep_link, location.origin);
                if (url.origin === location.origin) location.assign(url.href);
            }
        });
        document.addEventListener('click', event => {
            if (!event.target.closest('.pf-notif-wrap')) { notifMenu.hidden = true; notifButton.setAttribute('aria-expanded', 'false'); }
        });
        document.addEventListener('keydown', event => { if (event.key === 'Escape') { notifMenu.hidden = true; notifButton.setAttribute('aria-expanded', 'false'); } });
        refreshNotificationBadge();
        window.setInterval(refreshNotificationBadge, 30000);

        // --- Foto diunggah memakai endpoint presign dan confirm API ---
        $('pf-photo-btn').addEventListener('click', () => $('pf-photo').click());
        $('pf-photo').addEventListener('change', async e => {
            const f = e.target.files[0], err = $('err-photo');
            err.hidden = true;
            if (!f) return;
            if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { err.textContent = 'Format foto harus JPG, PNG, atau WEBP.'; err.hidden = false; return; }
            if (f.size > 5 * 1024 * 1024) { err.textContent = 'Ukuran foto maksimal 5 MB.'; err.hidden = false; return; }
            pendingPhoto = f;
            paintAvatars(URL.createObjectURL(f), $('pf-fullname').value);
        });

        $('pf-verify-btn').addEventListener('click', async e => {
            const btn = e.currentTarget;
            btn.disabled = true;
            const r = await api(VERIFY_EMAIL_URL, 'POST');
            btn.disabled = false;
            toast(r.ok ? 'Jika email belum terverifikasi, tautan akan dikirim. Periksa kotak masuk kamu.' : 'Gagal mengirim tautan verifikasi. Coba lagi.');
        });

        // --- Isian berubah ---
        $('pf-bean').addEventListener('change', chips);
        $('pf-roast').addEventListener('change', chips);
        $('pf-email').addEventListener('input', () => {
            $('err-email').hidden = true;
            $('pf-email-password-field').hidden = $('pf-email').value.trim().toLowerCase() === saved.email.toLowerCase();
        });
        $('pf-fullname').addEventListener('input', () => {
            $('err-name').hidden = true;
            if (!(pendingPhoto || saved.photo)) paintAvatars('', $('pf-fullname').value);
        });

        let pendingProfileChanges = null;
        function selectedText(id) { return $(id).selectedOptions[0]?.textContent || 'Semua'; }
        function collectProfileChanges() {
            const next = {
                name: $('pf-fullname').value.trim(), email: $('pf-email').value.trim(), username: $('pf-username').value.trim(),
                beanId: $('pf-bean').value || '', bean: selectedText('pf-bean'), roastId: $('pf-roast').value || '', roast: selectedText('pf-roast'), photo: pendingPhoto
            };
            const changes = [];
            if (next.name !== saved.name) changes.push(['Nama lengkap', saved.name || '—', next.name || '—']);
            if (next.email.toLowerCase() !== saved.email.toLowerCase()) changes.push(['Email', saved.email || '—', next.email || '—']);
            if ((next.username || '') !== (saved.username || '')) changes.push(['Username', saved.username || '—', next.username || '—']);
            if (String(next.beanId) !== String(saved.beanId || '')) changes.push(['Preferensi beans', saved.bean || 'Semua', next.bean]);
            if (String(next.roastId) !== String(saved.roastId || '')) changes.push(['Roasting profile', saved.roast || 'Semua', next.roast]);
            if (next.photo) changes.push(['Foto profil', 'Foto saat ini', 'Foto baru dipilih']);
            return { next, changes };
        }
        function hasPendingPhotoChange() { return Boolean(pendingPhoto); }
        function showChangeConfirmation(changes) {
            const list = $('mc-list'); list.replaceChildren();
            changes.forEach(([label, before, after]) => {
                const item = document.createElement('li');
                item.textContent = `${label}: ${before} → ${after}`;
                list.append(item);
            });
            modals.changes.hidden = false; document.body.style.overflow = 'hidden'; $('mc-confirm').focus();
        }
        $('mc-cancel').addEventListener('click', () => { pendingProfileChanges = null; closeModals(); });
        $('mc-confirm').addEventListener('click', async () => {
            if (!pendingProfileChanges) return;
            const pending = pendingProfileChanges; pendingProfileChanges = null;
            closeModals(); await saveProfileChanges(pending);
        });
        async function saveProfileChanges({ next, changes }) {
            const emailChanged = next.email.toLowerCase() !== saved.email.toLowerCase();
            const btn = document.querySelector('#pf-form button[type="submit"]'); if (btn) btn.disabled = true;
            try {
                let photoUploadId = null;
                if (pendingPhoto) {
                    const presign = await api(`${API}/uploads/presign`, 'POST', { purpose: 'avatar', content_type: pendingPhoto.type, size_bytes: pendingPhoto.size });
                    if (!presign.ok) throw new Error(presign.data.error?.message || 'Gagal menyiapkan upload foto.');
                    const upload = presign.data.data;
                    const put = await fetch(upload.upload_url, { method: 'PUT', credentials: 'same-origin', headers: { ...upload.headers, 'X-CSRF-TOKEN': TOKEN }, body: pendingPhoto });
                    if (!put.ok) throw new Error('Foto gagal diunggah.');
                    const confirm = await api(`${API}/uploads/confirm`, 'POST', { upload_id: upload.upload_id });
                    if (!confirm.ok) throw new Error(confirm.data.error?.message || 'Foto gagal dikonfirmasi.');
                    photoUploadId = upload.upload_id;
                }
                const payload = { full_name: next.name, username: next.username || null, photo_upload_id: pendingPhoto ? photoUploadId : undefined };
                if (emailChanged) Object.assign(payload, { email: next.email, current_password: $('pf-email-password').value });
                const profileResult = await api(`${API}/me`, 'PATCH', payload);
                if (!profileResult.ok) {
                    const message = firstError(profileResult.data, 'current_password') || firstError(profileResult.data, 'email') || firstError(profileResult.data, 'username') || profileResult.data.error?.message;
                    throw new Error(message || 'Gagal menyimpan profil.');
                }
                const preferencesResult = await api(`${API}/me/preferences`, 'PUT', { bean_type_id: next.beanId || null, roast_level_id: next.roastId || null });
                if (!preferencesResult.ok) throw new Error(preferencesResult.data.error?.message || 'Profil tersimpan, tetapi preferensi gagal diperbarui.');
                pendingPhoto = null; $('pf-email-password').value = ''; $('pf-photo').value = '';
                await loadProfile();
                toast(emailChanged ? 'Profil disimpan. Verifikasi email baru dari tautan yang dikirim.' : 'Perubahan disimpan.');
            } catch (errorValue) { toast(errorValue.message || 'Gagal menyimpan profil.'); }
            finally { if (btn) btn.disabled = false; }
        }

        // --- Tampilkan ringkasan dan tunggu konfirmasi sebelum menyimpan ---
        $('pf-form').addEventListener('submit', e => {
            e.preventDefault();
            const { next, changes } = collectProfileChanges();
            const name = next.name, email = next.email;
            $('err-name').textContent = 'Nama minimal 2 karakter.';
            $('err-name').hidden = name.length >= 2;
            if (name.length < 2) { $('pf-fullname').focus(); return; }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { $('err-email').textContent = 'Masukkan email yang valid.'; $('err-email').hidden = false; $('pf-email').focus(); return; }
            if (email.toLowerCase() !== saved.email.toLowerCase() && !$('pf-email-password').value) { $('pf-email-password-field').hidden = false; $('pf-email-password').focus(); return; }
            if (!changes.length) { toast('Tidak ada perubahan untuk disimpan.'); return; }
            pendingProfileChanges = { next, changes };
            showChangeConfirmation(changes);
        });

        // --- Kembali ke halaman utama, konfirmasi jika ada perubahan belum disimpan ---
        $('pf-back').addEventListener('click', () => {
            const { changes } = collectProfileChanges();
            if (!changes.length && !hasPendingPhotoChange()) { location.href = @json(route('explore')); return; }
            const list = $('mdc-list'); list.replaceChildren();
            changes.forEach(([label, before, after]) => {
                const item = document.createElement('li');
                item.textContent = `${label}: ${before} → ${after}`;
                list.append(item);
            });
            modals.discard.hidden = false; document.body.style.overflow = 'hidden'; $('mdc-confirm').focus();
        });
        $('mdc-cancel').addEventListener('click', closeModals);
        $('mdc-confirm').addEventListener('click', () => { pendingPhoto = null; location.href = @json(route('explore')); });

        // --- Menu kartu profil (Profil Saya / Keluar) ---
        const pill = $('pf-pill'), menu = $('pf-menu');
        function closeMenu() { menu.hidden = true; pill.setAttribute('aria-expanded', 'false'); }
        pill.addEventListener('click', e => {
            e.stopPropagation();
            menu.hidden = !menu.hidden;
            pill.setAttribute('aria-expanded', String(!menu.hidden));
        });
        document.addEventListener('click', e => { if (!menu.contains(e.target)) closeMenu(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeMenu(); });

        // --- Keluar: setelah dikonfirmasi, kirim permintaan logout ke server ---
        $('out-ok').addEventListener('click', async () => {
            $('out-ok').disabled = true;
            const r = await api(API_LOGOUT_URL, 'POST');
            if (r.ok) location.href = '/';
            else { $('out-ok').disabled = false; toast('Gagal keluar dari akun. Coba lagi.'); }
        });

        // --- Modal: buka / tutup ---
        function openModal(key) { closeMenu(); modals[key].hidden = false; document.body.style.overflow = 'hidden'; const f = modals[key].querySelector('input'); if (f) f.focus(); }
        function closeModals() { Object.values(modals).forEach(m => m.hidden = true); document.body.style.overflow = ''; }
        document.addEventListener('click', e => {
            const o = e.target.closest('[data-open]');
            if (o) openModal(o.dataset.open);
            else if (e.target.closest('[data-close]') || Object.values(modals).includes(e.target)) closeModals();
        });
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModals(); });

        // --- Ubah kata sandi (diperiksa di server) ---
        $('pass-form').addEventListener('submit', async e => {
            e.preventDefault();
            const err = $('err-pass'), a = $('pw-old').value, b = $('pw-new').value, c = $('pw-new2').value;
            const local = !a ? 'Isi kata sandi saat ini.' : b.length < 8 ? 'Kata sandi baru minimal 8 karakter.' : b !== c ? 'Pengulangan kata sandi tidak sama.' : '';
            if (local) { err.textContent = local; err.hidden = false; return; }
            const r = await api(`${API}/me/password`, 'PATCH', { current_password: a, new_password: b });
            if (!r.ok) {
                err.textContent = firstError(r.data, 'current_password') || firstError(r.data, 'new_password') || r.data.error?.message || 'Gagal mengubah kata sandi.';
                err.hidden = false; return;
            }
            err.hidden = true; $('pass-form').reset(); closeModals(); location.href = '/login?password_changed=1';
        });

        // --- Hapus akun permanen dari database ---
        $('del-ok').addEventListener('click', async () => {
            const password = $('delete-password').value;
            if (!password) { toast('Masukkan kata sandi untuk menghapus akun.'); return; }
            const r = await api(`${API}/me`, 'DELETE', { password });
            if (r.ok) location.href = '/';
            else toast(firstError(r.data, 'password') || 'Gagal menghapus akun.');
        });

        loadProfile().catch(error => toast(error.message));
    })();
</script>
@endsection
