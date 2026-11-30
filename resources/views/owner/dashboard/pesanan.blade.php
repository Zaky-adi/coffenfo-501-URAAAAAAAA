@extends('layouts.owner')

@section('title', 'Pesanan Masuk')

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
                    <span class="crumb-active">Pesanan Masuk</span>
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
            {{-- PAGE TITLE & EXPORT --}}
            <div class="owner-page-head">
                <div>
                    <div class="owner-title-row">
                        <h1>Kelola Pesanan Masuk</h1>
                        <span class="owner-status-pill">
                            <span class="dot"></span>
                            Online &middot; Menerima Pesanan
                        </span>
                    </div>
                    <p class="owner-subtitle">Pantau, konfirmasi, dan selesaikan pesanan cafe dalam satu tempat.</p>
                </div>

                <button type="button" class="btn-export-report" id="exportOrdersBtn">
                    <i class="bi bi-download"></i>
                    <span>Ekspor Laporan</span>
                </button>
            </div>

            {{-- 4 KPI STAT CARDS --}}
            <div class="row g-3 g-xl-4 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="owner-stat-card">
                        <div class="owner-stat-top">
                            <span class="owner-stat-label">Pesanan Baru</span>
                            <span class="owner-stat-icon icon-amber">
                                <i class="bi bi-bag"></i>
                            </span>
                        </div>
                        <div class="owner-stat-value" id="statPendingOrders">3</div>
                        <div class="owner-stat-note is-muted">Perlu dikonfirmasi</div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="owner-stat-card">
                        <div class="owner-stat-top">
                            <span class="owner-stat-label">Sedang Diproses</span>
                            <span class="owner-stat-icon icon-blue">
                                <i class="bi bi-cup-hot"></i>
                            </span>
                        </div>
                        <div class="owner-stat-value" id="statProcessingOrders">5</div>
                        <div class="owner-stat-note is-muted">Dalam antrean dapur</div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="owner-stat-card">
                        <div class="owner-stat-top">
                            <span class="owner-stat-label">Selesai Hari Ini</span>
                            <span class="owner-stat-icon icon-green">
                                <i class="bi bi-check-circle"></i>
                            </span>
                        </div>
                        <div class="owner-stat-value" id="statDoneOrders">{{ $baseMetrics['done_today'] }}</div>
                        <div class="owner-stat-note is-muted">Pesanan telah disajikan</div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="owner-stat-card">
                        <div class="owner-stat-top">
                            <span class="owner-stat-label">Total Pendapatan</span>
                            <span class="owner-stat-icon icon-green">
                                <i class="bi bi-wallet2"></i>
                            </span>
                        </div>
                        <div class="owner-stat-value" id="statOrdersRevenue">Rp 2.450.000</div>
                        <div class="owner-stat-note is-muted">Pendapatan hari ini</div>
                    </article>
                </div>
            </div>

            {{-- ALERT BANNER --}}
            <div class="owner-alert-banner" id="ordersPendingBanner">
                <div class="owner-alert-text">
                    <i class="bi bi-bell"></i>
                    <span>
                        Ada <strong id="bannerPendingCount">3</strong> pesanan baru menunggu konfirmasi.
                        Terima pesanan agar segera masuk ke antrean dapur.
                    </span>
                </div>
                <button type="button" class="owner-alert-link border-0 bg-transparent p-0" id="viewNewOrdersBtn">
                    Lihat pesanan baru &rarr;
                </button>
            </div>

            {{-- DAFTAR PESANAN CARD --}}
            <section class="owner-table-card" id="daftarPesananCard">
                {{-- CARD HEADER --}}
                <div class="owner-orders-card-head">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h5 class="mb-0 fw-bold">Daftar Pesanan</h5>
                        <span class="owner-count-pill" id="ordersHeaderCount">{{ $baseMetrics['total_count'] }} pesanan</span>
                    </div>

                    <div class="owner-sync-meta">
                        <span class="owner-sync-dot"></span>
                        <span>Diperbarui otomatis &middot; <span id="ordersSyncTime">14:35:06</span></span>
                        <button type="button" class="owner-refresh-btn" id="refreshOrdersBtn" aria-label="Segarkan daftar pesanan">
                            <i class="bi bi-arrow-clockwise"></i>
                        </button>
                    </div>
                </div>

                {{-- STATUS TABS --}}
                <div class="owner-orders-tabs" id="ordersStatusTabs" role="tablist">
                    <button type="button" class="owner-order-tab active" data-order-tab="all">
                        Semua Pesanan <span class="tab-badge is-dark" id="orderTabAll">{{ $baseMetrics['total_count'] }}</span>
                    </button>
                    <button type="button" class="owner-order-tab" data-order-tab="pending">
                        Menunggu <span class="tab-badge is-amber" id="orderTabPending">3</span>
                    </button>
                    <button type="button" class="owner-order-tab" data-order-tab="processing">
                        Diproses <span class="tab-badge is-blue" id="orderTabProcessing">5</span>
                    </button>
                    <button type="button" class="owner-order-tab" data-order-tab="done">
                        Selesai
                    </button>
                    <button type="button" class="owner-order-tab" data-order-tab="cancelled">
                        Dibatalkan
                    </button>
                </div>

                {{-- TOOLBAR --}}
                <div class="owner-orders-toolbar">
                    <div class="owner-orders-search">
                        <i class="bi bi-search"></i>
                        <input type="text"
                               id="ordersSearchInput"
                               class="form-control"
                               placeholder="Cari ID pesanan atau pelanggan...">
                    </div>

                    <div class="owner-orders-selects">
                        <select id="ordersTypeFilter" class="form-select owner-toolbar-select" aria-label="Filter tipe order">
                            <option value="all" selected>Semua tipe</option>
                            <option value="Dine-in">Dine-in</option>
                            <option value="Takeaway">Takeaway</option>
                        </select>

                        <select id="ordersDateFilter" class="form-select owner-toolbar-select" aria-label="Filter tanggal">
                            <option value="today" selected>Hari ini, 10 Nov</option>
                            <option value="all">Semua tanggal</option>
                        </select>

                        <select id="ordersSortFilter" class="form-select owner-toolbar-select" aria-label="Urutkan pesanan">
                            <option value="newest" selected>Terbaru</option>
                            <option value="oldest">Terlama</option>
                            <option value="highest">Total tertinggi</option>
                        </select>
                    </div>
                </div>

                {{-- DESKTOP / TABLET TABLE --}}
                <div class="table-responsive d-none d-md-block">
                    <table class="table owner-orders-full-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>ID Pesanan</th>
                                <th>Nama Pelanggan</th>
                                <th>Tipe Order &amp; Meja</th>
                                <th>Rincian Menu</th>
                                <th>Total Bayar &amp; Metode</th>
                                <th>Status</th>
                                <th class="text-end">Aksi Real-time</th>
                            </tr>
                        </thead>
                        <tbody id="ordersTableBody">
                            {{-- Rendered by owner-pesanan.js --}}
                        </tbody>
                    </table>
                </div>

                {{-- MOBILE STACKED CARDS (< 768px) --}}
                <div class="d-md-none owner-orders-mobile-list" id="ordersMobileList">
                    {{-- Rendered by owner-pesanan.js --}}
                </div>

                {{-- FOOTER & PAGINATION --}}
                <div class="owner-table-footer">
                    <small id="ordersShowingInfo">Menampilkan 1&ndash;10 dari 36 pesanan</small>

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <div class="owner-pagination" id="ordersPagination"></div>

                        <select id="ordersPerPage" class="form-select owner-perpage-select" aria-label="Jumlah per halaman">
                            <option value="10" selected>10 / halaman</option>
                            <option value="5">5 / halaman</option>
                            <option value="20">20 / halaman</option>
                        </select>
                    </div>
                </div>
            </section>
        </div>
    </main>
