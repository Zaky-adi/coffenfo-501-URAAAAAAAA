@extends('layouts.admin')

@section('title', 'Moderasi Review')

@section('content')
<div class="admin-shell">

    {{-- SIDEBAR --}}
    @include('admin.partials.sidebar')

    {{-- MAIN --}}
    <main class="admin-main">

        {{-- HEADER --}}
        <header class="admin-header">
            <div class="d-flex align-items-center gap-3">
                <button class="btn sidebar-toggle d-lg-none"
                        id="sidebarToggle"
                        aria-label="Buka navigasi">
                    <i class="bi bi-list fs-4"></i>
                </button>

                <div>
                    <h3 class="fw-bold mb-1">Moderasi Review</h3>
                    <p class="text-muted small mb-0">
                        Tinjau dan proses review yang masuk dari pengguna
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <button class="btn notification-button"
                        id="notificationButton"
                        type="button"
                        aria-label="Notifikasi">
                    <i class="bi bi-bell"></i>
                    <span class="notification-dot"></span>
                </button>

                <div class="admin-profile">
                    <div class="admin-avatar">AD</div>

                    <div class="d-none d-sm-block">
                        <div class="small fw-semibold">Admin Coffenfo</div>
                        <small class="text-muted">Admin</small>
                    </div>
                </div>
            </div>
        </header>

        {{-- CONTENT --}}
        <div class="dashboard-content container-fluid">

            {{-- STATISTICS --}}
            <div class="row g-3 g-xl-4 mb-4">

                {{-- SEMUA REVIEW --}}
                <div class="col-12 col-md-4">
                    <div class="cafe-stat-card">
                        <div class="cafe-stat-icon orange">
                            <i class="bi bi-chat-left-text"></i>
                        </div>

                        <div>
                            <small>Semua Review</small>
                            <h2 id="reviewStatTotal">-</h2>
                            <span class="stat-note success">
                                Seluruh review yang masuk
                            </span>
                        </div>
                    </div>
                </div>

                {{-- MENUNGGU --}}
                <div class="col-12 col-md-4">
                    <div class="cafe-stat-card">
                        <div class="cafe-stat-icon green">
                            <i class="bi bi-hourglass-split"></i>
                        </div>

                        <div>
                            <small>Menunggu Moderasi</small>
                            <h2 id="reviewStatPending">-</h2>
                            <span class="stat-note success">
                                Review yang perlu ditinjau
                            </span>
                        </div>
                    </div>
                </div>

                {{-- LAPORAN --}}
                <div class="col-12 col-md-4">
                    <div class="cafe-stat-card">
                        <div class="cafe-stat-icon yellow">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>

                        <div>
                            <small>Laporan Terbuka</small>
                            <h2 id="reviewStatReports">-</h2>
                            <span class="stat-note warning">
                                Perlu ditinjau
                            </span>
                        </div>
                    </div>
                </div>

            </div>

            {{-- FILTER & ACTIONS --}}
            <div class="cafe-toolbar mb-4">

                {{-- SEARCH --}}
                <div class="cafe-search">
                    <i class="bi bi-search"></i>

                    <input type="text"
                           id="reviewSearch"
                           placeholder="Cari pengguna, cafe, atau isi review..."
                           class="form-control">
                </div>

                {{-- STATUS FILTER --}}
                <div class="cafe-status-filters">
                    <button type="button" class="filter-pill active" data-status="">
                        Semua <span></span>
                    </button>

                    <button type="button" class="filter-pill" data-status="pending">
                        Menunggu <span></span>
                    </button>

                    <button type="button" class="filter-pill" data-status="reported">
                        Dilaporkan <span></span>
                    </button>

                    <button type="button" class="filter-pill" data-status="approved">
                        Disetujui <span></span>
                    </button>

                    <button type="button" class="filter-pill" data-status="rejected">
                        Ditolak <span></span>
                    </button>

                    <button type="button" class="filter-pill" data-status="hidden">
                        Disembunyikan <span></span>
                    </button>
                </div>

                {{-- AREA --}}
                <div class="dropdown">
                    <button class="btn cafe-area-button dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown">
                        <i class="bi bi-shop me-1"></i>
                        <span id="selectedArea">Semua Cafe</span>
                    </button>

                    <ul class="dropdown-menu" id="reviewCafeOptions">
                        <li>
                            <a class="dropdown-item area-option" href="#" data-cafe-id="">
                                Semua Cafe
                            </a>
                        </li>
                    </ul>
                </div>

                {{-- ADD CAFE --}}
                <button class="btn btn-add-cafe" type="button" id="reloadReviews">
                    <i class="bi bi-arrow-clockwise"></i>
                    Muat Ulang
                </button>

            </div>

            {{-- TABLE --}}
            <div class="cafe-table-card">

                <div class="table-responsive">
                    <table class="table cafe-table align-middle mb-0">

                        <thead>
                            <tr>
                                <th class="checkbox-column"></th>
                                <th>Nama Pengguna</th>
                                <th>Nama Cafe</th>
                                <th>Isi Review</th>
                                <th>Alasan Laporan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="reviewTableBody">
                            <tr><td colspan="7" class="text-center py-4">Memuat review...</td></tr>
                        </tbody>
                    </table>
                </div>

                {{-- TABLE FOOTER --}}
                <div class="cafe-table-footer">
                    <small id="reviewTableInfo">
                        Memuat review...
                    </small>

                    <div class="pagination-buttons" id="reviewPagination">
                    </div>
                </div>

            </div>

        </div>
    </main>
