@extends('layouts.app')


@section('title', $cafe['name'])

{{-- Navigasi khusus halaman detail kafe --}}
@section('header')
<header class="hbar cafe-header">
    <div class="wrap">
        <div class="h-row">
            <a href="{{ url('/') }}" class="logo"><img src="{{ asset('images/coffenfo-logo.jpg') }}" alt="">coffenfo</a>
            <nav>
                <a href="{{ route('explore') }}" class="on">Jelajah Cafe</a>
                <a href="#" data-open="orders">Riwayat Pesanan</a>
                <span class="loc2"><svg class="icon"><use href="#i-pin"/></svg>Batam</span>
            </nav>
        </div>
    </div>
</header>
@endsection

@section('footer')
<footer class="hbar cafe-footer">
    <div class="wrap">
        <div class="fine"><span>© 2026 Coffenfo • Dibuat untuk pecinta kopi.</span><span class="r"><a href="#">Kebijakan Privasi</a><a href="#">Butuh bantuan?</a></span></div>
        <div class="fine"><span>Halaman contoh • Cafe, ulasan, menu, dan gambar adalah konten ilustrasi.</span></div>
    </div>
</footer>
@endsection

@section('content')
<div id="cafe-api-data" data-public-id="{{ $cafe['public_id'] }}" hidden></div>
@if (session('visit_checkin_success'))
    <p role="status" style="margin:12px 0;padding:12px 16px;border:1px solid #a8d7b5;border-radius:8px;background:#effaf1;color:#205c32">{{ session('visit_checkin_success') }}</p>
@endif


<nav class="crumb"><svg class="icon"><use href="#i-home"/></svg><a href="{{ route('explore') }}">Jelajah Cafe</a><svg class="icon"><use href="#i-right"/></svg><b>{{ $cafe['name'] }}</b></nav>

{{-- ===== Galeri cafe ===== --}}
<div class="gallery" id="gallery">
    <div class="ph"><svg class="icon cup"><use href="#i-cup"/></svg>
        <div class="g-count"><span id="gn">01 / 06</span><span class="dots">@foreach ($gallery as $g)<i></i>@endforeach</span></div>
    </div>
    <div class="ph"><svg class="icon cup"><use href="#i-cup"/></svg>
        <div class="g-act">
            <button class="chipbtn" type="button" id="save" aria-pressed="false"><svg class="icon"><use href="#i-bookmark"/></svg><span id="save-label">Simpan</span></button>
            <button class="chipbtn" type="button" id="share-cafe"><svg class="icon"><use href="#i-share"/></svg><span id="share-label">Bagikan</span></button>
        </div>
    </div>
    <div class="ph"><svg class="icon cup"><use href="#i-cup"/></svg>
        <div class="g-nav">
            <button class="round" type="button" id="prev" aria-label="Foto sebelumnya"><svg class="icon"><use href="#i-left"/></svg></button>
            <button class="round" type="button" id="next" aria-label="Foto berikutnya"><svg class="icon"><use href="#i-right"/></svg></button>
        </div>
    </div>
</div>

{{-- ===== Judul ===== --}}
<div class="d-head">
    <div>
        <div class="eyebrow">{{ $cafe['kind'] }}</div>
        <h1>{{ $cafe['name'] }}</h1>
        <div class="meta">
            <span class="score"><svg class="icon"><use href="#i-star-o"/></svg>{{ $cafe['rating'] }}</span>
            <span>{{ $cafe['reviews'] }} ulasan</span>
            <b>{{ $cafe['price'] }}</b>
            <span class="p"><svg class="icon"><use href="#i-pin"/></svg>{{ $cafe['area'] }}</span>
        </div>
    </div>
    <div class="d-act">
        <span class="status" id="cafe-open-status">Memuat status...</span>
        <a href="{{ route('checkout') }}" class="btn-o" data-open="cart"><svg class="icon"><use href="#i-cart"/></svg>Pesanan</a>
    </div>
