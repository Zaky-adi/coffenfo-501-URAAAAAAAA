@extends('layouts.owner')

@section('title', 'Kelola Cafe')

@section('content')
<div class="admin-shell" id="owner-cafe-management" data-cafe-public-id="" data-create-mode="{{ request('mode') === 'create' ? 'true' : 'false' }}" data-kelola-url="{{ route('owner.kelola') }}">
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
                    <span class="crumb-active">Kelola Cafe</span>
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

        <div class="owner-content container-fluid pt-0 owner-profile-message-wrap"><div class="alert d-none" id="cafeProfileMessage" role="status" aria-live="polite"></div></div>

        {{-- CONTENT --}}
        <div class="owner-content container-fluid">
            {{-- PAGE TITLE & ACTIONS --}}
            <div class="owner-page-head">
                <div>
                    <div class="owner-title-row">
                        <h1>Kelola Cafe</h1>
                    </div>
                    <p class="owner-subtitle">Atur profil, foto, jam operasional, dan fasilitas cafe Anda</p>
                </div>

                <div class="owner-head-actions">
                    <a href="{{ route('owner.daftarkan-kafe') }}" class="btn-owner-green owner-add-cafe-link" id="ownerAddCafeLink"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Tambah cafe</span></a>
                    <button type="button" class="btn-owner-outline" id="ownerBackToCafeCards" hidden><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Pilih cafe lain</span></button>
                    <button type="button" class="btn-owner-green" id="saveCafeChangesBtn" hidden>
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="m3.333 8 3.334 3.333 6-6.666" stroke="#fff" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span>Simpan perubahan</span>
                    </button>
                </div>
            </div>

            <div class="owner-cafe-switcher" id="ownerCafeSwitcher">
                <div id="ownerCafeSelectorWrap" hidden>
                    <span class="owner-field-label">Pilih cafe yang dikelola</span>
                    <div class="owner-cafe-card-list" id="ownerCafeCards" role="radiogroup" aria-label="Pilih cafe yang dikelola"></div>
                </div>
            </div>
            {{-- 2-COLUMN RESPONSIVE GRID --}}
            <form id="kelolaCafeForm" onsubmit="return false;" hidden>
                <div class="row g-3 g-xl-4 align-items-start">
                    {{-- LEFT COLUMN: INFORMASI CAFE + JAM OPERASIONAL --}}
                    <div class="col-12 col-xl-8">
                        <div class="d-flex flex-column gap-3 gap-xl-4">
                            {{-- CARD: INFORMASI CAFE --}}
                            <section class="owner-card">
                                <div class="owner-card-head mb-3">
                                    <h5>Informasi cafe</h5>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label for="cafeName" class="owner-field-label">Nama cafe</label>
                                        <input type="text" id="cafeName" class="form-control owner-field-input" value="{{ $cafe['name'] }}">
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label for="cafeCategory" class="owner-field-label">Kategori</label>
                                        <input type="text" id="cafeCategory" class="form-control owner-field-input" value="{{ $cafe['category'] }}" maxlength="160" placeholder="Contoh: Kopi spesialti">
                                    </div>

                                    <div class="col-12">
                                        <label for="cafeDescription" class="owner-field-label">Deskripsi</label>
                                        <textarea id="cafeDescription" rows="3" class="form-control owner-field-textarea">{{ $cafe['description'] }}</textarea>
                                    </div>

                                    <div class="col-12">
                                        <label for="cafeAddress" class="owner-field-label">Alamat lengkap</label>
                                        <input type="text" id="cafeAddress" class="form-control owner-field-input" value="{{ $cafe['address'] }}">
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label for="cafeArea" class="owner-field-label">Area</label>
                                        <select id="cafeArea" class="form-select owner-field-input">
                                            @foreach ($areas as $area)
                                                <option value="{{ $area }}" @selected($cafe['area'] === $area)>{{ $area }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-6">
                                        <label for="cafePriceRange" class="owner-field-label">Kisaran harga</label>
                                        <select id="cafePriceRange" class="form-select owner-field-input">
                                            <option value="">Pilih kisaran harga</option>
                                            @foreach ($priceRanges as $range)
                                                <option value="{{ $range }}" @selected($cafe['price_range'] === $range)>{{ $range }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </section>

                            {{-- CARD: JAM OPERASIONAL --}}
                            <section class="owner-card">
                                <div class="owner-card-head mb-3">
                                    <h5>Jam operasional</h5>
                                    <small class="text-muted" id="copyMondayHoursHint" hidden>Jadwal Senin otomatis disalin ke hari lain saat menambahkan kafe.</small>
                                </div>

                                <div class="owner-hours-list">
                                    @foreach ($operatingHours as $index => $row)
                                        <div class="owner-hours-row" data-day-row data-day="{{ ($index + 1) % 7 }}">
                                            <div class="owner-hours-day">{{ $row['day'] }}</div>

                                            <div class="owner-hours-times">
                                                <input type="time" lang="en-US" step="60"
                                                       class="form-control owner-time-input"
                                                       value="{{ $row['open'] }}"
                                                       aria-label="Jam buka {{ $row['day'] }}">
                                                <span class="owner-time-sep">&ndash;</span>
                                                <input type="time" lang="en-US" step="60"
                                                       class="form-control owner-time-input"
                                                       value="{{ $row['close'] }}"
                                                       aria-label="Jam tutup {{ $row['day'] }}">
                                            </div>

                                            <div class="owner-hours-toggle">
                                                <span class="owner-hours-state" data-state-label>{{ $row['is_open'] ? 'Buka' : 'Tutup' }}</span>
                                                <label class="owner-switch" aria-label="Status buka {{ $row['day'] }}">
                                                    <input type="checkbox" class="owner-day-checkbox" @checked($row['is_open'])>
                                                    <span class="owner-switch-slider"></span>
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </section>

                            <section class="owner-card">
                                <div class="owner-card-head mb-3"><h5>Metode seduh</h5></div>
                                <div class="owner-facility-list" id="coffeeBrewMethodChips" aria-label="Metode seduh"></div>
                            </section>
                            <section class="owner-card">
                                <div class="owner-card-head mb-3"><h5>Cita rasa</h5></div>
                                <label for="coffeeNote" class="owner-field-label">Catatan cita rasa</label>
                                <textarea id="coffeeNote" rows="3" maxlength="2000" class="form-control owner-field-textarea" placeholder="Contoh: notes cokelat, karamel, dan citrus"></textarea>
                            </section>
                        </div>
                    </div>

                    {{-- RIGHT COLUMN: FOTO CAFE + FASILITAS + STATUS CAFE --}}
                    <div class="col-12 col-xl-4">
                        <div class="d-flex flex-column gap-3 gap-xl-4">
                            {{-- CARD: FOTO CAFE --}}
                            <section class="owner-card">
                                <div class="owner-card-head mb-3">
                                    <h5>Foto cafe</h5>
                                </div>

                                <div class="owner-photo-grid" id="cafePhotoGrid">
                                    @foreach ($photoSlots as $slot)
                                        <div class="owner-photo-slot {{ $slot['tone'] }}" title="{{ $slot['label'] }}">
                                            <i class="bi bi-image"></i>
                                        </div>
                                    @endforeach
                                </div>

                                <label for="cafePhotoInput" class="owner-upload-dropzone" id="cafeUploadZone">
                                    <i class="bi bi-upload"></i>
                                    <strong>Unggah foto baru</strong>
                                    <small>JPG, PNG, atau WEBP · maks. 5 MB per foto · maksimal 15 foto</small>
                                    <input type="file" id="cafePhotoInput" accept="image/jpeg,image/png,image/webp" multiple hidden>
                                </label>
                                <small class="text-muted d-block mt-2" id="cafePhotoStatus" aria-live="polite"></small>
                            </section>

                            {{-- CARD: FASILITAS --}}
                            <section class="owner-card">
                                <div class="owner-card-head mb-3">
                                    <h5>Fasilitas</h5>
                                </div>

                                <div class="owner-facility-list" id="facilityChips">
                                    @foreach ($facilities as $facility)
                                        <button type="button"
                                                class="owner-facility-chip {{ $facility['active'] ? 'is-selected' : '' }}"
                                                data-facility="{{ $facility['name'] }}"
                                                aria-pressed="{{ $facility['active'] ? 'true' : 'false' }}">
                                            <i class="bi bi-check2 chip-check"></i>
                                            <span>{{ $facility['name'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </section>

                            <section class="owner-card">
                                <div class="owner-card-head mb-3"><h5>Jenis beans</h5></div>
                                <div class="owner-facility-list" id="coffeeBeanTypeChips" aria-label="Jenis beans"></div>
                            </section>
                            <section class="owner-card">
                                <div class="owner-card-head mb-3"><h5>Asal beans</h5></div>
                                <div class="owner-facility-list" id="coffeeSpeciesChips" aria-label="Asal beans"></div>
                            </section>
                            <section class="owner-card">
                                <div class="owner-card-head mb-3"><h5>Tingkat roasting</h5></div>
                                <div class="owner-facility-list" id="coffeeRoastLevelChips" aria-label="Tingkat roasting"></div>
                            </section>

                            <div class="modal fade" id="addCustomFacilityModal" tabindex="-1" aria-labelledby="addCustomFacilityTitle" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content owner-modal-content">
                                        <div class="modal-header border-0 pb-1">
                                            <div><h5 class="modal-title fw-bold" id="addCustomFacilityTitle">Tambah fasilitas</h5><small class="text-muted">Tambahkan fasilitas khusus untuk cafe ini.</small></div>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                        </div>
                                        <div class="modal-body pt-3">
                                            <label for="customFacilityName" class="owner-field-label">Nama fasilitas</label>
                                            <input id="customFacilityName" class="form-control owner-field-input" maxlength="80" minlength="2" required placeholder="Contoh: Ruang meeting">
                                            <small class="text-muted d-block mt-2">Fasilitas ini hanya ditambahkan ke cafe kamu.</small>
                                        </div>
                                        <div class="modal-footer border-0 pt-0">
                                            <button type="button" class="btn-owner-outline" data-bs-dismiss="modal">Batal</button>
                                            <button type="button" class="btn-owner-green" id="addCustomFacilityButton"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambahkan</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- CARD: STATUS CAFE --}}
                            <section class="owner-card">
                                <div class="owner-card-head mb-3">
                                    <h5>Status cafe</h5>
                                </div>

                                <div class="owner-status-toggle-list">
                                    <div class="owner-status-toggle-row">
                                        <div>
                                            <strong>Terima pesanan online</strong>
                                            <small>Pelanggan bisa memesan lewat Coffenfo.</small>
                                        </div>
                                        <label class="owner-switch" aria-label="Terima pesanan online">
                                            <input type="checkbox" id="toggleAcceptOrders" @checked($cafe['accepts_orders'])>
                                            <span class="owner-switch-slider"></span>
                                        </label>
                                    </div>

                                    <div class="owner-status-toggle-row">
                                        <div>
                                            <strong>Tampil di Jelajahi Cafe</strong>
                                            <small>Cafe muncul di katalog publik.</small>
                                        </div>
                                        <label class="owner-switch" aria-label="Tampil di Jelajahi Cafe">
                                            <input type="checkbox" id="togglePublicCatalog" @checked($cafe['is_listed'])>
                                            <span class="owner-switch-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </section>

                            <section class="owner-card" id="ownerVisitQrCard">
                                <div class="owner-card-head mb-2"><h5>QR bukti kunjungan</h5></div>
                                <p class="text-muted small mb-3">Pengunjung memindai QR dan mengonfirmasi kunjungan dengan akun Coffenfo.</p>
                                <button type="button" class="btn-owner-outline" id="ownerVisitQrCreate" disabled><i class="bi bi-qr-code" aria-hidden="true"></i><span>Buat QR kunjungan</span></button>
                                <div class="owner-visit-qr-result mt-3" id="ownerVisitQrResult" hidden>
                                    <div id="ownerVisitQrImage" role="img" aria-label="QR untuk konfirmasi kunjungan"></div>
                                    <a class="small d-block mt-2" id="ownerVisitQrUrl" target="_blank" rel="noopener"></a>
                                    <div class="d-flex gap-2 mt-3">
                                        <button type="button" class="btn-owner-outline btn-sm-pad" id="ownerVisitQrCopy"><i class="bi bi-clipboard" aria-hidden="true"></i> Salin tautan</button>
                                        <button type="button" class="btn-owner-green btn-sm-pad" id="ownerVisitQrDownload"><i class="bi bi-download" aria-hidden="true"></i> Unduh QR</button>
                                    </div>
                                </div>
                                <small class="text-danger d-block mt-2" id="ownerVisitQrMessage" role="status" aria-live="polite"></small>
                            </section>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>
</div>

<div class="modal fade owner-photo-gallery-modal" id="cafePhotosModal" tabindex="-1" aria-labelledby="cafePhotosTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content owner-modal-content">
            <div class="modal-header border-0 pb-1">
                <div><h5 class="modal-title fw-bold" id="cafePhotosTitle">Foto Cafe</h5><small class="text-muted" id="cafePhotosCount"></small></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup galeri"></button>
            </div>
            <div class="modal-body pt-3">
                <div class="owner-photo-gallery-layout">
                    <button type="button" class="owner-photo-gallery-arrow" id="cafePhotosPrev" aria-label="Foto sebelumnya"><i class="bi bi-chevron-left"></i></button>
                    <div class="owner-photo-gallery-grid" id="cafePhotosGalleryGrid"></div>
                    <button type="button" class="owner-photo-gallery-arrow" id="cafePhotosNext" aria-label="Foto berikutnya"><i class="bi bi-chevron-right"></i></button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="photoLimitWarningModal" tabindex="-1" aria-labelledby="photoLimitWarningTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content owner-modal-content">
            <div class="modal-header border-0 pb-1">
                <div>
                    <h5 class="modal-title fw-bold" id="photoLimitWarningTitle">Batas maksimal 15 foto</h5>
                    <small class="text-muted" id="photoLimitWarningText"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-3">
                <div class="owner-photo-select-grid" id="photoLimitSelectionGrid"></div>
                <small class="text-warning-emphasis d-block mt-3" id="photoLimitSelectionCount" aria-live="polite"></small>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn-owner-outline" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn-owner-green" id="confirmPhotoSelection" disabled>Tambahkan foto terpilih</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addCustomCoffeeProfileModal" tabindex="-1" aria-labelledby="addCustomCoffeeProfileTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content owner-modal-content">
            <div class="modal-header border-0 pb-1">
                <div><h5 class="modal-title fw-bold" id="addCustomCoffeeProfileTitle">Tambah pilihan kopi</h5><small class="text-muted">Tambahkan pilihan khusus untuk cafe ini.</small></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-3">
                <label for="customCoffeeProfileName" class="owner-field-label">Nama pilihan</label>
                <input id="customCoffeeProfileName" class="form-control owner-field-input" maxlength="80" minlength="2" required placeholder="Masukkan nama pilihan">
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn-owner-outline" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn-owner-green" id="addCustomCoffeeProfileButton"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambahkan</button>
            </div>
        </div>
    </div>
</div>

{{-- FRAME 24: MODAL PERUBAHAN TERSIMPAN --}}
<div class="modal fade" id="cafeSavedModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered owner-success-dialog">
        <div class="modal-content owner-success-modal">
            <div class="owner-success-badge">
                <i class="bi bi-check-lg"></i>
            </div>
            <h3 class="owner-success-title">Perubahan Tersimpan !</h3>
            <p class="owner-success-subtitle">Profil cafe kamu sudah diperbarui !</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script src="{{ asset('js/owner-visit-qr.js') }}"></script>
    <script src="{{ asset('js/owner-kelola.js') }}"></script>
@endpush
