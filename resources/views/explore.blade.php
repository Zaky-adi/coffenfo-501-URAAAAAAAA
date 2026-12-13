@extends('layouts.app')

@section('title', 'Jelajahi Cafe')

@section('content')
@php
    // ----- Kelompok filter. Mau tambah pilihan? Tambah isi 'options'. -----
    // type: chip = tombol biasa, fac = tombol dengan lingkaran centang, rate = pilih satu (bintang)
    $coffee = [
        ['label' => 'Jenis Beans',    'name' => 'bean',  'type' => 'chip', 'input' => 'checkbox', 'options' => ['Single Origin', 'Blend']],
        ['label' => 'Roasting Level', 'name' => 'roast', 'type' => 'chip', 'input' => 'checkbox', 'options' => ['Light', 'Medium', 'Dark']],
    ];
    $general = [
        ['label' => 'Rentang harga', 'name' => 'price',    'type' => 'chip', 'input' => 'checkbox', 'options' => ['$', '$$', '$$$', '$$$$']],
        ['label' => 'Fasilitas',     'name' => 'facility', 'type' => 'fac',  'input' => 'checkbox', 'options' => ['WiFi', 'Outdoor', 'Stopkontak', 'Indoor AC']],
        ['label' => 'Rating',        'name' => 'rating',   'type' => 'rate', 'input' => 'radio',    'options' => ['3.0', '3.5', '4.0', '4.5']],
    ];
@endphp

