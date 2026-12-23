<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OwnerPanelController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $cafeIds = DB::table('cafes')->where('owner_id', $request->user()->id)->whereNull('deleted_at')->pluck('id');
        $stats = DB::table('orders')->whereIn('cafe_id', $cafeIds)->selectRaw("COUNT(*) AS total_orders, SUM(status = 'completed') AS completed_orders, SUM(status IN ('pending_payment','waiting_confirmation','processing','ready')) AS active_orders, SUM(payment_status = 'paid') AS paid_orders")->first();
        $reviews = DB::table('reviews')->whereIn('cafe_id', $cafeIds)->whereNull('deleted_at');
        $ratedReviews = (clone $reviews)->whereIn('status', ['approved', 'reported']);
        $reviewCount = (clone $ratedReviews)->count();
        $ratingCounts = (clone $ratedReviews)->selectRaw('rating, COUNT(*) AS total')->groupBy('rating')->pluck('total', 'rating');
        $ratingBreakdown = collect(range(5, 1))->map(fn (int $star): array => [
            'star' => $star,
            'count' => (int) ($ratingCounts->get($star) ?? 0),
            'percent' => $reviewCount ? (int) round(((int) ($ratingCounts->get($star) ?? 0)) * 100 / $reviewCount) : 0,
        ])->all();
        $reviewSummary = [
            'total' => $reviewCount,
            'average_rating' => round((float) (clone $ratedReviews)->avg('rating'), 1),
            'unreplied' => (clone $reviews)->where('status', 'approved')->whereNotExists(fn ($query) => $query->selectRaw('1')->from('review_replies as rr')->whereColumn('rr.review_id', 'reviews.id'))->count(),
            'replied' => (clone $reviews)->whereExists(fn ($query) => $query->selectRaw('1')->from('review_replies as rr')->whereColumn('rr.review_id', 'reviews.id'))->count(),
            'reported' => (clone $reviews)->where('status', 'reported')->count(),
            'this_week' => (clone $reviews)->where('created_at', '>=', now()->startOfWeek())->count(),
        ];
        $activeBeans = DB::table('cafe_beans as cb')->join('beans as b', 'b.id', '=', 'cb.bean_id')->join('bean_types as bt', 'bt.id', '=', 'b.bean_type_id')->whereIn('cb.cafe_id', $cafeIds)->where('b.status', 'active')->where('cb.stock_status', '<>', 'out');
        $beanSummary = [
            'active' => (clone $activeBeans)->count(),
            'single_origin' => (clone $activeBeans)->where('bt.slug', '<>', 'blend')->count(),
            'blend' => (clone $activeBeans)->where('bt.slug', 'blend')->count(),
            'low_stock' => (clone $activeBeans)->where('cb.stock_status', 'low')->count(),
        ];
        $beanInventory = DB::table('cafe_beans as cb')->join('cafes as c', 'c.id', '=', 'cb.cafe_id')->join('beans as b', 'b.id', '=', 'cb.bean_id')->join('bean_types as bt', 'bt.id', '=', 'b.bean_type_id')->leftJoin('bean_processes as bp', 'bp.id', '=', 'b.process_id')->leftJoin('roast_levels as rl', 'rl.id', '=', 'b.roast_level_id')->leftJoin('bean_flavor_notes as bfn', 'bfn.bean_id', '=', 'b.id')->leftJoin('flavor_notes as fn', 'fn.id', '=', 'bfn.flavor_note_id')->whereIn('cb.cafe_id', $cafeIds)->where(fn ($query) => $query->where('b.status', 'active')->orWhereColumn('b.created_by_cafe_id', 'c.id'))->groupBy('c.public_id', 'c.name', 'b.public_id', 'b.name', 'b.origin', 'bt.slug', 'bp.name', 'rl.name', 'cb.stock_status', 'cb.sort_order', 'b.status')->orderBy('c.name')->orderBy('b.name')->get(['c.public_id as cafe_public_id', 'c.name as cafe_name', 'b.public_id', 'b.name', 'b.origin', 'bt.slug as bean_type', 'bp.name as process', 'rl.name as roast_level', 'cb.stock_status', 'cb.sort_order', 'b.status', DB::raw("GROUP_CONCAT(DISTINCT fn.name ORDER BY fn.sort_order SEPARATOR '|') as flavors")]);
        return $this->success(['cafes' => $cafeIds->count(), 'orders' => ['total' => (int) $stats->total_orders, 'completed' => (int) $stats->completed_orders, 'active' => (int) $stats->active_orders, 'paid' => (int) $stats->paid_orders], 'approved_reviews' => $reviewCount, 'review_summary' => $reviewSummary, 'rating_breakdown' => $ratingBreakdown, 'bean_summary' => $beanSummary, 'bean_inventory' => $beanInventory]);
    }

    public function export(Request $request): JsonResponse
    {
        $cafes = DB::table('cafes')->where('owner_id', $request->user()->id)->whereNull('deleted_at')->get(['public_id', 'name', 'slug', 'address', 'city', 'latitude', 'longitude', 'status', 'is_visible', 'accepts_orders', 'avg_rating', 'review_count']);
        return $this->success(['items' => $cafes, 'exported_at' => now()->toISOString()]);
    }

    public function visibility(Request $request, string $cafePublicId): JsonResponse
    {
        $data = $request->validate(['is_visible' => ['required', 'boolean']]);
        $cafe = DB::table('cafes')->where('public_id', $cafePublicId)->where('owner_id', $request->user()->id)->whereNull('deleted_at')->first();
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        if ($data['is_visible'] && $cafe->status !== 'active') return $this->error('CAFE_NOT_ACTIVE', 'Cafe harus aktif sebelum ditampilkan.', 409);
        DB::table('cafes')->where('id', $cafe->id)->update(['is_visible' => $data['is_visible'], 'updated_at' => now()]);
        $this->audit($request, 'cafe.visibility.update', $cafePublicId, $data);
        return $this->success(['public_id' => $cafePublicId, 'is_visible' => (bool) $data['is_visible']]);
    }

    public function tags(Request $request, string $cafePublicId): JsonResponse
    {
        $cafe = DB::table('cafes')->where('public_id', $cafePublicId)->where('owner_id', $request->user()->id)->first();
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        return $this->success(DB::table('cafe_tags as t')->join('cafe_tag_map as m', 'm.tag_id', '=', 't.id')->where('m.cafe_id', $cafe->id)->orderBy('t.type')->orderBy('t.sort_order')->get(['t.id', 't.type', 't.name', 't.slug']));
    }

    public function updateTags(Request $request, string $cafePublicId): JsonResponse
    {
        $data = $request->validate(['tag_ids' => ['required', 'array', 'max:20'], 'tag_ids.*' => ['integer', 'distinct', 'exists:cafe_tags,id']]);
        $cafe = DB::table('cafes')->where('public_id', $cafePublicId)->where('owner_id', $request->user()->id)->first();
        if (!$cafe) return $this->error('NOT_FOUND', 'Cafe tidak ditemukan.', 404);
        DB::transaction(function () use ($request, $data, $cafe): void {
            DB::table('cafe_tag_map')->where('cafe_id', $cafe->id)->delete();
            foreach ($data['tag_ids'] as $tagId) DB::table('cafe_tag_map')->insert(['cafe_id' => $cafe->id, 'tag_id' => $tagId]);
            $this->audit($request, 'cafe.tags.update', $cafe->public_id, ['tag_ids' => $data['tag_ids']]);
        });
        return $this->tags($request, $cafePublicId);
    }

    public function reviews(Request $request): JsonResponse
    {
        $data = $request->validate(['cafe_id' => ['sometimes', 'uuid'], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'between:1,50']]);
        $cafeIds = DB::table('cafes')->where('owner_id', $request->user()->id)->when(isset($data['cafe_id']), fn ($q) => $q->where('public_id', $data['cafe_id']))->pluck('id');
        $query = DB::table('reviews as r')->join('cafes as c', 'c.id', '=', 'r.cafe_id')->leftJoin('users as u', 'u.id', '=', 'r.user_id')->leftJoin('review_replies as rr', 'rr.review_id', '=', 'r.id')->whereIn('r.cafe_id', $cafeIds)->whereNull('r.deleted_at')->orderByDesc('r.id');
        $total = (clone $query)->count(); $page = $data['page'] ?? 1; $perPage = $data['per_page'] ?? 20;
        return $this->success(['items' => $query->offset(($page - 1) * $perPage)->limit($perPage)->get(['r.public_id', 'r.rating', 'r.comment', 'r.status', 'r.is_anonymous', 'r.created_at', 'c.public_id as cafe_public_id', 'c.name as cafe_name', 'rr.reply as owner_reply', DB::raw("CASE WHEN r.is_anonymous = 1 THEN 'Anonim' ELSE u.name END AS reviewer_name")]), 'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage]]);
    }

    public function reply(Request $request, string $reviewPublicId): JsonResponse
    {
        $data = $request->validate(['reply' => ['required', 'string', 'min:1', 'max:1000']]);
        $review = DB::table('reviews as r')->join('cafes as c', 'c.id', '=', 'r.cafe_id')->where('r.public_id', $reviewPublicId)->where('c.owner_id', $request->user()->id)->first(['r.id', 'r.status']);
        if (!$review) return $this->error('NOT_FOUND', 'Ulasan tidak ditemukan.', 404);
        DB::table('review_replies')->updateOrInsert(['review_id' => $review->id], ['user_id' => $request->user()->id, 'reply' => $data['reply'], 'updated_at' => now(), 'created_at' => now()]);
        $this->audit($request, 'review.owner_reply', $reviewPublicId, []);
        return $this->success(['review_public_id' => $reviewPublicId, 'reply' => $data['reply']]);
    }

    public function reportReview(Request $request, string $reviewPublicId): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', Rule::in(['spam', 'offensive', 'irrelevant', 'inappropriate', 'other', 'inaccurate', 'wrong_photo'])], 'note' => ['sometimes', 'nullable', 'string', 'max:300']]);
        $review = DB::table('reviews as r')->join('cafes as c', 'c.id', '=', 'r.cafe_id')->where('r.public_id', $reviewPublicId)->where('c.owner_id', $request->user()->id)->first(['r.id', 'r.cafe_id']);
        if (!$review) return $this->error('NOT_FOUND', 'Ulasan tidak ditemukan.', 404);
        DB::table('review_reports')->updateOrInsert(['review_id' => $review->id, 'reporter_user_id' => $request->user()->id], ['reason' => $data['reason'], 'note' => $data['note'] ?? null, 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
        if (DB::table('reviews')->where('id', $review->id)->where('status', 'approved')->update(['status' => 'reported', 'updated_at' => now()])) app(ReviewController::class)->recalcCafeRating((int) $review->cafe_id);
        $this->audit($request, 'review.owner_report', $reviewPublicId, ['reason' => $data['reason']]);
        return $this->success(['reported' => true]);
    }

    public function deleteMenu(Request $request, string $menuPublicId): JsonResponse
    {
        $menu = DB::table('menu_items as m')->join('cafes as c', 'c.id', '=', 'm.cafe_id')->where('m.public_id', $menuPublicId)->where('c.owner_id', $request->user()->id)->first(['m.id', 'm.name']);
        if (!$menu) return $this->error('NOT_FOUND', 'Menu tidak ditemukan.', 404);
        DB::table('menu_items')->where('id', $menu->id)->update(['is_active' => false, 'is_available' => false, 'updated_at' => now()]);
        $this->audit($request, 'menu.archive', $menuPublicId, ['name' => $menu->name]);
        return $this->success(['public_id' => $menuPublicId, 'deleted' => true]);
    }

    public function profile(Request $request): JsonResponse
    {
        $u = $request->user();
        return $this->success(['public_id' => $u->public_id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['sometimes', 'string', 'min:2', 'max:120'], 'phone' => ['sometimes', 'nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($request->user()->id)]]);
        DB::table('users')->where('id', $request->user()->id)->update($data + ['updated_at' => now()]);
        $this->audit($request, 'owner.profile.update', $request->user()->public_id, array_keys($data));
        return $this->profile($request);
    }

    private function audit(Request $request, string $action, string $id, array $meta): void
    {
        DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => 'owner', 'action' => $action, 'entity_type' => 'cafe', 'entity_id' => $id, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode($meta, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }

    private function success(mixed $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data, 'request_id' => (string) Str::uuid()]);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'error' => ['code' => $code, 'message' => $message], 'request_id' => (string) Str::uuid()], $status);
    }
}
