<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BeanController extends Controller
{
    public function master(string $type): JsonResponse
    {
        $tables = ['bean-processes' => 'bean_processes', 'flavor-notes' => 'flavor_notes', 'price-tiers' => 'price_tiers', 'cafe-tags' => 'cafe_tags'];
        abort_unless(isset($tables[$type]), 404);
        $table = $tables[$type]; $query = DB::table($table);
        if (in_array($table, ['bean_processes', 'flavor_notes', 'cafe_tags'], true)) $query->where('is_active', true)->orderBy('sort_order');
        $rows = $table === 'cafe_tags' ? $query->orderBy('type')->get() : $query->get();
        return $this->success($rows);
    }

    public function catalog(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => ['sometimes', 'string', 'max:100'], 'bean_type_id' => ['sometimes', 'integer', 'exists:bean_types,id'], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'between:1,50']]);
        $query = DB::table('beans as b')->join('bean_types as bt', 'bt.id', '=', 'b.bean_type_id')->leftJoin('coffee_species as s', 's.id', '=', 'b.species_id')->leftJoin('bean_processes as p', 'p.id', '=', 'b.process_id')->leftJoin('roast_levels as r', 'r.id', '=', 'b.roast_level_id')->where('b.status', 'active');
        if (isset($data['q'])) $query->where(fn ($q) => $q->where('b.name', 'like', '%'.addcslashes($data['q'], '%_\\').'%')->orWhere('b.origin', 'like', '%'.addcslashes($data['q'], '%_\\').'%'));
        if (isset($data['bean_type_id'])) $query->where('b.bean_type_id', $data['bean_type_id']);
        $total = (clone $query)->count(); $page = $data['page'] ?? 1; $perPage = $data['per_page'] ?? 20;
        $items = $query->orderBy('b.name')->offset(($page - 1) * $perPage)->limit($perPage)->get(['b.public_id', 'b.name', 'b.origin', 'bt.name as bean_type', 's.name as species', 'p.name as process', 'r.name as roast_level', 'b.status']);
        return $this->success(['items' => $items, 'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage]]);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['active', 'pending', 'inactive'])], 'q' => ['sometimes', 'string', 'max:100'], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'between:1,100']]);
        $query = DB::table('beans as b')->leftJoin('cafes as c', 'c.id', '=', 'b.created_by_cafe_id')->when(isset($data['status']), fn ($q) => $q->where('b.status', $data['status']))->when(isset($data['q']), fn ($q) => $q->where('b.name', 'like', '%'.addcslashes($data['q'], '%_\\').'%'));
        $total = (clone $query)->count(); $page = $data['page'] ?? 1; $perPage = $data['per_page'] ?? 20;
        $items = $query->orderByDesc('b.id')->offset(($page - 1) * $perPage)->limit($perPage)->get(['b.public_id', 'b.name', 'b.origin', 'b.bean_type_id', 'b.species_id', 'b.process_id', 'b.roast_level_id', 'b.status', 'c.name as proposed_by_cafe']);
        return $this->success(['items' => $items, 'meta' => ['total' => $total, 'page' => $page, 'per_page' => $perPage]]);
    }

    public function adminCreate(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'origin' => ['nullable', 'string', 'max:120'], 'bean_type_id' => ['required', 'integer', 'exists:bean_types,id'], 'species_id' => ['nullable', 'integer', 'exists:coffee_species,id'], 'process_id' => ['nullable', 'integer', 'exists:bean_processes,id'], 'roast_level_id' => ['required', 'integer', 'exists:roast_levels,id'], 'flavor_note_ids' => ['sometimes', 'array', 'max:10'], 'flavor_note_ids.*' => ['integer', 'distinct', 'exists:flavor_notes,id']]);
        $id = DB::transaction(function () use ($request, $data): int {
            $id = DB::table('beans')->insertGetId(['public_id' => (string) Str::uuid(), 'name' => $data['name'], 'origin' => $data['origin'] ?? null, 'bean_type_id' => $data['bean_type_id'], 'species_id' => $data['species_id'] ?? null, 'process_id' => $data['process_id'] ?? null, 'roast_level_id' => $data['roast_level_id'], 'status' => 'active', 'created_by_user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($data['flavor_note_ids'] ?? [] as $noteId) DB::table('bean_flavor_notes')->insert(['bean_id' => $id, 'flavor_note_id' => $noteId]);
            $this->audit($request, 'bean.create', (string) $id, ['name' => $data['name']]);
            return $id;
        });
        $bean = DB::table('beans')->where('id', $id)->first(['public_id', 'name', 'origin', 'bean_type_id', 'species_id', 'process_id', 'roast_level_id', 'status']);
        return response()->json(['success' => true, 'data' => $bean, 'request_id' => (string) Str::uuid()], 201);
    }

    public function adminUpdate(Request $request, string $publicId): JsonResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(['active', 'pending', 'inactive'])], 'name' => ['sometimes', 'string', 'max:120'], 'origin' => ['sometimes', 'nullable', 'string', 'max:120']]);
        $bean = DB::table('beans')->where('public_id', $publicId)->first();
        if (!$bean) return $this->error('NOT_FOUND', 'Bean tidak ditemukan.', 404);
        DB::table('beans')->where('id', $bean->id)->update($data + ['updated_at' => now()]);
        if (isset($data['status'])) {
            $cafeIds = DB::table('cafe_beans')->where('bean_id', $bean->id)->pluck('cafe_id');
            foreach ($cafeIds as $cafeId) DB::statement('CALL sp_refresh_cafe_bean_cache(?)', [$cafeId]);
        }
        $this->audit($request, 'bean.update', (string) $bean->id, $data);
        return $this->success(DB::table('beans')->where('id', $bean->id)->first(['public_id', 'name', 'origin', 'bean_type_id', 'species_id', 'process_id', 'roast_level_id', 'status']));
    }

    public function cafeInventory(Request $request, string $cafePublicId): JsonResponse
    {
        $cafe = DB::table('cafes')->where('public_id', $cafePublicId)->where('owner_id', $request->user()->id)->first();
        if (!$cafe) return $this->error('NOT_FOUND', 'Kafe tidak ditemukan.', 404);
        $items = DB::table('cafe_beans as cb')->join('beans as b', 'b.id', '=', 'cb.bean_id')->where('cb.cafe_id', $cafe->id)->get(['b.public_id', 'b.name', 'b.origin', 'b.status', 'cb.stock_status', 'cb.sort_order']);
        return $this->success($items);
    }

    public function updateCafeInventory(Request $request, string $cafePublicId): JsonResponse
    {
        $data = $request->validate(['beans' => ['present', 'array', 'max:100'], 'beans.*.public_id' => ['required', 'uuid', 'distinct', 'exists:beans,public_id'], 'beans.*.stock_status' => ['required', Rule::in(['available', 'low', 'out'])], 'beans.*.sort_order' => ['sometimes', 'integer', 'between:0,65535']]);
        $cafe = DB::table('cafes')->where('public_id', $cafePublicId)->where('owner_id', $request->user()->id)->first();
        if (!$cafe) return $this->error('NOT_FOUND', 'Kafe tidak ditemukan.', 404);
        $beanIds = DB::table('beans')->whereIn('public_id', array_column($data['beans'], 'public_id'))->where(fn ($q) => $q->where('status', 'active')->orWhere('created_by_cafe_id', $cafe->id))->pluck('id', 'public_id');
        if ($beanIds->count() !== count($data['beans'])) return $this->error('BEAN_NOT_AVAILABLE', 'Bean belum aktif atau bukan usulan kafe ini.', 422);
        DB::transaction(function () use ($request, $data, $cafe, $beanIds): void {
            $keep = [];
            foreach ($data['beans'] as $item) {
                $id = (int) $beanIds[$item['public_id']]; $keep[] = $id;
                DB::table('cafe_beans')->updateOrInsert(['cafe_id' => $cafe->id, 'bean_id' => $id], ['stock_status' => $item['stock_status'], 'sort_order' => $item['sort_order'] ?? 0, 'updated_at' => now()]);
            }
            DB::table('cafe_beans')->where('cafe_id', $cafe->id)->whereNotIn('bean_id', $keep ?: [0])->delete();
            DB::statement('CALL sp_refresh_cafe_bean_cache(?)', [$cafe->id]);
            $this->audit($request, 'cafe.beans.update', (string) $cafe->id, ['count' => count($keep)]);
        });
        return $this->cafeInventory($request, $cafePublicId);
    }

    public function ownerCreate(Request $request, string $cafePublicId): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'origin' => ['required', 'string', 'min:2', 'max:120'],
            'bean_type_id' => ['required', 'integer', 'exists:bean_types,id'],
            'process_id' => ['required', 'integer', 'exists:bean_processes,id'],
            'roast_level_id' => ['required', 'integer', 'exists:roast_levels,id'],
            'flavor_note_ids' => ['sometimes', 'array', 'max:10'],
            'flavor_note_ids.*' => ['integer', 'distinct', 'exists:flavor_notes,id'],
        ]);
        $cafe = DB::table('cafes')->where('public_id', $cafePublicId)->where('owner_id', $request->user()->id)->whereNull('deleted_at')->first();
        if (!$cafe) return $this->error('NOT_FOUND', 'Kafe tidak ditemukan.', 404);
        if (DB::table('beans')->where('name', $data['name'])->where('origin', $data['origin'])->exists()) return $this->error('BEAN_ALREADY_EXISTS', 'Beans dengan nama dan asal tersebut sudah terdaftar.', 409);

        $publicId = (string) Str::uuid();
        DB::transaction(function () use ($request, $data, $cafe, $publicId): void {
            $beanId = DB::table('beans')->insertGetId([
                'public_id' => $publicId, 'name' => $data['name'], 'origin' => $data['origin'],
                'bean_type_id' => $data['bean_type_id'], 'process_id' => $data['process_id'],
                'roast_level_id' => $data['roast_level_id'], 'status' => 'active',
                'created_by_cafe_id' => $cafe->id, 'created_by_user_id' => $request->user()->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($data['flavor_note_ids'] ?? [] as $flavorId) DB::table('bean_flavor_notes')->insert(['bean_id' => $beanId, 'flavor_note_id' => $flavorId]);
            DB::table('cafe_beans')->insert(['cafe_id' => $cafe->id, 'bean_id' => $beanId, 'stock_status' => 'available', 'sort_order' => 0, 'created_at' => now(), 'updated_at' => now()]);
            DB::statement('CALL sp_refresh_cafe_bean_cache(?)', [$cafe->id]);
            $this->audit($request, 'bean.owner_propose', (string) $beanId, ['name' => $data['name'], 'cafe_public_id' => $cafe->public_id]);
        });

        return response()->json(['success' => true, 'data' => ['public_id' => $publicId, 'cafe_public_id' => $cafePublicId, 'status' => 'active', 'message' => 'Beans berhasil ditambahkan dan langsung aktif.'], 'request_id' => (string) Str::uuid()], 201);
    }

    public function createOwnerMasterOption(Request $request, string $type): JsonResponse
    {
        $tables = ['processes' => 'bean_processes', 'roast-levels' => 'roast_levels', 'flavor-notes' => 'flavor_notes'];
        if (!isset($tables[$type])) return $this->error('NOT_FOUND', 'Jenis pilihan tidak ditemukan.', 404);
        $table = $tables[$type];
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:60', Rule::unique($table, 'name')]]);
        $slug = Str::slug($data['name']);
        if ($slug === '' || DB::table($table)->where('slug', $slug)->exists()) return $this->error('OPTION_ALREADY_EXISTS', 'Pilihan dengan nama tersebut sudah ada.', 409);
        $sortOrder = (int) DB::table($table)->max('sort_order') + 1;
        $row = ['name' => $data['name'], 'slug' => $slug, 'sort_order' => $sortOrder, 'is_active' => true];
        if (Schema::hasColumn($table, 'created_at')) $row['created_at'] = now();
        if (Schema::hasColumn($table, 'updated_at')) $row['updated_at'] = now();
        $id = DB::table($table)->insertGetId($row);
        $this->audit($request, 'bean.master_option.create', (string) $id, ['type' => $type, 'name' => $data['name']]);
        return response()->json(['success' => true, 'data' => ['id' => $id, 'name' => $data['name'], 'type' => $type], 'request_id' => (string) Str::uuid()], 201);
    }

    private function audit(Request $request, string $action, string $id, array $metadata): void
    {
        DB::table('audit_logs')->insert(['actor_user_id' => $request->user()->id, 'actor_role' => $request->user()->role, 'action' => $action, 'entity_type' => 'bean', 'entity_id' => $id, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 255), 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now()]);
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
