document.addEventListener('DOMContentLoaded', () => {
    const dataEl = document.getElementById('ownerMenuInitialData');
    if (!dataEl) return;

    let payload = {};
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch {
        return;
    }

    let menus = Array.isArray(payload.menus) ? payload.menus : [];
    const baseCounts = payload.categoryCounts || { all: 24, Kopi: 10, 'Non-kopi': 5, Makanan: 6, Camilan: 3 };
    const initialOffsets = {
        all: Math.max(0, (Number(baseCounts.all) || 0) - menus.length),
        Kopi: Math.max(0, (Number(baseCounts.Kopi) || 0) - menus.filter((m) => m.categories.includes('Kopi')).length),
        'Non-kopi': Math.max(0, (Number(baseCounts['Non-kopi']) || 0) - menus.filter((m) => m.categories.includes('Non-kopi')).length),
        Makanan: Math.max(0, (Number(baseCounts.Makanan) || 0) - menus.filter((m) => m.categories.includes('Makanan')).length),
        Camilan: Math.max(0, (Number(baseCounts.Camilan) || 0) - menus.filter((m) => m.categories.includes('Camilan')).length),
    };

    let nextId = menus.reduce((max, item) => Math.max(max, Number(item.id) || 0), 0) + 1;
    let activeCategory = 'all';
    let uploadedImageData = null;

    const gridEl = document.getElementById('ownerMenuGrid');
    const searchInput = document.getElementById('menuSearchInput');
    const formModalEl = document.getElementById('menuFormModal');
    const qrModalEl = document.getElementById('menuQrModal');
    const formModal = formModalEl && window.bootstrap ? new bootstrap.Modal(formModalEl) : null;
    const qrModal = qrModalEl && window.bootstrap ? new bootstrap.Modal(qrModalEl) : null;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatRupiah(amount) {
        return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
    }

    function syncCategoryCounts() {
        const setEl = (id, value) => {
            const el = document.getElementById(id);
            if (el) el.textContent = String(value);
        };

        setEl('menuCountAll', initialOffsets.all + menus.length);
        setEl('menuCountKopi', initialOffsets.Kopi + menus.filter((m) => m.categories.includes('Kopi')).length);
        setEl('menuCountNonKopi', initialOffsets['Non-kopi'] + menus.filter((m) => m.categories.includes('Non-kopi')).length);
        setEl('menuCountMakanan', initialOffsets.Makanan + menus.filter((m) => m.categories.includes('Makanan')).length);
        setEl('menuCountCamilan', initialOffsets.Camilan + menus.filter((m) => m.categories.includes('Camilan')).length);
    }

    function getFilteredMenus() {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        return menus.filter((item) => {
            const matchCat = activeCategory === 'all' || (item.categories || []).includes(activeCategory);
            const matchKeyword = !keyword
                || item.name.toLowerCase().includes(keyword)
                || item.description.toLowerCase().includes(keyword);
            return matchCat && matchKeyword;
        });
    }

    function renderGrid() {
        if (!gridEl) return;
        const filtered = getFilteredMenus();

        if (filtered.length === 0) {
            gridEl.innerHTML = `
                <div class="owner-menu-empty owner-card text-center py-5">
                    <div class="owner-stat-icon icon-amber mx-auto mb-3">
                        <i class="bi bi-cup-hot"></i>
                    </div>
                    <h6 class="fw-bold mb-1">Menu tidak ditemukan</h6>
                    <p class="text-muted small mb-0">Coba ganti kategori atau kata kunci pencarian.</p>
                </div>
            `;
        } else {
            gridEl.innerHTML = filtered.map((item) => {
                const mediaHtml = item.image
                    ? `<img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.name)}">`
                    : '<i class="bi bi-cup-hot"></i>';

                const soldOutBadge = item.available
                    ? ''
                    : '<span class="owner-menu-soldout"><span class="dot"></span>Habis</span>';

                return `
                    <article class="owner-menu-card" data-menu-id="${item.id}">
                        <div class="owner-menu-thumb ${escapeHtml(item.tone)}">
                            ${mediaHtml}
                        </div>

                        <div class="owner-menu-body">
                            <h6 class="owner-menu-title">${escapeHtml(item.name)}</h6>
                            <p class="owner-menu-desc">${escapeHtml(item.description)}</p>

                            <div class="owner-menu-price-row">
                                <span class="owner-menu-price">${formatRupiah(item.price)}</span>
                                ${soldOutBadge}
                            </div>
                        </div>

                        <div class="owner-menu-footer">
                            <div class="owner-menu-availability">
                                <label class="owner-switch" aria-label="Ketersediaan ${escapeHtml(item.name)}">
                                    <input type="checkbox" class="menu-availability-toggle" data-id="${item.id}" ${item.available ? 'checked' : ''}>
                                    <span class="owner-switch-slider"></span>
                                </label>
                                <span class="owner-menu-avail-text">${item.available ? 'Tersedia' : 'Tidak tersedia'}</span>
                            </div>

                            <div class="owner-row-actions">
                                <button type="button" class="owner-icon-btn is-edit" data-menu-action="edit" data-id="${item.id}" aria-label="Edit ${escapeHtml(item.name)}">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button type="button" class="owner-icon-btn is-delete" data-menu-action="delete" data-id="${item.id}" aria-label="Hapus ${escapeHtml(item.name)}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </article>
                `;
            }).join('');
        }

        syncCategoryCounts();
    }

    // Category filter pills
    document.querySelectorAll('#menuCategoryPills .owner-filter-pill').forEach((pill) => {
        pill.addEventListener('click', () => {
            document.querySelectorAll('#menuCategoryPills .owner-filter-pill').forEach((p) => p.classList.remove('active'));
            pill.classList.add('active');
            activeCategory = pill.dataset.menuCategory || 'all';
            renderGrid();
        });
    });

    searchInput?.addEventListener('input', renderGrid);

    // Modal category pill group
    document.querySelectorAll('[data-single-group="menuCategory"] button').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-single-group="menuCategory"] button').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });

    function setModalCategory(category) {
        document.querySelectorAll('[data-single-group="menuCategory"] button').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.value === category);
        });
    }

    function getModalCategory() {
        return document.querySelector('[data-single-group="menuCategory"] .active')?.dataset.value || 'Kopi';
    }

    // Photo input preview
    document.getElementById('menuItemPhotoInput')?.addEventListener('change', (event) => {
        const file = event.target.files?.[0];
        if (!file || !file.type.startsWith('image/')) {
            uploadedImageData = null;
            return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
            uploadedImageData = e.target?.result || null;
        };
        reader.readAsDataURL(file);
    });

    // Open Add Modal
    document.getElementById('openAddMenuModalBtn')?.addEventListener('click', () => {
        document.getElementById('menuItemId').value = '';
        document.getElementById('menuItemForm')?.reset();
        document.getElementById('menuModalTitle').textContent = 'Tambah Menu';
        document.getElementById('menuModalSubtitle').textContent = 'Tambahkan item baru ke katalog menu digital cafe';
        document.getElementById('menuModalSubmitBtn').textContent = 'Tambahkan Menu';
        document.getElementById('menuItemAvailable').checked = true;
        setModalCategory(activeCategory !== 'all' ? activeCategory : 'Kopi');
        uploadedImageData = null;
        formModal?.show();
    });

    // Availability switch & Edit / Delete card actions
    gridEl?.addEventListener('change', (event) => {
        if (!event.target.matches('.menu-availability-toggle')) return;
        const id = Number(event.target.dataset.id);
        const item = menus.find((m) => m.id === id);
        if (!item) return;
        item.available = event.target.checked;
        renderGrid();
    });

    gridEl?.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-menu-action]');
        if (!btn) return;
        const id = Number(btn.dataset.id);
        const action = btn.dataset.menuAction;
        const item = menus.find((m) => m.id === id);
        if (!item) return;

        if (action === 'edit') {
            document.getElementById('menuItemId').value = String(item.id);
            document.getElementById('menuItemName').value = item.name;
            document.getElementById('menuItemDesc').value = item.description;
            document.getElementById('menuItemPrice').value = String(item.price);
            document.getElementById('menuItemTone').value = item.tone;
            document.getElementById('menuItemAvailable').checked = Boolean(item.available);
            document.getElementById('menuItemPhotoInput').value = '';
            uploadedImageData = item.image || null;
            setModalCategory(item.categories?.[0] || 'Kopi');

            document.getElementById('menuModalTitle').textContent = 'Edit Menu';
            document.getElementById('menuModalSubtitle').textContent = `Perbarui informasi ${item.name}`;
            document.getElementById('menuModalSubmitBtn').textContent = 'Simpan Perubahan';
            formModal?.show();
        } else if (action === 'delete') {
            if (!confirm(`Hapus menu "${item.name}"?`)) return;
            menus = menus.filter((m) => m.id !== id);
            renderGrid();
        }
    });

    // Save Add / Edit Menu
    document.getElementById('menuItemForm')?.addEventListener('submit', (event) => {
        event.preventDefault();
        const idVal = document.getElementById('menuItemId')?.value;
        const name = document.getElementById('menuItemName')?.value.trim() || '';
        const desc = document.getElementById('menuItemDesc')?.value.trim() || '';
        const price = Math.max(0, Number(document.getElementById('menuItemPrice')?.value) || 0);
        const tone = document.getElementById('menuItemTone')?.value || 'tone-espresso';
        const available = Boolean(document.getElementById('menuItemAvailable')?.checked);
        const category = getModalCategory();

        if (!name) return;

        if (idVal) {
            const existing = menus.find((m) => m.id === Number(idVal));
            if (existing) {
                existing.name = name;
                existing.description = desc;
                existing.price = price;
                existing.tone = tone;
                existing.available = available;
                existing.categories = category === 'Camilan' ? ['Makanan', 'Camilan'] : [category];
                if (uploadedImageData !== null) existing.image = uploadedImageData;
            }
        } else {
            menus.unshift({
                id: nextId++,
                name,
                description: desc,
                price,
                categories: category === 'Camilan' ? ['Makanan', 'Camilan'] : [category],
                available,
                tone,
                image: uploadedImageData,
            });
        }

        formModal?.hide();
        renderGrid();
    });

    // QR Modal
    document.getElementById('openQrModalBtn')?.addEventListener('click', () => {
        qrModal?.show();
    });

    document.getElementById('copyQrLinkBtn')?.addEventListener('click', async () => {
        const linkText = document.getElementById('menuQrLink')?.textContent?.trim() || '';
        try {
            await navigator.clipboard.writeText(linkText);
            alert('Tautan menu QR berhasil disalin.');
        } catch {
            alert(`Salin tautan: ${linkText}`);
        }
    });

    document.getElementById('printQrBtn')?.addEventListener('click', () => {
        window.print();
    });

    renderGrid();
});
