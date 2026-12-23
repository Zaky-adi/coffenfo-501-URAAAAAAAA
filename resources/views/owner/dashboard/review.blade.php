@extends('layouts.owner')

@section('title', 'Moderasi Review')

@section('content')
<div class="admin-shell">
    {{-- OWNER SIDEBAR --}}
    @include('owner.partials.sidebar')

    {{-- MAIN --}}
    <main class="owner-main">
        {{-- TOP BREADCRUMB HEADER --}}
        <header class="owner-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn sidebar-toggle d-lg-none" id="sidebarToggle" type="button" aria-label="Buka navigasi">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <nav class="owner-breadcrumb" aria-label="Breadcrumb">
                    <span class="crumb-muted">Workspace</span>
                    <span class="crumb-sep">&rsaquo;</span>
                    <span class="crumb-active">Moderasi Review</span>
                </nav>
            </div>

            <div class="owner-topbar-meta">
                <span class="owner-timestamp">
                    <i class="bi bi-clock"></i>
                    <span>{{ $timestamp }}</span>
                </span>
                <button class="btn owner-notif-btn" id="notificationButton" type="button" aria-label="Notifikasi">
                    <i class="bi bi-bell"></i>
                </button>
            </div>
        </header>

        {{-- CONTENT --}}
        <div class="owner-content container-fluid">
            {{-- PAGE TITLE & PERIOD FILTER --}}
            <div class="owner-page-head">
                <div>
                    <div class="owner-title-row">
                        <h1>Moderasi Review</h1>
                    </div>
                    <p class="owner-subtitle">Balas dan kelola review pelanggan untuk {{ $cafeName }}</p>
                </div>

                <div class="owner-period-wrap">
                    <i class="bi bi-calendar3"></i>
                    <select id="reviewPeriodFilter" class="owner-period-select" aria-label="Periode review">
                        <option value="30d" selected>30 hari terakhir</option>
                        <option value="7d">7 hari terakhir</option>
                        <option value="all">Semua waktu</option>
                    </select>
                </div>
            </div>

            {{-- KPI STAT CARDS --}}
            <div class="row g-3 g-xl-4 mb-4">
                <div class="col-12 col-sm-6 col-xl">
                    <article class="owner-stat-card">
                        <div class="owner-stat-top">
                            <span class="owner-stat-label">Total Review</span>
                            <span class="owner-stat-icon icon-amber">
                                <i class="bi bi-chat-square-text"></i>
                            </span>
                        </div>
                        <div class="owner-stat-value" id="statTotalReview">{{ $summaryStats['total'] }}</div>
                        <div class="owner-stat-note is-positive" id="statReviewsThisWeek">{{ $summaryStats['this_week'] }} review minggu ini</div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-xl">
                    <article class="owner-stat-card">
                        <div class="owner-stat-top">
                            <span class="owner-stat-label">Rating Rata-rata</span>
                            <span class="owner-stat-icon icon-gold">
                                <i class="bi bi-star"></i>
                            </span>
                        </div>
                        <div class="owner-stat-value" id="statAverageRating">{{ $summaryStats['avg_rating'] }}</div>
                        <div class="owner-stat-note is-muted" id="statAverageTotal">Dari {{ $summaryStats['total'] }} ulasan</div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-xl">
                    <article class="owner-stat-card">
                        <div class="owner-stat-top">
                            <span class="owner-stat-label">Belum Dibalas</span>
                            <span class="owner-stat-icon icon-gold">
                                <i class="bi bi-reply"></i>
                            </span>
                        </div>
                        <div class="owner-stat-value" id="statUnreplied">{{ $summaryStats['unreplied'] }}</div>
                        <div class="owner-stat-note is-warning">Balas agar pelanggan merasa dihargai</div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-xl">
                    <article class="owner-stat-card">
                        <div class="owner-stat-top">
                            <span class="owner-stat-label">Dilaporkan ke Admin</span>
                            <span class="owner-stat-icon icon-rose">
                                <i class="bi bi-flag"></i>
                            </span>
                        </div>
                        <div class="owner-stat-value" id="statReported">{{ $summaryStats['reported'] }}</div>
                        <div class="owner-stat-note is-danger">Menunggu peninjauan</div>
                    </article>
                </div>
                <div class="col-12 col-sm-6 col-xl">
                    <article class="owner-stat-card">
                        <div class="owner-stat-top">
                            <span class="owner-stat-label">Kafe Dimiliki</span>
                            <span class="owner-stat-icon icon-amber">
                                <i class="bi bi-shop"></i>
                            </span>
                        </div>
                        <div class="owner-stat-value" id="statOwnedCafes">{{ $summaryStats['cafes'] }}</div>
                        <div class="owner-stat-note is-muted">Total kafe terdaftar</div>
                    </article>
                </div>
            </div>

            {{-- FILTER & SEARCH TOOLBAR --}}
            <div class="owner-review-toolbar mb-3">
                <div class="owner-review-tabs" id="reviewStatusTabs" role="tablist" aria-label="Filter status review">
                    <button type="button" class="owner-filter-pill active" data-review-tab="all">
                        Semua &middot; <span id="tabCountAll">{{ $summaryStats['total'] }}</span>
                    </button>
                    <button type="button" class="owner-filter-pill" data-review-tab="unreplied">
                        Belum dibalas &middot; <span id="tabCountUnreplied">{{ $summaryStats['unreplied'] }}</span>
                    </button>
                    <button type="button" class="owner-filter-pill" data-review-tab="replied">
                        Sudah dibalas &middot; <span id="tabCountReplied">{{ $summaryStats['replied'] }}</span>
                    </button>
                    <button type="button" class="owner-filter-pill" data-review-tab="reported">
                        Dilaporkan &middot; <span id="tabCountReported">{{ $summaryStats['reported'] }}</span>
                    </button>
                </div>

                <div class="owner-review-filters">
                    <div class="owner-review-search">
                        <i class="bi bi-search"></i>
                        <input type="text"
                               id="reviewSearchInput"
                               class="form-control"
                               placeholder="Cari nama atau isi review...">
                    </div>

                    <select id="reviewRatingFilter" class="form-select owner-toolbar-select" aria-label="Filter rating">
                        <option value="all" selected>Semua rating</option>
                        <option value="5">5 Bintang</option>
                        <option value="4">4 Bintang</option>
                        <option value="3">3 Bintang</option>
                        <option value="2">2 Bintang</option>
                        <option value="1">1 Bintang</option>
                    </select>
                </div>
            </div>

            {{-- 2-COLUMN CONTENT: REVIEW FEED (LEFT) + RATING SUMMARY (RIGHT) --}}
            <div class="row g-3 g-xl-4 align-items-start">
                <div class="col-12 col-xl-8 order-2 order-xl-1">
                    <div class="owner-review-feed" id="ownerReviewFeed">
                        {{-- Rendered by owner-review.js --}}
                    </div>
                </div>

                <div class="col-12 col-xl-4 order-1 order-xl-2">
                    <aside class="owner-card owner-rating-summary-card">
                        <div class="owner-card-head mb-3">
                            <h5>Ringkasan rating</h5>
                        </div>

                        <div class="owner-rating-hero">
                            <div class="owner-rating-big" id="reviewAvgRating">{{ $summaryStats['avg_rating'] }}</div>
                            <div>
                                <div class="owner-review-stars mb-1" id="reviewRatingStars" aria-label="{{ $summaryStats['avg_rating'] }} dari 5 bintang">
                                    <i class="bi bi-star-fill"></i>
                                    <i class="bi bi-star-fill"></i>
                                    <i class="bi bi-star-fill"></i>
                                    <i class="bi bi-star-fill"></i>
                                    <i class="bi bi-star-half"></i>
                                </div>
                                <small class="owner-rating-total" id="reviewRatingTotal">Dari {{ $summaryStats['total'] }} ulasan</small>
                            </div>
                        </div>

                        <div class="owner-rating-bars">
                            @foreach ($ratingBreakdown as $bar)
                                <div class="owner-rating-bar-row">
                                    <span class="owner-rating-star-label">{{ $bar['star'] }}<i class="bi bi-star-fill"></i></span>
                                    <div class="owner-rating-track">
                                        <div class="owner-rating-fill" id="ratingBarFill{{ $bar['star'] }}" style="width: {{ $bar['percent'] }}%;"></div>
                                    </div>
                                    <span class="owner-rating-count" id="ratingBarCount{{ $bar['star'] }}">{{ $bar['count'] }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="owner-review-tips">
                            <strong>Tips membalas review</strong>
                            <p>Balas dengan ramah dan singkat. Untuk review yang melanggar aturan, gunakan "Laporkan ke admin".</p>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </main>
</div>

<script id="ownerReviewInitialData" type="application/json">@json(['reviews' => $reviews, 'stats' => $summaryStats, 'cafeName' => $cafeName])</script>

{{-- MODAL: LAPORKAN REVIEW KE ADMIN --}}
<div class="modal fade" id="reportReviewModal" tabindex="-1" aria-labelledby="reportReviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered owner-bean-dialog">
        <div class="modal-content owner-bean-modal">
            <form id="reportReviewForm">
                <input type="hidden" id="reportReviewId">
                <div class="owner-bean-modal-head">
                    <div>
                        <h4 id="reportReviewTitle">Laporkan ke Admin</h4>
                        <p>Kirim laporan review bermasalah untuk ditinjau admin Coffenfo</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="owner-bean-form-group">
                    <label>Alasan pelaporan</label>
                    <div class="owner-choice-pills owner-choice-2" data-single-group="reportReason">
                        <button type="button" class="owner-choice-pill active" data-value="Spam / promosi eksternal">Spam / Promosi</button>
                        <button type="button" class="owner-choice-pill" data-value="Kata kasar / ujaran kebencian">Kata Kasar</button>
                        <button type="button" class="owner-choice-pill" data-value="Ulasan palsu / tidak sesuai">Ulasan Palsu</button>
                        <button type="button" class="owner-choice-pill" data-value="Konten tidak pantas">Konten Tidak Pantas</button>
                    </div>
                </div>

                <div class="owner-bean-form-group">
                    <label for="reportReviewNote">Catatan tambahan (opsional)</label>
                    <textarea id="reportReviewNote" rows="3" class="form-control owner-field-textarea" placeholder="Jelaskan alasan singkat untuk admin..."></textarea>
                </div>

                <button type="submit" class="btn-owner-danger-full">Kirim Laporan ke Admin</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/owner-review.js') }}"></script>
@endpush
