@extends('layouts.app')

@section('title', 'Review & Rating')

@section('content')
<style>
    /* ===== Halaman Review & Rating (kelas diawali "rv-") ===== */
    .rv-title{font-size:24px;font-weight:700;color:#3b2620}
    .rv-sub{margin:6px 0 22px;font-size:11px;color:#8a7f74}
    .rv-grid{display:grid;grid-template-columns:300px minmax(0,1fr);gap:22px;align-items:start}
    .rv-side{display:grid;gap:14px;position:sticky;top:80px}
    .rv-card0{padding:20px;border:1px solid #eae2d3;border-radius:14px;background:#fff}
    .rv-big{font-family:'Lora',Georgia,serif;font-size:44px;font-weight:500;line-height:1;color:#3b2620}
    .rv-big small{font-family:'Plus Jakarta Sans',sans-serif;font-size:12px;color:#8a7f74;font-weight:400}
    .rv-starsrow{margin:10px 0 4px;color:#e8a317;letter-spacing:2px;font-size:15px}
    .rv-based{font-size:10px;color:#8a7f74;margin-bottom:16px}
    .rv-bars{display:grid;gap:9px;margin-bottom:18px}
    .rv-bars div{display:grid;grid-template-columns:26px 1fr 30px;gap:8px;align-items:center;font-size:10px;color:#5b4d42}
    .rv-bars i{display:block;height:6px;border-radius:9px;background:#f0e8da;overflow:hidden}
    .rv-bars i::after{content:"";display:block;height:100%;width:var(--w);background:#cd7f3a;border-radius:9px}
    .rv-bars span{text-align:right;color:#8a7f74}
    .rv-btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;height:40px;border:1px solid #3b2620;border-radius:9px;background:#3b2620;color:#fff;font:600 11.5px 'Plus Jakarta Sans',sans-serif;text-decoration:none;cursor:pointer}
    .rv-btn:hover{background:#523830}
    .rv-btn.line{background:#fff;color:#3b2620;border-color:#d8cdb8}
    .rv-btn.line:hover{background:#f4ede2}
    .rv-btn .icon{font-size:13px}

    .rv-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
    .rv-head h2{font-size:15px;font-weight:700}
    .rv-tools{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .rv-pill{padding:6px 13px;border:1px solid #eae2d3;border-radius:99px;background:#fff;font:500 10.5px 'Plus Jakarta Sans',sans-serif;color:#3b2620;cursor:pointer}
    .rv-pill.on{background:#3b2620;border-color:#3b2620;color:#fff}
    .rv-sort{padding:6px 10px;border:1px solid #eae2d3;border-radius:8px;background:#fff;font:500 10.5px 'Plus Jakarta Sans',sans-serif;color:#3b2620}
    .rv-list{display:grid;gap:14px}
    .rv-card{padding:18px;border:1px solid #eae2d3;border-radius:14px;background:#fff}
    .rv-who{display:flex;align-items:center;gap:10px}
    .rv-av{display:grid;place-items:center;width:34px;height:34px;border-radius:50%;background:#8a6a55;color:#fff;font-size:10px;font-weight:700}
    .rv-who b{display:block;font-size:12px}.rv-who small{font-size:9.5px;color:#8a7f74}
    .rv-st{margin:10px 0 8px;font-size:12px;letter-spacing:1px}
    .rv-st .on{color:#e8a317}.rv-st .off{color:#e3dacb}
    .rv-card p{font-size:11.5px;line-height:1.7;color:#5b4d42}
    .rv-phs{display:flex;gap:8px;margin-top:12px}
    .rv-ph{display:grid;place-items:center;width:62px;height:62px;border-radius:9px;background-size:cover;background-position:center;color:rgba(255,255,255,.7);font-size:15px}
    .rv-ph img{width:100%;height:100%;border-radius:9px;object-fit:cover}
    .rv-ph[data-photo-index]{padding:0;border:0;cursor:zoom-in}
    .rv-ph.t0{background:linear-gradient(135deg,#c08a55,#6b4a35)}.rv-ph.t1{background:linear-gradient(135deg,#a37350,#523827)}
    .rv-ph.t2{background:linear-gradient(135deg,#d09a62,#7a5438)}.rv-ph.t3{background:linear-gradient(135deg,#8a6244,#3f2a1e)}
    .rv-ph.more{background:#3b2620;color:#fff;font-size:13px;font-weight:700}
    .rv-act{display:flex;justify-content:space-between;margin-top:14px;padding-top:12px;border-top:1px solid #eae2d3}
    .rv-act button{display:inline-flex;align-items:center;gap:6px;border:0;background:none;font:500 10px 'Plus Jakarta Sans',sans-serif;color:#5b4d42;cursor:pointer}
    .rv-act button:hover{color:#3b2620}
    .rv-act button.on{color:#cd7f3a;font-weight:700}
    .rv-act button:disabled{color:#a79d90;cursor:default}
    .rv-empty{padding:40px 0;text-align:center;font-size:12px;color:#8a7f74}
    .rv-more{margin-top:14px}
    [hidden]{display:none!important}

    /* modal */
    .rv-modal{position:fixed;inset:0;z-index:9999;display:grid;place-items:center;padding:16px;background:rgba(59,38,32,.62);overflow-y:auto}
    .rv-box{width:min(480px,100%);padding:24px;border-radius:16px;background:#fff;box-shadow:0 24px 60px rgba(0,0,0,.3)}
    .rv-mh{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:18px}
    .rv-mh h2{font-size:17px;font-weight:700}.rv-mh p{margin-top:3px;font-size:10px;color:#8a7f74}
    .rv-close{width:28px;height:28px;border:1px solid #eae2d3;border-radius:50%;background:#fff;font-size:12px;cursor:pointer;color:#3b2620}
    .rv-lab{display:block;margin:14px 0 8px;font-size:10.5px;font-weight:700}
    .rv-stars{display:flex;flex-direction:row-reverse;justify-content:flex-end;gap:4px}
    .rv-stars input{position:absolute;opacity:0;pointer-events:none}
    .rv-stars label{font-size:28px;line-height:1;color:#ddd3c2;cursor:pointer;transition:color .1s}
    .rv-stars input:checked ~ label,.rv-stars label:hover,.rv-stars label:hover ~ label{color:#e8a317}
    .rv-stars:has(input:focus-visible){outline:2px solid #cd7f3a;outline-offset:3px;border-radius:6px}
    .rv-ta{position:relative}
    .rv-ta textarea{width:100%;min-height:96px;padding:12px 14px 26px;border:1px solid #e8c9a8;border-radius:10px;background:#fffdf8;font:11.5px/1.6 'Plus Jakarta Sans',sans-serif;color:#3b2620;resize:vertical}
    .rv-ta textarea:focus{outline:0;border-color:#cd7f3a;box-shadow:0 0 0 3px rgba(205,127,58,.15)}
    .rv-ta span{position:absolute;right:12px;bottom:8px;font-size:9px;color:#a79d90}
    .rv-drop{display:block;padding:18px;border:1.5px dashed #e8c9a8;border-radius:12px;background:#fffaf3;text-align:center;cursor:pointer}
    .rv-drop.over{background:#fbeedd;border-color:#cd7f3a}
    .rv-drop input{position:absolute;opacity:0;width:0;height:0}
    .rv-drop .ic{display:grid;place-items:center;width:30px;height:30px;margin:0 auto 8px;border-radius:50%;background:#fbeedd;color:#cd7f3a;font-size:15px}
    .rv-drop b{display:block;font-size:11px}.rv-drop small{display:block;margin-top:4px;font-size:9px;color:#8a7f74}
    .rv-thumbs{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
    .rv-th{position:relative;display:grid;place-items:center;width:46px;height:46px;border-radius:8px;overflow:hidden;background:#f4ede2}
    .rv-th img{width:100%;height:100%;object-fit:cover}
    .rv-th button{position:absolute;top:2px;right:2px;width:16px;height:16px;padding:0;border:0;border-radius:50%;background:#3b2620;color:#fff;font-size:8px;line-height:1;cursor:pointer}
    .rv-th.add{border:1px dashed #cfc3ad;background:#fff;color:#5b4d42;font-size:16px;cursor:pointer}
    .rv-err{display:block;margin-top:6px;font-size:9.5px;color:#b03a3a}
    .rv-note{display:flex;align-items:flex-start;gap:8px;margin-top:16px;padding:10px 12px;border:1px solid #f1d27a;border-radius:8px;background:#fff7d6;color:#684d00;font-size:10px;line-height:1.5}.rv-note svg{width:16px;height:16px;flex:none;margin-top:1px}
    .rv-mf{display:grid;grid-template-columns:1fr 2fr;gap:10px;margin-top:14px}
    .rv-toast{position:fixed;left:50%;bottom:28px;z-index:10000;display:flex;align-items:center;gap:12px;width:max-content;max-width:min(360px,calc(100% - 32px));min-height:64px;padding:12px 14px;border:1px solid;border-radius:12px;transform:translateX(-50%);font-size:11px;line-height:1.45;box-shadow:0 8px 24px rgba(0,0,0,.18)}.rv-toast>span{min-width:0;overflow-wrap:anywhere}.rv-toast svg{width:35px;height:35px;flex:none;margin:auto 0}.rv-toast b{display:block;margin-bottom:2px;font-size:11px}.rv-toast-success{border-color:#a8d7b5;background:#effaf1;color:#205c32}.rv-toast-error{border-color:#efb5b5;background:#fff1f1;color:#8b2525}.rv-toast-warning{border-color:#f1d27a;background:#fff7d6;color:#684d00}
    .rv-lightbox{position:fixed;inset:0;z-index:10001;display:grid;place-items:center;padding:56px 72px;background:rgba(20,14,12,.62);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}
    .rv-lightbox img{max-width:100%;max-height:100%;object-fit:contain}
    .rv-lightbox button{position:absolute;display:grid;place-items:center;padding:0;border:1px solid rgba(255,255,255,.45);border-radius:50%;background:rgba(255,255,255,.12);color:#fff;line-height:1;cursor:pointer}
    .rv-lightbox-close{top:18px;right:20px;width:40px;height:40px;font-size:24px}
    .rv-lightbox-prev,.rv-lightbox-next{top:50%;width:44px;height:44px;font-size:24px;transform:translateY(-50%)}
    .rv-lightbox-prev{left:16px}.rv-lightbox-next{right:16px}
    .rv-lightbox-count{position:absolute;bottom:18px;color:#fff;font-size:12px}
    @media(max-width:860px){.rv-grid{grid-template-columns:1fr}.rv-side{position:static}}
</style>

{{-- Ikon khusus halaman ini --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="rv-pen" viewBox="0 0 24 24"><path d="M4 20l1-4L16.5 4.5a2.1 2.1 0 013 3L8 19l-4 1zM14 7l3 3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="rv-thumb" viewBox="0 0 24 24"><path d="M7 11v9H4v-9h3zM7 11l4-7c1.5 0 2.5 1 2.2 2.6L12.6 9H19a2 2 0 012 2.3l-1.2 7A2 2 0 0117.8 20H7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></symbol>
    <symbol id="rv-flag" viewBox="0 0 24 24"><path d="M5 21V4M5 4h11l-2 4 2 4H5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="rv-camera" viewBox="0 0 24 24"><path d="M4 8h3l1.5-2h7L17 8h3v11H4V8z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="13.5" r="3.2" fill="none" stroke="currentColor" stroke-width="1.8"/></symbol>
    <symbol id="rv-send" viewBox="0 0 24 24"><path d="M21 3L3 10.5l7 3 3 7L21 3zM10 13.5L21 3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></symbol>
    <symbol id="rv-warning" viewBox="0 0 24 24"><path d="M12 3 2.8 20h18.4L12 3Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M12 9v5m0 3h.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></symbol>
    <symbol id="rv-success" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="rv-error" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m9 9 6 6m0-6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
</svg>

<nav class="crumb"><a href="{{ route('explore') }}">Jelajahi Cafe</a> &rsaquo; <a href="{{ route('cafe.detail', $cafe['slug']) }}">{{ $cafe['name'] }}</a> &rsaquo; <b>Review &amp; Rating</b></nav>

<h1 class="rv-title" id="rv-page" data-cafe-id="{{ $cafe['public_id'] }}">Review &amp; Rating</h1>
<p class="rv-sub">{{ $cafe['name'] }} · {{ $cafe['area'] }}</p>

<div class="rv-grid">
    {{-- ===== Ringkasan (kiri) ===== --}}
    <aside class="rv-side">
        <section class="rv-card0">
            <div class="rv-big"><span id="rv-average">0.0</span> <small>/ 5.0</small></div>
            <div class="rv-starsrow">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
            <div class="rv-based" id="rv-based">Berdasarkan 0 review</div>
            <div class="rv-bars" id="rv-bars"></div>
            <button type="button" class="rv-btn" data-open><svg class="icon"><use href="#rv-pen"/></svg>Tulis Review</button>
        </section>
        <a href="{{ route('cafe.detail', $cafe['slug']) }}" class="rv-btn">Kembali</a>
    </aside>

    {{-- ===== Daftar review (kanan) ===== --}}
    <section>
        <div class="rv-head">
            <h2><span id="rv-total">0</span> Review</h2>
            <div class="rv-tools">
                <div id="rv-filter" style="display:flex;gap:6px;flex-wrap:wrap">
                    <button type="button" class="rv-pill on" data-f="all">Semua</button>
                    <button type="button" class="rv-pill" data-f="photo">Dengan Foto</button>
                    <button type="button" class="rv-pill" data-f="5">★ 5</button>
                    <button type="button" class="rv-pill" data-f="4">★ 4</button>
                    <button type="button" class="rv-pill" data-f="3">★ 3</button>
                </div>
                <select class="rv-sort" id="rv-sort" aria-label="Urutkan review">
                    <option value="newest">Urutkan: Terbaru</option>
                    <option value="highest">Rating tertinggi</option>
                    <option value="lowest">Rating terendah</option>
                    <option value="helpful">Paling bermanfaat</option>
                </select>
            </div>
        </div>
        <div class="rv-list" id="rv-list"></div>
        <p class="rv-empty" id="rv-empty">Memuat review...</p>
        <button type="button" class="rv-btn line rv-more" id="rv-more" hidden>Muat Review Lainnya</button>
    </section>
</div>

{{-- ===== Modal Tulis Review ===== --}}
<div class="rv-modal" id="rv-modal" role="dialog" aria-modal="true" aria-labelledby="rv-mt" hidden>
    <form class="rv-box" id="rv-form" novalidate>
        <div class="rv-mh">
            <div><h2 id="rv-mt">Tulis Review</h2><p>{{ $cafe['name'] }} · {{ $cafe['area'] }}</p></div>
            <button type="button" class="rv-close" data-close aria-label="Tutup">✕</button>
        </div>

        <span class="rv-lab" style="margin-top:0">Beri rating</span>
        <div class="rv-stars" role="radiogroup" aria-label="Rating">
            @for ($n = 5; $n >= 1; $n--)<input type="radio" name="rating" id="rate{{ $n }}" value="{{ $n }}"><label for="rate{{ $n }}" title="{{ $n }} bintang">★</label>@endfor
        </div>
        <small class="rv-err" id="err-rating" hidden>Pilih rating dulu ya.</small>

        <label class="rv-lab" for="rv-text">Ceritakan pengalamanmu</label>
        <div class="rv-ta">
            <textarea id="rv-text" maxlength="500" placeholder="Bagikan pengalamanmu tentang kopi, suasana, atau layanan di cafe ini..."></textarea>
            <span id="rv-count">0 / 500</span>
        </div>
        <small class="rv-err" id="err-text" hidden>Tulis minimal 10 karakter.</small>

        <span class="rv-lab">Foto (opsional)</span>
        <label class="rv-drop" id="rv-drop" for="rv-file">
            <input type="file" id="rv-file" multiple accept="image/jpeg,image/png,image/webp">
            <span class="ic"><svg class="icon"><use href="#rv-camera"/></svg></span>
            <b>Unggah Foto Cafe / Kopi</b>
            <small>Tarik dan lepas foto di sini, atau klik untuk memilih</small>
            <small>JPG, PNG, WEBP · Maks 5 MB per foto</small>
        </label>
        <div class="rv-thumbs" id="rv-thumbs" hidden></div>
        <small class="rv-err" id="err-photo" hidden></small>
        <p class="rv-note"><svg class="icon" aria-hidden="true"><use href="#rv-warning"/></svg><span>Review akan diperiksa oleh admin Coffenfo terlebih dahulu dan tidak langsung ditayangkan.</span></p>

        <div class="rv-mf">
            <button type="button" class="rv-btn line" data-close>Batal</button>
            <button type="submit" class="rv-btn"><svg class="icon"><use href="#rv-send"/></svg>Kirim Review</button>
        </div>
    </form>
</div>
<div class="rv-toast rv-toast-success" id="rv-toast" role="status" aria-live="polite" hidden><svg class="icon" aria-hidden="true"><use id="rv-toast-icon" href="#rv-success"/></svg><span><b id="rv-toast-title"></b><span id="rv-toast-message"></span></span></div>
<div class="rv-lightbox" id="rv-lightbox" role="dialog" aria-modal="true" aria-label="Foto review" hidden>
    <button type="button" id="rv-lightbox-close" class="rv-lightbox-close" data-lightbox-close aria-label="Tutup">&times;</button>
    <button type="button" id="rv-lightbox-prev" class="rv-lightbox-prev" data-lightbox-step="-1" aria-label="Foto sebelumnya">&#8249;</button>
    <img id="rv-lightbox-image" alt="Foto review diperbesar">
    <button type="button" id="rv-lightbox-next" class="rv-lightbox-next" data-lightbox-step="1" aria-label="Foto berikutnya">&#8250;</button>
    <span class="rv-lightbox-count" id="rv-lightbox-count"></span>
</div>

<script id="reviews-js">
    (function () {
        const $ = id => document.getElementById(id);
        const cafeId = $('rv-page').dataset.cafeId;
        const apiBase = `/api/v1/cafes/${encodeURIComponent(cafeId)}`;
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const PAGE_SIZE = 10;
        let reviews = [], page = 0, totalPages = 0, filter = 'all', sort = 'newest';
        let lightboxPhotos = [], lightboxIndex = 0;

        const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
        const icon = id => `<svg class="icon"><use href="#${id}"/></svg>`;
        const stars = rating => `<span class="on">${'\u2605'.repeat(rating)}</span><span class="off">${'\u2605'.repeat(5 - rating)}</span>`;
        const initials = name => name.trim().split(/\s+/).filter(Boolean).slice(0, 2).map(part => part[0].toUpperCase()).join('') || 'PC';
        const dateLabel = value => value ? new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '';
        const safePhoto = value => {
            try {
                const url = new URL(value, location.origin);
                return ['http:', 'https:'].includes(url.protocol) ? url.href : '';
            } catch (_) { return ''; }
        };
        async function request(path, method = 'GET', body, extraHeaders = {}) {
            const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...extraHeaders };
            if (body !== undefined) headers['Content-Type'] = 'application/json';
            const response = await fetch(path, {
                method, credentials: 'same-origin', headers,
                ...(body === undefined ? {} : { body: JSON.stringify(body) })
            });
            let result = {};
            try { result = await response.json(); } catch (_) {}
            if (!response.ok || result.success === false) { const error = new Error(result.error?.message || 'Permintaan gagal. Coba lagi.'); error.code = result.error?.code; throw error; }
            return result;
        }
        function toast(message, type = 'error', title) {
            const box = $('rv-toast'), titles = { success: 'Berhasil', warning: 'Perlu perhatian', error: 'Terjadi kesalahan' };
            box.className = `rv-toast rv-toast-${type}`; box.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');
            $('rv-toast-title').textContent = title || titles[type]; $('rv-toast-message').textContent = message;
            $('rv-toast-icon').setAttribute('href', `#rv-${type === 'error' ? 'error' : type === 'warning' ? 'warning' : 'success'}`);
            box.hidden = false; clearTimeout(toast.timer); toast.timer = setTimeout(() => box.hidden = true, 5000);
        }
        function renderSummary(summary) {
            const counts = summary.rating_distribution || {};
            $('rv-average').textContent = Number(summary.avg_rating || 0).toFixed(1);
            $('rv-based').textContent = `Berdasarkan ${summary.total_reviews || 0} review`;
            $('rv-bars').innerHTML = [5, 4, 3, 2, 1].map(rating => {
                const count = Number(counts[rating] || 0);
                const percent = summary.total_reviews ? Math.round(count * 100 / summary.total_reviews) : 0;
                return `<div>${rating} \u2605<i style="--w:${percent}%"></i><span>${percent}%</span></div>`;
            }).join('');
        }
        function photoMarkup(photos) {
            const urls = (photos || []).map(safePhoto).filter(Boolean);
            if (!urls.length) return '';
            const visible = urls.slice(0, 3);
            return `<div class="rv-phs">${visible.map((url, index) => `<button type="button" class="rv-ph" data-photo-index="${index}" aria-label="Lihat foto review ${index + 1}"><img src="${esc(url)}" alt="Foto review ${index + 1}"></button>`).join('')}${urls.length > 3 ? `<button type="button" class="rv-ph more" data-photo-index="3" aria-label="Lihat ${urls.length - 3} foto lainnya">+${urls.length - 3}</button>` : ''}<span hidden data-photo-list>${esc(JSON.stringify(urls))}</span></div>`;
        }
        function card(review) {
            const name = review.user?.name || 'Pengguna Anonim';
            const id = esc(review.public_id);
            return `<article class="rv-card">
                <div class="rv-who"><span class="rv-av">${esc(initials(name))}</span><div><b>${esc(name)}</b><small>${esc(dateLabel(review.created_at))}</small></div></div>
                <div class="rv-st">${stars(Number(review.rating) || 0)}</div>
                <p>${esc(review.comment || '')}</p>
                ${photoMarkup(review.photos)}
                <div class="rv-act">
                    <button type="button" data-help="${id}">${icon('rv-thumb')} Bermanfaat (<span>${Number(review.helpful_count) || 0}</span>)</button>
                    <button type="button" data-rep="${id}">${icon('rv-flag')} Laporkan Review</button>
                </div>
            </article>`;
        }
        function renderReviews(append = false) {
            const list = $('rv-list');
            list.innerHTML = (append ? list.innerHTML : '') + reviews.map(card).join('');
            $('rv-total').textContent = document.getElementById('rv-total').dataset.total || '0';
            $('rv-empty').hidden = reviews.length > 0 || append;
            $('rv-more').hidden = page >= totalPages;
        }
        const filterButtons = document.querySelectorAll('#rv-filter .rv-pill');
        const filterToParams = () => {
            const params = new URLSearchParams({ page: String(page + 1), per_page: String(PAGE_SIZE), sort });
            if (filter === 'photo') params.set('has_photo', '1');
            else if (filter !== 'all') params.set('rating', filter);
            return params;
        };
        async function loadReviews(reset = false) {
            if (reset) { page = 0; reviews = []; $('rv-list').replaceChildren(); $('rv-empty').textContent = 'Memuat review...'; $('rv-empty').hidden = false; }
            const result = await request(`${apiBase}/reviews?${filterToParams()}`);
            const meta = result.meta || {};
            document.getElementById('rv-total').dataset.total = String(meta.total || 0);
            $('rv-total').textContent = String(meta.total || 0);
            totalPages = Number(meta.total_pages || 0);
            page = Number(meta.page || page + 1);
            reviews = result.data || [];
            $('rv-empty').textContent = 'Belum ada review untuk filter ini.';
            renderReviews(!reset);
        }
        async function reloadReviews() {
            try { await loadReviews(true); }
            catch (error) { $('rv-empty').textContent = error.message; $('rv-empty').hidden = false; $('rv-more').hidden = true; }
        }
        filterButtons.forEach(button => button.addEventListener('click', () => {
            filterButtons.forEach(item => item.classList.toggle('on', item === button));
            filter = button.dataset.f; reloadReviews();
        }));
        $('rv-sort').addEventListener('change', event => {
            sort = event.target.value; reloadReviews();
        });
        $('rv-more').addEventListener('click', async () => {
            try {
                const previousPage = page;
                const result = await request(`${apiBase}/reviews?${filterToParams()}`);
                page = Number(result.meta?.page || previousPage + 1);
                totalPages = Number(result.meta?.total_pages || totalPages);
                reviews = result.data || [];
                renderReviews(true);
            } catch (error) { toast(error.message); }
        });
        $('rv-list').addEventListener('click', async event => {
            const photo = event.target.closest('[data-photo-index]');
            if (photo) {
                const encoded = photo.parentElement.querySelector('[data-photo-list]')?.textContent || '[]';
                try { openPhotoViewer(JSON.parse(encoded), Number(photo.dataset.photoIndex)); } catch (_) {}
                return;
            }
            const help = event.target.closest('[data-help]'), report = event.target.closest('[data-rep]');
            if (help) {
                if (!@json(auth()->check())) { location.href = @json(route('login')); return; }
                help.disabled = true;
                try {
                    const method = help.classList.contains('on') ? 'DELETE' : 'PUT';
                    const result = await request(`/api/v1/reviews/${encodeURIComponent(help.dataset.help)}/helpful`, method);
                    help.classList.toggle('on', result.data.is_helpful);
                    help.querySelector('span').textContent = result.data.helpful_count;
                } catch (error) { toast(error.message); }
                finally { help.disabled = false; }
            }
            if (report) {
                if (!@json(auth()->check())) { location.href = @json(route('login')); return; }
                const reason = window.prompt('Pilih alasan laporan: spam, offensive, irrelevant, inappropriate, atau other', 'other');
                if (!reason) return;
                const allowed = ['spam', 'offensive', 'irrelevant', 'inappropriate', 'other'];
                if (!allowed.includes(reason.trim().toLowerCase())) { toast('Alasan laporan tidak dikenali.'); return; }
                report.disabled = true;
                try {
                    await request(`/api/v1/reviews/${encodeURIComponent(report.dataset.rep)}/reports`, 'POST', { reason: reason.trim().toLowerCase() });
                    report.textContent = 'Dilaporkan'; toast('Laporan review berhasil dikirim.', 'success');
                } catch (error) { toast(error.message); report.disabled = false; }
            }
        });

        const lightbox = $('rv-lightbox');
        function showPhoto() {
            $('rv-lightbox-image').src = lightboxPhotos[lightboxIndex];
            $('rv-lightbox-count').textContent = `${lightboxIndex + 1} / ${lightboxPhotos.length}`;
            $('rv-lightbox-prev').hidden = lightboxPhotos.length < 2;
            $('rv-lightbox-next').hidden = lightboxPhotos.length < 2;
        }
        function openPhotoViewer(photos, index) {
            lightboxPhotos = photos; lightboxIndex = index; showPhoto();
            lightbox.hidden = false; document.body.style.overflow = 'hidden'; $('rv-lightbox-close').focus();
        }
        function closePhotoViewer() { lightbox.hidden = true; $('rv-lightbox-image').src = ''; document.body.style.overflow = ''; }
        lightbox.addEventListener('click', event => {
            if (event.target === lightbox || event.target.closest('[data-lightbox-close]')) closePhotoViewer();
            const step = event.target.closest('[data-lightbox-step]');
            if (step) { lightboxIndex = (lightboxIndex + Number(step.dataset.lightboxStep) + lightboxPhotos.length) % lightboxPhotos.length; showPhoto(); }
        });
        document.addEventListener('keydown', event => {
            if (lightbox.hidden) return;
            if (event.key === 'Escape') closePhotoViewer();
            if (event.key === 'ArrowRight') { lightboxIndex = (lightboxIndex + 1) % lightboxPhotos.length; showPhoto(); }
            if (event.key === 'ArrowLeft') { lightboxIndex = (lightboxIndex - 1 + lightboxPhotos.length) % lightboxPhotos.length; showPhoto(); }
        });

        const modal = $('rv-modal'), form = $('rv-form'), text = $('rv-text');
        let files = [];
        document.body.append(modal, $('rv-toast'));
        function openModal() { modal.hidden = false; document.body.style.overflow = 'hidden'; document.querySelector('#rv-form input[name=rating]').focus(); }
        function closeModal() { modal.hidden = true; document.body.style.overflow = ''; }
        document.addEventListener('click', event => {
            if (event.target.closest('[data-open]')) {
                if (!@json(auth()->check())) { location.href = @json(route('login')); return; }
                openModal();
            } else if (event.target.closest('[data-close]') || event.target === modal) closeModal();
        });
        document.addEventListener('keydown', event => { if (event.key === 'Escape' && !modal.hidden) closeModal(); });
        text.addEventListener('input', () => { $('rv-count').textContent = `${text.value.length} / 500`; $('err-text').hidden = true; });
        form.addEventListener('change', event => { if (event.target.name === 'rating') $('err-rating').hidden = true; });

        function photoError(message) { const element = $('err-photo'); element.textContent = message; element.hidden = !message; }
        function addFiles(fileList) {
            photoError('');
            for (const file of fileList) {
                if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { photoError('Format foto harus JPG, PNG, atau WEBP.'); continue; }
                if (file.size > 5 * 1024 * 1024) { photoError('Ukuran foto maksimal 5 MB.'); continue; }
                if (files.length >= 5) { photoError('Maksimal 5 foto.'); break; }
                files.push({ file, url: URL.createObjectURL(file) });
            }
            renderThumbs();
        }
        function renderThumbs() {
            const box = $('rv-thumbs'); box.hidden = files.length === 0;
            box.innerHTML = files.map((file, index) => `<div class="rv-th"><img src="${esc(file.url)}" alt="Foto ${index + 1}"><button type="button" data-rm="${index}" aria-label="Hapus foto">\u00d7</button></div>`).join('')
                + (files.length < 5 ? '<label class="rv-th add" for="rv-file" title="Tambah foto">+</label>' : '');
        }
        $('rv-file').addEventListener('change', event => { addFiles(event.target.files); event.target.value = ''; });
        $('rv-thumbs').addEventListener('click', event => {
            const remove = event.target.closest('[data-rm]');
            if (remove) { const [file] = files.splice(Number(remove.dataset.rm), 1); URL.revokeObjectURL(file.url); photoError(''); renderThumbs(); }
        });
        const drop = $('rv-drop');
        ['dragenter', 'dragover'].forEach(name => drop.addEventListener(name, event => { event.preventDefault(); drop.classList.add('over'); }));
        ['dragleave', 'drop'].forEach(name => drop.addEventListener(name, event => { event.preventDefault(); drop.classList.remove('over'); }));
        drop.addEventListener('drop', event => addFiles(event.dataTransfer.files));

        async function uploadPhoto(file) {
            const presignResult = await request('/api/v1/uploads/presign', 'POST', { purpose: 'review_photo', content_type: file.type, size_bytes: file.size });
            const upload = presignResult.data;
            const put = await fetch(upload.upload_url, { method: 'PUT', credentials: 'same-origin', headers: { ...upload.headers, 'X-CSRF-TOKEN': csrf }, body: file });
            if (!put.ok) throw new Error('Foto gagal diunggah.');
            const confirmed = await request('/api/v1/uploads/confirm', 'POST', { upload_id: upload.upload_id });
            return confirmed.data.upload_id;
        }
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const rating = Number((form.querySelector('input[name=rating]:checked') || {}).value || 0);
            const comment = text.value.trim();
            $('err-rating').hidden = rating > 0;
            $('err-text').hidden = comment.length >= 10;
            if (!rating || comment.length < 10) return;
            const submit = form.querySelector('button[type=submit]'); submit.disabled = true;
            try {
                const result = await request(`${apiBase}/reviews`, 'POST', { rating, comment }, { 'Idempotency-Key': crypto.randomUUID() });
                if (files.length) {
                    try {
                        const photos = [];
                        for (const item of files) photos.push({ upload_id: await uploadPhoto(item.file) });
                        await request(`/api/v1/reviews/${encodeURIComponent(result.data.public_id)}/photos`, 'POST', { photos });
                    } catch (error) {
                        toast(`Review sudah dikirim, tetapi foto gagal dilampirkan: ${error.message}`, 'warning', 'Foto tidak terlampir');
                    }
                } else toast(result.data.message || 'Review berhasil dikirim.', 'success', 'Review terkirim');
                form.reset(); files.forEach(item => URL.revokeObjectURL(item.url)); files = [];
                renderThumbs(); photoError(''); $('rv-count').textContent = '0 / 500'; closeModal();
                await Promise.all([reloadReviews(), loadSummary()]);
            } catch (error) {
                const visitRequired = error.code === 'VISIT_REQUIRED';
                toast(error.message, visitRequired ? 'warning' : 'error', visitRequired ? 'Kunjungan belum terverifikasi' : undefined);
            }
            finally { submit.disabled = false; }
        });
        async function loadSummary() {
            const result = await request(`${apiBase}/rating-summary`);
            renderSummary(result.data);
        }
        Promise.all([reloadReviews(), loadSummary()]).catch(error => toast(error.message));
    })();
</script>
@endsection
