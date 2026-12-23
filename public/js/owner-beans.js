document.addEventListener('DOMContentLoaded', () => {
    const initialEl = document.getElementById('ownerBeansInitialData');
    if (!initialEl) return;

    let beans = [];
    try {
        beans = JSON.parse(initialEl.textContent || '[]');
    } catch {
        beans = [];
    }

    let nextId = beans.reduce((max, item) => Math.max(max, Number(item.id) || 0), 0) + 1;
    let apiStats = null;
    let activeStockFilter = 'all';
    let currentPage = 1;
    const perPage = 6;

    const searchInput = document.getElementById('beansSearchInput');
    const roastFilter = document.getElementById('beansRoastFilter');
    const processFilter = document.getElementById('beansProcessFilter');
    const tbody = document.getElementById('beansTableBody');
    const checkAll = document.getElementById('beansCheckAll');
    const showingInfo = document.getElementById('beansShowingInfo');
    const paginationEl = document.getElementById('beansPagination');

    const addModalEl = document.getElementById('addBeanModal');
    const editModalEl = document.getElementById('editBeanModal');
    const successModalEl = document.getElementById('beansSuccessModal');
    const addModal = addModalEl && window.bootstrap ? new bootstrap.Modal(addModalEl) : null;
    const editModal = editModalEl && window.bootstrap ? new bootstrap.Modal(editModalEl) : null;
    const successModal = successModalEl && window.bootstrap ? new bootstrap.Modal(successModalEl) : null;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function roastBars(roast) {
        const levels = { Light: 2, Medium: 3, Dark: 5 };
        const filled = levels[roast] || 3;
        let html = '<div class="owner-roast-meter" aria-hidden="true">';
        for (let i = 1; i <= 5; i++) {
            html += `<span class="${i <= filled ? 'filled' : ''}"></span>`;
        }
        html += '</div>';
        return html;
    }

    function stockBadge(stock) {
        const map = {
            Tersedia: 'is-tersedia',
            Menipis: 'is-menipis',
            Habis: 'is-habis',
        };
        const cls = map[stock] || 'is-tersedia';
        return `<span class="owner-stock-badge ${cls}"><span class="dot"></span>${escapeHtml(stock)}</span>`;
    }

    function updateCountersAndStats() {
        const total = apiStats?.active ?? beans.length;
        const singleCount = apiStats?.single_origin ?? beans.filter((b) => b.type !== 'blend').length;
        const blendCount = apiStats?.blend ?? total - singleCount;
        const tersediaCount = beans.filter((b) => b.stock === 'Tersedia').length;
        const menipisCount = apiStats?.low_stock ?? beans.filter((b) => b.stock === 'Menipis').length;
        const habisCount = beans.filter((b) => b.stock === 'Habis').length;

        const elActive = document.getElementById('statActiveBeans');
        const elSingle = document.getElementById('statSingleOrigin');
        const elBlend = document.getElementById('statBlendNote');
        const elLow = document.getElementById('statLowStock');

        if (elActive) elActive.textContent = String(total);
        if (elSingle) elSingle.textContent = String(singleCount);
        if (elBlend) elBlend.textContent = `${blendCount} blend house`;
        if (elLow) elLow.textContent = String(menipisCount);

        const cAll = document.querySelector('[data-count-all]');
        const cTer = document.querySelector('[data-count-tersedia]');
        const cMen = document.querySelector('[data-count-menipis]');
        const cHab = document.querySelector('[data-count-habis]');

        if (cAll) cAll.textContent = String(total);
        if (cTer) cTer.textContent = String(tersediaCount);
        if (cMen) cMen.textContent = String(menipisCount);
        if (cHab) cHab.textContent = String(habisCount);
    }

    function getFilteredBeans() {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        const roast = roastFilter?.value || 'all';
        const process = processFilter?.value || 'all';

        return beans.filter((item) => {
            const matchKeyword = !keyword
                || item.name.toLowerCase().includes(keyword)
                || item.origin.toLowerCase().includes(keyword);
            const matchStock = activeStockFilter === 'all' || item.stock === activeStockFilter;
            const matchRoast = roast === 'all' || item.roast === roast;
            const matchProcess = process === 'all' || item.process === process;
            return matchKeyword && matchStock && matchRoast && matchProcess;
        });
    }

    function renderPagination(totalPages) {
        if (!paginationEl) return;
        const safePages = Math.max(1, totalPages);
        if (currentPage > safePages) currentPage = safePages;

        let html = `<button type="button" class="owner-page-btn" data-page="prev" ${currentPage <= 1 ? 'disabled' : ''} aria-label="Sebelumnya">&lsaquo;</button>`;
        for (let p = 1; p <= safePages; p++) {
            html += `<button type="button" class="owner-page-btn ${p === currentPage ? 'active' : ''}" data-page="${p}">${p}</button>`;
        }
        html += `<button type="button" class="owner-page-btn" data-page="next" ${currentPage >= safePages ? 'disabled' : ''} aria-label="Berikutnya">&rsaquo;</button>`;
        paginationEl.innerHTML = html;
    }

    function renderTable() {
        if (!tbody) return;
        const filtered = getFilteredBeans();
        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / perPage));
        if (currentPage > totalPages) currentPage = totalPages;

        const startIdx = (currentPage - 1) * perPage;
        const pageItems = filtered.slice(startIdx, startIdx + perPage);

        if (checkAll) checkAll.checked = false;

        if (pageItems.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="9" class="text-center py-4 text-muted">
                        Tidak ada beans yang sesuai dengan filter saat ini.
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = pageItems
                .map((item) => {
                    const flavorHtml = (item.flavors || [])
                        .map((fl) => `<span class="owner-flavor-tag">${escapeHtml(fl)}</span>`)
                        .join('');

                    return `
                        <tr data-bean-id="${item.id}">
                            <td>
                                <input type="checkbox" class="owner-checkbox bean-row-check" aria-label="Pilih ${escapeHtml(item.name)}">
                            </td>
                            <td>
                                <div class="owner-bean-name-cell">
                                    <span class="owner-bean-thumb"><i class="bi bi-cup-hot"></i></span>
                                    <span><span class="owner-bean-title">${escapeHtml(item.name)}</span>${item.status === 'pending' ? '<small class="d-block text-warning-emphasis">Menunggu moderasi admin</small>' : ''}</span>
                                </div>
                            </td>
                            <td>${escapeHtml(item.cafe_name || '-')}</td>
                            <td>${escapeHtml(item.origin)}</td>
                            <td>${escapeHtml(item.process)}</td>
                            <td>
                                <div class="owner-roast-cell">
                                    ${roastBars(item.roast)}
                                    <span>${escapeHtml(item.roast)}</span>
                                </div>
                            </td>
                            <td>
                                <div class="owner-flavor-list">${flavorHtml || '<span class="text-muted">-</span>'}</div>
                            </td>
                            <td>${stockBadge(item.stock)}</td>
                            <td class="text-end">
                                <div class="owner-row-actions">
                                    <button type="button" class="owner-icon-btn is-edit" data-action="edit" data-id="${item.id}" aria-label="Edit ${escapeHtml(item.name)}">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="owner-icon-btn is-delete" data-action="delete" data-id="${item.id}" aria-label="Hapus ${escapeHtml(item.name)}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                })
                .join('');
        }

        if (showingInfo) {
            if (total === 0) {
                showingInfo.textContent = 'Menampilkan 0 beans';
            } else {
                const endIdx = Math.min(startIdx + pageItems.length, total);
                showingInfo.textContent = `Menampilkan ${startIdx + 1}–${endIdx} dari ${total} beans`;
            }
        }

        renderPagination(totalPages);
        updateCountersAndStats();
    }

    // Choice pill helpers inside modals
    document.querySelectorAll('[data-single-group]').forEach((group) => {
        group.querySelectorAll('button').forEach((btn) => {
            btn.addEventListener('click', () => {
                group.querySelectorAll('button').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
            });
        });
    });

    document.querySelectorAll('[data-multi-group]').forEach((group) => {
        group.querySelectorAll('button').forEach((btn) => {
            btn.addEventListener('click', () => {
                btn.classList.toggle('active');
            });
        });
    });

    // Character counters
    function syncCounter(inputEl) {
        const counter = document.querySelector(`[data-counter-for="${inputEl.id}"]`);
        if (counter) {
            counter.textContent = `${inputEl.value.length} / ${inputEl.maxLength || 500}`;
        }
    }

    document.querySelectorAll('.owner-counted-input input').forEach((inputEl) => {
        inputEl.addEventListener('input', () => syncCounter(inputEl));
        syncCounter(inputEl);
    });

    function getSingleGroupValue(groupName, fallback = '') {
        const active = document.querySelector(`[data-single-group="${groupName}"] .active`);
        return active?.dataset.value || fallback;
    }

    function setSingleGroupValue(groupName, value) {
        const group = document.querySelector(`[data-single-group="${groupName}"]`);
        if (!group) return;
        group.querySelectorAll('button').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.value === value);
        });
    }

    function getMultiGroupValues(groupName) {
        return Array.from(document.querySelectorAll(`[data-multi-group="${groupName}"] .active`))
            .map((btn) => btn.dataset.value)
            .filter(Boolean);
    }

    function setMultiGroupValues(groupName, values = []) {
        const group = document.querySelector(`[data-multi-group="${groupName}"]`);
        if (!group) return;
        const normalized = values.map((v) => String(v).toLowerCase());
        group.querySelectorAll('button').forEach((btn) => {
            const val = String(btn.dataset.value || '').toLowerCase();
            btn.classList.toggle('active', normalized.includes(val));
        });
    }

    function showSuccessPopup(title, subtitle) {
        const titleEl = document.getElementById('beansSuccessTitle');
        const subEl = document.getElementById('beansSuccessSubtitle');
        if (titleEl) titleEl.textContent = title;
        if (subEl) subEl.textContent = subtitle;
        successModal?.show();
    }

    // Toolbar filters
    searchInput?.addEventListener('input', () => {
        currentPage = 1;
        renderTable();
    });

    roastFilter?.addEventListener('change', () => {
        currentPage = 1;
        renderTable();
    });

    processFilter?.addEventListener('change', () => {
        currentPage = 1;
        renderTable();
    });

    document.querySelectorAll('#beansStockFilters .owner-filter-pill').forEach((pill) => {
        pill.addEventListener('click', () => {
            document.querySelectorAll('#beansStockFilters .owner-filter-pill').forEach((p) => p.classList.remove('active'));
            pill.classList.add('active');
            activeStockFilter = pill.dataset.stockFilter || 'all';
            currentPage = 1;
            renderTable();
        });
    });

    paginationEl?.addEventListener('click', (event) => {
        const btn = event.target.closest('.owner-page-btn');
        if (!btn || btn.disabled) return;
        const page = btn.dataset.page;
        if (page === 'prev') {
            currentPage = Math.max(1, currentPage - 1);
        } else if (page === 'next') {
            currentPage += 1;
        } else {
            currentPage = Number(page) || 1;
        }
        renderTable();
    });

    checkAll?.addEventListener('change', () => {
        document.querySelectorAll('.bean-row-check').forEach((cb) => {
            cb.checked = checkAll.checked;
        });
    });

    // Open Add Modal
    document.getElementById('openAddBeanModalBtn')?.addEventListener('click', () => {
        const form = document.getElementById('addBeanForm');
        form?.reset();
        setSingleGroupValue('addProcess', 'Natural');
        setSingleGroupValue('addRoast', 'Medium');
        setMultiGroupValues('addFlavor', []);
        document.querySelectorAll('#addBeanForm .owner-counted-input input').forEach(syncCounter);
        addModal?.show();
    });

    // Submit bean proposal to the selected cafe.
    document.getElementById('addBeanForm')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const nameInput = document.getElementById('addBeanName');
        const originInput = document.getElementById('addBeanOrigin');
        const name = nameInput?.value.trim() || '';
        const origin = originInput?.value.trim() || '';
        if (!name || !origin) return;
        const process = document.querySelector('[data-single-group="addProcess"] .active');
        const roast = document.querySelector('[data-single-group="addRoast"] .active');
        const submit = event.currentTarget.querySelector('[type="submit"]');
        submit.disabled = true;
        try {
            const response = await fetch(`/api/v1/owner/cafes/${document.getElementById('addBeanCafe').value}/beans`, {
                method: 'POST', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: JSON.stringify({
                    name, origin,
                    bean_type_id: Number(document.getElementById('addBeanType').value),
                    process_id: Number(process?.dataset.id),
                    roast_level_id: Number(roast?.dataset.id),
                    flavor_note_ids: Array.from(document.querySelectorAll('[data-multi-group="addFlavor"] .active')).map((button) => Number(button.dataset.id)),
                }),
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                const details = [...Object.values(result.errors || {}).flat(), ...(result.error?.details || []).map((item) => item.message)];
                throw new Error(details.join('\n') || result.error?.message || result.message || 'Beans gagal ditambahkan.');
            }
            const addBeanModalEl = document.getElementById('addBeanModal');
            addBeanModalEl?.addEventListener('hidden.bs.modal', () => {
                document.getElementById('openAddBeanModalBtn')?.focus();
                showSuccessPopup('Beans Ditambahkan', result.data.message || 'Beans berhasil ditambahkan dan langsung aktif.');
            }, { once: true });
            addModal?.hide();
            form.reset();
            const status = document.getElementById('addBeanStatus');
            status.textContent = '';
            status.hidden = true;
            loadOwnerBeans();
        } catch (error) {
            alert(error.message || 'Beans gagal ditambahkan.');
        } finally {
            submit.disabled = false;
        }
    });

    const addOptionModalEl = document.getElementById('addBeanOptionModal');
    const addOptionModal = addOptionModalEl && window.bootstrap ? new bootstrap.Modal(addOptionModalEl) : null;
    let addOptionType = null;
    let addOptionReturnFocus = null;
    addOptionModalEl?.addEventListener('hidden.bs.modal', () => addOptionReturnFocus?.focus());
    document.querySelectorAll('[data-add-bean-option]').forEach((button) => button.addEventListener('click', () => {
        addOptionReturnFocus = button;
        addOptionType = button.dataset.addBeanOption;
        document.getElementById('addBeanOptionTitle').textContent = `Tambah ${button.getAttribute('aria-label').replace(/^Tambah /, '').toLowerCase()}`;
        document.getElementById('addBeanOptionName').value = '';
        addOptionModal?.show();
    }));
    document.getElementById('addBeanOptionForm')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const nameInput = document.getElementById('addBeanOptionName');
        const submit = event.currentTarget.querySelector('[type="submit"]');
        submit.disabled = true;
        try {
            const response = await fetch(`/api/v1/owner/bean-options/${addOptionType}`, {
                method: 'POST', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: JSON.stringify({ name: nameInput.value.trim() }),
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.error?.message || 'Pilihan gagal ditambahkan.');
            const groupName = { processes: 'addProcess', 'roast-levels': 'addRoast', 'flavor-notes': 'addFlavor' }[addOptionType];
            const group = document.querySelector(`[data-${addOptionType === 'flavor-notes' ? 'multi' : 'single'}-group="${groupName}"]`);
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `owner-choice-pill${addOptionType === 'flavor-notes' ? ' active' : ''}`;
            button.dataset.id = result.data.id;
            button.dataset.value = result.data.name;
            button.textContent = result.data.name;
            button.addEventListener('click', () => {
                if (addOptionType === 'flavor-notes') button.classList.toggle('active');
                else { group.querySelectorAll('button').forEach((item) => item.classList.remove('active')); button.classList.add('active'); }
            });
            group.append(button);
            if (addOptionType !== 'flavor-notes') {
                group.querySelectorAll('button').forEach((item) => item.classList.toggle('active', item === button));
            }
            addOptionModal?.hide();
            const status = document.getElementById('addBeanStatus');
            status.textContent = `${result.data.name} tersimpan dan siap digunakan.`;
            status.hidden = false;
        } catch (error) {
            alert(error.message || 'Pilihan gagal ditambahkan.');
        } finally {
            submit.disabled = false;
        }
    });

    // Row actions (Edit / Delete)
    const apiStock = (stock) => ({ Tersedia: 'available', Menipis: 'low', Habis: 'out' }[stock] || 'available');
    const displayStock = (stock) => ({ available: 'Tersedia', low: 'Menipis', out: 'Habis' }[stock] || 'Tersedia');
    async function saveCafeInventory(cafePublicId, items) {
        const response = await fetch(`/api/v1/owner/cafes/${cafePublicId}/beans`, {
            method: 'PUT', credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
            body: JSON.stringify({ beans: items.map((item) => ({ public_id: item.public_id, stock_status: apiStock(item.stock), sort_order: item.sort_order || 0 })) }),
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            const details = [...Object.values(result.errors || {}).flat(), ...(result.error?.details || []).map((item) => item.message)];
            throw new Error(details.join('\n') || result.error?.message || 'Inventaris beans gagal disimpan.');
        }
    }

    document.querySelectorAll('[data-single-group="editProcess"], [data-single-group="editRoast"], [data-multi-group="editFlavor"]').forEach((group) => {
        const field = group.closest('.owner-bean-form-group');
        if (field) field.hidden = true;
    });
    document.getElementById('editBeanName').readOnly = true;
    document.getElementById('editBeanOrigin').readOnly = true;

    tbody?.addEventListener('click', async (event) => {
        const btn = event.target.closest('[data-action]');
        if (!btn) return;
        const id = Number(btn.dataset.id);
        const action = btn.dataset.action;
        const bean = beans.find((b) => b.id === id);
        if (!bean) return;

        if (action === 'edit') {
            document.getElementById('editBeanId').value = String(bean.id);
            const nameEl = document.getElementById('editBeanName');
            const originEl = document.getElementById('editBeanOrigin');
            nameEl.value = bean.name;
            originEl.value = bean.origin;
            syncCounter(nameEl);
            syncCounter(originEl);

            setSingleGroupValue('editProcess', bean.process);
            setSingleGroupValue('editRoast', bean.roast);
            setMultiGroupValues('editFlavor', bean.flavors || []);
            setSingleGroupValue('editStock', bean.stock);

            editModal?.show();
        } else if (action === 'delete') {
            if (!confirm(`Hapus beans "${bean.name}"?`)) return;
            try {
                await saveCafeInventory(bean.cafe_public_id, beans.filter((item) => item.cafe_public_id === bean.cafe_public_id && item.id !== id));
                beans = beans.filter((item) => item.id !== id);
                renderTable();
            } catch (error) {
                alert(error.message);
            }
        }
    });

    // Submit Edit Modal -> Frame 26
    document.getElementById('editBeanForm')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = Number(document.getElementById('editBeanId')?.value);
        const bean = beans.find((b) => b.id === id);
        if (!bean) return;

        const oldStock = bean.stock;
        bean.stock = getSingleGroupValue('editStock', bean.stock);
        try {
            await saveCafeInventory(bean.cafe_public_id, beans.filter((item) => item.cafe_public_id === bean.cafe_public_id));
            renderTable();
            editModal?.hide();
            showSuccessPopup('Perubahan Tersimpan !', 'Stok beans berhasil diperbarui.');
        } catch (error) {
            bean.stock = oldStock;
            alert(error.message);
        }
    });

    renderTable();

    async function loadOwnerBeans() {
        const response = await fetch('/api/v1/owner/dashboard', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.error?.message || 'Ringkasan beans gagal dimuat.');
        apiStats = result.data.bean_summary || { active: 0, single_origin: 0, blend: 0, low_stock: 0 };
        beans = (result.data.bean_inventory || []).map((item, index) => ({
            id: index + 1,
            public_id: item.public_id,
            cafe_public_id: item.cafe_public_id,
            cafe_name: item.cafe_name,
            name: item.name,
            origin: item.origin || '-',
            type: item.bean_type === 'blend' ? 'blend' : 'single_origin',
            process: item.process || '-',
            roast: item.roast_level || '-',
            flavors: item.flavors ? item.flavors.split('|') : [],
            stock: displayStock(item.stock_status),
            sort_order: item.sort_order,
            status: item.status,
        }));
        nextId = beans.length + 1;
        currentPage = 1;
        renderTable();
        updateCountersAndStats();
    }

    loadOwnerBeans().catch((error) => {
        console.error(error);
        if (tbody) tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-danger">Data beans gagal dimuat dari server.</td></tr>';
    });
});
