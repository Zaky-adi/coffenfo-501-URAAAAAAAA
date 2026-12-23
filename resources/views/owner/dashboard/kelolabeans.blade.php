@extends('layouts.owner')

@section('title', 'Kelola Beans & Roasting')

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
                    <span class="crumb-active">Kelola Beans &amp; Roasting</span>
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
            {{-- PAGE TITLE & ADD BUTTON --}}
            <div class="owner-page-head">
                <div>
                    <div class="owner-title-row">
                        <h1>Kelola Beans &amp; Roasting</h1>
                    </div>
                    <p class="owner-subtitle">Atur beans, tingkat roasting, dan stok yang tampil di profil cafe Anda</p>
                </div>

                <button type="button" class="btn-owner-green" id="openAddBeanModalBtn">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Beans</span>
                </button>
            </div>

            {{-- 3 STAT CARDS --}}
            <div class="row g-3 g-xl-4 mb-4">
                <div class="col-12 col-md-4">
                    <article class="owner-stat-card">
                        <div class="owner-stat-top">
                            <span class="owner-stat-label">Beans Aktif</span>
                            <span class="owner-stat-icon icon-amber">
                                <i class="bi bi-cup-hot"></i>
                            </span>
                        </div>
                        <div class="owner-stat-value" id="statActiveBeans">6</div>
                        <div class="owner-stat-note is-muted">Tampil di profil cafe</div>
                    </article>
                </div>

                <div class="col-12 col-md-4">
                    <article class="owner-stat-card">
                        <div class="owner-stat-top">
                            <span class="owner-stat-label">Single Origin</span>
                            <span class="owner-stat-icon icon-green">
                                <i class="bi bi-fire"></i>
                            </span>
                        </div>
                        <div class="owner-stat-value" id="statSingleOrigin">5</div>
                        <div class="owner-stat-note is-muted" id="statBlendNote">1 blend house</div>
                    </article>
                </div>

                <div class="col-12 col-md-4">
                    <article class="owner-stat-card">
                        <div class="owner-stat-top">
                            <span class="owner-stat-label">Stok Menipis</span>
                            <span class="owner-stat-icon icon-gold">
                                <i class="bi bi-exclamation-triangle"></i>
                            </span>
                        </div>
                        <div class="owner-stat-value" id="statLowStock">2</div>
                        <div class="owner-stat-note is-warning">Perlu dipesan ulang</div>
                    </article>
                </div>
            </div>

            {{-- FILTER & SEARCH TOOLBAR --}}
            <div class="owner-beans-toolbar mb-3">
                <div class="owner-beans-search">
                    <i class="bi bi-search"></i>
                    <input type="text"
                           id="beansSearchInput"
                           class="form-control"
                           placeholder="Cari nama beans atau asal...">
                </div>

                <div class="owner-beans-pills" id="beansStockFilters">
                    <button type="button" class="owner-filter-pill active" data-stock-filter="all">
                        Semua &middot; <span data-count-all>6</span>
                    </button>
                    <button type="button" class="owner-filter-pill" data-stock-filter="Tersedia">
                        Tersedia &middot; <span data-count-tersedia>3</span>
                    </button>
                    <button type="button" class="owner-filter-pill" data-stock-filter="Menipis">
                        Menipis &middot; <span data-count-menipis>2</span>
                    </button>
                    <button type="button" class="owner-filter-pill" data-stock-filter="Habis">
                        Habis &middot; <span data-count-habis>1</span>
                    </button>
                </div>

                <div class="owner-beans-selects">
                    <select id="beansRoastFilter" class="form-select owner-toolbar-select" aria-label="Filter tingkat roasting">
                        <option value="all" selected>Semua roasting</option>
                        <option value="Light">Light</option>
                        <option value="Medium">Medium</option>
                        <option value="Dark">Dark</option>
                    </select>

                    <select id="beansProcessFilter" class="form-select owner-toolbar-select" aria-label="Filter proses">
                        <option value="all" selected>Semua proses</option>
                        <option value="Natural">Natural</option>
                        <option value="Washed">Washed</option>
                        <option value="Honey">Honey</option>
                        <option value="Anaerobic">Anaerobic</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>
            </div>

            {{-- TABLE CARD --}}
            <section class="owner-table-card">
                <div class="table-responsive">
                    <table class="table owner-beans-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="owner-col-check">
                                    <input type="checkbox" class="owner-checkbox" id="beansCheckAll" aria-label="Pilih semua beans">
                                </th>
                                <th>Nama Beans</th>
                                <th>Kafe</th>
                                <th>Asal</th>
                                <th>Proses</th>
                                <th>Tingkat Roasting</th>
                                <th>Cita Rasa</th>
                                <th>Stok</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="beansTableBody">
                            {{-- Rendered by owner-beans.js using initial JSON payload --}}
                        </tbody>
                    </table>
                </div>

                <div class="owner-table-footer">
                    <small id="beansShowingInfo">Menampilkan 1&ndash;6 dari 6 beans</small>
                    <div class="owner-pagination" id="beansPagination">
                        <button type="button" class="owner-page-btn" data-page="prev" aria-label="Sebelumnya">&lsaquo;</button>
                        <button type="button" class="owner-page-btn active" data-page="1">1</button>
                        <button type="button" class="owner-page-btn" data-page="2">2</button>
                        <button type="button" class="owner-page-btn" data-page="3">3</button>
                        <button type="button" class="owner-page-btn" data-page="next" aria-label="Berikutnya">&rsaquo;</button>
                    </div>
                </div>
            </section>
        </div>
    </main>
