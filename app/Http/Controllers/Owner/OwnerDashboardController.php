<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OwnerDashboardController extends Controller
{
    public function daftarkanCafe(): RedirectResponse
    {
        return redirect()->route('owner.kelola', ['mode' => 'create']);
    }

    public function index(): View
    {
        $cafeInfo = [
            'name' => 'Lintas Coffe & Space',
            'sidebar_name' => 'Grind Now Coffee Bar',
            'area' => 'Batam Center',
            'status_label' => 'Online · Menerima Pesanan',
            'timestamp' => 'Minggu, 25 Okt 2026 · 14:35 WIB',
        ];

        $stats = [
            [
                'title' => 'Pesanan Hari Ini',
                'value' => '39',
                'note' => '+12% dari kemarin',
                'note_class' => 'is-positive',
                'icon' => 'bi-bag',
                'icon_class' => 'icon-amber',
            ],
            [
                'title' => 'Pendapatan Hari Ini',
                'value' => 'Rp 2.450.000',
                'note' => 'Dari 28 pesanan selesai',
                'note_class' => 'is-muted',
                'icon' => 'bi-wallet2',
                'icon_class' => 'icon-green',
            ],
            [
                'title' => 'Rating Rata-rata',
                'value' => '4.7',
                'note' => 'Dari 128 ulasan',
                'note_class' => 'is-muted',
                'icon' => 'bi-star',
                'icon_class' => 'icon-gold',
            ],
            [
                'title' => 'Review Menunggu',
                'value' => '4',
                'note' => 'Perlu dibalas',
                'note_class' => 'is-danger',
                'icon' => 'bi-chat-square-text',
                'icon_class' => 'icon-rose',
            ],
        ];

        $topMenus = [
            ['name' => 'Kopi Susu Gula Aren', 'sold' => 86, 'percent' => 100],
            ['name' => 'Cappuccino', 'sold' => 64, 'percent' => 74],
            ['name' => 'Matcha Latte', 'sold' => 52, 'percent' => 60],
            ['name' => 'Croissant Mentega', 'sold' => 41, 'percent' => 48],
            ['name' => 'Kentang Goreng', 'sold' => 37, 'percent' => 43],
        ];

        $recentOrders = [
            [
                'id' => '#CF-1048',
                'customer' => 'Andi Pratama',
                'total' => 'Rp 82.000',
                'status' => 'Menunggu Konfirmasi',
                'status_class' => 'status-pending',
            ],
            [
                'id' => '#CF-1047',
                'customer' => 'Siti Aisyah',
                'total' => 'Rp 60.000',
                'status' => 'Menunggu Konfirmasi',
                'status_class' => 'status-pending',
            ],
            [
                'id' => '#CF-1045',
                'customer' => 'Nadia Putri',
                'total' => 'Rp 76.000',
                'status' => 'Diproses',
                'status_class' => 'status-processing',
            ],
            [
                'id' => '#CF-1040',
                'customer' => 'Dimas Saputra',
                'total' => 'Rp 52.000',
                'status' => 'Selesai',
                'status_class' => 'status-done',
            ],
        ];

        $recentReviews = [
            [
                'initials' => 'NP',
                'avatar_class' => 'avatar-tan',
                'name' => 'Nadia P.',
                'rating' => 5,
                'comment' => 'Kopi susunya pas, tidak terlalu manis. Suka suasananya.',
            ],
            [
                'initials' => 'RA',
                'avatar_class' => 'avatar-taupe',
                'name' => 'Raka A.',
                'rating' => 5,
                'comment' => 'V60 Flores-nya wangi dan bersih. Ada stopkontak.',
            ],
            [
                'initials' => 'LM',
                'avatar_class' => 'avatar-cocoa',
                'name' => 'Lina M.',
                'rating' => 5,
                'comment' => 'Latte art-nya cantik, tapi antrenya panjang di akhir pekan.',
            ],
        ];

        $revenueChart = [
            'this_week' => [
                'labels' => ['Sen 19', 'Sel 20', 'Rab 21', 'Kam 22', 'Jum 23', 'Sab 24', 'Min 25'],
                'values' => [1.8, 2.1, 1.6, 2.4, 2.9, 3.4, 2.45],
                'display' => ['1,8 jt', '2,1 jt', '1,6 jt', '2,4 jt', '2,9 jt', '3,4 jt', '2,45 jt'],
            ],
            'last_week' => [
                'labels' => ['Sen 12', 'Sel 13', 'Rab 14', 'Kam 15', 'Jum 16', 'Sab 17', 'Min 18'],
                'values' => [1.5, 1.9, 1.7, 2.0, 2.6, 3.1, 2.2],
                'display' => ['1,5 jt', '1,9 jt', '1,7 jt', '2,0 jt', '2,6 jt', '3,1 jt', '2,2 jt'],
            ],
        ];

        return view('owner.dashboard.index', compact(
            'cafeInfo',
            'stats',
            'topMenus',
            'recentOrders',
            'recentReviews',
            'revenueChart',
        ));
    }

    public function kelola(): View
    {
        $cafe = [
            'name' => 'Grind Now Coffe Bar',
            'category' => 'Kopi spesialti',
            'description' => 'Cafe nyaman di Batam Center dengan kopi spesialti, area kerja, dan menu makanan ringan. Cocok untuk bekerja maupun berkumpul.',
            'address' => 'Permata Regency, Blok DD No. 9, Baloi Indah, Batam',
            'area' => 'Batam Center',
            'price_range' => '$$ · Rp 20.000 – 50.000',
            'accepts_orders' => true,
            'is_listed' => true,
        ];

        $categories = [
            'Kopi spesialti',
            'Coffee Shop & Eatery',
            'Roastery & Brew Bar',
            'Grab & Go',
        ];

        $areas = [
            'Batam Center',
            'Nagoya',
            'Lubuk Baja',
            'Sekupang',
            'Bengkong',
            'Batu Aji',
        ];

        $priceRanges = [
            '$ · < Rp 20.000',
            '$$ · Rp 20.000 – 50.000',
            '$$$ · > Rp 50.000',
        ];

        $operatingHours = [
            ['day' => 'Senin', 'open' => '09:30', 'close' => '00:00', 'is_open' => true],
            ['day' => 'Selasa', 'open' => '09:30', 'close' => '00:00', 'is_open' => true],
            ['day' => 'Rabu', 'open' => '09:30', 'close' => '00:00', 'is_open' => true],
            ['day' => 'Kamis', 'open' => '09:30', 'close' => '00:00', 'is_open' => true],
            ['day' => 'Jumat', 'open' => '09:30', 'close' => '00:00', 'is_open' => true],
            ['day' => 'Sabtu', 'open' => '09:30', 'close' => '00:00', 'is_open' => true],
            ['day' => 'Minggu', 'open' => '09:30', 'close' => '00:00', 'is_open' => true],
        ];

        $photoSlots = [
            ['tone' => 'slot-espresso', 'label' => 'Area Bar Utama'],
            ['tone' => 'slot-sand', 'label' => 'Interior Meja Kerja'],
            ['tone' => 'slot-sage', 'label' => 'Area Outdoor'],
            ['tone' => 'slot-caramel', 'label' => 'Signature Brew'],
        ];

        $facilities = [
            ['name' => 'Wi-Fi Gratis', 'active' => true],
            ['name' => 'Stop Kontak', 'active' => true],
            ['name' => 'Ruangan ber-AC', 'active' => true],
            ['name' => 'Area Luar', 'active' => false],
            ['name' => 'Parkir Tersedia', 'active' => true],
            ['name' => 'Nyaman Untuk Kerja', 'active' => true],
        ];

        return view('owner.dashboard.kelola', [
            'timestamp' => 'Minggu, 25 Okt 2026 · 14:35 WIB',
            'cafe' => $cafe,
            'categories' => $categories,
            'areas' => $areas,
            'priceRanges' => $priceRanges,
            'operatingHours' => $operatingHours,
            'photoSlots' => $photoSlots,
            'facilities' => $facilities,
        ]);
    }

    public function kelolabeans(): View
    {
        $beans = [
            [
                'id' => 1,
                'name' => 'Gayo Wine Process',
                'origin' => 'Gayo, Aceh',
                'type' => 'single_origin',
                'process' => 'Natural',
                'roast' => 'Light',
                'flavors' => ['Fruity', 'Floral'],
                'stock' => 'Tersedia',
            ],
            [
                'id' => 2,
                'name' => 'Flores Bajawa',
                'origin' => 'Bajawa, NTT',
                'type' => 'single_origin',
                'process' => 'Washed',
                'roast' => 'Medium',
                'flavors' => ['Chocolate', 'Nutty'],
                'stock' => 'Tersedia',
            ],
            [
                'id' => 3,
                'name' => 'Toraja Sapan',
                'origin' => 'Toraja, Sulsel',
                'type' => 'single_origin',
                'process' => 'Honey',
                'roast' => 'Medium',
                'flavors' => ['Caramel', 'Spicy'],
                'stock' => 'Menipis',
            ],
            [
                'id' => 4,
                'name' => 'Kintamani Bali',
                'origin' => 'Kintamani, Bali',
                'type' => 'single_origin',
                'process' => 'Washed',
                'roast' => 'Light',
                'flavors' => ['Citrus', 'Tea-like'],
                'stock' => 'Tersedia',
            ],
            [
                'id' => 5,
                'name' => 'Java Preanger',
                'origin' => 'Garut, Jabar',
                'type' => 'single_origin',
                'process' => 'Washed',
                'roast' => 'Dark',
                'flavors' => ['Smoky', 'Cocoa'],
                'stock' => 'Habis',
            ],
            [
                'id' => 6,
                'name' => 'House Blend Lintas',
                'origin' => 'Blend · Arabica',
                'type' => 'blend',
                'process' => 'Washed',
                'roast' => 'Medium',
                'flavors' => ['Sweet', 'Balanced'],
                'stock' => 'Menipis',
            ],
        ];

        return view('owner.dashboard.kelolabeans', [
            'timestamp' => 'Minggu, 25 Okt 2026 · 14:35 WIB',
            'beans' => $beans,
            'cafes' => DB::table('cafes')->where('owner_id', Auth::id())->whereNull('deleted_at')->orderBy('name')->get(['public_id', 'name']),
            'beanTypes' => DB::table('bean_types')->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'beanProcesses' => DB::table('bean_processes')->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'roastLevels' => DB::table('roast_levels')->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'flavorNotes' => DB::table('flavor_notes')->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function review(): View
    {
        $reviews = [
            [
                'id' => 1,
                'initials' => 'NP',
                'avatar_class' => 'avatar-tan',
                'author' => 'Nadia Putri',
                'date' => '24 Okt 2026',
                'order_item' => 'Kopi Susu Gula Aren',
                'rating' => 5,
                'status' => 'unreplied',
                'comment' => 'Kopi susunya pas, tidak terlalu manis. Suka suasana hangatnya untuk ngobrol sore.',
                'reply' => null,
                'reply_time' => null,
                'report_reason' => null,
                'period' => '7d',
            ],
            [
                'id' => 2,
                'initials' => 'RA',
                'avatar_class' => 'avatar-slate',
                'author' => 'Raka Aditya',
                'date' => '23 Okt 2026',
                'order_item' => 'V60 Flores Bajawa',
                'rating' => 5,
                'status' => 'replied',
                'comment' => 'V60 Flores-nya wangi dan bersih. Barista membantu pilih biji sesuai selera. Ada stopkontak untuk kerja santai.',
                'reply' => 'Terima kasih Kak Raka! Senang V60-nya cocok. Ditunggu kunjungan berikutnya.',
                'reply_time' => '2 hari lalu',
                'report_reason' => null,
                'period' => '7d',
            ],
            [
                'id' => 3,
                'initials' => 'AN',
                'avatar_class' => 'avatar-taupe',
                'author' => 'Anonim_8821',
                'date' => '22 Okt 2026',
                'order_item' => 'Tidak ada pesanan',
                'rating' => 2,
                'status' => 'reported',
                'comment' => 'Tempat jelek! Kopi basi. Hubungi WA 0812-xxxx untuk promo dan diskon besar.',
                'reply' => null,
                'reply_time' => null,
                'report_reason' => 'Spam / promosi eksternal',
                'period' => '7d',
            ],
            [
                'id' => 4,
                'initials' => 'LM',
                'avatar_class' => 'avatar-cocoa',
                'author' => 'Lina Marlina',
                'date' => '21 Okt 2026',
                'order_item' => 'Latte',
                'rating' => 4,
                'status' => 'unreplied',
                'comment' => 'Latte art-nya cantik, tapi antrenya panjang di akhir pekan.',
                'reply' => null,
                'reply_time' => null,
                'report_reason' => null,
                'period' => '30d',
            ],
        ];

        $ratingBreakdown = [
            ['star' => 5, 'count' => 82, 'percent' => 86],
            ['star' => 4, 'count' => 24, 'percent' => 32],
            ['star' => 3, 'count' => 7, 'percent' => 11],
            ['star' => 2, 'count' => 3, 'percent' => 5],
            ['star' => 1, 'count' => 2, 'percent' => 3],
        ];

        return view('owner.dashboard.review', [
            'timestamp' => 'Minggu, 25 Okt 2026 · 14:35 WIB',
            'cafeName' => 'Lintas Coffe & Space',
            'summaryStats' => [
                'total' => 128,
                'avg_rating' => '4.7',
                'unreplied' => 4,
                'replied' => 118,
                'reported' => 1,
                'cafes' => DB::table('cafes')->where('owner_id', Auth::id())->whereNull('deleted_at')->count(),
                'this_week' => DB::table('reviews')->join('cafes', 'cafes.id', '=', 'reviews.cafe_id')->where('cafes.owner_id', Auth::id())->whereNull('reviews.deleted_at')->where('reviews.created_at', '>=', now()->startOfWeek())->count(),
            ],
            'reviews' => $reviews,
            'ratingBreakdown' => $ratingBreakdown,
        ]);
    }

    public function pesanan(): View
    {
        $orders = [
            [
                'id' => '#CF-1048',
                'time' => '14:32 WIB',
                'channel' => 'Menu QR',
                'customer' => 'Andi Pratama',
                'customer_tag' => 'Pelanggan cafe',
                'order_type' => 'Dine-in',
                'table_note' => 'Meja 05',
                'items' => ['2x Kopi Susu Gula Aren', '1x Roti Bakar Cokelat'],
                'note' => 'Less ice, gula 50%',
                'total' => 82000,
                'payment' => 'QRIS · Sudah dibayar',
                'status' => 'pending',
                'status_sub' => null,
                'date_group' => 'today',
            ],
            [
                'id' => '#CF-1047',
                'time' => '14:30 WIB',
                'channel' => 'Menu QR',
                'customer' => 'Siti Aisyah',
                'customer_tag' => 'Pelanggan cafe',
                'order_type' => 'Takeaway',
                'table_note' => 'Ambil di kasir',
                'items' => ['1x Cappuccino', '1x Croissant Mentega'],
                'note' => 'Kopi panas, tanpa gula',
                'total' => 60000,
                'payment' => 'Tunai · Bayar di kasir',
                'status' => 'pending',
                'status_sub' => null,
                'date_group' => 'today',
            ],
            [
                'id' => '#CF-1046',
                'time' => '14:28 WIB',
                'channel' => 'Menu QR',
                'customer' => 'Budi Santoso',
                'customer_tag' => 'Pelanggan cafe',
                'order_type' => 'Dine-in',
                'table_note' => 'Meja 12',
                'items' => ['2x Matcha Latte', '1x Kentang Goreng'],
                'note' => 'Saus dipisah',
                'total' => 93000,
                'payment' => 'QRIS · Sudah dibayar',
                'status' => 'pending',
                'status_sub' => null,
                'date_group' => 'today',
            ],
            [
                'id' => '#CF-1045',
                'time' => '14:24 WIB',
                'channel' => 'Menu QR',
                'customer' => 'Nadia Putri',
                'customer_tag' => 'Pelanggan cafe',
                'order_type' => 'Dine-in',
                'table_note' => 'Meja 03',
                'items' => ['2x Americano', '1x Pisang Goreng Madu'],
                'note' => 'Americano panas',
                'total' => 76000,
                'payment' => 'QRIS · Sudah dibayar',
                'status' => 'processing',
                'status_sub' => null,
                'date_group' => 'today',
            ],
            [
                'id' => '#CF-1044',
                'time' => '14:20 WIB',
                'channel' => 'Menu QR',
                'customer' => 'Rizky Maulana',
                'customer_tag' => 'Pelanggan cafe',
                'order_type' => 'Takeaway',
                'table_note' => 'Ambil di kasir',
                'items' => ['1x Caffè Latte', '1x Nasi Ayam Sambal'],
                'note' => 'Sambal dipisah',
                'total' => 74000,
                'payment' => 'Debit · Sudah dibayar',
                'status' => 'processing',
                'status_sub' => null,
                'date_group' => 'today',
            ],
            [
                'id' => '#CF-1043',
                'time' => '14:18 WIB',
                'channel' => 'Menu QR',
                'customer' => 'Dewi Lestari',
                'customer_tag' => 'Pelanggan cafe',
                'order_type' => 'Dine-in',
                'table_note' => 'Meja 08',
                'items' => ['3x Kopi Susu Gula Aren'],
                'note' => 'Semua less ice',
                'total' => 84000,
                'payment' => 'QRIS · Sudah dibayar',
                'status' => 'processing',
                'status_sub' => null,
                'date_group' => 'today',
            ],
            [
                'id' => '#CF-1042',
                'time' => '14:15 WIB',
                'channel' => 'Menu QR',
                'customer' => 'Fajar Hidayat',
                'customer_tag' => 'Pelanggan cafe',
                'order_type' => 'Dine-in',
                'table_note' => 'Meja 02',
                'items' => ['1x Cokelat Hangat', '1x Roti Bakar Cokelat'],
                'note' => 'Tanpa susu kental manis',
                'total' => 56000,
                'payment' => 'Tunai · Sudah dibayar',
                'status' => 'processing',
                'status_sub' => null,
                'date_group' => 'today',
            ],
            [
                'id' => '#CF-1041',
                'time' => '14:10 WIB',
                'channel' => 'Menu QR',
                'customer' => 'Maya Safitri',
                'customer_tag' => 'Pelanggan cafe',
                'order_type' => 'Takeaway',
                'table_note' => 'Ambil di kasir',
                'items' => ['2x Cappuccino', '1x Kentang Goreng'],
                'note' => 'Kopi panas, saus ekstra',
                'total' => 89000,
                'payment' => 'QRIS · Sudah dibayar',
                'status' => 'processing',
                'status_sub' => null,
                'date_group' => 'today',
            ],
            [
                'id' => '#CF-1040',
                'time' => '13:52 WIB',
                'channel' => 'Menu QR',
                'customer' => 'Dimas Saputra',
                'customer_tag' => 'Pelanggan cafe',
                'order_type' => 'Dine-in',
                'table_note' => 'Meja 07',
                'items' => ['1x Americano', '1x Croissant Mentega'],
                'note' => 'Americano dingin',
                'total' => 52000,
                'payment' => 'Debit · Sudah dibayar',
                'status' => 'done',
                'status_sub' => 'Disajikan pukul 14:06',
                'date_group' => 'today',
            ],
            [
                'id' => '#CF-1039',
                'time' => '13:36 WIB',
                'channel' => 'Menu QR',
                'customer' => 'Intan Permata',
                'customer_tag' => 'Pelanggan cafe',
                'order_type' => 'Takeaway',
                'table_note' => 'Ambil di kasir',
                'items' => ['1x Matcha Latte', '1x Pisang Goreng Madu'],
                'note' => 'Tanpa es',
                'total' => 62000,
                'payment' => 'Tunai · Belum dibayar',
                'status' => 'cancelled',
                'status_sub' => 'Dibatalkan pelanggan',
                'date_group' => 'today',
            ],
        ];

        return view('owner.dashboard.pesanan', [
            'timestamp' => 'Sabtu, 10 Okt 2026 · 14:35 WIB',
            'orders' => $orders,
            'baseMetrics' => [
                'total_count' => 36,
                'done_today' => 28,
                'revenue_today' => 2450000,
            ],
        ]);
    }

    public function menu(): View
    {
        $menus = [
            [
                'id' => 1,
                'name' => 'Kopi Susu Gula Aren',
                'description' => 'Espresso, susu segar, gula aren',
                'price' => 28000,
                'categories' => ['Kopi'],
                'available' => true,
                'tone' => 'tone-espresso',
                'image' => null,
            ],
            [
                'id' => 2,
                'name' => 'Cappuccino',
                'description' => 'Espresso dengan susu steamed',
                'price' => 30000,
                'categories' => ['Kopi'],
                'available' => true,
                'tone' => 'tone-sand',
                'image' => null,
            ],
            [
                'id' => 3,
                'name' => 'V60 Flores Bajawa',
                'description' => 'Manual brew single origin',
                'price' => 38000,
                'categories' => ['Kopi'],
                'available' => true,
                'tone' => 'tone-roast',
                'image' => null,
            ],
            [
                'id' => 4,
                'name' => 'Matcha Latte',
                'description' => 'Matcha premium dan susu',
                'price' => 34000,
                'categories' => ['Non-kopi'],
                'available' => true,
                'tone' => 'tone-sage',
                'image' => null,
            ],
            [
                'id' => 5,
                'name' => 'Croissant Mentega',
                'description' => 'Renyah, dipanggang pagi hari',
                'price' => 26000,
                'categories' => ['Makanan'],
                'available' => true,
                'tone' => 'tone-pastry',
                'image' => null,
            ],
            [
                'id' => 6,
                'name' => 'Kentang Goreng',
                'description' => 'Disajikan dengan saus pilihan',
                'price' => 24000,
                'categories' => ['Makanan', 'Camilan'],
                'available' => true,
                'tone' => 'tone-gold',
                'image' => null,
            ],
            [
                'id' => 7,
                'name' => 'Pisang Goreng Madu',
                'description' => 'Disajikan hangat',
                'price' => 22000,
                'categories' => ['Makanan', 'Camilan'],
                'available' => false,
                'tone' => 'tone-biscuit',
                'image' => null,
            ],
            [
                'id' => 8,
                'name' => 'Roti Bakar Cokelat',
                'description' => 'Roti tebal, cokelat leleh',
                'price' => 25000,
                'categories' => ['Makanan', 'Camilan'],
                'available' => true,
                'tone' => 'tone-cocoa',
                'image' => null,
            ],
        ];

        $categoryCounts = [
            'all' => 24,
            'Kopi' => 10,
            'Non-kopi' => 5,
            'Makanan' => 6,
            'Camilan' => 3,
        ];

        return view('owner.dashboard.menu', [
            'timestamp' => 'Minggu, 25 Okt 2026 · 14:35 WIB',
            'cafeName' => 'Grind Now Coffe Bar',
            'menus' => $menus,
            'categoryCounts' => $categoryCounts,
        ]);
    }

    public function pengaturan(): View
    {
        $cafe = DB::table('cafes')
            ->where('owner_id', Auth::id())
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->first(['id', 'public_id']);
        $paymentMethods = $cafe
            ? DB::table('cafe_payment_methods')->where('cafe_id', $cafe->id)->get()->keyBy('method')
            : collect();
        $qris = $paymentMethods->get('qris');

        $user = Auth::user();
        $ownerProfile = [
            'initials' => collect(explode(' ', trim($user->name)))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') ?: 'OW',
            'name' => $user->name,
            'email' => $user->email,
            'whatsapp' => $user->phone ?? '',
            'photo' => $user->photo,
            'role' => 'Pemilik Cafe',
            'cafe_name' => 'Lintas Coffe & Space',
        ];

        $paymentSettings = [
            'qris' => (bool) ($qris->is_enabled ?? false),
            'cash' => (bool) ($paymentMethods->get('cash')->is_enabled ?? false),
            'debit' => (bool) ($paymentMethods->get('debit_card')->is_enabled ?? false),
            'qris_merchant' => $qris->qris_merchant_name ?? '',
        ];

        $orderSettings = [
            'prep_time' => '12–15 menit',
            'max_active' => '15',
            'auto_accept' => false,
            'temp_closed' => false,
        ];

        $notificationSettings = [
            'new_order' => true,
            'new_review' => true,
            'daily_summary' => true,
        ];

        return view('owner.dashboard.pengaturan', [
            'timestamp' => 'Minggu, 25 Okt 2026 · 14:35 WIB',
            'ownerProfile' => $ownerProfile,
            'cafePublicId' => $cafe->public_id ?? null,
            'paymentSettings' => $paymentSettings,
            'orderSettings' => $orderSettings,
            'notificationSettings' => $notificationSettings,
        ]);
    }

    private function sectionPlaceholder(string $pageTitle, string $pageSubtitle): View
    {
        return view('owner.dashboard.placeholder', [
            'pageTitle' => $pageTitle,
            'pageSubtitle' => $pageSubtitle,
            'timestamp' => 'Minggu, 25 Okt 2026 · 14:35 WIB',
        ]);
    }
}
