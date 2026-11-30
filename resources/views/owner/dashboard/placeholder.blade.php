@extends('layouts.owner')

@section('title', $pageTitle)

@section('content')
<div class="admin-shell">
    @include('owner.partials.sidebar')

    <main class="owner-main">
        <header class="owner-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn sidebar-toggle d-lg-none" id="sidebarToggle" type="button" aria-label="Buka navigasi">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <nav class="owner-breadcrumb" aria-label="Breadcrumb">
                    <span class="crumb-muted">Workspace</span>
                    <span class="crumb-sep">&rsaquo;</span>
                    <span class="crumb-active">{{ $pageTitle }}</span>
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

        <div class="owner-content container-fluid">
            <div class="owner-page-head">
                <div>
                    <div class="owner-title-row">
                        <h1>{{ $pageTitle }}</h1>
                    </div>
                    <p class="owner-subtitle">{{ $pageSubtitle }}</p>
                </div>

                <a href="{{ route('owner.dashboard') }}" class="btn-export-report text-decoration-none">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali ke Dashboard</span>
                </a>
            </div>

            <div class="owner-placeholder-card">
                <div class="owner-stat-icon icon-amber mx-auto mb-3">
                    <i class="bi bi-layout-text-window-reverse"></i>
                </div>
                <h5 class="fw-bold mb-2">Halaman {{ $pageTitle }} Siap Ditambahkan</h5>
                <p class="text-muted small mb-0">
                    Tambahkan view khusus untuk halaman ini di folder <code>resources/views/owner/dashboard/</code>
                    dan arahkan dari <code>OwnerDashboardController</code>.
                </p>
            </div>
        </div>
    </main>
</div>
@endsection
