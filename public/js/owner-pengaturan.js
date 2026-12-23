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
    const emailInput = document.getElementById('ownerEmail');
    const phoneInput = document.getElementById('ownerWhatsapp');
    const emailPasswordWrap = document.getElementById('ownerEmailPasswordWrap');
    const emailPasswordInput = document.getElementById('ownerEmailCurrentPassword');
    const prepTimeSelect = document.getElementById('orderPrepTime');
    const maxActiveSelect = document.getElementById('orderMaxActive');
    const autoAcceptToggle = document.getElementById('orderAutoAccept');
    const tempClosedToggle = document.getElementById('orderTempClosed');
    const notificationToggles = {
        new_order: document.getElementById('notifNewOrder'),
        new_review: document.getElementById('notifNewReview'),
        daily_summary: document.getElementById('notifDailySummary'),
    };
    const securityAlertToggle = document.getElementById('securityNewDeviceAlert');
    const saveButton = document.getElementById('saveSettingsBtn');
    const cafeId = form.dataset.cafeId;
    let savedEmail = emailInput?.value || '';
    let selectedPhoto = null;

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

    fetch('/api/v1/me/notification-preferences', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    }).then(async (response) => {
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.error?.message || 'Preferensi notifikasi gagal dimuat.');
        for (const preference of result.data || []) {
            const toggle = notificationToggles[preference.category];
            if (toggle) toggle.checked = Boolean(preference.push_enabled && preference.inapp_enabled);
        }
        lastSavedSnapshot = captureSnapshot();
    }).catch((error) => alert(error.message));

    fetch('/api/v1/me/security-settings', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(async (response) => {
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.error?.message || 'Pengaturan keamanan gagal dimuat.');
            securityAlertToggle.checked = Boolean(result.data.new_device_alert);
            lastSavedSnapshot = captureSnapshot();
        }).catch((error) => alert(error.message));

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
        if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 5 * 1024 * 1024) {
            alert('Pilih foto JPG atau PNG maksimal 5 MB.');
            photoInput.value = '';
            return;
        }
        selectedPhoto = file;
        const reader = new FileReader();
        reader.onload = (e) => {
            avatarEl.innerHTML = `<img src="${e.target?.result}" alt="Foto Profil">`;
        };
        reader.readAsDataURL(file);
    });

    emailInput?.addEventListener('input', () => {
        const changed = emailInput.value.trim() !== savedEmail;
        emailPasswordWrap?.classList.toggle('d-none', !changed);
        if (emailPasswordInput) emailPasswordInput.required = changed;
    });

    // 4. QRIS toggle disables merchant name when unchecked
    qrisToggle?.addEventListener('change', syncQrisState);
    syncQrisState();

    if (cafeId) {
        fetch(`/api/v1/owner/cafes/${cafeId}/payment-methods`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        }).then(async (response) => {
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.error?.message || 'Pengaturan pembayaran gagal dimuat.');
            const methods = Array.isArray(result.data) ? result.data : result.data?.methods || [];
            const byMethod = Object.fromEntries(methods.map((item) => [item.method, item]));
            qrisToggle.checked = Boolean(byMethod.qris?.is_enabled);
            document.getElementById('payCashToggle').checked = Boolean(byMethod.cash?.is_enabled);
            document.getElementById('payDebitToggle').checked = Boolean(byMethod.debit_card?.is_enabled);
            qrisMerchantInput.value = byMethod.qris?.qris_merchant_name || '';
            syncQrisState();
            lastSavedSnapshot = captureSnapshot();
        }).catch((error) => alert(error.message));

        fetch(`/api/v1/owner/cafes/${cafeId}/order-settings`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        }).then(async (response) => {
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.error?.message || 'Pengaturan pesanan gagal dimuat.');
            const settings = result.data;
            const prepRange = `${settings.est_prep_min}–${settings.est_prep_max} menit`;
            if ([...prepTimeSelect.options].some((option) => option.value === prepRange)) prepTimeSelect.value = prepRange;
            maxActiveSelect.value = String(settings.max_active_orders >= 200 ? 'Tidak dibatasi' : settings.max_active_orders);
            autoAcceptToggle.checked = Boolean(settings.auto_accept);
            tempClosedToggle.checked = Boolean(settings.paused);
            lastSavedSnapshot = captureSnapshot();
        }).catch((error) => alert(error.message));
    }

    // 5. Cancel button restores last saved state
    document.getElementById('cancelSettingsBtn')?.addEventListener('click', () => {
        restoreSnapshot(lastSavedSnapshot);
        selectedPhoto = null;
        if (photoInput) photoInput.value = '';
        if (emailPasswordInput) emailPasswordInput.value = '';
        emailInput?.dispatchEvent(new Event('input'));
        document.getElementById('currentPassword').value = '';
        document.getElementById('newPassword').value = '';
        document.getElementById('confirmPassword').value = '';
    });

    document.getElementById('changePasswordBtn')?.addEventListener('click', async () => {
        const currentPassword = document.getElementById('currentPassword').value;
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        if (!currentPassword || newPassword.length < 8 || newPassword !== confirmPassword) {
            alert(!currentPassword ? 'Masukkan kata sandi saat ini.' : newPassword.length < 8 ? 'Kata sandi baru minimal 8 karakter.' : 'Konfirmasi kata sandi tidak cocok.');
            return;
        }
        const button = document.getElementById('changePasswordBtn');
        button.disabled = true;
        try {
            const response = await fetch('/api/v1/me/password', {
                method: 'PATCH', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: JSON.stringify({ current_password: currentPassword, new_password: newPassword }),
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.error?.details?.[0]?.message || result.error?.message || 'Kata sandi gagal diperbarui.');
            alert('Kata sandi berhasil diperbarui. Silakan masuk kembali.');
            window.location.href = '/login';
        } catch (error) {
            alert(error.message || 'Kata sandi gagal diperbarui.');
            button.disabled = false;
        }
    });

    // 6. Save -> validate password fields (if filled) and show Frame 27 modal
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        saveButton.disabled = true;
        try {
            let photoUploadId;
            if (selectedPhoto) {
                const ticketResponse = await fetch('/api/v1/uploads/presign', {
                    method: 'POST', credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                    body: JSON.stringify({ purpose: 'avatar', content_type: selectedPhoto.type, size_bytes: selectedPhoto.size }),
                });
                const ticketResult = await ticketResponse.json();
                const ticket = ticketResult.data || ticketResult;
                if (!ticketResponse.ok || !ticket.upload_url) throw new Error(ticketResult.error?.message || 'Foto profil gagal diproses.');
                const upload = await fetch(ticket.upload_url, { method: 'PUT', credentials: 'same-origin', headers: ticket.headers, body: selectedPhoto });
                if (!upload.ok) throw new Error('Foto profil gagal diunggah.');
                const confirmResponse = await fetch('/api/v1/uploads/confirm', {
                    method: 'POST', credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                    body: JSON.stringify({ upload_id: ticket.upload_id }),
                });
                const confirmResult = await confirmResponse.json();
                if (!confirmResponse.ok || !confirmResult.success) throw new Error(confirmResult.error?.message || 'Foto profil gagal dikonfirmasi.');
                photoUploadId = ticket.upload_id;
            }

            const profilePayload = { full_name: nameInput.value.trim(), phone: phoneInput.value.trim() || null };
            if (emailInput.value.trim() !== savedEmail) {
                profilePayload.email = emailInput.value.trim();
                profilePayload.current_password = emailPasswordInput.value;
            }
            if (photoUploadId) profilePayload.photo_upload_id = photoUploadId;
            const profileResponse = await fetch('/api/v1/me', {
                method: 'PATCH', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: JSON.stringify(profilePayload),
            });
            const profileResult = await profileResponse.json();
            if (!profileResponse.ok || !profileResult.success) {
                const detail = profileResult.error?.details?.[0]?.message;
                throw new Error(detail || profileResult.error?.message || 'Profil pemilik gagal disimpan.');
            }

            if (cafeId) {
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

                const [prepMin, prepMax] = prepTimeSelect.value.match(/\d+/g).map(Number);
                const orderResponse = await fetch(`/api/v1/owner/cafes/${cafeId}/order-settings`, {
                    method: 'PUT', credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                    body: JSON.stringify({
                        est_prep_min: prepMin,
                        est_prep_max: prepMax,
                        max_active_orders: maxActiveSelect.value === 'Tidak dibatasi' ? 200 : Number(maxActiveSelect.value),
                        auto_accept: autoAcceptToggle.checked,
                        paused: tempClosedToggle.checked,
                    }),
                });
                const orderResult = await orderResponse.json();
                if (!orderResponse.ok || !orderResult.success) throw new Error(orderResult.error?.message || 'Pengaturan pesanan gagal disimpan.');
            }

            const notificationResponse = await fetch('/api/v1/me/notification-preferences', {
                method: 'PUT', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: JSON.stringify({ preferences: Object.entries(notificationToggles).map(([category, toggle]) => ({
                    category,
                    push_enabled: toggle.checked,
                    inapp_enabled: toggle.checked,
                })) }),
            });
            const notificationResult = await notificationResponse.json();
            if (!notificationResponse.ok || !notificationResult.success) throw new Error(notificationResult.error?.message || 'Preferensi notifikasi gagal disimpan.');

            const securityResponse = await fetch('/api/v1/me/security-settings', {
                method: 'PUT', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: JSON.stringify({ new_device_alert: securityAlertToggle.checked }),
            });
            const securityResult = await securityResponse.json();
            if (!securityResponse.ok || !securityResult.success) throw new Error(securityResult.error?.message || 'Pengaturan keamanan gagal disimpan.');

            lastSavedSnapshot = captureSnapshot();
            savedEmail = emailInput.value.trim();
            selectedPhoto = null;
            if (photoInput) photoInput.value = '';
            if (emailPasswordInput) emailPasswordInput.value = '';
            emailInput?.dispatchEvent(new Event('input'));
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
