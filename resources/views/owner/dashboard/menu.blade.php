@extends('layouts.owner')

@section('title', 'Katalog Menu Digital')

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
                    <span class="crumb-active">Katalog Menu Digital</span>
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
            {{-- PAGE TITLE & ACTIONS --}}
            <div class="owner-page-head">
                <div>
                    <div class="owner-title-row">
                        <h1>Katalog Menu Digital</h1>
                    </div>
                    <p class="owner-subtitle">Kelola menu yang tampil di profil cafe dan halaman pemesanan pelanggan</p>
                </div>

                <div class="owner-head-actions">
                    <button type="button" class="btn-owner-outline" id="openQrModalBtn">
                        <i class="bi bi-qr-code"></i>
                        <span>Lihat Menu QR</span>
                    </button>
                    <button type="button" class="btn-owner-green" id="openAddMenuModalBtn">
                        <i class="bi bi-plus-lg"></i>
                        <span>Tambah Menu</span>
                    </button>
                </div>
            </div>

            {{-- CATEGORY PILLS & SEARCH TOOLBAR --}}
            <div class="owner-menu-toolbar mb-4">
                <div class="owner-menu-pills" id="menuCategoryPills" role="tablist" aria-label="Filter kategori menu">
                    <button type="button" class="owner-filter-pill active" data-menu-category="all">
                        Semua &middot; <span id="menuCountAll">{{ $categoryCounts['all'] }}</span>
                    </button>
                    <button type="button" class="owner-filter-pill" data-menu-category="Kopi">
                        Kopi &middot; <span id="menuCountKopi">{{ $categoryCounts['Kopi'] }}</span>
                    </button>
                    <button type="button" class="owner-filter-pill" data-menu-category="Non-kopi">
                        Non-kopi &middot; <span id="menuCountNonKopi">{{ $categoryCounts['Non-kopi'] }}</span>
                    </button>
                    <button type="button" class="owner-filter-pill" data-menu-category="Makanan">
                        Makanan &middot; <span id="menuCountMakanan">{{ $categoryCounts['Makanan'] }}</span>
                    </button>
                    <button type="button" class="owner-filter-pill" data-menu-category="Camilan">
                        Camilan &middot; <span id="menuCountCamilan">{{ $categoryCounts['Camilan'] }}</span>
                    </button>
                </div>

                <div class="owner-menu-search">
                    <i class="bi bi-search"></i>
                    <input type="text"
                           id="menuSearchInput"
                           class="form-control"
                           placeholder="Cari nama menu...">
                </div>
            </div>

            {{-- MENU CARDS GRID --}}
            <div class="owner-menu-grid" id="ownerMenuGrid">
                {{-- Rendered by owner-menu.js --}}
            </div>
        </div>
    </main>
</div>

<script id="ownerMenuInitialData" type="application/json">@json(['menus' => $menus, 'categoryCounts' => $categoryCounts, 'cafeName' => $cafeName])</script>

