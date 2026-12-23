document.addEventListener('DOMContentLoaded', () => {
    const page = document.getElementById('owner-cafe-management');
    const createButton = document.getElementById('ownerVisitQrCreate');
    const result = document.getElementById('ownerVisitQrResult');
    const image = document.getElementById('ownerVisitQrImage');
    const urlLink = document.getElementById('ownerVisitQrUrl');
    const message = document.getElementById('ownerVisitQrMessage');
    if (!page || !createButton || !result || !image || !urlLink || !message) return;

    const syncCafe = () => {
        createButton.disabled = !page.dataset.cafePublicId || page.dataset.cafePublicId === '__new__';
        result.hidden = true;
        image.replaceChildren();
        urlLink.removeAttribute('href');
        message.textContent = '';
        createButton.innerHTML = '<i class="bi bi-qr-code" aria-hidden="true"></i><span>Buat QR kunjungan</span>';
    };
    new MutationObserver(syncCafe).observe(page, { attributes: true, attributeFilter: ['data-cafe-public-id'] });
    syncCafe();

    createButton.addEventListener('click', async () => {
        const cafeId = page.dataset.cafePublicId;
        if (!cafeId || !window.QRCode) {
            message.textContent = 'QR belum dapat dibuat. Muat ulang halaman dan coba lagi.';
            return;
        }
        createButton.disabled = true;
        message.textContent = 'Menyiapkan QR kunjungan…';
        try {
            const base = `/api/v1/owner/cafes/${encodeURIComponent(cafeId)}/visit-qr`;
            let response = await fetch(base, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            let payload = await response.json();
            if (!response.ok || !payload.success) throw new Error(payload.error?.message || 'QR kunjungan gagal dimuat.');
            if (!payload.data.visit_url || !payload.data.is_active) {
                const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                response = await fetch(base, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ rotate: Boolean(payload.data.visit_url) }),
                });
                payload = await response.json();
                if (!response.ok || !payload.success) throw new Error(payload.error?.message || 'QR kunjungan gagal dibuat.');
            }
            const visitUrl = payload.data.visit_url;
            image.replaceChildren();
            new QRCode(image, { text: visitUrl, width: 220, height: 220, colorDark: '#2a1a10', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
            urlLink.href = visitUrl;
            urlLink.textContent = visitUrl;
            result.hidden = false;
            message.textContent = '';
            createButton.innerHTML = '<i class="bi bi-arrow-clockwise" aria-hidden="true"></i><span>Tampilkan QR</span>';
        } catch (error) {
            message.textContent = error.message || 'QR kunjungan gagal dibuat.';
        } finally {
            createButton.disabled = false;
        }
    });

    document.getElementById('ownerVisitQrCopy')?.addEventListener('click', async () => {
        const text = urlLink.href;
        if (!text) return;
        try {
            if (navigator.clipboard?.writeText) await navigator.clipboard.writeText(text);
            else throw new Error('Clipboard API tidak tersedia');
            message.textContent = 'Tautan QR berhasil disalin.';
        } catch {
            const field = document.createElement('textarea');
            field.value = text;
            field.style.position = 'fixed';
            field.style.opacity = '0';
            document.body.append(field);
            field.select();
            const copied = document.execCommand('copy');
            field.remove();
            message.textContent = copied ? 'Tautan QR berhasil disalin.' : `Salin tautan ini: ${text}`;
        }
    });

    document.getElementById('ownerVisitQrDownload')?.addEventListener('click', () => {
        const canvas = image.querySelector('canvas');
        const qrImage = image.querySelector('img');
        const dataUrl = canvas?.toDataURL('image/png') || (qrImage?.src.startsWith('data:image/') ? qrImage.src : null);
        if (!dataUrl) {
            message.textContent = 'QR belum siap diunduh. Coba buat ulang QR.';
            return;
        }
        const link = document.createElement('a');
        link.href = dataUrl;
        link.download = 'qr-bukti-kunjungan.png';
        link.click();
    });
});
