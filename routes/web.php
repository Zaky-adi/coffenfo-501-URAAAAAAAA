<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\EmailVerificationLinkController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\Owner\OwnerDashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Coffenfo - Web Routes (Connected to Backend Services)
|--------------------------------------------------------------------------
*/

// ===== 1. HALAMAN PUBLIK =====

// Fallback for uploads when `php artisan storage:link` has not been run.
Route::get('/storage/{objectKey}', [UploadController::class, 'publicAvatar'])
    ->where('objectKey', '.*');

Route::get('/', function () {
    $testimonials = DB::table('reviews')
        ->join('users', 'users.id', '=', 'reviews.user_id')
        ->where('reviews.is_featured', true)
        ->where('reviews.status', 'approved')
        ->whereNull('reviews.deleted_at')
        ->select(['reviews.comment', 'users.name', 'reviews.is_anonymous'])
        ->limit(6)
        ->get();

    $quotes = [];
    foreach ($testimonials as $t) {
        $name = $t->is_anonymous ? 'Pengguna Anonim' : $t->name;
        $quotes[] = [$t->comment, $name . ' Ãƒâ€šÃ‚Â· Pecinta kopi'];
    }

    if (empty($quotes)) {
        $quotes = [
            ['Aku nemu tempat V60 favoritku lewat Coffenfo. Filter beans-nya benar-benar membantu.', 'Rina Ãƒâ€šÃ‚Â· Pekerja remote'],
            ['Ulasannya jujur dan detail, jadi tidak salah pilih cafe untuk kerja seharian.', 'Dimas Ãƒâ€šÃ‚Â· Mahasiswa'],
        ];
    }

    return view('welcome', compact('quotes'));
})->name('home');

// ===== 2. AUTENTIKASI =====

Route::get('/login', function () {
    if (Auth::check()) {
        $user = Auth::user();
        if ($user->role === 'admin') return redirect()->route('admin.dashboard');
        if ($user->role === 'owner') return redirect()->route('owner.dashboard');
        if ($user->role === 'user') return redirect()->route('explore');
        Auth::logout();
        return redirect()->route('login')->withErrors(['login' => 'Peran akun tidak dikenali. Silakan hubungi administrator.']);
    }
    return view('auth.login');
})->name('login');
Route::redirect('/pilih-peran', '/login');
Route::redirect('/admin/login', '/login')->name('admin.login');

Route::view('/register', 'auth.register')->name('register');
Route::get('/verify-email/{token}', EmailVerificationLinkController::class)
    ->where('token', '[A-Za-z0-9]+')
    ->name('auth.email.verify.link');

Route::get('/reset-password/{token}', PasswordResetLinkController::class)
    ->where('token', '[A-Za-z0-9]+')
    ->name('auth.password.reset.link');
Route::get('/visit/{token}', [VisitController::class, 'showCheckIn'])->where('token', '[a-f0-9]{32}')->name('visit.qr');
Route::post('/visit/{token}', [VisitController::class, 'checkIn'])->where('token', '[a-f0-9]{32}')->middleware('auth')->name('visit.check-in');


// ===== 3. HALAMAN PENGGUNA =====

