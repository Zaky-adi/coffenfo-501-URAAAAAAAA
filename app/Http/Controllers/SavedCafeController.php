<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SavedCafeController extends Controller
{
    public function store(Request $request, string $cafePublicId): JsonResponse
    {
        $cafe = DB::table('cafes')->where('public_id', $cafePublicId)->where('status', 'active')->whereNull('deleted_at')->first(['id']);
        if (!$cafe) return $this->error('NOT_FOUND', 'Kafe tidak ditemukan.', 404);

        DB::table('user_saved_cafes')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'cafe_id' => $cafe->id,
            'created_at' => now(),
        ]);

        return $this->success(['cafe_id' => $cafePublicId, 'is_saved' => true]);
    }

    public function destroy(Request $request, string $cafePublicId): JsonResponse
    {
        DB::table('user_saved_cafes')
            ->where('user_id', $request->user()->id)
            ->whereIn('cafe_id', DB::table('cafes')->select('id')->where('public_id', $cafePublicId))
            ->delete();

        return $this->success(['cafe_id' => $cafePublicId, 'is_saved' => false]);
    }

    private function success(array $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data, 'request_id' => (string) Str::uuid()]);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => ['code' => $code, 'message' => $message, 'details' => []],
            'request_id' => (string) Str::uuid(),
        ], $status);
    }
}
