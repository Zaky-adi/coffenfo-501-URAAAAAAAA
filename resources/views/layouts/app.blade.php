<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Coffenfo') - Coffenfo</title>
    <link rel="icon" href="{{ asset('images/coffenfo-logo.jpg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/user.css') }}">
    <style>
        /* Dropdown lokasi di navbar */
        .locwrap{position:relative}
        .loc{cursor:pointer;font-family:inherit;color:inherit}
        .loc .chev{transition:transform .15s}
        .loc[aria-expanded="true"] .chev{transform:rotate(180deg)}
        .loc:focus-visible{outline:2px solid #3b2620;outline-offset:2px}
        .locmenu{position:absolute;right:0;top:calc(100% + 8px);z-index:60;min-width:200px;margin:0;padding:6px;list-style:none;border:1px solid #eae2d3;border-radius:12px;background:#fff;box-shadow:0 12px 30px rgba(59,38,32,.14)}
        .locmenu[hidden]{display:none}
        .locmenu button{display:flex;align-items:center;justify-content:space-between;gap:10px;width:100%;padding:9px 12px;border:0;border-radius:8px;background:none;font:500 11.5px 'Plus Jakarta Sans',sans-serif;color:#3b2620;text-align:left;cursor:pointer}
        .locmenu button:hover,.locmenu button:focus-visible{background:#f4ede2;outline:0}
        .locmenu button[aria-selected="true"]{background:#f7ece0;font-weight:700}
        .locmenu .tick{font-size:11px;color:#cd7f3a;opacity:0}
        .locmenu button[aria-selected="true"] .tick{opacity:1}
    </style>
</head>
<body>

{{-- Ikon SVG (dipakai lewat <use href="#nama">) --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="M16.5 16.5L21 21" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></symbol>
    <symbol id="i-pin" viewBox="0 0 24 24"><path d="M12 21s7-6.2 7-11.5A7 7 0 005 9.5C5 14.8 12 21 12 21z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="12" cy="9.5" r="2.5" fill="none" stroke="currentColor" stroke-width="2"/></symbol>
    <symbol id="i-star" viewBox="0 0 24 24"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z" fill="currentColor"/></symbol>
    <symbol id="i-heart" viewBox="0 0 24 24"><path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0112 7.6a4.3 4.3 0 017.5 2.2C19.5 15.4 12 20 12 20z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></symbol>
    <symbol id="i-down" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="i-right" viewBox="0 0 24 24"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="i-bean" viewBox="0 0 24 24"><ellipse cx="12" cy="12" rx="6.5" ry="10" transform="rotate(35 12 12)" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M8 17c4-2 5-6 8-10" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round"/></symbol>
    <symbol id="i-cup" viewBox="0 0 24 24"><path d="M4 9h13v5a5 5 0 01-5 5H9a5 5 0 01-5-5V9zM17 10h1.5a2.5 2.5 0 010 5H17M8 3v3M12 3v3" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="i-wifi" viewBox="0 0 24 24"><path d="M3 9a14 14 0 0118 0M6 12.5a9.5 9.5 0 0112 0M9 16a5 5 0 016 0" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/><circle cx="12" cy="19.5" r="1.3" fill="currentColor"/></symbol>
    <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="i-bookmark" viewBox="0 0 24 24"><path d="M6 3h12v18l-6-4-6 4z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></symbol>
    <symbol id="i-share" viewBox="0 0 24 24"><circle cx="18" cy="5" r="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="6" cy="12" r="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="18" cy="19" r="2.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M8.2 10.8l7.6-4.4M8.2 13.2l7.6 4.4" stroke="currentColor" stroke-width="1.8"/></symbol>
    <symbol id="i-cart" viewBox="0 0 24 24"><path d="M3 4h2.5l2 11h10l2-8H7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9" cy="19.5" r="1.3" fill="currentColor"/><circle cx="17" cy="19.5" r="1.3" fill="currentColor"/></symbol>
    <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 7v5l3 2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
    <symbol id="i-nav" viewBox="0 0 24 24"><path d="M4 11l16-7-7 16-2-7-7-2z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></symbol>
    <symbol id="i-left" viewBox="0 0 24 24"><path d="M15 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="i-star-o" viewBox="0 0 24 24"><path d="M12 3.5l2.5 5.3 5.8.8-4.2 4.1 1 5.8L12 16.7l-5.1 2.8 1-5.8-4.2-4.1 5.8-.8z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></symbol>
    <symbol id="i-plug" viewBox="0 0 24 24"><path d="M9 3v5M15 3v5M6 8h12v3a6 6 0 01-12 0V8zM12 17v4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="i-snow" viewBox="0 0 24 24"><path d="M12 3v18M4.2 7.5l15.6 9M19.8 7.5l-15.6 9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
    <symbol id="i-leaf" viewBox="0 0 24 24"><path d="M5 19c0-9 5-14 15-14 0 10-5 15-14 15M5 19l8-8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="i-car" viewBox="0 0 24 24"><path d="M4 16v-4l2-5h12l2 5v4M4 16h16M4 16v2h3v-2M17 16v2h3v-2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="8" cy="13" r=".9" fill="currentColor"/><circle cx="16" cy="13" r=".9" fill="currentColor"/></symbol>
    <symbol id="i-laptop" viewBox="0 0 24 24"><path d="M5 6h14v9H5zM3 19h18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
</svg>

@php($locationOptions = ['Batam Center', 'Batam Kota', 'Nagoya', 'Sekupang', 'Lubuk Baja', 'Batu Ampar'])

{{-- Halaman anak boleh mengganti header lewat @section('header') --}}
@hasSection('header')
    @yield('header')
@else
<header class="nav">
    <div class="wrap">
        <a href="{{ url('/') }}" class="logo"><img src="{{ asset('images/coffenfo-logo.jpg') }}" alt="">Coffenfo</a>

        <form class="search" action="{{ route('explore') }}" method="get">
            <svg class="icon"><use href="#i-search"/></svg>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari cafe, lokasi, atau menu...">
        </form>

        <div class="loc-dropdown" id="location-dropdown">
            <select class="loc-source" aria-hidden="true" tabindex="-1">
                @foreach ($locationOptions as $district)
                    <option value="{{ $district }}" @selected($district === 'Batam Center')>{{ $district }}</option>
                @endforeach
            </select>
            <button class="loc-trigger" id="location-trigger" type="button" aria-label="Pilih lokasi" aria-haspopup="listbox" aria-expanded="false" aria-controls="location-options">
                <svg class="icon loc-pin"><use href="#i-pin"/></svg>
                <span id="location-value">Batam Center</span>
                <svg class="icon loc-chevron"><use href="#i-down"/></svg>
            </button>
            <div class="loc-menu" id="location-options" role="listbox" aria-label="Pilihan lokasi" hidden>
                @foreach ($locationOptions as $district)
                    <button class="loc-option" type="button" role="option" data-value="{{ $district }}" aria-selected="{{ $district === 'Batam Center' ? 'true' : 'false' }}" tabindex="-1">
                        <span>{{ $district }}</span>
                        <svg class="icon loc-check" aria-hidden="true" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                @endforeach
            </div>
        </div>
        <a href="{{ Route::has('profile') ? route('profile') : '#' }}" class="avatar" id="nav-avatar" title="Profil Saya" aria-label="Profil Saya"@if (auth()->check() && auth()->user()->photo) style="background:url('{{ auth()->user()->photo }}') center/cover"@endif>@if (auth()->check())@unless (auth()->user()->photo){{ collect(explode(' ', auth()->user()->name))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join('') }}@endunless @else<svg class="icon" viewBox="0 0 24 24" style="font-size:15px"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>@endif</a>
    </div>
</header>
@endif

<main class="page">
    <div class="wrap">
        @yield('content')
    </div>
</main>

<<<<<<< Updated upstream
<script id="loc-script">
    // Dropdown lokasi: klik tombol -> daftar muncul; pilih -> label berubah dan pilihan diingat di browser
    (function () {
        const KEY = 'coffenfo.location';
        const btn = document.getElementById('loc-btn'), menu = document.getElementById('loc-menu'), label = document.getElementById('loc-label');
        if (!btn) return;
        const items = [...menu.querySelectorAll('button')];

        function setLoc(v, save) {
            label.textContent = v;
            items.forEach(i => i.setAttribute('aria-selected', String(i.dataset.v === v)));
        const source = dropdown.querySelector('.loc-source');
        let closeTimer;

        function closeDropdown(returnFocus = false) {
            dropdown.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            clearTimeout(closeTimer);
            closeTimer = setTimeout(() => { menu.hidden = true; }, 180);
            if (returnFocus) trigger.focus();
        }

        function openDropdown(focusSelected = false) {
            clearTimeout(closeTimer);
            menu.hidden = false;
            requestAnimationFrame(() => dropdown.classList.add('is-open'));
            trigger.setAttribute('aria-expanded', 'true');
            if (focusSelected) (options.find(option => option.getAttribute('aria-selected') === 'true') || options[0])?.focus();
        }

        function selectOption(option) {
            source.value = option.dataset.value;
            valueLabel.textContent = option.dataset.value;
            options.forEach(item => item.setAttribute('aria-selected', String(item === option)));
            source.dispatchEvent(new Event('change', { bubbles: true }));
            document.dispatchEvent(new CustomEvent('coffenfo:location-change', {
                detail: { name: option.dataset.value }
            }));
            closeDropdown(true);
        }

        trigger.addEventListener('click', () => {
            if (menu.hidden) openDropdown();
            else closeDropdown();
        });

        trigger.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                openDropdown(true);
            }
        });

        options.forEach((option, index) => {
            option.addEventListener('click', () => selectOption(option));
            option.addEventListener('keydown', event => {
                let nextIndex = index;
                if (event.key === 'ArrowDown') nextIndex = (index + 1) % options.length;
                else if (event.key === 'ArrowUp') nextIndex = (index - 1 + options.length) % options.length;
                else if (event.key === 'Home') nextIndex = 0;
                else if (event.key === 'End') nextIndex = options.length - 1;
                else if (event.key === 'Escape') {
                    event.preventDefault();
                    closeDropdown(true);
                    return;
                } else if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    selectOption(option);
                    return;
                } else return;
                event.preventDefault();
                options[nextIndex].focus();
            });
        });

        document.addEventListener('click', event => {
            if (!dropdown.contains(event.target)) closeDropdown();
        });
        dropdown.addEventListener('focusout', event => {
            if (!dropdown.contains(event.relatedTarget)) closeDropdown();
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !menu.hidden) closeDropdown(true);
        });
    })();
</script>
</body>
</html>
