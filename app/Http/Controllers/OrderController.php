<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cafe_id' => ['required', 'uuid'], 'order_type' => ['required', 'in:dine_in,takeaway'],
            'table_number' => ['sometimes', 'nullable', 'string', 'max:10'],
            'customer_name' => ['sometimes', 'nullable', 'string', 'min:2', 'max:80'],
            'payment_method' => ['sometimes', 'in:qris,cash,debit_card,bank_transfer'],
            'customer_note' => ['sometimes', 'nullable', 'string', 'max:300'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.menu_item_id' => ['required', 'uuid', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'between:1,99'],
            'items.*.note' => ['sometimes', 'nullable', 'string', 'max:200'],
        ]);
        $key = (string) $request->header('Idempotency-Key', '');
        if ($key === '' || strlen($key) > 80) return $this->error('IDEMPOTENCY_KEY_REQUIRED', 'Header Idempotency-Key wajib diisi (maksimal 80 karakter).', 400);
        if ($data['order_type'] === 'dine_in' && empty($data['table_number'])) return $this->error('VALIDATION_ERROR', 'Nomor meja wajib untuk dine-in.', 422);

        $userId = (int) $request->user()->id;
        $endpoint = 'POST:/orders';
        $hash = hash('sha256', $request->getContent());
        $cafe = DB::table('cafes')->where('public_id', $data['cafe_id'])->where('status', 'active')->where('is_visible', true)->where('accepts_orders', true)->whereNull('deleted_at')->first();
        if (!$cafe) return $this->error('CAFE_NOT_ACCEPTING_ORDERS', 'Kafe tidak tersedia untuk menerima pesanan.', 409);

        $paymentMethod = $data['payment_method'] ?? 'qris';
        $method = DB::table('cafe_payment_methods')->where('cafe_id', $cafe->id)->where('method', $paymentMethod)->where('is_enabled', true)->first();
        if (!$method) return $this->error('PAYMENT_METHOD_UNAVAILABLE', 'Metode pembayaran tidak tersedia di cafe ini.', 422);
        $paymentMode = $paymentMethod === 'qris' && $method->qris_mode === 'gateway' ? 'gateway' : 'manual';
        if ($paymentMode === 'gateway' && !config('services.midtrans.server_key')) return $this->error('PAYMENT_PROVIDER_NOT_CONFIGURED', 'MIDTRANS_SERVER_KEY belum dikonfigurasi.', 503);

        $items = DB::table('menu_items')->where('cafe_id', $cafe->id)->whereIn('public_id', array_column($data['items'], 'menu_item_id'))->where('is_active', true)->where('is_available', true)->get()->keyBy('public_id');
        if ($items->count() !== count($data['items'])) return $this->error('MENU_ITEM_UNAVAILABLE', 'Satu atau lebih menu tidak tersedia.', 422);
        $subtotal = 0;
        foreach ($data['items'] as $line) $subtotal += (int) $items[$line['menu_item_id']]->price * $line['quantity'];
        if ($subtotal > 2000000) return $this->error('VALIDATION_ERROR', 'Total pesanan melebihi batas.', 422);
        $serviceFee = (int) (DB::table('app_settings')->where('setting_key', 'service_fee_flat')->value('setting_value') ?? 0);
        $requestHash = $hash;

        try {
            $order = DB::transaction(function () use ($request, $data, $userId, $endpoint, $key, $requestHash, $cafe, $items, $subtotal, $serviceFee, $paymentMethod, $paymentMode): object {
                $existing = DB::table('idempotency_keys')->where('user_id', $userId)->where('endpoint', $endpoint)->where('idem_key', $key)->lockForUpdate()->first();
                if ($existing) {
                    if (!hash_equals($existing->request_hash, $requestHash)) return (object) ['conflict' => true];
                    if ($existing->status === 'completed' && $existing->response_body) return (object) ['cached' => json_decode($existing->response_body, true)];
                    return (object) ['pending' => true];
                }
                DB::table('idempotency_keys')->insert(['user_id' => $userId, 'idem_key' => $key, 'endpoint' => $endpoint, 'request_hash' => $requestHash, 'status' => 'processing', 'expires_at' => now()->addDay(), 'created_at' => now()]);

                $orderId = DB::table('orders')->insertGetId([
                    'public_id' => (string) Str::uuid(), 'order_code' => 'CF-' . strtoupper(Str::random(10)),
                    'user_id' => $userId, 'cafe_id' => $cafe->id, 'order_type' => $data['order_type'],
                    'table_number' => $data['table_number'] ?? null, 'customer_name' => $data['customer_name'] ?? $request->user()->name,
                    'source' => 'app', 'customer_note' => $data['customer_note'] ?? null,
                    'status' => $paymentMode === 'gateway' ? 'pending_payment' : 'waiting_confirmation', 'subtotal' => $subtotal, 'service_fee' => $serviceFee,
                    'discount_amount' => 0, 'total_amount' => $subtotal + $serviceFee,
                    'payment_method' => $paymentMethod, 'payment_status' => 'unpaid', 'created_at' => now(), 'updated_at' => now(),
                ]);
                $expiry = (int) (DB::table('app_settings')->where('setting_key', 'order_expire_minutes')->value('setting_value') ?: 15);
                DB::table('payments')->insert(['public_id' => (string) Str::uuid(), 'order_id' => $orderId, 'method' => $paymentMethod, 'mode' => $paymentMode, 'channel' => $paymentMethod, 'provider' => $paymentMode === 'gateway' ? config('services.payment.provider', 'generic') : 'manual', 'amount' => $subtotal + $serviceFee, 'status' => 'pending', 'expires_at' => $paymentMode === 'gateway' ? now()->addMinutes($expiry) : null, 'created_at' => now(), 'updated_at' => now()]);
                foreach ($data['items'] as $line) {
                    $menu = $items[$line['menu_item_id']];
                    DB::table('order_items')->insert(['order_id' => $orderId, 'menu_item_id' => $menu->id, 'item_name' => $menu->name, 'unit_price' => $menu->price, 'quantity' => $line['quantity'], 'note' => $line['note'] ?? null, 'line_total' => $menu->price * $line['quantity']]);
                }
                DB::table('carts')->where('user_id', $userId)->delete();
                $initialStatus = $paymentMode === 'gateway' ? 'pending_payment' : 'waiting_confirmation';
                DB::table('order_status_history')->insert(['order_id' => $orderId, 'from_status' => null, 'to_status' => $initialStatus, 'changed_by' => $userId, 'note' => 'Pesanan dibuat.', 'created_at' => now()]);
                $result = $this->orderPayload(DB::table('orders')->where('id', $orderId)->first());
                DB::table('idempotency_keys')->where('user_id', $userId)->where('endpoint', $endpoint)->where('idem_key', $key)->update(['status' => 'completed', 'response_status' => 201, 'response_body' => json_encode($result, JSON_THROW_ON_ERROR)]);
                return (object) ['data' => $result];
            });
        } catch (\Illuminate\Database\QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) !== 1062) throw $e;
            $existing = DB::table('idempotency_keys')->where('user_id', $userId)->where('endpoint', $endpoint)->where('idem_key', $key)->first();
            if (!$existing || !hash_equals($existing->request_hash, $requestHash)) return $this->error('IDEMPOTENCY_MISMATCH', 'Idempotency-Key telah digunakan untuk request berbeda.', 422);
            if ($existing->status !== 'completed') return $this->error('REQUEST_IN_PROGRESS', 'Request dengan key ini masih diproses.', 409);
            return response()->json(['success' => true, 'data' => json_decode($existing->response_body, true), 'request_id' => (string) Str::uuid()], (int) $existing->response_status);
        }
        if (isset($order->conflict)) return $this->error('IDEMPOTENCY_MISMATCH', 'Idempotency-Key telah digunakan untuk request berbeda.', 422);
        if (isset($order->pending)) return $this->error('REQUEST_IN_PROGRESS', 'Request dengan key ini masih diproses.', 409);
        $result = $order->cached ?? $order->data;
        return response()->json(['success' => true, 'data' => $result, 'request_id' => (string) Str::uuid()], isset($order->cached) ? 200 : 201);
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'between:1,50']]);
        $query = DB::table('orders')->join('cafes', 'cafes.id', '=', 'orders.cafe_id')->where('orders.user_id', $request->user()->id)->orderByDesc('orders.id')->select('orders.*', 'cafes.name as cafe_name', 'cafes.slug as cafe_slug');
        $total = (clone $query)->count(); $page = $data['page'] ?? 1; $perPage = $data['per_page'] ?? 20;
        $orders = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();
        return $this->success(['items' => $orders->map(fn ($o) => $this->orderPayload($o))->all(), 'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage]]);
    }

    public function show(Request $request, string $publicId): JsonResponse
    {
        $order = DB::table('orders')->join('cafes', 'cafes.id', '=', 'orders.cafe_id')->where('orders.public_id', $publicId)->where('orders.user_id', $request->user()->id)->select('orders.*', 'cafes.name as cafe_name', 'cafes.slug as cafe_slug')->first();
        return $order ? $this->success($this->orderPayload($order)) : $this->error('NOT_FOUND', 'Pesanan tidak ditemukan.', 404);
    }

    public function cancel(Request $request, string $publicId): JsonResponse
    {
        $data = $request->validate(['reason' => ['sometimes', 'nullable', 'string', 'max:255']]);
        $updated = DB::transaction(function () use ($request, $publicId, $data): ?object {
            $order = DB::table('orders')->where('public_id', $publicId)->where('user_id', $request->user()->id)->lockForUpdate()->first();
            if (!$order) return null;
            if (!in_array($order->status, ['pending_payment', 'waiting_confirmation'], true)) return (object) ['conflict' => true];
            DB::table('orders')->where('id', $order->id)->update(['status' => 'cancelled', 'payment_status' => ($order->payment_status ?? 'unpaid') === 'unpaid' ? 'expired' : $order->payment_status, 'cancelled_by' => 'customer', 'cancel_reason' => $data['reason'] ?? null, 'updated_at' => now()]);
            DB::table('payments')->where('order_id', $order->id)->where('status', 'pending')->update(['status' => 'expired', 'updated_at' => now()]);
            DB::table('order_status_history')->insert(['order_id' => $order->id, 'from_status' => $order->status, 'to_status' => 'cancelled', 'changed_by' => $request->user()->id, 'note' => $data['reason'] ?? 'Dibatalkan pelanggan.', 'created_at' => now()]);
            return DB::table('orders')->where('id', $order->id)->first();
        });
        if (!$updated) return $this->error('NOT_FOUND', 'Pesanan tidak ditemukan.', 404);
        if (isset($updated->conflict)) return $this->error('ORDER_STATE_CONFLICT', 'Pesanan tidak dapat dibatalkan pada status saat ini.', 409);
        return $this->success($this->orderPayload($updated));
    }

    private function orderPayload(object $order): array
    {
        $items = DB::table('order_items')->where('order_id', $order->id)->get(['item_name', 'unit_price', 'quantity', 'note', 'line_total']);
        $payment = DB::table('payments as p')->join('cafe_payment_methods as m', 'm.method', '=', 'p.method')->where('p.order_id', $order->id)->where('m.cafe_id', $order->cafe_id)->latest('p.id')->first(['p.method', 'p.mode', 'p.status', 'p.expires_at', 'm.qris_merchant_name', 'm.bank_name', 'm.bank_account_name', 'm.bank_account_number']);
        return ['public_id' => $order->public_id, 'order_code' => $order->order_code, 'cafe_name' => $order->cafe_name ?? null, 'cafe_slug' => $order->cafe_slug ?? null, 'created_at' => $order->created_at, 'status' => $order->status, 'payment_status' => $order->payment_status ?? 'unpaid', 'payment' => $payment, 'order_type' => $order->order_type, 'subtotal' => (int) $order->subtotal, 'service_fee' => (int) $order->service_fee, 'total_amount' => (int) $order->total_amount, 'items' => $items];
    }

    private function success(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data, 'request_id' => (string) Str::uuid()], $status);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => ['code' => $code, 'message' => $message, 'details' => []],
            'request_id' => (string) Str::uuid(),
        ], $status);
    }
}
