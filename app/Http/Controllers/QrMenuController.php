<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QrMenuController extends Controller
{
    public function menu(string $qrToken): JsonResponse
    {
        $table = DB::table('cafe_tables as t')->join('cafes as c', 'c.id', '=', 't.cafe_id')->where('t.qr_token', $qrToken)->where('t.is_active', true)->where('c.status', 'active')->where('c.is_visible', true)->whereNull('c.deleted_at')->first(['t.id as table_id', 't.table_number', 'c.id as cafe_id', 'c.public_id', 'c.name', 'c.address', 'c.city', 'c.area_id', 'c.accepts_orders']);
        if (!$table) return $this->error('NOT_FOUND', 'Menu QR tidak ditemukan atau sudah dinonaktifkan.', 404);
        $settings = DB::table('cafe_order_settings')->where('cafe_id', $table->cafe_id)->first();
        $methods = DB::table('cafe_payment_methods')->where('cafe_id', $table->cafe_id)->where('is_enabled', true)->get(['method', 'qris_mode', 'qris_merchant_name', 'bank_name', 'bank_account_name', 'bank_account_number']);
        $items = DB::table('menu_items as m')->join('menu_categories as cat', 'cat.id', '=', 'm.category_id')->where('m.cafe_id', $table->cafe_id)->where('m.is_active', true)->where('m.is_available', true)->orderBy('cat.sort_order')->orderBy('m.sort_order')->get(['m.public_id', 'm.name', 'm.description', 'm.price', 'm.image_url', 'cat.name as category', 'cat.slug as category_slug']);
        $open = DB::table('opening_hours')->where('cafe_id', $table->cafe_id)->where('day', now()->dayOfWeekIso % 7)->first();
        return $this->success(['cafe' => ['public_id' => $table->public_id, 'name' => $table->name, 'address' => $table->address, 'city' => $table->city, 'area_id' => $table->area_id, 'accepts_orders' => (bool) $table->accepts_orders && !(bool) ($settings->paused ?? false), 'est_prep_min' => (int) ($settings->est_prep_min ?? 12), 'est_prep_max' => (int) ($settings->est_prep_max ?? 15), 'service_fee' => (int) (DB::table('app_settings')->where('setting_key', 'service_fee_flat')->value('setting_value') ?? 0)], 'table' => ['table_number' => $table->table_number], 'payment_methods' => $methods, 'opening_hours' => $open, 'menu' => $items]);
    }

    public function guestOrder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'qr_token' => ['required', 'string', 'size:32', 'regex:/^[a-f0-9]{32}$/'],
            'order_type' => ['sometimes', 'in:dine_in,takeaway'],
            'payment_method' => ['sometimes', 'in:qris,cash,debit_card,bank_transfer'],
            'customer_name' => ['required', 'string', 'min:2', 'max:80'],
            'customer_note' => ['sometimes', 'nullable', 'string', 'max:300'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.menu_item_id' => ['required', 'uuid', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'between:1,99'],
            'items.*.note' => ['sometimes', 'nullable', 'string', 'max:200'],
        ]);
        $key = trim((string) $request->header('Idempotency-Key'));
        if ($key === '' || strlen($key) > 80) return $this->error('IDEMPOTENCY_KEY_REQUIRED', 'Header Idempotency-Key wajib diisi.', 400);
        $table = DB::table('cafe_tables as t')->join('cafes as c', 'c.id', '=', 't.cafe_id')->leftJoin('cafe_order_settings as s', 's.cafe_id', '=', 'c.id')
            ->where('t.qr_token', $data['qr_token'])->where('t.is_active', true)->where('c.status', 'active')->where('c.is_visible', true)->where('c.accepts_orders', true)->where(fn ($q) => $q->whereNull('s.paused')->orWhere('s.paused', false))->whereNull('c.deleted_at')
            ->first(['t.id as table_id', 't.cafe_id', 't.table_number', 's.max_active_orders', 's.auto_accept']);
        if (!$table) return $this->error('CAFE_NOT_ACCEPTING_ORDERS', 'QR atau layanan pesanan tidak tersedia.', 409);
        if (DB::table('orders')->where('cafe_id', $table->cafe_id)->whereIn('status', ['pending_payment', 'waiting_confirmation', 'processing', 'ready'])->count() >= ($table->max_active_orders ?? 15)) return $this->error('ORDER_CAPACITY_REACHED', 'Cafe sedang mencapai kapasitas pesanan.', 409);
        $orderType = $data['order_type'] ?? 'dine_in';
        $paymentMethod = $data['payment_method'] ?? 'qris';
        $paymentConfig = DB::table('cafe_payment_methods')->where('cafe_id', $table->cafe_id)->where('method', $paymentMethod)->where('is_enabled', true)->first();
        if (!$paymentConfig) return $this->error('PAYMENT_METHOD_UNAVAILABLE', 'Metode pembayaran tidak tersedia di cafe ini.', 422);
        $paymentMode = $paymentMethod === 'qris' && $paymentConfig->qris_mode === 'gateway' ? 'gateway' : 'manual';
        if ($paymentMode === 'gateway' && !config('services.midtrans.server_key')) return $this->error('PAYMENT_PROVIDER_NOT_CONFIGURED', 'MIDTRANS_SERVER_KEY belum dikonfigurasi.', 503);
        $menuItems = DB::table('menu_items')->where('cafe_id', $table->cafe_id)->whereIn('public_id', array_column($data['items'], 'menu_item_id'))->where('is_active', true)->where('is_available', true)->get()->keyBy('public_id');
        if ($menuItems->count() !== count($data['items'])) return $this->error('MENU_ITEM_UNAVAILABLE', 'Satu atau lebih menu tidak tersedia.', 422);
        $subtotal = 0;
        foreach ($data['items'] as $line) $subtotal += (int) $menuItems[$line['menu_item_id']]->price * $line['quantity'];
        if ($subtotal > 2000000) return $this->error('VALIDATION_ERROR', 'Total pesanan melebihi batas.', 422);
        $idem = hash('sha256', $request->getContent());
        $idemEndpoint = 'POST:/public/orders:' . $data['qr_token'];
        try {
            $order = DB::transaction(function () use ($request, $data, $key, $table, $menuItems, $subtotal, $idem, $orderType, $paymentMethod, $paymentMode, $paymentConfig, $idemEndpoint): object {
                $old = DB::table('idempotency_keys')->whereNull('user_id')->where('guest_key', $data['qr_token'])->where('endpoint', $idemEndpoint)->where('idem_key', $key)->lockForUpdate()->first();
                if ($old) return hash_equals($old->request_hash, $idem) && $old->response_body ? (object) ['cached' => json_decode($old->response_body, true)] : (object) ['conflict' => true];
                $guestToken = bin2hex(random_bytes(32));
                $serviceFee = (int) (DB::table('app_settings')->where('setting_key', 'service_fee_flat')->value('setting_value') ?? 0);
                $initialStatus = $paymentMode === 'gateway' ? 'pending_payment' : 'waiting_confirmation';
                $orderId = DB::table('orders')->insertGetId(['public_id' => (string) Str::uuid(), 'order_code' => 'CF-' . strtoupper(Str::random(10)), 'user_id' => null, 'cafe_id' => $table->cafe_id, 'order_type' => $orderType, 'table_number' => $orderType === 'dine_in' ? $table->table_number : null, 'table_id' => $orderType === 'dine_in' ? $table->table_id : null, 'guest_access_token_hash' => hash('sha256', $guestToken), 'customer_name' => $data['customer_name'], 'customer_note' => $data['customer_note'] ?? null, 'status' => $initialStatus, 'payment_method' => $paymentMethod, 'payment_status' => 'unpaid', 'subtotal' => $subtotal, 'service_fee' => $serviceFee, 'total_amount' => $subtotal + $serviceFee, 'created_at' => now(), 'updated_at' => now()]);
                $expiry = (int) (DB::table('app_settings')->where('setting_key', 'order_expire_minutes')->value('setting_value') ?: 15);
                DB::table('payments')->insert(['public_id' => (string) Str::uuid(), 'order_id' => $orderId, 'method' => $paymentMethod, 'mode' => $paymentMode, 'channel' => $paymentMethod, 'provider' => $paymentMode === 'gateway' ? config('services.payment.provider', 'generic') : 'manual', 'amount' => $subtotal + $serviceFee, 'status' => 'pending', 'expires_at' => $paymentMode === 'gateway' ? now()->addMinutes($expiry) : null, 'created_at' => now(), 'updated_at' => now()]);
                foreach ($data['items'] as $line) { $item = $menuItems[$line['menu_item_id']]; DB::table('order_items')->insert(['order_id' => $orderId, 'menu_item_id' => $item->id, 'item_name' => $item->name, 'unit_price' => $item->price, 'quantity' => $line['quantity'], 'note' => $line['note'] ?? null, 'line_total' => $item->price * $line['quantity']]); }
                DB::table('order_status_history')->insert(['order_id' => $orderId, 'from_status' => null, 'to_status' => $initialStatus, 'note' => 'Pesanan QR tamu dibuat.', 'created_at' => now()]);
                $response = ['public_id' => DB::table('orders')->where('id', $orderId)->value('public_id'), 'order_code' => DB::table('orders')->where('id', $orderId)->value('order_code'), 'status' => $initialStatus, 'payment_status' => 'unpaid', 'payment' => ['method' => $paymentMethod, 'mode' => $paymentMode, 'status' => 'pending', 'merchant_name' => $paymentConfig->qris_merchant_name, 'bank_name' => $paymentConfig->bank_name, 'bank_account_name' => $paymentConfig->bank_account_name, 'bank_account_number' => $paymentConfig->bank_account_number, 'instructions' => $paymentMethod === 'bank_transfer' ? 'Transfer sesuai nominal ke rekening tujuan.' : ($paymentMethod === 'qris' ? 'Bayar menggunakan QRIS statis di kasir.' : 'Bayar di kasir.')], 'access_token' => $guestToken];
                DB::table('idempotency_keys')->insert(['user_id' => null, 'guest_key' => $data['qr_token'], 'idem_key' => $key, 'endpoint' => $idemEndpoint, 'request_hash' => $idem, 'status' => 'completed', 'response_status' => 201, 'response_body' => json_encode($response, JSON_THROW_ON_ERROR), 'expires_at' => now()->addDay(), 'created_at' => now()]);
                return (object) ['response' => $response];
            });
        } catch (\Illuminate\Database\QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) !== 1062) throw $e;
            $old = DB::table('idempotency_keys')->whereNull('user_id')->where('guest_key', $data['qr_token'])->where('endpoint', $idemEndpoint)->where('idem_key', $key)->first();
            if (!$old || !hash_equals($old->request_hash, $idem)) return $this->error('IDEMPOTENCY_CONFLICT', 'Idempotency-Key telah digunakan untuk data berbeda.', 409);
            if ($old->status !== 'completed' || !$old->response_body) return $this->error('REQUEST_IN_PROGRESS', 'Permintaan masih diproses.', 409);
            return response()->json(['success' => true, 'data' => json_decode($old->response_body, true), 'request_id' => (string) Str::uuid()], (int) $old->response_status);
        }
        if (isset($order->conflict)) return $this->error('IDEMPOTENCY_CONFLICT', 'Idempotency-Key telah digunakan untuk data berbeda.', 409);
        return response()->json(['success' => true, 'data' => $order->cached ?? $order->response, 'request_id' => (string) Str::uuid()], isset($order->cached) ? 200 : 201);
    }

    public function guestOrderStatus(Request $request, string $publicId): JsonResponse
    {
        $token = (string) $request->query('access_token', '');
        if (strlen($token) < 32 || strlen($token) > 128) return $this->error('NOT_FOUND', 'Pesanan tidak ditemukan.', 404);
        $order = DB::table('orders')->where('public_id', $publicId)->whereNull('user_id')->where('guest_access_token_hash', hash('sha256', $token))->first();
        if (!$order) return $this->error('NOT_FOUND', 'Pesanan tidak ditemukan.', 404);
        $payment = DB::table('payments as p')->join('cafe_payment_methods as m', 'm.method', '=', 'p.method')->where('p.order_id', $order->id)->where('m.cafe_id', $order->cafe_id)->latest('p.id')->first(['p.method', 'p.mode', 'p.status', 'p.expires_at', 'm.qris_merchant_name', 'm.bank_name', 'm.bank_account_name', 'm.bank_account_number']);
        return $this->success(['public_id' => $order->public_id, 'order_code' => $order->order_code, 'status' => $order->status, 'payment_status' => $order->payment_status, 'payment' => $payment, 'total_amount' => (int) $order->total_amount]);
    }

    public function tables(Request $request, string $cafePublicId): JsonResponse
    {
        $cafe = $this->ownedCafe($request, $cafePublicId);
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        $rows = DB::table('cafe_tables')->where('cafe_id', $cafe->id)->orderBy('id')->get(['table_number', 'qr_token', 'is_active', 'created_at']);
        return $this->success($rows->map(fn ($row) => ['table_number' => $row->table_number, 'qr_token' => $row->qr_token, 'is_active' => (bool) $row->is_active, 'menu_url' => url('/api/v1/public/menu/'.$row->qr_token), 'created_at' => $row->created_at]));
    }

    public function createTable(Request $request, string $cafePublicId): JsonResponse
    {
        $data = $request->validate(['table_number' => ['required', 'string', 'min:1', 'max:10']]);
        $cafe = $this->ownedCafe($request, $cafePublicId);
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        if (DB::table('cafe_tables')->where('cafe_id', $cafe->id)->where('table_number', $data['table_number'])->exists()) return $this->error('CONFLICT', 'Nomor meja sudah digunakan.', 409);
        do { $token = bin2hex(random_bytes(16)); } while (DB::table('cafe_tables')->where('qr_token', $token)->exists());
        DB::table('cafe_tables')->insert(['cafe_id' => $cafe->id, 'table_number' => $data['table_number'], 'qr_token' => $token, 'is_active' => true, 'created_at' => now()]);
        $this->audit($request, 'cafe.table.create', $cafePublicId, ['table_number' => $data['table_number']]);
        return response()->json(['success' => true, 'data' => ['table_number' => $data['table_number'], 'qr_token' => $token, 'menu_url' => url('/api/v1/public/menu/'.$token)], 'request_id' => (string) Str::uuid()], 201);
    }

    public function updateTable(Request $request, string $cafePublicId, string $qrToken): JsonResponse
    {
        $data = $request->validate(['is_active' => ['sometimes', 'boolean'], 'rotate_token' => ['sometimes', 'boolean']]);
        $cafe = $this->ownedCafe($request, $cafePublicId);
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        $table = DB::table('cafe_tables')->where('cafe_id', $cafe->id)->where('qr_token', $qrToken)->first();
        if (!$table) return $this->error('NOT_FOUND', 'Meja tidak ditemukan.', 404);
        $newToken = $qrToken;
        if (!empty($data['rotate_token'])) do { $newToken = bin2hex(random_bytes(16)); } while (DB::table('cafe_tables')->where('qr_token', $newToken)->exists());
        DB::table('cafe_tables')->where('id', $table->id)->update(['qr_token' => $newToken, 'is_active' => $data['is_active'] ?? (bool) $table->is_active]);
        $this->audit($request, 'cafe.table.update', $cafePublicId, ['table_number' => $table->table_number, 'rotated' => $newToken !== $qrToken, 'is_active' => $data['is_active'] ?? (bool) $table->is_active]);
        return $this->success(['table_number' => $table->table_number, 'qr_token' => $newToken, 'menu_url' => url('/api/v1/public/menu/'.$newToken), 'is_active' => $data['is_active'] ?? (bool) $table->is_active]);
    }

    public function orderSettings(Request $request, string $cafePublicId): JsonResponse
    {
        $cafe = $this->ownedCafe($request, $cafePublicId);
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        $settings = DB::table('cafe_order_settings')->where('cafe_id', $cafe->id)->first();
        return $this->success($settings ? ['auto_accept' => (bool) $settings->auto_accept, 'paused' => (bool) $settings->paused, 'max_active_orders' => (int) $settings->max_active_orders, 'est_prep_min' => (int) $settings->est_prep_min, 'est_prep_max' => (int) $settings->est_prep_max] : ['cafe_id' => $cafe->public_id, 'auto_accept' => false, 'paused' => false, 'max_active_orders' => 15, 'est_prep_min' => 12, 'est_prep_max' => 15]);
    }

    public function updateOrderSettings(Request $request, string $cafePublicId): JsonResponse
    {
        $data = $request->validate(['auto_accept' => ['sometimes', 'boolean'], 'paused' => ['sometimes', 'boolean'], 'max_active_orders' => ['sometimes', 'integer', 'between:1,200'], 'est_prep_min' => ['sometimes', 'integer', 'between:1,255'], 'est_prep_max' => ['sometimes', 'integer', 'between:1,255']]);
        $cafe = $this->ownedCafe($request, $cafePublicId);
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        $current = DB::table('cafe_order_settings')->where('cafe_id', $cafe->id)->first();
        if (($data['est_prep_max'] ?? $current?->est_prep_max ?? 15) < ($data['est_prep_min'] ?? $current?->est_prep_min ?? 12)) return $this->error('VALIDATION_ERROR', 'Estimasi maksimum harus >= estimasi minimum.', 422);
        DB::table('cafe_order_settings')->updateOrInsert(['cafe_id' => $cafe->id], $data + ['updated_at' => now(), 'created_at' => now()]);
        $this->audit($request, 'cafe.order_settings.update', $cafePublicId, $data);
        return $this->orderSettings($request, $cafePublicId);
    }

    private function ownedCafe(Request $request, string $publicId): ?object
    {
        return DB::table('cafes')->where('public_id', $publicId)->where('owner_id', $request->user()->id)->whereNull('deleted_at')->first();
    }

    private function audit(Request $request, string $action, string $id, array $data): void
    {
        DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => 'owner', 'action' => $action, 'entity_type' => 'cafe', 'entity_id' => $id, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode($data, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }

    private function success(mixed $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data, 'request_id' => (string) Str::uuid()]);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'error' => ['code' => $code, 'message' => $message], 'request_id' => (string) Str::uuid()], $status);
    }
}
