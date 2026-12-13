document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('ownerSettingsForm');
    if (!form) return;

    const navItems = document.querySelectorAll('.owner-settings-nav-item');
    const nameInput = document.getElementById('ownerFullName');
    const displayNameEl = document.getElementById('ownerProfileDisplayName');
    const avatarEl = document.getElementById('ownerProfileAvatar');
    const photoInput = document.getElementById('ownerPhotoInput');
    const qrisToggle = document.getElementById('payQrisToggle');
    const qrisMerchantInput = document.getElementById('qrisMerchantName');
    const saveButton = document.getElementById('saveSettingsBtn');
    const cafeId = form.dataset.cafeId;

    const savedModalEl = document.getElementById('ownerSettingsSavedModal');
    const savedModal = savedModalEl && window.bootstrap ? new bootstrap.Modal(savedModalEl) : null;

    function computeInitials(fullName) {
        const parts = String(fullName || '').trim().split(/\s+/).filter(Boolean);
        if (parts.length === 0) return 'OW';
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }

    function captureSnapshot() {
        const snapshot = { avatarHtml: avatarEl?.innerHTML || '', fields: {} };
        form.querySelectorAll('input, select').forEach((el) => {
            if (!el.id || el.type === 'file' || el.type === 'password') return;
            snapshot.fields[el.id] = el.type === 'checkbox' ? el.checked : el.value;
        });
        return snapshot;
    }

    function restoreSnapshot(snapshot) {
        if (!snapshot) return;
        Object.entries(snapshot.fields).forEach(([id, val]) => {
            const el = document.getElementById(id);
            if (!el) return;
            if (el.type === 'checkbox') el.checked = Boolean(val);
            else el.value = val;
        });
        if (avatarEl && snapshot.avatarHtml) {
            avatarEl.innerHTML = snapshot.avatarHtml;
        }
        if (displayNameEl && nameInput) {
            displayNameEl.textContent = nameInput.value.trim() || 'Pemilik Cafe';
        }
        syncQrisState();
    }

    function syncQrisState() {
        if (!qrisToggle || !qrisMerchantInput) return;
        qrisMerchantInput.disabled = !qrisToggle.checked;
    }

    let lastSavedSnapshot = captureSnapshot();

    // 1. Left navigation scroll & active highlight
    navItems.forEach((btn) => {
        btn.addEventListener('click', () => {
            navItems.forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            const targetId = btn.dataset.settingsTarget;
            const target = targetId ? document.getElementById(targetId) : null;
            target?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    // 2. Live profile name & initials preview
    nameInput?.addEventListener('input', () => {
        const val = nameInput.value.trim();
        if (displayNameEl) displayNameEl.textContent = val || 'Pemilik Cafe';
        if (avatarEl && !avatarEl.querySelector('img')) {
            avatarEl.textContent = computeInitials(val);
        }
    });

    // 3. Profile photo preview
    photoInput?.addEventListener('change', (event) => {
        const file = event.target.files?.[0];
        if (!file || !avatarEl) return;
        if (!file.type.startsWith('image/')) {
            alert('Silakan pilih file gambar (JPG atau PNG).');
            photoInput.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
            avatarEl.innerHTML = `<img src="${e.target?.result}" alt="Foto Profil">`;
        };
        reader.readAsDataURL(file);
    });

    // 4. QRIS toggle disables merchant name when unchecked
    qrisToggle?.addEventListener('change', syncQrisState);
    syncQrisState();

    // 5. Cancel button restores last saved state
    document.getElementById('cancelSettingsBtn')?.addEventListener('click', () => {
        restoreSnapshot(lastSavedSnapshot);
        document.getElementById('currentPassword').value = '';
        document.getElementById('newPassword').value = '';
        document.getElementById('confirmPassword').value = '';
    });

    // 6. Save -> validate password fields (if filled) and show Frame 27 modal
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const newPwd = document.getElementById('newPassword')?.value || '';
        const confirmPwd = document.getElementById('confirmPassword')?.value || '';
        if (newPwd || confirmPwd) {
            if (newPwd.length < 8) {
                alert('Kata sandi baru minimal 8 karakter.');
                document.getElementById('newPassword')?.focus();
                return;
            }
            if (newPwd !== confirmPwd) {
                alert('Konfirmasi kata sandi tidak cocok.');
                document.getElementById('confirmPassword')?.focus();
                return;
            }
        }

        if (!cafeId) {
            alert('Kafe belum terdaftar. Daftarkan kafe sebelum menyimpan metode pembayaran.');
            return;
        }

        saveButton.disabled = true;
        try {
            const response = await fetch(`/api/v1/owner/cafes/${cafeId}/payment-methods`, {
                method: 'PUT',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    methods: [
                        { method: 'qris', is_enabled: qrisToggle.checked, qris_mode: qrisToggle.checked ? 'gateway' : null, qris_merchant_name: qrisMerchantInput.value.trim() || null },
                        { method: 'cash', is_enabled: document.getElementById('payCashToggle').checked },
                        { method: 'debit_card', is_enabled: document.getElementById('payDebitToggle').checked },
                    ],
                }),
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                const validationMessage = Object.values(result.errors || {}).flat()[0];
                throw new Error(result.error?.message || validationMessage || result.message || 'Metode pembayaran gagal disimpan.');
            }

            lastSavedSnapshot = captureSnapshot();
            document.getElementById('currentPassword').value = '';
            document.getElementById('newPassword').value = '';
            document.getElementById('confirmPassword').value = '';
            savedModal?.show();
        } catch (error) {
            alert(error.message || 'Metode pembayaran gagal disimpan.');
        } finally {
            saveButton.disabled = false;
        }
    });
});
