<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PartnershipController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $key = trim((string) $request->header('Idempotency-Key'));
        if ($key === '' || strlen($key) > 80) return $this->error('IDEMPOTENCY_KEY_REQUIRED', 'Header Idempotency-Key wajib diisi.', 400);
        $rateKey = 'partnership:' . ($request->ip() ?? 'unknown');
        if (app()->isProduction() && RateLimiter::tooManyAttempts($rateKey, 3)) return $this->error('RATE_LIMITED', 'Batas pengiriman permintaan tercapai.', 429);
        $data = $request->validate([
            'cafe_name' => ['required', 'string', 'min:2', 'max:150'],
            'owner_name' => ['required', 'string', 'min:2', 'max:120'],
            'whatsapp' => ['required', 'string', 'max:20', 'regex:/^(?:\+?62|0)8[0-9]{8,11}$/'],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')->where('is_active', true)],
        ]);
        $phone = preg_replace('/^0/', '62', ltrim(preg_replace('/[\s()-]/', '', $data['whatsapp']), '+'));
        $data['whatsapp'] = $phone;
        $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
        $response = DB::transaction(function () use ($request, $key, $hash, $data, $phone): array {
            $existing = DB::table('partnership_requests')->where('idempotency_key', $key)->lockForUpdate()->first();
            if ($existing) {
                $existingHash = hash('sha256', json_encode([
                    'cafe_name' => $existing->cafe_name, 'owner_name' => $existing->owner_name,
                    'whatsapp' => $existing->whatsapp, 'area_id' => $existing->area_id,
                ], JSON_THROW_ON_ERROR));
                if (!hash_equals($existingHash, $hash)) return ['error' => true, 'status' => 422];
                return ['status' => 201, 'body' => ['success' => true, 'data' => ['message' => 'Permintaan kemitraan berhasil dikirim.', 'public_id' => $existing->public_id, 'application_code' => $existing->application_code], 'request_id' => $existing->public_id], 'replay' => true];
            }
            $publicId = (string) Str::uuid();
            do { $applicationCode = 'KM-' . now()->format('Y') . '-' . strtoupper(Str::random(6)); } while (DB::table('partnership_requests')->where('application_code', $applicationCode)->exists());
            $id = DB::table('partnership_requests')->insertGetId([
                'cafe_name' => $data['cafe_name'], 'owner_name' => $data['owner_name'], 'whatsapp' => $phone,
                'public_id' => $publicId, 'application_code' => $applicationCode, 'area_id' => $data['area_id'], 'ip_address' => $request->ip(), 'idempotency_key' => $key, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $body = ['success' => true, 'data' => ['message' => 'Permintaan kemitraan berhasil dikirim.', 'public_id' => $publicId, 'application_code' => $applicationCode], 'request_id' => $publicId];
            return ['status' => 201, 'body' => $body];
        });
        if (!empty($response['error'])) return $this->error($response['status'] === 422 ? 'VALIDATION_ERROR' : 'REQUEST_IN_PROGRESS', 'Permintaan idempoten tidak dapat diproses.', $response['status']);
        RateLimiter::hit($rateKey, 3600);
        return response()->json($response['body'], $response['status']);
    }

    public function status(Request $request): JsonResponse
    {
        $data = $request->validate(['application_code' => ['required', 'string', 'max:20'], 'whatsapp' => ['required', 'string', 'max:20', 'regex:/^(?:\+?62|0)8[0-9]{8,11}$/']]);
        $phone = preg_replace('/^0/', '62', ltrim(preg_replace('/[\s()-]/', '', $data['whatsapp']), '+'));
        $rateKey = 'partnership_status:' . ($request->ip() ?? 'unknown') . ':' . hash('sha256', strtoupper($data['application_code']));
        if (RateLimiter::tooManyAttempts($rateKey, 5)) return $this->error('RATE_LIMITED', 'Batas pemeriksaan status tercapai.', 429);
        RateLimiter::hit($rateKey, 3600);
        $row = DB::table('partnership_requests')->where('application_code', strtoupper($data['application_code']))->where('whatsapp', $phone)->first();
        return $this->success(['found' => (bool) $row, 'status' => $row?->status, 'rejection_reason' => $row?->rejection_reason, 'status_changed_at' => $row?->status_changed_at]);
    }

    public function approve(Request $request, string $publicId): JsonResponse
    {
        $result = DB::transaction(function () use ($request, $publicId): ?array {
            $application = DB::table('partnership_requests')->where('public_id', $publicId)->lockForUpdate()->first();
            if (!$application) return null;
            if ($application->status === 'approved' && $application->created_user_id && $application->created_cafe_id) return ['user_id' => $application->created_user_id, 'cafe_id' => $application->created_cafe_id, 'already_approved' => true];
            if (in_array($application->status, ['approved', 'rejected'], true)) return ['conflict' => true];
            $area = DB::table('areas')->where('id', $application->area_id)->first();
            if (!$area) throw new \RuntimeException('Partnership area is missing.');
            $ownerId = DB::table('users')->where('phone', $application->whatsapp)->value('id');
            if (!$ownerId) {
                $suffix = strtolower(Str::random(8));
                $appends = [];
                if (DB::getSchemaBuilder()->hasColumn('users', 'must_change_password')) $appends['must_change_password'] = true;
                $ownerId = DB::table('users')->insertGetId([
                    'public_id' => (string) Str::uuid(), 'name' => $application->owner_name,
                    'email' => 'owner-' . $suffix . '@coffenfo.invalid', 'username' => 'owner_' . $suffix,
                    'phone' => $application->whatsapp, 'password' => Hash::make(Str::random(48)),
                    'role' => 'owner', 'status' => 'active',
                    ...$appends,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('user_preferences')->insertOrIgnore(['user_id' => $ownerId]);
                DB::table('user_points')->insertOrIgnore(['user_id' => $ownerId]);
                DB::table('user_privacy_settings')->insertOrIgnore(['user_id' => $ownerId]);
            }
            $cafeId = DB::table('cafes')->where('name', $application->cafe_name)->where('owner_id', $ownerId)->value('id');
            if (!$cafeId) {
                $cafeData = [
                    'public_id' => (string) Str::uuid(), 'owner_id' => $ownerId, 'name' => $application->cafe_name,
                    'slug' => Str::slug($application->cafe_name) . '-' . strtolower(Str::random(6)),
                    'description' => null, 'address' => $area->name, 'area_id' => $application->area_id,
                    'city' => 'Batam', 'latitude' => $area->latitude ?? 1.0456, 'longitude' => $area->longitude ?? 104.0305,
                    'status' => 'pending', 'is_active' => false, 'is_visible' => false,
                    'accepts_orders' => false, 'price_range' => 'mid', 'price_range_new' => 2,
                    'avg_rating' => 0, 'review_count' => 0, 'created_at' => now(), 'updated_at' => now(),
                ];
                foreach (['is_visible' => false, 'has_self_brewing' => false, 'verified_by' => null, 'verified_at' => null, 'verification_note' => null] as $column => $value) {
                    if (DB::getSchemaBuilder()->hasColumn('cafes', $column)) $cafeData[$column] = $value;
                }
                $cafeId = DB::table('cafes')->insertGetId($cafeData);
            }
            DB::table('partnership_requests')->where('id', $application->id)->update([
                'status' => 'approved', 'created_user_id' => $ownerId, 'created_cafe_id' => $cafeId,
                'reviewed_by' => $request->user()->id, 'status_changed_at' => now(), 'updated_at' => now(),
            ]);
            $this->audit($request, 'partnership.approve', $application->public_id, ['owner_id' => $ownerId, 'cafe_id' => $cafeId]);
            return ['user_id' => $ownerId, 'cafe_id' => $cafeId, 'already_approved' => false];
        });
        if (!$result) return $this->error('NOT_FOUND', 'Pengajuan kemitraan tidak ditemukan.', 404);
        if (isset($result['conflict'])) return $this->error('STATUS_CONFLICT', 'Pengajuan sudah diputuskan.', 409);
        return $this->success(['public_id' => $publicId, 'status' => 'approved', 'owner_created' => !$result['already_approved'], 'cafe_created' => !$result['already_approved']]);
    }

    public function reject(Request $request, string $publicId): JsonResponse
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:3', 'max:255']]);
        $application = DB::table('partnership_requests')->where('public_id', $publicId)->first();
        if (!$application) return $this->error('NOT_FOUND', 'Pengajuan kemitraan tidak ditemukan.', 404);
        if (in_array($application->status, ['approved', 'rejected'], true)) return $this->error('STATUS_CONFLICT', 'Pengajuan sudah diputuskan.', 409);
        DB::transaction(function () use ($request, $application, $data): void {
            DB::table('partnership_requests')->where('id', $application->id)->update(['status' => 'rejected', 'rejection_reason' => $data['rejection_reason'], 'reviewed_by' => $request->user()->id, 'status_changed_at' => now(), 'updated_at' => now()]);
            $this->audit($request, 'partnership.reject', $application->public_id, $data);
        });
        return $this->success(['public_id' => $publicId, 'status' => 'rejected']);
    }

    private function success(array $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data, 'request_id' => (string) Str::uuid()]);
    }

    private function audit(Request $request, string $action, string $entityId, array $metadata): void
    {
        DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => $request->user()->role, 'action' => $action, 'entity_type' => 'partnership_request', 'entity_id' => $entityId, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', 'in:new,contacted,approved,rejected'], 'cursor' => ['sometimes', 'string', 'max:80']]);
        $query = DB::table('partnership_requests')->orderByDesc('id');
        if (isset($data['status'])) $query->where('status', $data['status']);
        if (isset($data['cursor'])) {
            $rawCursor = base64_decode(strtr($data['cursor'], '-_', '+/'), true);
            if ($rawCursor === false || !ctype_digit($rawCursor)) return $this->error('INVALID_CURSOR', 'Cursor tidak valid.', 400);
            $query->where('id', '<', (int) $rawCursor);
        }
        $rows = $query->limit(51)->get();
        $hasMore = $rows->count() > 50;
        $items = $rows->take(50)->map(fn ($row) => [
            'public_id' => $row->public_id, 'cafe_name' => $row->cafe_name, 'owner_name' => $row->owner_name, 'whatsapp' => $row->whatsapp,
            'area_id' => $row->area_id, 'application_code' => $row->application_code, 'status' => $row->status, 'admin_note' => $row->admin_note, 'created_at' => $row->created_at,
        ])->all();
        $lastId = $hasMore ? $rows->take(50)->last()->id : null;
        return response()->json(['success' => true, 'data' => $items, 'meta' => ['limit' => 50, 'has_more' => $hasMore, 'next_cursor' => $lastId ? rtrim(strtr(base64_encode((string) $lastId), '+/', '-_'), '=') : null], 'request_id' => (string) Str::uuid()]);
    }

    public function update(Request $request, string $publicId): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:contacted'], 'admin_note' => ['sometimes', 'nullable', 'string', 'max:500']]);
        $row = DB::table('partnership_requests')->where('public_id', $publicId)->first();
        if (!$row) return $this->error('NOT_FOUND', 'Permintaan kemitraan tidak ditemukan.', 404);
        DB::transaction(function () use ($request, $data, $row): void {
            DB::table('partnership_requests')->where('id', $row->id)->update($data + ['reviewed_by' => $request->user()->id, 'status_changed_at' => now(), 'updated_at' => now()]);
            DB::table('audit_logs')->insert([
                'actor_user_id' => $request->user()->id, 'actor_role' => $request->user()->role,
                'action' => 'partnership.update', 'entity_type' => 'partnership_request', 'entity_id' => $row->public_id,
                'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255),
                'metadata' => json_encode($data, JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);
        });
        return response()->json(['success' => true, 'data' => ['public_id' => $publicId] + $data, 'request_id' => (string) Str::uuid()]);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'error' => ['code' => $code, 'message' => $message, 'details' => []], 'request_id' => (string) Str::uuid()], $status);
    }
}
