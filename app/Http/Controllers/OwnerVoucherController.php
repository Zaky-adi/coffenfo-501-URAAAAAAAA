<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OwnerVoucherController extends Controller
{
    public function index(Request $request, int $cafeId): JsonResponse
    {
        if (!$this->ownedCafe($request, $cafeId)) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        $rows = DB::table('vouchers')->where('cafe_id', $cafeId)->whereNull('deleted_at')->orderByDesc('id')->get();
        return $this->success($rows->map(fn ($row) => $this->voucherData($row))->all());
    }

    public function store(Request $request, int $cafeId): JsonResponse
    {
        if (!$this->ownedCafe($request, $cafeId)) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        $data = $this->validateVoucher($request, true);
        $id = DB::transaction(function () use ($request, $cafeId, $data): int {
            $id = DB::table('vouchers')->insertGetId($data + ['cafe_id' => $cafeId, 'redeemed_count' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $this->audit($request, 'voucher.create', $id, $data);
            return $id;
        });
        return $this->success($this->voucherData(DB::table('vouchers')->where('id', $id)->first()), 201);
    }

    public function update(Request $request, int $voucherId): JsonResponse
    {
        $voucher = $this->ownedVoucher($request, $voucherId);
        if (!$voucher) return $this->error('NOT_FOUND', 'Voucher tidak ditemukan.', 404);
        $data = $this->validateVoucher($request, false);
        DB::transaction(function () use ($request, $voucherId, $data): void {
            DB::table('vouchers')->where('id', $voucherId)->update($data + ['updated_at' => now()]);
            $this->audit($request, 'voucher.update', $voucherId, $data);
        });
        return $this->success($this->voucherData(DB::table('vouchers')->where('id', $voucherId)->first()));
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate(['redeem_code' => ['required', 'string', 'max:20']]);
        $redemption = DB::table('voucher_redemptions as r')->join('vouchers as v', 'v.id', '=', 'r.voucher_id')
            ->where('r.code', $data['redeem_code'])->where('v.is_active', true)->whereNull('v.deleted_at')
            ->where('v.cafe_id', function ($q) use ($request): void { $q->select('cafes.id')->from('cafes')->where('cafes.owner_id', $request->user()->id)->whereColumn('cafes.id', 'v.cafe_id')->limit(1); })
            ->first(['r.id as redemption_id', 'r.user_id', 'r.code', 'r.status', 'r.expires_at', 'v.id as voucher_id', 'v.cafe_id', 'v.title']);
        if (!$redemption) return $this->error('NOT_FOUND', 'Kode voucher tidak ditemukan pada cafe milik Anda.', 404);
        if ($redemption->status !== 'active' || ($redemption->expires_at && $redemption->expires_at < now())) return $this->error('VOUCHER_UNAVAILABLE', 'Voucher sudah digunakan atau kedaluwarsa.', 409);
        DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => $request->user()->role, 'action' => 'voucher.verify', 'entity_type' => 'voucher_redemption', 'entity_id' => (string) $redemption->redemption_id, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode(['voucher_id' => (int) $redemption->voucher_id], JSON_THROW_ON_ERROR), 'created_at' => now()]);
        return $this->success(['id' => (int) $redemption->redemption_id, 'code' => $redemption->code, 'status' => $redemption->status, 'expires_at' => $redemption->expires_at, 'voucher' => ['id' => (int) $redemption->voucher_id, 'title' => $redemption->title], 'user_id' => (int) $redemption->user_id]);
    }

    public function use(Request $request, int $redemptionId): JsonResponse
    {
        $result = DB::transaction(function () use ($request, $redemptionId): array {
            $row = DB::table('voucher_redemptions as r')->join('vouchers as v', 'v.id', '=', 'r.voucher_id')->where('r.id', $redemptionId)->where('v.cafe_id', function ($q) use ($request): void { $q->select('cafes.id')->from('cafes')->where('cafes.owner_id', $request->user()->id)->whereColumn('cafes.id', 'v.cafe_id')->limit(1); })->lockForUpdate()->first(['r.id', 'r.status', 'r.expires_at', 'r.voucher_id']);
            if (!$row) return ['error' => ['NOT_FOUND', 'Voucher tidak ditemukan pada cafe milik Anda.', 404]];
            if ($row->status !== 'active' || ($row->expires_at && $row->expires_at < now())) return ['error' => ['VOUCHER_UNAVAILABLE', 'Voucher sudah digunakan atau kedaluwarsa.', 409]];
            DB::table('voucher_redemptions')->where('id', $redemptionId)->update(['status' => 'used', 'used_at' => now(), 'marked_used_by' => $request->user()->id, 'updated_at' => now()]);
            $this->audit($request, 'voucher.use', $redemptionId, ['voucher_id' => (int) $row->voucher_id]);
            return ['data' => ['id' => $redemptionId, 'status' => 'used', 'used_at' => now()->toISOString()]];
        });
        if (isset($result['error'])) return $this->error(...$result['error']);
        return $this->success($result['data']);
    }

    private function validateVoucher(Request $request, bool $create): array
    {
        return $request->validate([
            'title' => [$create ? 'required' : 'sometimes', 'string', 'min:2', 'max:255'], 'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'points_cost' => [$create ? 'required' : 'sometimes', 'integer', 'min:0'], 'discount_type' => [$create ? 'required' : 'sometimes', Rule::in(['fixed', 'percent'])],
            'discount_value' => [$create ? 'required' : 'sometimes', 'integer', 'min:1'], 'max_discount' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'min_purchase' => ['sometimes', 'integer', 'min:0'], 'quota' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'per_user_limit' => ['sometimes', 'nullable', 'integer', 'min:1'], 'valid_from' => ['sometimes', 'nullable', 'date'],
            'valid_until' => ['sometimes', 'nullable', 'date', 'after:valid_from'], 'is_active' => ['sometimes', 'boolean'], 'terms' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);
    }

    private function ownedCafe(Request $request, int $id): bool
    {
        return DB::table('cafes')->where('id', $id)->where('owner_id', $request->user()->id)->whereNull('deleted_at')->exists();
    }

    private function ownedVoucher(Request $request, int $id): ?object
    {
        return DB::table('vouchers')->join('cafes', 'cafes.id', '=', 'vouchers.cafe_id')->where('vouchers.id', $id)->where('cafes.owner_id', $request->user()->id)->whereNull('cafes.deleted_at')->whereNull('vouchers.deleted_at')->select('vouchers.*')->first();
    }

    private function voucherData(object $row): array
    {
        return ['id' => (int) $row->id, 'cafe_id' => (int) $row->cafe_id, 'title' => $row->title, 'description' => $row->description, 'points_cost' => (int) $row->points_cost, 'discount_type' => $row->discount_type, 'discount_value' => (int) $row->discount_value, 'max_discount' => isset($row->max_discount) ? (int) $row->max_discount : null, 'min_purchase' => (int) $row->min_purchase, 'quota' => $row->quota === null ? null : (int) $row->quota, 'redeemed_count' => (int) $row->redeemed_count, 'per_user_limit' => isset($row->per_user_limit) ? (int) $row->per_user_limit : null, 'valid_from' => $row->valid_from, 'valid_until' => $row->valid_until, 'is_active' => (bool) $row->is_active, 'terms' => $row->terms];
    }

    private function audit(Request $request, string $action, int $id, array $metadata): void
    {
        DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => $request->user()->role, 'action' => $action, 'entity_type' => 'voucher', 'entity_id' => (string) $id, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
