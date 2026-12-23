<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserFeaturesController extends Controller
{
    private const CATEGORIES = ['review', 'points', 'order', 'recommendation', 'promo', 'system'];
    private const CATEGORY_LABELS = ['new_order' => 'order', 'new_review' => 'review', 'daily_summary' => 'system', 'report_email' => 'system', 'weekly_summary' => 'system', 'new_partnership' => 'system'];

    public function notifications(Request $request): JsonResponse
    {
        $data = $request->validate(['cursor' => ['sometimes', 'string', 'max:200'], 'limit' => ['sometimes', 'integer', 'between:1,50'], 'unread_only' => ['sometimes', 'boolean']]);
        $userId = $request->user()->id; $limit = $data['limit'] ?? 20;
        $query = DB::table('notifications')->where('user_id', $userId)->orderByDesc('id');
        if (isset($data['cursor'])) {
            $cursor = $this->decodeCursor($data['cursor']);
            if ($cursor === null) return $this->error('INVALID_CURSOR', 'Cursor tidak valid.', 400);
            $query->where('id', '<', $cursor);
        }
        if (!empty($data['unread_only'])) $query->whereNull('read_at');
        $rows = $query->limit($limit + 1)->get(['id', 'type', 'category', 'title', 'body', 'deep_link', 'data', 'read_at', 'created_at']);
        $more = $rows->count() > $limit; $items = $rows->take($limit)->map(fn ($r) => ['id' => (int) $r->id, 'type' => $r->type, 'category' => $r->category, 'title' => $r->title, 'body' => $r->body, 'deep_link' => $r->deep_link, 'data' => json_decode($r->data ?? 'null', true), 'read_at' => $r->read_at, 'created_at' => $r->created_at])->all();
        return $this->success(['items' => $items, 'unread_count' => DB::table('notifications')->where('user_id', $userId)->whereNull('read_at')->count(), 'next_cursor' => $more && $items ? $this->encodeCursor((int) end($items)['id']) : null]);
    }

    public function readNotification(Request $request, int $id): JsonResponse
    {
        $updated = DB::table('notifications')->where('id', $id)->where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        if (!$updated && !DB::table('notifications')->where('id', $id)->where('user_id', $request->user()->id)->exists()) return $this->error('NOT_FOUND', 'Notifikasi tidak ditemukan.', 404);
        return $this->success(['id' => $id, 'read' => true]);
    }

    public function readAllNotifications(Request $request): JsonResponse
    {
        $count = DB::table('notifications')->where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        return $this->success(['updated_count' => $count]);
    }

    public function registerDevice(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $rateKey = 'device_register:'.$userId;
        if (RateLimiter::tooManyAttempts($rateKey, 10)) return $this->error('TOO_MANY_REQUESTS', 'Batas pendaftaran perangkat tercapai.', 429);
        $data = $request->validate(['device_id' => ['required', 'string', 'max:64'], 'platform' => ['required', Rule::in(['android', 'ios'])], 'device_name' => ['sometimes', 'nullable', 'string', 'max:100'], 'app_version' => ['sometimes', 'nullable', 'string', 'max:20'], 'locale' => ['sometimes', 'nullable', 'string', 'max:10'], 'push_token' => ['sometimes', 'nullable', 'string', 'max:255'], 'push_enabled' => ['sometimes', 'boolean']]);
        DB::transaction(function () use ($userId, $data): void {
            if (!empty($data['push_token'])) DB::table('user_devices')->where('push_token', $data['push_token'])->where(function ($q) use ($userId, $data): void { $q->where('user_id', '<>', $userId)->orWhere('device_id', '<>', $data['device_id']); })->update(['push_token' => null, 'push_enabled' => false, 'updated_at' => now()]);
            $device = DB::table('user_devices')->where('user_id', $userId)->where('device_id', $data['device_id'])->first();
            $values = $data + ['last_seen_at' => now(), 'updated_at' => now()];
            if ($device) DB::table('user_devices')->where('id', $device->id)->update($values);
            else DB::table('user_devices')->insert($values + ['user_id' => $userId, 'created_at' => now()]);
        });
        RateLimiter::hit($rateKey, 3600);
        return $this->success(['device_id' => $data['device_id'], 'platform' => $data['platform'], 'push_enabled' => (bool) ($data['push_enabled'] ?? true)]);
    }

    public function deleteDevice(Request $request, string $deviceId): JsonResponse
    {
        $deleted = DB::table('user_devices')->where('user_id', $request->user()->id)->where('device_id', $deviceId)->delete();
        if (!$deleted) return $this->error('NOT_FOUND', 'Perangkat tidak ditemukan.', 404);
        return $this->success(['device_id' => $deviceId, 'deleted' => true]);
    }

    public function notificationPreferences(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $rows = DB::table('notification_preferences')->where('user_id', $userId)->get()->keyBy('category');
        $personalization = (bool) DB::table('user_privacy_settings')->where('user_id', $userId)->value('personalization_enabled');
        $items = [];
        $categories = $this->notificationCategories($request->user()->role);
        foreach ($categories as $category) {
            $storageCategory = self::CATEGORY_LABELS[$category] ?? $category;
            $row = $rows->get($storageCategory); $defaultPush = !in_array($category, ['recommendation', 'promo'], true);
            $push = $row ? (bool) $row->push_enabled : $defaultPush;
            if ($category === 'recommendation' && !$personalization) $push = false;
            $items[] = ['category' => $category, 'push_enabled' => $push, 'inapp_enabled' => $row ? (bool) $row->inapp_enabled : true];
        }
        return $this->success($items);
    }

    public function updateNotificationPreferences(Request $request): JsonResponse
    {
        $categories = $this->notificationCategories($request->user()->role);
        $data = $request->validate(['preferences' => ['required', 'array', 'min:1', 'max:6'], 'preferences.*.category' => ['required', Rule::in($categories)], 'preferences.*.push_enabled' => ['required', 'boolean'], 'preferences.*.inapp_enabled' => ['required', 'boolean']]);
        $categories = array_column($data['preferences'], 'category');
        if (count(array_unique($categories)) !== count($categories)) return $this->error('VALIDATION_ERROR', 'Kategori preferensi tidak boleh duplikat.', 422);
        $userId = (int) $request->user()->id;
        $personalization = (bool) DB::table('user_privacy_settings')->where('user_id', $userId)->value('personalization_enabled');
        foreach ($data['preferences'] as $preference) {
            $push = $preference['push_enabled'] && !($preference['category'] === 'recommendation' && !$personalization);
            DB::table('notification_preferences')->updateOrInsert(['user_id' => $userId, 'category' => self::CATEGORY_LABELS[$preference['category']] ?? $preference['category']], ['push_enabled' => $push, 'inapp_enabled' => $preference['inapp_enabled'], 'updated_at' => now()]);
        }
        return $this->notificationPreferences($request);
    }

    public function securitySettings(Request $request): JsonResponse
    {
        $enabled = DB::table('user_security_settings')->where('user_id', $request->user()->id)->value('new_device_alert');
        return $this->success(['new_device_alert' => $enabled === null || (bool) $enabled]);
    }

    public function updateSecuritySettings(Request $request): JsonResponse
    {
        $data = $request->validate(['new_device_alert' => ['required', 'boolean']]);
        DB::table('user_security_settings')->updateOrInsert(
            ['user_id' => $request->user()->id],
            ['new_device_alert' => $data['new_device_alert'], 'updated_at' => now(), 'created_at' => now()],
        );
        return $this->securitySettings($request);
    }

    private function notificationCategories(string $role): array
    {
        return match ($role) {
            'owner' => ['new_order', 'new_review', 'daily_summary'],
            'admin' => ['report_email', 'weekly_summary', 'new_partnership'],
            default => self::CATEGORIES,
        };
    }

    public function privacy(Request $request): JsonResponse
    {
        $row = DB::table('user_privacy_settings')->where('user_id', $request->user()->id)->first();
        return $this->success(['personalization_enabled' => (bool) ($row->personalization_enabled ?? false), 'location_enabled' => (bool) ($row->location_enabled ?? false), 'consent_version' => $row->consent_version ?? null, 'consented_at' => $row->consented_at ?? null]);
    }

    public function updatePrivacy(Request $request): JsonResponse
    {
        $data = $request->validate(['personalization_enabled' => ['sometimes', 'boolean'], 'location_enabled' => ['sometimes', 'boolean']]);
        if (!$data) return $this->error('VALIDATION_ERROR', 'Setidaknya satu pengaturan privasi harus disediakan.', 422);
        $userId = (int) $request->user()->id; $wasEnabled = (bool) DB::table('user_privacy_settings')->where('user_id', $userId)->value('personalization_enabled');
        DB::transaction(function () use ($data, $userId, $wasEnabled): void {
            $current = DB::table('user_privacy_settings')->where('user_id', $userId)->first();
            $personal = $data['personalization_enabled'] ?? (bool) ($current->personalization_enabled ?? false);
            $location = $data['location_enabled'] ?? (bool) ($current->location_enabled ?? false);
            DB::table('user_privacy_settings')->updateOrInsert(['user_id' => $userId], ['personalization_enabled' => $personal, 'location_enabled' => $location, 'consent_version' => $personal ? 'v1' : null, 'consented_at' => $personal ? ($wasEnabled ? ($current->consented_at ?? now()) : now()) : null, 'updated_at' => now()]);
            if (!$personal && $wasEnabled) foreach (['user_events', 'user_taste_weights', 'user_cafe_scores'] as $table) DB::table($table)->where('user_id', $userId)->delete();
            if (!$location) DB::table('user_locations')->where('user_id', $userId)->delete();
        });
        return $this->privacy($request);
    }

    public function storeEvents(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $rateKey = 'user_events:'.$userId;
        if (RateLimiter::tooManyAttempts($rateKey, 60)) return $this->error('TOO_MANY_REQUESTS', 'Batas pencatatan event tercapai.', 429);
        if (strlen((string) $request->getContent()) > 20480) return $this->error('PAYLOAD_TOO_LARGE', 'Payload event melebihi 20 KB.', 413);
        $data = $request->validate(['events' => ['required', 'array', 'min:1', 'max:50'], 'events.*.client_event_id' => ['required', 'uuid'], 'events.*.client_ts' => ['sometimes', 'date'], 'events.*.event_type' => ['required', Rule::in(['impression', 'click', 'search_click', 'directions_click', 'share'])], 'events.*.cafe_id' => ['sometimes', 'nullable', 'uuid'], 'events.*.surface' => ['required', 'string', 'max:30'], 'events.*.position' => ['sometimes', 'integer', 'between:0,255'], 'events.*.rec_request_id' => ['required', 'uuid'], 'events.*.query_text' => ['sometimes', 'string', 'max:100']]);
        if ($request->user()->status !== 'active' || !DB::table('user_privacy_settings')->where('user_id', $userId)->value('personalization_enabled')) {
            RateLimiter::hit($rateKey, 60);
            return $this->success(['accepted' => 0]);
        }
        $accepted = 0; $now = now();
        foreach ($data['events'] as $event) {
            $issued = Cache::get('reco_request:'.$userId.':'.$event['rec_request_id']);
            if (!$issued) continue;
            $cafeId = null;
            if (!empty($event['cafe_id'])) {
                $cafeId = DB::table('cafes')->where('public_id', $event['cafe_id'])->where('status', 'active')->whereNull('deleted_at')->value('id');
                if (!$cafeId) continue;
            }
            $queryText = trim((string) ($event['query_text'] ?? ''));
            if ($queryText !== '' && (mb_strlen($queryText) < 2 || preg_match('/(?:\b[\w.+-]+@[\w.-]+\.[A-Za-z]{2,}\b|(?:\+?\d[\d ()-]{7,}\d)|https?:\/\/|www\.)/i', $queryText))) $queryText = null;
            $clientTs = isset($event['client_ts']) ? \Illuminate\Support\Carbon::parse($event['client_ts']) : null;
            if (!$clientTs || $clientTs->gt($now) || $clientTs->lt($now->copy()->subDay())) $clientTs = $now;
            if (!in_array($event['surface'], ['home', 'search', 'cafe_detail', 'similar', 'wishlist', 'map', 'menu', 'feed'], true)) continue;
            if ($event['event_type'] === 'impression' && $cafeId && DB::table('user_events')->where('user_id', $userId)->where('cafe_id', $cafeId)->where('surface', $event['surface'])->where('event_type', 'impression')->where('rec_request_id', $event['rec_request_id'])->exists()) continue;
            $inserted = DB::table('user_events')->insertOrIgnore(['user_id' => $userId, 'client_event_id' => $event['client_event_id'], 'client_ts' => $clientTs, 'event_type' => $event['event_type'], 'cafe_id' => $cafeId, 'query_text' => $queryText !== '' ? $queryText : null, 'surface' => $event['surface'], 'position' => $event['position'] ?? null, 'rec_request_id' => $event['rec_request_id'], 'model_version' => $issued['model_version'] ?? null, 'created_at' => $now]);
            $accepted += $inserted;
        }
        RateLimiter::hit($rateKey, 60);
        return $this->success(['accepted' => $accepted]);
    }

    public function updateLocation(Request $request): JsonResponse
    {
        $rateKey = 'user_location:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($rateKey, 20)) return $this->error('TOO_MANY_REQUESTS', 'Batas pembaruan lokasi tercapai.', 429);
        $data = $request->validate(['latitude' => ['required', 'numeric', 'between:-90,90'], 'longitude' => ['required', 'numeric', 'between:-180,180'], 'accuracy_m' => ['sometimes', 'integer', 'between:0,65535']]);
        $userId = (int) $request->user()->id;
        if (!DB::table('user_privacy_settings')->where('user_id', $userId)->value('location_enabled')) return $this->error('LOCATION_CONSENT_REQUIRED', 'Izin lokasi belum diaktifkan.', 403);
        $lat = round((float) $data['latitude'], 3); $lng = round((float) $data['longitude'], 3);
        DB::table('user_locations')->updateOrInsert(['user_id' => $userId], ['latitude' => $lat, 'longitude' => $lng, 'accuracy_m' => $data['accuracy_m'] ?? null, 'updated_at' => now()]);
        RateLimiter::hit($rateKey, 60);
        return $this->success(['latitude' => $lat, 'longitude' => $lng, 'updated_at' => now()->toISOString()]);
    }

    public function resetPersonalization(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        DB::transaction(function () use ($userId): void {
            foreach (['user_events', 'user_taste_weights', 'user_cafe_scores', 'user_locations'] as $table) DB::table($table)->where('user_id', $userId)->delete();
        });
        return $this->success(['message' => 'Data personalisasi berhasil dihapus.']);
    }

    public function cart(Request $request): JsonResponse
    {
        $cart = DB::table('carts as c')->join('cafes as f', 'f.id', '=', 'c.cafe_id')->where('c.user_id', $request->user()->id)->first(['c.id', 'c.cafe_id', 'f.name as cafe_name']);
        $serviceFee = (int) (DB::table('app_settings')->where('setting_key', 'service_fee_flat')->value('setting_value') ?? 0);
        if (!$cart) return $this->success(['cafe' => null, 'items' => [], 'subtotal' => 0, 'service_fee' => $serviceFee]);
        $items = DB::table('cart_items as i')->join('menu_items as m', 'm.id', '=', 'i.menu_item_id')->where('i.cart_id', $cart->id)->orderBy('i.id')->get(['i.menu_item_id', 'm.public_id', 'i.quantity', 'i.note', 'm.name', 'm.price', 'm.image_url']);
        $data = $items->map(fn ($i) => ['menu_item_id' => (int) $i->menu_item_id, 'menu_item_public_id' => $i->public_id, 'name' => $i->name, 'unit_price' => (int) $i->price, 'quantity' => (int) $i->quantity, 'note' => $i->note, 'image_url' => $i->image_url, 'line_total' => (int) $i->price * (int) $i->quantity])->all();
        $cafePublicId = DB::table('cafes')->where('id', $cart->cafe_id)->value('public_id');
        return $this->success(['cafe' => ['id' => (int) $cart->cafe_id, 'public_id' => $cafePublicId, 'name' => $cart->cafe_name], 'items' => $data, 'subtotal' => array_sum(array_column($data, 'line_total')), 'service_fee' => $serviceFee]);
    }

    public function putCartItem(Request $request, int $menuItemId): JsonResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'between:1,99'], 'note' => ['sometimes', 'nullable', 'string', 'max:200']]);
        $userId = (int) $request->user()->id;
        $item = DB::table('menu_items as m')->join('cafes as c', 'c.id', '=', 'm.cafe_id')->where('m.id', $menuItemId)->where('m.is_active', true)->where('m.is_available', true)->where('c.status', 'active')->whereNull('c.deleted_at')->first(['m.id', 'm.cafe_id']);
        if (!$item) return $this->error('MENU_ITEM_UNAVAILABLE', 'Menu tidak tersedia.', 404);
        $result = DB::transaction(function () use ($data, $userId, $item, $menuItemId): ?string {
            DB::table('carts')->insertOrIgnore(['user_id' => $userId, 'cafe_id' => $item->cafe_id, 'updated_at' => now()]);
            $cart = DB::table('carts')->where('user_id', $userId)->lockForUpdate()->first();
            if ($cart && (int) $cart->cafe_id !== (int) $item->cafe_id) {
                if (DB::table('cart_items')->where('cart_id', $cart->id)->exists()) return 'CART_CAFE_MISMATCH';
                DB::table('carts')->where('id', $cart->id)->update(['cafe_id' => $item->cafe_id, 'updated_at' => now()]);
            } elseif (!$cart) {
                $cartId = DB::table('carts')->insertGetId(['user_id' => $userId, 'cafe_id' => $item->cafe_id, 'updated_at' => now()]);
                $cart = (object) ['id' => $cartId];
            }
            DB::table('cart_items')->updateOrInsert(['cart_id' => $cart->id, 'menu_item_id' => $menuItemId], ['quantity' => $data['quantity'], 'note' => isset($data['note']) && trim($data['note']) !== '' ? trim($data['note']) : null]);
            return null;
        }, 3);
        if ($result) return $this->error($result, 'Kosongkan keranjang sebelum menambah menu dari cafe lain.', 409);
        return $this->cart($request);
    }

    public function removeCartItem(Request $request, int $menuItemId): JsonResponse
    {
        $cart = DB::table('carts')->where('user_id', $request->user()->id)->first();
        if ($cart) {
            DB::table('cart_items')->where('cart_id', $cart->id)->where('menu_item_id', $menuItemId)->delete();
            if (!DB::table('cart_items')->where('cart_id', $cart->id)->exists()) DB::table('carts')->where('id', $cart->id)->delete();
        }
        return $this->cart($request);
    }

    public function clearCart(Request $request): JsonResponse
    {
        DB::table('carts')->where('user_id', $request->user()->id)->delete();
        return $this->success(['cafe' => null, 'items' => [], 'subtotal' => 0]);
    }

    private function encodeCursor(int $id): string
    {
        $payload = (string) $id;
        $signature = hash_hmac('sha256', $payload, (string) config('app.key'));
        return rtrim(strtr(base64_encode($payload.':'.$signature), '+/', '-_'), '=');
    }

    private function decodeCursor(string $cursor): ?int
    {
        $decoded = base64_decode(strtr($cursor, '-_', '+/'), true);
        if (!$decoded || !preg_match('/^(\d+):([a-f0-9]{64})$/', $decoded, $parts)) return null;
        $expected = hash_hmac('sha256', $parts[1], (string) config('app.key'));
        return hash_equals($expected, $parts[2]) ? (int) $parts[1] : null;
    }

    private function success(mixed $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data, 'request_id' => (string) Str::uuid()]);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'error' => ['code' => $code, 'message' => $message, 'details' => []], 'request_id' => (string) Str::uuid()], $status);
    }
}