{{-- Ikon khusus halaman ini --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="ex-bookmark" viewBox="0 0 24 24"><path d="M6 3h12v18l-6-4-6 4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></symbol>
    <symbol id="ex-plug" viewBox="0 0 24 24"><path d="M9 3v5M15 3v5M6 8h12v3a6 6 0 01-12 0V8zM12 17v4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="ex-sliders" viewBox="0 0 24 24"><path d="M4 7h10M18 7h2M4 17h2M10 17h10M14 4v6M6 14v6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></symbol>
</svg>

<style>
    /* ===== Halaman Explore (kelas diawali "ex-") ===== */
    .ex-filter{padding:18px 22px 20px;border:1px solid #eae2d3;border-radius:14px;background:#fff}
    .ex-fh{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px}
    .ex-fh strong{display:flex;align-items:center;gap:8px;font-size:12.5px}
    .ex-fh .icon{font-size:14px}
    .ex-reset{border:0;background:none;font:600 10px 'Plus Jakarta Sans',sans-serif;color:#cd7f3a;cursor:pointer}
    .ex-lab{margin:16px 0 10px;font-size:8.5px;font-weight:700;letter-spacing:.07em;color:#cd7f3a}
    .ex-cols{display:grid;gap:18px}
    .ex-cols.a{grid-template-columns:1fr 1.1fr 1fr}
    .ex-cols.b{grid-template-columns:.9fr 1.7fr 1.2fr}
    .ex-gl{display:block;margin-bottom:8px;font-size:9.5px;color:#8a7f74}
    .ex-chips{display:flex;flex-wrap:wrap;gap:7px}
    .ex-chip{position:relative}
    .ex-chip input{position:absolute;opacity:0;pointer-events:none}
    .ex-chip span{display:inline-flex;align-items:center;gap:7px;padding:6px 16px;border:1px solid #e4dccb;border-radius:99px;background:#fff;font-size:10px;color:#3b2620;cursor:pointer;transition:.15s}
    .ex-chip span:hover{border-color:#cfc3ad}
    .ex-chip input:checked + span{background:#3b2620;border-color:#3b2620;color:#fff}
    .ex-chip input:focus-visible + span{outline:2px solid #cd7f3a;outline-offset:2px}
    /* fasilitas: lingkaran centang di kiri */
    .ex-chip.fac span{padding:6px 13px 6px 8px}
    .ex-chip.fac i{position:relative;width:13px;height:13px;border:1.5px solid #cfc3ad;border-radius:50%;background:#fff;flex:none}
    .ex-chip.fac input:checked + span{background:#fff;color:#3b2620;border-color:#3b2620;box-shadow:0 0 0 1px #3b2620}
    .ex-chip.fac input:checked + span i{background:#3b2620;border-color:#3b2620}
    .ex-chip.fac input:checked + span i::after{content:"";position:absolute;left:3.5px;top:1px;width:3px;height:6px;border:solid #fff;border-width:0 1.5px 1.5px 0;transform:rotate(45deg)}
    .ex-chip.rate span{padding:6px 14px}
    .ex-chip.rate .icon{color:#3b2620!important;width:13px;height:13px}
    /* saklar self-brewing */
    .ex-switch{display:inline-flex;align-items:center;gap:10px;font-size:10px;cursor:pointer}
    .ex-switch input{position:absolute;opacity:0}
    .ex-switch i{position:relative;width:34px;height:20px;border-radius:99px;background:#ddd3c2;transition:.15s}
    .ex-switch i::after{content:"";position:absolute;top:3px;left:3px;width:14px;height:14px;border-radius:50%;background:#fff;transition:.15s;box-shadow:0 1px 2px rgba(0,0,0,.2)}
    .ex-switch input:checked + i{background:#e0833a}
    .ex-switch input:checked + i::after{left:17px}
    .ex-switch input:focus-visible + i{outline:2px solid #3b2620;outline-offset:2px}

    /* judul bagian */
    .ex-sec{margin-top:32px}
    .ex-sh{display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:16px}
    .ex-sh h2{font-family:'Lora',Georgia,serif;font-size:18px;font-weight:600}
    .ex-sh p{margin-top:4px;font-size:10px;color:#8a7f74}
    .ex-more{display:flex;align-items:center;gap:3px;font-size:10px;font-weight:600;color:#cd7f3a}
    .ex-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;align-items:stretch}
    .ex-empty{padding:30px 0;text-align:center;font-size:12px;color:#8a7f74}

    /* kartu cafe */
    .ex-card{position:relative;display:flex;flex-direction:column;overflow:hidden;border:1px solid #eae2d3;border-radius:14px;background:#fff;transition:box-shadow .15s,transform .15s}
    .ex-card[hidden]{display:none}
    .ex-card:hover{box-shadow:0 10px 26px rgba(59,38,32,.1);transform:translateY(-2px)}
    .ex-hit{position:absolute;inset:0;z-index:1}
    .ex-thumb{position:relative;display:grid;place-items:center;aspect-ratio:16/10;color:rgba(255,255,255,.8);font-size:40px}
    .ex-thumb img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
    .ex-open{position:absolute;left:10px;bottom:10px;display:flex;align-items:center;gap:5px;padding:4px 10px;border-radius:99px;background:#fff;font-size:8.5px;font-weight:600;color:#3b2620}
    .ex-open::before{content:"";width:5px;height:5px;border-radius:50%;background:#14b87a}
    .ex-bm{position:absolute;right:10px;top:10px;z-index:2;display:grid;place-items:center;width:26px;height:26px;padding:0;border:0;border-radius:7px;background:#fff;color:#3b2620;font-size:13px;cursor:pointer;transition:.15s}
    .ex-bm.on{background:#3b2620;color:#fff;border-radius:50%}
    .ex-bm.on svg{fill:currentColor}
    .ex-info{display:flex;flex-direction:column;flex:1;padding:14px 15px 12px}
    .ex-r1{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}
    .ex-r1 h3{font-size:12.5px;font-weight:700;line-height:1.35}
    .ex-rate{display:flex;align-items:center;gap:3px;flex:none;padding:3px 7px;border-radius:5px;background:#f7e7cf;color:#b0602a;font-size:8.5px;font-weight:700;white-space:nowrap}
    .ex-rate .icon{color:#e8a317}
    .ex-rate small{font-size:8px;font-weight:500}
    .ex-addr{display:flex;gap:5px;margin:8px 0 10px;font-size:9.5px;line-height:1.45;color:#8a7f74}
    .ex-addr .icon{margin-top:1px;flex:none;color:#a79d90}
    .ex-tags{display:flex;flex-wrap:wrap;gap:5px;margin-bottom:12px}
    .ex-tags span{padding:3px 8px;border-radius:5px;background:#f7ece0;color:#8a5a22;font-size:8.5px;font-weight:600;line-height:1.4}
    .ex-foot{display:flex;justify-content:space-between;align-items:center;margin-top:auto;padding-top:10px;border-top:1px solid #eae2d3;font-size:10px;color:#8a7f74}
    .ex-foot b{display:inline-flex;width:13.6px;height:13.6px;align-items:center;justify-content:center;overflow:visible;color:#3b2620;font-size:13.6px;line-height:13.6px;white-space:nowrap}
    .ex-feat{display:flex;gap:6px}
    .ex-feat i{display:grid;place-items:center;width:22px;height:22px;border-radius:50%;background:#fbeedd;color:#cd7f3a;font-size:11px}

    @media(max-width:900px){.ex-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.ex-cols.a,.ex-cols.b{grid-template-columns:1fr 1fr}}
    @media(max-width:560px){.ex-grid,.ex-cols.a,.ex-cols.b{grid-template-columns:1fr}}
</style>

{{-- ===== Filter ===== --}}
<form class="ex-filter" id="ex-form" onsubmit="return false">
    <div class="ex-fh"><strong><svg class="icon"><use href="#ex-sliders"/></svg>Filter Cafe</strong><button type="reset" class="ex-reset">Reset filter</button></div>

    @foreach ([['PREFERENSI KOPI', $coffee, 'a', true], ['FILTER UMUM', $general, 'b', false]] as [$title, $groups, $cls, $hasSwitch])
        <div class="ex-lab">{{ $title }}</div>
        <div class="ex-cols {{ $cls }}">
            @foreach ($groups as $g)
                <div>
                    <span class="ex-gl">{{ $g['label'] }}</span>
                    <div class="ex-chips">
                        @foreach ($g['options'] as $opt)
                            <label class="ex-chip {{ $g['type'] }}">
                                <input type="{{ $g['input'] }}" name="{{ $g['name'] }}{{ $g['input'] === 'checkbox' ? '[]' : '' }}" value="{{ $opt }}">
                                <span>@if ($g['type'] === 'fac')<i></i>{{ $opt }}@elseif ($g['type'] === 'rate')<svg class="icon" style="display:inline-block;vertical-align:-1px;margin-right:3px;color:#e8a317;width:12px;height:12px;"><use href="#i-star"/></svg>{{ $opt }}+@else{{ $opt }}@endif</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
            @if ($hasSwitch)
                <div>
                    <span class="ex-gl">Self-Brewing</span>
                    <label class="ex-switch"><input type="checkbox" name="selfbrew" value="1"><i></i>Self-Brewing Available</label>
                </div>
            @endif
        </div>
    @endforeach
</form>

{{-- ===== Rekomendasi terdekat ===== --}}
<section class="ex-sec" data-section>
    <div class="ex-sh">
        <div><h2>Rekomendasi Cafe Terdekat</h2><p><span data-count>{{ count($nearby) }}</span> cafe dalam radius 5 km dari lokasi <span data-loc>Batam Center</span>.</p></div>
        <a href="#" class="ex-more">Lihat semua <svg class="icon"><use href="#i-right"/></svg></a>
    </div>
    <div class="ex-grid">@foreach ($nearby as $cafe)<x-cafe-card :cafe="$cafe" />@endforeach</div>
    <p class="ex-empty" hidden>Tidak ada cafe yang cocok dengan filter ini.</p>
</section>

{{-- ===== Paling populer ===== --}}
<section class="ex-sec" data-section>
    <div class="ex-sh">
        <div><h2>Paling Populer di Batam</h2><p>Skor berdasarkan rating dan ulasan terbanyak.</p></div>
        <a href="#" class="ex-more">Lihat semua <svg class="icon"><use href="#i-right"/></svg></a>
    </div>
    <div class="ex-grid">@foreach ($popular as $cafe)<x-cafe-card :cafe="$cafe" />@endforeach</div>
    <p class="ex-empty" hidden>Tidak ada cafe yang cocok dengan filter ini.</p>
</section>

<script id="explore-js">
    (function () {
        const form  = document.getElementById('ex-form');
        let cards = [...document.querySelectorAll('.ex-card')];
        let locationCafeSlugs = null;
        let catalogRequest = 0;
        const q     = (new URLSearchParams(location.search).get('q') || '').trim().toLowerCase();
        const picked = name => [...form.querySelectorAll(`input[name="${name}"]:checked`)].map(i => i.value);
        const list   = v => (v || '').split('|');

        // --- Saring kartu sesuai filter (antar kelompok: harus cocok semua; dalam satu kelompok: salah satu) ---
        function apply() {
            const beans = picked('bean[]'), roast = picked('roast[]'), price = picked('price[]'), fac = picked('facility[]');
            const rating = Number(picked('rating')[0] || 0), self = form.selfbrew.checked;
            cards.forEach(c => {
                const d = c.dataset;
                c.hidden = !(
                    (!beans.length || beans.some(b => list(d.beans).includes(b))) &&
                    (!roast.length || roast.includes(d.roast)) &&
                    (!price.length || price.includes(d.price)) &&
                    (!fac.length   || fac.every(f => list(d.fac).includes(f))) &&
                    (!rating || Number(d.rating) >= rating) &&
                    (!self || d.self === '1') &&
                    (!locationCafeSlugs || locationCafeSlugs.has(c.querySelector('.ex-hit')?.getAttribute('href')?.split('/').pop())) &&
                    (!q || d.text.includes(q))
                );
            });
            document.querySelectorAll('[data-section]').forEach(sec => {
                const n = [...sec.querySelectorAll('.ex-card')].filter(c => !c.hidden).length;
                sec.querySelector('.ex-empty').hidden = n > 0;
                const out = sec.querySelector('[data-count]'); if (out) out.textContent = n;
            });
        }
        async function loadCafes(areaId = null) {
            const requestId = ++catalogRequest;
            try {
                const query = new URLSearchParams({ sort: 'rating' });
                if (areaId !== null) query.set('area_id', areaId);
                const response = await fetch(`/api/v1/cafes?${query}`, { headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                const payload = await response.json();
                if (requestId !== catalogRequest || !payload.success || !Array.isArray(payload.data)) return;
                const cafes = new Map(payload.data.map(cafe => [cafe.slug, cafe]));
                locationCafeSlugs = areaId === null ? null : new Set(cafes.keys());
                cards.forEach(card => {
                    const link = card.querySelector('.ex-hit');
                    const slug = link?.getAttribute('href')?.split('/').pop();
                    const cafe = cafes.get(slug);
                    if (!cafe) return;
                    const price = '$'.repeat(Math.max(1, Math.min(4, Number(cafe.price_range) || 2)));
                    const rating = Number(cafe.avg_rating || 0).toFixed(1);
                    card.querySelector('h3').textContent = cafe.name;
                    card.querySelector('.ex-rate').lastChild.textContent = `(${cafe.review_count} Review)`;
                    card.querySelector('.ex-rate').childNodes[1].textContent = rating + ' ';
                    card.querySelector('.ex-addr').lastChild.textContent = cafe.address || '';
                    card.querySelector('.ex-foot b').textContent = price;
                    card.dataset.price = price;
                    card.dataset.rating = rating;
                    card.dataset.text = `${cafe.name} ${cafe.address || ''} ${cafe.tagline || ''}`.toLowerCase();
                    if (cafe.cover_photo) {
                        const image = card.querySelector('.ex-thumb img') || document.createElement('img');
                        image.src = cafe.cover_photo;
                        image.alt = cafe.name;
                        card.querySelector('.ex-thumb').prepend(image);
                    }
                    link.setAttribute('aria-label', `Lihat ${cafe.name}`);
                });
                apply();
            } catch (_) {
                // Gunakan hasil render server jika API sedang tidak tersedia.
            }
        }
        async function loadLocationCatalog(name = 'Batam Center') {
            try {
                const response = await fetch('/api/v1/master/areas', { headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                const payload = await response.json();
                const area = payload.data?.find(item => item.name.toLowerCase() === name.toLowerCase());
                if (area) await loadCafes(area.id);
            } catch (_) {
                // Kafe hasil render awal tetap terlihat jika data area tidak tersedia.
            }
        }
        document.addEventListener('coffenfo:location-change', event => loadLocationCatalog(event.detail.name));
        form.addEventListener('change', apply);
        form.addEventListener('reset', () => setTimeout(apply));

        // Rating: klik lagi pilihan yang sama untuk membatalkannya
        form.querySelectorAll('input[name="rating"]').forEach(r => r.addEventListener('click', () => {
            if (r.dataset.was === '1') { r.checked = false; r.dataset.was = '0'; apply(); }
            else { form.querySelectorAll('input[name="rating"]').forEach(x => x.dataset.was = '0'); r.dataset.was = '1'; }
        }));

        // Tombol simpan (bookmark)
        document.querySelectorAll('.ex-bm').forEach(b => b.addEventListener('click', () => b.classList.toggle('on')));

        apply();   // juga menerapkan pencarian dari kolom cari di atas (?q=...)
        loadLocationCatalog();
    })();
</script>
@endsection