{{-- MODAL: TAMBAH / EDIT MENU --}}
<div class="modal fade" id="menuFormModal" tabindex="-1" aria-labelledby="menuModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable owner-bean-dialog">
        <div class="modal-content owner-bean-modal">
            <form id="menuItemForm">
                <input type="hidden" id="menuItemId">
                <div class="owner-bean-modal-head">
                    <div>
                        <h4 id="menuModalTitle">Tambah Menu</h4>
                        <p id="menuModalSubtitle">Tambahkan item baru ke katalog menu digital cafe</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="owner-bean-form-group">
                    <label for="menuItemName">Nama Menu</label>
                    <input type="text" id="menuItemName" class="form-control owner-field-input" placeholder="Contoh: Kopi Susu Gula Aren" required>
                </div>

                <div class="owner-bean-form-group">
                    <label for="menuItemDesc">Deskripsi Singkat</label>
                    <input type="text" id="menuItemDesc" class="form-control owner-field-input" placeholder="Contoh: Espresso, susu segar, gula aren" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6">
                        <label for="menuItemPrice" class="owner-field-label">Harga (Rp)</label>
                        <input type="number" id="menuItemPrice" class="form-control owner-field-input" min="1000" step="500" placeholder="28000" required>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="menuItemTone" class="owner-field-label">Warna Kartu</label>
                        <select id="menuItemTone" class="form-select owner-field-input">
                            <option value="tone-espresso">Espresso Gelap</option>
                            <option value="tone-sand">Krem Latte</option>
                            <option value="tone-roast">Cokelat Roast</option>
                            <option value="tone-sage">Matcha Sage</option>
                            <option value="tone-pastry">Karamel Pastry</option>
                            <option value="tone-gold">Emas Renyah</option>
                            <option value="tone-biscuit">Biskuit Hangat</option>
                            <option value="tone-cocoa">Cokelat Pekat</option>
                        </select>
                    </div>
                </div>

                <div class="owner-bean-form-group">
                    <label>Kategori</label>
                    <div class="owner-choice-pills owner-choice-4" data-single-group="menuCategory">
                        <button type="button" class="owner-choice-pill active" data-value="Kopi">Kopi</button>
                        <button type="button" class="owner-choice-pill" data-value="Non-kopi">Non-kopi</button>
                        <button type="button" class="owner-choice-pill" data-value="Makanan">Makanan</button>
                        <button type="button" class="owner-choice-pill" data-value="Camilan">Camilan</button>
                    </div>
                </div>

                <div class="owner-bean-form-group">
                    <label for="menuItemPhotoInput">Foto Menu (Opsional)</label>
                    <input type="file" id="menuItemPhotoInput" class="form-control owner-field-input" accept="image/png,image/jpeg">
                </div>

                <div class="owner-status-toggle-row mb-3">
                    <div>
                        <strong>Tersedia untuk dipesan</strong>
                        <small>Nonaktifkan sementara jika stok menu sedang habis.</small>
                    </div>
                    <label class="owner-switch" aria-label="Status ketersediaan menu">
                        <input type="checkbox" id="menuItemAvailable" checked>
                        <span class="owner-switch-slider"></span>
                    </label>
                </div>

                <button type="submit" class="btn-owner-espresso" id="menuModalSubmitBtn">Simpan Menu</button>
            </form>
        </div>
    </div>
</div>

{{-- MODAL: LIHAT MENU QR --}}
<div class="modal fade" id="menuQrModal" tabindex="-1" aria-labelledby="menuQrTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered owner-success-dialog">
        <div class="modal-content owner-bean-modal text-center">
            <div class="owner-bean-modal-head text-start">
                <div>
                    <h4 id="menuQrTitle">Menu QR Digital</h4>
                    <p>{{ $cafeName }}</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="owner-qr-preview-box mb-3">
                <svg viewBox="0 0 120 120" class="owner-qr-svg" aria-label="QR Code Menu Cafe">
                    <rect width="120" height="120" rx="10" fill="#ffffff"/>
                    <rect x="12" y="12" width="28" height="28" rx="4" fill="none" stroke="#2d1b10" stroke-width="5"/>
                    <rect x="20" y="20" width="12" height="12" rx="2" fill="#2d1b10"/>
                    <rect x="80" y="12" width="28" height="28" rx="4" fill="none" stroke="#2d1b10" stroke-width="5"/>
                    <rect x="88" y="20" width="12" height="12" rx="2" fill="#2d1b10"/>
                    <rect x="12" y="80" width="28" height="28" rx="4" fill="none" stroke="#2d1b10" stroke-width="5"/>
                    <rect x="20" y="88" width="12" height="12" rx="2" fill="#2d1b10"/>
                    <path d="M50 14h8v8h-8zm16 0h6v14h-6zm-16 16h10v8H50zm0 18h8v14h-8zm14 6h14v8H64zm-46 0h8v14h-8zm16 6h10v8H34zm52-6h18v8H86zm0 16h10v14H86zm14 8h8v16h-8zm-34 6h14v8H66zm-16 10h12v14H50zm18 10h12v10H68zm18 4h14v10H86z" fill="#2d1b10"/>
                </svg>
                <div class="small fw-semibold mt-2">Scan untuk membuka menu meja</div>
                <code class="small text-muted" id="menuQrLink">https://coffenfo.id/menu/grind-now-coffe-bar</code>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn-owner-outline flex-fill justify-content-center" id="copyQrLinkBtn">
                    <i class="bi bi-clipboard"></i>
                    <span>Salin Tautan</span>
                </button>
                <button type="button" class="btn-owner-green flex-fill justify-content-center" id="printQrBtn">
                    <i class="bi bi-printer"></i>
                    <span>Cetak QR</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/owner-menu.js') }}"></script>
@endpush
