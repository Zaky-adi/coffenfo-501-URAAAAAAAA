<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OwnerOrderController extends Controller
{
    public function index(Request $request, string $cafePublicId): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['all', 'waiting_confirmation', 'processing', 'ready', 'completed', 'cancelled'])], 'order_type' => ['sometimes', Rule::in(['dine_in', 'takeaway'])], 'from' => ['sometimes', 'date'], 'to' => ['sometimes', 'date', 'after_or_equal:from'], 'since' => ['sometimes', 'date'], 'q' => ['sometimes', 'string', 'max:100'], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'between:1,100']]);
        $cafe = DB::table('cafes')->where('public_id', $cafePublicId)->where('owner_id', $request->user()->id)->first();
        if (!$cafe) return $this->error('NOT_FOUND', 'Kafe tidak ditemukan.', 404);
        $query = DB::table('orders')->where('cafe_id', $cafe->id);
        if (!empty($data['status']) && $data['status'] !== 'all') $query->where('status', $data['status']);
        if (isset($data['order_type'])) $query->where('order_type', $data['order_type']);
        if (isset($data['from'])) $query->whereDate('created_at', '>=', $data['from']);
        if (isset($data['to'])) $query->whereDate('created_at', '<=', $data['to']);
        if (isset($data['since'])) $query->where('updated_at', '>', $data['since']);
        if (isset($data['q'])) $query->where(fn ($q) => $q->where('order_code', 'like', '%'.addcslashes($data['q'], '%_\\').'%')->orWhere('customer_name', 'like', '%'.addcslashes($data['q'], '%_\\').'%'));
        $page = $data['page'] ?? 1; $perPage = $data['per_page'] ?? 20; $total = (clone $query)->count();
        $items = $query->orderByDesc('id')->offset(($page - 1) * $perPage)->limit($perPage)->get()->map(fn ($o) => $this->payload($o))->all();
        $counts = DB::table('orders')->where('cafe_id', $cafe->id)->selectRaw("SUM(status = 'waiting_confirmation') AS waiting_confirmation, SUM(status IN ('processing','ready')) AS processing, SUM(status = 'completed') AS completed, SUM(status = 'cancelled') AS cancelled")->first();
        $etag = '"'.hash('sha256', json_encode(['items' => $items, 'counts' => $counts], JSON_THROW_ON_ERROR)).'"';
        if ($request->header('If-None-Match') === $etag) return response()->json(null, 304)->header('ETag', $etag);
        return $this->success(['items' => $items, 'counts' => $counts, 'server_time' => now()->toISOString(), 'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage]])->header('ETag', $etag);
    }

    public function updateStatus(Request $request, string $publicId): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['processing', 'completed', 'cancelled'])], 'reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:255']]);
        $result = DB::transaction(function () use ($request, $publicId, $data): ?object {
            $order = DB::table('orders as o')->join('cafes as c', 'c.id', '=', 'o.cafe_id')->where('o.public_id', $publicId)->where('c.owner_id', $request->user()->id)->lockForUpdate()->first(['o.*']);
            if (!$order) return null;
            $allowed = ['waiting_confirmation' => ['processing', 'cancelled'], 'processing' => ['completed', 'cancelled']];
            if (!in_array($data['status'], $allowed[$order->status] ?? [], true)) return (object) ['conflict' => true];
            if ($data['status'] === 'completed' && ($order->payment_status ?? 'unpaid') !== 'paid') return (object) ['unpaid' => true];
            $changes = ['status' => $data['status'], 'updated_at' => now()];
            if ($data['status'] === 'processing') $changes['accepted_at'] = now();
            if ($data['status'] === 'completed') $changes['completed_at'] = now();
            if ($data['status'] === 'cancelled') { $changes['cancelled_by'] = 'owner'; $changes['cancel_reason'] = $data['reason']; }
            DB::table('orders')->where('id', $order->id)->update($changes);
            if ($data['status'] === 'completed' && $order->user_id) {
                DB::table('visits')->insert([
                    'user_id' => $order->user_id,
                    'cafe_id' => $order->cafe_id,
                    'visited_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            if ($data['status'] === 'cancelled') DB::table('payments')->where('order_id', $order->id)->where('status', 'pending')->update(['status' => 'expired', 'updated_at' => now()]);
            DB::table('order_status_history')->insert(['order_id' => $order->id, 'from_status' => $order->status, 'to_status' => $data['status'], 'changed_by' => $request->user()->id, 'note' => $data['reason'] ?? null, 'created_at' => now()]);
            DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => 'owner', 'action' => 'order.status_change', 'entity_type' => 'order', 'entity_id' => $order->public_id, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode(['from' => $order->status, 'to' => $data['status']], JSON_THROW_ON_ERROR), 'created_at' => now()]);
            return DB::table('orders')->where('id', $order->id)->first();
        });
        if (!$result) return $this->error('NOT_FOUND', 'Pesanan tidak ditemukan.', 404);
        if (isset($result->conflict)) return $this->error('ORDER_STATE_CONFLICT', 'Transisi status pesanan tidak diizinkan.', 409);
        if (isset($result->unpaid)) return $this->error('PAYMENT_REQUIRED', 'Pesanan hanya dapat diselesaikan setelah pembayaran lunas.', 409);
        return $this->success($this->payload($result));
    }

    public function dashboard(Request $request): JsonResponse
    {
        $cafeId = $request->validate(['cafe_id' => ['sometimes', 'uuid']])['cafe_id'] ?? null;
        $cafes = DB::table('cafes')->where('owner_id', $request->user()->id)->when($cafeId, fn ($q) => $q->where('public_id', $cafeId))->get(['id', 'public_id', 'name']);
        if ($cafeId && $cafes->isEmpty()) return $this->error('NOT_FOUND', 'Kafe tidak ditemukan.', 404);
        $ids = $cafes->pluck('id');
        $stats = DB::table('orders')->whereIn('cafe_id', $ids)->selectRaw("COUNT(*) AS total_orders, SUM(status = 'completed') AS completed_orders, SUM(status IN ('pending_payment','waiting_confirmation','processing','ready')) AS active_orders, SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) AS paid_revenue")->first();
        return $this->success(['cafes' => $cafes->map(fn ($c) => ['public_id' => $c->public_id, 'name' => $c->name])->all(), 'orders' => ['total' => (int) $stats->total_orders, 'completed' => (int) $stats->completed_orders, 'active' => (int) $stats->active_orders], 'paid_revenue' => (int) ($stats->paid_revenue ?? 0)]);
    }

    private function payload(object $order): array
    {
        return ['public_id' => $order->public_id, 'order_code' => $order->order_code, 'customer_name' => $order->customer_name, 'order_type' => $order->order_type, 'status' => $order->status, 'payment_status' => $order->payment_status ?? 'unpaid', 'total_amount' => (int) $order->total_amount, 'created_at' => $order->created_at];
    }
}
