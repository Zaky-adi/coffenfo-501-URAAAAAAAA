@extends('layouts.owner')

@section('title', 'Daftarkan Kafe')

@section('content')
<style>
.owner-onboarding{background:#f4efe8;min-height:100vh}
.owner-onboarding .owner-card{position:relative;max-width:900px;margin:0 auto;background:#fffdf8;overflow:hidden}
.owner-onboarding .onboarding-bean{position:absolute;pointer-events:none;z-index:0}
.owner-onboarding .owner-card-body{position:relative;z-index:1}
.owner-onboarding .onboarding-section{padding:20px 0;border-top:1px solid #e8e0d0}
.owner-onboarding .onboarding-section:first-of-type{border-top:0;padding-top:0}
.owner-onboarding .owner-field-input,.owner-onboarding .owner-field-textarea{background:#fff}
.owner-onboarding .onboarding-checks{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:9px}
.owner-onboarding .onboarding-check{display:flex;align-items:center;gap:9px;border:1px solid #e8e0d0;border-radius:9px;padding:10px 12px;background:#fff;font-size:12px}
.owner-onboarding .onboarding-check input{accent-color:#49352b}
.owner-onboarding .onboarding-hours{display:grid;grid-template-columns:100px 1fr 1fr 85px;gap:10px;align-items:center;margin-bottom:9px}
.owner-onboarding .onboarding-hours input[type=time]{min-height:40px}
.owner-onboarding .onboarding-photos{display:flex;flex-wrap:wrap;gap:10px;margin-top:12px}
.owner-onboarding .onboarding-drop{display:block;padding:20px;border:1.5px dashed #e8c9a8;border-radius:12px;background:#fffaf3;text-align:center;cursor:pointer;transition:background .15s,border-color .15s}
.owner-onboarding .onboarding-drop:hover,.owner-onboarding .onboarding-drop.over{background:#fbeedd;border-color:#cd7f3a}
.owner-onboarding .onboarding-drop input{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}
.owner-onboarding .onboarding-drop .upload-icon{display:grid;place-items:center;width:36px;height:36px;margin:0 auto 8px;border-radius:50%;background:#fbeedd;color:#cd7f3a;font-size:18px}
.owner-onboarding .onboarding-drop strong,.owner-onboarding .onboarding-drop small{display:block}
.owner-onboarding .onboarding-drop strong{font-size:12px}
.owner-onboarding .onboarding-drop small{margin-top:4px;color:#8a7f74;font-size:10px}
.owner-onboarding .onboarding-photo{position:relative;width:100px;height:82px;border-radius:9px;overflow:hidden;border:1px solid #e8e0d0}
.owner-onboarding .onboarding-photo img{width:100%;height:100%;object-fit:cover}
.owner-onboarding .onboarding-photo button{position:absolute;top:3px;right:3px;border:0;border-radius:50%;background:#fff;color:#842029;width:24px;height:24px}
.owner-onboarding .onboarding-status{font-size:12px;color:#7d7266}
.owner-onboarding .onboarding-select{position:relative}
.owner-onboarding .onboarding-select-trigger{width:100%;min-height:42px;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 13px;border:1px solid #d9c7ae;border-radius:10px;background:#fffaf3;color:#3b2620;text-align:left;font:500 12px 'Plus Jakarta Sans',system-ui,sans-serif}
.owner-onboarding .onboarding-select-trigger:focus-visible{outline:0;box-shadow:0 0 0 3px rgba(205,127,58,.18)}
.owner-onboarding .onboarding-select.open .onboarding-select-trigger{border-color:#cd7f3a}
.owner-onboarding .onboarding-select-menu{position:absolute;z-index:20;top:calc(100% + 7px);left:0;right:0;max-height:260px;overflow-y:auto;padding:6px;border:1px solid #e8e0d0;border-radius:12px;background:#fffdf8;box-shadow:0 8px 24px rgba(59,38,32,.12)}
.owner-onboarding .onboarding-select-menu[hidden]{display:none}
.owner-onboarding .onboarding-select-option{width:100%;display:flex;align-items:center;justify-content:space-between;padding:9px 10px;border:0;border-radius:8px;background:transparent;color:#3b2620;text-align:left;font:500 12px 'Plus Jakarta Sans',system-ui,sans-serif}
.owner-onboarding .onboarding-select-option:hover,.owner-onboarding .onboarding-select-option[aria-selected="true"]{background:#f5eee5}
.owner-onboarding .onboarding-select-option[aria-selected="true"]:after{content:'✓';color:#cd7f3a;font-weight:700}
.owner-onboarding .onboarding-native-select{position:absolute!important;width:1px!important;height:1px!important;opacity:0!important;pointer-events:none!important}
@media(max-width:600px){.owner-onboarding .onboarding-hours{grid-template-columns:75px 1fr 1fr 70px;gap:6px}.owner-onboarding .owner-card-body{padding:22px!important}}
</style>

<div class="admin-shell owner-onboarding">
    @include('owner.partials.sidebar')
    <main class="owner-main">
        <header class="owner-topbar">
            <div class="d-flex align-items-center gap-3"><button class="btn sidebar-toggle d-lg-none" id="sidebarToggle" type="button" aria-label="Buka navigasi"><i class="bi bi-list fs-4"></i></button><nav class="owner-breadcrumb"><span class="crumb-muted">Workspace</span><span class="crumb-sep">›</span><span class="crumb-active">Daftarkan Kafe</span></nav></div>
        </header>
        <div class="owner-content container-fluid">
            <div class="owner-page-head"><div><h1>Daftarkan Kafe</h1><p class="owner-subtitle">Lengkapi profil, fasilitas, jam operasional, foto, dan informasi kopi kafe.</p></div></div>
            <div class="alert d-none" id="onboarding-message" role="status" aria-live="polite"></div>
            <section class="owner-card">
                <img class="onboarding-bean" src="{{ asset('images/elements/coffee-bean.svg') }}" alt="" style="width:100px;right:10px;top:10px">
                <img class="onboarding-bean" src="{{ asset('images/elements/coffee-bean-small.svg') }}" alt="" style="width:50px;left:8px;bottom:12px">
                <img class="onboarding-bean" src="{{ asset('images/elements/coffee-bean-wide.svg') }}" alt="" style="width:80px;right:25px;bottom:5px">
                <div class="owner-card-body p-4 p-md-5">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:46px;height:46px;background:#f4eadc;color:#704c32"><i class="bi bi-shop" style="font-size:25px"></i></span>
                        <div><h2 class="h5 fw-bold mb-1">Informasi kafe</h2><p class="text-muted small mb-0">Informasi ini disimpan pada profil kafe dan dapat dilengkapi setelah pendaftaran.</p></div>
                    </div>
                    <form id="owner-cafe-form">
                        <section class="onboarding-section">
                            <h3 class="h6 fw-bold mb-3">Profil dan lokasi</h3>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="owner-field-label" for="cafe-name">Nama Kafe *</label><input id="cafe-name" name="name" class="form-control owner-field-input" maxlength="150" required placeholder="Nama kafe"></div>
                                <div class="col-md-6"><label class="owner-field-label" for="cafe-tagline">Kategori / tagline</label><input id="cafe-tagline" name="tagline" class="form-control owner-field-input" maxlength="160" placeholder="Contoh: Kopi spesialti"></div>
                                <div class="col-12"><label class="owner-field-label" for="cafe-description">Deskripsi</label><textarea id="cafe-description" name="description" rows="3" maxlength="5000" class="form-control owner-field-textarea" placeholder="Ceritakan tentang kafe"></textarea></div>
                                <div class="col-12"><label class="owner-field-label" for="cafe-address">Alamat lengkap *</label><input id="cafe-address" name="address" class="form-control owner-field-input" maxlength="255" required placeholder="Nama jalan, gedung, nomor"></div>
                                <div class="col-md-6"><label class="owner-field-label" for="cafe-area">Area *</label><select id="cafe-area" name="area_id" class="form-select owner-field-input" data-custom-select data-placeholder="Pilih area kafe"><option value="">Memuat area...</option></select></div>
                                <div class="col-md-6"><label class="owner-field-label" for="cafe-phone">Telepon kafe</label><input id="cafe-phone" name="phone" class="form-control owner-field-input" maxlength="20" placeholder="08xxxxxxxxxx"></div>
                                <div class="col-md-6"><label class="owner-field-label" for="cafe-latitude">Latitude *</label><input id="cafe-latitude" name="latitude" type="number" step="any" min="-90" max="90" class="form-control owner-field-input" required placeholder="Contoh: 1.1301"></div>
                                <div class="col-md-6"><label class="owner-field-label" for="cafe-longitude">Longitude *</label><input id="cafe-longitude" name="longitude" type="number" step="any" min="-180" max="180" class="form-control owner-field-input" required placeholder="Contoh: 104.0529"></div>
                                <div class="col-md-6"><label class="owner-field-label" for="cafe-price">Kisaran harga</label><select id="cafe-price" name="price_range_new" class="form-select owner-field-input" data-custom-select data-placeholder="Pilih kisaran harga"><option value="1">$ · Di bawah Rp20.000</option><option value="2" selected>$$ · Rp20.000–Rp50.000</option><option value="3">$$$ · Di atas Rp50.000</option></select></div>
                                <div class="col-md-6 d-flex align-items-end"><label class="onboarding-check w-100"><input type="checkbox" name="accepts_orders" value="1"> Menerima pesanan melalui Coffenfo</label></div>
                            </div>
                        </section>

                        <section class="onboarding-section">
                            <h3 class="h6 fw-bold mb-1">Fasilitas</h3><p class="text-muted small mb-3">Pilih fasilitas yang tersedia di kafe.</p>
                            <div class="onboarding-checks" id="cafe-facilities"><span class="onboarding-status">Memuat fasilitas...</span></div>
                        </section>

                        <section class="onboarding-section">
                            <h3 class="h6 fw-bold mb-1">Jam operasional</h3><p class="text-muted small mb-3">Tandai hari tutup atau isi jam buka dan tutup.</p>
                            <div id="cafe-hours"></div>
                        </section>

                        <section class="onboarding-section">
                            <h3 class="h6 fw-bold mb-1">Foto kafe</h3><p class="text-muted small mb-3">Pilih hingga 5 foto JPG, PNG, atau WEBP, maksimal 5 MB per foto. Foto pertama menjadi sampul.</p>
                            <label class="onboarding-drop" id="cafe-photo-drop" for="cafe-photos">
                                <input id="cafe-photos" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                                <span class="upload-icon"><i class="bi bi-camera" aria-hidden="true"></i></span>
                                <strong>Unggah Foto Cafe / Kopi</strong>
                                <small>Tarik dan lepas foto di sini, atau klik untuk memilih</small>
                                <small>JPG, PNG, WEBP · Maks 5 MB per foto · Maksimal 5 foto</small>
                            </label>
                            <div class="onboarding-photos" id="cafe-photo-preview"></div>
                            <small class="onboarding-status" id="photo-status"></small>
                        </section>

                        <section class="onboarding-section">
                            <h3 class="h6 fw-bold mb-1">Kenali kopi</h3><p class="text-muted small mb-3">Pilih profil kopi yang disajikan. Semua pilihan bersumber dari data Coffenfo.</p>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="owner-field-label" for="bean-type-ids">Jenis beans</label><select id="bean-type-ids" class="form-select owner-field-input" data-custom-select data-placeholder="Pilih jenis beans"><option value="">Pilih jenis beans</option></select></div>
                                <div class="col-md-6"><label class="owner-field-label" for="species-ids">Spesies</label><select id="species-ids" class="form-select owner-field-input" data-custom-select data-placeholder="Pilih spesies"><option value="">Pilih spesies</option></select></div>
                                <div class="col-md-6"><label class="owner-field-label" for="roast-level-ids">Roasting profile</label><select id="roast-level-ids" class="form-select owner-field-input" data-custom-select data-placeholder="Pilih roasting profile"><option value="">Pilih roasting profile</option></select></div>
                                <div class="col-md-6"><label class="owner-field-label" for="brew-method-ids">Metode seduh</label><select id="brew-method-ids" class="form-select owner-field-input" data-custom-select data-placeholder="Pilih metode seduh"><option value="">Pilih metode seduh</option></select></div>
                                <div class="col-md-6"><label class="owner-field-label" for="serving-method-ids">Metode penyajian</label><select id="serving-method-ids" class="form-select owner-field-input" data-custom-select data-placeholder="Pilih metode penyajian"><option value="">Pilih metode penyajian</option></select></div>
                                <div class="col-12"><label class="owner-field-label" for="coffee-note">Catatan cita rasa</label><textarea id="coffee-note" rows="2" maxlength="2000" class="form-control owner-field-textarea" placeholder="Contoh: notes cokelat, karamel, dan citrus"></textarea></div>
                            </div>
                        </section>

                        <section class="onboarding-section">
                            <h3 class="h6 fw-bold mb-1">Beans yang digunakan</h3><p class="text-muted small mb-3">Pilih beans aktif untuk dicantumkan sebagai inventaris awal kafe.</p>
                            <div class="onboarding-checks" id="cafe-bean-inventory"><span class="onboarding-status">Memuat katalog beans...</span></div>
                        </section>

                        <section class="onboarding-section">
                            <button type="submit" class="btn-owner-green w-100" id="create-cafe-submit"><i class="bi bi-check-lg"></i> Daftarkan Kafe</button>
                            <p class="text-muted small text-center mt-3 mb-0">Kafe berstatus menunggu verifikasi admin sebelum tampil di katalog.</p>
                        </section>
                    </form>
                </div>
            </section>
        </div>
    </main>
</div>

<script>
(() => {
    const form = document.getElementById('owner-cafe-form'), message = document.getElementById('onboarding-message');
    const submit = document.getElementById('create-cafe-submit'), photoInput = document.getElementById('cafe-photos');
    const facilitiesBox = document.getElementById('cafe-facilities'), inventoryBox = document.getElementById('cafe-bean-inventory');
    let selectedPhotos = [];
    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const showMessage = (text, type = 'danger') => { message.className = `alert alert-${type}`; message.textContent = text; message.classList.remove('d-none'); message.scrollIntoView({ behavior: 'smooth', block: 'center' }); };
    const api = async (url, options = {}) => {
        const response = await fetch(url, { credentials: 'same-origin', ...options, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, ...(options.headers || {}) } });
        const result = await response.json();
        if (!response.ok || result.success === false) {
            const details = result.error?.details || [];
            throw new Error(details.map(item => item.message).filter(Boolean).join(' ') || result.error?.message || result.message || 'Permintaan gagal diproses.');
        }
        return result.data;
    };
    const selected = id => { const value = document.getElementById(id).value; return value ? [Number(value)] : []; };
    const closeSelects = except => document.querySelectorAll('.onboarding-select.open').forEach(wrapper => { if (wrapper !== except) { wrapper.classList.remove('open'); wrapper.querySelector('.onboarding-select-trigger').setAttribute('aria-expanded', 'false'); wrapper.querySelector('.onboarding-select-menu').hidden = true; } });
    const enhanceSelect = select => {
        if (select.dataset.enhanced) return;
        select.dataset.enhanced = 'true'; select.required = false; select.classList.add('onboarding-native-select');
        const wrapper = document.createElement('div'); wrapper.className = 'onboarding-select';
        select.after(wrapper); wrapper.append(select);
        const trigger = document.createElement('button'); trigger.type = 'button'; trigger.id = `${select.id}-trigger`; trigger.className = 'onboarding-select-trigger'; trigger.setAttribute('aria-label', select.closest('.col-md-6')?.querySelector(`label[for="${select.id}"]`)?.textContent.trim() || select.dataset.placeholder); trigger.setAttribute('aria-haspopup', 'listbox'); trigger.setAttribute('aria-expanded', 'false');
        const fieldLabel = document.querySelector(`label[for="${select.id}"]`); if (fieldLabel) fieldLabel.htmlFor = trigger.id;
        const label = document.createElement('span'), chevron = document.createElement('i'); chevron.className = 'bi bi-chevron-down'; trigger.append(label, chevron);
        const menu = document.createElement('div'); menu.className = 'onboarding-select-menu'; menu.setAttribute('role', 'listbox'); menu.hidden = true;
        wrapper.append(trigger, menu);
        const render = () => {
            label.textContent = select.selectedOptions[0]?.textContent || select.dataset.placeholder;
            menu.replaceChildren(...[...select.options].map(option => {
                const item = document.createElement('button'); item.type = 'button'; item.className = 'onboarding-select-option'; item.setAttribute('role', 'option'); item.setAttribute('aria-selected', String(option.value === select.value)); item.textContent = option.textContent;
                item.addEventListener('click', () => { select.value = option.value; select.dispatchEvent(new Event('change', { bubbles: true })); render(); wrapper.classList.remove('open'); menu.hidden = true; trigger.setAttribute('aria-expanded', 'false'); trigger.focus(); });
                return item;
            }));
        };
        trigger.addEventListener('click', () => { const open = !wrapper.classList.contains('open'); closeSelects(wrapper); wrapper.classList.toggle('open', open); menu.hidden = !open; trigger.setAttribute('aria-expanded', String(open)); if (open) render(); });
        select.addEventListener('change', render); render();
    };
    document.addEventListener('click', event => { if (!event.target.closest('.onboarding-select')) closeSelects(); });
    const fillMaster = async (type, selectId) => {
        const items = await api(`/api/v1/master/${type}`), select = document.getElementById(selectId);
        const placeholder = select.dataset.placeholder || select.options[0]?.textContent || 'Pilih';
        select.replaceChildren(new Option(placeholder, ''), ...items.map(item => new Option(item.name, item.id)));
        enhanceSelect(select);
    };

    document.querySelectorAll('[data-custom-select]').forEach(enhanceSelect);

    document.getElementById('cafe-hours').innerHTML = days.map((day, index) => `<div class="onboarding-hours" data-day="${index}"><strong>${day}</strong><input class="form-control owner-field-input" type="time" aria-label="Jam buka ${day}" value="08:00"><input class="form-control owner-field-input" type="time" aria-label="Jam tutup ${day}" value="22:00"><label class="onboarding-check m-0"><input type="checkbox" data-closed> Tutup</label></div>`).join('');

    (async () => {
        try {
            const [areas, facilities, beans] = await Promise.all([api('/api/v1/master/areas'), api('/api/v1/master/facilities'), api('/api/v1/beans?per_page=50')]);
            const areaSelect = document.getElementById('cafe-area');
            areaSelect.replaceChildren(new Option('Pilih area kafe', ''), ...areas.map(area => new Option(area.name, area.id)));
            areaSelect.dispatchEvent(new Event('change', { bubbles: true }));
            facilitiesBox.replaceChildren(...facilities.map(item => { const label = document.createElement('label'); label.className = 'onboarding-check'; label.innerHTML = `<input type="checkbox" name="facility_ids" value="${item.id}"><span>${item.name}</span>`; return label; }));
            const beanItems = beans.items || [];
            inventoryBox.replaceChildren(...beanItems.map(bean => { const label = document.createElement('label'); label.className = 'onboarding-check'; label.innerHTML = `<input type="checkbox" value="${bean.public_id}" data-bean-name="${bean.name}"><span>${bean.name}${bean.origin ? ` · ${bean.origin}` : ''}</span>`; return label; }));
            if (!beanItems.length) inventoryBox.textContent = 'Belum ada beans aktif di katalog. Kafe dapat menambahkan inventaris nanti.';
        } catch (error) { showMessage(error.message || 'Pilihan data kafe gagal dimuat.'); submit.disabled = true; }
    })();
    for (const [type, id] of [['beans', 'bean-type-ids'], ['species', 'species-ids'], ['roast-levels', 'roast-level-ids'], ['brew-methods', 'brew-method-ids'], ['serving-methods', 'serving-method-ids']]) {
        fillMaster(type, id).catch(error => { showMessage(error.message || 'Pilihan profil kopi gagal dimuat.'); submit.disabled = true; });
    }

    const dropZone = document.getElementById('cafe-photo-drop');
    const addPhotos = files => {
        const accepted = [...files].filter(file => ['image/jpeg', 'image/png', 'image/webp'].includes(file.type));
        const all = [...selectedPhotos.map(item => item.file), ...accepted];
        selectedPhotos.forEach(item => URL.revokeObjectURL(item.preview));
        selectedPhotos = all.slice(0, 5).map(file => ({ file, preview: URL.createObjectURL(file) }));
        const preview = document.getElementById('cafe-photo-preview'); preview.replaceChildren();
        selectedPhotos.forEach((item, index) => { const tile = document.createElement('div'); tile.className = 'onboarding-photo'; const image = document.createElement('img'); image.src = item.preview; image.alt = `Foto kafe ${index + 1}`; tile.append(image); if (index === 0) { const cover = document.createElement('span'); cover.className = 'badge text-bg-dark position-absolute bottom-0 start-0 m-1'; cover.textContent = 'Sampul'; tile.append(cover); } preview.append(tile); });
        document.getElementById('photo-status').textContent = files.length !== accepted.length ? 'Pilih file gambar JPG, PNG, atau WEBP.' : (all.length > 5 ? 'Maksimal 5 foto; foto tambahan tidak ditambahkan.' : '');
    };
    photoInput.addEventListener('change', () => { addPhotos(photoInput.files); photoInput.value = ''; });
    ['dragenter', 'dragover'].forEach(name => dropZone.addEventListener(name, event => { event.preventDefault(); dropZone.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(name => dropZone.addEventListener(name, event => { event.preventDefault(); dropZone.classList.remove('over'); }));
    dropZone.addEventListener('drop', event => addPhotos(event.dataTransfer.files));

    const uploadPhotos = async () => {
        const ids = [];
        for (const { file } of selectedPhotos) {
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size < 1 || file.size > 5 * 1024 * 1024) throw new Error(`Foto ${file.name} harus JPG, PNG, atau WEBP dan maksimal 5 MB.`);
            const ticket = await api('/api/v1/uploads/presign', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ purpose: 'cafe_photo', content_type: file.type, size_bytes: file.size }) });
            const put = await fetch(ticket.upload_url, { method: 'PUT', credentials: 'same-origin', headers: ticket.headers, body: file });
            if (!put.ok) throw new Error(`Foto ${file.name} gagal diunggah.`);
            await api('/api/v1/uploads/confirm', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ upload_id: ticket.upload_id }) });
            ids.push(ticket.upload_id);
        }
        return ids;
    };

    form.addEventListener('submit', async event => {
        event.preventDefault(); submit.disabled = true; message.classList.add('d-none');
        let createdCafe = false;
        try {
            const data = {
                name: form.elements.name.value.trim(), tagline: form.elements.tagline.value.trim() || null,
                description: form.elements.description.value.trim() || null, address: form.elements.address.value.trim(),
                area_id: Number(form.elements.area_id.value), latitude: Number(form.elements.latitude.value), longitude: Number(form.elements.longitude.value),
                phone: form.elements.phone.value.trim() || null, price_range_new: Number(form.elements.price_range_new.value),
                accepts_orders: form.elements.accepts_orders.checked,
                facility_ids: [...form.querySelectorAll('input[name="facility_ids"]:checked')].map(input => Number(input.value)),
                bean_type_ids: selected('bean-type-ids'), species_ids: selected('species-ids'), roast_level_ids: selected('roast-level-ids'),
                brew_method_ids: selected('brew-method-ids'), serving_method_ids: selected('serving-method-ids'), coffee_note: document.getElementById('coffee-note').value.trim() || null,
                opening_hours: [...document.querySelectorAll('[data-day]')].map(row => ({ day: Number(row.dataset.day), open_time: row.querySelectorAll('input[type="time"]')[0].value || null, close_time: row.querySelectorAll('input[type="time"]')[1].value || null, is_closed: row.querySelector('[data-closed]').checked })),
            };
            if (!data.area_id || !Number.isFinite(data.latitude) || !Number.isFinite(data.longitude)) throw new Error('Pilih area dan isi koordinat kafe dengan benar.');
            const photos = await uploadPhotos();
            data.photo_upload_ids = photos;
            if (photos.length) data.cover_upload_id = photos[0];
            const cafe = await api('/api/v1/owner/cafes', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
            createdCafe = true;
            const inventory = [...inventoryBox.querySelectorAll('input:checked')].map((input, index) => ({ public_id: input.value, stock_status: 'available', sort_order: index }));
            if (inventory.length) {
                try { await api(`/api/v1/owner/cafes/${cafe.public_id}/beans`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ beans: inventory }) }); }
                catch (error) { showMessage(`Kafe berhasil didaftarkan, tetapi inventaris beans belum tersimpan: ${error.message}. Lanjutkan pengaturannya dari dashboard.`, 'warning'); setTimeout(() => { window.location.href = @json(route('owner.dashboard')); }, 1800); return; }
            }
            showMessage('Kafe berhasil didaftarkan dan sedang menunggu verifikasi admin. Mengalihkan ke dashboard...', 'success');
            setTimeout(() => { window.location.href = @json(route('owner.dashboard')); }, 1400);
        } catch (error) {
            if (createdCafe) {
                showMessage(`Kafe sudah terdaftar. Lengkapi data beans dari dashboard: ${error.message}`, 'warning');
                setTimeout(() => { window.location.href = @json(route('owner.dashboard')); }, 1800);
                return;
            }
            showMessage(error instanceof TypeError ? 'Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi.' : error.message);
            submit.disabled = false;
        }
    });
})();
</script>
@endsection
