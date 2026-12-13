<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RecommendationController extends Controller
{
    public function feed(Request $request): JsonResponse
    {
        $data = $request->validate(['lat' => ['sometimes', 'numeric', 'between:-90,90'], 'lng' => ['sometimes', 'numeric', 'between:-180,180'], 'section' => ['sometimes', Rule::in(['for_you', 'nearby', 'similar', 'all'])], 'limit' => ['sometimes', 'integer', 'between:1,30']]);
        $userId = (int) $request->user()->id; $limit = $data['limit'] ?? 20;
        $models = DB::table('reco_model_versions')->where('is_active', true)->where('traffic_percent', '>', 0)->orderBy('id')->get();
        $bucket = (int) (sprintf('%u', crc32((string) $request->user()->public_id)) % 100);
        $trafficStart = 0; $model = null;
        foreach ($models as $candidate) {
            $trafficStart += (int) $candidate->traffic_percent;
            if ($bucket < $trafficStart) { $model = $candidate; break; }
        }
        $privacy = DB::table('user_privacy_settings')->where('user_id', $userId)->first();
        $personal = (bool) ($privacy?->personalization_enabled ?? false);
        $modelVersion = $personal ? ($model->version ?? 'generic') : 'generic';
        $hidden = DB::table('user_hidden_cafes')->where('user_id', $userId)->pluck('cafe_id')->all();
        $scores = DB::table('user_cafe_scores')->where('user_id', $userId)->pluck('score', 'cafe_id');
        $query = DB::table('cafes')->where('status', 'active')->where('is_visible', true)->where('is_active', true)->whereNull('deleted_at')->whereNotIn('id', $hidden);
        $rows = $query->get(['id', 'public_id', 'name', 'area_id', 'latitude', 'longitude', 'avg_rating', 'review_count', 'created_at']);
        $lat = $data['lat'] ?? (($privacy?->location_enabled ?? false) ? DB::table('user_locations')->where('user_id', $userId)->value('latitude') : null);
        $lng = $data['lng'] ?? (($privacy?->location_enabled ?? false) ? DB::table('user_locations')->where('user_id', $userId)->value('longitude') : null);
        $items = $rows->map(function ($cafe) use ($scores, $lat, $lng, $personal): array {
            $distance = null;
            if ($lat !== null && $lng !== null) {
                $a = deg2rad((float) $lat); $b = deg2rad((float) $cafe->latitude);
                $distance = 6371 * 2 * asin(min(1, sqrt(pow(sin(($b - $a) / 2), 2) + cos($a) * cos(deg2rad((float) $cafe->latitude)) * pow(sin((deg2rad((float) $cafe->longitude) - deg2rad((float) $lng)) / 2), 2))));
            }
            $popularity = (((float) $cafe->avg_rating * (int) $cafe->review_count) + 20) / ((int) $cafe->review_count + 5) / 5;
            $taste = (float) ($scores[$cafe->id] ?? 0);
            $score = $personal && $taste > 0 ? 0.65 * $taste + 0.25 * $popularity : 0.75 * $popularity;
            return ['id' => $cafe->public_id, 'name' => $cafe->name, 'distance_km' => $distance === null ? null : round($distance, 2), 'avg_rating' => (float) $cafe->avg_rating, 'review_count' => (int) $cafe->review_count, 'score' => round($score, 5), 'reason' => ['code' => $distance !== null ? 'near_you' : ($personal && $taste > 0 ? 'matches_taste' : 'popular_in_area')]];
        })->sortByDesc('score')->take($limit)->values()->all();
        $requestId = (string) Str::uuid();
        Cache::put('reco_request:'.$userId.':'.$requestId, ['items' => array_column($items, 'id'), 'model_version' => $modelVersion], now()->addMinutes(10));
        return $this->success(['rec_request_id' => $requestId, 'model_version' => $modelVersion, 'sections' => [['key' => $data['section'] ?? 'for_you', 'title' => 'Rekomendasi untukmu', 'items' => $items]]]);
    }

    public function hide(Request $request, string $cafePublicId): JsonResponse
    {
        $data = $request->validate(['reason' => ['sometimes', Rule::in(['not_interested', 'closed', 'bad_experience', 'other'])]]);
        $cafeId = DB::table('cafes')->where('public_id', $cafePublicId)->where('status', 'active')->whereNull('deleted_at')->value('id');
        if (!$cafeId) return $this->error('NOT_FOUND', 'Kafe tidak ditemukan.', 404);
        DB::table('user_hidden_cafes')->insertOrIgnore(['user_id' => $request->user()->id, 'cafe_id' => $cafeId, 'reason' => $data['reason'] ?? 'not_interested', 'created_at' => now()]);
        if (DB::table('user_privacy_settings')->where('user_id', $request->user()->id)->where('personalization_enabled', true)->exists()) {
            DB::table('user_events')->insert(['user_id' => $request->user()->id, 'cafe_id' => $cafeId, 'event_type' => 'dismiss', 'surface' => 'feed', 'created_at' => now()]);
        }
        return $this->success(['hidden' => true]);
    }

    public function unhide(Request $request, string $cafePublicId): JsonResponse
    {
        $deleted = DB::table('user_hidden_cafes')->where('user_id', $request->user()->id)->whereIn('cafe_id', DB::table('cafes')->select('id')->where('public_id', $cafePublicId))->delete();
        return $this->success(['hidden' => false, 'changed' => (bool) $deleted]);
    }

    public function tasteProfile(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        if (!DB::table('user_privacy_settings')->where('user_id', $userId)->value('personalization_enabled')) return $this->success(['enabled' => false, 'interests' => []]);
        $weights = DB::table('user_taste_weights')->where('user_id', $userId)->orderByDesc('weight')->limit(20)->get(['feature_type', 'feature_key', 'weight', 'evidence_count']);
        return $this->success(['enabled' => true, 'interests' => $weights]);
    }
}
