# Backlog Pengerjaan API Coffenfo

Rekap kronologis sejak API pertama dibuat (26 Oktober 2026), disusun dari `api_task.md` dan `log_api.md`. Status “Selesai” mengikuti tracker; catatan gap tetap dicantumkan.

## 26–29 Oktober 2026 — Auth dasar

- [x] **Task 1 — Registrasi** (`POST /auth/register`), validasi dan perbaikan validator. **Selesai menurut tracker;** pernah ada kegagalan runtime karena kolom `users.public_id` belum ada di database uji.
- [x] **Task 4 — Lupa/reset kata sandi**, halaman reset, catatan `password_changed_at`. **Selesai;** alur email reset belum tercatat diuji end-to-end.
- [x] **Task 5 — Verifikasi email/kirim ulang**, tautan email dan konfigurasi Brevo. **Selesai;** pengiriman tercatat berhasil, route GET setelah perubahan belum diuji end-to-end.
- [x] **Task 2 — Login**, pencarian email/username dan percobaan login; diperbaiki setelah error `insertAttempt`.
- [x] **Task 3 — Refresh token, logout sesi, logout semua.** Rotasi token, hash refresh, grace window, deteksi reuse dicatat; verifikasi Postman pada DB aktif masih perlu.

## 31 Oktober–4 November 2026 — Profil, master, katalog, kemitraan

- [x] **Task 6 — Profil pengguna**, ubah profil/kata sandi/preferensi dan hapus akun. **Catatan:** verifikasi runtime dan avatar masih perlu; upload presigned dibutuhkan untuk jalur tersebut.
- [x] **Task 7–8 — Master data** publik dan kelola master oleh admin. **Catatan:** migrasi kolom master dan pemeriksaan runtime perlu dituntaskan.
- [x] **Task 9 — Katalog cafe:** daftar, detail, nearby, popular, featured, similar, testimoni. Dilaporkan berhasil dites lewat Postman.
- [x] **Task 10 — Kemitraan** dan tindak lanjut admin. Dilaporkan dites; migrasi idempotensi dan tes ulang DB disebut sebagai tindak lanjut.
- [x] **Task 11 — Kelola cafe admin/pemilik**, penerimaan pesanan dan cafe pilihan. Dilaporkan berhasil dites.
- [x] Perbaikan keamanan login lockout, host tautan email, dan hash Argon2id; sintaks diperiksa, tes integrasi belum tercatat.

## 4–27 November 2026 — Menu, discovery, review, upload, poin

- [x] **Task 12–13 — Menu cafe:** baca publik dan kelola oleh pemilik. Dilaporkan berhasil dites.
- [x] **Task 14–16 — Discovery:** wishlist, cafe terakhir dilihat, riwayat pencarian. Dilaporkan berhasil dites setelah perbaikan pagination.
- [x] **Task 17 — Baca review dan ringkasan rating.** Dilaporkan berhasil dites.
- [x] **Task 18 — Buat, edit, hapus review.** Dilaporkan berhasil dites; termasuk syarat kunjungan/email, idempotensi, dan pembaruan rating.
- [x] **Task 19 — Foto review dan upload presigned.** Pengguna mengonfirmasi Postman berhasil; status tracker Selesai.
- [ ] **Task 20 — Helpful dan laporan review.** Implementasi ada, status **Revisi**; verifikasi/gap belum ditutup.
- [ ] **Task 21 — Moderasi review, laporan, testimoni, dashboard admin.** Implementasi ada, status **Revisi**.
- [x] **Task 22 — Saldo dan ledger poin.** Pengguna mengonfirmasi Postman berhasil; status tracker Selesai.

## 30 November–1 Desember 2026 — Fitur lanjutan

- [ ] **Task 23 — Lihat/tukar voucher:** implementasi ada, **Untested**.
- [ ] **Task 24 — Voucher dan verifikasi penukaran oleh pemilik:** **Untested**.
- [ ] **Task 25 — Aturan poin dan audit admin:** **Untested**.
- [ ] **Task 26 — Pengaturan aplikasi dan pengelolaan user admin:** **Untested**.
- [ ] **Task 27 — Notifikasi, perangkat, preferensi push:** **Untested**; preferensi owner/admin belum tersedia.
- [ ] **Task 28 — Privasi, persetujuan, event, lokasi, hapus personalisasi:** **Untested**.
- [ ] **Task 29 — Keranjang:** **Untested** pada tracker API.
- [ ] **Task 30 — Checkout login, detail/riwayat order, pembatalan:** **Untested**.
- [ ] **Task 31 — Order pemilik dan ringkasan dashboard:** **Untested**; SSE opsional belum dibuat.
- [ ] **Task 32 — Feed rekomendasi dan profil selera:** **Untested**.
- [ ] **Task 33 — Model/metrik rekomendasi admin:** **Untested**; recompute sinkron, worker terpisah belum tersedia.
- [ ] **Task 34 — Sesi/perangkat, app config, password awal mitra:** **Untested**.
- [ ] **Task 35 — Master tambahan dan katalog/inventaris beans:** **Untested**.
- [ ] **Task 36 — Status kemitraan dan approve/reject yang menyiapkan akun owner+cafe:** **Untested**.
- [ ] **Task 37 — Panel pemilik:** ringkasan/export, profil, lokasi/visibilitas, review, menu. **Untested**.
- [ ] **Task 38 — Panel admin:** verifikasi/arsip cafe, aktivitas, laporan, moderasi istilah dan preferensi. **Untested**.
- [ ] **Task 39 — QR meja dan checkout guest:** **Untested**; migrasi baru harus dijalankan dahulu.
- [ ] **Task 40 — WhatsApp outbox:** **Untested**; consent/antrean tersedia, integrasi Meta Cloud API dan worker belum dibuat.
- [ ] **Task 41 — Pembayaran manual dan QRIS Midtrans:** **Untested**; perlu kredensial sandbox dan uji callback. Refund, expiry terjadwal, retry rekonsiliasi, settlement dashboard belum dibuat.

## 2 Desember 2026 — Integrasi UI

- [ ] Integrasi UI profil, avatar, preferensi, ubah email/password, hapus akun, logout, keranjang, checkout, dan riwayat order. **Untested** lewat browser; request profil/cart/order terkait juga bertanda `[UNTESTED]` di Postman.

## Tindak lanjut lintas task

- [ ] Jalankan migrasi baru dan seed pada DB target, lalu smoke test task Untested/Revisi.
- [ ] Tuntaskan revisi auth: PRD meminta JWT, implementasi memakai Sanctum; verifikasi email aktif dan pemeriksaan kata sandi umum/bocor (belum dibuat).
- [ ] Verifikasi upload avatar/media; presigned upload API tersedia, integrasi UI belum diuji.
- [ ] Putuskan keselarasan stack: `API_RULES.md` menyebut Go, repository menggunakan Laravel.

## Urutan tindak lanjut

1. Migrasi database dan verifikasi konfigurasi email.
2. Tutup Revisi Task 1–8, 10, 20–21; pastikan Task 19/22 tetap sesuai hasil tes.
3. Uji Task 23–28, lalu Task 29–41.
4. Verifikasi integrasi UI dan tutup gap worker/integrasi eksternal.
