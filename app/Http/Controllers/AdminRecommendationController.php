<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AdminRecommendationController extends Controller
{
    public function models(): JsonResponse
    {
        return $this->success(DB::table('reco_model_versions')->orderByDesc('id')->get()->map(fn ($m) => ['id' => (int) $m->id, 'version' => $m->version, 'description' => $m->description, 'params' => json_decode($m->params, true), 'traffic_percent' => (int) $m->traffic_percent, 'is_active' => (bool) $m->is_active, 'created_at' => $m->created_at])->all());
    }

    public function updateModel(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['description' => ['sometimes', 'nullable', 'string', 'max:200'], 'params' => ['sometimes', 'array'], 'traffic_percent' => ['sometimes', 'integer', 'between:0,100'], 'is_active' => ['sometimes', 'boolean']]);
        $model = DB::table('reco_model_versions')->where('id', $id)->first();
        if (!$model) return $this->error('NOT_FOUND', 'Model rekomendasi tidak ditemukan.', 404);
        $willBeActive = $data['is_active'] ?? (bool) $model->is_active;
        $activeTraffic = (int) DB::table('reco_model_versions')->where('is_active', true)->where('id', '<>', $id)->sum('traffic_percent');
        if ($willBeActive && $activeTraffic + ($data['traffic_percent'] ?? (int) $model->traffic_percent) > 100) return $this->error('TRAFFIC_LIMIT_EXCEEDED', 'Total traffic model aktif tidak boleh melebihi 100 persen.', 422);
        DB::transaction(function () use ($request, $id, $model, $data): void {
            $updates = [];
            foreach (['description', 'traffic_percent', 'is_active'] as $key) if (array_key_exists($key, $data)) $updates[$key] = $data[$key];
            if (array_key_exists('params', $data)) $updates['params'] = json_encode($data['params'], JSON_THROW_ON_ERROR);
            if ($updates) DB::table('reco_model_versions')->where('id', $id)->update($updates);
            DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => $request->user()->role, 'action' => 'reco_model.update', 'entity_type' => 'reco_model', 'entity_id' => (string) $id, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode(['version' => $model->version, 'changed_fields' => array_keys($data)], JSON_THROW_ON_ERROR), 'created_at' => now()]);
        });
        return $this->models();
    }

    public function metrics(Request $request): JsonResponse
    {
        $data = $request->validate(['from' => ['sometimes', 'date'], 'to' => ['sometimes', 'date', 'after_or_equal:from']]);
        $query = DB::table('user_events')->whereIn('event_type', ['impression', 'click']);
        if (isset($data['from'])) $query->where('created_at', '>=', $data['from'].' 00:00:00');
        if (isset($data['to'])) $query->where('created_at', '<=', $data['to'].' 23:59:59');
        $rows = $query->select('model_version', 'surface')->selectRaw("SUM(event_type = 'impression') AS impressions, SUM(event_type = 'click') AS clicks")->groupBy('model_version', 'surface')->get()->map(fn ($r) => ['model_version' => $r->model_version ?? 'unknown', 'surface' => $r->surface, 'impressions' => (int) $r->impressions, 'clicks' => (int) $r->clicks, 'ctr' => (int) $r->impressions ? round((int) $r->clicks / (int) $r->impressions, 4) : 0]);
        return $this->success(['by_surface' => $rows, 'active_cafe_coverage' => DB::table('cafes')->where('status', 'active')->where('is_visible', true)->whereExists(function ($q): void { $q->select(DB::raw(1))->from('user_cafe_scores')->whereColumn('user_cafe_scores.cafe_id', 'cafes.id'); })->distinct()->count('cafes.id')]);
    }

    public function recompute(Request $request): JsonResponse
    {
        $lock = Cache::lock('admin_reco_recompute_lock', 300);
        if (!$lock->get()) return $this->error('RECOMPUTE_IN_PROGRESS', 'Perhitungan ulang sedang berlangsung.', 409);
        try {
            $version = DB::table('reco_model_versions')->where('is_active', true)->value('version') ?? 'generic';
            $cafes = DB::table('cafes')->where('status', 'active')->where('is_visible', true)->where('is_active', true)->whereNull('deleted_at')->orderByDesc('avg_rating')->limit(100)->get(['id', 'avg_rating', 'review_count']);
            $users = DB::table('user_privacy_settings')->where('personalization_enabled', true)->limit(500)->pluck('user_id');
            $now = now(); $rows = [];
            foreach ($users as $userId) foreach ($cafes as $cafe) $rows[] = ['user_id' => $userId, 'cafe_id' => $cafe->id, 'score' => min(1, (((float) $cafe->avg_rating * (int) $cafe->review_count) + 20) / ((int) $cafe->review_count + 5) / 5), 'reason_code' => 'popular_in_area', 'reason_ref' => null, 'model_version' => $version, 'computed_at' => $now];
            foreach (array_chunk($rows, 500) as $chunk) DB::table('user_cafe_scores')->upsert($chunk, ['user_id', 'cafe_id'], ['score', 'reason_code', 'reason_ref', 'model_version', 'computed_at']);
            DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => $request->user()->role, 'action' => 'reco.recompute', 'entity_type' => 'reco_model', 'entity_id' => null, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode(['users' => $users->count(), 'cafes' => $cafes->count(), 'scores' => count($rows)], JSON_THROW_ON_ERROR), 'created_at' => $now]);
            return $this->success(['queued' => false, 'computed_scores' => count($rows), 'message' => 'Perhitungan ulang selesai secara sinkron.']);
        } finally {
            $lock->release();
        }
    }
}
