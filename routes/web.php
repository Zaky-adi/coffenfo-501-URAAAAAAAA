<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\EmailVerificationLinkController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Owner\OwnerDashboardController;


/*
|--------------------------------------------------------------------------
| Coffenfo - Daftar Route
|--------------------------------------------------------------------------
| Urutan file ini:
|   1. Halaman publik
|   2. Autentikasi (peran, login, register, verifikasi)
|   3. Halaman pengguna
|   4. Halaman admin (login admin + panel admin)
| Mau menambah halaman baru? Taruh di bagian yang sesuai.
*/


// ===== 1. HALAMAN PUBLIK =====

// Landing page Coffenfo
Route::view('/', 'welcome')->name('home');


// ===== 2. AUTENTIKASI =====

// Pilih peran sebelum login (Pengguna / Mitra / Admin)
Route::view('/pilih-peran', 'auth.role')->name('role.select');

// Login: GET menampilkan formulir, POST memprosesnya
// Kalau peran yang dipilih "admin", GET /login dialihkan ke halaman login admin.
Route::get('/login', function () {
    return request('role') === 'admin'
        ? redirect()->route('admin.login')
        : view('auth.login');
})->name('login');

Route::post('/login', function () {
    // SEMENTARA: belum mengecek email/password. Nanti diganti dengan proses login sungguhan.
    // Setelah masuk, pengguna langsung ke halaman Explore (daftar cafe),
    // sedangkan pemilik cafe (owner) langsung ke Dashboard Owner.
    if (request('role') === 'owner') {
        return redirect()->route('owner.dashboard');
    }

    return redirect()->route('explore');
});

// Register: GET menampilkan formulir, POST memprosesnya (setelah daftar -> halaman login)
Route::view('/register', 'auth.register')->name('register');
Route::post('/register', function () {
    // SEMENTARA: belum menyimpan user ke database.
    return redirect()->route('login');
});

// Tautan dari email (verifikasi email & reset password)
Route::get('/verify-email/{token}', EmailVerificationLinkController::class)
    ->where('token', '[A-Za-z0-9]+')
    ->name('auth.email.verify.link');

Route::get('/reset-password/{token}', PasswordResetLinkController::class)
    ->where('token', '[A-Za-z0-9]+')
    ->name('auth.password.reset.link');


// ===== 3. HALAMAN PENGGUNA =====

Route::view('/dashboard', 'dashboard')->name('dashboard');   // Dashboard / detail cafe
Route::view('/explore',   'explore')->name('explore');       // Eksplorasi & filter cafe
Route::view('/reviews',   'reviews')->name('reviews');       // Review & rating cafe
Route::view('/checkout',  'checkout')->name('checkout');     // Checkout pesanan
Route::post('/checkout', function () {
    // SEMENTARA: belum memproses pembayaran. Nanti diganti proses pesanan sungguhan.
    return redirect()->route('orders');
})->name('checkout.pay');
Route::view('/pesanan',   'pesanan')->name('orders');        // Semua pesanan (riwayat lengkap)
Route::view('/profil',    'profil')->name('profile');        // Profil pengguna


// ===== 4. HALAMAN ADMIN =====

// 4a. Login admin. SENGAJA di luar grup di bawah, karena nanti grup itu dikunci middleware 'auth'.
//     Kalau halaman login ikut terkunci, admin tidak bisa masuk sama sekali.
Route::view('/admin/login', 'admin.login')->name('admin.login');
Route::post('/admin/login', function () {
    // SEMENTARA: belum mengecek email/password. Nanti diganti login sungguhan (cek role = admin).
    return redirect()->route('admin.dashboard');
})->name('admin.login.submit');

// 4b. Panel admin. Semua URL diawali /admin dan semua nama diawali "admin."
//     Nanti, untuk mengunci halaman admin, cukup tambahkan ->middleware('auth') pada grup ini.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/kelola', [DashboardController::class, 'kelola'])
        ->name('kelola');

    Route::get('/kelolabeans', [DashboardController::class, 'kelolabeans'])
        ->name('kelolabeans');

    Route::get('/review', [DashboardController::class, 'review'])
        ->name('review');

    Route::get('/laporan', [DashboardController::class, 'laporan'])
        ->name('laporan');

    Route::get('/pengaturan', [DashboardController::class, 'pengaturan'])
        ->name('pengaturan');

    Route::view('/moderation', 'admin.moderation')
        ->name('moderation');

    Route::view('/orders', 'admin.orders')
        ->name('orders');
});


// ===== 5. HALAMAN OWNER CAFE =====

// Panel owner cafe terpisah dari admin. Semua URL diawali /owner dan nama diawali "owner."
Route::redirect('/owner', '/owner/dashboard');

Route::prefix('owner')->name('owner.')->group(function () {
    Route::get('/dashboard', [OwnerDashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/kelola', [OwnerDashboardController::class, 'kelola'])
        ->name('kelola');

    Route::get('/kelolabeans', [OwnerDashboardController::class, 'kelolabeans'])
        ->name('kelolabeans');

    Route::get('/review', [OwnerDashboardController::class, 'review'])
        ->name('review');

    Route::get('/pesanan', [OwnerDashboardController::class, 'pesanan'])
        ->name('pesanan');

    Route::get('/menu', [OwnerDashboardController::class, 'menu'])
        ->name('menu');

    Route::get('/pengaturan', [OwnerDashboardController::class, 'pengaturan'])
        ->name('pengaturan');
});