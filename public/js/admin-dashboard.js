document.addEventListener('DOMContentLoaded', () => {
    // =========================================
    // SHARED HELPERS (MODAL, TOAST, ESCAPE HTML)
    // =========================================
    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function showAdminToast(message, tone = 'success') {
        let container = document.getElementById('adminToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'adminToastContainer';
            container.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:1090;display:flex;flex-direction:column;gap:8px;max-width:340px;';
            document.body.appendChild(container);
        }

        const bgMap = {
            success: '#236c4b',
            warning: '#b47318',
            danger: '#c53b34',
            info: '#38251d',
        };

        const toast = document.createElement('div');
        toast.style.cssText = `background:${bgMap[tone] || bgMap.info};color:#fff;padding:11px 16px;border-radius:11px;font-size:12.5px;font-weight:500;box-shadow:0 10px 25px rgba(45,27,16,.18);display:flex;align-items:center;gap:8px;opacity:0;transform:translateY(8px);transition:.2s ease;`;
        toast.innerHTML = `<i class="bi bi-check-circle-fill"></i><span>${escapeHtml(message)}</span>`;
        container.appendChild(toast);

        requestAnimationFrame(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateY(0)';
        });

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(8px)';
            setTimeout(() => toast.remove(), 220);
        }, 2800);
    }

    function openDynamicModal({ title, subtitle = '', bodyHtml, footerHtml = '', onMounted }) {
        let modalEl = document.getElementById('adminDynamicModal');
        if (!modalEl) {
            modalEl = document.createElement('div');
            modalEl.id = 'adminDynamicModal';
            modalEl.className = 'modal fade';
            modalEl.tabIndex = -1;
            modalEl.setAttribute('aria-hidden', 'true');
            modalEl.innerHTML = `
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content" style="border-radius:16px;border:1px solid #eee3d8;">
                        <div class="modal-header" style="border-bottom:1px solid #f0e7df;padding:16px 20px;">
                            <div>
                                <h5 class="modal-title fw-bold mb-0" id="adminDynamicModalTitle" style="font-size:16px;color:#2d1b10;"></h5>
                                <small class="text-muted" id="adminDynamicModalSub"></small>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body" id="adminDynamicModalBody" style="padding:18px 20px;"></div>
                        <div class="modal-footer" id="adminDynamicModalFooter" style="border-top:1px solid #f0e7df;padding:12px 20px;"></div>
                    </div>
                </div>
            `;
            document.body.appendChild(modalEl);
        }

        document.getElementById('adminDynamicModalTitle').textContent = title;
        const subEl = document.getElementById('adminDynamicModalSub');
        subEl.textContent = subtitle;
        subEl.style.display = subtitle ? 'block' : 'none';
        document.getElementById('adminDynamicModalBody').innerHTML = bodyHtml;

        const footerEl = document.getElementById('adminDynamicModalFooter');
        footerEl.innerHTML = footerHtml;
        footerEl.style.display = footerHtml ? 'flex' : 'none';

        const instance = window.bootstrap ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;
        if (typeof onMounted === 'function') {
            onMounted(modalEl, instance);
        }
        instance?.show();
        return instance;
    }

    // =========================================
    // 1. OVERVIEW CHART & MOBILE SIDEBAR
    // =========================================
    const chartCanvas = document.getElementById('reviewChart');
    const periodSelect = document.getElementById('chartPeriod');

    const chartDatasets = {
        4: { labels: ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'], values: [57, 74, 66, 82] },
        8: { labels: ['31 Agu', '7 Sep', '14 Sep', '21 Sep', '28 Sep', '5 Okt', '12 Okt', 'Minggu ini'], values: [38, 52, 46, 61, 57, 74, 66, 82] },
        12: { labels: ['Jul 1', 'Jul 2', 'Jul 3', 'Jul 4', 'Agu 1', 'Agu 2', 'Agu 3', 'Sep 1', 'Sep 2', 'Sep 3', 'Okt 1', 'Kini'], values: [25, 32, 38, 42, 52, 46, 61, 57, 74, 66, 70, 82] }
    };

    let reviewChart = null;
    function renderReviewChart(period = 8) {
        if (!chartCanvas || typeof Chart === 'undefined') return;
        const data = chartDatasets[period] || chartDatasets[8];
        if (reviewChart) reviewChart.destroy();

        reviewChart = new Chart(chartCanvas, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Review',
                    data: data.values,
                    backgroundColor: data.values.map((_, index) =>
                        index === data.values.length - 1 ? '#c9823e' : '#edcba9'
                    ),
                    borderRadius: 7,
                    borderSkipped: false,
                    barPercentage: 0.62,
                    categoryPercentage: 0.75
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: context => `${context.parsed.y} review` } }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#927c6c', maxRotation: 0, autoSkip: true } },
                    y: { beginAtZero: true, ticks: { precision: 0, color: '#927c6c' }, grid: { color: '#f1e9e2' } }
                }
            }
        });
    }

    renderReviewChart(Number(periodSelect?.value || 8));
    periodSelect?.addEventListener('change', event => renderReviewChart(Number(event.target.value)));

    // Mobile sidebar
    const sidebar = document.getElementById('adminSidebar');
    const toggle = document.getElementById('sidebarToggle');
    const overlay = document.getElementById('sidebarOverlay');

    function openSidebar() {
        sidebar?.classList.add('sidebar-open');
        overlay?.classList.add('overlay-active');
        document.body.classList.add('sidebar-locked');
    }
    function closeSidebar() {
        sidebar?.classList.remove('sidebar-open');
        overlay?.classList.remove('overlay-active');
        document.body.classList.remove('sidebar-locked');
    }
    toggle?.addEventListener('click', openSidebar);
    overlay?.addEventListener('click', closeSidebar);
    sidebar?.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
        if (window.innerWidth < 992) closeSidebar();
    }));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeSidebar();
    });

    // Global Notification Button
    document.getElementById('notificationButton')?.addEventListener('click', () => {
        const dot = document.querySelector('#notificationButton .notification-dot');
        openDynamicModal({
            title: 'Notifikasi Platform',
            subtitle: 'Ringkasan aktivitas yang perlu perhatian admin',
            bodyHtml: `
                <div class="d-flex flex-column gap-2">
                    <a href="/admin/laporan" class="text-decoration-none p-3 rounded-3 border d-flex justify-content-between align-items-center" style="border-color:#eee3d8 !important;background:#faf7f3;color:#2d1b10;">
                        <div>
                            <div class="fw-semibold small">5 Laporan Pengguna Baru</div>
                            <small class="text-muted">Menunggu pemeriksaan moderator</small>
                        </div>
                        <span class="badge bg-danger rounded-pill">5</span>
                    </a>
                    <a href="/admin/kelola" class="text-decoration-none p-3 rounded-3 border d-flex justify-content-between align-items-center" style="border-color:#eee3d8 !important;background:#faf7f3;color:#2d1b10;">
                        <div>
                            <div class="fw-semibold small">4 Cafe Menunggu Verifikasi</div>
                            <small class="text-muted">Anchor Cafe & Roastery, Pippo Coffe Roasters, dll.</small>
                        </div>
                        <span class="badge text-bg-warning rounded-pill">4</span>
                    </a>
                </div>
            `,
            footerHtml: `
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-sm text-white" id="markNotifReadBtn" style="background:#c9823e;">Tandai sudah dibaca</button>
            `,
            onMounted(modalEl, modalInstance) {
                modalEl.querySelector('#markNotifReadBtn')?.addEventListener('click', () => {
                    if (dot) dot.style.display = 'none';
                    modalInstance?.hide();
                    showAdminToast('Semua notifikasi ditandai sudah dibaca.');
                });
            },
        });
    });

    // Overview: "Lihat semua" links & "Tinjau laporan" buttons
    if (chartCanvas) {
        const viewAllLinks = document.querySelectorAll('.dashboard-card .view-all');
        if (viewAllLinks[0]) {
            viewAllLinks[0].setAttribute('href', '/admin/kelola');
        }
        if (viewAllLinks[1]) {
            viewAllLinks[1].addEventListener('click', (event) => {
                event.preventDefault();
                openDynamicModal({
                    title: 'Semua Aktivitas Platform',
                    subtitle: 'Log aktivitas terkini di Coffenfo',
                    bodyHtml: `
                        <div class="d-flex flex-column gap-2 small">
                            <div class="p-2 border-bottom"><strong>Review baru ditambahkan</strong><div class="text-muted">Pengguna memberikan review pada Grind Now Coffe Bar &middot; 5 menit lalu</div></div>
                            <div class="p-2 border-bottom"><strong>Cafe baru terdaftar</strong><div class="text-muted">Kopi Seberang mengajukan pendaftaran cafe &middot; 25 menit lalu</div></div>
                            <div class="p-2 border-bottom"><strong>Pengguna baru bergabung</strong><div class="text-muted">Pengguna baru mendaftar ke Coffenfo &middot; 1 jam lalu</div></div>
                            <div class="p-2"><strong>Laporan baru diterima</strong><div class="text-muted">Laporan review menunggu pemeriksaan admin &middot; 2 jam lalu</div></div>
                        </div>
                    `,
                    footerHtml: `<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button><a href="/admin/laporan" class="btn btn-sm text-white" style="background:#c9823e;">Buka Laporan</a>`,
                });
            });
        }
    }

    document.querySelectorAll('.btn-review-report').forEach(button => {
        button.addEventListener('click', () => {
            const title = button.dataset.reportTitle || 'Laporan';
            const id = button.dataset.reportId || '-';
            const card = button.closest('.report-item');
            const place = card?.querySelector('p')?.textContent?.trim() || '-';
            const type = card?.querySelector('.report-type')?.textContent?.trim() || 'Laporan';

            openDynamicModal({
                title: `Tinjau Laporan #${id}`,
                subtitle: `${type} · ${place}`,
                bodyHtml: `
                    <div class="p-3 rounded-3 mb-3" style="background:#faf7f3;border:1px solid #eee3d8;">
                        <div class="fw-bold small mb-1">${escapeHtml(title)}</div>
                        <small class="text-muted">Lokasi: ${escapeHtml(place)}</small>
                    </div>
                    <p class="small text-muted mb-0">Pilih tindakan cepat atau buka halaman Laporan Pengguna untuk pemeriksaan lengkap.</p>
                `,
                footerHtml: `
                    <a href="/admin/laporan" class="btn btn-sm btn-outline-secondary">Halaman Laporan</a>
                    <button type="button" class="btn btn-sm text-white" id="quickResolveReportBtn" style="background:#236c4b;">Tandai Ditinjau</button>
                `,
                onMounted(modalEl, modalInstance) {
                    modalEl.querySelector('#quickResolveReportBtn')?.addEventListener('click', () => {
                        button.textContent = 'Sudah ditinjau';
                        button.disabled = true;
                        button.classList.add('opacity-50');
                        modalInstance?.hide();
                        showAdminToast(`Laporan #${id} ditandai sudah ditinjau.`);
                    });
                },
            });
        });
    });

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(element => {
        if (window.bootstrap?.Tooltip) new bootstrap.Tooltip(element);
    });

    // =========================================
    // 2. KELOLA CAFE (/admin/kelola & /admin/review)
    // =========================================
    const cafeTableBody = document.getElementById('cafeTableBody');
    if (cafeTableBody) {
        const cafeSearch = document.getElementById('cafeSearch');
        const statusButtons = document.querySelectorAll('.cafe-status-filters .filter-pill');
        const areaOptions = document.querySelectorAll('.area-option');
        const selectedAreaEl = document.getElementById('selectedArea');
        const addCafeBtn = document.querySelector('.btn-add-cafe');
        const tableInfo = document.getElementById('cafeTableInfo');
        const paginationWrap = document.querySelector('.cafe-table-footer .pagination-buttons');

        let activeStatus = 'all';
        let activeArea = 'all';
        let currentPage = 1;
        const perPage = 8;

        function buildStatusHtml(status) {
            if (status === 'aktif') return '<span class="cafe-status status-active"><span></span> Aktif</span>';
            if (status === 'menunggu') return '<span class="cafe-status status-pending"><span></span> Menunggu verifikasi</span>';
            return '<span class="cafe-status status-inactive"><span></span> Nonaktif</span>';
        }

        function syncCafeStats() {
            const rows = Array.from(cafeTableBody.querySelectorAll('tr'));
            const total = rows.length;
            const aktif = rows.filter(r => r.dataset.status === 'aktif').length;
            const menunggu = rows.filter(r => r.dataset.status === 'menunggu').length;
            const nonaktif = rows.filter(r => r.dataset.status === 'nonaktif').length;

            // Update pill counts smoothly relative to visible rows if modified
            statusButtons.forEach(btn => {
                const st = btn.dataset.status;
                const span = btn.querySelector('span');
                if (!span) return;
                if (st === 'all') span.textContent = String(total);
                if (st === 'aktif') span.textContent = String(aktif);
                if (st === 'menunggu') span.textContent = String(menunggu);
                if (st === 'nonaktif') span.textContent = String(nonaktif);
            });
        }

        function filterAndPaginateCafes() {
            const keyword = (cafeSearch?.value || '').trim().toLowerCase();
            const rows = Array.from(cafeTableBody.querySelectorAll('tr'));

            const matching = rows.filter(row => {
                const matchStatus = activeStatus === 'all' || row.dataset.status === activeStatus;
                const matchArea = activeArea === 'all' || row.dataset.area === activeArea;
                const matchKeyword = !keyword || (row.dataset.search || '').includes(keyword);
                return matchStatus && matchArea && matchKeyword;
            });

            const totalMatching = matching.length;
            const totalPages = Math.max(1, Math.ceil(totalMatching / perPage));
            if (currentPage > totalPages) currentPage = totalPages;

            const start = (currentPage - 1) * perPage;
            const visibleSet = new Set(matching.slice(start, start + perPage));

            rows.forEach(row => {
                row.style.display = visibleSet.has(row) ? '' : 'none';
            });

            if (tableInfo) {
                if (totalMatching === 0) {
                    tableInfo.textContent = 'Menampilkan 0 entri';
                } else {
                    const end = Math.min(start + perPage, totalMatching);
                    tableInfo.textContent = `Menampilkan ${start + 1}-${end} dari ${totalMatching} entri`;
                }
            }

            if (paginationWrap) {
                let html = `<button class="page-btn" data-page="prev" ${currentPage <= 1 ? 'disabled' : ''}><i class="bi bi-chevron-left"></i></button>`;
                for (let p = 1; p <= totalPages; p++) {
                    html += `<button class="page-btn ${p === currentPage ? 'active' : ''}" data-page="${p}">${p}</button>`;
                }
                html += `<button class="page-btn" data-page="next" ${currentPage >= totalPages ? 'disabled' : ''}><i class="bi bi-chevron-right"></i></button>`;
                paginationWrap.innerHTML = html;
            }
        }

        cafeSearch?.addEventListener('input', () => {
            currentPage = 1;
            filterAndPaginateCafes();
        });

        statusButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                statusButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                activeStatus = btn.dataset.status || 'all';
                currentPage = 1;
                filterAndPaginateCafes();
            });
        });

        areaOptions.forEach(opt => {
            opt.addEventListener('click', event => {
                event.preventDefault();
                activeArea = opt.dataset.area || 'all';
                if (selectedAreaEl) {
                    selectedAreaEl.textContent = activeArea === 'all' ? 'Semua Area' : activeArea;
                }
                currentPage = 1;
                filterAndPaginateCafes();
            });
        });

        paginationWrap?.addEventListener('click', event => {
            const btn = event.target.closest('.page-btn');
            if (!btn || btn.disabled) return;
            const page = btn.dataset.page;
            if (page === 'prev') currentPage = Math.max(1, currentPage - 1);
            else if (page === 'next') currentPage += 1;
            else currentPage = Number(page) || 1;
            filterAndPaginateCafes();
        });

        // Add Cafe
        addCafeBtn?.addEventListener('click', () => {
            openDynamicModal({
                title: 'Tambah Cafe Baru',
                subtitle: 'Tambahkan data cafe mitra ke platform Coffenfo',
                bodyHtml: `
                    <form id="adminAddCafeForm" class="d-flex flex-column gap-3">
                        <div>
                            <label class="form-label small fw-semibold">Nama Cafe</label>
                            <input type="text" id="newCafeName" class="form-control form-control-sm" placeholder="Contoh: Kopi Seberang" required>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Pemilik</label>
                                <input type="text" id="newCafeOwner" class="form-control form-control-sm" placeholder="Nama pemilik" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Area</label>
                                <select id="newCafeArea" class="form-select form-select-sm">
                                    <option>Batam Kota</option>
                                    <option>Nagoya</option>
                                    <option>Sekupang</option>
                                    <option>Lubuk Baja</option>
                                    <option>Batu Aji</option>
                                </select>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Jumlah Menu</label>
                                <input type="number" id="newCafeMenu" class="form-control form-control-sm" min="0" value="12">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Status</label>
                                <select id="newCafeStatus" class="form-select form-select-sm">
                                    <option value="aktif">Aktif</option>
                                    <option value="menunggu">Menunggu verifikasi</option>
                                    <option value="nonaktif">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </form>
                `,
                footerHtml: `
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="adminAddCafeForm" class="btn btn-sm text-white" style="background:#c9823e;">Simpan Cafe</button>
                `,
                onMounted(modalEl, modalInstance) {
                    modalEl.querySelector('#adminAddCafeForm')?.addEventListener('submit', e => {
                        e.preventDefault();
                        const name = modalEl.querySelector('#newCafeName').value.trim();
                        const owner = modalEl.querySelector('#newCafeOwner').value.trim();
                        const area = modalEl.querySelector('#newCafeArea').value;
                        const menu = Number(modalEl.querySelector('#newCafeMenu').value) || 0;
                        const status = modalEl.querySelector('#newCafeStatus').value;
                        if (!name || !owner) return;

                        const tr = document.createElement('tr');
                        tr.dataset.status = status;
                        tr.dataset.area = area;
                        tr.dataset.search = `${name} ${owner}`.toLowerCase();
                        tr.innerHTML = `
                            <td class="text-center"><input type="checkbox" class="cafe-checkbox"></td>
                            <td>
                                <div class="cafe-name-cell">
                                    <div class="cafe-logo" style="background:#38251d"><i class="bi bi-shop"></i></div>
                                    <div><strong>${escapeHtml(name)}</strong><small>${escapeHtml(area)}, Batam</small></div>
                                </div>
                            </td>
                            <td>${escapeHtml(owner)}</td>
                            <td>${escapeHtml(area)}</td>
                            <td class="cafe-rating"><i class="bi bi-star"></i> Belum ada</td>
                            <td>${menu}</td>
                            <td>${buildStatusHtml(status)}</td>
                            <td>
                                <div class="cafe-actions">
                                    <button class="cafe-action edit" title="Edit Cafe"><i class="bi bi-pencil"></i></button>
                                    <button class="cafe-action view" title="Lihat Cafe"><i class="bi bi-eye"></i></button>
                                    <button class="cafe-action delete" title="Hapus Cafe"><i class="bi bi-trash"></i></button>
                                </div>
                            </td>
                        `;
                        cafeTableBody.prepend(tr);
                        syncCafeStats();
                        filterAndPaginateCafes();
                        modalInstance?.hide();
                        showAdminToast(`Cafe "${name}" berhasil ditambahkan.`);
                    });
                },
            });
        });

        // Row Actions (Edit, View, Delete)
        cafeTableBody.addEventListener('click', event => {
            const btn = event.target.closest('.cafe-action');
            if (!btn) return;
            const row = btn.closest('tr');
            if (!row) return;

            const nameEl = row.querySelector('.cafe-name-cell strong');
            const subAreaEl = row.querySelector('.cafe-name-cell small');
            const ownerCell = row.children[2];
            const areaCell = row.children[3];
            const ratingCell = row.children[4];
            const menuCell = row.children[5];
            const statusCell = row.children[6];

            const currentName = nameEl?.textContent?.trim() || '';
            const currentOwner = ownerCell?.textContent?.trim() || '';
            const currentArea = areaCell?.textContent?.trim() || 'Batam Kota';
            const currentMenu = Number(menuCell?.textContent?.trim()) || 0;
            const currentStatus = row.dataset.status || 'aktif';
            const currentRating = ratingCell?.textContent?.trim() || '-';

            if (btn.classList.contains('view')) {
                openDynamicModal({
                    title: currentName,
                    subtitle: `${currentArea}, Batam`,
                    bodyHtml: `
                        <div class="d-flex flex-column gap-2 small">
                            <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Pemilik</span><strong>${escapeHtml(currentOwner)}</strong></div>
                            <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Area</span><strong>${escapeHtml(currentArea)}</strong></div>
                            <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Rating</span><strong>${escapeHtml(currentRating)}</strong></div>
                            <div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Total Menu</span><strong>${currentMenu} item</strong></div>
                            <div class="d-flex justify-content-between py-1 align-items-center"><span class="text-muted">Status</span>${buildStatusHtml(currentStatus)}</div>
                        </div>
                    `,
                    footerHtml: `
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                        ${currentStatus !== 'aktif' ? '<button type="button" class="btn btn-sm text-white" id="verifyCafeBtn" style="background:#236c4b;">Aktifkan Cafe</button>' : ''}
                    `,
                    onMounted(modalEl, modalInstance) {
                        modalEl.querySelector('#verifyCafeBtn')?.addEventListener('click', () => {
                            row.dataset.status = 'aktif';
                            if (statusCell) statusCell.innerHTML = buildStatusHtml('aktif');
                            syncCafeStats();
                            filterAndPaginateCafes();
                            modalInstance?.hide();
                            showAdminToast(`Cafe "${currentName}" sekarang aktif.`);
                        });
                    },
                });
            } else if (btn.classList.contains('edit')) {
                openDynamicModal({
                    title: `Edit Cafe`,
                    subtitle: currentName,
                    bodyHtml: `
                        <form id="adminEditCafeForm" class="d-flex flex-column gap-3">
                            <div>
                                <label class="form-label small fw-semibold">Nama Cafe</label>
                                <input type="text" id="editCafeName" class="form-control form-control-sm" value="${escapeHtml(currentName)}" required>
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Pemilik</label>
                                    <input type="text" id="editCafeOwner" class="form-control form-control-sm" value="${escapeHtml(currentOwner)}" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Area</label>
                                    <select id="editCafeArea" class="form-select form-select-sm">
                                        ${['Batam Kota', 'Nagoya', 'Sekupang', 'Lubuk Baja', 'Batu Aji'].map(a => `<option ${a === currentArea ? 'selected' : ''}>${a}</option>`).join('')}
                                    </select>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Jumlah Menu</label>
                                    <input type="number" id="editCafeMenu" class="form-control form-control-sm" min="0" value="${currentMenu}">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Status</label>
                                    <select id="editCafeStatus" class="form-select form-select-sm">
                                        <option value="aktif" ${currentStatus === 'aktif' ? 'selected' : ''}>Aktif</option>
                                        <option value="menunggu" ${currentStatus === 'menunggu' ? 'selected' : ''}>Menunggu verifikasi</option>
                                        <option value="nonaktif" ${currentStatus === 'nonaktif' ? 'selected' : ''}>Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                        </form>
                    `,
                    footerHtml: `
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" form="adminEditCafeForm" class="btn btn-sm text-white" style="background:#c9823e;">Simpan Perubahan</button>
                    `,
                    onMounted(modalEl, modalInstance) {
                        modalEl.querySelector('#adminEditCafeForm')?.addEventListener('submit', e => {
                            e.preventDefault();
                            const newName = modalEl.querySelector('#editCafeName').value.trim();
                            const newOwner = modalEl.querySelector('#editCafeOwner').value.trim();
                            const newArea = modalEl.querySelector('#editCafeArea').value;
                            const newMenu = Number(modalEl.querySelector('#editCafeMenu').value) || 0;
                            const newStatus = modalEl.querySelector('#editCafeStatus').value;
                            if (!newName || !newOwner) return;

                            if (nameEl) nameEl.textContent = newName;
                            if (subAreaEl) subAreaEl.textContent = `${newArea}, Batam`;
                            if (ownerCell) ownerCell.textContent = newOwner;
                            if (areaCell) areaCell.textContent = newArea;
                            if (menuCell) menuCell.textContent = String(newMenu);
                            if (statusCell) statusCell.innerHTML = buildStatusHtml(newStatus);
                            row.dataset.status = newStatus;
                            row.dataset.area = newArea;
                            row.dataset.search = `${newName} ${newOwner}`.toLowerCase();

                            syncCafeStats();
                            filterAndPaginateCafes();
                            modalInstance?.hide();
                            showAdminToast(`Data cafe "${newName}" berhasil diperbarui.`);
                        });
                    },
                });
            } else if (btn.classList.contains('delete')) {
                openDynamicModal({
                    title: 'Hapus Cafe?',
                    subtitle: currentName,
                    bodyHtml: `<p class="small mb-0">Apakah Anda yakin ingin menghapus <strong>${escapeHtml(currentName)}</strong> dari daftar cafe?</p>`,
                    footerHtml: `
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-sm btn-danger" id="confirmDeleteCafeBtn">Hapus Cafe</button>
                    `,
                    onMounted(modalEl, modalInstance) {
                        modalEl.querySelector('#confirmDeleteCafeBtn')?.addEventListener('click', () => {
                            row.remove();
                            syncCafeStats();
                            filterAndPaginateCafes();
                            modalInstance?.hide();
                            showAdminToast(`Cafe "${currentName}" telah dihapus.`, 'danger');
                        });
                    },
                });
            }
        });

        filterAndPaginateCafes();
    }

    // =========================================
    // 3. KELOLA BEANS & ROASTING (/admin/kelolabeans)
    // =========================================
    const beansGrid = document.getElementById('beansGrid');
    if (beansGrid) {
        const beansSearch = document.getElementById('beansSearch');
        const originFilter = document.getElementById('originFilter');
        const processFilter = document.getElementById('processFilter');
        const addBeansBtn = document.querySelector('.btn-add-beans');
        const beansTabBadge = document.querySelector('#tab-beans span');

        function filterBeansCards() {
            const keyword = (beansSearch?.value || '').trim().toLowerCase();
            const origin = (originFilter?.value || 'all').toLowerCase();
            const process = processFilter?.value || 'all';

            beansGrid.querySelectorAll('.bean-item').forEach(card => {
                const name = (card.dataset.name || '').toLowerCase();
                const cardOrigin = (card.dataset.origin || '').toLowerCase();
                const cardProcess = card.dataset.process || '';

                const matchKeyword = !keyword || name.includes(keyword) || cardOrigin.includes(keyword);
                const matchOrigin = origin === 'all' || cardOrigin.includes(origin);
                const matchProcess = process === 'all' || cardProcess === process;

                card.style.display = (matchKeyword && matchOrigin && matchProcess) ? '' : 'none';
            });
        }

        function syncBeansTabCount() {
            if (beansTabBadge) {
                beansTabBadge.textContent = String(beansGrid.querySelectorAll('.bean-item').length);
            }
        }

        function roastLevelNumber(label) {
            return ({ Light: 1, Medium: 2, 'Medium Dark': 3, Dark: 4 })[label] || 2;
        }

        function buildRoastMeterHtml(level) {
            let html = '';
            for (let i = 1; i <= 4; i++) {
                html += `<span class="${i <= level ? 'filled' : ''}"></span>`;
            }
            return html;
        }

        beansSearch?.addEventListener('input', filterBeansCards);
        originFilter?.addEventListener('change', filterBeansCards);
        processFilter?.addEventListener('change', filterBeansCards);

        // Add Beans
        addBeansBtn?.addEventListener('click', () => {
            openDynamicModal({
                title: 'Tambah Beans Baru',
                subtitle: 'Tambahkan data biji kopi ke daftar spesialisasi',
                bodyHtml: `
                    <form id="adminAddBeanForm" class="d-flex flex-column gap-3">
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Nama Beans</label>
                                <input type="text" id="adminNewBeanName" class="form-control form-control-sm" placeholder="Contoh: Kerinci Honey" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Asal</label>
                                <input type="text" id="adminNewBeanOrigin" class="form-control form-control-sm" placeholder="Contoh: Kerinci, Jambi" required>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Varietas</label>
                                <select id="adminNewBeanVariety" class="form-select form-select-sm">
                                    <option>Arabica</option>
                                    <option>Robusta</option>
                                    <option>Liberica</option>
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Proses</label>
                                <select id="adminNewBeanProcess" class="form-select form-select-sm">
                                    <option>Natural</option>
                                    <option>Washed</option>
                                    <option>Honey</option>
                                </select>
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Roasting</label>
                                <select id="adminNewBeanRoast" class="form-select form-select-sm">
                                    <option>Light</option>
                                    <option selected>Medium</option>
                                    <option>Medium Dark</option>
                                    <option>Dark</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">Tag Cita Rasa (pisahkan dengan koma)</label>
                            <input type="text" id="adminNewBeanTags" class="form-control form-control-sm" placeholder="Fruity, Sweet, Floral">
                        </div>
                    </form>
                `,
                footerHtml: `
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="adminAddBeanForm" class="btn btn-sm text-white" style="background:#c9823e;">Tambah Beans</button>
                `,
                onMounted(modalEl, modalInstance) {
                    modalEl.querySelector('#adminAddBeanForm')?.addEventListener('submit', e => {
                        e.preventDefault();
                        const name = modalEl.querySelector('#adminNewBeanName').value.trim();
                        const origin = modalEl.querySelector('#adminNewBeanOrigin').value.trim();
                        const variety = modalEl.querySelector('#adminNewBeanVariety').value;
                        const process = modalEl.querySelector('#adminNewBeanProcess').value;
                        const roast = modalEl.querySelector('#adminNewBeanRoast').value;
                        const tagsRaw = modalEl.querySelector('#adminNewBeanTags').value;
                        const tags = tagsRaw.split(',').map(t => t.trim()).filter(Boolean);
                        const level = roastLevelNumber(roast);

                        if (!name || !origin) return;

                        const col = document.createElement('div');
                        col.className = 'col-12 col-md-6 col-xl-4 bean-item';
                        col.dataset.name = name.toLowerCase();
                        col.dataset.origin = origin;
                        col.dataset.process = process;
                        col.innerHTML = `
                            <div class="bean-card h-100">
                                <div class="bean-card-top">
                                    <div class="bean-icon"><i class="bi bi-egg"></i></div>
                                    <span class="bean-status"><span></span> Aktif</span>
                                </div>
                                <h5 class="bean-name">${escapeHtml(name)}</h5>
                                <p class="bean-origin">${escapeHtml(origin)} · ${escapeHtml(variety)}</p>
                                <div class="bean-details">
                                    <div><small>Proses</small><strong>${escapeHtml(process)}</strong></div>
                                    <div><small>Dipakai</small><strong>0 cafe</strong></div>
                                </div>
                                <div class="roast-section">
                                    <div class="roast-heading"><small>Tingkat roasting</small><span>${escapeHtml(roast)}</span></div>
                                    <div class="roast-meter">${buildRoastMeterHtml(level)}</div>
                                </div>
                                <div class="bean-tags">${tags.map(t => `<span>${escapeHtml(t)}</span>`).join('')}</div>
                                <div class="bean-card-actions">
                                    <button class="btn bean-edit-btn" type="button"><i class="bi bi-pencil me-1"></i> Edit</button>
                                    <button class="btn bean-delete-btn" type="button" title="Hapus Beans"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        `;
                        beansGrid.prepend(col);
                        syncBeansTabCount();
                        filterBeansCards();
                        modalInstance?.hide();
                        showAdminToast(`Beans "${name}" berhasil ditambahkan.`);
                    });
                },
            });
        });

        // Edit & Delete Beans cards
        beansGrid.addEventListener('click', event => {
            const editBtn = event.target.closest('.bean-edit-btn');
            const deleteBtn = event.target.closest('.bean-delete-btn');
            const cardCol = event.target.closest('.bean-item');
            if (!cardCol) return;

            const nameEl = cardCol.querySelector('.bean-name');
            const originEl = cardCol.querySelector('.bean-origin');
            const processEl = cardCol.querySelector('.bean-details div:first-child strong');
            const roastEl = cardCol.querySelector('.roast-heading span');
            const meterEl = cardCol.querySelector('.roast-meter');
            const tagsEl = cardCol.querySelector('.bean-tags');

            const currentName = nameEl?.textContent?.trim() || '';
            const originParts = (originEl?.textContent || '').split('·').map(s => s.trim());
            const currentOrigin = originParts[0] || '';
            const currentVariety = originParts[1] || 'Arabica';
            const currentProcess = processEl?.textContent?.trim() || 'Natural';
            const currentRoast = roastEl?.textContent?.trim() || 'Medium';
            const currentTags = Array.from(tagsEl?.querySelectorAll('span') || []).map(s => s.textContent.trim()).join(', ');

            if (editBtn) {
                openDynamicModal({
                    title: 'Edit Data Beans',
                    subtitle: currentName,
                    bodyHtml: `
                        <form id="adminEditBeanForm" class="d-flex flex-column gap-3">
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Nama Beans</label>
                                    <input type="text" id="adminEditBeanName" class="form-control form-control-sm" value="${escapeHtml(currentName)}" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Asal</label>
                                    <input type="text" id="adminEditBeanOrigin" class="form-control form-control-sm" value="${escapeHtml(currentOrigin)}" required>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Varietas</label>
                                    <select id="adminEditBeanVariety" class="form-select form-select-sm">
                                        ${['Arabica', 'Robusta', 'Liberica'].map(v => `<option ${v === currentVariety ? 'selected' : ''}>${v}</option>`).join('')}
                                    </select>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Proses</label>
                                    <select id="adminEditBeanProcess" class="form-select form-select-sm">
                                        ${['Natural', 'Washed', 'Honey'].map(p => `<option ${p === currentProcess ? 'selected' : ''}>${p}</option>`).join('')}
                                    </select>
                                </div>
                                <div class="col-4">
                                    <label class="form-label small fw-semibold">Roasting</label>
                                    <select id="adminEditBeanRoast" class="form-select form-select-sm">
                                        ${['Light', 'Medium', 'Medium Dark', 'Dark'].map(r => `<option ${r === currentRoast ? 'selected' : ''}>${r}</option>`).join('')}
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="form-label small fw-semibold">Tag Cita Rasa (pisahkan dengan koma)</label>
                                <input type="text" id="adminEditBeanTags" class="form-control form-control-sm" value="${escapeHtml(currentTags)}">
                            </div>
                        </form>
                    `,
                    footerHtml: `
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" form="adminEditBeanForm" class="btn btn-sm text-white" style="background:#c9823e;">Simpan Perubahan</button>
                    `,
                    onMounted(modalEl, modalInstance) {
                        modalEl.querySelector('#adminEditBeanForm')?.addEventListener('submit', e => {
                            e.preventDefault();
                            const newName = modalEl.querySelector('#adminEditBeanName').value.trim();
                            const newOrigin = modalEl.querySelector('#adminEditBeanOrigin').value.trim();
                            const newVariety = modalEl.querySelector('#adminEditBeanVariety').value;
                            const newProcess = modalEl.querySelector('#adminEditBeanProcess').value;
                            const newRoast = modalEl.querySelector('#adminEditBeanRoast').value;
                            const newTags = modalEl.querySelector('#adminEditBeanTags').value.split(',').map(t => t.trim()).filter(Boolean);

                            if (!newName || !newOrigin) return;
                            if (nameEl) nameEl.textContent = newName;
                            if (originEl) originEl.textContent = `${newOrigin} · ${newVariety}`;
                            if (processEl) processEl.textContent = newProcess;
                            if (roastEl) roastEl.textContent = newRoast;
                            if (meterEl) meterEl.innerHTML = buildRoastMeterHtml(roastLevelNumber(newRoast));
                            if (tagsEl) tagsEl.innerHTML = newTags.map(t => `<span>${escapeHtml(t)}</span>`).join('');

                            cardCol.dataset.name = newName.toLowerCase();
                            cardCol.dataset.origin = newOrigin;
                            cardCol.dataset.process = newProcess;

                            filterBeansCards();
                            modalInstance?.hide();
                            showAdminToast(`Beans "${newName}" berhasil diperbarui.`);
                        });
                    },
                });
            } else if (deleteBtn) {
                openDynamicModal({
                    title: 'Hapus Beans?',
                    subtitle: currentName,
                    bodyHtml: `<p class="small mb-0">Hapus <strong>${escapeHtml(currentName)}</strong> dari daftar master beans?</p>`,
                    footerHtml: `
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-sm btn-danger" id="confirmDeleteBeanBtn">Hapus</button>
                    `,
                    onMounted(modalEl, modalInstance) {
                        modalEl.querySelector('#confirmDeleteBeanBtn')?.addEventListener('click', () => {
                            cardCol.remove();
                            syncBeansTabCount();
                            modalInstance?.hide();
                            showAdminToast(`Beans "${currentName}" dihapus.`, 'danger');
                        });
                    },
                });
            }
        });

        // Roasting & Process Tab Edit buttons
        document.getElementById('roasting-content')?.addEventListener('click', event => {
            const btn = event.target.closest('.bean-edit-btn');
            if (!btn) return;
            const card = btn.closest('.roast-type-card');
            if (!card) return;

            const nameEl = card.querySelector('.bean-name');
            const descEl = card.querySelector('.bean-origin');
            const colorEl = card.querySelector('.roast-color');
            const curName = nameEl?.textContent?.trim() || '';
            const curDesc = descEl?.textContent?.trim() || '';

            openDynamicModal({
                title: 'Edit Tingkat Roasting',
                subtitle: curName,
                bodyHtml: `
                    <form id="editRoastForm" class="d-flex flex-column gap-3">
                        <div>
                            <label class="form-label small fw-semibold">Nama Tingkat Roasting</label>
                            <input type="text" id="editRoastName" class="form-control form-control-sm" value="${escapeHtml(curName)}" required>
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">Deskripsi</label>
                            <textarea id="editRoastDesc" rows="3" class="form-control form-control-sm" required>${escapeHtml(curDesc)}</textarea>
                        </div>
                    </form>
                `,
                footerHtml: `
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="editRoastForm" class="btn btn-sm text-white" style="background:#c9823e;">Simpan</button>
                `,
                onMounted(modalEl, modalInstance) {
                    modalEl.querySelector('#editRoastForm')?.addEventListener('submit', e => {
                        e.preventDefault();
                        const newName = modalEl.querySelector('#editRoastName').value.trim();
                        const newDesc = modalEl.querySelector('#editRoastDesc').value.trim();
                        if (nameEl && newName) nameEl.textContent = newName;
                        if (descEl && newDesc) descEl.textContent = newDesc;
                        if (colorEl) colorEl.style.opacity = '0.98';
                        modalInstance?.hide();
                        showAdminToast(`Tingkat roasting "${newName}" diperbarui.`);
                    });
                },
            });
        });

        document.getElementById('process-content')?.addEventListener('click', event => {
            const btn = event.target.closest('.bean-edit-btn');
            if (!btn) return;
            const card = btn.closest('.process-card');
            if (!card) return;

            const nameEl = card.querySelector('.bean-name');
            const descEl = card.querySelector('.bean-origin');
            const statusEl = card.querySelector('.bean-status');
            const curName = nameEl?.textContent?.trim() || '';
            const curDesc = descEl?.textContent?.trim() || '';

            openDynamicModal({
                title: 'Edit Metode Proses',
                subtitle: curName,
                bodyHtml: `
                    <form id="editProcessForm" class="d-flex flex-column gap-3">
                        <div>
                            <label class="form-label small fw-semibold">Nama Proses</label>
                            <input type="text" id="editProcessName" class="form-control form-control-sm" value="${escapeHtml(curName)}" required>
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">Deskripsi</label>
                            <input type="text" id="editProcessDesc" class="form-control form-control-sm" value="${escapeHtml(curDesc)}" required>
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">Status</label>
                            <select id="editProcessStatus" class="form-select form-select-sm">
                                <option value="aktif" selected>Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </form>
                `,
                footerHtml: `
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" form="editProcessForm" class="btn btn-sm text-white" style="background:#c9823e;">Simpan</button>
                `,
                onMounted(modalEl, modalInstance) {
                    modalEl.querySelector('#editProcessForm')?.addEventListener('submit', e => {
                        e.preventDefault();
                        const newName = modalEl.querySelector('#editProcessName').value.trim();
                        const newDesc = modalEl.querySelector('#editProcessDesc').value.trim();
                        const newStatus = modalEl.querySelector('#editProcessStatus').value;
                        if (nameEl && newName) nameEl.textContent = newName;
                        if (descEl && newDesc) descEl.textContent = newDesc;
                        if (statusEl) {
                            statusEl.innerHTML = newStatus === 'aktif' ? '<span></span> Aktif' : '<span></span> Nonaktif';
                            statusEl.style.background = newStatus === 'aktif' ? '#e3f4e9' : '#eee8e2';
                            statusEl.style.color = newStatus === 'aktif' ? '#187b47' : '#75675c';
                        }
                        modalInstance?.hide();
                        showAdminToast(`Metode proses "${newName}" diperbarui.`);
                    });
                },
            });
        });
    }

    // =========================================
    // 4. LAPORAN PENGGUNA (/admin/laporan)
    // =========================================
    const reportTableBody = document.getElementById('reportTableBody');
    if (reportTableBody) {
        const reportSearch = document.getElementById('reportSearch');
        const reportFilters = document.querySelectorAll('.report-status-filters .report-filter');
        const reportTypeFilter = document.getElementById('reportTypeFilter');
        const reportTableInfo = document.getElementById('reportTableInfo');
        const reportPagination = document.querySelector('.report-pagination');

        let activeReportStatus = 'all';
        let activeReportPage = 1;
        const perPage = 7;
        let selectedRow = reportTableBody.querySelector('.report-row');

        function buildReportStatusBadge(status) {
            if (status === 'new') return '<span class="report-status new"><span></span> Baru</span>';
            if (status === 'review') return '<span class="report-status review"><span></span> Ditinjau</span>';
            return '<span class="report-status done"><span></span> Selesai</span>';
        }

        function syncReportCounts() {
            const rows = Array.from(reportTableBody.querySelectorAll('.report-row'));
            const total = rows.length;
            const cntNew = rows.filter(r => r.dataset.status === 'new').length;
            const cntReview = rows.filter(r => r.dataset.status === 'review').length;
            const cntDone = rows.filter(r => r.dataset.status === 'done').length;

            reportFilters.forEach(btn => {
                const st = btn.dataset.status;
                const span = btn.querySelector('span');
                if (!span) return;
                if (st === 'all') span.textContent = String(total);
                if (st === 'new') span.textContent = String(cntNew);
                if (st === 'review') span.textContent = String(cntReview);
                if (st === 'done') span.textContent = String(cntDone);
            });
        }

        function selectReportRow(row) {
            if (!row) return;
            selectedRow = row;
            reportTableBody.querySelectorAll('.report-row').forEach(r => {
                r.style.background = r === row ? '#fdf6ee' : '';
            });

            const id = row.dataset.id || '-';
            const type = row.dataset.type || '-';
            const status = row.dataset.status || 'new';
            const user = row.querySelector('.report-user-name')?.textContent?.trim() || '-';
            const cafe = row.querySelector('.report-cafe')?.textContent?.trim() || '-';
            const reporter = row.dataset.reporter || '-';
            const time = row.dataset.time || '-';
            const review = row.dataset.review || '-';
            const note = row.dataset.note || '-';
            const initials = user.split(/\s+/).map(p => p[0]).join('').slice(0, 2).toUpperCase() || 'US';

            const statusEl = document.getElementById('detailStatus');
            if (statusEl) {
                statusEl.className = `report-status ${status}`;
                statusEl.innerHTML = status === 'new' ? '<span></span> Baru' : status === 'review' ? '<span></span> Ditinjau' : '<span></span> Selesai';
            }

            const setText = (elId, txt) => {
                const el = document.getElementById(elId);
                if (el) el.textContent = txt;
            };
            setText('detailId', `#${id}`);
            setText('detailMeta', `Dilaporkan oleh ${reporter} · ${time}`);
            setText('detailAvatar', initials);
            setText('detailUser', user);
            setText('detailCafe', cafe);
            setText('detailReview', review);
            setText('detailNote', note);

            const detailType = document.getElementById('detailType');
            if (detailType) detailType.innerHTML = `<span></span> ${escapeHtml(type)}`;
        }

        function filterReports() {
            const keyword = (reportSearch?.value || '').trim().toLowerCase();
            const type = reportTypeFilter?.value || 'all';
            const rows = Array.from(reportTableBody.querySelectorAll('.report-row'));

            const matching = rows.filter(row => {
                const st = row.dataset.status || '';
                const tp = row.dataset.type || '';
                const id = (row.dataset.id || '').toLowerCase();
                const user = (row.dataset.user || '').toLowerCase();
                const cafe = (row.dataset.cafe || '').toLowerCase();
                const reporter = (row.dataset.reporter || '').toLowerCase();

                const matchStatus = activeReportStatus === 'all' || st === activeReportStatus;
                const matchType = type === 'all' || tp === type;
                const matchKeyword = !keyword || id.includes(keyword) || user.includes(keyword) || cafe.includes(keyword) || reporter.includes(keyword);
                return matchStatus && matchType && matchKeyword;
            });

            const totalMatching = matching.length;
            const totalPages = Math.max(1, Math.ceil(totalMatching / perPage));
            if (activeReportPage > totalPages) activeReportPage = totalPages;

            const start = (activeReportPage - 1) * perPage;
            const visibleSet = new Set(matching.slice(start, start + perPage));

            rows.forEach(row => {
                row.style.display = visibleSet.has(row) ? '' : 'none';
            });

            if (reportTableInfo) {
                if (totalMatching === 0) {
                    reportTableInfo.textContent = 'Menampilkan 0 laporan';
                } else {
                    const end = Math.min(start + perPage, totalMatching);
                    reportTableInfo.textContent = `Menampilkan ${start + 1}-${end} dari ${totalMatching}`;
                }
            }

            if (reportPagination) {
                let html = `<button class="report-page-btn" data-page="prev" ${activeReportPage <= 1 ? 'disabled' : ''}><i class="bi bi-chevron-left"></i></button>`;
                for (let p = 1; p <= totalPages; p++) {
                    html += `<button class="report-page-btn ${p === activeReportPage ? 'active' : ''}" data-page="${p}">${p}</button>`;
                }
                html += `<button class="report-page-btn" data-page="next" ${activeReportPage >= totalPages ? 'disabled' : ''}><i class="bi bi-chevron-right"></i></button>`;
                reportPagination.innerHTML = html;
            }
        }

        reportSearch?.addEventListener('input', () => {
            activeReportPage = 1;
            filterReports();
        });

        reportFilters.forEach(btn => {
            btn.addEventListener('click', () => {
                reportFilters.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                activeReportStatus = btn.dataset.status || 'all';
                activeReportPage = 1;
                filterReports();
            });
        });

        reportTypeFilter?.addEventListener('change', () => {
            activeReportPage = 1;
            filterReports();
        });

        reportPagination?.addEventListener('click', event => {
            const btn = event.target.closest('.report-page-btn');
            if (!btn || btn.disabled) return;
            const page = btn.dataset.page;
            if (page === 'prev') activeReportPage = Math.max(1, activeReportPage - 1);
            else if (page === 'next') activeReportPage += 1;
            else activeReportPage = Number(page) || 1;
            filterReports();
        });

        reportTableBody.addEventListener('click', event => {
            const row = event.target.closest('.report-row');
            if (row) selectReportRow(row);
        });

        function updateSelectedReportStatus(newStatus, noteText, toastMsg, tone = 'success') {
            if (!selectedRow) return;
            selectedRow.dataset.status = newStatus;
            if (noteText) selectedRow.dataset.note = noteText;
            const statusTd = selectedRow.children[4];
            if (statusTd) statusTd.innerHTML = buildReportStatusBadge(newStatus);
            selectReportRow(selectedRow);
            syncReportCounts();
            filterReports();
            showAdminToast(toastMsg, tone);
        }

        document.getElementById('deleteReviewButton')?.addEventListener('click', () => {
            if (!selectedRow) return;
            const id = selectedRow.dataset.id || '';
            openDynamicModal({
                title: `Hapus Review (${id})?`,
                subtitle: 'Review yang dihapus tidak akan tampil di katalog publik',
                bodyHtml: `<p class="small mb-0">Konfirmasi penghapusan review dari <strong>${escapeHtml(selectedRow.querySelector('.report-user-name')?.textContent || '')}</strong>.</p>`,
                footerHtml: `
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-sm btn-danger" id="confirmRemoveReportedReviewBtn">Hapus Review</button>
                `,
                onMounted(modalEl, modalInstance) {
                    modalEl.querySelector('#confirmRemoveReportedReviewBtn')?.addEventListener('click', () => {
                        selectedRow.dataset.review = '[Review telah dihapus oleh admin karena melanggar pedoman]';
                        updateSelectedReportStatus('done', 'Review telah dihapus dan laporan diselesaikan.', `Review pada laporan #${id} dihapus.`, 'danger');
                        modalInstance?.hide();
                    });
                },
            });
        });

        document.getElementById('hideReviewButton')?.addEventListener('click', () => {
            if (!selectedRow) return;
            const id = selectedRow.dataset.id || '';
            updateSelectedReportStatus('review', 'Review disembunyikan sementara untuk peninjauan lanjutan.', `Review pada laporan #${id} disembunyikan sementara.`, 'warning');
        });

        document.getElementById('dismissReportButton')?.addEventListener('click', () => {
            if (!selectedRow) return;
            const id = selectedRow.dataset.id || '';
            updateSelectedReportStatus('done', 'Laporan ditolak oleh moderator (review tetap ditampilkan).', `Laporan #${id} ditolak dan ditandai selesai.`);
        });

        if (selectedRow) selectReportRow(selectedRow);
        filterReports();
    }

    // =========================================
    // 5. SETTINGS PAGE (/admin/pengaturan)
    // =========================================
    const settingsNavItems = document.querySelectorAll('.settings-nav-item');
    const saveSettingsButton = document.getElementById('saveSettingsButton');
    const adminName = document.getElementById('adminName');
    const adminEmail = document.getElementById('adminEmail');
    const profileDisplayName = document.getElementById('profileDisplayName');
    const profileDisplayEmail = document.getElementById('profileDisplayEmail');
    const adminPhoto = document.getElementById('adminPhoto');
    const settingsAvatar = document.getElementById('settingsAvatar');

    // Restore saved settings if present
    if (saveSettingsButton) {
        try {
            const savedRaw = localStorage.getItem('coffenfoAdminSettings');
            if (savedRaw) {
                const saved = JSON.parse(savedRaw);
                const setVal = (id, val) => {
                    const el = document.getElementById(id);
                    if (el && val !== undefined && val !== null) el.value = val;
                };
                const setCheck = (id, val) => {
                    const el = document.getElementById(id);
                    if (el && typeof val === 'boolean') el.checked = val;
                };
                setVal('adminName', saved.adminName);
                setVal('adminEmail', saved.adminEmail);
                setVal('adminRole', saved.adminRole);
                setVal('adminWhatsapp', saved.adminWhatsapp);
                setVal('platformName', saved.platformName);
                setVal('defaultCity', saved.defaultCity);
                setVal('platformLanguage', saved.language);
                setVal('platformTimezone', saved.timezone);
                if (saved.moderation) {
                    setCheck('approvalToggle', saved.moderation.approval);
                    setCheck('profanityToggle', saved.moderation.profanity);
                    setCheck('spamToggle', saved.moderation.spam);
                    setCheck('autoHideToggle', saved.moderation.autoHide);
                }
                if (saved.notifications) {
                    setCheck('reportNotifToggle', saved.notifications.reports);
                    setCheck('reviewNotifToggle', saved.notifications.reviews);
                    setCheck('cafeNotifToggle', saved.notifications.cafes);
                    setCheck('weeklyNotifToggle', saved.notifications.weekly);
                }
                if (profileDisplayName && saved.adminName) profileDisplayName.textContent = saved.adminName;
                if (profileDisplayEmail && saved.adminEmail) profileDisplayEmail.textContent = saved.adminEmail;
            }
        } catch {
            // Ignore malformed localStorage
        }
    }

    settingsNavItems.forEach(item => {
        item.addEventListener('click', () => {
            const targetId = item.dataset.settingsTab;
            const targetSection = document.getElementById('settings-' + targetId);

            settingsNavItems.forEach(nav => nav.classList.remove('active'));
            item.classList.add('active');

            if (targetSection) {
                targetSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    if (adminName && profileDisplayName) {
        adminName.addEventListener('input', () => {
            profileDisplayName.textContent = adminName.value || 'Admin Coffenfo';
        });
    }

    if (adminEmail && profileDisplayEmail) {
        adminEmail.addEventListener('input', () => {
            profileDisplayEmail.textContent = adminEmail.value || 'admin@coffenfo.id';
        });
    }

    if (adminPhoto && settingsAvatar) {
        adminPhoto.addEventListener('change', event => {
            const file = event.target.files?.[0];
            if (!file) return;
            if (!file.type.startsWith('image/')) {
                showAdminToast('Silakan pilih file gambar.', 'warning');
                adminPhoto.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = e => {
                settingsAvatar.innerHTML = '';
                const img = document.createElement('img');
                img.src = e.target.result;
                settingsAvatar.appendChild(img);
            };
            reader.readAsDataURL(file);
        });
    }

    if (saveSettingsButton) {
        saveSettingsButton.addEventListener('click', () => {
            const settings = {
                adminName: document.getElementById('adminName')?.value,
                adminEmail: document.getElementById('adminEmail')?.value,
                adminRole: document.getElementById('adminRole')?.value,
                adminWhatsapp: document.getElementById('adminWhatsapp')?.value,
                platformName: document.getElementById('platformName')?.value,
                defaultCity: document.getElementById('defaultCity')?.value,
                language: document.getElementById('platformLanguage')?.value,
                timezone: document.getElementById('platformTimezone')?.value,
                moderation: {
                    approval: document.getElementById('approvalToggle')?.checked,
                    profanity: document.getElementById('profanityToggle')?.checked,
                    spam: document.getElementById('spamToggle')?.checked,
                    autoHide: document.getElementById('autoHideToggle')?.checked
                },
                notifications: {
                    reports: document.getElementById('reportNotifToggle')?.checked,
                    reviews: document.getElementById('reviewNotifToggle')?.checked,
                    cafes: document.getElementById('cafeNotifToggle')?.checked,
                    weekly: document.getElementById('weeklyNotifToggle')?.checked
                }
            };

            localStorage.setItem('coffenfoAdminSettings', JSON.stringify(settings));
            showAdminToast('Pengaturan admin berhasil disimpan.');
        });
    }

    console.info('Coffenfo dashboard initialized.');
});