</div>

<script id="ownerBeansInitialData" type="application/json">@json($beans)</script>

{{-- MODAL: TAMBAHKAN BEANS --}}
<div class="modal fade" id="addBeanModal" tabindex="-1" aria-labelledby="addBeanTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable owner-bean-dialog">
        <div class="modal-content owner-bean-modal">
            <form id="addBeanForm">
                <div class="owner-bean-modal-head">
                    <div>
                        <h4 id="addBeanTitle">Tambahkan Beans</h4>
                        <p>Beans baru langsung aktif dan tampil di profil kafe.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <small id="addBeanStatus" class="text-success-emphasis d-block mb-3" role="status" aria-live="polite" hidden></small>

                <div class="owner-bean-form-group">
                    <label for="addBeanCafe">Kafe</label>
                    <select id="addBeanCafe" class="form-select owner-field-input" required>
                        @foreach($cafes as $cafe)
                            <option value="{{ $cafe->public_id }}">{{ $cafe->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="owner-bean-form-group">
                    <label for="addBeanType">Jenis beans</label>
                    <select id="addBeanType" class="form-select owner-field-input" required>
                        @foreach($beanTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="owner-bean-form-group">
                    <label for="addBeanName">Nama Beans</label>
                    <div class="owner-counted-input">
                        <input type="text" id="addBeanName" maxlength="120" placeholder="Contoh: Gayo Wine Process" required>
                        <span class="char-counter" data-counter-for="addBeanName">0 / 120</span>
                    </div>
                </div>

                <div class="owner-bean-form-group">
                    <label for="addBeanOrigin">Asal</label>
                    <div class="owner-counted-input">
                        <input type="text" id="addBeanOrigin" maxlength="120" placeholder="Contoh: Gayo, Aceh" required>
                        <span class="char-counter" data-counter-for="addBeanOrigin">0 / 120</span>
                    </div>
                </div>

                <div class="owner-bean-form-group">
                    <div class="owner-bean-option-heading"><label>Proses</label><button type="button" class="owner-bean-option-add" data-add-bean-option="processes" aria-label="Tambah proses" title="Tambah proses"><i class="bi bi-plus-lg"></i></button></div>
                    <div class="owner-choice-pills owner-choice-5" data-single-group="addProcess">
                        @foreach ($beanProcesses as $index => $process)
                            <button type="button" class="owner-choice-pill {{ $index === 0 ? 'active' : '' }}" data-id="{{ $process->id }}" data-value="{{ $process->name }}">{{ $process->name }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="owner-bean-form-group">
                    <div class="owner-bean-option-heading"><label>Tingkat roasting</label><button type="button" class="owner-bean-option-add" data-add-bean-option="roast-levels" aria-label="Tambah tingkat roasting" title="Tambah tingkat roasting"><i class="bi bi-plus-lg"></i></button></div>
                    <div class="owner-choice-pills owner-choice-3" data-single-group="addRoast">
                        @foreach ($roastLevels as $index => $roast)
                            <button type="button" class="owner-choice-pill {{ $index === 1 ? 'active' : '' }}" data-id="{{ $roast->id }}" data-value="{{ $roast->name }}">{{ $roast->name }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="owner-bean-form-group">
                    <div class="owner-bean-option-heading"><label>Cita rasa</label><button type="button" class="owner-bean-option-add" data-add-bean-option="flavor-notes" aria-label="Tambah cita rasa" title="Tambah cita rasa"><i class="bi bi-plus-lg"></i></button></div>
                    <div class="owner-choice-pills owner-choice-4" data-multi-group="addFlavor">
                        @foreach ($flavorNotes as $flavor)
                            <button type="button" class="owner-choice-pill" data-id="{{ $flavor->id }}" data-value="{{ $flavor->name }}">{{ $flavor->name }}</button>
                        @endforeach
                    </div>
                </div>

                <button type="submit" class="btn-owner-espresso">Tambahkan</button>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="addBeanOptionModal" tabindex="-1" aria-labelledby="addBeanOptionTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered owner-bean-dialog">
        <div class="modal-content owner-bean-modal">
            <form id="addBeanOptionForm">
                <div class="owner-bean-modal-head"><div><h4 id="addBeanOptionTitle">Tambah pilihan</h4><p>Pilihan baru akan tersedia untuk semua kafe.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="owner-bean-form-group"><label for="addBeanOptionName">Nama pilihan</label><input type="text" id="addBeanOptionName" class="form-control owner-field-input" required minlength="2" maxlength="60"></div>
                <button type="submit" class="btn-owner-espresso">Tambahkan</button>
            </form>
        </div>
    </div>
</div>

{{-- MODAL: EDIT DATA BEANS --}}
<div class="modal fade" id="editBeanModal" tabindex="-1" aria-labelledby="editBeanTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable owner-bean-dialog">
        <div class="modal-content owner-bean-modal">
            <form id="editBeanForm">
                <input type="hidden" id="editBeanId">
                <div class="owner-bean-modal-head">
                    <div>
                        <h4 id="editBeanTitle">Edit Data Beans</h4>
                        <p>Edit Data Beans Coffe</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="owner-bean-form-group">
                    <label for="editBeanName">Nama Beans</label>
                    <div class="owner-counted-input">
                        <input type="text" id="editBeanName" maxlength="500" required>
                        <span class="char-counter" data-counter-for="editBeanName">0 / 500</span>
                    </div>
                </div>

                <div class="owner-bean-form-group">
                    <label for="editBeanOrigin">Asal</label>
                    <div class="owner-counted-input">
                        <input type="text" id="editBeanOrigin" maxlength="500" required>
                        <span class="char-counter" data-counter-for="editBeanOrigin">0 / 500</span>
                    </div>
                </div>

                <div class="owner-bean-form-group">
                    <label>Proses</label>
                    <div class="owner-choice-pills owner-choice-5" data-single-group="editProcess">
                        @foreach (['Natural', 'Washed', 'Honey', 'Anaerobic', 'Lainnya'] as $process)
                            <button type="button" class="owner-choice-pill" data-value="{{ $process }}">{{ $process }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="owner-bean-form-group">
                    <label>Tingkat roasting</label>
                    <div class="owner-choice-pills owner-choice-3" data-single-group="editRoast">
                        @foreach (['Light', 'Medium', 'Dark'] as $roast)
                            <button type="button" class="owner-choice-pill" data-value="{{ $roast }}">{{ $roast }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="owner-bean-form-group">
                    <label>Cita rasa</label>
                    <div class="owner-choice-pills owner-choice-4" data-multi-group="editFlavor">
                        @foreach (['Herbal', 'Caramel', 'Spicy', 'Fruity', 'Chocolate', 'Nutty', 'Citrus', 'Floral'] as $flavor)
                            <button type="button" class="owner-choice-pill" data-value="{{ $flavor }}">{{ $flavor }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="owner-bean-form-group">
                    <label>Stock</label>
                    <div class="owner-stock-pills" data-single-group="editStock">
                        <button type="button" class="owner-stock-choice is-tersedia" data-value="Tersedia">
                            <span class="dot"></span>Tersedia
                        </button>
                        <button type="button" class="owner-stock-choice is-menipis" data-value="Menipis">
                            <span class="dot"></span>Menipis
                        </button>
                        <button type="button" class="owner-stock-choice is-habis" data-value="Habis">
                            <span class="dot"></span>Habis
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-owner-espresso">Edit</button>
            </form>
        </div>
    </div>
</div>

{{-- FRAME 25 & 26: MODAL SUKSES --}}
<div class="modal fade" id="beansSuccessModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered owner-success-dialog">
        <div class="modal-content owner-success-modal">
            <div class="owner-success-badge">
                <i class="bi bi-check-lg"></i>
            </div>
            <h3 class="owner-success-title" id="beansSuccessTitle">Berhasil Ditambahkan !</h3>
            <p class="owner-success-subtitle" id="beansSuccessSubtitle">Data Beans Berhasil Ditambahkan !</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/owner-beans.js') }}"></script>
@endpush
