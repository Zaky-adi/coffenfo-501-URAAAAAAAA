document.addEventListener('DOMContentLoaded', () => {
    const dataEl = document.getElementById('ownerOrdersInitialData');
    if (!dataEl) return;

    let payload = {};
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch {
        return;
    }

    let orders = [];
    const baseMetrics = { total_count: 0, done_today: 0 };

    // Track initial counts so transitions accurately update the summary cards
    const initialDoneVisible = orders.filter((o) => o.status === 'done').length;
    const doneOffset = Math.max(0, (Number(baseMetrics.done_today) || 0) - initialDoneVisible);
    const totalOffset = Math.max(0, (Number(baseMetrics.total_count) || 0) - orders.length);

    let activeTab = 'all';
    let currentPage = 1;
    let perPage = 10;

    const tbody = document.getElementById('ordersTableBody');
    const mobileList = document.getElementById('ordersMobileList');
    const searchInput = document.getElementById('ordersSearchInput');
    const typeFilter = document.getElementById('ordersTypeFilter');
    const dateFilter = document.getElementById('ordersDateFilter');
    const sortFilter = document.getElementById('ordersSortFilter');
    const perPageSelect = document.getElementById('ordersPerPage');
    const showingInfo = document.getElementById('ordersShowingInfo');
    const paginationEl = document.getElementById('ordersPagination');
    let serverPendingCount = null;

    fetch('/api/v1/owner/dashboard/summary', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then((response) => { if (!response.ok) throw new Error('Ringkasan pesanan gagal dimuat.'); return response.json(); })
        .then((result) => {
            const today = result.data?.today;
            if (!today) return;
            serverPendingCount = Number(today.pending) || 0;
            document.getElementById('statPendingOrders').textContent = String(today.pending);
            document.getElementById('statProcessingOrders').textContent = String(today.processing);
            document.getElementById('statDoneOrders').textContent = String(today.completed);
            document.getElementById('statOrdersRevenue').textContent = formatRupiah(today.revenue);
            document.getElementById('bannerPendingCount').textContent = String(serverPendingCount);
            document.getElementById('ordersPendingBanner').classList.toggle('d-none', serverPendingCount === 0);
        })
        .catch(() => {});

    const cancelModalEl = document.getElementById('cancelOrderModal');
    const detailModalEl = document.getElementById('orderDetailModal');
    const cancelModal = cancelModalEl && window.bootstrap ? new bootstrap.Modal(cancelModalEl) : null;
    const detailModal = detailModalEl && window.bootstrap ? new bootstrap.Modal(detailModalEl) : null;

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

    function currentTimeWib() {
        const now = new Date();
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        return `${hh}:${mm}`;
    }

    async function loadOrders() {
        const all = [];
        let page = 1;
        let total = 0;
        do {
            const response = await fetch(`/api/v1/owner/orders?page=${page}&per_page=100`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.error?.message || 'Daftar pesanan gagal dimuat.');
            const data = result.data;
            total = Number(data.meta?.total) || 0;
            const pageItems = data.items || [];
            if (pageItems.length === 0) break;
            all.push(...pageItems.map((item) => {
                const status = { waiting_confirmation: 'pending', processing: 'processing', ready: 'processing', completed: 'done', cancelled: 'cancelled', pending_payment: 'payment_pending' }[item.status] || 'payment_pending';
                const date = new Date(item.created_at);
                const method = { qris: 'QRIS', cash: 'Tunai', debit_card: 'Kartu debit', bank_transfer: 'Transfer bank' }[item.payment_method] || item.payment_method;
                const paymentStatus = item.payment_status === 'paid' ? 'Sudah dibayar' : 'Belum dibayar';
                return {
                    apiId: item.public_id, id: item.order_code, time: `${date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' })} WIB`,
                    channel: item.source === 'app' ? 'Aplikasi' : 'Menu QR', customer: item.customer_name,
                    customer_tag: item.cafe_name, order_type: item.order_type === 'dine_in' ? 'Dine-in' : 'Takeaway',
                    table_note: item.order_type === 'dine_in' ? `Meja ${item.table_number || '-'}` : 'Ambil di kasir',
                    items: (item.items || []).map((line) => `${line.quantity}x ${line.name}`),
                    note: item.customer_note || (item.items || []).map((line) => line.note).filter(Boolean).join('; '),
                    total: item.total_amount, payment: `${method} · ${paymentStatus}`, status,
                    status_sub: status === 'cancelled' ? item.cancel_reason : (status === 'payment_pending' ? 'Menunggu pembayaran' : null),
                    date_group: date.toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' }) === new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' }) ? 'today' : 'older',
                };
            }));
            page += 1;
        } while (all.length < total);
        orders = all;
        currentPage = 1;
        renderOrders();
    }

    async function changeOrderStatus(order, status, reason = null) {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const response = await fetch(`/api/v1/owner/orders/${encodeURIComponent(order.apiId)}/status`, {
            method: 'PATCH', credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token || '' },
            body: JSON.stringify({ status, ...(reason ? { reason } : {}) }),
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.error?.message || 'Status pesanan gagal diperbarui.');
        await loadOrders();
    }

    function syncStatsAndTabs() {
        const pendingCount = serverPendingCount ?? orders.filter((o) => o.status === 'pending').length;
        const processingCount = orders.filter((o) => o.status === 'processing').length;
        const doneCount = doneOffset + orders.filter((o) => o.status === 'done').length;
        const totalCount = totalOffset + orders.length;

        const elPending = document.getElementById('statPendingOrders');
        const elProcessing = document.getElementById('statProcessingOrders');
        const elDone = document.getElementById('statDoneOrders');
        const elBannerCount = document.getElementById('bannerPendingCount');
        const elBanner = document.getElementById('ordersPendingBanner');
        const elHeaderCount = document.getElementById('ordersHeaderCount');
        const elTabAll = document.getElementById('orderTabAll');
        const elTabPending = document.getElementById('orderTabPending');
        const elTabProcessing = document.getElementById('orderTabProcessing');

        if (elPending) elPending.textContent = String(pendingCount);
        if (elProcessing) elProcessing.textContent = String(processingCount);
        if (elDone) elDone.textContent = String(doneCount);
        if (elBannerCount) elBannerCount.textContent = String(pendingCount);
        if (elBanner) elBanner.classList.toggle('d-none', pendingCount === 0);
        if (elHeaderCount) elHeaderCount.textContent = `${totalCount} pesanan`;
        if (elTabAll) elTabAll.textContent = String(totalCount);
        if (elTabPending) elTabPending.textContent = String(pendingCount);
        if (elTabProcessing) elTabProcessing.textContent = String(processingCount);
    }

    function renderStatusCell(order) {
        if (order.status === 'pending') {
            return '<span class="order-status-badge status-pending"><span class="dot"></span>Menunggu Konfirmasi</span>';
        }
        if (order.status === 'processing') {
            return '<span class="order-status-badge status-processing"><span class="dot"></span>Diproses</span>';
        }
        if (order.status === 'done') {
            const sub = order.status_sub ? `<small class="order-status-sub">${escapeHtml(order.status_sub)}</small>` : '';
            return `<span class="order-status-badge status-done"><span class="dot"></span>Selesai</span>${sub}`;
        }
        if (order.status === 'payment_pending') return '<span class="order-status-badge status-pending"><span class="dot"></span>Menunggu Pembayaran</span>';
        const sub = order.status_sub ? `<small class="order-status-sub">${escapeHtml(order.status_sub)}</small>` : '';
        return `<span class="order-status-badge status-cancelled"><span class="dot"></span>Dibatalkan</span>${sub}`;
    }

    function renderActionsCell(order) {
        if (order.status === 'pending') {
            return `
                <div class="order-action-stack">
                    <button type="button" class="btn-order-accept" data-order-action="accept" data-order-id="${escapeHtml(order.apiId || order.id)}">
                        <i class="bi bi-check-lg"></i>
                        <span>Terima Pesanan</span>
                    </button>
                    <button type="button" class="btn-order-reject" data-order-action="cancel" data-order-id="${escapeHtml(order.apiId || order.id)}">
                        Tolak/Batalkan
                    </button>
                </div>
            `;
        }
        if (order.status === 'processing') {
            return `
                <div class="order-action-stack">
                    <button type="button" class="btn-order-complete" data-order-action="complete" data-order-id="${escapeHtml(order.apiId || order.id)}">
                        <i class="bi bi-check-lg"></i>
                        <span>Proses Selesai</span>
                    </button>
                    <button type="button" class="btn-order-reject" data-order-action="cancel" data-order-id="${escapeHtml(order.apiId || order.id)}">
                        Tolak/Batalkan
                    </button>
                </div>
            `;
        }
        if (order.status === 'done') {
            return `
                <div class="order-action-stack">
                    <button type="button" class="btn-order-outline-sm" data-order-action="receipt" data-order-id="${escapeHtml(order.apiId || order.id)}">
                        <i class="bi bi-receipt"></i>
                        <span>Lihat Struk</span>
                    </button>
                </div>
            `;
        }
        return `
            <div class="order-action-stack">
                <button type="button" class="btn-order-outline-sm" data-order-action="detail" data-order-id="${escapeHtml(order.apiId || order.id)}">
                    <i class="bi bi-eye"></i>
                    <span>Lihat Detail</span>
                </button>
            </div>
        `;
    }

    function getFilteredOrders() {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        const type = typeFilter?.value || 'all';
        const dateGroup = dateFilter?.value || 'today';
        const sort = sortFilter?.value || 'newest';

        const filtered = orders.filter((order) => {
            const matchTab = activeTab === 'all' || order.status === activeTab;
            const matchType = type === 'all' || order.order_type === type;
            const matchDate = dateGroup === 'all' || order.date_group === dateGroup;
            const matchKeyword = !keyword
                || order.id.toLowerCase().includes(keyword)
                || order.customer.toLowerCase().includes(keyword)
                || order.items.some((i) => i.toLowerCase().includes(keyword));
            return matchTab && matchType && matchDate && matchKeyword;
        });

        if (sort === 'oldest') {
            return [...filtered].reverse();
        }
        if (sort === 'highest') {
            return [...filtered].sort((a, b) => b.total - a.total);
        }
        return filtered;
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

    function renderOrders() {
        const filtered = getFilteredOrders();
        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / perPage));
        if (currentPage > totalPages) currentPage = totalPages;

        const startIdx = (currentPage - 1) * perPage;
        const pageItems = filtered.slice(startIdx, startIdx + perPage);

        // Desktop table
        if (tbody) {
            if (pageItems.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            Tidak ada pesanan yang cocok dengan filter saat ini.
                        </td>
                    </tr>
                `;
            } else {
                tbody.innerHTML = pageItems.map((order) => {
                    const typeIcon = order.order_type === 'Dine-in' ? 'bi-cup-straw' : 'bi-bag';
                    const itemsHtml = order.items.map((item) => `<div>${escapeHtml(item)}</div>`).join('');
                    const noteHtml = order.note ? `<small class="order-cell-sub">Catatan: ${escapeHtml(order.note)}</small>` : '';

                    return `
                        <tr>
                            <td>
                                <strong class="order-cell-title">${escapeHtml(order.id)}</strong>
                                <small class="order-cell-sub">${escapeHtml(order.time)}</small>
                                <small class="order-cell-sub">${escapeHtml(order.channel)}</small>
                            </td>
                            <td>
                                <strong class="order-cell-title">${escapeHtml(order.customer)}</strong>
                                <small class="order-cell-sub">${escapeHtml(order.customer_tag)}</small>
                            </td>
                            <td>
                                <div class="order-type-line">
                                    <i class="bi ${typeIcon}"></i>
                                    <span>${escapeHtml(order.order_type)}</span>
                                </div>
                                <small class="order-cell-sub">${escapeHtml(order.table_note)}</small>
                            </td>
                            <td>
                                <div class="order-menu-lines">${itemsHtml}</div>
                                ${noteHtml}
                            </td>
                            <td>
                                <strong class="order-cell-title">${formatRupiah(order.total)}</strong>
                                <small class="order-cell-sub">${escapeHtml(order.payment)}</small>
                            </td>
                            <td>
                                <div class="order-status-col">${renderStatusCell(order)}</div>
                            </td>
                            <td class="text-end">${renderActionsCell(order)}</td>
                        </tr>
                    `;
                }).join('');
            }
        }

        // Mobile cards
        if (mobileList) {
            if (pageItems.length === 0) {
                mobileList.innerHTML = '<div class="text-center py-4 text-muted small">Tidak ada pesanan yang cocok.</div>';
            } else {
                mobileList.innerHTML = pageItems.map((order) => {
                    const typeIcon = order.order_type === 'Dine-in' ? 'bi-cup-straw' : 'bi-bag';
                    const itemsHtml = order.items.map((item) => `<div>${escapeHtml(item)}</div>`).join('');
                    const noteHtml = order.note ? `<small class="order-cell-sub d-block mt-1">Catatan: ${escapeHtml(order.note)}</small>` : '';

                    return `
                        <article class="owner-order-mobile-card">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <strong class="order-cell-title">${escapeHtml(order.id)} &middot; ${escapeHtml(order.customer)}</strong>
                                    <small class="order-cell-sub">${escapeHtml(order.time)} &bull; <i class="bi ${typeIcon}"></i> ${escapeHtml(order.order_type)} (${escapeHtml(order.table_note)})</small>
                                </div>
                                <div class="text-end">${renderStatusCell(order)}</div>
                            </div>

                            <div class="owner-order-mobile-items">
                                ${itemsHtml}
                                ${noteHtml}
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="order-cell-sub">${escapeHtml(order.payment)}</span>
                                <strong class="order-cell-title">${formatRupiah(order.total)}</strong>
                            </div>

                            ${renderActionsCell(order)}
                        </article>
                    `;
                }).join('');
            }
        }

        if (showingInfo) {
            if (total === 0) {
                showingInfo.textContent = 'Menampilkan 0 pesanan';
            } else {
                const endIdx = Math.min(startIdx + pageItems.length, total);
                const displayTotal = activeTab === 'all' && !(searchInput?.value || '').trim() && (typeFilter?.value || 'all') === 'all'
                    ? totalOffset + total
                    : total;
                showingInfo.textContent = `Menampilkan ${startIdx + 1}–${endIdx} dari ${displayTotal} pesanan`;
            }
        }

        renderPagination(totalPages);
        syncStatsAndTabs();
    }

    function openDetailModal(order, isReceipt) {
        const titleEl = document.getElementById('orderDetailTitle');
        const subEl = document.getElementById('orderDetailSubtitle');
        const bodyEl = document.getElementById('orderDetailBody');
        const printBtn = document.getElementById('printReceiptBtn');

        if (titleEl) titleEl.textContent = isReceipt ? `Struk ${order.id}` : `Detail Pesanan ${order.id}`;
        if (subEl) subEl.textContent = `${order.customer} · ${order.order_type} (${order.table_note})`;
        if (printBtn) printBtn.classList.toggle('d-none', !isReceipt);

        if (bodyEl) {
            const itemsHtml = order.items.map((item) => `<div class="receipt-item-row"><span>${escapeHtml(item)}</span></div>`).join('');
            bodyEl.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div>
                        <div class="fw-bold small">${escapeHtml(order.id)}</div>
                        <small class="text-muted">${escapeHtml(order.time)} &bull; ${escapeHtml(order.channel)}</small>
                    </div>
                    <div>${renderStatusCell(order)}</div>
                </div>
                <div class="mb-3">
                    <div class="small fw-semibold mb-1">Rincian Menu</div>
                    ${itemsHtml}
                    ${order.note ? `<small class="text-muted d-block mt-1">Catatan: ${escapeHtml(order.note)}</small>` : ''}
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                    <small class="text-muted">${escapeHtml(order.payment)}</small>
                    <strong class="fs-6">${formatRupiah(order.total)}</strong>
                </div>
            `;
        }

        detailModal?.show();
    }

    function handleOrderAction(action, orderId) {
        const order = orders.find((o) => (o.apiId || o.id) === orderId);
        if (!order) return;

        if (action === 'accept') {
            changeOrderStatus(order, 'processing').catch((error) => window.alert(error.message));
        } else if (action === 'complete') {
            changeOrderStatus(order, 'completed').catch((error) => window.alert(error.message));
        } else if (action === 'cancel') {
            document.getElementById('cancelOrderId').value = order.apiId || order.id;
            document.getElementById('cancelOrderSubtitle').textContent = `Pesanan ${order.id} · ${order.customer}`;
            cancelModal?.show();
        } else if (action === 'receipt') {
            openDetailModal(order, true);
        } else if (action === 'detail') {
            openDetailModal(order, false);
        }
    }

    document.getElementById('daftarPesananCard')?.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-order-action]');
        if (!btn) return;
        handleOrderAction(btn.dataset.orderAction, btn.dataset.orderId);
    });

    // Status tabs
    document.querySelectorAll('#ordersStatusTabs .owner-order-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('#ordersStatusTabs .owner-order-tab').forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            activeTab = tab.dataset.orderTab || 'all';
            currentPage = 1;
            renderOrders();
        });
    });

    // Banner shortcut -> filter Menunggu
    document.getElementById('viewNewOrdersBtn')?.addEventListener('click', () => {
        const pendingTab = document.querySelector('#ordersStatusTabs [data-order-tab="pending"]');
        pendingTab?.click();
        document.getElementById('daftarPesananCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    // Cancel modal choice pills & submit
    document.querySelectorAll('[data-single-group="cancelReason"] button').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-single-group="cancelReason"] button').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });

    document.getElementById('cancelOrderForm')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = document.getElementById('cancelOrderId')?.value;
        const order = orders.find((o) => (o.apiId || o.id) === id);
        if (!order) return;

        const reason = document.querySelector('[data-single-group="cancelReason"] .active')?.dataset.value || 'Dibatalkan cafe';
        try {
            await changeOrderStatus(order, 'cancelled', reason);
            cancelModal?.hide();
        } catch (error) { window.alert(error.message); }
    });

    // Filters, search, pagination, refresh, export
    searchInput?.addEventListener('input', () => {
        currentPage = 1;
        renderOrders();
    });

    [typeFilter, dateFilter, sortFilter].forEach((sel) => {
        sel?.addEventListener('change', () => {
            currentPage = 1;
            renderOrders();
        });
    });

    perPageSelect?.addEventListener('change', () => {
        perPage = Number(perPageSelect.value) || 10;
        currentPage = 1;
        renderOrders();
    });

    paginationEl?.addEventListener('click', (event) => {
        const btn = event.target.closest('.owner-page-btn');
        if (!btn || btn.disabled) return;
        const page = btn.dataset.page;
        if (page === 'prev') currentPage = Math.max(1, currentPage - 1);
        else if (page === 'next') currentPage += 1;
        else currentPage = Number(page) || 1;
        renderOrders();
    });

    document.getElementById('refreshOrdersBtn')?.addEventListener('click', () => {
        const syncEl = document.getElementById('ordersSyncTime');
        const now = new Date();
        if (syncEl) {
            syncEl.textContent = [now.getHours(), now.getMinutes(), now.getSeconds()]
                .map((n) => String(n).padStart(2, '0'))
                .join(':');
        }
        loadOrders().catch((error) => window.alert(error.message));
    });

    document.getElementById('printReceiptBtn')?.addEventListener('click', () => {
        window.print();
    });

    document.getElementById('exportOrdersBtn')?.addEventListener('click', () => {
        const rows = [['ID', 'Waktu', 'Pelanggan', 'Tipe', 'Meja/Ambil', 'Menu', 'Total', 'Metode', 'Status']];
        orders.forEach((o) => {
            rows.push([o.id, o.time, o.customer, o.order_type, o.table_note, o.items.join(' + '), formatRupiah(o.total), o.payment, o.status]);
        });
        const csv = rows.map((r) => r.map((c) => `"${String(c).replace(/"/g, '""')}"`).join(',')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'pesanan-masuk-owner.csv';
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
    });

    loadOrders().catch((error) => window.alert(error.message));
});
