<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class DashboardController extends BaseController
{
    public function index()
    {
        return view('admin.dashboard.index');
    }
    public function kelola()
    {
        return view('admin.dashboard.kelola');
    }
    public function kelolabeans()
    {
        return view('admin.dashboard.kelolabeans');
    }

    public function review()
    {
        return view('admin.dashboard.review');
    }
    public function laporan()
    {
        return view('admin.dashboard.laporan');
    }

    public function ownerBaru()
    {
        return view('admin.dashboard.owner-baru');
    }

    public function storeOwner(Request $request)
    {
        if ($request->filled('email') && DB::table('users')->where('email', trim((string) $request->input('email')))->exists()) {
            $message = 'Email ini sudah terdaftar. Gunakan email lain untuk akun owner.';
            if ($request->expectsJson()) return response()->json(['success' => false, 'type' => 'warning', 'message' => $message], 409);
            return back()->withInput($request->except('password', 'password_confirmation'))->with('owner_warning', $message);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama owner wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        DB::transaction(function () use ($data): void {
            $base = Str::of(strstr($data['email'], '@', true) ?: $data['name'])->lower()->replaceMatches('/[^a-z0-9_]+/', '_')->trim('_')->limit(40, '');
            $username = (string) $base;
            if (DB::table('users')->where('username', $username)->exists()) $username = substr($username, 0, 30) . '_' . Str::lower(Str::random(8));
            $columns = [
                'public_id' => (string) Str::uuid(), 'name' => $data['name'], 'email' => $data['email'],
                'username' => $username, 'phone' => $data['phone'] ?: null, 'password' => Hash::make($data['password']),
                'role' => 'owner', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ];
            if (DB::getSchemaBuilder()->hasColumn('users', 'must_change_password')) $columns['must_change_password'] = true;
            $userId = DB::table('users')->insertGetId($columns);
            DB::table('user_preferences')->insertOrIgnore(['user_id' => $userId]);
        });

        if ($request->expectsJson()) return response()->json(['success' => true, 'message' => 'Akun owner kafe berhasil dibuat.']);
        return redirect()->route('admin.owner-baru')->with('owner_created', 'Akun owner kafe berhasil dibuat.');
    }

    public function pengaturan()
    {
        return view('admin.dashboard.pengaturan');
    }
}
