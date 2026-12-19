<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Http\Controllers\DiscoveryController;

class CafeCatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['sometimes', 'string', 'max:100'],
            'area_id' => ['sometimes', 'integer', 'exists:areas,id'],
            'price_range' => ['sometimes', 'array'],
            'price_range.*' => ['integer', 'between:1,3'],
            'bean_type_id' => ['sometimes', 'integer', 'exists:bean_types,id'],
            'roast_level_id' => ['sometimes', 'integer', 'exists:roast_levels,id'],
            'brew_method_id' => ['sometimes', 'integer', 'exists:brew_methods,id'],
            'facility_ids' => ['sometimes', 'array', 'max:20'],
            'facility_ids.*' => ['integer', 'exists:facilities,id'],
            'min_rating' => ['sometimes', 'numeric', 'between:0,5'],
            'self_brewing' => ['sometimes', 'boolean'], 'self_roasting' => ['sometimes', 'boolean'],
            'open_now' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'in:rating,newest,price_asc,price_desc,name'],
            'cursor' => ['sometimes', 'string', 'max:100'],
        ]);
        $query = DB::table('cafes')->where('status', 'active')->whereNull('deleted_at');
        $sort = $data['sort'] ?? 'rating';
        if (isset($data['q'])) {
            $term = '%' . addcslashes($data['q'], '%_\\') . '%';
            $query->where(function ($q) use ($term): void {
                $q->where('cafes.name', 'like', $term)->orWhere('cafes.tagline', 'like', $term)
                    ->orWhereExists(fn ($sub) => $sub->selectRaw('1')->from('menu_items')->whereColumn('menu_items.cafe_id', 'cafes.id')->where('menu_items.name', 'like', $term)->where('menu_items.is_active', true));
            });
            if ($request->user()) (new DiscoveryController())->recordSearch($request, $data['q']);
        }
        foreach (['area_id' => 'area_id', 'has_self_brewing' => 'self_brewing'] as $field => $input) {
            $legacy = $field === 'has_self_brewing' ? 'self_roasting' : $input;
            if (array_key_exists($input, $data) || array_key_exists($legacy, $data)) $query->where($field, $data[$input] ?? $data[$legacy]);
        }
        if (isset($data['price_range'])) $query->whereIn('price_range_new', $data['price_range']);
        if (isset($data['min_rating'])) $query->where('avg_rating', '>=', $data['min_rating']);
        foreach ([['bean_type_id', 'cafe_bean_types', 'bean_type_id'], ['roast_level_id', 'cafe_roast_levels', 'roast_level_id'], ['brew_method_id', 'cafe_brew_methods', 'brew_method_id']] as [$input, $table, $column]) {
            if (isset($data[$input])) $query->whereExists(fn ($sub) => $sub->selectRaw('1')->from($table)->whereColumn($table . '.cafe_id', 'cafes.id')->where($table . '.' . $column, $data[$input]));
        }
        foreach ($data['facility_ids'] ?? [] as $facilityId) {
            $query->whereExists(fn ($sub) => $sub->selectRaw('1')->from('cafe_facilities')->whereColumn('cafe_facilities.cafe_id', 'cafes.id')->where('cafe_facilities.facility_id', $facilityId));
        }
        if (!empty($data['open_now'])) $this->whereOpenNow($query);
        if (!empty($data['cursor'])) {
            $cursor = $this->decodeCursor($data['cursor']);
            if (!$cursor || ($cursor['sort'] ?? null) !== $sort || !isset($cursor['id'], $cursor['primary'])) return $this->error('INVALID_CURSOR', 'Cursor tidak valid.', 400);
            $query->where(function ($q) use ($sort, $cursor): void {
                if ($sort === 'newest') { $q->where('cafes.id', '<', $cursor['id']); return; }
                if ($sort === 'rating') {
                    $q->where('avg_rating', '<', $cursor['primary'])
                        ->orWhere(function ($tie) use ($cursor): void { $tie->where('avg_rating', $cursor['primary'])->where('review_count', '<', $cursor['secondary']); })
                        ->orWhere(function ($tie) use ($cursor): void { $tie->where('avg_rating', $cursor['primary'])->where('review_count', $cursor['secondary'])->where('cafes.id', '>', $cursor['id']); });
                    return;
                }
                $column = match ($sort) { 'price_asc', 'price_desc' => 'price_range_new', 'name' => 'name', default => 'cafes.id' };
                $operator = $sort === 'price_desc' ? '<' : '>';
                $q->where($column, $operator, $cursor['primary'])
                    ->orWhere(function ($tie) use ($column, $operator, $cursor): void { $tie->where($column, $cursor['primary'])->where('cafes.id', '>', $cursor['id']); });
            });
        }
        $query = match ($sort) {
            'newest' => $query->orderByDesc('cafes.id'),
            'price_asc' => $query->orderBy('price_range_new')->orderBy('cafes.id'),
            'price_desc' => $query->orderByDesc('price_range_new')->orderBy('cafes.id'),
            'name' => $query->orderBy('name')->orderBy('cafes.id'),
            default => $query->orderByDesc('avg_rating')->orderByDesc('review_count')->orderBy('cafes.id'),
        };
        $rows = $query->limit(21)->get();
        return $this->listResponse($rows, 20, $sort);
    }

    public function nearby(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius_km' => ['sometimes', 'numeric', 'gt:0', 'max:25'],
        ]);
        $radius = (float) ($data['radius_km'] ?? 10);
        $distance = '(6371 * ACOS(LEAST(1, GREATEST(-1, COS(RADIANS(?)) * COS(RADIANS(cafes.latitude)) * COS(RADIANS(cafes.longitude) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(cafes.latitude))))))';
        $rows = DB::table('cafes')->select('cafes.*')->selectRaw($distance . ' AS distance_km', [$data['lat'], $data['lng'], $data['lat']])
            ->where('status', 'active')->whereNull('deleted_at')
            ->whereBetween('latitude', [$data['lat'] - ($radius / 110.574), $data['lat'] + ($radius / 110.574)])
            ->whereRaw($distance . ' <= ?', [$data['lat'], $data['lng'], $data['lat'], $radius])
            ->orderBy('distance_km')->limit(20)->get();
        return $this->listResponse($rows, 20);
    }

    public function popular(): JsonResponse
    {
        $rows = DB::table('cafes')->where('status', 'active')->whereNull('deleted_at')
            ->orderByRaw('((review_count / (review_count + 5)) * avg_rating) + ((5 / (review_count + 5)) * 4.0) DESC')
            ->limit(20)->get();
        return $this->listResponse($rows, 20);
    }

    public function featured(): JsonResponse
    {
        $rows = DB::table('featured_cafes')->join('cafes', 'cafes.id', '=', 'featured_cafes.cafe_id')
            ->whereDate('starts_on', '<=', now()->toDateString())->whereDate('ends_on', '>=', now()->toDateString())
            ->where('cafes.status', 'active')->whereNull('cafes.deleted_at')
            ->orderBy('featured_cafes.sort_order')->select('cafes.*', 'featured_cafes.label as featured_label')->limit(20)->get();
        return $this->listResponse($rows, 20);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $cafe = DB::table('cafes')->where('public_id', $id)->where('status', 'active')->whereNull('deleted_at')->first();
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        if ($request->user()) {
            DB::statement('INSERT INTO user_cafe_views (user_id, cafe_id, view_count, first_viewed_at, last_viewed_at) VALUES (?, ?, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE view_count = view_count + 1, last_viewed_at = UTC_TIMESTAMP()', [$request->user()->id, $cafe->id]);
            if (DB::table('user_privacy_settings')->where('user_id', $request->user()->id)->value('personalization_enabled')) {
                DB::table('user_events')->insert(['user_id' => $request->user()->id, 'cafe_id' => $cafe->id, 'event_type' => 'view', 'created_at' => now()]);
            }
        }
        $data = $this->cafeItem($cafe);
        $data['is_saved'] = $request->user()
            ? DB::table('user_saved_cafes')->where('user_id', $request->user()->id)->where('cafe_id', $cafe->id)->exists()
            : false;
        $data['photos'] = DB::table('cafe_photos')->where('cafe_id', $cafe->id)->orderByDesc('is_cover')->orderBy('id')->get(['path as url', 'caption', 'is_cover']);
        $data['opening_hours'] = DB::table('opening_hours')->where('cafe_id', $cafe->id)->orderBy('day')->get(['day', 'open_time', 'close_time', 'is_closed']);
        $today = now('Asia/Jakarta');
        $hours = DB::table('opening_hours')->where('cafe_id', $cafe->id)->where('day', $today->dayOfWeek)->first();
        $nowTime = $today->format('H:i:s');
        $isOpen = $hours && !$hours->is_closed && $hours->open_time && $hours->close_time
            && ($hours->close_time < $hours->open_time ? ($nowTime >= $hours->open_time || $nowTime <= $hours->close_time) : ($nowTime >= $hours->open_time && $nowTime <= $hours->close_time));
        $data['is_open_now'] = (bool) $isOpen;
        $data['open_until'] = $isOpen ? $hours->close_time : null;
        $customCoffeeProfiles = DB::table('cafe_custom_coffee_profiles')->where('cafe_id', $cafe->id)->get(['type', 'name', 'slug']);
        $data['beans'] = array_merge($this->relatedNames('cafe_bean_types', 'bean_types', 'bean_type_id', $cafe->id), $customCoffeeProfiles->where('type', 'bean_type')->values()->all());
        $data['species'] = array_merge($this->relatedNames('cafe_species', 'coffee_species', 'species_id', $cafe->id), $customCoffeeProfiles->where('type', 'species')->values()->all());
        $data['roast_levels'] = array_merge($this->relatedNames('cafe_roast_levels', 'roast_levels', 'roast_level_id', $cafe->id), $customCoffeeProfiles->where('type', 'roast_level')->values()->all());
        $data['brew_methods'] = array_merge($this->relatedNames('cafe_brew_methods', 'brew_methods', 'brew_method_id', $cafe->id), $customCoffeeProfiles->where('type', 'brew_method')->values()->all());
        $data['serving_methods'] = $this->relatedNames('cafe_serving_methods', 'serving_methods', 'serving_method_id', $cafe->id);
        $data['facilities'] = array_merge(
            $this->relatedNames('cafe_facilities', 'facilities', 'facility_id', $cafe->id),
            DB::table('cafe_custom_facilities')->where('cafe_id', $cafe->id)->orderBy('name')->get(['id', 'name', 'slug'])->all(),
        );
        return $this->success($data);
    }

    public function similar(string $id): JsonResponse
    {
        $cafe = DB::table('cafes')->where('public_id', $id)->where('status', 'active')->whereNull('deleted_at')->first();
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        $ids = DB::table('cafe_similarity')->where('cafe_id', $cafe->id)->orderByDesc('score')->limit(10)->pluck('similar_cafe_id');
        if ($ids->isEmpty()) {
            $ids = DB::table('cafes')->where('status', 'active')->whereNull('deleted_at')->where('id', '<>', $cafe->id)
                ->where('area_id', $cafe->area_id)->orderByRaw('ABS(price_range_new - ?) ASC', [$cafe->price_range_new])->limit(10)->pluck('id');
        }
        $rows = DB::table('cafes')->whereIn('id', $ids)->where('status', 'active')->whereNull('deleted_at')->get();
        return $this->listResponse($rows, 10);
    }

    public function testimonials(): JsonResponse
    {
        $rows = DB::table('reviews')->join('cafes', 'cafes.id', '=', 'reviews.cafe_id')->join('users', 'users.id', '=', 'reviews.user_id')
            ->where('reviews.is_featured', true)->whereIn('reviews.status', ['approved', 'reported'])->where('cafes.status', 'active')
            ->whereNull('cafes.deleted_at')->orderByDesc('reviews.created_at')->limit(12)
            ->get(['reviews.public_id', 'reviews.rating', 'reviews.comment', 'reviews.created_at', 'cafes.public_id as cafe_public_id', 'cafes.name as cafe_name', 'users.name as user_name']);
        return $this->success($rows->map(fn ($row) => [
            'public_id' => $row->public_id, 'rating' => (int) $row->rating, 'comment' => $row->comment,
            'created_at' => $row->created_at, 'cafe' => ['public_id' => $row->cafe_public_id, 'name' => $row->cafe_name],
            'user_name' => $row->user_name,
        ])->all());
    }

    private function whereOpenNow($query): void
    {
        $now = now('Asia/Jakarta');
        $day = $now->dayOfWeek;
        $time = $now->format('H:i:s');
        $query->whereExists(function ($sub) use ($day, $time): void {
            $sub->selectRaw('1')->from('opening_hours')->whereColumn('opening_hours.cafe_id', 'cafes.id')->where('opening_hours.day', $day)->where('opening_hours.is_closed', false)
                ->whereRaw('( (opening_hours.close_time >= opening_hours.open_time AND ? BETWEEN opening_hours.open_time AND opening_hours.close_time) OR (opening_hours.close_time < opening_hours.open_time AND (? >= opening_hours.open_time OR ? <= opening_hours.close_time)) )', [$time, $time, $time]);
        });
    }

    private function relatedNames(string $junction, string $target, string $foreignKey, int $cafeId): array
    {
        return DB::table($junction)->join($target, $target . '.id', '=', $junction . '.' . $foreignKey)
            ->where($junction . '.cafe_id', $cafeId)->orderBy($target . '.name')->get([$target . '.id', $target . '.name', $target . '.slug'])->all();
    }

    private function listResponse($rows, int $limit, ?string $sort = null): JsonResponse
    {
        $hasMore = $rows->count() > $limit;
        $items = $rows->take($limit)->map(fn ($row) => $this->cafeItem($row))->all();
        $last = $rows->take($limit)->last();
        $nextCursor = null;
        if ($hasMore && $last) {
            $nextCursor = $sort ? $this->encodeCafeCursor($last, $sort) : $this->encodeCursor((int) $last->id);
        }
        return response()->json(['success' => true, 'data' => $items, 'meta' => ['limit' => $limit, 'has_more' => $hasMore, 'next_cursor' => $nextCursor], 'request_id' => (string) Str::uuid()]);
    }


    public function menu(Request $request, string $id): JsonResponse
    {
        $cafe = DB::table('cafes')->where('public_id', $id)->where('status', 'active')->whereNull('deleted_at')->first();
        if (!$cafe) {
            return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        }

        $query = DB::table('menu_items')
            ->join('menu_categories', 'menu_items.category_id', '=', 'menu_categories.id')
            ->where('menu_items.cafe_id', $cafe->id)
            ->where('menu_items.is_active', true);

        if ($request->filled('category')) {
            $query->where('menu_categories.slug', (string) $request->query('category'));
        }

        $items = $query->orderBy('menu_categories.sort_order')
            ->orderBy('menu_items.sort_order')
            ->orderBy('menu_items.name')
            ->get([
                'menu_items.id',
                'menu_items.public_id',
                'menu_items.name',
                'menu_items.description',
                'menu_items.price',
                'menu_items.image_url',
                'menu_items.is_available',
                'menu_categories.id as category_id',
                'menu_categories.name as category_name',
                'menu_categories.slug as category_slug',
            ])
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'public_id' => $row->public_id,
                'name' => $row->name,
                'description' => $row->description,
                'price' => (int) $row->price,
                'image_url' => $row->image_url,
                'is_available' => (bool) $row->is_available,
                'category' => [
                    'id' => (int) $row->category_id,
                    'name' => $row->category_name,
                    'slug' => $row->category_slug,
                ],
            ])
            ->values()
            ->all();

        $etag = '"' . hash('sha256', json_encode($items, JSON_THROW_ON_ERROR)) . '"';
        if ($request->header('If-None-Match') === $etag) {
            return response()->noContent(304)->withHeaders([
                'ETag' => $etag,
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        // ponytail: flat category list response; upgrade to grouped-by-category if requested by frontend
        return response()->json([
            'success' => true,
            'data' => $items,
            'request_id' => (string) Str::uuid(),
        ])->withHeaders([
            'ETag' => $etag,
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function cafeItem(object $row): array
    {
        $item = ['public_id' => $row->public_id, 'name' => $row->name, 'slug' => $row->slug, 'tagline' => $row->tagline ?? null, 'description' => $row->description ?? null, 'coffee_note' => $row->coffee_note ?? null, 'address' => $row->address, 'area_id' => $row->area_id, 'price_range' => (int) ($row->price_range_new ?? 2), 'avg_rating' => (float) $row->avg_rating, 'review_count' => (int) $row->review_count, 'cover_photo' => $row->cover_photo, 'latitude' => (float) $row->latitude, 'longitude' => (float) $row->longitude];
        if (isset($row->distance_km)) $item['distance_km'] = round((float) $row->distance_km, 2);
        if (isset($row->featured_label)) $item['featured_label'] = $row->featured_label;
        return $item;
    }

    private function encodeCursor(int $id): string { return rtrim(strtr(base64_encode((string) $id), '+/', '-_'), '='); }
    private function encodeCafeCursor(object $row, string $sort): string
    {
        $primary = match ($sort) { 'rating' => (float) $row->avg_rating, 'price_asc', 'price_desc' => (int) $row->price_range_new, 'name' => (string) $row->name, default => (int) $row->id };
        $payload = ['sort' => $sort, 'id' => (int) $row->id, 'primary' => $primary];
        if ($sort === 'rating') $payload['secondary'] = (int) $row->review_count;
        return rtrim(strtr(base64_encode(json_encode($payload, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    }
    private function decodeCursor(string $cursor): ?array
    {
        $raw = base64_decode(strtr($cursor, '-_', '+/'), true);
        if ($raw === false) return null;
        $payload = json_decode($raw, true);
        return is_array($payload) ? $payload : null;
    }
    private function success(mixed $data): JsonResponse { return response()->json(['success' => true, 'data' => $data, 'request_id' => (string) Str::uuid()]); }
    private function error(string $code, string $message, int $status): JsonResponse { return response()->json(['success' => false, 'error' => ['code' => $code, 'message' => $message, 'details' => []], 'request_id' => (string) Str::uuid()], $status); }
}
