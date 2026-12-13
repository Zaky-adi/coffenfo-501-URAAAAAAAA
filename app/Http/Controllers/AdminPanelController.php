<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminPanelController extends Controller
{
    public function activity(Request $request): JsonResponse
    {
        $data = $request->validate(['activity_type' => ['sometimes', 'string', 'max:40'], 'from' => ['sometimes', 'date'], 'to' => ['sometimes', 'date', 'after_or_equal:from'], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'between:1,100']]);
        $query = DB::table('v_admin_activity')->orderByDesc('occurred_at');
        if (isset($data['activity_type'])) $query->where('activity_type', $data['activity_type']);
        if (isset($data['from'])) $query->where('occurred_at', '>=', $data['from'].' 00:00:00');
        if (isset($data['to'])) $query->where('occurred_at', '<=', $data['to'].' 23:59:59');
        $page = $data['page'] ?? 1; $perPage = $data['per_page'] ?? 20; $total = (clone $query)->count();
        return $this->success(['items' => $query->offset(($page - 1) * $perPage)->limit($perPage)->get(), 'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage]]);
    }

    public function moderationTerms(): JsonResponse
    {
        return $this->success(DB::table('moderation_terms')->orderBy('kind')->orderBy('term')->get());
    }

    public function createModerationTerm(Request $request): JsonResponse
    {
        $data = $request->validate(['term' => ['required', 'string', 'min:2', 'max:60'], 'kind' => ['required', Rule::in(['profanity', 'spam'])], 'is_active' => ['sometimes', 'boolean']]);
        $id = DB::table('moderation_terms')->insertGetId($data + ['is_active' => $data['is_active'] ?? true, 'created_by' => $request->user()->id, 'created_at' => now()]);
        $this->audit($request, 'moderation_term.create', $id, $data);
        return response()->json(['success' => true, 'data' => DB::table('moderation_terms')->where('id', $id)->first(), 'request_id' => (string) Str::uuid()], 201);
    }

    public function updateModerationTerm(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['term' => ['sometimes', 'string', 'min:2', 'max:60'], 'kind' => ['sometimes', Rule::in(['profanity', 'spam'])], 'is_active' => ['sometimes', 'boolean']]);
        if (!$data) return $this->error('VALIDATION_ERROR', 'Perubahan tidak diberikan.', 422);
        if (!DB::table('moderation_terms')->where('id', $id)->exists()) return $this->error('NOT_FOUND', 'Istilah moderasi tidak ditemukan.', 404);
        DB::table('moderation_terms')->where('id', $id)->update($data);
        $this->audit($request, 'moderation_term.update', $id, $data);
        return $this->success(DB::table('moderation_terms')->where('id', $id)->first());
    }

    private function audit(Request $request, string $action, int $id, array $meta): void
    {
        DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => $request->user()->role, 'action' => $action, 'entity_type' => 'moderation_term', 'entity_id' => (string) $id, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode($meta, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