</div>

<script id="ownerOrdersInitialData" type="application/json">@json(['orders' => $orders, 'baseMetrics' => $baseMetrics])</script>

{{-- MODAL: TOLAK / BATALKAN PESANAN --}}
<div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-labelledby="cancelOrderTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered owner-bean-dialog">
        <div class="modal-content owner-bean-modal">
            <form id="cancelOrderForm">
                <input type="hidden" id="cancelOrderId">
                <div class="owner-bean-modal-head">
                    <div>
                        <h4 id="cancelOrderTitle">Tolak / Batalkan Pesanan</h4>
                        <p id="cancelOrderSubtitle">Pilih alasan pembatalan untuk pelanggan</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="owner-bean-form-group">
                    <label>Alasan pembatalan</label>
                    <div class="owner-choice-pills owner-choice-2" data-single-group="cancelReason">
                        <button type="button" class="owner-choice-pill active" data-value="Stok bahan habis">Stok bahan habis</button>
                        <button type="button" class="owner-choice-pill" data-value="Antrean dapur penuh">Antrean dapur penuh</button>
                        <button type="button" class="owner-choice-pill" data-value="Dibatalkan pelanggan">Dibatalkan pelanggan</button>
                        <button type="button" class="owner-choice-pill" data-value="Cafe segera tutup">Cafe segera tutup</button>
                    </div>
                </div>

                <button type="submit" class="btn-owner-danger-full">Konfirmasi Pembatalan</button>
            </form>
        </div>
    </div>
</div>

{{-- MODAL: LIHAT STRUK / DETAIL PESANAN --}}
<div class="modal fade" id="orderDetailModal" tabindex="-1" aria-labelledby="orderDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered owner-bean-dialog">
        <div class="modal-content owner-bean-modal">
            <div class="owner-bean-modal-head">
                <div>
                    <h4 id="orderDetailTitle">Detail Pesanan</h4>
                    <p id="orderDetailSubtitle">Ringkasan transaksi pelanggan</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="owner-receipt-box" id="orderDetailBody"></div>

            <div class="d-flex gap-2 mt-3">
                <button type="button" class="btn-owner-outline flex-fill justify-content-center" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn-owner-green flex-fill justify-content-center" id="printReceiptBtn">
                    <i class="bi bi-printer"></i>
                    <span>Cetak Struk</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/owner-pesanan.js') }}"></script>
@endpush
