<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VisitController extends Controller
{
    public function visitQr(Request $request, string $cafePublicId): JsonResponse
    {
        $cafe = $this->ownedCafe($request, $cafePublicId);
        if (!$cafe) return $this->error('NOT_FOUND', 'Kafe tidak ditemukan.', 404);
        $qr = DB::table('cafe_visit_qrs')->where('cafe_id', $cafe->id)->first();
        return response()->json(['success' => true, 'data' => [
            'is_active' => (bool) ($qr->is_active ?? false),
            'visit_url' => $qr ? url('/visit/'.$qr->qr_token) : null,
        ], 'request_id' => (string) \Illuminate\Support\Str::uuid()]);
    }

    public function createVisitQr(Request $request, string $cafePublicId): JsonResponse
    {
        $data = $request->validate(['rotate' => ['sometimes', 'boolean']]);
        $cafe = $this->ownedCafe($request, $cafePublicId);
        if (!$cafe) return $this->error('NOT_FOUND', 'Kafe tidak ditemukan.', 404);

        $qr = DB::transaction(function () use ($cafe, $data) {
            DB::table('cafes')->where('id', $cafe->id)->lockForUpdate()->first();
            $existing = DB::table('cafe_visit_qrs')->where('cafe_id', $cafe->id)->first();
            if ($existing && empty($data['rotate'])) return $existing;
            do { $token = bin2hex(random_bytes(16)); }
            while (DB::table('cafe_visit_qrs')->where('qr_token', $token)->exists());
            DB::table('cafe_visit_qrs')->updateOrInsert(
                ['cafe_id' => $cafe->id],
                ['qr_token' => $token, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            );
            return DB::table('cafe_visit_qrs')->where('cafe_id', $cafe->id)->first();
        });

        return response()->json(['success' => true, 'data' => [
            'is_active' => (bool) $qr->is_active,
            'visit_url' => url('/visit/'.$qr->qr_token),
        ], 'request_id' => (string) \Illuminate\Support\Str::uuid()], 201);
    }

    public function showCheckIn(Request $request, string $token): View|RedirectResponse
    {
        $cafe = $this->cafeForToken($token);
        abort_unless($cafe, 404);
        if (!$request->user()) return redirect()->route('login', ['visit' => $token]);
        abort_unless($request->user()->role === 'user', 403);
        return view('visit-checkin', compact('cafe', 'token'));
    }

    public function checkIn(Request $request, string $token): RedirectResponse
    {
        $cafe = $this->cafeForToken($token);
        abort_unless($cafe, 404);
        abort_unless($request->user()?->role === 'user', 403);

        DB::table('visits')->insert([
            'user_id' => $request->user()->id,
            'cafe_id' => $cafe->id,
            'visited_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('cafe.detail', $cafe->slug)->with('visit_checkin_success', 'Kunjungan ke '.$cafe->name.' berhasil dicatat. Sekarang kamu dapat menulis review.');
    }

    private function cafeForToken(string $token): ?object
    {
        return DB::table('cafe_visit_qrs as q')
            ->join('cafes as c', 'c.id', '=', 'q.cafe_id')
            ->where('q.qr_token', $token)->where('q.is_active', true)
            ->where('c.status', 'active')->where('c.is_visible', true)->whereNull('c.deleted_at')
            ->first(['c.id', 'c.public_id', 'c.slug', 'c.name']);
    }

    private function ownedCafe(Request $request, string $publicId): ?object
    {
        return DB::table('cafes')->where('public_id', $publicId)->where('owner_id', $request->user()->id)->whereNull('deleted_at')->first();
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'error' => ['code' => $code, 'message' => $message], 'request_id' => (string) \Illuminate\Support\Str::uuid()], $status);
    }
}