Route::get('/cafes/{slug}', function (string $slug) {
    $c = DB::table('cafes')->where('slug', $slug)->whereNull('deleted_at')->first();
    if (!$c) {
        return redirect()->route('explore');
    }

    $priceSymbols = [1 => '$', 2 => '$$', 3 => '$$$', 4 => '$$$$'];
    $price = $priceSymbols[$c->price_range_new ?? 2] ?? '$$';

    // Menu nyata
    $menuItems = DB::table('menu_items')
        ->join('menu_categories', 'menu_categories.id', '=', 'menu_items.category_id')
        ->where('menu_items.cafe_id', $c->id)
        ->where('menu_items.is_available', true)
        ->select(['menu_items.name', 'menu_items.description', 'menu_items.price', 'menu_categories.name as category'])
        ->limit(12)
        ->get();

    $menu = [];
    $cats = ['Semua'];
    $bgColors = ['#6b4a35', '#7d5a42', '#7a8a55', '#a3845f', '#8a6a55', '#9a7b62'];
    foreach ($menuItems as $idx => $m) {
        $color = $bgColors[$idx % count($bgColors)];
        $menu[] = [$m->name, $m->description ?? 'Pilihan spesial dari bar kami', (int) $m->price, $m->category, Str::slug($m->name), $color];
        if (!in_array($m->category, $cats, true)) {
            $cats[] = $m->category;
        }
    }
    if (empty($menu)) {
        $menu = [
            ['Manual Brew in House Beans', 'Signature house selection designed for balance clarity', 45000, 'Kopi', 'manual-brew', '#6b4a35'],
            ['Magic Potion', 'Iced Latte W Unique Berry Hint', 40000, 'Kopi', 'magic-potion', '#7d5a42'],
        ];
    }

    // Ulasan nyata
    $realReviews = DB::table('reviews')
        ->join('users', 'users.id', '=', 'reviews.user_id')
        ->where('reviews.cafe_id', $c->id)
        ->where('reviews.status', 'approved')
        ->whereNull('reviews.deleted_at')
        ->select(['reviews.comment', 'reviews.rating', 'reviews.created_at', 'users.name as user_name', 'reviews.is_anonymous'])
        ->limit(3)
        ->get();

    $reviewTotal = DB::table('reviews')
        ->where('cafe_id', $c->id)
        ->where('status', 'approved')
        ->whereNull('deleted_at')
        ->count();

    $reviews = [];
    foreach ($realReviews as $rev) {
        $name = $rev->is_anonymous ? 'Pengguna Anonim' : $rev->user_name;
        $initials = collect(explode(' ', $name))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->join('');
        $reviews[] = [$name, $initials, date('j F Y', strtotime($rev->created_at)), $rev->comment];
    }
    // Kafe Serupa nyata
    $similarCafes = DB::table('cafes')
        ->leftJoin('user_saved_cafes as saved', function ($join) {
            $join->on('saved.cafe_id', '=', 'cafes.id')->where('saved.user_id', Auth::id() ?? 0);
        })
        ->where('id', '<>', $c->id)
        ->where('status', 'active')
        ->whereNull('deleted_at')
        ->limit(3)
        ->select('cafes.*', 'saved.user_id as saved_by_user')
        ->get();

    $similar = [];
    foreach ($similarCafes as $sim) {
        $similar[] = [
            $sim->name,
            $sim->slug,
            number_format((float) ($sim->avg_rating ?? 0), 1),
            'Batam Center',
            $priceSymbols[$sim->price_range_new ?? 2] ?? '$$',
            $sim->tagline ?? 'Kopi spesialti',
            '#a3845f',
            $sim->public_id,
            $sim->saved_by_user !== null,
        ];
    }

    $cafeData = [
        'public_id' => $c->public_id,
        'slug' => $c->slug,
        'name' => $c->name,
        'kind' => 'KOPI SPESIALTI â€¢ ' . mb_strtoupper($c->tagline ?? 'CAFE BATAM'),
        'rating' => number_format((float) ($c->avg_rating ?? 0), 1),
        'reviews' => number_format((int) ($c->review_count ?? 0)),
        'price' => $price,
        'area' => 'Batam Center',
        'about' => $c->description ?? 'Tempat yang tepat untuk menikmati kopi berkualitas dengan racikan barista berpengalaman.',
        'name_map' => $c->name,
        'address' => $c->address ?? 'Batam Center, Batam',
        'lat' => $c->latitude ?? 1.1301,
        'lng' => $c->longitude ?? 104.0529,
    ];

    $gallery = DB::table('cafe_photos')->where('cafe_id', $c->id)
        ->orderByDesc('is_cover')->orderBy('id')->get(['path as src'])
        ->map(fn ($photo, $index) => [
            'src' => $photo->src,
            'bg' => ['#6b4a35', '#8a6a55', '#a3845f', '#7d5a42', '#9a7b62', '#6f4f3a'][$index % 6],
        ])->all();
    if ($gallery === []) {
        $gallery = [['src' => null, 'bg' => '#6b4a35']];
    }

    return view('dashboard', [
        'cafe' => $cafeData,
        'gallery' => $gallery,
        'menu' => $menu,
        'cats' => $cats,
        'reviews' => $reviews,
        'reviewTotal' => $reviewTotal,
        'similar' => $similar,
    ]);
})->name('cafe.detail');

Route::get('/dashboard', function () {
    $firstCafe = DB::table('cafes')->where('status', 'active')->whereNull('deleted_at')->first();
    if ($firstCafe) {
        return redirect()->route('cafe.detail', $firstCafe->slug);
    }
    return redirect()->route('explore');
})->name('dashboard');

