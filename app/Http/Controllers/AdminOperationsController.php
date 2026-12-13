<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminOperationsController extends Controller
{
    public function pointRules(): JsonResponse
    {
        return $this->success(DB::table('point_rules')->orderBy('id')->get()->map(fn ($r) => ['code' => $r->code, 'points' => (int) $r->points, 'description' => $r->description, 'is_active' => (bool) $r->is_active])->all());
    }

    public function updatePointRules(Request $request): JsonResponse
    {
        $data = $request->validate(['rules' => ['required', 'array', 'min:1', 'max:50'], 'rules.*.code' => ['required', 'string', 'exists:point_rules,code'], 'rules.*.points' => ['required', 'integer', 'between:0,10000'], 'rules.*.is_active' => ['sometimes', 'boolean']]);
        if (count(array_unique(array_column($data['rules'], 'code'))) !== count($data['rules'])) return $this->error('VALIDATION_ERROR', 'Kode aturan poin tidak boleh duplikat.', 422);
        DB::transaction(function () use ($request, $data): void {
            foreach ($data['rules'] as $rule) {
                $changes = ['points' => $rule['points'], 'updated_at' => now()];
                if (array_key_exists('is_active', $rule)) $changes['is_active'] = $rule['is_active'];
                DB::table('point_rules')->where('code', $rule['code'])->update($changes);
                $this->audit($request, 'point_rule.update', $rule['code'], ['points' => $rule['points'], 'is_active' => $rule['is_active'] ?? null]);
            }
        });
        return $this->pointRules();
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $data = $request->validate(['actor_user_id' => ['sometimes', 'integer', 'exists:users,id'], 'action' => ['sometimes', 'string', 'max:60'], 'from' => ['sometimes', 'date'], 'to' => ['sometimes', 'date', 'after_or_equal:from'], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'between:1,100']]);
        $query = DB::table('audit_logs')->orderByDesc('id');
        foreach (['actor_user_id', 'action'] as $field) if (isset($data[$field])) $query->where($field, $data[$field]);
        if (isset($data['from'])) $query->where('created_at', '>=', $data['from'].' 00:00:00');
        if (isset($data['to'])) $query->where('created_at', '<=', $data['to'].' 23:59:59');
        $total = (clone $query)->count();
        $page = $data['page'] ?? 1;
        $perPage = $data['per_page'] ?? 20;
        $rows = $query->offset(($page - 1) * $perPage)->limit($perPage)->get();
        return $this->success(['items' => $rows->map(fn ($r) => ['id' => (int) $r->id, 'actor_user_id' => $r->actor_user_id ? (int) $r->actor_user_id : null, 'actor_role' => $r->actor_role, 'action' => $r->action, 'entity_type' => $r->entity_type, 'entity_id' => $r->entity_id, 'ip_address' => $r->ip_address, 'metadata' => json_decode($r->metadata ?? 'null', true), 'created_at' => $r->created_at])->all(), 'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'total_pages' => (int) ceil($total / $perPage)]]);
    }

    public function settings(): JsonResponse
    {
        return $this->success(DB::table('app_settings')->orderBy('setting_key')->get(['setting_key', 'setting_value', 'description', 'updated_at'])->map(fn ($r) => ['key' => $r->setting_key, 'value' => $r->setting_value, 'description' => $r->description, 'updated_at' => $r->updated_at])->all());
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $data = $request->validate(['settings' => ['required', 'array', 'min:1', 'max:100'], 'settings.*.key' => ['required', 'string', 'max:60', 'exists:app_settings,setting_key'], 'settings.*.value' => ['required', 'string', 'max:255']]);
        if (count(array_unique(array_column($data['settings'], 'key'))) !== count($data['settings'])) return $this->error('VALIDATION_ERROR', 'Key pengaturan tidak boleh duplikat.', 422);
        DB::transaction(function () use ($request, $data): void {
            foreach ($data['settings'] as $setting) {
                $before = DB::table('app_settings')->where('setting_key', $setting['key'])->value('setting_value');
                DB::table('app_settings')->where('setting_key', $setting['key'])->update(['setting_value' => $setting['value'], 'updated_by' => $request->user()->id, 'updated_at' => now()]);
                $this->audit($request, 'app_setting.update', $setting['key'], ['before' => $before, 'after' => $setting['value']]);
            }
        });
        return $this->settings();
    }

    public function users(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['sometimes', 'string', 'max:100'], 'role' => ['sometimes', Rule::in(['user', 'owner', 'admin'])], 'status' => ['sometimes', Rule::in(['active', 'suspended', 'deleted'])], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'between:1,100']]);
        $query = DB::table('users')->whereNull('deleted_at')->orderByDesc('id');
        if (isset($data['q'])) $query->where(fn ($q) => $q->where('name', 'like', '%'.addcslashes($data['q'], '%_\\').'%')->orWhere('email', 'like', '%'.addcslashes($data['q'], '%_\\').'%')->orWhere('username', 'like', '%'.addcslashes($data['q'], '%_\\').'%'));
        if (isset($data['role'])) $query->where('role', $data['role']);
        if (isset($data['status'])) $query->where('status', $data['status']);
        $total = (clone $query)->count(); $page = $data['page'] ?? 1; $perPage = $data['per_page'] ?? 20;
        $rows = $query->offset(($page - 1) * $perPage)->limit($perPage)->get(['id', 'public_id', 'name', 'email', 'username', 'role', 'status', 'email_verified_at', 'created_at']);
        return $this->success(['items' => $rows, 'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage, 'total_pages' => (int) ceil($total / $perPage)]]);
    }

    public function updateUser(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        if ((int) $request->user()->id === $id && $data['status'] === 'suspended') return $this->error('INVALID_OPERATION', 'Admin tidak dapat menangguhkan akunnya sendiri.', 422);
        $user = DB::table('users')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$user) return $this->error('NOT_FOUND', 'Pengguna tidak ditemukan.', 404);
        DB::transaction(function () use ($request, $id, $user, $data): void {
            DB::table('users')->where('id', $id)->update(['status' => $data['status'], 'updated_at' => now()]);
            if ($data['status'] === 'suspended') {
                DB::table('personal_access_tokens')->where('tokenable_type', 'App\\Models\\User')->where('tokenable_id', $id)->delete();
                DB::table('refresh_tokens')->where('user_id', $id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }
            $this->audit($request, 'user.status_update', (string) $id, ['before' => $user->status, 'after' => $data['status']]);
        });
        return $this->success(['id' => $id, 'public_id' => $user->public_id, 'status' => $data['status']]);
    }

    private function audit(Request $request, string $action, string $entityId, array $metadata): void
    {
        DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => $request->user()->role, 'action' => $action, 'entity_type' => str_starts_with($action, 'point_rule') ? 'point_rule' : (str_starts_with($action, 'app_setting') ? 'app_setting' : 'user'), 'entity_id' => $entityId, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now()]);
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