</div>
<section class="know cafe-about">
    <h3><svg class="icon"><use href="#i-cup"/></svg>Deskripsi Cafe</h3>
    <p id="cafe-description">{{ $cafe['about'] }}</p>
</section>
<hr class="rule cafe-about-rule">

<div class="detail">
    {{-- ===== Kolom kiri ===== --}}
    <div>
        <section class="know">
            <h3><svg class="icon"><use href="#i-bean"/></svg>Kenali kopimu</h3>
            <dl id="cafe-coffee-profile"></dl>
        </section>

        <div class="tabs-d" id="tabs" role="tablist">
            <button type="button" role="tab" class="on" data-tab="menu" aria-selected="true">Katalog Menu</button>
            <button type="button" role="tab" data-tab="ulasan" aria-selected="false">Review &amp; Rating</button>
            <button type="button" role="tab" data-tab="fas" aria-selected="false">Fasilitas</button>
        </div>

        <section class="d-sec" id="menu">
            <h2 class="serif">Dari bar kopi &amp; dapur</h2>
            <p class="sub">Pilihan favorit untuk menemani ceritamu.</p>
            <div class="pills">@foreach ($cats as $c)<button type="button" class="pill {{ $loop->first ? 'on' : '' }}" data-cat="{{ $c }}">{{ $c }}</button>@endforeach</div>
            <div class="menu-grid">
                @foreach ($menu as [$name, $desc, $price, $cat, $slug, $bg])
                    <article class="menu-card" data-cat="{{ $cat }}">
                        <div class="ph {{ file_exists(public_path("images/menu/$slug.jpg")) ? 'has' : '' }}" style="background:{{ $bg }}">
                            @if (file_exists(public_path("images/menu/$slug.jpg")))<img src="{{ asset("images/menu/$slug.jpg") }}" alt="{{ $name }}">@endif
                            <svg class="icon cup"><use href="#i-cup"/></svg>
                        </div>
                        <div class="t"><strong>{{ $name }}</strong><small>{{ $desc }}</small><b>Rp{{ number_format($price, 0, ',', '.') }}</b></div>
                    </article>
                @endforeach
            </div>
            <p class="note-s">Harga contoh per porsi dalam Rupiah. Ketersediaan &amp; harga dapat berubah.</p>
        </section>

        <section class="d-sec" id="ulasan">
            <div class="rv-top"><h2 class="serif" style="font-size:18px">Review &amp; Rating</h2><button type="button" class="rv-write" data-review-open>Tulis ulasan</button></div>
            <div class="rv-sum"><div class="big">{{ $cafe['rating'] }}</div><div><div class="stars">★★★★★</div><small>Dari {{ $cafe['reviews'] }} ulasan pecinta kopi</small></div></div>
            @foreach ($reviews as [$who, $ini, $when, $text])
                <div class="rv"><div class="av">{{ $ini }}</div><div><strong>{{ $who }}</strong><small>{{ $when }}</small></div><span class="sc">★ 5.0</span><p>{{ $text }}</p></div>
            @endforeach
            <a href="{{ route('cafe.reviews', $cafe['slug']) }}" class="all" @if ($reviewTotal <= 3) hidden @endif>Lihat semua ulasan →</a>
        </section>
    <section class="d-sec" id="fas" hidden>
            <h2 class="serif">Fasilitas</h2>
            <p class="sub">Yang bisa kamu nikmati di {{ $cafe['name'] }}.</p>
            <div class="fac-grid" id="cafe-facilities"></div>
        </section>
    </div>

    {{-- ===== Kolom kanan ===== --}}
    <aside class="aside">
        <section class="box">
            <h3 class="serif">Peta &amp; Lokasi</h3>
            <style>
                /* Gaya khusus halaman ini */
                .menu-card .ph{aspect-ratio:2.1/1}   /* foto menu lebih lebar, seperti Figma */
                .menu-add{display:block;margin:10px auto 0;padding:8px 12px;border:1px solid #d8cdb8;border-radius:8px;background:#fff;color:var(--ink);font:600 10px 'Plus Jakarta Sans',sans-serif;cursor:pointer}
                .menu-add:hover{background:#f4ede2}
                .tabs-d{position:sticky;top:10px;z-index:5;box-shadow:0 6px 16px rgba(59,38,32,.07)}   /* tab ikut menempel saat scroll */
                .tabs-d a{transition:background .15s,color .15s}
                /* Content tabs: persis seperti di Figma */
                .tabs-d{background:#f5f0e6;padding:5px;gap:6px}
                .tabs-d button{display:flex;align-items:center;justify-content:center;gap:7px;border:1px solid transparent;background:none;border-radius:8px;padding:10px 0;font:500 11px 'Plus Jakarta Sans',sans-serif;color:#5b4d42;cursor:pointer;transition:background .15s,color .15s,border-color .15s}
                .tabs-d button:hover{color:var(--ink)}
                .tabs-d button.on{background:#fffdf8;border-color:#eadfc9;color:var(--ink);font-weight:700;box-shadow:0 1px 3px rgba(59,38,32,.08)}
                .tabs-d button.on::before{content:"";width:5px;height:5px;border-radius:50%;background:#d98a4b}
                .tabs-d button:focus-visible{outline:2px solid var(--ink);outline-offset:2px}
                .d-sec[hidden]{display:none}
                .cafe-footer{width:100%;min-height:50px;margin:0;padding:0;display:flex;align-items:center}
                .cafe-footer .wrap{width:100%;max-width:none;height:50px}
                .cafe-header{width:100%;min-height:50px;margin:0;padding:0;display:flex;align-items:center}
                .cafe-header .wrap{width:100%;max-width:none;height:50px}
                .cafe-header .h-row{height:50px}
                .all[hidden]{display:none}
                .fac-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
                .fac-grid div{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--line);border-radius:10px;padding:12px;font-size:11px}
                .fac-grid .ic{width:30px;height:30px;border-radius:8px;background:#f4ede2;display:grid;place-items:center;font-size:15px;color:#5b4d42;flex:none}
                @media(max-width:560px){
                    .fac-grid{grid-template-columns:1fr 1fr}
                    .cafe-header{height:auto;min-height:50px}
                    .cafe-header .wrap,.cafe-footer .wrap{height:auto}
                    .cafe-header .h-row{height:auto;min-height:50px;flex-wrap:wrap;gap:6px;padding:8px 0}
                    .cafe-header .h-row nav{width:100%;justify-content:space-between;gap:8px;font-size:10px}
                    .cafe-header .h-row nav a:not(.on){display:inline}
                    .cafe-footer{height:auto;min-height:50px;padding:8px 0}
                    .cafe-footer .fine{gap:6px}
                    .cafe-footer .fine .r{flex-wrap:wrap;gap:6px 14px}
                }
                /* Tombol simpan: biasa = kotak putih, tersimpan = bulat cokelat (seperti Figma) */
                .sim-card .bm{display:grid;place-items:center;padding:0;border:0;line-height:1;cursor:pointer;transition:background .15s,color .15s}
                .sim-card .bm svg{display:block;margin:0}
                .sim-card .bm.on{background:#3b2620;color:#fff;border-radius:50%}
                .sim-card .bm.on svg,.chipbtn.on svg{fill:currentColor}
                .chipbtn.on{background:#3b2620;color:#fff}
                /* Peta Google Maps */
                .box .map{height:200px;border-radius:10px;overflow:hidden;background:#eef0e0}
                .box .map iframe{display:block;width:100%;height:100%;border:0}
            </style>
            <div class="map">
                {{-- Google Maps tanpa API key. Bisa digeser dan di-zoom seperti Google Maps biasa. --}}
                <iframe id="cafe-map-frame" title="Peta lokasi {{ $cafe['name_map'] }}" loading="lazy" allowfullscreen
                        referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
            <strong id="cafe-map-name">{{ $cafe['name_map'] }}</strong>
            <p class="addr-d" id="cafe-map-address">{{ $cafe['address'] }}</p>
            <a id="cafe-map-directions" href="#" target="_blank" rel="noopener" class="btn-dark"><svg class="icon"><use href="#i-nav"/></svg>Petunjuk Arah</a>
            <div class="hours"><svg class="icon" style="width:25.2px;height:25.2px"><use href="#i-clock"/></svg><div><b>Jam operasional</b><small id="cafe-opening-hours">Memuat jadwal...</small></div></div>
        </section>

        <div id="fasilitas-side">
            <h3 class="serif fac-t">Fasilitas</h3>
            <div class="fac" id="cafe-facilities-side" style="margin-top:20px"></div>
        </div>
    </aside>
</div>

{{-- ===== Cafe serupa ===== --}}
<div class="sim-head">
    <div><h2 class="serif">Cafe Serupa yang Mungkin Anda Suka</h2><p>Tempat baru, cerita berikutnya.</p></div>
    <div class="arrows"><button class="round" type="button" aria-label="Sebelumnya"><svg class="icon"><use href="#i-left"/></svg></button><button class="round" type="button" aria-label="Berikutnya"><svg class="icon"><use href="#i-right"/></svg></button></div>
</div>
<div class="sim">
    @foreach ($similar as [$name, $slug, $rate, $area, $price, $tag, $bg, $publicId, $isSaved])
        <a href="{{ route('dashboard') }}" class="sim-card">
            <div class="ph {{ file_exists(public_path("images/cafes/$slug.jpg")) ? 'has' : '' }}" style="background:{{ $bg }}">
                @if (file_exists(public_path("images/cafes/$slug.jpg")))<img src="{{ asset("images/cafes/$slug.jpg") }}" alt="{{ $name }}">@endif
                <svg class="icon cup"><use href="#i-cup"/></svg>
                <button type="button" class="bm {{ $isSaved ? 'on' : '' }}" data-cafe-id="{{ $publicId }}" aria-pressed="{{ $isSaved ? 'true' : 'false' }}" aria-label="{{ $isSaved ? 'Hapus dari cafe tersimpan' : 'Simpan cafe' }}"><svg class="icon"><use href="#i-bookmark"/></svg></button>
            </div>
            <div class="t"><div class="r1"><strong>{{ $name }}</strong><span>★ {{ $rate }}</span></div><small>{{ $area }} • {{ $price }}</small><em>{{ $tag }}</em></div>
        </a>
    @endforeach
</div>
{{-- Laci Keranjang & Riwayat Pesanan (komponen: resources/views/components/drawers.blade.php) --}}
<x-drawers />
@include('components.review-modal', ['cafe' => $cafe])

{{-- Skrip ditaruh di sini (bukan @push) supaya pasti ikut tampil di layout apa pun --}}
<script id="coffenfo-js">
    // --- Galeri: 3 foto tampil sekaligus, tombol panah menggeser ---
    const G = @json($gallery);
    const slots = document.querySelectorAll('#gallery > .ph');
    const dots  = document.querySelectorAll('#gallery .dots i');
    let i = 0;
    function show() {
        slots.forEach((el, k) => {
            const g = G[(i + k) % G.length];
            el.style.background = g.src ? `url(${g.src}) center/cover` : g.bg;
            el.classList.toggle('has', !!g.src);
        });
        document.getElementById('gn').textContent = String(i + 1).padStart(2, '0') + ' / ' + String(G.length).padStart(2, '0');
        dots.forEach((d, n) => d.classList.toggle('on', n === i));
    }
    document.getElementById('prev').onclick = () => { i = (i - 1 + G.length) % G.length; show(); };
    document.getElementById('next').onclick = () => { i = (i + 1) % G.length; show(); };
    show();

    // --- Filter menu per kategori ---
    const pills = document.querySelectorAll('.pill');
    pills.forEach(p => p.addEventListener('click', () => {
        pills.forEach(x => x.classList.toggle('on', x === p));
        document.querySelectorAll('.menu-card').forEach(c => c.hidden = p.dataset.cat !== 'Semua' && c.dataset.cat !== p.dataset.cat);
    }));

    // --- Content tabs: klik tab = tampilkan panelnya ---
    const tabs   = [...document.querySelectorAll('#tabs button')];
    const panels = { menu: document.getElementById('menu'), ulasan: document.getElementById('ulasan'), fas: document.getElementById('fas') };

    function openTab(name) {
        Object.entries(panels).forEach(([key, el]) => el.hidden = key !== name);
        tabs.forEach(b => {
            const on = b.dataset.tab === name;
            b.classList.toggle('on', on);
            b.setAttribute('aria-selected', on);
        });
    }
    tabs.forEach(b => b.addEventListener('click', () => openTab(b.dataset.tab)));

    // Bisa dibuka langsung dari alamat: /dashboard#ulasan atau /dashboard#fas
    const fromHash = location.hash.slice(1);
    if (panels[fromHash]) openTab(fromHash);

    // --- Simpan atau hapus cafe serupa dari daftar tersimpan ---
    document.querySelectorAll('.sim-card .bm').forEach(button => {
        button.addEventListener('click', async event => {
            event.preventDefault(); event.stopPropagation();
            if (!@json(auth()->check())) { location.href = @json(route('login')); return; }
            const wasSaved = button.getAttribute('aria-pressed') === 'true';
            button.disabled = true;
            try {
                const response = await fetch(`/api/v1/me/saved-cafes/${encodeURIComponent(button.dataset.cafeId)}`, {
                    method: wasSaved ? 'DELETE' : 'POST', credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.error?.message || 'Status simpan cafe gagal diperbarui.');
                const saved = Boolean(result.data.is_saved);
                button.classList.toggle('on', saved);
                button.setAttribute('aria-pressed', String(saved));
                button.setAttribute('aria-label', saved ? 'Hapus dari cafe tersimpan' : 'Simpan cafe');
            } catch (error) { window.alert(error.message); }
            finally { button.disabled = false; }
        });
    });

    const saveCafeButton = document.getElementById('save');
    function setCafeSaved(saved) {
        saveCafeButton.classList.toggle('on', saved);
        saveCafeButton.setAttribute('aria-pressed', String(saved));
        document.getElementById('save-label').textContent = saved ? 'Tersimpan' : 'Simpan';
    }

    // Katalog, menu, dan review memakai endpoint API; server render tetap menjadi fallback.
    (async () => {
        const cafeId = document.getElementById('cafe-api-data').dataset.publicId;
        const get = async path => {
            const response = await fetch(`/api/v1${path}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('API request failed');
            const payload = await response.json();
            if (!payload.success) throw new Error('Invalid API response');
            return payload.data;
        };
        const safeDate = value => new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        const facilityIcon = facility => ({
            wifi: 'wifi', 'wi-fi': 'wifi', ac: 'snow', 'air conditioning': 'snow',
            'power-outlet': 'plug', 'stop kontak': 'plug', 'stopkontak': 'plug',
            'parkir-luas': 'car', parking: 'car', outdoor: 'leaf', 'outdoor-area': 'leaf',
            'smoking-area': 'home', 'non-smoking-area': 'home', toilet: 'home', musala: 'home',
            'pet-friendly': 'heart', 'meeting-room': 'home', 'live-music': 'cup', qris: 'cart', cctv: 'home', reservasi: 'home'
        })[String(facility.slug || facility.name || '').toLowerCase()] || 'home';
        function renderFacilities(facilities) {
            const renderInto = (container, items) => {
                container.replaceChildren(...items.map(facility => {
                    const item = document.createElement('div'), iconBox = document.createElement('span');
                    item.className = 'facility-item'; iconBox.className = 'ic';
                    iconBox.innerHTML = `<svg class="icon"><use href="#i-${facilityIcon(facility)}"></use></svg>`;
                    item.append(iconBox, document.createTextNode(facility.name));
                    return item;
                }));
            };
            renderInto(document.getElementById('cafe-facilities'), facilities);
            renderInto(document.getElementById('cafe-facilities-side'), facilities);
        }
        function renderCoffeeProfile(cafe) {
            const rows = [
                ['Jenis Beans', cafe.beans], ['Asal beans', cafe.species],
                ['Tingkat Roasting', cafe.roast_levels], ['Metode Seduh', cafe.brew_methods],
                ['Cita rasa', cafe.coffee_note]
            ];
            const list = document.getElementById('cafe-coffee-profile');
            list.replaceChildren(...rows.flatMap(([label, values]) => {
                const term = document.createElement('dt'), value = document.createElement('dd');
                term.textContent = label;
                value.textContent = Array.isArray(values)
                    ? values.map(item => item.name).filter(Boolean).join(', ') || '—'
                    : values || '—';
                return [term, value];
            }));
        }
        function renderMap(cafe) {
            const lat = Number(cafe.latitude), lng = Number(cafe.longitude);
            const hasCoordinates = Number.isFinite(lat) && Number.isFinite(lng) && (lat !== 0 || lng !== 0);
            const destination = hasCoordinates ? `${lat},${lng}` : (cafe.address || cafe.name);
            const query = new URLSearchParams({ q: destination, z: '16', hl: 'id', output: 'embed' });
            const directions = new URLSearchParams({ api: '1', destination });
            document.getElementById('cafe-map-frame').src = `https://www.google.com/maps?${query}`;
            document.getElementById('cafe-map-name').textContent = cafe.name || '';
            document.getElementById('cafe-map-address').textContent = cafe.address || '';
            document.getElementById('cafe-map-directions').href = `https://www.google.com/maps/dir/?${directions}`;
        }
        function renderOpeningHours(cafe) {
            const weekday = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Jakarta', weekday: 'short' }).format(new Date());
            const day = ({ Sun: 0, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6 })[weekday];
            const today = (cafe.opening_hours || []).find(hours => Number(hours.day) === day);
            const status = document.getElementById('cafe-open-status');
            const schedule = document.getElementById('cafe-opening-hours');
            if (!today) {
                status.textContent = 'Jadwal belum tersedia';
                schedule.textContent = 'Jadwal belum tersedia';
                return;
            }
            if (today.is_closed) {
                status.textContent = 'Tutup hari ini';
                schedule.textContent = 'Hari ini tutup';
                return;
            }
            const opening = String(today.open_time || '').slice(0, 5);
            const closing = String(today.close_time || '').slice(0, 5);
            status.textContent = cafe.is_open_now ? `Buka · ${opening}–${closing} WIB` : 'Tutup sekarang';
            schedule.textContent = `Hari ini ${opening}–${closing} WIB`;
        }
        try {
            const [cafe, menu, reviewResult, summary] = await Promise.all([
                get(`/cafes/${cafeId}`), get(`/cafes/${cafeId}/menu`),
                get(`/cafes/${cafeId}/reviews?per_page=3`), get(`/cafes/${cafeId}/rating-summary`)
            ]);
            document.querySelector('.d-head h1').textContent = cafe.name;
            document.getElementById('cafe-description').textContent = cafe.description || 'Deskripsi cafe belum tersedia.';
            document.querySelector('.d-head .score').lastChild.textContent = Number(cafe.avg_rating || 0).toFixed(1);
            document.querySelector('.d-head .meta span:nth-child(2)').textContent = `${cafe.review_count} ulasan`;
            document.querySelector('.d-head .meta .p').lastChild.textContent = cafe.address || '';
            renderFacilities(cafe.facilities || []);
            renderCoffeeProfile(cafe);
            renderMap(cafe);
            renderOpeningHours(cafe);
            setCafeSaved(Boolean(cafe.is_saved));

            const menuGrid = document.querySelector('#menu .menu-grid');
            if (Array.isArray(menu) && menu.length) {
                menuGrid.replaceChildren(...menu.map(item => {
                    const card = document.createElement('article'); card.className = 'menu-card'; card.dataset.cat = item.category.name;
                    const photo = document.createElement('div'); photo.className = 'ph';
                    if (item.image_url) { const img = document.createElement('img'); img.src = item.image_url; img.alt = item.name; photo.append(img); }
                    const info = document.createElement('div'); info.className = 't';
                    const name = document.createElement('strong'); name.textContent = item.name;
                    const description = document.createElement('small'); description.textContent = item.description || '';
                    const add = document.createElement('button'); add.type = 'button'; add.className = 'menu-add'; add.dataset.addCart = item.id;
                    add.dataset.priceLabel = `Rp${Number(item.price).toLocaleString('id-ID')}`;
                    add.textContent = item.is_available ? add.dataset.priceLabel : 'Menu habis'; add.disabled = !item.is_available;
                    info.append(name, description, add); card.append(photo, info); return card;
                }));
            }
            const reviewList = document.querySelector('#ulasan');
            const photoLightbox = document.createElement('div'); photoLightbox.className = 'rv-photo-lightbox'; photoLightbox.hidden = true;
            photoLightbox.setAttribute('role', 'dialog'); photoLightbox.setAttribute('aria-modal', 'true'); photoLightbox.setAttribute('aria-label', 'Foto review');
            const lightboxImage = document.createElement('img'); lightboxImage.alt = '';
            const closeLightbox = document.createElement('button'); closeLightbox.type = 'button'; closeLightbox.className = 'rv-photo-close'; closeLightbox.setAttribute('aria-label', 'Tutup foto'); closeLightbox.textContent = '×';
            photoLightbox.append(lightboxImage, closeLightbox); document.body.append(photoLightbox);
            const hidePhotoLightbox = () => { photoLightbox.hidden = true; lightboxImage.removeAttribute('src'); };
            reviewList.addEventListener('click', event => {
                const photoButton = event.target.closest('[data-review-photo]');
                if (!photoButton) return;
                lightboxImage.src = photoButton.dataset.reviewPhoto;
                lightboxImage.alt = photoButton.dataset.reviewPhotoAlt || 'Foto review';
                photoLightbox.hidden = false;
                closeLightbox.focus();
            });
            closeLightbox.addEventListener('click', hidePhotoLightbox);
            photoLightbox.addEventListener('click', event => { if (event.target === photoLightbox) hidePhotoLightbox(); });
            document.addEventListener('keydown', event => { if (event.key === 'Escape' && !photoLightbox.hidden) hidePhotoLightbox(); });
            const summaryBox = reviewList.querySelector('.rv-sum');
            summaryBox.querySelector('.big').textContent = Number(summary.avg_rating).toFixed(1);
            summaryBox.querySelector('small').textContent = `Dari ${summary.total_reviews} ulasan pecinta kopi`;
            reviewList.querySelectorAll('.rv').forEach(row => row.remove());
            const allLink = reviewList.querySelector('.all');
            allLink.hidden = Number(summary.total_reviews || 0) <= 3;
            (Array.isArray(reviewResult) ? reviewResult : []).forEach(review => {
                const name = review.user?.name || 'Pengguna Anonim';
                const initials = name.split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase();
                const row = document.createElement('div'); row.className = 'rv';
                const avatar = document.createElement('div'); avatar.className = 'av'; avatar.textContent = initials;
                const who = document.createElement('div'); const strong = document.createElement('strong'); strong.textContent = name;
                const date = document.createElement('small'); date.textContent = safeDate(review.created_at); who.append(strong, date);
                const rating = document.createElement('span'); rating.className = 'sc'; rating.textContent = `★ ${Number(review.rating).toFixed(1)}`;
                const comment = document.createElement('p'); comment.textContent = review.comment || '';
                row.append(avatar, who, rating, comment);
                const photoUrls = (review.photos || []).map(value => {
                    try { const url = new URL(value, location.origin); return ['http:', 'https:'].includes(url.protocol) ? url.href : ''; }
                    catch (_) { return ''; }
                }).filter(Boolean);
                if (photoUrls.length) {
                    const photos = document.createElement('div'); photos.className = 'rv-photos';
                    photoUrls.forEach((url, index) => {
                        const link = document.createElement('button'); link.type = 'button'; link.dataset.reviewPhoto = url;
                        link.dataset.reviewPhotoAlt = `Foto review ${index + 1}`; link.setAttribute('aria-label', `Lihat foto review ${index + 1}`);
                        const img = document.createElement('img'); img.src = url; img.alt = `Foto review ${index + 1}`; img.loading = 'lazy';
                        link.append(img); photos.append(link);
                    });
                    row.append(photos);
                }
                reviewList.insertBefore(row, allLink);
            });
        } catch (_) {
            // Biarkan data hasil render server terlihat jika API tidak tersedia.
        }
    })();

    document.addEventListener('click', async event => {
        const share = event.target.closest('#share-cafe');
        if (share) {
            const label = document.getElementById('share-label');
            const originalLabel = label.textContent;
            try {
                if (navigator.share) {
                    await navigator.share({ title: document.querySelector('.d-head h1').textContent, url: location.href });
                    label.textContent = 'Tautan dibagikan';
                } else if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(location.href);
                    label.textContent = 'Tautan disalin';
                } else {
                    window.prompt('Salin tautan kafe ini:', location.href);
                    return;
                }
                setTimeout(() => { label.textContent = originalLabel; }, 2000);
            } catch (error) {
                if (error.name !== 'AbortError') window.alert('Tautan kafe gagal dibagikan.');
            }
            return;
        }
        const save = event.target.closest('#save');
        if (save) {
            if (!@json(auth()->check())) { location.href = @json(route('login')); return; }
            const wasSaved = save.classList.contains('on');
            save.disabled = true;
            try {
                const response = await fetch(`/api/v1/me/saved-cafes/${encodeURIComponent(document.getElementById('cafe-api-data').dataset.publicId)}`, {
                    method: wasSaved ? 'DELETE' : 'POST', credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.error?.message || 'Kafe gagal disimpan.');
                setCafeSaved(Boolean(result.data.is_saved));
            } catch (error) { window.alert(error.message); }
            finally { save.disabled = false; }
            return;
        }
        const button = event.target.closest('[data-add-cart]');
        if (!button) return;
        if (!@json(auth()->check())) { location.href = @json(route('login')); return; }
        button.disabled = true;
        try {
            const cartResponse = await fetch('/api/v1/cart', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            const cartResult = await cartResponse.json();
            if (!cartResponse.ok || !cartResult.success) throw new Error(cartResult.error?.message || 'Keranjang tidak dapat dimuat.');
            const existing = cartResult.data.items.find(item => String(item.menu_item_id) === button.dataset.addCart);
            const response = await fetch(`/api/v1/cart/items/${button.dataset.addCart}`, {
                method: 'PUT', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ quantity: (existing?.quantity || 0) + 1 })
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.error?.message || 'Menu gagal ditambahkan.');
            button.textContent = 'Ditambahkan';
            document.querySelector('[data-open="cart"]')?.click();
        } catch (error) { button.textContent = error.message; setTimeout(() => { button.textContent = button.dataset.priceLabel; }, 2500); }
        finally { button.disabled = false; }
    });
</script>
@endsection
