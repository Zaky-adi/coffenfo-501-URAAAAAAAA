@extends('layouts.admin')

@section('title', 'Tambah Owner Kafe')

@section('content')
<style>
.owner-register-form{font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:#3b2620}
.owner-register-form .field{position:relative;margin-bottom:12px}
.owner-register-form label{display:block;margin:0 0 6px;font-size:12px;font-weight:700}
.owner-register-form input{width:100%;height:46px;border:1px solid #e8e0d0;border-radius:10px;padding:0 16px;background:#fff;font:13px 'Plus Jakarta Sans',system-ui,sans-serif;color:#3b2620}
.owner-register-form input::placeholder{color:#a79d90}
.owner-register-form input:focus{outline:2px solid #3b2620;outline-offset:1px}
.owner-register-form .hint{display:block;margin-top:5px;color:#7d7266;font-size:10px}
.owner-register-form .eye{position:absolute;right:12px;top:25px;height:46px;width:28px;display:flex;align-items:center;justify-content:center;border:0;background:none;color:#7d7266;font-size:17px;line-height:1;cursor:pointer}
.owner-register-form .submit{width:100%;height:46px;display:flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:10px;background:#3b2620;color:#fff;font:600 13px 'Plus Jakarta Sans',system-ui,sans-serif;cursor:pointer}
.owner-register-form .submit:hover{background:#523830}
.owner-register-form .note{text-align:center;margin:14px 0 0;color:#7d7266;font-size:10.5px}
</style>
<div class="admin-shell" style="background:#f4efe8;min-height:100vh">
    @include('admin.partials.sidebar')
    <main class="admin-main">
        <header class="admin-header">
            <div class="d-flex align-items-center gap-3">
                <button class="btn sidebar-toggle d-lg-none" id="sidebarToggle" aria-label="Buka navigasi" type="button"><i class="bi bi-list fs-4"></i></button>
                <div><h3 class="fw-bold mb-1">Tambah Owner Kafe</h3><p class="text-muted small mb-0">Buat akun pemilik kafe untuk mengakses dashboard owner Coffenfo.</p></div>
            </div>
            <div class="admin-profile"><div class="admin-avatar">AD</div><div class="d-none d-sm-block"><div class="small fw-semibold">Admin Coffenfo</div><small class="text-muted">Administrator</small></div></div>
        </header>

        <div class="dashboard-content container-fluid">
            @if (session('owner_created'))<div class="alert alert-success" role="status">{{ session('owner_created') }}</div>@endif
            @if (session('owner_warning'))<div class="alert alert-warning" role="status"><i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>{{ session('owner_warning') }}</div>@endif
            @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

            <section class="card border-0 shadow-sm mx-auto position-relative overflow-hidden" style="max-width:760px;border-radius:16px;background:#fffdf8">
                <img src="{{ asset('images/elements/coffee-bean.svg') }}" alt="" aria-hidden="true" style="position:absolute;width:110px;height:auto;right:8px;top:8px;pointer-events:none;z-index:1">
                <img src="{{ asset('images/elements/coffee-bean-small.svg') }}" alt="" aria-hidden="true" style="position:absolute;width:55px;height:auto;left:10px;bottom:14px;pointer-events:none;z-index:1">
                <img src="{{ asset('images/elements/coffee-bean-wide.svg') }}" alt="" aria-hidden="true" style="position:absolute;width:86px;height:auto;right:28px;bottom:8px;pointer-events:none;z-index:1">
                <div class="card-body p-4 p-md-5 position-relative" style="z-index:2">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="d-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width:46px;height:46px;background:#f4eadc;color:#704c32"><i class="bi bi-person-badge d-block" style="width:27px;height:27px;font-size:27px;line-height:27px;text-align:center"></i></span>
                        <div><h4 class="h5 fw-bold mb-1">Informasi akun owner</h4><p class="text-muted small mb-0">Owner dapat menggunakan akun ini untuk mengelola kafenya.</p></div>
                    </div>
                    <form method="POST" action="{{ route('admin.owner-baru.store') }}" class="owner-register-form">
                        @csrf
                        <div class="field"><label for="owner-name">Nama Lengkap</label><input id="owner-name" name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="255" placeholder="Nama pemilik kafe"></div>
                        <div class="row g-3">
                            <div class="col-md-6"><div class="field"><label for="owner-email">Email</label><input id="owner-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255" placeholder="nama@email.com"></div></div>
                            <div class="col-md-6"><div class="field"><label for="owner-phone">Nomor Telepon <span class="hint d-inline">(opsional)</span></label><input id="owner-phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="20" placeholder="08xxxxxxxxxx"></div></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6"><div class="field"><label for="owner-password">Kata Sandi Awal</label><input id="owner-password" name="password" type="password" autocomplete="new-password" required minlength="8" placeholder="Minimal 8 karakter"><button type="button" class="eye" data-password-target="owner-password" aria-label="Tampilkan kata sandi"><i class="bi bi-eye-slash" aria-hidden="true"></i></button><small class="hint">Gunakan minimal 8 karakter.</small></div></div>
                            <div class="col-md-6"><div class="field"><label for="owner-password-confirmation">Konfirmasi Kata Sandi</label><input id="owner-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" placeholder="Ulangi kata sandi"><button type="button" class="eye" data-password-target="owner-password-confirmation" aria-label="Tampilkan kata sandi"><i class="bi bi-eye-slash" aria-hidden="true"></i></button></div></div>
                        </div>
                        <button type="submit" class="submit mt-3">Buat Akun Owner <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                        <p class="note">Akun dibuat dengan peran owner dan dapat digunakan untuk masuk ke dashboard pemilik kafe.</p>
                    </form>
                </div>
            </section>
        </div>
    </main>
</div>
<script>
document.querySelectorAll('[data-password-target]').forEach(button => button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.passwordTarget);
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    button.innerHTML = `<i class="bi bi-eye${visible ? '' : '-slash'}" aria-hidden="true"></i>`;
    button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
}));
</script>
@endsection
