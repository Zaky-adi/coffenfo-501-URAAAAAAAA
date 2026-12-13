<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WhatsAppController extends Controller
{
    public function consent(Request $request): JsonResponse
    {
        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $user = $request->user();
        DB::table('users')->where('id', $user->id)->update(['whatsapp_consent_at' => $data['enabled'] ? now() : null, 'updated_at' => now()]);
        return response()->json(['success' => true, 'data' => ['enabled' => (bool) $data['enabled'], 'consented_at' => $data['enabled'] ? now()->toISOString() : null], 'request_id' => (string) Str::uuid()]);
    }

    public function enqueue(Request $request): JsonResponse
    {
        $data = $request->validate(['to_phone' => ['required', 'string', 'regex:/^62[0-9]{8,13}$/'], 'template_name' => ['required', 'string', 'regex:/^[a-z0-9_]{2,100}$/'], 'template_params' => ['sometimes', 'array', 'max:10'], 'idempotency_key' => ['required', 'string', 'max:80']]);
        $user = DB::table('users')->where('id', $request->user()->id)->first(['phone', 'whatsapp_consent_at']);
        if (!$user?->whatsapp_consent_at) return $this->error('WHATSAPP_CONSENT_REQUIRED', 'Persetujuan WhatsApp belum diberikan.', 403);
        $phone = preg_replace('/^0/', '62', ltrim((string) $user->phone, '+'));
        if ($phone !== $data['to_phone']) return $this->error('PHONE_MISMATCH', 'Nomor tujuan harus sama dengan nomor yang terdaftar pada akun.', 422);
        $params = $data['template_params'] ?? [];
        $requestHash = hash('sha256', json_encode([$data['to_phone'], $data['template_name'], $params], JSON_THROW_ON_ERROR));
        $existing = DB::table('whatsapp_outbox')->where('user_id', $request->user()->id)->where('idempotency_key', $data['idempotency_key'])->first();
        if ($existing) {
            if (!hash_equals($existing->request_hash, $requestHash)) return $this->error('IDEMPOTENCY_CONFLICT', 'Idempotency-Key telah digunakan untuk data berbeda.', 409);
            return $this->success(['id' => $existing->id, 'status' => $existing->status], 200);
        }
        $id = DB::table('whatsapp_outbox')->insertGetId(['user_id' => $request->user()->id, 'to_phone' => $data['to_phone'], 'template_name' => $data['template_name'], 'idempotency_key' => $data['idempotency_key'], 'request_hash' => $requestHash, 'template_params' => json_encode($params, JSON_THROW_ON_ERROR), 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
        return $this->success(['id' => $id, 'status' => 'pending', 'delivery' => 'queued'], 202);
    }

    private function success(array $data, int $status = 200): JsonResponse { return response()->json(['success' => true, 'data' => $data, 'request_id' => (string) Str::uuid()], $status); }
    private function error(string $code, string $message, int $status): JsonResponse { return response()->json(['success' => false, 'error' => ['code' => $code, 'message' => $message, 'details' => []], 'request_id' => (string) Str::uuid()], $status); }
}
