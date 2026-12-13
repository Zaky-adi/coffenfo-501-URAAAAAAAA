<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function publicMethods(string $cafePublicId): JsonResponse
    {
        $cafe = DB::table('cafes')
            ->where('public_id', $cafePublicId)
            ->where('status', 'active')
            ->where('is_visible', true)
            ->where('accepts_orders', true)
            ->whereNull('deleted_at')
            ->first(['id']);

        if (!$cafe) return $this->error('NOT_FOUND', 'Kafe tidak tersedia untuk menerima pesanan.', 404);

        $methods = DB::table('cafe_payment_methods')
            ->where('cafe_id', $cafe->id)
            ->where('method', 'qris')
            ->where('is_enabled', true)
            ->get(['method', 'qris_mode', 'qris_merchant_name']);

        return $this->success(['methods' => $methods]);
    }

    public function createQris(Request $request, string $orderPublicId): JsonResponse
    {
        $token = (string) $request->header('X-Guest-Order-Token', '');
        $query = DB::table('orders as o')->where('o.public_id', $orderPublicId);
        if ($request->user()) $query->where('o.user_id', $request->user()->id);
        else $query->whereNull('o.user_id')->where('o.guest_access_token_hash', hash('sha256', $token));
        $order = $query->first(['o.*']);
        if (!$order) return $this->error('NOT_FOUND', 'Pesanan tidak ditemukan.', 404);

        $payment = DB::table('payments')->where('order_id', $order->id)->where('method', 'qris')->where('mode', 'gateway')->where('status', 'pending')->latest('id')->first();
        if (!$payment) return $this->error('PAYMENT_NOT_AVAILABLE', 'Order ini tidak memiliki pembayaran QRIS gateway yang masih aktif.', 409);
        if ($payment->expires_at && now()->greaterThan($payment->expires_at)) return $this->error('PAYMENT_EXPIRED', 'Masa pembayaran sudah habis.', 409);
        if ($payment->provider_ref && $payment->callback_payload) return $this->success($this->midtransPaymentPayload($payment));

        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') return $this->error('PAYMENT_PROVIDER_NOT_CONFIGURED', 'MIDTRANS_SERVER_KEY belum dikonfigurasi.', 503);
        $baseUrl = rtrim((string) config('services.midtrans.base_url'), '/');
        if ($baseUrl === '') $baseUrl = config('services.midtrans.is_production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
        $lines = DB::table('order_items')->where('order_id', $order->id)->get(['item_name', 'unit_price', 'quantity']);
        $itemDetails = $lines->map(fn ($line) => ['id' => substr(hash('sha256', $line->item_name), 0, 16), 'price' => (int) $line->unit_price, 'quantity' => (int) $line->quantity, 'name' => mb_substr($line->item_name, 0, 50)])->all();
        if ((int) $order->service_fee > 0) $itemDetails[] = ['id' => 'service-fee', 'price' => (int) $order->service_fee, 'quantity' => 1, 'name' => 'Biaya layanan'];
        $body = [
            'payment_type' => 'qris',
            'transaction_details' => ['order_id' => $payment->public_id, 'gross_amount' => (int) $payment->amount],
            'item_details' => $itemDetails,
            'customer_details' => ['first_name' => mb_substr((string) ($order->customer_name ?: 'Pelanggan Coffenfo'), 0, 50)],
        ];
        try {
            $response = Http::withBasicAuth($serverKey, '')->acceptJson()->asJson()->timeout(12)->post($baseUrl.'/v2/charge', $body);
        } catch (\Throwable $e) {
            return $this->error('PAYMENT_PROVIDER_UNAVAILABLE', 'Midtrans tidak dapat dijangkau. Silakan coba kembali.', 503);
        }
        if (!$response->successful()) {
            $latest = DB::table('payments')->where('id', $payment->id)->first();
            if ($latest?->provider_ref && $latest->callback_payload) return $this->success($this->midtransPaymentPayload($latest));
            return $this->error('PAYMENT_PROVIDER_ERROR', 'Midtrans menolak pembuatan QRIS. Silakan coba kembali.', 502);
        }
        $charge = $response->json();
        if (!is_array($charge)) return $this->error('PAYMENT_PROVIDER_ERROR', 'Respons Midtrans tidak valid.', 502);
        $qrUrl = collect($charge['actions'] ?? [])->firstWhere('name', 'generate-qr-code')['url'] ?? null;
        if (!$qrUrl && empty($charge['qr_string'])) return $this->error('PAYMENT_PROVIDER_ERROR', 'Respons Midtrans tidak berisi QRIS.', 502);
        $saved = ['qr_url' => $qrUrl, 'qr_string' => $charge['qr_string'] ?? null, 'expiry_time' => $charge['expiry_time'] ?? $payment->expires_at, 'transaction_status' => $charge['transaction_status'] ?? 'pending'];
        DB::transaction(function () use ($payment, $charge, $saved): void {
            $current = DB::table('payments')->where('id', $payment->id)->lockForUpdate()->first();
            $payload = array_merge($saved, json_decode((string) $current->callback_payload, true) ?: []);
            DB::table('payments')->where('id', $current->id)->update(['provider' => 'midtrans', 'provider_ref' => $current->provider_ref ?: (string) ($charge['transaction_id'] ?? $payment->public_id), 'callback_payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'expires_at' => $charge['expiry_time'] ?? $current->expires_at, 'updated_at' => now()]);
        });
        $payment = DB::table('payments')->where('id', $payment->id)->first();
        return $this->success($this->midtransPaymentPayload($payment));
    }

    public function methods(Request $request, string $cafePublicId): JsonResponse
    {
        $cafe = DB::table('cafes')->where('public_id', $cafePublicId)->where('owner_id', $request->user()->id)->first(['id']);
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        return $this->success(DB::table('cafe_payment_methods')->where('cafe_id', $cafe->id)->orderBy('method')->get(['method', 'is_enabled', 'qris_mode', 'qris_merchant_name', 'bank_name', 'bank_account_name', 'bank_account_number']));
    }

    public function updateMethods(Request $request, string $cafePublicId): JsonResponse
    {
        $data = $request->validate(['methods' => ['required', 'array', 'min:1', 'max:4'], 'methods.*.method' => ['required', 'in:qris,cash,debit_card,bank_transfer', 'distinct'], 'methods.*.is_enabled' => ['required', 'boolean'], 'methods.*.qris_mode' => ['nullable', 'in:gateway,static'], 'methods.*.qris_merchant_name' => ['nullable', 'string', 'max:100'], 'methods.*.bank_name' => ['nullable', 'string', 'max:80'], 'methods.*.bank_account_name' => ['nullable', 'string', 'max:100'], 'methods.*.bank_account_number' => ['nullable', 'string', 'max:40']]);
        $cafe = DB::table('cafes')->where('public_id', $cafePublicId)->where('owner_id', $request->user()->id)->first(['id']);
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        foreach ($data['methods'] as $item) {
            $isQris = $item['method'] === 'qris';
            if ($isQris && $item['is_enabled'] && empty($item['qris_mode'])) return $this->error('VALIDATION_ERROR', 'QRIS memerlukan mode gateway atau static.', 422);
            if ($isQris && $item['is_enabled'] && $item['qris_mode'] === 'static' && empty($item['qris_merchant_name'])) return $this->error('VALIDATION_ERROR', 'QRIS statis memerlukan nama merchant.', 422);
            if ($item['method'] === 'bank_transfer' && $item['is_enabled'] && (empty($item['bank_name']) || empty($item['bank_account_name']) || empty($item['bank_account_number']))) return $this->error('VALIDATION_ERROR', 'Transfer bank memerlukan nama bank, pemilik rekening, dan nomor rekening.', 422);
        }
        DB::transaction(function () use ($cafe, $data): void {
        foreach ($data['methods'] as $item) {
            $isQris = $item['method'] === 'qris';
            DB::table('cafe_payment_methods')->updateOrInsert(['cafe_id' => $cafe->id, 'method' => $item['method']], ['is_enabled' => $item['is_enabled'], 'qris_mode' => $isQris ? ($item['qris_mode'] ?? null) : null, 'qris_merchant_name' => $isQris ? ($item['qris_merchant_name'] ?? null) : null, 'bank_name' => $item['bank_name'] ?? null, 'bank_account_name' => $item['bank_account_name'] ?? null, 'bank_account_number' => $item['bank_account_number'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
        }
        });
        $this->audit($request, 'cafe.payment_methods.update', $cafePublicId, ['methods' => $data['methods']]);
        return $this->methods($request, $cafePublicId);
    }

    public function markPaid(Request $request, string $orderPublicId): JsonResponse
    {
        $data = $request->validate(['note' => ['sometimes', 'nullable', 'string', 'max:255']]);
        $result = DB::transaction(function () use ($request, $orderPublicId, $data): ?object {
            $order = DB::table('orders as o')->join('cafes as c', 'c.id', '=', 'o.cafe_id')->where('o.public_id', $orderPublicId)->where('c.owner_id', $request->user()->id)->lockForUpdate()->first(['o.*']);
            if (!$order) return null;
            if (($order->payment_status ?? 'unpaid') === 'paid') return (object) ['already_paid' => true, 'order' => $order];
            $payment = DB::table('payments')->where('order_id', $order->id)->where('status', 'pending')->where('mode', 'manual')->lockForUpdate()->first();
        if (!$payment) return (object) ['not_manual' => true];
            DB::table('payments')->where('id', $payment->id)->update(['status' => 'paid', 'received_by' => $request->user()->id, 'paid_at' => now(), 'updated_at' => now()]);
            DB::table('orders')->where('id', $order->id)->update(['payment_status' => 'paid', 'paid_at' => now(), 'updated_at' => now()]);
            DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => 'owner', 'action' => 'payment.manual_mark_paid', 'entity_type' => 'payment', 'entity_id' => (string) $payment->public_id, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode(['order_public_id' => $orderPublicId, 'method' => $payment->method, 'note' => $data['note'] ?? null], JSON_THROW_ON_ERROR), 'created_at' => now()]);
            return (object) ['paid' => true, 'order' => DB::table('orders')->where('id', $order->id)->first()];
        });
        if (!$result) return $this->error('NOT_FOUND', 'Pesanan tidak ditemukan.', 404);
        if (isset($result->not_manual)) return $this->error('MANUAL_PAYMENT_REQUIRED', 'Pembayaran gateway tidak dapat ditandai lunas oleh pemilik.', 409);
        return $this->success(['order_public_id' => $orderPublicId, 'payment_status' => 'paid', 'already_paid' => (bool) ($result->already_paid ?? false)]);
    }

    public function webhook(Request $request, string $provider): JsonResponse
    {
        if ($provider === 'midtrans') return $this->midtransWebhook($request);
        if (!preg_match('/^[a-z0-9_-]{2,30}$/', $provider)) return $this->error('INVALID_PROVIDER', 'Provider tidak valid.', 404);
        $secret = config('services.payment.webhook_secrets.'.$provider);
        $signature = (string) $request->header('X-Payment-Signature', '');
        if (!is_string($secret) || $secret === '' || !hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $signature)) return $this->error('INVALID_SIGNATURE', 'Signature webhook tidak valid.', 401);
        $data = $request->validate(['provider_ref' => ['required', 'string', 'max:100'], 'amount' => ['required', 'integer', 'min:0'], 'status' => ['required', 'in:paid,failed,expired']]);
        $result = DB::transaction(function () use ($data, $provider): ?object {
            $payment = DB::table('payments')->where('provider', $provider)->where('provider_ref', $data['provider_ref'])->lockForUpdate()->first();
            if (!$payment) return null;
            if ((int) $payment->amount !== (int) $data['amount']) return (object) ['amount_mismatch' => true];
            if ($payment->status === $data['status']) return (object) ['duplicate' => true];
            if ($payment->status !== 'pending') return (object) ['conflict' => true];
            DB::table('payments')->where('id', $payment->id)->update(['status' => $data['status'], 'paid_at' => $data['status'] === 'paid' ? now() : null, 'callback_payload' => json_encode(['status' => $data['status'], 'amount' => $data['amount'], 'provider_ref' => $data['provider_ref']], JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            $order = DB::table('orders')->where('id', $payment->order_id)->lockForUpdate()->first();
            $changes = ['payment_status' => $data['status'] === 'paid' ? 'paid' : $data['status'], 'updated_at' => now()];
            if ($data['status'] === 'paid') $changes['paid_at'] = now();
            if ($data['status'] === 'paid' && $order->status === 'pending_payment') {
                $next = DB::table('cafe_order_settings')->where('cafe_id', $order->cafe_id)->value('auto_accept') ? 'processing' : 'waiting_confirmation';
                $changes['status'] = $next;
                if ($next === 'processing') $changes['accepted_at'] = now();
                DB::table('order_status_history')->insert(['order_id' => $order->id, 'from_status' => 'pending_payment', 'to_status' => $next, 'note' => 'Pembayaran gateway dikonfirmasi.', 'created_at' => now()]);
            }
            DB::table('orders')->where('id', $order->id)->update($changes);
            return (object) ['updated' => true];
        });
        if (!$result) return $this->error('PAYMENT_NOT_FOUND', 'Pembayaran tidak ditemukan.', 404);
        if (isset($result->amount_mismatch)) return $this->error('AMOUNT_MISMATCH', 'Jumlah pembayaran tidak cocok.', 422);
        if (isset($result->conflict)) return $this->error('PAYMENT_STATE_CONFLICT', 'Status pembayaran sudah final.', 409);
        return $this->success(['accepted' => true, 'duplicate' => (bool) ($result->duplicate ?? false)]);
    }

    private function midtransWebhook(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'uuid'], 'status_code' => ['required', 'string', 'max:10'],
            'gross_amount' => ['required', 'string', 'regex:/^\d+(\.\d{1,2})?$/'],
            'signature_key' => ['required', 'string', 'size:128'], 'transaction_id' => ['required', 'string', 'max:100'],
            'transaction_status' => ['required', 'in:pending,settlement,capture,deny,cancel,expire,refund,partial_refund,chargeback'],
            'fraud_status' => ['sometimes', 'in:accept,challenge,deny'],
        ]);
        $serverKey = (string) config('services.midtrans.server_key');
        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$serverKey);
        if ($serverKey === '' || !hash_equals($expected, strtolower($data['signature_key']))) return $this->error('INVALID_SIGNATURE', 'Signature notifikasi Midtrans tidak valid.', 401);
        $receivedAmount = (int) round(((float) $data['gross_amount']) * 100);
        $payment = DB::table('payments')->where('public_id', $data['order_id'])->where('provider', 'midtrans')->first();
        if (!$payment) return $this->error('PAYMENT_NOT_FOUND', 'Pembayaran tidak ditemukan.', 404);
        if ($receivedAmount !== (int) $payment->amount * 100) return $this->error('AMOUNT_MISMATCH', 'Nominal notifikasi tidak cocok.', 422);
        if ($data['transaction_status'] === 'capture' && ($data['fraud_status'] ?? null) !== 'accept') return $this->success(['accepted' => true, 'awaiting_fraud_review' => true]);
        $status = match ($data['transaction_status']) {
            'settlement', 'capture' => 'paid', 'deny', 'cancel' => 'failed', 'expire' => 'expired', 'refund', 'partial_refund', 'chargeback' => 'refunded', default => 'pending',
        };
        $mapped = ['provider_ref' => $data['transaction_id'], 'status' => $status, 'paid_at' => $status === 'paid' ? now() : null, 'updated_at' => now()];
        $updated = DB::transaction(function () use ($payment, $data, $status, $mapped): string {
            $locked = DB::table('payments')->where('id', $payment->id)->lockForUpdate()->first();
            if ($locked->status === $status) return 'duplicate';
            if ($locked->status !== 'pending') return 'conflict';
            $savedPayload = json_decode((string) $locked->callback_payload, true) ?: [];
            $savedPayload['transaction_status'] = $data['transaction_status'];
            $savedPayload['status_code'] = $data['status_code'];
            DB::table('payments')->where('id', $locked->id)->update($mapped + ['callback_payload' => json_encode($savedPayload, JSON_THROW_ON_ERROR)]);
            $order = DB::table('orders')->where('id', $locked->order_id)->lockForUpdate()->first();
            $changes = ['payment_status' => match ($status) { 'paid' => 'paid', 'failed' => 'failed', 'expired' => 'expired', 'refunded' => 'refunded', default => 'unpaid' }, 'updated_at' => now()];
            if ($status === 'paid') {
                $changes['paid_at'] = now();
                if ($order->status === 'pending_payment') {
                    $auto = (bool) DB::table('cafe_order_settings')->where('cafe_id', $order->cafe_id)->value('auto_accept');
                    $next = $auto ? 'processing' : 'waiting_confirmation';
                    $changes['status'] = $next;
                    if ($auto) $changes['accepted_at'] = now();
                    DB::table('order_status_history')->insert(['order_id' => $order->id, 'from_status' => 'pending_payment', 'to_status' => $next, 'note' => 'Pembayaran QRIS Midtrans terkonfirmasi.', 'created_at' => now()]);
                }
            }
            DB::table('orders')->where('id', $order->id)->update($changes);
            return 'updated';
        });
        if ($updated === 'conflict') return $this->error('PAYMENT_STATE_CONFLICT', 'Status pembayaran sudah final.', 409);
        return $this->success(['accepted' => true, 'duplicate' => $updated === 'duplicate']);
    }

    private function audit(Request $request, string $action, string $entityId, array $metadata): void
    {
        DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => 'owner', 'action' => $action, 'entity_type' => 'cafe', 'entity_id' => $entityId, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }

    private function midtransPaymentPayload(object $payment): array
    {
        $data = json_decode((string) $payment->callback_payload, true) ?: [];
        return ['payment_id' => $payment->public_id, 'status' => $payment->status, 'amount' => (int) $payment->amount, 'qr_url' => $data['qr_url'] ?? null, 'qr_string' => $data['qr_string'] ?? null, 'expires_at' => $data['expiry_time'] ?? $payment->expires_at];
    }

    private function success(mixed $data): JsonResponse { return response()->json(['success' => true, 'data' => $data, 'request_id' => (string) Str::uuid()]); }
    private function error(string $code, string $message, int $status): JsonResponse { return response()->json(['success' => false, 'error' => ['code' => $code, 'message' => $message, 'details' => []], 'request_id' => (string) Str::uuid()], $status); }
}
