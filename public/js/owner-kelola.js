document.addEventListener('DOMContentLoaded', () => {
    // 1. Operational hours toggles
    document.querySelectorAll('[data-day-row]').forEach((row) => {
        const checkbox = row.querySelector('.owner-day-checkbox');
        const stateLabel = row.querySelector('[data-state-label]');
        const timeInputs = row.querySelectorAll('.owner-time-input');

        function syncDayState() {
            const isOpen = Boolean(checkbox?.checked);
            if (stateLabel) stateLabel.textContent = isOpen ? 'Buka' : 'Tutup';
            row.classList.toggle('is-closed', !isOpen);
            timeInputs.forEach((input) => {
                input.disabled = !isOpen;
            });
        }

        checkbox?.addEventListener('change', syncDayState);
        syncDayState();
    });

    // 2. Facility chip toggles
    document.querySelectorAll('#facilityChips .owner-facility-chip').forEach((chip) => {
        chip.addEventListener('click', () => {
            const selected = chip.classList.toggle('is-selected');
            chip.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
    });

    // 3. Cafe photo upload preview into the 2x2 grid
    const photoInput = document.getElementById('cafePhotoInput');
    const photoGrid = document.getElementById('cafePhotoGrid');

    photoInput?.addEventListener('change', (event) => {
        const files = Array.from(event.target.files || []);
        if (!files.length || !photoGrid) return;

        const slots = photoGrid.querySelectorAll('.owner-photo-slot');
        let slotIndex = 0;

        files.forEach((file) => {
            if (!file.type.startsWith('image/')) return;
            if (file.size > 5 * 1024 * 1024) {
                alert(`File "${file.name}" melebihi batas 5 MB.`);
                return;
            }
            if (slotIndex >= slots.length) return;

            const targetSlot = slots[slotIndex++];
            const reader = new FileReader();
            reader.onload = (e) => {
                targetSlot.innerHTML = `<img src="${e.target?.result}" alt="${file.name}">`;
                targetSlot.classList.add('has-image');
            };
            reader.readAsDataURL(file);
        });
    });

    // 4. Pratinjau halaman modal
    const previewBtn = document.getElementById('previewCafeBtn');
    const previewModalEl = document.getElementById('cafePreviewModal');
    const previewModal = previewModalEl && window.bootstrap ? new bootstrap.Modal(previewModalEl) : null;

    previewBtn?.addEventListener('click', () => {
        const name = document.getElementById('cafeName')?.value || 'Grind Now Coffe Bar';
        const category = document.getElementById('cafeCategory')?.value || '-';
        const area = document.getElementById('cafeArea')?.value || '-';
        const price = document.getElementById('cafePriceRange')?.value || '-';
        const desc = document.getElementById('cafeDescription')?.value || '-';
        const addr = document.getElementById('cafeAddress')?.value || '-';
        const acceptsOrders = document.getElementById('toggleAcceptOrders')?.checked;

        document.getElementById('previewName').textContent = name;
        document.getElementById('previewCategory').textContent = category;
        document.getElementById('previewArea').textContent = area;
        document.getElementById('previewPrice').textContent = price;
        document.getElementById('previewDescription').textContent = desc;
        document.getElementById('previewAddress').textContent = addr;

        const orderBadge = document.getElementById('previewOrderBadge');
        if (orderBadge) {
            orderBadge.innerHTML = acceptsOrders
                ? '<span class="dot"></span> Menerima Pesanan Online'
                : '<span class="dot"></span> Pesanan Online Nonaktif';
            orderBadge.classList.toggle('is-offline', !acceptsOrders);
        }

        const facContainer = document.getElementById('previewFacilities');
        if (facContainer) {
            facContainer.innerHTML = '';
            document.querySelectorAll('#facilityChips .owner-facility-chip.is-selected').forEach((chip) => {
                const span = document.createElement('span');
                span.className = 'owner-preview-facility';
                span.textContent = chip.dataset.facility || chip.textContent.trim();
                facContainer.appendChild(span);
            });
        }

        previewModal?.show();
    });

    // 5. Simpan perubahan -> Frame 24 Success Modal
    const saveBtn = document.getElementById('saveCafeChangesBtn');
    const savedModalEl = document.getElementById('cafeSavedModal');
    const savedModal = savedModalEl && window.bootstrap ? new bootstrap.Modal(savedModalEl) : null;

    saveBtn?.addEventListener('click', () => {
        savedModal?.show();
    });
});
