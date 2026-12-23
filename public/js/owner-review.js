document.addEventListener('DOMContentLoaded', () => {
    const dataEl = document.getElementById('ownerReviewInitialData');
    if (!dataEl) return;

    let payload = {};
    try {
        payload = JSON.parse(dataEl.textContent || '{}');
    } catch {
        return;
    }

    const cafeName = payload.cafeName || 'Kafe';
    let reviews = Array.isArray(payload.reviews) ? payload.reviews : [];
    const stats = payload.stats || { total: 128, unreplied: 4, replied: 118, reported: 1 };

    let activeTab = 'all';
    let editingId = null;

    const feedEl = document.getElementById('ownerReviewFeed');
    const searchInput = document.getElementById('reviewSearchInput');
    const ratingFilter = document.getElementById('reviewRatingFilter');
    const periodFilter = document.getElementById('reviewPeriodFilter');

    const reportModalEl = document.getElementById('reportReviewModal');
    const reportModal = reportModalEl && window.bootstrap ? new bootstrap.Modal(reportModalEl) : null;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function renderStars(rating) {
        const count = Math.max(0, Math.min(5, Number(rating) || 0));
        let html = '';
        for (let i = 1; i <= 5; i++) {
            html += i <= count
                ? '<i class="bi bi-star-fill"></i>'
                : '<i class="bi bi-star"></i>';
        }
        return html;
    }

    function renderStatusBadge(status) {
        if (status === 'replied') {
            return '<span class="owner-review-status is-replied"><span class="dot"></span>Sudah dibalas</span>';
        }
        if (status === 'reported') {
            return '<span class="owner-review-status is-reported"><span class="dot"></span>Dilaporkan</span>';
        }
        return '<span class="owner-review-status is-unreplied"><span class="dot"></span>Belum dibalas</span>';
    }

    function syncCounters() {
        const elTotal = document.getElementById('statTotalReview');
        const elUnreplied = document.getElementById('statUnreplied');
        const elReported = document.getElementById('statReported');
        const tabAll = document.getElementById('tabCountAll');
        const tabUnreplied = document.getElementById('tabCountUnreplied');
        const tabReplied = document.getElementById('tabCountReplied');
        const tabReported = document.getElementById('tabCountReported');

        if (elTotal) elTotal.textContent = String(stats.total);
        if (elUnreplied) elUnreplied.textContent = String(stats.unreplied);
        if (elReported) elReported.textContent = String(stats.reported);
        if (tabAll) tabAll.textContent = String(stats.total);
        if (tabUnreplied) tabUnreplied.textContent = String(stats.unreplied);
        if (tabReplied) tabReplied.textContent = String(stats.replied);
        if (tabReported) tabReported.textContent = String(stats.reported);
    }

    function getFilteredReviews() {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        const rating = ratingFilter?.value || 'all';
        const period = periodFilter?.value || '30d';

        return reviews.filter((item) => {
            const matchTab = activeTab === 'all' || item.status === activeTab;
            const matchRating = rating === 'all' || String(item.rating) === rating;
            const matchPeriod = period === 'all' || period === '30d' || item.period === period;
            const matchKeyword = !keyword
                || item.author.toLowerCase().includes(keyword)
                || item.comment.toLowerCase().includes(keyword)
                || item.order_item.toLowerCase().includes(keyword);

            return matchTab && matchRating && matchPeriod && matchKeyword;
        });
    }

    function renderReviewCard(item) {
        const isEditing = editingId === item.id;

        let bodySection = '';
        let actionButtons = '';

        if (item.status === 'reported') {
            bodySection = `
                <div class="owner-reported-banner">
                    <i class="bi bi-flag"></i>
                    <span>Laporan terkirim ke admin Coffenfo &middot; menunggu peninjauan</span>
                </div>
            `;
            actionButtons = `
                <button type="button" class="btn-review-report-action is-disabled" disabled>
                    <i class="bi bi-flag"></i>
                    <span>Laporkan ke admin</span>
                </button>
            `;
        } else if (item.status === 'replied' && !isEditing) {
            bodySection = `
                <div class="owner-reply-box">
                    <small>Balasan ${escapeHtml(cafeName)} &middot; ${escapeHtml(item.reply_time || 'Baru saja')}</small>
                    <p>${escapeHtml(item.reply)}</p>
                </div>
            `;
            actionButtons = `
                <button type="button" class="btn-review-edit-reply" data-action="start-edit" data-id="${item.id}">
                    <i class="bi bi-reply"></i>
                    <span>Edit balasan</span>
                </button>
                <button type="button" class="btn-review-report-action" data-action="report" data-id="${item.id}">
                    <i class="bi bi-flag"></i>
                    <span>Laporkan ke admin</span>
                </button>
            `;
        } else {
            const draftValue = isEditing ? escapeHtml(item.reply || '') : '';
            const placeholder = isEditing ? 'Perbarui balasan untuk pelanggan...' : 'Tulis balasan untuk pelanggan...';
            const submitLabel = isEditing ? 'Simpan balasan' : 'Kirim balasan';

            bodySection = `
                <div class="owner-reply-input-wrap">
                    <input type="text"
                           class="form-control owner-reply-input"
                           data-reply-input="${item.id}"
                           value="${draftValue}"
                           placeholder="${placeholder}">
                </div>
            `;
            actionButtons = `
                <button type="button" class="btn-review-send-reply" data-action="send-reply" data-id="${item.id}">
                    <i class="bi bi-reply"></i>
                    <span>${submitLabel}</span>
                </button>
                ${isEditing ? `
                    <button type="button" class="btn-review-edit-reply" data-action="cancel-edit" data-id="${item.id}">
                        <span>Batal</span>
                    </button>
                ` : `
                    <button type="button" class="btn-review-report-action" data-action="report" data-id="${item.id}">
                        <i class="bi bi-flag"></i>
                        <span>Laporkan ke admin</span>
                    </button>
                `}
            `;
        }

        return `
            <article class="owner-review-card" data-review-id="${item.id}">
                <div class="owner-review-card-top">
                    <div class="owner-review-author-wrap">
                        <div class="owner-review-avatar lg ${escapeHtml(item.avatar_class)}">${escapeHtml(item.initials)}</div>
                        <div class="min-w-0">
                            <div class="owner-review-author-name">${escapeHtml(item.author)}</div>
                            <small class="owner-review-date">${escapeHtml(item.date)}</small>
                        </div>
                    </div>

                    <div class="owner-review-rating-status">
                        <span class="owner-review-stars" aria-label="${item.rating} bintang">
                            ${renderStars(item.rating)}
                        </span>
                        ${renderStatusBadge(item.status)}
                    </div>
                </div>

                <div class="owner-review-order-chip">
                Kafe: ${escapeHtml(item.cafe_name || cafeName)}
                </div>

                <p class="owner-review-text">${escapeHtml(item.comment)}</p>

                ${bodySection}

                <div class="owner-review-actions">
                    ${actionButtons}
                </div>
            </article>
        `;
    }

    function renderFeed() {
        if (!feedEl) return;
        const filtered = getFilteredReviews();

        if (filtered.length === 0) {
            feedEl.innerHTML = `
                <div class="owner-card text-center py-5">
                    <div class="owner-stat-icon icon-amber mx-auto mb-3">
                        <i class="bi bi-chat-square-text"></i>
                    </div>
                    <h6 class="fw-bold mb-1">Tidak ada review ditemukan</h6>
                    <p class="text-muted small mb-0">Coba ubah filter status, rating, atau kata kunci pencarian.</p>
                </div>
            `;
        } else {
            feedEl.innerHTML = filtered.map(renderReviewCard).join('');
        }

        syncCounters();
    }

    // Status tab switching
    document.querySelectorAll('#reviewStatusTabs .owner-filter-pill').forEach((tab) => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('#reviewStatusTabs .owner-filter-pill').forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            activeTab = tab.dataset.reviewTab || 'all';
            editingId = null;
            renderFeed();
        });
    });

    searchInput?.addEventListener('input', renderFeed);
    ratingFilter?.addEventListener('change', renderFeed);
    periodFilter?.addEventListener('change', renderFeed);

    // Report modal single-choice group
    document.querySelectorAll('[data-single-group="reportReason"] button').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-single-group="reportReason"] button').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });

    // Card actions (send reply, start edit, cancel edit, report)
    feedEl?.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-action]');
        if (!btn) return;

        const id = Number(btn.dataset.id);
        const action = btn.dataset.action;
        const review = reviews.find((r) => r.id === id);
        if (!review) return;

        if (action === 'send-reply') {
            const input = feedEl.querySelector(`[data-reply-input="${id}"]`);
            const text = input?.value.trim() || '';
            if (!text) {
                input?.focus();
                input?.classList.add('is-invalid-reply');
                return;
            }

            if (review.status === 'unreplied') {
                stats.unreplied = Math.max(0, stats.unreplied - 1);
                stats.replied += 1;
            }
            review.status = 'replied';
            review.reply = text;
            review.reply_time = 'Baru saja';
            editingId = null;
            renderFeed();
        } else if (action === 'start-edit') {
            editingId = id;
            renderFeed();
            const input = feedEl.querySelector(`[data-reply-input="${id}"]`);
            input?.focus();
        } else if (action === 'cancel-edit') {
            editingId = null;
            renderFeed();
        } else if (action === 'report') {
            document.getElementById('reportReviewId').value = String(id);
            document.getElementById('reportReviewNote').value = '';
            reportModal?.show();
        }
    });

    // Clear validation outline on typing
    feedEl?.addEventListener('input', (event) => {
        if (event.target.matches('.owner-reply-input')) {
            event.target.classList.remove('is-invalid-reply');
        }
    });

    // Submit report modal
    document.getElementById('reportReviewForm')?.addEventListener('submit', (event) => {
        event.preventDefault();
        const id = Number(document.getElementById('reportReviewId')?.value);
        const review = reviews.find((r) => r.id === id);
        if (!review) return;

        const reason = document.querySelector('[data-single-group="reportReason"] .active')?.dataset.value || 'Spam';
        if (review.status === 'unreplied') {
            stats.unreplied = Math.max(0, stats.unreplied - 1);
        } else if (review.status === 'replied') {
            stats.replied = Math.max(0, stats.replied - 1);
        }
        if (review.status !== 'reported') {
            stats.reported += 1;
        }
        review.status = 'reported';
        review.report_reason = reason;
        editingId = null;

        reportModal?.hide();
        renderFeed();
    });

    renderFeed();

    fetch('/api/v1/owner/reviews?per_page=50', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    }).then(async (response) => {
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.error?.message || 'Review gagal dimuat.');
        reviews = (result.data?.items || []).map((item, index) => {
            const author = item.reviewer_name || 'Anonim';
            const initials = author.split(/\s+/).filter(Boolean).map((part) => part[0]).slice(0, 2).join('').toUpperCase() || 'AN';
            const hasReply = Boolean(item.owner_reply);
            return {
                id: index + 1,
                public_id: item.public_id,
                cafe_name: item.cafe_name,
                initials,
                avatar_class: ['avatar-tan', 'avatar-slate', 'avatar-taupe', 'avatar-cocoa'][index % 4],
                author,
                date: new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(item.created_at)),
                order_item: '',
                rating: Number(item.rating),
                status: item.status === 'reported' ? 'reported' : hasReply ? 'replied' : 'unreplied',
                comment: item.comment || '',
                reply: item.owner_reply || null,
                reply_time: null,
                report_reason: null,
                period: 'all',
            };
        });
        renderFeed();
    }).catch((error) => console.error(error));

    fetch('/api/v1/owner/dashboard', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    }).then(async (response) => {
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.error?.message || 'Ringkasan review gagal dimuat.');
        const data = result.data;
        const summary = data.review_summary || {};
        stats.total = Number(summary.total || 0);
        stats.unreplied = Number(summary.unreplied || 0);
        stats.replied = Number(summary.replied || 0);
        stats.reported = Number(summary.reported || 0);
        syncCounters();
        const average = document.getElementById('statAverageRating');
        const averageTotal = document.getElementById('statAverageTotal');
        const thisWeek = document.getElementById('statReviewsThisWeek');
        const cafes = document.getElementById('statOwnedCafes');
        if (average) average.textContent = Number(summary.average_rating || 0).toFixed(1);
        if (averageTotal) averageTotal.textContent = `Dari ${stats.total} ulasan`;
        if (thisWeek) thisWeek.textContent = `${Number(summary.this_week || 0)} review minggu ini`;
        if (cafes) cafes.textContent = String(data.cafes || 0);
        const ratingValue = Number(summary.average_rating || 0);
        const ratingHero = document.getElementById('reviewAvgRating');
        const ratingStars = document.getElementById('reviewRatingStars');
        const ratingTotal = document.getElementById('reviewRatingTotal');
        if (ratingHero) ratingHero.textContent = ratingValue.toFixed(1);
        if (ratingStars) {
            ratingStars.setAttribute('aria-label', `${ratingValue.toFixed(1)} dari 5 bintang`);
            ratingStars.innerHTML = renderStars(Math.round(ratingValue));
        }
        if (ratingTotal) ratingTotal.textContent = `Dari ${stats.total} ulasan`;
        (data.rating_breakdown || []).forEach((item) => {
            const fill = document.getElementById(`ratingBarFill${item.star}`);
            const count = document.getElementById(`ratingBarCount${item.star}`);
            if (fill) fill.style.width = `${Number(item.percent || 0)}%`;
            if (count) count.textContent = String(item.count || 0);
        });
    }).catch((error) => console.error(error));
});
