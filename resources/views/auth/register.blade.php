@extends('layouts.auth')

@section('title', 'Daftar')

@section('content')
    <h2>Cerita kopimu dimulai di sini.</h2>
    <p class="sub">Buat akun dan temukan cafe yang sesuai seleramu.</p>

    @if ($errors->any())
        <div class="system-message error" role="alert">{{ $errors->first() }}</div>
    @endif
    <div class="system-message" id="register-message" role="status" aria-live="polite" hidden></div>

    <form method="post" action="{{ route('register') }}" class="compact" id="register-form">
        @csrf

        <div class="field">
            <label for="name">Nama Lengkap</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" placeholder="Nama lengkapmu" autocomplete="name" required>
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" inputmode="email" required>
        </div>
        <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" value="{{ old('username') }}" placeholder="Username kamu" autocomplete="username" minlength="3" maxlength="40"></div>

        <div class="field">
            <label for="password">Kata Sandi</label>
            <input type="password" id="password" name="password" placeholder="Buat kata sandi" autocomplete="new-password" minlength="8" required>
            <button type="button" class="eye eye-top" data-target="password" aria-label="Tampilkan kata sandi">
                <svg class="icon on"><use href="#i-eye-off"/></svg>
                <svg class="icon off"><use href="#i-eye"/></svg>
            </button>
            <small class="hint">Gunakan minimal 8 karakter.</small>
        </div>

        <div class="field">
            <label for="bean">Preferensi Beans Favorit</label>
            <select id="bean" name="bean" disabled>
                <option value="">Memuat pilihan...</option>
            </select>
            <small class="hint">Pilihan: Single Origin, Blend, Semuanya.</small>
        </div>

        <div class="field">
            <label for="roast">Roasting Profile Favorit</label>
            <select id="roast" name="roast" disabled>
                <option value="">Memuat pilihan...</option>
            </select>
            <small class="hint">Pilihan: Light, Medium, Dark.</small>
        </div>

        <button class="btn" type="submit">Buat Akun Baru <svg class="icon"><use href="#i-arrow"/></svg></button>
        <p class="note">Dengan mendaftar, kamu menyetujui <a href="#">Syarat &amp; Ketentuan</a> dan <a href="#">Kebijakan Privasi</a> Coffenfo.</p>
    </form>
    <script>
        (() => {
            const form = document.getElementById('register-form');
            const button = form.querySelector('button[type="submit"]');
            const message = document.getElementById('register-message');
            const loadMaster = async (path, select, preferred) => {
                let response;
                try { response = await fetch(`/api/v1/master/${path}`, { headers: { Accept: 'application/json' } }); }
                catch (_) { throw new Error('Tidak dapat terhubung ke server untuk memuat pilihan. Periksa koneksi lalu muat ulang halaman.'); }
                const result = await response.json();
                if (!response.ok || !result.success || !Array.isArray(result.data)) throw new Error(`${path === 'beans' ? 'Pilihan preferensi beans' : 'Pilihan profil roasting'} gagal dimuat. Muat ulang halaman sebelum mendaftar.`);
                select.replaceChildren(new Option('Pilih', ''));
                result.data.forEach(item => select.add(new Option(item.name, item.id, false, item.name.toLowerCase() === preferred.toLowerCase())));
                select.disabled = false;
            };
            const masterDataReady = Promise.all([
                loadMaster('beans', form.bean, 'Single Origin'),
                loadMaster('roast-levels', form.roast, 'Medium')
            ]).then(() => { button.disabled = false; return true; }).catch(error => {
                message.className = 'system-message error';
                message.textContent = `${error.message} Muat ulang halaman sebelum mendaftar.`;
                message.hidden = false;
                return false;
            });
            button.disabled = true;
            form.addEventListener('submit', async event => {
                event.preventDefault();
                button.disabled = true;
                message.hidden = true;
                try {
                    if (!await masterDataReady) return;
                    const response = await fetch('/api/v1/auth/register', {
                        method: 'POST', credentials: 'same-origin',
                        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value },
                        body: JSON.stringify({ full_name: form.elements.namedItem('name').value, email: form.elements.namedItem('email').value, username: form.elements.namedItem('username').value || null, password: form.elements.namedItem('password').value, bean_type_id: form.elements.namedItem('bean').value || null, roast_level_id: form.elements.namedItem('roast').value || null })
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        const details = result.error?.details || [];
                        const detailText = details.map(item => item.message).filter(Boolean).join(' ');
                        throw new Error(detailText || result.error?.message || 'Pendaftaran gagal. Periksa kembali data kamu.');
                    }
                    message.className = 'system-message success';
                    message.setAttribute('role', 'status');
                    message.textContent = 'Permintaan sudah diproses. Periksa email untuk petunjuk berikutnya. Jika email menyebut akun sudah terdaftar, gunakan Masuk atau Lupa Kata Sandi; sistem tidak membuat akun duplikat.';
                    message.hidden = false;
                    form.reset();
                } catch (errorValue) {
                    message.className = 'system-message error';
                    message.setAttribute('role', 'alert');
                    message.textContent = errorValue instanceof TypeError ? 'Tidak dapat terhubung ke server. Periksa koneksi internet lalu coba lagi.' : (errorValue.message || 'Pendaftaran gagal. Periksa kembali data kamu.');
                    message.hidden = false;
                    button.disabled = false;
                }
            });
        })();
    </script>
@endsection
