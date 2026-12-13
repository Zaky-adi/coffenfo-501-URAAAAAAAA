<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Coffenfo Admin - Moderasi Review & Laporan</title>
    
    <!-- CDN Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Google -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    
    <!-- Icon Library (Lucide) -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8F5F0;
        }
    </style>
</head>
<body class="text-[#3D2C24] min-h-screen flex">

    <!-- SIDEBAR LEFT -->
    <aside class="w-64 bg-[#2A1E17] text-[#D8CFC4] flex flex-col justify-between shrink-0 min-h-screen p-4">
        <div>
            <!-- Admin Logo -->
            <div class="flex items-center gap-3 px-3 py-4 border-b border-[#3D2C24] mb-6">
                <div class="bg-[#FCF9F2] text-[#2A1E17] p-2 rounded-xl font-bold text-lg w-9 h-9 flex items-center justify-center">c</div>
                <div>
                    <h1 class="text-base font-bold text-white leading-tight">Coffenfo</h1>
                    <span class="text-[10px] text-[#A89F91] tracking-widest font-semibold uppercase">ADMIN PANEL</span>
                </div>
            </div>

            <!-- Menu Workspace -->
            <nav class="space-y-1">
                <p class="text-[10px] text-[#8C827A] font-bold uppercase px-3 mb-2 tracking-wider">Workspace</p>
                
                <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-medium hover:bg-[#3D2C24] hover:text-white transition">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    Dashboard Overview
                </a>

                <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-medium hover:bg-[#3D2C24] hover:text-white transition">
                    <i data-lucide="coffee" class="w-4 h-4"></i>
                    Kelola Cafe
                </a>

                <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-medium hover:bg-[#3D2C24] hover:text-white transition">
                    <i data-lucide="flame" class="w-4 h-4"></i>
                    Kelola Beans & Roasting
                </a>

                <!-- Active Menu -->
                <a href="{{ route('admin.moderation') }}" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-semibold bg-[#D97736] text-white shadow-md">
                    <div class="flex items-center gap-3">
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                        Moderasi Review
                    </div>
                </a>

                <a href="#" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-medium hover:bg-[#3D2C24] hover:text-white transition">
                    <div class="flex items-center gap-3">
                        <i data-lucide="flag" class="w-4 h-4"></i>
                        Laporan Pengguna
                    </div>
                    <span class="bg-red-500 text-white text-[10px] px-1.5 py-0.5 rounded-full font-bold">5</span>
                </a>

                <a href="#" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-medium hover:bg-[#3D2C24] hover:text-white transition">
                    <i data-lucide="settings" class="w-4 h-4"></i>
                    Pengaturan
                </a>
            </nav>
        </div>

        <!-- Logout Button -->
        <div class="pt-4 border-t border-[#3D2C24]">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2 text-xs font-medium text-[#A89F91] hover:text-white transition">
                <i data-lucide="log-out" class="w-4 h-4"></i>
                Keluar
            </a>
        </div>
    </aside>

    <!-- CONTENT RIGHT -->
    <main class="flex-1 p-8 overflow-y-auto">
        
        <!-- Header Top Bar -->
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-2xl font-bold text-[#2A1E17]">Moderasi Review & Laporan</h1>
                <p class="text-xs text-[#8C827A] mt-1">Tinjau review masuk dan tindak laporan dari pengguna</p>
            </div>

            <!-- Profile Info Admin -->
            <div class="flex items-center gap-4">
                <button class="w-9 h-9 rounded-full bg-white border border-[#E5DEC9] flex items-center justify-center text-[#6E645E] hover:bg-[#FCF9F2] relative">
                    <i data-lucide="bell" class="w-4 h-4"></i>
                    <span class="w-2 h-2 rounded-full bg-red-500 absolute top-2 right-2"></span>
                </button>

                <div class="flex items-center gap-2.5 bg-white border border-[#E5DEC9] px-3 py-1.5 rounded-full">
                    <div class="w-7 h-7 rounded-full bg-[#3D2C24] text-white flex items-center justify-center font-bold text-xs">AD</div>
                    <div class="text-left">
                        <p class="text-xs font-bold leading-none">Admin Coffenfo</p>
                        <p class="text-[10px] text-[#8C827A]">Admin</p>
                    </div>
                    <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-[#8C827A]"></i>
                </div>
            </div>
        </div>

        <!-- STAT CARDS -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">
            <div class="bg-white border border-[#E5DEC9] rounded-2xl p-5 flex items-center gap-4 shadow-xs">
                <div class="w-12 h-12 rounded-xl bg-[#FFF8E7] text-amber-700 flex items-center justify-center">
                    <i data-lucide="store" class="w-6 h-6"></i>
                </div>
                <div>
                    <p class="text-xs text-[#8C827A]">Semua Review</p>
                    <h3 class="text-2xl font-bold text-[#2A1E17]" id="stat-total-reviews">—</h3>
                    <span class="text-[10px] text-emerald-600 font-medium">Data dari seluruh kafe</span>
                </div>
            </div>

            <div class="bg-white border border-[#E5DEC9] rounded-2xl p-5 flex items-center gap-4 shadow-xs">
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                    <i data-lucide="message-square" class="w-6 h-6"></i>
                </div>
                <div>
                    <p class="text-xs text-[#8C827A]">Review Masuk</p>
                    <h3 class="text-2xl font-bold text-[#2A1E17]" id="stat-pending-reviews">—</h3>
                    <span class="text-[10px] text-emerald-600 font-medium">Menunggu moderasi</span>
                </div>
            </div>

            <div class="bg-white border border-[#E5DEC9] rounded-2xl p-5 flex items-center gap-4 shadow-xs">
                <div class="w-12 h-12 rounded-xl bg-red-50 text-red-600 flex items-center justify-center">
                    <i data-lucide="alert-triangle" class="w-6 h-6"></i>
                </div>
                <div>
                    <p class="text-xs text-[#8C827A]">Laporan Perlu Tindakan</p>
                    <h3 class="text-2xl font-bold text-red-600" id="stat-open-reports">—</h3>
                    <span class="text-[10px] text-red-500 font-medium">Laporan terbuka</span>
                </div>
            </div>
        </div>

        <!-- FILTER & ACTION BAR -->
        <div class="bg-white border border-[#E5DEC9] rounded-2xl p-4 mb-6 space-y-4">
            <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                
                <!-- Search Input -->
                <div class="relative w-full md:w-80">
                    <i data-lucide="search" class="w-4 h-4 text-[#8C827A] absolute left-3.5 top-3"></i>
                    <input type="search" id="review-search" placeholder="Cari pengguna, cafe, atau review..." class="w-full bg-[#FCF9F2] border border-[#E5DEC9] pl-10 pr-4 py-2 rounded-xl text-xs focus:outline-none focus:border-[#3D2C24]">
                </div>

                <!-- Status Filter Pills -->
                <div class="flex flex-wrap items-center gap-2 text-xs w-full md:w-auto">
                    <button type="button" data-status="" class="px-3 py-1.5 bg-[#3D2C24] text-white rounded-lg font-medium">Semua <span></span></button>
                    <button type="button" data-status="pending" class="px-3 py-1.5 bg-[#FCF9F2] border border-[#E5DEC9] text-[#6E645E] rounded-lg hover:text-[#3D2C24]">Menunggu <span></span></button>
                    <button type="button" data-status="reported" class="px-3 py-1.5 bg-[#FCF9F2] border border-[#E5DEC9] text-red-600 rounded-lg hover:bg-red-50">Dilaporkan <span></span></button>
                    <button type="button" data-status="approved" class="px-3 py-1.5 bg-[#FCF9F2] border border-[#E5DEC9] text-[#6E645E] rounded-lg hover:text-[#3D2C24]">Disetujui <span></span></button>
                    <button type="button" data-status="rejected" class="px-3 py-1.5 bg-[#FCF9F2] border border-[#E5DEC9] text-[#6E645E] rounded-lg hover:text-[#3D2C24]">Ditolak <span></span></button>
                    <button type="button" data-status="hidden" class="px-3 py-1.5 bg-[#FCF9F2] border border-[#E5DEC9] text-[#6E645E] rounded-lg hover:text-[#3D2C24]">Disembunyikan <span></span></button>
                </div>

                <!-- Dropdown Select Filters -->
                <div class="flex items-center gap-2 text-xs">
                    <select id="review-cafe" class="bg-[#FCF9F2] border border-[#E5DEC9] px-3 py-2 rounded-xl text-[#3D2C24] focus:outline-none">
                        <option value="">Semua Cafe</option>
                    </select>
                    <select id="review-period" class="bg-[#FCF9F2] border border-[#E5DEC9] px-3 py-2 rounded-xl text-[#3D2C24] focus:outline-none">
                        <option value="30">30 hari terakhir</option>
                        <option value="7">7 hari terakhir</option>
                        <option value="">Semua waktu</option>
                    </select>
                </div>

            </div>
        </div>

        <!-- TABLE MODERASI -->
        <div class="bg-white border border-[#E5DEC9] rounded-2xl overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#FCF9F2] border-b border-[#E5DEC9] text-[11px] font-bold text-[#8C827A] uppercase tracking-wider">
                            <th class="py-3.5 px-4 w-10 text-center">Pilihan</th>
                            <th class="py-3.5 px-4">Nama Pengguna</th>
                            <th class="py-3.5 px-4">Nama Cafe</th>
                            <th class="py-3.5 px-4 w-1/3">Isi Review</th>
                            <th class="py-3.5 px-4">Alasan Laporan</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="review-rows" class="divide-y divide-[#E5DEC9] text-xs text-[#3D2C24]">
                        <tr><td id="review-message" colspan="7" class="py-10 px-4 text-center text-[#8C827A]">Memuat review...</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Table Pagination Footer -->
            <div class="p-4 bg-[#FCF9F2] border-t border-[#E5DEC9] flex justify-between items-center text-xs text-[#8C827A]">
                <span id="review-results">Memuat review...</span>
                <div id="review-pagination" class="flex items-center gap-1"></div>
            </div>
        </div>

    </main>

    <!-- Script Init Icon -->
    <script>
        lucide.createIcons();
    </script>
    <script id="moderation-api">
        (function () {
            const $ = id => document.getElementById(id);
            const apiBase = '/api/v1/admin';
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const pageSize = 20;
            const state = { status: '', page: 1, pages: 1, query: '', cafeId: '', period: '30' };
            const statusLabels = { pending: 'Menunggu Moderasi', reported: 'Dilaporkan', approved: 'Disetujui', rejected: 'Ditolak', hidden: 'Disembunyikan' };
            let searchTimer;

            const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
            async function request(path, method = 'GET', body) {
                const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf };
                if (body !== undefined) headers['Content-Type'] = 'application/json';
                const response = await fetch(path, {
                    method, credentials: 'same-origin', headers,
                    ...(body === undefined ? {} : { body: JSON.stringify(body) })
                });
                let result = {};
                try { result = await response.json(); } catch (_) {}
                if (!response.ok || result.success === false) throw new Error(result.error?.message || 'Permintaan gagal. Coba lagi.');
                return result;
            }
            function toast(message) {
                let box = $('moderation-toast');
                if (!box) {
                    box = document.createElement('div'); box.id = 'moderation-toast';
                    box.className = 'fixed bottom-5 right-5 z-50 rounded-xl bg-[#2A1E17] px-4 py-3 text-xs text-white shadow-lg';
                    document.body.append(box);
                }
                box.textContent = message; box.hidden = false;
                clearTimeout(toast.timer); toast.timer = setTimeout(() => box.hidden = true, 3500);
            }
            function statusClass(status) {
                return status === 'approved' ? 'bg-emerald-100 text-emerald-800' :
                    status === 'pending' ? 'bg-amber-100 text-amber-800' :
                    status === 'reported' || status === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-700';
            }
            function reportLabel(reasons, count) {
                if (!count) return '--';
                const labels = { spam: 'Spam', offensive: 'Menyerang', irrelevant: 'Tidak relevan', inappropriate: 'Tidak pantas', other: 'Lainnya' };
                const names = [...new Set(reasons || [])].map(reason => labels[reason] || reason);
                return `${count} laporan${names.length ? ` · ${names.map(esc).join(', ')}` : ''}`;
            }
            function actionButtons(review) {
                const id = esc(review.public_id);
                const buttons = [];
                if (review.status === 'pending' || review.status === 'reported') {
                    buttons.push(`<button type="button" data-action="approve" data-review="${id}" class="rounded-lg p-1.5 text-emerald-700 hover:bg-emerald-50" title="Setujui"><i data-lucide="check-circle" class="h-4 w-4"></i></button>`);
                    buttons.push(`<button type="button" data-action="reject" data-review="${id}" class="rounded-lg p-1.5 text-red-600 hover:bg-red-50" title="Tolak"><i data-lucide="x-circle" class="h-4 w-4"></i></button>`);
                }
                if (review.status === 'approved') {
                    buttons.push(`<button type="button" data-action="hide" data-review="${id}" class="rounded-lg p-1.5 text-gray-600 hover:bg-gray-100" title="Sembunyikan"><i data-lucide="eye-off" class="h-4 w-4"></i></button>`);
                }
                if (review.status === 'hidden') buttons.push(`<button type="button" data-action="unhide" data-review="${id}" class="rounded-lg p-1.5 text-emerald-700 hover:bg-emerald-50" title="Tampilkan kembali"><i data-lucide="eye" class="h-4 w-4"></i></button>`);
                return buttons.join('') || '<span class="text-gray-400">—</span>';
            }
            function renderRows(reviews) {
                const rows = $('review-rows');
                if (!reviews.length) {
                    rows.innerHTML = '<tr><td colspan="7" class="py-10 px-4 text-center text-[#8C827A]">Tidak ada review untuk filter ini.</td></tr>';
                    lucide.createIcons(); return;
                }
                rows.innerHTML = reviews.map(review => {
                    const userName = review.user?.name || 'Pengguna';
                    const initials = userName.trim().split(/\s+/).filter(Boolean).slice(0, 2).map(part => part[0].toUpperCase()).join('') || 'U';
                    const comment = review.comment || '(Tanpa komentar)';
                    const reasons = reportLabel(review.report_reasons, Number(review.open_reports_count || 0));
                    return `<tr class="hover:bg-[#FCF9F2]/50 transition">
                        <td class="py-3.5 px-4 text-center"><button type="button" data-feature="${esc(review.public_id)}" class="rounded-lg p-1.5 ${review.is_featured ? 'text-amber-500' : 'text-gray-300'}" title="${review.is_featured ? 'Hapus dari pilihan' : 'Jadikan review pilihan'}"><i data-lucide="star" class="h-4 w-4"></i></button></td>
                        <td class="py-3.5 px-4 font-bold"><div class="flex items-center gap-2"><div class="flex h-7 w-7 items-center justify-center rounded-full bg-[#3D2C24] text-[10px] font-bold text-white">${esc(initials)}</div><div>${esc(userName)}<small class="block font-normal text-[#8C827A]">${esc(review.user?.email || '')}</small></div></div></td>
                        <td class="py-3.5 px-4 font-medium">${esc(review.cafe?.name || 'Cafe')}</td>
                        <td class="max-w-sm py-3.5 px-4 text-[#6E645E]">${esc(comment.length > 220 ? `${comment.slice(0, 217)}...` : comment)}<div class="mt-1 text-[10px] text-amber-600">${'★'.repeat(Number(review.rating) || 0)}</div></td>
                        <td class="py-3.5 px-4 ${review.open_reports_count ? 'font-semibold text-red-600' : 'text-[#8C827A]'}">${reasons}</td>
                        <td class="py-3.5 px-4"><span class="rounded-full px-2.5 py-1 text-[10px] font-bold ${statusClass(review.status)}">${esc(statusLabels[review.status] || review.status)}</span>${review.rejection_reason ? `<small class="mt-1 block text-red-600">${esc(review.rejection_reason)}</small>` : ''}</td>
                        <td class="py-3.5 px-4"><div class="flex items-center justify-center gap-1.5">${actionButtons(review)}</div></td>
                    </tr>`;
                }).join('');
                lucide.createIcons();
            }
            function renderPagination(meta) {
                const total = Number(meta.total || 0), currentPage = Number(meta.page || 1);
                const start = total ? (currentPage - 1) * pageSize + 1 : 0;
                const end = Math.min(currentPage * pageSize, total);
                $('review-results').textContent = `Menampilkan ${start}-${end} dari ${total} review`;
                const box = $('review-pagination'); box.replaceChildren();
                const addButton = (label, page, disabled, active = false) => {
                    const button = document.createElement('button'); button.type = 'button';
                    button.className = `rounded-lg border px-2.5 py-1 ${active ? 'border-[#3D2C24] bg-[#3D2C24] font-bold text-white' : 'border-[#E5DEC9] bg-white hover:bg-gray-50'}`;
                    button.textContent = label; button.disabled = disabled;
                    button.addEventListener('click', () => { state.page = page; loadReviews(); }); box.append(button);
                };
                addButton('‹', currentPage - 1, currentPage <= 1);
                if (Number(meta.total_pages) > 1) addButton(String(currentPage), currentPage, true, true);
                addButton('›', currentPage + 1, currentPage >= Number(meta.total_pages || 1));
            }
            function paramsForReviews(page = state.page, perPage = pageSize) {
                const params = new URLSearchParams({ page: String(page), per_page: String(perPage) });
                if (state.status) params.set('status', state.status);
                if (state.query) params.set('q', state.query);
                if (state.cafeId) params.set('cafe_id', state.cafeId);
                if (state.period) {
                    const from = new Date(); from.setDate(from.getDate() - Number(state.period));
                    params.set('from_date', from.toISOString().slice(0, 10));
                }
                return params;
            }
            async function loadReviews() {
                $('review-rows').innerHTML = '<tr><td colspan="7" class="py-10 px-4 text-center text-[#8C827A]">Memuat review...</td></tr>';
                try {
                    const result = await request(`${apiBase}/reviews?${paramsForReviews()}`);
                    renderRows(result.data || []); renderPagination(result.meta || {});
                } catch (error) {
                    $('review-rows').innerHTML = `<tr><td colspan="7" class="py-10 px-4 text-center text-red-600">${esc(error.message)}</td></tr>`;
                    $('review-results').textContent = 'Review gagal dimuat'; $('review-pagination').replaceChildren();
                }
            }
            async function loadCounts() {
                const statuses = ['', 'pending', 'reported', 'approved', 'rejected', 'hidden'];
                const counts = await Promise.all(statuses.map(async status => {
                    const params = new URLSearchParams({ per_page: '1' });
                    if (status) params.set('status', status);
                    const result = await request(`${apiBase}/reviews?${params}`);
                    return Number(result.meta?.total || 0);
                }));
                document.querySelectorAll('[data-status]').forEach((button, index) => { button.querySelector('span').textContent = `(${counts[index]})`; });
                $('stat-total-reviews').textContent = counts[0];
                $('stat-pending-reviews').textContent = counts[1];
            }
            async function loadSummary() {
                const result = await request(`${apiBase}/dashboard`);
                $('stat-open-reports').textContent = result.data.open_reports || 0;
            }
            async function loadCafes() {
                const cafes = []; let cursor = '';
                do {
                    const params = new URLSearchParams(); if (cursor) params.set('cursor', cursor);
                    const query = params.toString();
                    const result = await request(`${apiBase}/cafes${query ? `?${query}` : ''}`);
                    cafes.push(...(result.data.items || [])); cursor = result.data.has_more ? result.data.next_cursor : '';
                } while (cursor);
                const select = $('review-cafe');
                cafes.forEach(cafe => { const option = new Option(cafe.name, cafe.public_id); select.add(option); });
            }
            async function refresh() { await Promise.all([loadReviews(), loadCounts(), loadSummary(), loadCafes()]); }

            document.querySelectorAll('[data-status]').forEach(button => button.addEventListener('click', () => {
                state.status = button.dataset.status; state.page = 1;
                document.querySelectorAll('[data-status]').forEach(item => {
                    const active = item === button;
                    item.classList.toggle('bg-[#3D2C24]', active); item.classList.toggle('text-white', active);
                    item.classList.toggle('bg-[#FCF9F2]', item !== button);
                    item.classList.toggle('text-red-600', !active && item.dataset.status === 'reported');
                    item.classList.toggle('text-[#6E645E]', !active && item.dataset.status !== 'reported');
                });
                loadReviews();
            }));
            $('review-search').addEventListener('input', event => {
                clearTimeout(searchTimer); searchTimer = setTimeout(() => { state.query = event.target.value.trim(); state.page = 1; loadReviews(); }, 300);
            });
            $('review-cafe').addEventListener('change', event => { state.cafeId = event.target.value; state.page = 1; loadReviews(); });
            $('review-period').addEventListener('change', event => { state.period = event.target.value; state.page = 1; loadReviews(); });
            $('review-rows').addEventListener('click', async event => {
                const actionButton = event.target.closest('[data-action]');
                const featureButton = event.target.closest('[data-feature]');
                try {
                    if (actionButton) {
                        const action = actionButton.dataset.action;
                        const reason = action === 'reject' ? window.prompt('Masukkan alasan penolakan review:') : null;
                        if (action === 'reject' && !reason?.trim()) return;
                        actionButton.disabled = true;
                        await request(`${apiBase}/reviews/${encodeURIComponent(actionButton.dataset.review)}/moderate`, 'PATCH', { action, ...(reason ? { reason: reason.trim() } : {}) });
                        toast(action === 'approve' ? 'Review disetujui.' : action === 'reject' ? 'Review ditolak.' : 'Status review diperbarui.');
                        await refresh();
                    } else if (featureButton) {
                        featureButton.disabled = true;
                        await request(`${apiBase}/reviews/${encodeURIComponent(featureButton.dataset.feature)}/feature`, 'PATCH');
                        toast('Status review pilihan diperbarui.'); await loadReviews();
                    }
                } catch (error) { toast(error.message); }
                finally { if (actionButton) actionButton.disabled = false; if (featureButton) featureButton.disabled = false; }
            });

            refresh().catch(error => toast(error.message));
        })();
    </script>
</body>
</html>
