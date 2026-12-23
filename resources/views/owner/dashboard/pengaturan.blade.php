@extends('layouts.owner')

@section('title', 'Pengaturan')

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
                    <span class="crumb-active">Pengaturan</span>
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
            {{-- PAGE TITLE --}}
            <div class="owner-page-head mb-4">
                <div>
                    <div class="owner-title-row">
                        <h1>Pengaturan</h1>
                    </div>
                    <p class="owner-subtitle">Kelola profil pemilik, pembayaran, pesanan, dan notifikasi</p>
                </div>
            </div>

            <form id="ownerSettingsForm" data-cafe-id="{{ $cafePublicId ?? '' }}" onsubmit="return false;">
                <div class="owner-settings-layout">
                    {{-- LEFT SETTINGS NAVIGATION --}}
                    <div class="owner-settings-sidebar-col">
                        <nav class="owner-settings-nav" aria-label="Kategori pengaturan">
                            <button type="button" class="owner-settings-nav-item active" data-settings-target="owner-settings-profil">
                                <span class="nav-left">
                                    <i class="bi bi-person"></i>
                                    <span>Profil Pemilik</span>
                                </span>
                                <i class="bi bi-chevron-right nav-chevron"></i>
                            </button>

                            <button type="button" class="owner-settings-nav-item" data-settings-target="owner-settings-pembayaran">
                                <span class="nav-left">
                                    <i class="bi bi-credit-card"></i>
                                    <span>Pembayaran</span>
                                </span>
                                <i class="bi bi-chevron-right nav-chevron"></i>
                            </button>

                            <button type="button" class="owner-settings-nav-item" data-settings-target="owner-settings-pesanan">
                                <span class="nav-left">
                                    <i class="bi bi-bag"></i>
                                    <span>Pesanan</span>
                                </span>
                                <i class="bi bi-chevron-right nav-chevron"></i>
                            </button>

                            <button type="button" class="owner-settings-nav-item" data-settings-target="owner-settings-notifikasi">
                                <span class="nav-left">
                                    <i class="bi bi-bell"></i>
                                    <span>Notifikasi</span>
                                </span>
                                <i class="bi bi-chevron-right nav-chevron"></i>
                            </button>

                            <button type="button" class="owner-settings-nav-item" data-settings-target="owner-settings-keamanan">
                                <span class="nav-left">
                                    <i class="bi bi-shield-check"></i>
                                    <span>Keamanan</span>
                                </span>
                                <i class="bi bi-chevron-right nav-chevron"></i>
                            </button>
                        </nav>

                        <div class="owner-settings-side-note">
                            <i class="bi bi-info-circle"></i>
                            <span>Pengaturan ini berlaku untuk {{ $ownerProfile['cafe_name'] }}.</span>
                        </div>
                    </div>

                    {{-- RIGHT SETTINGS PANELS --}}
                    <div class="owner-settings-panels">
                        {{-- 1. PROFIL PEMILIK --}}
                        <section class="owner-card" id="owner-settings-profil">
                            <div class="owner-settings-card-head">
                                <div class="owner-settings-icon">
                                    <i class="bi bi-person"></i>
                                </div>
                                <div>
                                    <h5>Profil pemilik</h5>
                                    <p>Informasi pribadi dan kontak utama untuk cafe Anda.</p>
                                </div>
                            </div>

                            <div class="owner-profile-avatar-row">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <div class="owner-profile-avatar" id="ownerProfileAvatar">@if($ownerProfile['photo'])<img src="{{ $ownerProfile['photo'] }}" alt="Foto profil">@else{{ $ownerProfile['initials'] }}@endif</div>
                                    <div class="min-w-0">
                                        <div class="owner-profile-name" id="ownerProfileDisplayName">{{ $ownerProfile['name'] }}</div>
                                        <small class="owner-profile-role">{{ $ownerProfile['role'] }}</small>
                                    </div>
                                </div>

                                <label for="ownerPhotoInput" class="btn-owner-outline btn-sm-pad mb-0" role="button">
                                    Ubah foto
                                    <input type="file" id="ownerPhotoInput" accept="image/png,image/jpeg" hidden>
                                </label>
                            </div>

                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="ownerFullName" class="owner-field-label">Nama lengkap</label>
                                    <input type="text" id="ownerFullName" class="form-control owner-field-input" value="{{ $ownerProfile['name'] }}">
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="ownerEmail" class="owner-field-label">Email</label>
                                    <input type="email" id="ownerEmail" class="form-control owner-field-input" value="{{ $ownerProfile['email'] }}">
                                </div>

                                <div class="col-12 col-md-6 d-none" id="ownerEmailPasswordWrap">
                                    <label for="ownerEmailCurrentPassword" class="owner-field-label">Kata sandi saat ini untuk mengubah email</label>
                                    <input type="password" id="ownerEmailCurrentPassword" class="form-control owner-field-input" autocomplete="current-password">
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="ownerWhatsapp" class="owner-field-label">WhatsApp</label>
                                    <input type="text" id="ownerWhatsapp" class="form-control owner-field-input" value="{{ $ownerProfile['whatsapp'] }}">
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="ownerRoleReadonly" class="owner-field-label">Peran</label>
                                    <div class="owner-locked-input">
                                        <input type="text" id="ownerRoleReadonly" class="form-control owner-field-input" value="{{ $ownerProfile['role'] }}" readonly>
                                        <i class="bi bi-lock"></i>
                                    </div>
                                </div>
                            </div>
                        </section>

                        {{-- 2. METODE PEMBAYARAN --}}
                        <section class="owner-card" id="owner-settings-pembayaran">
                            <div class="owner-settings-card-head">
                                <div class="owner-settings-icon">
                                    <i class="bi bi-credit-card"></i>
                                </div>
                                <div>
                                    <h5>Metode pembayaran</h5>
                                    <p>Pilih metode pembayaran yang tersedia untuk pelanggan.</p>
                                </div>
                            </div>

                            <div class="owner-payment-grid mb-3">
                                <div class="owner-payment-box">
                                    <div class="owner-payment-label">
                                        <i class="bi bi-qr-code"></i>
                                        <span>QRIS</span>
                                    </div>
                                    <label class="owner-switch" aria-label="Aktifkan QRIS">
                                        <input type="checkbox" id="payQrisToggle" @checked($paymentSettings['qris'])>
                                        <span class="owner-switch-slider"></span>
                                    </label>
                                </div>

                                <div class="owner-payment-box">
                                    <div class="owner-payment-label">
                                        <i class="bi bi-cash"></i>
                                        <span>Tunai</span>
                                    </div>
                                    <label class="owner-switch" aria-label="Aktifkan Tunai">
                                        <input type="checkbox" id="payCashToggle" @checked($paymentSettings['cash'])>
                                        <span class="owner-switch-slider"></span>
                                    </label>
                                </div>

                                <div class="owner-payment-box">
                                    <div class="owner-payment-label">
                                        <i class="bi bi-credit-card-2-front"></i>
                                        <span>Kartu debit</span>
                                    </div>
                                    <label class="owner-switch" aria-label="Aktifkan Kartu debit">
                                        <input type="checkbox" id="payDebitToggle" @checked($paymentSettings['debit'])>
                                        <span class="owner-switch-slider"></span>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label for="qrisMerchantName" class="owner-field-label">Nama merchant QRIS</label>
                                <input type="text" id="qrisMerchantName" class="form-control owner-field-input" value="{{ $paymentSettings['qris_merchant'] }}">
                                <small class="text-muted">QRIS aktif akan diproses melalui Midtrans.</small>
                            </div>
                            @unless($cafePublicId)
                                <p class="text-danger mt-3 mb-0">Daftarkan kafe terlebih dahulu untuk menyimpan metode pembayaran.</p>
                            @endunless
                        </section>

                        {{-- 3. PENGATURAN PESANAN --}}
                        <section class="owner-card" id="owner-settings-pesanan">
                            <div class="owner-settings-card-head">
                                <div class="owner-settings-icon">
                                    <i class="bi bi-bag"></i>
                                </div>
                                <div>
                                    <h5>Pengaturan pesanan</h5>
                                    <p>Atur waktu persiapan dan kapasitas pesanan cafe Anda.</p>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-6">
                                    <label for="orderPrepTime" class="owner-field-label">Estimasi siap</label>
                                    <select id="orderPrepTime" class="form-select owner-field-input">
                                        @foreach (['5–10 menit', '12–15 menit', '15–20 menit', '20–30 menit'] as $opt)
                                            <option value="{{ $opt }}" @selected($orderSettings['prep_time'] === $opt)>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="orderMaxActive" class="owner-field-label">Maks. pesanan aktif</label>
                                    <select id="orderMaxActive" class="form-select owner-field-input">
                                        @foreach (['10', '15', '20', '30', 'Tidak dibatasi'] as $opt)
                                            <option value="{{ $opt }}" @selected($orderSettings['max_active'] === $opt)>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="owner-settings-toggle-list">
                                <div class="owner-settings-toggle-row">
                                    <div>
                                        <strong>Terima pesanan otomatis</strong>
                                        <small>Pesanan baru diterima tanpa konfirmasi manual.</small>
                                    </div>
                                    <label class="owner-switch" aria-label="Terima pesanan otomatis">
                                        <input type="checkbox" id="orderAutoAccept" @checked($orderSettings['auto_accept'])>
                                        <span class="owner-switch-slider"></span>
                                    </label>
                                </div>

                                <div class="owner-settings-toggle-row">
                                    <div>
                                        <strong>Tutup sementara pesanan online</strong>
                                        <small>Hentikan pesanan online sementara saat cafe sedang sibuk.</small>
                                    </div>
                                    <label class="owner-switch" aria-label="Tutup sementara pesanan online">
                                        <input type="checkbox" id="orderTempClosed" @checked($orderSettings['temp_closed'])>
                                        <span class="owner-switch-slider"></span>
                                    </label>
                                </div>
                            </div>
                        </section>

                        {{-- 4. NOTIFIKASI --}}
                        <section class="owner-card" id="owner-settings-notifikasi">
                            <div class="owner-settings-card-head">
                                <div class="owner-settings-icon">
                                    <i class="bi bi-bell"></i>
                                </div>
                                <div>
                                    <h5>Notifikasi</h5>
                                    <p>Tetap terhubung dengan aktivitas penting di cafe Anda.</p>
                                </div>
                            </div>

                            <div class="owner-settings-toggle-list">
                                <div class="owner-settings-toggle-row">
                                    <div>
                                        <strong>Pesanan baru</strong>
                                        <small>Dapatkan pemberitahuan setiap ada pesanan masuk.</small>
                                    </div>
                                    <label class="owner-switch" aria-label="Notifikasi pesanan baru">
                                        <input type="checkbox" id="notifNewOrder" @checked($notificationSettings['new_order'])>
                                        <span class="owner-switch-slider"></span>
                                    </label>
                                </div>

                                <div class="owner-settings-toggle-row">
                                    <div>
                                        <strong>Review baru</strong>
                                        <small>Ketahui saat pelanggan memberikan ulasan untuk cafe Anda.</small>
                                    </div>
                                    <label class="owner-switch" aria-label="Notifikasi review baru">
                                        <input type="checkbox" id="notifNewReview" @checked($notificationSettings['new_review'])>
                                        <span class="owner-switch-slider"></span>
                                    </label>
                                </div>

                                <div class="owner-settings-toggle-row">
                                    <div>
                                        <strong>Ringkasan harian</strong>
                                        <small>Terima rangkuman pesanan dan aktivitas cafe setiap hari.</small>
                                    </div>
                                    <label class="owner-switch" aria-label="Ringkasan harian">
                                        <input type="checkbox" id="notifDailySummary" @checked($notificationSettings['daily_summary'])>
                                        <span class="owner-switch-slider"></span>
                                    </label>
                                </div>
                            </div>
                        </section>

                        {{-- 5. KEAMANAN --}}
                        <section class="owner-card" id="owner-settings-keamanan">
                            <div class="owner-settings-card-head">
                                <div class="owner-settings-icon">
                                    <i class="bi bi-shield-check"></i>
                                </div>
                                <div>
                                    <h5>Keamanan</h5>
                                    <p>Perbarui kata sandi dan perlindungan akun pemilik cafe.</p>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-4">
                                    <label for="currentPassword" class="owner-field-label">Kata sandi saat ini</label>
                                    <input type="password" id="currentPassword" class="form-control owner-field-input" placeholder="••••••••">
                                </div>

                                <div class="col-12 col-md-4">
                                    <label for="newPassword" class="owner-field-label">Kata sandi baru</label>
                                    <input type="password" id="newPassword" class="form-control owner-field-input" placeholder="Minimal 8 karakter">
                                </div>

                                <div class="col-12 col-md-4">
                                    <label for="confirmPassword" class="owner-field-label">Konfirmasi kata sandi</label>
                                    <input type="password" id="confirmPassword" class="form-control owner-field-input" placeholder="Ulangi kata sandi baru">
                                </div>
                            </div>

                            <div class="d-flex justify-content-end mb-3">
                                <button type="button" class="btn-owner-outline" id="changePasswordBtn">Perbarui kata sandi</button>
                            </div>

                            <div class="owner-settings-toggle-list">
                                <div class="owner-settings-toggle-row">
                                    <div>
                                        <strong>Notifikasi login perangkat baru</strong>
                                        <small>Kirim peringatan email saat akun masuk dari perangkat baru.</small>
                                    </div>
                                    <label class="owner-switch" aria-label="Notifikasi login perangkat baru">
                                        <input type="checkbox" id="securityNewDeviceAlert" checked>
                                        <span class="owner-switch-slider"></span>
                                    </label>
                                </div>
                            </div>
                        </section>

                        {{-- BOTTOM SAVE BAR --}}
                        <div class="owner-settings-footer-bar">
                            <div class="owner-settings-footer-note">
                                <i class="bi bi-info-circle"></i>
                                <span>Perubahan berlaku setelah disimpan.</span>
                            </div>

                            <div class="owner-settings-footer-actions">
                                <button type="button" class="btn-owner-outline" id="cancelSettingsBtn">Batal</button>
                                <button type="submit" class="btn-owner-green" id="saveSettingsBtn">
                                    <i class="bi bi-check-lg"></i>
                                    <span>Simpan perubahan</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>
</div>

{{-- FRAME 27: MODAL PERUBAHAN TERSIMPAN --}}
<div class="modal fade" id="ownerSettingsSavedModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered owner-success-dialog">
        <div class="modal-content owner-success-modal">
            <div class="owner-success-badge">
                <i class="bi bi-check-lg"></i>
            </div>
            <h3 class="owner-success-title">Metode Pembayaran Tersimpan</h3>
            <p class="owner-success-subtitle">QRIS kafe berhasil diperbarui.</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/owner-pengaturan.js') }}"></script>
@endpush
