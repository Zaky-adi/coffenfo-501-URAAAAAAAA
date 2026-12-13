<style>
    .rv-write{border:0;background:none;color:#8a6a55;font:600 11px 'Plus Jakarta Sans',sans-serif;text-decoration:underline;cursor:pointer}
    .rv-modal{position:fixed;inset:0;z-index:9999;display:grid;place-items:center;padding:16px;background:rgba(59,38,32,.62);overflow-y:auto}
    .rv-box{width:min(480px,100%);max-height:calc(100vh - 32px);overflow:auto;padding:24px;border-radius:16px;background:#fff;box-shadow:0 24px 60px rgba(0,0,0,.3)}
    .rv-mh{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:18px}.rv-mh h2{font-size:17px;font-weight:700}.rv-mh p{margin-top:3px;font-size:10px;color:#8a7f74}
    .rv-close{width:28px;height:28px;border:1px solid #eae2d3;border-radius:50%;background:#fff;font-size:12px;cursor:pointer;color:#3b2620}
    .rv-lab{display:block;margin:14px 0 8px;font-size:10.5px;font-weight:700}.rv-stars{display:flex;flex-direction:row-reverse;justify-content:flex-end;gap:4px}.rv-stars input{position:absolute;opacity:0;pointer-events:none}
    .rv-stars label{font-size:28px;line-height:1;color:#ddd3c2;cursor:pointer}.rv-stars input:checked~label,.rv-stars label:hover,.rv-stars label:hover~label{color:#e8a317}
    .rv-ta{position:relative}.rv-ta textarea{width:100%;min-height:96px;padding:12px 14px 26px;border:1px solid #e8c9a8;border-radius:10px;background:#fffdf8;font:11.5px/1.6 'Plus Jakarta Sans',sans-serif;color:#3b2620;resize:vertical}
    .rv-ta span{position:absolute;right:12px;bottom:8px;font-size:9px;color:#a79d90}.rv-drop{display:block;padding:18px;border:1.5px dashed #e8c9a8;border-radius:12px;background:#fffaf3;text-align:center;cursor:pointer}.rv-drop.over{background:#fbeedd;border-color:#cd7f3a}
    .rv-drop input{position:absolute;width:1px;height:1px;opacity:0}.rv-drop .ic{display:grid;place-items:center;width:30px;height:30px;margin:0 auto 8px;border-radius:50%;background:#fbeedd;color:#cd7f3a;font-size:15px}.rv-drop b,.rv-drop small{display:block}.rv-drop b{font-size:11px}.rv-drop small{margin-top:4px;font-size:9px;color:#8a7f74}
    .rv-thumbs{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}.rv-th{position:relative;display:grid;place-items:center;width:46px;height:46px;border-radius:8px;overflow:hidden;background:#f4ede2}.rv-th img{width:100%;height:100%;object-fit:cover}.rv-th button{position:absolute;top:2px;right:2px;width:18px;height:18px;padding:0;border:0;border-radius:50%;background:#3b2620;color:#fff;font-size:11px;cursor:pointer}.rv-th.add{border:1px dashed #cfc3ad;background:#fff;color:#5b4d42;font-size:16px;cursor:pointer}
    .rv-err{display:block;margin-top:6px;font-size:9.5px;color:#b03a3a}.rv-note{display:flex;align-items:flex-start;gap:8px;margin-top:16px;padding:10px 12px;border:1px solid #f1d27a;border-radius:8px;background:#fff7d6;color:#684d00;font-size:10px;line-height:1.5}.rv-note svg{width:16px;height:16px;flex:none;margin-top:1px}.rv-mf{display:grid;grid-template-columns:1fr 2fr;gap:10px;margin-top:14px}
    .rv-toast{position:fixed;left:50%;bottom:28px;z-index:10000;display:flex;align-items:center;gap:12px;width:max-content;max-width:min(360px,calc(100% - 32px));min-height:64px;padding:12px 14px;border:1px solid;border-radius:12px;transform:translateX(-50%);font-size:11px;line-height:1.45;box-shadow:0 8px 24px rgba(0,0,0,.18)}.rv-toast>span{min-width:0;overflow-wrap:anywhere}.rv-toast svg{width:35px;height:35px;flex:none;margin:auto 0}.rv-toast b{display:block;margin-bottom:2px;font-size:11px}.rv-toast-success{border-color:#a8d7b5;background:#effaf1;color:#205c32}.rv-toast-error{border-color:#efb5b5;background:#fff1f1;color:#8b2525}.rv-toast-warning{border-color:#f1d27a;background:#fff7d6;color:#684d00}
    .rv-btn{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;height:40px;border:1px solid #3b2620;border-radius:9px;background:#3b2620;color:#fff;font:600 11.5px 'Plus Jakarta Sans',sans-serif;cursor:pointer}.rv-btn.line{background:#fff;color:#3b2620;border-color:#d8cdb8}.rv-btn:disabled{opacity:.6;cursor:wait}[hidden]{display:none!important}
</style>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="rv-camera" viewBox="0 0 24 24"><path d="M4 8h3l1.5-2h7L17 8h3v11H4V8z" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="13.5" r="3.2" fill="none" stroke="currentColor" stroke-width="1.8"/></symbol>
    <symbol id="rv-send" viewBox="0 0 24 24"><path d="M21 3L3 10.5l7 3 3 7L21 3zM10 13.5L21 3" fill="none" stroke="currentColor" stroke-width="1.8"/></symbol>
    <symbol id="rv-warning" viewBox="0 0 24 24"><path d="M12 3 2.8 20h18.4L12 3Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M12 9v5m0 3h.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></symbol>
    <symbol id="rv-success" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></symbol>
    <symbol id="rv-error" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m9 9 6 6m0-6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></symbol>
</svg>
<div class="rv-modal" id="rv-modal" role="dialog" aria-modal="true" aria-labelledby="rv-mt" hidden>
    <form class="rv-box" id="rv-form" novalidate>
        <div class="rv-mh"><div><h2 id="rv-mt">Tulis Review</h2><p>{{ $cafe['name'] }} · {{ $cafe['area'] }}</p></div><button type="button" class="rv-close" data-review-close aria-label="Tutup">✕</button></div>
        <span class="rv-lab" style="margin-top:0">Beri rating</span>
        <div class="rv-stars" role="radiogroup" aria-label="Rating">
            @for ($n = 5; $n >= 1; $n--)<input type="radio" name="rating" id="rate{{ $n }}" value="{{ $n }}"><label for="rate{{ $n }}" title="{{ $n }} bintang">★</label>@endfor
        </div>
        <small class="rv-err" id="err-rating" hidden>Pilih rating dulu ya.</small>
        <label class="rv-lab" for="rv-text">Ceritakan pengalamanmu</label><div class="rv-ta"><textarea id="rv-text" maxlength="500" placeholder="Bagikan pengalamanmu tentang kopi, suasana, atau layanan di cafe ini..."></textarea><span id="rv-count">0 / 500</span></div>
        <small class="rv-err" id="err-text" hidden>Tulis minimal 10 karakter.</small>
        <span class="rv-lab">Foto (opsional)</span><label class="rv-drop" id="rv-drop" for="rv-file"><input type="file" id="rv-file" multiple accept="image/jpeg,image/png,image/webp"><span class="ic"><svg class="icon"><use href="#rv-camera"/></svg></span><b>Unggah Foto Cafe / Kopi</b><small>Tarik dan lepas foto di sini, atau klik untuk memilih</small><small>JPG, PNG, WEBP · Maks 5 MB per foto</small></label>
        <div class="rv-thumbs" id="rv-thumbs" hidden></div><small class="rv-err" id="err-photo" hidden></small>
        <p class="rv-note"><svg class="icon" aria-hidden="true"><use href="#rv-warning"/></svg><span>Review akan diperiksa oleh admin Coffenfo terlebih dahulu dan tidak langsung ditayangkan.</span></p>
        <div class="rv-mf"><button type="button" class="rv-btn line" data-review-close>Batal</button><button type="submit" class="rv-btn"><svg class="icon"><use href="#rv-send"/></svg>Kirim Review</button></div>
    </form>
</div>
<div class="rv-toast rv-toast-success" id="rv-toast" role="status" aria-live="polite" hidden><svg class="icon" aria-hidden="true"><use id="rv-toast-icon" href="#rv-success"/></svg><span><b id="rv-toast-title"></b><span id="rv-toast-message"></span></span></div>
<script>
(() => {
    const $ = id => document.getElementById(id), modal = $('rv-modal'), form = $('rv-form'), text = $('rv-text');
    const cafeId = @json($cafe['public_id']);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let files = [], previousFocus;
    const toast = (message, type = 'success', title) => {
        const box = $('rv-toast'), titles = { success: 'Review terkirim', warning: 'Perlu perhatian', error: 'Review gagal dikirim' };
        box.className = `rv-toast rv-toast-${type}`; box.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');
        $('rv-toast-title').textContent = title || titles[type]; $('rv-toast-message').textContent = message;
        $('rv-toast-icon').setAttribute('href', `#rv-${type === 'error' ? 'error' : type === 'warning' ? 'warning' : 'success'}`);
        box.hidden = false; clearTimeout(toast.timer); toast.timer = setTimeout(() => box.hidden = true, 5000);
    };
    const open = () => {
        @if (!auth()->check())
            location.href = @json(route('login'));
            return;
        @endif
        previousFocus = document.activeElement; modal.hidden = false; document.body.style.overflow = 'hidden'; form.querySelector('input[name="rating"]').focus();
    };
    const close = () => { modal.hidden = true; document.body.style.overflow = ''; previousFocus?.focus(); };
    document.addEventListener('click', event => {
        if (event.target.closest('[data-review-open]')) open();
        else if (event.target.closest('[data-review-close]') || event.target === modal) close();
    });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && !modal.hidden) close(); });
    text.addEventListener('input', () => { $('rv-count').textContent = `${text.value.length} / 500`; $('err-text').hidden = true; });
    form.addEventListener('change', event => { if (event.target.name === 'rating') $('err-rating').hidden = true; });
    const photoError = message => { $('err-photo').textContent = message; $('err-photo').hidden = !message; };
    const renderThumbs = () => {
        const box = $('rv-thumbs'); box.hidden = !files.length;
        box.innerHTML = files.map((item, i) => `<div class="rv-th"><img src="${item.url}" alt="Foto ${i + 1}"><button type="button" data-rm="${i}" aria-label="Hapus foto">×</button></div>`).join('') + (files.length < 5 ? '<label class="rv-th add" for="rv-file" aria-label="Tambah foto">+</label>' : '');
    };
    const addFiles = list => {
        photoError('');
        for (const file of list) {
            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { photoError('Format foto harus JPG, PNG, atau WEBP.'); continue; }
            if (file.size > 5 * 1024 * 1024) { photoError('Ukuran foto maksimal 5 MB.'); continue; }
            if (files.length >= 5) { photoError('Maksimal 5 foto.'); break; }
            files.push({ file, url: URL.createObjectURL(file) });
        }
        renderThumbs();
    };
    $('rv-file').addEventListener('change', event => { addFiles(event.target.files); event.target.value = ''; });
    $('rv-thumbs').addEventListener('click', event => { const button = event.target.closest('[data-rm]'); if (button) { URL.revokeObjectURL(files.splice(Number(button.dataset.rm), 1)[0].url); renderThumbs(); } });
    const drop = $('rv-drop');
    ['dragenter', 'dragover'].forEach(name => drop.addEventListener(name, event => { event.preventDefault(); drop.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(name => drop.addEventListener(name, event => { event.preventDefault(); drop.classList.remove('over'); }));
    drop.addEventListener('drop', event => addFiles(event.dataTransfer.files));
    const request = async (path, method, body, headers = {}) => {
        const response = await fetch(path, { method, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, ...(body === undefined ? {} : { 'Content-Type': 'application/json' }), ...headers }, ...(body === undefined ? {} : { body: JSON.stringify(body) }) });
        const result = await response.json();
        if (!response.ok || result.success === false) { const error = new Error(result.error?.message || 'Permintaan gagal. Coba lagi.'); error.code = result.error?.code; throw error; }
        return result;
    };
    const uploadPhoto = async file => {
        const { data: upload } = await request('/api/v1/uploads/presign', 'POST', { purpose: 'review_photo', content_type: file.type, size_bytes: file.size });
        const put = await fetch(upload.upload_url, { method: 'PUT', credentials: 'same-origin', headers: { ...upload.headers, 'X-CSRF-TOKEN': csrf }, body: file });
        if (!put.ok) throw new Error('Foto gagal diunggah.');
        return (await request('/api/v1/uploads/confirm', 'POST', { upload_id: upload.upload_id })).data.upload_id;
    };
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const rating = Number(form.querySelector('input[name="rating"]:checked')?.value || 0), comment = text.value.trim();
        $('err-rating').hidden = rating > 0; $('err-text').hidden = comment.length >= 10;
        if (!rating || comment.length < 10) return;
        const submit = form.querySelector('button[type="submit"]'); submit.disabled = true;
        try {
            const result = await request(`/api/v1/cafes/${encodeURIComponent(cafeId)}/reviews`, 'POST', { rating, comment }, { 'Idempotency-Key': crypto.randomUUID() });
            if (files.length) {
                try {
                    const photos = [];
                    for (const item of files) photos.push({ upload_id: await uploadPhoto(item.file) });
                    await request(`/api/v1/reviews/${encodeURIComponent(result.data.public_id)}/photos`, 'POST', { photos });
                } catch (error) { toast(`Ulasan sudah dikirim, tetapi foto gagal dilampirkan: ${error.message}`, 'warning', 'Foto tidak terlampir'); }
            } else toast(result.data.message || 'Review berhasil dikirim.');
            form.reset(); files.forEach(item => URL.revokeObjectURL(item.url)); files = []; renderThumbs(); photoError(''); $('rv-count').textContent = '0 / 500'; close();
            setTimeout(() => window.location.reload(), 1800);
        } catch (error) {
            const visitRequired = error.code === 'VISIT_REQUIRED';
            toast(error.message, visitRequired ? 'warning' : 'error', visitRequired ? 'Kunjungan belum terverifikasi' : undefined);
        }
        finally { submit.disabled = false; }
    });
})();
</script>