</div>
<script id="admin-review-api">
    (function () {
        const $ = id => document.getElementById(id);
        const API = '/api/v1/admin';
        const TOKEN = @json(csrf_token());
        const PAGE_SIZE = 20;
        const state = { status: '', cafeId: '', query: '', page: 1 };
        const statusLabels = { pending: 'Menunggu moderasi', reported: 'Dilaporkan', approved: 'Disetujui', rejected: 'Ditolak', hidden: 'Disembunyikan' };
        const colors = ['#38251d', '#cbb38a', '#a6b88c', '#bf8658', '#60717b', '#80604d'];
        let searchTimer;

        const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
        async function request(url, method = 'GET', body) {
            const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': TOKEN };
            if (body !== undefined) headers['Content-Type'] = 'application/json';
            const response = await fetch(url, { method, credentials: 'same-origin', headers, ...(body === undefined ? {} : { body: JSON.stringify(body) }) });
            let result = {};
            try { result = await response.json(); } catch (_) {}
            if (!response.ok || result.success === false) throw new Error(result.error?.message || 'Permintaan gagal. Coba lagi.');
            return result;
        }
        function toast(message) {
            let box = $('reviewToast');
            if (!box) { box = document.createElement('div'); box.id = 'reviewToast'; box.className = 'alert alert-warning position-fixed bottom-0 end-0 m-4 shadow'; document.body.append(box); }
            box.textContent = message; box.hidden = false;
            clearTimeout(toast.timer); toast.timer = setTimeout(() => box.hidden = true, 3500);
        }
        function statusClass(status) {
            return status === 'approved' ? 'status-active' : status === 'pending' ? 'status-pending' : 'status-inactive';
        }
        function reasons(review) {
            const count = Number(review.open_reports_count || 0);
            if (!count) return '-';
            const labels = { spam: 'Spam', offensive: 'Menyerang', irrelevant: 'Tidak relevan', inappropriate: 'Tidak pantas', other: 'Lainnya' };
            const list = [...new Set(review.report_reasons || [])].map(item => labels[item] || item);
            return count + ' laporan' + (list.length ? ' ' + String.fromCharCode(183) + ' ' + list.join(', ') : '');
        }
        function actions(review) {
            const id = esc(review.public_id);
            if (review.status === 'pending' || review.status === 'reported') return `<button class="cafe-action edit" type="button" data-action="approve" data-id="${id}" title="Setujui"><i class="bi bi-check-lg"></i></button><button class="cafe-action delete" type="button" data-action="reject" data-id="${id}" title="Tolak"><i class="bi bi-x-lg"></i></button>`;
            if (review.status === 'approved') return `<button class="cafe-action view" type="button" data-action="hide" data-id="${id}" title="Sembunyikan"><i class="bi bi-eye-slash"></i></button>`;
            if (review.status === 'hidden') return `<button class="cafe-action edit" type="button" data-action="unhide" data-id="${id}" title="Tampilkan kembali"><i class="bi bi-eye"></i></button>`;
            return '<span class="text-muted">-</span>';
        }
        function renderRows(reviews) {
            const rows = $('reviewTableBody');
            if (!reviews.length) { rows.innerHTML = '<tr><td colspan="7" class="text-center py-4">Tidak ada review untuk filter ini.</td></tr>'; return; }
            rows.innerHTML = reviews.map((review, index) => {
                const name = review.user?.name || 'Pengguna';
                const initials = name.trim().split(/\s+/).filter(Boolean).slice(0, 2).map(part => part[0].toUpperCase()).join('') || 'U';
                const color = colors[index % colors.length];
                const comment = review.comment || '(Tanpa komentar)';
                const shortComment = esc(comment.length > 220 ? comment.slice(0, 217) + '...' : comment);
                return `<tr>
                    <td class="text-center"><input type="checkbox" class="cafe-checkbox" data-feature="${esc(review.public_id)}" ${review.is_featured ? 'checked' : ''} aria-label="Tandai review pilihan"></td>
                    <td><div class="cafe-name-cell"><div class="cafe-logo" style="background:${color}">${esc(initials)}</div><div><strong>${esc(name)}</strong><small>${esc(review.user?.email || '')}</small></div></div></td>
                    <td>${esc(review.cafe?.name || 'Cafe')}</td>
                    <td class="cafe-rating"><div>${shortComment}</div><small>${String.fromCharCode(9733).repeat(Number(review.rating) || 0)}</small></td>
                    <td>${esc(reasons(review))}</td>
                    <td><span class="cafe-status ${statusClass(review.status)}"><span></span>${esc(statusLabels[review.status] || review.status)}</span></td>
                    <td><div class="cafe-actions">${actions(review)}</div></td>
                </tr>`;
            }).join('');
        }
        function renderPagination(meta) {
            const total = Number(meta.total || 0), page = Number(meta.page || 1), pages = Number(meta.total_pages || 0);
            const first = total ? (page - 1) * PAGE_SIZE + 1 : 0;
            $('reviewTableInfo').textContent = `Menampilkan ${first}-${Math.min(page * PAGE_SIZE, total)} dari ${total} review`;
            const box = $('reviewPagination'); box.replaceChildren();
            const add = (label, nextPage, disabled, active = false) => {
                const button = document.createElement('button'); button.type = 'button'; button.className = `page-btn${active ? ' active' : ''}`;
                button.disabled = disabled; button.textContent = label;
                button.addEventListener('click', () => { state.page = nextPage; loadReviews(); }); box.append(button);
            };
            add('<', page - 1, page <= 1);
            if (pages > 1) add(String(page), page, true, true);
            add('>', page + 1, page >= pages);
        }
        function reviewParams(page = state.page, perPage = PAGE_SIZE) {
            const params = new URLSearchParams({ page: String(page), per_page: String(perPage) });
            if (state.status) params.set('status', state.status);
            if (state.cafeId) params.set('cafe_id', state.cafeId);
            if (state.query) params.set('q', state.query);
            return params;
        }
        async function loadReviews() {
            $('reviewTableBody').innerHTML = '<tr><td colspan="7" class="text-center py-4">Memuat review...</td></tr>';
            try {
                const result = await request(`${API}/reviews?${reviewParams()}`);
                renderRows(result.data || []); renderPagination(result.meta || {});
            } catch (error) {
                $('reviewTableBody').innerHTML = `<tr><td colspan="7" class="text-center py-4 text-danger">${esc(error.message)}</td></tr>`;
                $('reviewTableInfo').textContent = 'Review gagal dimuat'; $('reviewPagination').replaceChildren();
            }
        }
        async function loadCounts() {
            const statuses = ['', 'pending', 'reported', 'approved', 'rejected', 'hidden'];
            const counts = await Promise.all(statuses.map(async status => {
                const params = new URLSearchParams({ per_page: '1' }); if (status) params.set('status', status);
                const result = await request(`${API}/reviews?${params}`); return Number(result.meta?.total || 0);
            }));
            document.querySelectorAll('.filter-pill[data-status]').forEach((button, index) => { button.querySelector('span').textContent = counts[index]; });
            $('reviewStatTotal').textContent = counts[0]; $('reviewStatPending').textContent = counts[1];
        }
        async function loadSummary() {
            const result = await request(`${API}/dashboard`); $('reviewStatReports').textContent = result.data.open_reports || 0;
        }
        async function loadCafes() {
            const cafes = []; let cursor = '';
            do {
                const params = new URLSearchParams(); if (cursor) params.set('cursor', cursor);
                const query = params.toString();
                const result = await request(`${API}/cafes${query ? `?${query}` : ''}`);
                cafes.push(...(result.data.items || [])); cursor = result.data.has_more ? result.data.next_cursor : '';
            } while (cursor);
            const menu = $('reviewCafeOptions');
            menu.querySelectorAll('li:not(:first-child)').forEach(item => item.remove());
            cafes.forEach(cafe => {
                const item = document.createElement('li'), link = document.createElement('a');
                link.className = 'dropdown-item area-option'; link.href = '#'; link.dataset.cafeId = cafe.public_id; link.textContent = cafe.name;
                item.append(link); menu.append(item);
            });
        }
        async function refresh() { await Promise.all([loadReviews(), loadCounts(), loadSummary(), loadCafes()]); }

        document.querySelectorAll('.filter-pill[data-status]').forEach(button => button.addEventListener('click', () => {
            document.querySelectorAll('.filter-pill[data-status]').forEach(item => item.classList.toggle('active', item === button));
            state.status = button.dataset.status; state.page = 1; loadReviews();
        }));
        $('reviewSearch').addEventListener('input', event => {
            clearTimeout(searchTimer); searchTimer = setTimeout(() => { state.query = event.target.value.trim(); state.page = 1; loadReviews(); }, 300);
        });
        $('reviewCafeOptions').addEventListener('click', event => {
            const option = event.target.closest('[data-cafe-id]'); if (!option) return;
            event.preventDefault(); state.cafeId = option.dataset.cafeId; state.page = 1;
            $('selectedArea').textContent = option.textContent; loadReviews();
        });
        $('reloadReviews').addEventListener('click', () => refresh().catch(error => toast(error.message)));
        $('reviewTableBody').addEventListener('change', async event => {
            const checkbox = event.target.closest('[data-feature]'); if (!checkbox) return;
            checkbox.disabled = true;
            try { await request(`${API}/reviews/${encodeURIComponent(checkbox.dataset.feature)}/feature`, 'PATCH', { is_featured: checkbox.checked }); }
            catch (error) { checkbox.checked = !checkbox.checked; toast(error.message); }
            finally { checkbox.disabled = false; }
        });
        $('reviewTableBody').addEventListener('click', async event => {
            const button = event.target.closest('[data-action]'); if (!button) return;
            const action = button.dataset.action;
            const reason = action === 'reject' ? window.prompt('Masukkan alasan penolakan review:') : null;
            if (action === 'reject' && !reason?.trim()) return;
            button.disabled = true;
            try {
                await request(`${API}/reviews/${encodeURIComponent(button.dataset.id)}/moderate`, 'PATCH', { action, ...(reason ? { reason: reason.trim() } : {}) });
                toast(action === 'approve' ? 'Review disetujui.' : action === 'reject' ? 'Review ditolak.' : 'Status review diperbarui.');
                await refresh();
            } catch (error) { toast(error.message); }
            finally { button.disabled = false; }
        });
        refresh().catch(error => toast(error.message));
    })();
</script>
@endsection