// Halaman Explore (Mengambil kafe nyata dari database)
Route::get('/explore', function () {
    $cafes = DB::table('cafes')
        ->where('status', 'active')
        ->whereNull('deleted_at')
        ->orderByDesc('avg_rating')
        ->get();

    $coffee = [
        ['label' => 'Jenis Beans',    'name' => 'bean',  'type' => 'chip', 'input' => 'checkbox', 'options' => ['Single Origin', 'Blend']],
        ['label' => 'Roasting Level', 'name' => 'roast', 'type' => 'chip', 'input' => 'checkbox', 'options' => ['Light', 'Medium', 'Dark']],
    ];
    $general = [
        ['label' => 'Rentang harga', 'name' => 'price',    'type' => 'chip', 'input' => 'checkbox', 'options' => ['$', '$$', '$$$', '$$$$']],
        ['label' => 'Fasilitas',     'name' => 'facility', 'type' => 'fac',  'input' => 'checkbox', 'options' => ['WiFi', 'Outdoor', 'Stopkontak', 'Indoor AC']],
        ['label' => 'Rating',        'name' => 'rating',   'type' => 'rate', 'input' => 'radio',    'options' => ['3.0', '3.5', '4.0', '4.5']],
    ];

    $priceSymbols = [1 => '$', 2 => '$$', 3 => '$$$', 4 => '$$$$'];

    $formatCafe = function ($c) use ($priceSymbols) {
        $price = $priceSymbols[$c->price_range_new ?? 2] ?? '$$';
        return [
            'name' => $c->name,
            'slug' => $c->slug,
            'rating' => number_format((float) ($c->avg_rating ?? 0), 1),
            'reviews' => number_format((int) ($c->review_count ?? 0)),
            'address' => $c->address ?? 'Batam Center, Batam',
            'tags' => [$c->tagline ?? 'Specialty Coffee'],
            'price' => $price,
            'dist' => '1.2',
            'close' => '22.00',
            'bg' => '#6b4a35',
            'beans' => ['Single Origin', 'Blend'],
            'roast' => 'Medium',
            'self' => (bool) ($c->has_self_roasting ?? false),
            'fac' => ['WiFi', 'Stopkontak', 'Indoor AC'],
            'feats' => ['i-bean', 'i-cup', 'ex-plug'],
        ];
    };

    $nearby = $cafes->take(3)->map($formatCafe)->all();
    $popular = $cafes->map($formatCafe)->all();

    return view('explore', compact('coffee', 'general', 'nearby', 'popular'));
})->name('explore');

Route::get('/cafes/{slug}/reviews', function (string $slug) {
    $cafe = DB::table('cafes')->where('slug', $slug)->where('status', 'active')->whereNull('deleted_at')->first();
    abort_unless($cafe, 404);
    return view('reviews', ['cafe' => [
        'public_id' => $cafe->public_id,
        'slug' => $cafe->slug,
        'name' => $cafe->name,
        'area' => $cafe->address ?? 'Batam',
    ]]);
})->name('cafe.reviews');
Route::get('/reviews', function () {
    $cafe = DB::table('cafes')->where('status', 'active')->whereNull('deleted_at')->orderBy('id')->first(['slug']);
    return $cafe ? redirect()->route('cafe.reviews', $cafe->slug) : redirect()->route('explore');
})->name('reviews');
Route::view('/checkout', 'checkout')->middleware('auth')->name('checkout');
Route::post('/checkout', function () {
    return redirect()->route('orders');
})->name('checkout.pay');
Route::view('/pesanan', 'pesanan')->name('orders');

Route::view('/profil', 'profil')->middleware('auth')->name('profile');

// ===== 4. HALAMAN ADMIN =====

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::post('/logout', function () {
        Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/kelola', [DashboardController::class, 'kelola'])->name('kelola');
    Route::get('/kelolabeans', [DashboardController::class, 'kelolabeans'])->name('kelolabeans');
    Route::get('/review', [DashboardController::class, 'review'])->name('review');
    Route::get('/laporan', [DashboardController::class, 'laporan'])->name('laporan');
    Route::get('/owner-baru', [DashboardController::class, 'ownerBaru'])->name('owner-baru');
    Route::post('/owner-baru', [DashboardController::class, 'storeOwner'])->name('owner-baru.store');
    Route::get('/pengaturan', [DashboardController::class, 'pengaturan'])->name('pengaturan');
    Route::view('/moderation', 'admin.moderation')->name('moderation');
    Route::view('/orders', 'admin.orders')->name('orders');
});


// ===== 5. HALAMAN OWNER CAFE =====

Route::redirect('/owner', '/owner/dashboard');

Route::prefix('owner')->name('owner.')->middleware(['auth', 'cafe_owner'])->group(function () {
    Route::post('/logout', function () {
        Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
    Route::get('/daftarkan-kafe', [OwnerDashboardController::class, 'daftarkanCafe'])->name('daftarkan-kafe');
    Route::get('/dashboard', [OwnerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/kelola', [OwnerDashboardController::class, 'kelola'])->name('kelola');
    Route::get('/kelolabeans', [OwnerDashboardController::class, 'kelolabeans'])->name('kelolabeans');
    Route::get('/review', [OwnerDashboardController::class, 'review'])->name('review');
    Route::get('/pesanan', [OwnerDashboardController::class, 'pesanan'])->name('pesanan');
    Route::get('/menu', [OwnerDashboardController::class, 'menu'])->name('menu');
    Route::get('/pengaturan', [OwnerDashboardController::class, 'pengaturan'])->name('pengaturan');
});
