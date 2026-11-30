@extends('layouts.owner')

@section('title', 'Dashboard Overview')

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
                    <span class="crumb-active">Dashboard Overview</span>
                </nav>
            </div>

            <div class="owner-topbar-meta">
                <span class="owner-timestamp">
                    <i class="bi bi-clock"></i>
                    <span>{{ $cafeInfo['timestamp'] }}</span>
                </span>
                <button class="btn owner-notif-btn" id="notificationButton" type="button" aria-label="Notifikasi">
                    <i class="bi bi-bell"></i>
                </button>
            </div>
        </header>

        {{-- DASHBOARD CONTENT --}}
        <div class="owner-content container-fluid">
            {{-- PAGE TITLE & EXPORT --}}
            <div class="owner-page-head">
                <div>
                    <div class="owner-title-row">
                        <h1>Dashboard Overview</h1>
                        <span class="owner-status-pill">
                            <span class="dot"></span>
                            {{ $cafeInfo['status_label'] }}
                        </span>
                    </div>
                    <p class="owner-subtitle">Ringkasan performa {{ $cafeInfo['name'] }} hari ini</p>
                </div>

                <button type="button" class="btn-export-report" id="exportReportBtn">
                    <i class="bi bi-download"></i>
                    <span>Ekspor Laporan</span>
                </button>
            </div>

            {{-- 4 KPI STAT CARDS --}}
            <div class="row g-3 g-xl-4 mb-4">
                @foreach ($stats as $stat)
                    <div class="col-12 col-sm-6 col-xl-3">
                        <article class="owner-stat-card">
                            <div class="owner-stat-top">
                                <span class="owner-stat-label">{{ $stat['title'] }}</span>
                                <span class="owner-stat-icon {{ $stat['icon_class'] }}">
                                    <i class="bi {{ $stat['icon'] }}"></i>
                                </span>
                            </div>
                            <div class="owner-stat-value">{{ $stat['value'] }}</div>
                            <div class="owner-stat-note {{ $stat['note_class'] }}">{{ $stat['note'] }}</div>
                        </article>
                    </div>
                @endforeach
            </div>

            {{-- ALERT BANNER --}}
            <div class="owner-alert-banner">
                <div class="owner-alert-text">
                    <i class="bi bi-bell"></i>
                    <span>Ada 3 pesanan baru menunggu konfirmasi. Terima pesanan agar segera masuk ke antrean dapur.</span>
                </div>
                <a href="{{ route('owner.pesanan') }}" class="owner-alert-link">Lihat pesanan baru &rarr;</a>
            </div>

            {{-- MIDDLE ROW: REVENUE CHART + TOP MENUS --}}
            <div class="row g-3 g-xl-4 mb-4">
                <div class="col-12 col-xl-7">
                    <section class="owner-card">
                        <div class="owner-card-head">
                            <h5>Pendapatan 7 hari terakhir</h5>
                            <div class="owner-period-wrap">
                                <i class="bi bi-calendar3"></i>
                                <select id="ownerRevenuePeriod" class="owner-period-select" aria-label="Periode pendapatan">
                                    <option value="this_week" selected>Minggu ini</option>
                                    <option value="last_week">Minggu lalu</option>
                                </select>
                            </div>
                        </div>

                        <div class="owner-chart-wrap">
                            <canvas id="ownerRevenueChart" aria-label="Grafik pendapatan 7 hari terakhir"></canvas>
                        </div>
                        <script id="ownerRevenueData" type="application/json">@json($revenueChart)</script>
                    </section>
                </div>

                <div class="col-12 col-xl-5">
                    <section class="owner-card">
                        <div class="owner-card-head">
                            <h5>Menu terlaris</h5>
                        </div>

                        <div class="top-menu-list">
                            @foreach ($topMenus as $menu)
                                <div>
                                    <div class="top-menu-row">
                                        <span class="top-menu-name">{{ $menu['name'] }}</span>
                                        <span class="top-menu-sold">{{ $menu['sold'] }} terjual</span>
                                    </div>
                                    <div class="top-menu-track">
                                        <div class="top-menu-fill" style="width: {{ $menu['percent'] }}%;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                </div>
            </div>

            {{-- BOTTOM ROW: RECENT ORDERS + RECENT REVIEWS --}}
            <div class="row g-3 g-xl-4">
                <div class="col-12 col-xl-7">
                    <section class="owner-card">
                        <div class="owner-card-head">
                            <h5>Pesanan terbaru</h5>
                            <a href="{{ route('owner.pesanan') }}" class="owner-card-link">Lihat semua &rarr;</a>
                        </div>

                        <div class="table-responsive">
                            <table class="table owner-orders-table align-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Pelanggan</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentOrders as $order)
                                        <tr>
                                            <td class="owner-order-id">{{ $order['id'] }}</td>
                                            <td>{{ $order['customer'] }}</td>
                                            <td>{{ $order['total'] }}</td>
                                            <td>
                                                <span class="order-status-badge {{ $order['status_class'] }}">
                                                    <span class="dot"></span>
                                                    {{ $order['status'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <div class="col-12 col-xl-5">
                    <section class="owner-card">
                        <div class="owner-card-head">
                            <h5>Review terbaru</h5>
                            <a href="{{ route('owner.review') }}" class="owner-card-link">Moderasi &rarr;</a>
                        </div>

                        <div class="owner-review-list">
                            @foreach ($recentReviews as $review)
                                <article class="owner-review-item">
                                    <div class="owner-review-avatar {{ $review['avatar_class'] }}">{{ $review['initials'] }}</div>
                                    <div class="min-w-0">
                                        <div class="owner-review-meta">
                                            <strong>{{ $review['name'] }}</strong>
                                            <span class="owner-review-stars" aria-label="{{ $review['rating'] }} bintang">
                                                @for ($i = 0; $i < $review['rating']; $i++)
                                                    <i class="bi bi-star-fill"></i>
                                                @endfor
                                            </span>
                                        </div>
                                        <p class="owner-review-comment">{{ $review['comment'] }}</p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </main>
</div>
@endsection
