<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class OperationalDemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Data dummy hanya boleh dibuat di environment local/testing.');
        }

        $this->call(MasterDataSeeder::class);
        DB::transaction(function (): void {
            $now = now();
            $areaIds = DB::table('areas')->where('is_active', true)->orderBy('id')->pluck('id');
            $categoryIds = DB::table('menu_categories')->orderBy('id')->pluck('id');
            if ($areaIds->isEmpty() || $categoryIds->isEmpty()) {
                throw new RuntimeException('Master data area dan kategori menu harus tersedia.');
            }

            $owners = [];
            for ($i = 1; $i <= 15; $i++) {
                $email = sprintf('operasional.owner%02d@example.test', $i);
                $ownerId = DB::table('users')->where('email', $email)->value('id');
                if (!$ownerId) {
                    $ownerId = DB::table('users')->insertGetId([
                        'public_id' => (string) Str::uuid(), 'name' => "Pemilik Demo $i", 'email' => $email,
                        'username' => sprintf('oper_owner_%02d', $i), 'password' => Hash::make('DemoUser123!'),
                        'role' => 'owner', 'status' => 'active', 'email_verified_at' => $now,
                        'phone' => sprintf('628123450%04d', $i), 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                $owners[] = $ownerId;
                $this->ensureUserSupportRows($ownerId);
            }

            $users = [];
            for ($i = 1; $i <= 60; $i++) {
                $email = sprintf('operasional.user%03d@example.test', $i);
                $userId = DB::table('users')->where('email', $email)->value('id');
                if (!$userId) {
                    $userId = DB::table('users')->insertGetId([
                        'public_id' => (string) Str::uuid(), 'name' => "Pelanggan Demo $i", 'email' => $email,
                        'username' => sprintf('oper_user_%03d', $i), 'password' => Hash::make('DemoUser123!'),
                        'role' => 'user', 'status' => 'active', 'email_verified_at' => $now,
                        'phone' => sprintf('628123460%04d', $i), 'latitude' => 1.045 + ($i % 10) * 0.001,
                        'longitude' => 104.030 + ($i % 10) * 0.001, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                $users[] = $userId;
                $this->ensureUserSupportRows($userId);
            }

            $cafes = [];
            for ($i = 1; $i <= 15; $i++) {
                $slug = sprintf('operasional-kafe-%02d', $i);
                $cafeId = DB::table('cafes')->where('slug', $slug)->value('id');
                if (!$cafeId) {
                    $cafeId = DB::table('cafes')->insertGetId([
                        'public_id' => (string) Str::uuid(), 'owner_id' => $owners[$i - 1],
                        'name' => "Kedai Kopi Demo $i", 'slug' => $slug, 'tagline' => 'Kopi lokal dan suasana nyaman',
                        'description' => 'Kafe dummy untuk simulasi operasional Coffenfo.',
                        'coffee_note' => 'Menyajikan biji kopi pilihan Nusantara.', 'address' => "Area Batam, Blok $i",
                        'area_id' => $areaIds[($i - 1) % $areaIds->count()], 'city' => 'Batam',
                        'latitude' => 1.045 + ($i % 10) * 0.001, 'longitude' => 104.030 + ($i % 10) * 0.001,
                        'phone' => sprintf('62777810%04d', $i), 'price_range' => 'mid', 'price_range_new' => 2,
                        'has_self_brewing' => $i % 2 === 0, 'accepts_orders' => true, 'is_visible' => true,
                        'avg_rating' => 0, 'review_count' => 0, 'status' => 'active', 'is_active' => true,
                        'verified_by' => $owners[$i - 1], 'verified_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                $cafes[] = $cafeId;
                for ($day = 0; $day < 7; $day++) {
                    DB::table('opening_hours')->insertOrIgnore([
                        'cafe_id' => $cafeId, 'day' => $day, 'open_time' => '08:00:00', 'close_time' => '22:00:00',
                        'is_closed' => false, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                if (!DB::table('cafe_photos')->where('cafe_id', $cafeId)->where('caption', 'Foto kafe demo')->exists()) {
                    DB::table('cafe_photos')->insert([
                        'cafe_id' => $cafeId, 'path' => "https://example.test/demo/cafe-$i.jpg",
                        'caption' => 'Foto kafe demo', 'is_cover' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            $menus = [];
            for ($i = 1; $i <= 60; $i++) {
                $cafeId = $cafes[intdiv($i - 1, 4)];
                $name = ['Kopi Susu Gula Aren', 'V60 Arabika', 'Cold Brew', 'Latte'][$i % 4] . " Demo $i";
                $menuId = DB::table('menu_items')->where('cafe_id', $cafeId)->where('name', $name)->value('id');
                if (!$menuId) {
                    $menuId = DB::table('menu_items')->insertGetId([
                        'public_id' => (string) Str::uuid(), 'cafe_id' => $cafeId,
                        'category_id' => $categoryIds[($i - 1) % $categoryIds->count()], 'name' => $name,
                        'description' => 'Menu dummy untuk simulasi pemesanan.', 'price' => 18000 + ($i % 5) * 3000,
                        'image_url' => "https://example.test/demo/menu-$i.jpg", 'is_available' => true,
                        'is_active' => true, 'sort_order' => $i % 10, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                $menus[] = $menuId;
            }

            $visits = [];
            for ($i = 1; $i <= 60; $i++) {
                $userId = $users[$i - 1];
                $cafeId = $cafes[($i - 1) % count($cafes)];
                $visitId = DB::table('visits')->where('user_id', $userId)->where('cafe_id', $cafeId)->value('id');
                if (!$visitId) {
                    $visitId = DB::table('visits')->insertGetId([
                        'user_id' => $userId, 'cafe_id' => $cafeId, 'checkin_latitude' => 1.045,
                        'checkin_longitude' => 104.030, 'visited_at' => $now->copy()->subDays($i % 30),
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                $visits[$i - 1] = $visitId;
                if (!DB::table('reviews')->where('user_id', $userId)->where('cafe_id', $cafeId)->exists()) {
                    DB::table('reviews')->insert([
                        'public_id' => (string) Str::uuid(), 'user_id' => $userId, 'cafe_id' => $cafeId,
                        'visit_id' => $visitId, 'rating' => 3 + ($i % 3),
                        'comment' => "Pengalaman kunjungan demo $i, kopi enak dan pelayanan ramah.",
                        'status' => 'approved', 'has_photo' => false, 'is_featured' => false,
                        'helpful_count' => 0, 'is_anonymous' => false,
                        'created_at' => $now->copy()->subDays($i % 30), 'updated_at' => $now,
                    ]);
                }
            }

            for ($i = 1; $i <= 30; $i++) {
                $userId = $users[$i - 1];
                $cafeId = $cafes[($i - 1) % count($cafes)];
                $menuId = $menus[(($i - 1) * 2) % count($menus)];
                $menu = DB::table('menu_items')->where('id', $menuId)->first();
                $orderCode = sprintf('DEMOOP%06d', $i);
                $orderId = DB::table('orders')->where('order_code', $orderCode)->value('id');
                if ($orderId) continue;
                $subtotal = $menu->price;
                $orderId = DB::table('orders')->insertGetId([
                    'public_id' => (string) Str::uuid(), 'order_code' => $orderCode, 'user_id' => $userId,
                    'cafe_id' => $cafeId, 'order_type' => $i % 2 ? 'takeaway' : 'dine_in',
                    'customer_name' => "Pelanggan Demo $i", 'source' => 'app',
                    'customer_note' => 'Pesanan data demo', 'status' => 'completed', 'subtotal' => $subtotal,
                    'service_fee' => 2500, 'discount_amount' => 0, 'total_amount' => $subtotal + 2500,
                    'payment_method' => 'qris', 'payment_status' => 'paid', 'est_prep_min' => 10, 'est_prep_max' => 15,
                    'paid_at' => $now, 'accepted_at' => $now, 'completed_at' => $now,
                    'created_at' => $now->copy()->subDays($i % 30), 'updated_at' => $now,
                ]);
                DB::table('order_items')->insert([
                    'order_id' => $orderId, 'menu_item_id' => $menuId, 'item_name' => $menu->name,
                    'unit_price' => $subtotal, 'quantity' => 1, 'line_total' => $subtotal,
                ]);
                DB::table('order_status_history')->insert([
                    'order_id' => $orderId, 'from_status' => null, 'to_status' => 'completed',
                    'changed_by' => $owners[($i - 1) % count($owners)], 'note' => 'Pesanan demo selesai', 'created_at' => $now,
                ]);
                DB::table('payments')->insert([
                    'public_id' => (string) Str::uuid(), 'order_id' => $orderId, 'method' => 'qris',
                    'channel' => 'qris', 'provider' => 'demo', 'provider_ref' => $orderCode,
                    'amount' => $subtotal + 2500, 'status' => 'paid', 'paid_at' => $now,
                    'callback_payload' => json_encode(['demo' => true]), 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        });
    }

    private function ensureUserSupportRows(int $userId): void
    {
        DB::table('user_preferences')->insertOrIgnore(['user_id' => $userId]);
        DB::table('user_points')->insertOrIgnore(['user_id' => $userId, 'balance' => 0]);
        DB::table('user_privacy_settings')->insertOrIgnore(['user_id' => $userId]);
    }
}
