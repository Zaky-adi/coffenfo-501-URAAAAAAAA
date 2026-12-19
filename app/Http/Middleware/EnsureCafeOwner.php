<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EnsureCafeOwner
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->role !== 'owner') {
            if (!$request->expectsJson()) return redirect()->route('login')->withErrors(['login' => 'Akses ditolak.']);
            return response()->json(['success' => false, 'error' => ['code' => 'FORBIDDEN', 'message' => 'Akses ditolak.', 'details' => []], 'request_id' => (string) Str::uuid()], 403);
        }
        $isCreateCafeForm = $request->routeIs('owner.kelola') && $request->query('mode') === 'create';
        if (!$request->is('api/*') && !$request->routeIs('owner.daftarkan-kafe') && !$isCreateCafeForm
            && !\Illuminate\Support\Facades\DB::table('cafes')->where('owner_id', $request->user()->id)->whereNull('deleted_at')->exists()) {
            return redirect()->route('owner.daftarkan-kafe');
        }
        return $next($request);
    }
}
