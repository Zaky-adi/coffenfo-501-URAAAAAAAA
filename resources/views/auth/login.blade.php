@extends('layouts.auth')

@section('title', 'Masuk')
@section('copy', '© 2026 Coffenfo. RPL 501')

@section('content')
    <h2>Senang kamu kembali.</h2>
    <p class="sub">Masuk untuk menemukan cafe dan berbagi review.</p>

    @if ($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif
    @if (request()->boolean('registered'))
        <div class="error">Pendaftaran diterima. Periksa email untuk tautan verifikasi sebelum masuk.</div>
    @endif

    <form method="post" action="{{ route('login') }}" id="login-form">
        @csrf
        <div class="field">
            <label for="login">Email / Username</label>
            <input type="text" id="login" name="login" value="{{ old('login') }}" placeholder="Email atau username kamu" autocomplete="username" required>
        </div>

        <div class="field">
            <label for="password">Kata Sandi</label>
            <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
            <button type="button" class="eye" data-target="password" aria-label="Tampilkan kata sandi">
                <svg class="icon on"><use href="#i-eye-off"/></svg>
                <svg class="icon off"><use href="#i-eye"/></svg>
            </button>
        </div>

        <a href="#" class="forgot">Lupa Password?</a>
        <button class="btn" type="submit">Masuk Ke Coffenfo <svg class="icon"><use href="#i-arrow"/></svg></button>
        <p class="note">Secangkir kopi, banyak cerita. Yuk, masuk jaringmu.</p>
    </form>
    <p class="note">Punya cafe tapi belum jadi mitra? <a href="{{ url('/') }}#mitra">Ajukan kemitraan</a></p>

    <script>
        document.getElementById('login-form').addEventListener('submit', async event => {
            event.preventDefault();
            const form = event.currentTarget;
            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;
            try {
                const response = await fetch('/api/v1/auth/login', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value, 'X-Client-Platform': 'web' },
                    body: JSON.stringify({ identifier: form.elements.namedItem('login').value, password: form.elements.namedItem('password').value })
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error('Email atau password salah.');
                const destinations = { admin: '/admin/dashboard', owner: '/owner/dashboard', user: '/explore' };
                const destination = destinations[result.data.user.role];
                if (!destination) throw new Error('Peran akun tidak dikenali. Silakan hubungi administrator.');
                const visitToken = new URLSearchParams(location.search).get('visit');
                location.assign(visitToken && /^[a-f0-9]{32}$/.test(visitToken) ? `/visit/${visitToken}` : destination);
            } catch (failure) {
                let error = form.querySelector('.login-error');
                if (!error) {
                    error = document.createElement('div');
                    error.className = 'error login-error';
                    form.prepend(error);
                }
                error.textContent = failure.message || 'Tidak dapat menghubungi server.';
                button.disabled = false;
            }
        });
    </script>
@endsection
