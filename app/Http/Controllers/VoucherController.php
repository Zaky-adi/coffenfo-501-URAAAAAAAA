<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class VoucherController extends Controller
{
    public function cafeVouchers(int $cafeId): JsonResponse
    {
        $cafe = DB::table('cafes')->where('id', $cafeId)->where('status', 'active')->whereNull('deleted_at')->first();
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);

        $today = now()->toDateString();
        $rows = DB::table('vouchers')->where('cafe_id', $cafeId)->where('is_active', true)->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $today))
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', $today))
            ->where(fn ($q) => $q->whereNull('quota')->orWhereColumn('redeemed_count', '<', 'quota'))
            ->orderBy('points_cost')->orderBy('id')->get();

        return $this->success($rows->map(fn ($row) => [
            'id' => (int) $row->id, 'cafe_id' => (int) $row->cafe_id, 'title' => $row->title,
            'description' => $row->description, 'points_cost' => (int) $row->points_cost,
            'discount_type' => $row->discount_type, 'discount_value' => (int) $row->discount_value,
            'max_discount' => $row->max_discount === null ? null : (int) $row->max_discount,
            'min_purchase' => (int) $row->min_purchase, 'remaining_quota' => $row->quota === null ? null : max(0, (int) $row->quota - (int) $row->redeemed_count),
            'per_user_limit' => $row->per_user_limit === null ? null : (int) $row->per_user_limit,
            'valid_from' => $row->valid_from, 'valid_until' => $row->valid_until, 'terms' => $row->terms,
        ])->all());
    }

    public function redeem(Request $request, int $voucherId): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $key = trim((string) $request->header('Idempotency-Key'));
        if ($key === '' || strlen($key) > 80) return $this->error('IDEMPOTENCY_KEY_REQUIRED', 'Header Idempotency-Key wajib diisi.', 400);
        $rateKey = 'voucher_redeem:'.$userId;
        if (RateLimiter::tooManyAttempts($rateKey, 10)) return $this->error('TOO_MANY_REQUESTS', 'Batas penukaran voucher tercapai.', 429);

        $endpoint = '/api/v1/vouchers/{id}/redeem';
        $hash = hash('sha256', json_encode(['voucher_id' => $voucherId], JSON_THROW_ON_ERROR));
        $result = DB::transaction(function () use ($userId, $key, $endpoint, $hash, $voucherId): array {
            $idem = DB::table('idempotency_keys')->where('user_id', $userId)->where('endpoint', $endpoint)->where('idem_key', $key)->lockForUpdate()->first();
            if ($idem && $idem->expires_at > now()) {
                if (!hash_equals($idem->request_hash, $hash)) return ['error' => 'IDEMPOTENCY_MISMATCH'];
                if ($idem->status === 'completed' && $idem->response_body) return ['replay' => json_decode($idem->response_body, true), 'code' => (int) $idem->response_status];
                return ['error' => 'REQUEST_IN_PROGRESS'];
            }

            $points = DB::table('user_points')->where('user_id', $userId)->lockForUpdate()->first();
            $voucher = DB::table('vouchers')->where('id', $voucherId)->whereNull('deleted_at')->lockForUpdate()->first();
            $failure = null;
            if (!$voucher) $failure = ['VOUCHER_NOT_FOUND', 'Voucher tidak ditemukan.', 404];
            elseif (!$points || (int) $points->balance < (int) $voucher->points_cost) $failure = ['INSUFFICIENT_POINTS', 'Saldo poin tidak mencukupi.', 409];
            else {
                $today = now()->toDateString();
                if (!$voucher->is_active || ($voucher->valid_from && $voucher->valid_from > $today) || ($voucher->valid_until && $voucher->valid_until < $today)) $failure = ['VOUCHER_UNAVAILABLE', 'Voucher tidak aktif atau di luar periode.', 409];
                elseif ($voucher->quota !== null && (int) $voucher->redeemed_count >= (int) $voucher->quota) $failure = ['VOUCHER_SOLD_OUT', 'Kuota voucher habis.', 409];
                elseif ($voucher->per_user_limit !== null && DB::table('voucher_redemptions')->where('voucher_id', $voucherId)->where('user_id', $userId)->count() >= (int) $voucher->per_user_limit) $failure = ['USER_LIMIT_REACHED', 'Batas penukaran voucher per pengguna tercapai.', 409];
            }

            if ($failure) return ['error' => $failure[0], 'message' => $failure[1], 'code' => $failure[2]];

            $now = now();
            $redemptionId = DB::table('voucher_redemptions')->insertGetId([
                'user_id' => $userId, 'voucher_id' => $voucherId,
                'code' => 'COF-'.Str::upper(Str::random(8)), 'status' => 'active', 'redeemed_at' => $now,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $validityDays = max(1, (int) (DB::table('app_settings')->where('setting_key', 'voucher_default_validity_days')->value('setting_value') ?? 30));
            $expiresAt = $now->copy()->addDays($validityDays);
            DB::table('voucher_redemptions')->where('id', $redemptionId)->update(['expires_at' => $expiresAt]);
            $balance = (int) $points->balance - (int) $voucher->points_cost;
            DB::table('user_points')->where('user_id', $userId)->update(['balance' => $balance, 'updated_at' => $now]);
            DB::table('vouchers')->where('id', $voucherId)->increment('redeemed_count');
            DB::table('points_ledger')->insert([
                'user_id' => $userId, 'entry_type' => 'redeem', 'points' => -(int) $voucher->points_cost,
                'balance_after' => $balance, 'source_type' => 'voucher', 'source_id' => $redemptionId,
                'idempotency_key' => 'voucher:'.$userId.':'.$redemptionId, 'note' => 'Tukar voucher: '.$voucher->title, 'created_at' => $now,
            ]);
            $body = ['success' => true, 'data' => ['id' => $redemptionId, 'code' => DB::table('voucher_redemptions')->where('id', $redemptionId)->value('code'), 'status' => 'active', 'redeemed_at' => $now->toISOString(), 'expires_at' => $expiresAt->toISOString(), 'points_spent' => (int) $voucher->points_cost, 'balance' => $balance, 'voucher' => ['id' => $voucherId, 'title' => $voucher->title, 'cafe_id' => (int) $voucher->cafe_id]], 'request_id' => (string) Str::uuid()];
            DB::table('idempotency_keys')->updateOrInsert(
                ['user_id' => $userId, 'endpoint' => $endpoint, 'idem_key' => $key],
                ['request_hash' => $hash, 'status' => 'completed', 'response_status' => 201, 'response_body' => json_encode($body, JSON_UNESCAPED_UNICODE), 'expires_at' => $now->copy()->addDay(), 'created_at' => $now],
            );
            return ['body' => $body, 'code' => 201];
        }, 3);

        if (isset($result['error'])) return $this->error($result['error'], $result['message'] ?? 'Payload berbeda untuk Idempotency-Key yang sama.', $result['code'] ?? 422);
        if (isset($result['replay'])) return response()->json($result['replay'], $result['code']);
        RateLimiter::hit($rateKey, 60);
        return response()->json($result['body'], $result['code']);
    }

    public function myVouchers(Request $request): JsonResponse
    {
        $rows = DB::table('voucher_redemptions as r')->join('vouchers as v', 'v.id', '=', 'r.voucher_id')->join('cafes as c', 'c.id', '=', 'v.cafe_id')
            ->where('r.user_id', $request->user()->id)->orderByDesc('r.redeemed_at')->select(['r.id', 'r.code', 'r.status', 'r.redeemed_at', 'r.used_at', 'r.expires_at', 'v.id as voucher_id', 'v.title', 'v.description', 'v.points_cost', 'v.discount_type', 'v.discount_value', 'v.min_purchase', 'v.terms', 'c.id as cafe_id', 'c.name as cafe_name'])->get();

        return $this->success($rows->map(function ($row): array {
            $status = $row->status;
            if ($status === 'active' && isset($row->expires_at) && $row->expires_at && $row->expires_at < now()) $status = 'expired';
            return ['id' => (int) $row->id, 'code' => $row->code, 'status' => $status, 'redeemed_at' => $row->redeemed_at, 'expires_at' => $row->expires_at, 'used_at' => $row->used_at, 'voucher' => ['id' => (int) $row->voucher_id, 'title' => $row->title, 'description' => $row->description, 'points_cost' => (int) $row->points_cost, 'discount_type' => $row->discount_type, 'discount_value' => (int) $row->discount_value, 'min_purchase' => (int) $row->min_purchase, 'terms' => $row->terms], 'cafe' => ['id' => (int) $row->cafe_id, 'name' => $row->cafe_name]];
        })->all());
    }
}
