document.addEventListener('DOMContentLoaded', () => {
    const cafePage = document.getElementById('owner-cafe-management');
    const profileMessage = document.getElementById('cafeProfileMessage');
    const profileSaveButton = document.getElementById('saveCafeChangesBtn');
    let currentCafe = null;
    let areas = [];
    let facilityCatalog = [];
    let selectedFacilityIds = [];
    const coffeeProfile = {
        bean_type_ids: [], species_ids: [], roast_level_ids: [], brew_method_ids: [],
    };
    const coffeeCatalogs = [
        ['beans', 'bean_type_ids', 'coffeeBeanTypeChips'],
        ['species', 'species_ids', 'coffeeSpeciesChips'],
        ['roast-levels', 'roast_level_ids', 'coffeeRoastLevelChips'],
        ['brew-methods', 'brew_method_ids', 'coffeeBrewMethodChips'],
    ];
    let customFacilities = [];
    let savedFormState = null;
    let existingPhotos = [];
    let pendingPhotos = [];
    let photosChanged = false;
    let profileMessageTimer;
    const photoGrid = document.getElementById('cafePhotoGrid');
    const photoUploadZone = document.getElementById('cafeUploadZone');
    const photoInput = document.getElementById('cafePhotoInput');
    const photoStatus = document.getElementById('cafePhotoStatus');
    const photoLimit = 15;
    let photoStatusTimer;
    const syncPhotoUploadState = () => {
        const full = existingPhotos.length + pendingPhotos.length >= photoLimit;
        photoUploadZone?.classList.toggle('is-disabled', full);
        photoUploadZone?.setAttribute('aria-disabled', String(full));
        if (photoInput) photoInput.disabled = full;
    };
    const photoGalleryModal = document.getElementById('cafePhotosModal');
    const photoGallery = document.getElementById('cafePhotosGalleryGrid');
    let photoGalleryPage = 0;
    const cafePhotos = () => [
        ...existingPhotos.map(photo => ({ ...photo, preview: photo.url, persisted: true })),
        ...pendingPhotos.map(photo => ({ url: photo.preview, preview: photo.preview, persisted: false })),
    ];
    const removeCafePhoto = photo => {
        if (photo.persisted) existingPhotos = existingPhotos.filter(item => item.url !== photo.url);
        else {
            const pending = pendingPhotos.find(item => item.preview === photo.url);
            if (pending) URL.revokeObjectURL(pending.preview);
            pendingPhotos = pendingPhotos.filter(item => item.preview !== photo.url);
        }
        photosChanged = true; renderCafePhotos();
        syncPhotoUploadState();
        if (photoStatus) photoStatus.textContent = 'Penghapusan foto diterapkan setelah perubahan disimpan.';
    };
    const renderPhotoGallery = () => {
        if (!photoGallery) return;
        const photos = cafePhotos();
        const start = photoGalleryPage * 3;
        const pagePhotos = photos.slice(start, start + 3);
        photoGallery.replaceChildren(...pagePhotos.map((photo, offset) => {
            const item = document.createElement('div'); item.className = 'owner-photo-gallery-item';
            const image = document.createElement('img'); image.src = photo.preview; image.alt = `Foto kafe ${start + offset + 1}`; item.append(image);
            const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'owner-photo-remove'; remove.setAttribute('aria-label', `Hapus foto ${start + offset + 1}`); remove.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
            remove.addEventListener('click', () => { removeCafePhoto(photo); photoGalleryPage = Math.min(photoGalleryPage, Math.max(0, Math.ceil(cafePhotos().length / 3) - 1)); renderPhotoGallery(); });
            item.append(remove); return item;
        }));
        document.getElementById('cafePhotosCount').textContent = photos.length ? `${start + 1}–${Math.min(start + 3, photos.length)} dari ${photos.length} foto` : 'Belum ada foto';
        document.getElementById('cafePhotosPrev').disabled = photoGalleryPage === 0;
        document.getElementById('cafePhotosNext').disabled = start + 3 >= photos.length;
    };
    const openPhotoGallery = index => {
        if (!photoGalleryModal || !window.bootstrap) return;
        photoGalleryPage = Math.floor(index / 3); renderPhotoGallery();
        bootstrap.Modal.getOrCreateInstance(photoGalleryModal).show();
    };
    document.getElementById('cafePhotosPrev')?.addEventListener('click', () => { photoGalleryPage--; renderPhotoGallery(); });
    document.getElementById('cafePhotosNext')?.addEventListener('click', () => { photoGalleryPage++; renderPhotoGallery(); });
    photoGalleryModal?.addEventListener('show.bs.modal', renderPhotoGallery);
    const renderCafePhotos = () => {
        syncPhotoUploadState();
        if (!photoGrid) return;
        photoGrid.replaceChildren();
        const photos = cafePhotos();
        if (!photos.length) {
            ['slot-espresso', 'slot-sand', 'slot-sage', 'slot-caramel'].forEach(tone => {
                const slot = document.createElement('div'); slot.className = `owner-photo-slot ${tone}`;
                slot.innerHTML = '<i class="bi bi-image" aria-hidden="true"></i>'; photoGrid.append(slot);
            });
            return;
        }
        photos.slice(0, 4).forEach((photo, index) => {
            const slot = document.createElement('div'); slot.className = `owner-photo-slot has-image ${['slot-espresso', 'slot-sand', 'slot-sage', 'slot-caramel'][index % 4]}`;
            const image = document.createElement('img'); image.src = photo.preview; image.alt = `Foto kafe ${index + 1}`; slot.append(image);
            slot.tabIndex = 0; slot.setAttribute('role', 'button'); slot.setAttribute('aria-label', `Lihat galeri foto kafe, foto ${index + 1}`);
            slot.addEventListener('click', () => openPhotoGallery(index));
            slot.addEventListener('keydown', event => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); openPhotoGallery(index); } });
            if (index === 3 && photos.length > 4) { const more = document.createElement('span'); more.className = 'owner-photo-more'; more.textContent = `+${photos.length - 4}`; slot.append(more); }
            if (photo.is_cover || (!existingPhotos.some(item => item.is_cover) && index === 0)) {
                const badge = document.createElement('span'); badge.className = 'owner-photo-cover'; badge.textContent = 'Sampul'; slot.append(badge);
            }
            const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'owner-photo-remove'; remove.setAttribute('aria-label', `Hapus foto ${index + 1}`); remove.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
            remove.addEventListener('click', event => { event.stopPropagation(); removeCafePhoto(photo); });
            slot.append(remove); photoGrid.append(slot);
        });
    };
    const showProfileMessage = (text, type = 'danger') => {
        if (!profileMessage) return;
        clearTimeout(profileMessageTimer);
        profileMessage.className = `alert alert-${type}`;
        profileMessage.textContent = text;
        profileMessage.classList.remove('d-none');
        if (['success', 'secondary'].includes(type)) {
            profileMessageTimer = setTimeout(() => profileMessage.classList.add('d-none'), 4000);
        }
    };
    document.getElementById('kelolaCafeForm')?.addEventListener('input', () => profileMessage?.classList.add('d-none'));
    document.getElementById('kelolaCafeForm')?.addEventListener('change', () => profileMessage?.classList.add('d-none'));
    const getFormState = () => ({
        name: document.getElementById('cafeName')?.value.trim(),
        category: document.getElementById('cafeCategory')?.value,
        description: document.getElementById('cafeDescription')?.value.trim(),
        address: document.getElementById('cafeAddress')?.value.trim(),
        area: document.getElementById('cafeArea')?.value,
        price: document.getElementById('cafePriceRange')?.selectedIndex,
        coffeeNote: document.getElementById('coffeeNote')?.value.trim(),
        hours: [...document.querySelectorAll('[data-day-row]')].map(row => [
            row.dataset.day, row.querySelector('.owner-day-checkbox')?.checked,
            ...[...row.querySelectorAll('.owner-time-input')].map(input => input.value),
        ]),
        facilities: [...document.querySelectorAll('#facilityChips .owner-facility-chip.is-selected')]
            .map(chip => chip.dataset.facilityId || chip.dataset.facility).sort(),
        coffee: Object.fromEntries(Object.entries(coffeeProfile).map(([key, ids]) => [key, [...ids].sort((a, b) => a - b)])),
        photos: [photosChanged, ...existingPhotos.map(photo => photo.url).sort(), ...pendingPhotos.map(photo => `${photo.file.name}:${photo.file.size}`).sort()],
    });
    const apiRequest = async (url, options = {}) => {
        const response = await fetch(url, {
            credentials: 'same-origin', ...options,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', ...(options.headers || {}) },
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            const details = result.error?.details || [];
            throw new Error(details.map(item => item.message).filter(Boolean).join(' ') || result.error?.message || 'Data kafe gagal dimuat.');
        }
        return result.data;
    };
    const loadCafeProfile = async () => {
        try {
            const [ownedCafes, areaData, facilityOptions, ...catalogs] = await Promise.all([
                apiRequest('/api/v1/owner/cafes'), apiRequest('/api/v1/master/areas'), apiRequest('/api/v1/master/facilities'),
                ...coffeeCatalogs.map(([endpoint]) => apiRequest(`/api/v1/master/${endpoint}`)),
            ]);
            const cafeSummary = ownedCafes.items?.[0];
            if (!cafeSummary) throw new Error('Akun ini belum memiliki kafe. Daftarkan kafe terlebih dahulu.');
            const cafe = await apiRequest(`/api/v1/owner/cafes/${encodeURIComponent(cafeSummary.public_id)}`);
            currentCafe = cafe;
            existingPhotos = cafe.photos || [];
            renderCafePhotos();
            facilityCatalog = facilityOptions;
            selectedFacilityIds = (cafe.facility_ids || []).map(Number);
            customFacilities = (cafe.custom_facilities || []).map(name => ({ name, selected: true }));
            renderFacilities();
            coffeeCatalogs.forEach(([, key], index) => {
                coffeeProfile[key] = (cafe[key] || []).map(Number);
                renderCoffeeChoices(catalogs[index], coffeeProfile[key], coffeeCatalogs[index][2], key);
            });
            document.getElementById('coffeeNote').value = cafe.coffee_note || '';
            areas = areaData;
            cafePage.dataset.cafePublicId = cafe.public_id;

            const areaSelect = document.getElementById('cafeArea');
            areaSelect.replaceChildren(...areas.map(area => new Option(area.name, area.id, false, Number(area.id) === Number(cafe.area_id))));
            const categoryInput = document.getElementById('cafeCategory');
            const category = cafe.tagline || '';
            document.getElementById('cafeName').value = cafe.name || '';
            categoryInput.value = category;
            document.getElementById('cafeDescription').value = cafe.description || '';
            document.getElementById('cafeAddress').value = cafe.address || '';
            document.getElementById('cafePriceRange').selectedIndex = Math.max(0, Number(cafe.price_range || 2) - 1);
            const hours = new Map((cafe.opening_hours || []).map(item => [Number(item.day), item]));
            document.querySelectorAll('[data-day-row]').forEach(row => {
                const schedule = hours.get(Number(row.dataset.day));
                const inputs = row.querySelectorAll('.owner-time-input');
                const checkbox = row.querySelector('.owner-day-checkbox');
                inputs[0].value = String(schedule?.open_time || '').slice(0, 5).replace('24:00', '00:00');
                inputs[1].value = String(schedule?.close_time || '').slice(0, 5).replace('24:00', '00:00');
                inputs.forEach(input => {
                    const trigger = input.closest('.owner-time-control')?.querySelector('.owner-time-trigger');
                    if (trigger) trigger.textContent = formatTimeLabel(input.value);
                });
                const isClosed = schedule ? (schedule.is_closed === true || Number(schedule.is_closed) === 1) : true;
                checkbox.checked = !isClosed;
                checkbox.dispatchEvent(new Event('change', { bubbles: true }));
            });
            profileSaveButton.disabled = false;
            savedFormState = JSON.stringify(getFormState());
        } catch (error) {
            showProfileMessage(error.message || 'Profil kafe gagal dimuat.');
            profileSaveButton.disabled = true;
        }
    };
    const renderFacilities = () => {
        const container = document.getElementById('facilityChips');
        const chips = facilityCatalog.map(facility => {
            const isSelected = selectedFacilityIds.includes(Number(facility.id));
            const button = document.createElement('button'); button.type = 'button';
            button.className = `owner-facility-chip${isSelected ? ' is-selected' : ''}`;
            button.dataset.facilityId = facility.id; button.dataset.facility = facility.name;
            button.setAttribute('aria-pressed', String(isSelected));
            const icon = document.createElement('i'); icon.className = 'bi bi-check2 chip-check'; icon.setAttribute('aria-hidden', 'true');
            const name = document.createElement('span'); name.textContent = facility.name;
            button.append(icon, name); return button;
        });
        customFacilities.forEach(facility => {
            const button = document.createElement('button'); button.type = 'button';
            button.className = `owner-facility-chip${facility.selected ? ' is-selected' : ''}`;
            button.dataset.customFacility = 'true'; button.dataset.facility = facility.name;
            button.setAttribute('aria-pressed', String(facility.selected));
            const icon = document.createElement('i'); icon.className = 'bi bi-check2 chip-check'; icon.setAttribute('aria-hidden', 'true');
            const name = document.createElement('span'); name.textContent = facility.name;
            button.append(icon, name); chips.push(button);
        });
        const addButton = document.createElement('button'); addButton.type = 'button';
        addButton.className = 'owner-facility-chip owner-facility-add';
        addButton.setAttribute('aria-label', 'Tambah fasilitas'); addButton.setAttribute('data-add-facility', '');
        addButton.innerHTML = '<i class="bi bi-plus-lg" aria-hidden="true"></i><span>Tambah fasilitas</span>';
        container.replaceChildren(...chips, addButton);
    };
    const renderCoffeeChoices = (options, selectedIds, containerId, profileKey) => {
        const container = document.getElementById(containerId);
        container.replaceChildren(...options.map(option => {
            const selected = selectedIds.includes(Number(option.id));
            const button = document.createElement('button'); button.type = 'button';
            button.className = `owner-facility-chip${selected ? ' is-selected' : ''}`;
            button.dataset.profileId = option.id; button.dataset.profileKey = profileKey;
            button.setAttribute('aria-pressed', String(selected));
            const icon = document.createElement('i'); icon.className = 'bi bi-check2 chip-check'; icon.setAttribute('aria-hidden', 'true');
            const name = document.createElement('span'); name.textContent = option.name;
            button.append(icon, name); return button;
        }));
    };
    profileSaveButton.disabled = true;
    loadCafeProfile();

    const formatTimeLabel = value => {
        if (!value) return 'Pilih waktu';
        let [hour, minute] = value.split(':').map(Number);
        if (hour === 24) hour = 0;
        const period = hour >= 12 ? 'PM' : 'AM';
        hour = hour % 12 || 12;
        return `${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')} ${period}`;
    };
    const timePickers = [];
    let timePickerId = 0;
    const setupTimePicker = input => {
        const wrapper = document.createElement('div'); wrapper.className = 'owner-time-control';
        input.before(wrapper); wrapper.append(input); input.classList.add('owner-time-native'); input.setAttribute('aria-hidden', 'true'); input.tabIndex = -1;
        const trigger = document.createElement('button'); trigger.type = 'button'; trigger.className = 'owner-time-trigger'; trigger.textContent = formatTimeLabel(input.value); trigger.setAttribute('aria-label', input.getAttribute('aria-label'));
        const popup = document.createElement('div'); popup.className = 'owner-time-popup'; popup.hidden = true;
        const title = document.createElement('p'); title.className = 'owner-time-popup-title'; title.textContent = input.getAttribute('aria-label');
        const fields = document.createElement('div'); fields.className = 'owner-time-popup-fields';
        const makeSelect = (labelText, options) => {
            const group = document.createElement('div'), label = document.createElement('label'), select = document.createElement('select');
            select.id = `owner-time-choice-${++timePickerId}`; label.htmlFor = select.id;
            label.textContent = labelText; group.append(label, select);
            options.forEach(([text, value]) => select.add(new Option(text, value)));
            fields.append(group); return select;
        };
        const hourSelect = makeSelect('Jam', Array.from({ length: 12 }, (_, index) => { const hour = String(index + 1).padStart(2, '0'); return [hour, hour]; }));
        const minuteSelect = makeSelect('Menit', Array.from({ length: 60 }, (_, index) => { const minute = String(index).padStart(2, '0'); return [minute, minute]; }));
        const periodSelect = makeSelect('Periode', [['AM', 'AM'], ['PM', 'PM']]);
        const done = document.createElement('button'); done.type = 'button'; done.className = 'owner-time-popup-done'; done.textContent = 'Pilih waktu';
        popup.append(title, fields, done); wrapper.append(trigger, popup);
        const syncFromValue = () => {
            const [rawHour, minute] = (input.value || '09:00').split(':').map(Number);
            hourSelect.value = String(rawHour % 12 || 12).padStart(2, '0');
            minuteSelect.value = String(minute).padStart(2, '0');
            periodSelect.value = rawHour >= 12 && rawHour < 24 ? 'PM' : 'AM';
        };
        trigger.addEventListener('click', () => {
            timePickers.forEach(picker => { if (picker.popup !== popup) picker.popup.hidden = true; });
            syncFromValue(); popup.hidden = !popup.hidden;
        });
        done.addEventListener('click', () => {
            let hour = Number(hourSelect.value) % 12;
            if (periodSelect.value === 'PM') hour += 12;
            input.value = `${String(hour).padStart(2, '0')}:${minuteSelect.value}`;
            trigger.textContent = formatTimeLabel(input.value);
            input.dispatchEvent(new Event('change', { bubbles: true }));
            popup.hidden = true;
        });
        timePickers.push({ popup, trigger });
    };

    // 1. Operational hours toggles
    document.querySelectorAll('[data-day-row]').forEach((row) => {
        const checkbox = row.querySelector('.owner-day-checkbox');
        const stateLabel = row.querySelector('[data-state-label]');
        const timeInputs = row.querySelectorAll('.owner-time-input');
        timeInputs.forEach(setupTimePicker);

        function syncDayState() {
            const isOpen = Boolean(checkbox?.checked);
            if (stateLabel) stateLabel.textContent = isOpen ? 'Buka' : 'Tutup';
            row.classList.toggle('is-closed', !isOpen);
            timeInputs.forEach((input) => {
                input.disabled = !isOpen;
                const picker = input.closest('.owner-time-control');
                picker?.classList.toggle('is-disabled', !isOpen);
                const trigger = picker?.querySelector('.owner-time-trigger');
                if (trigger) trigger.disabled = !isOpen;
            });
        }

        checkbox?.addEventListener('change', syncDayState);
        syncDayState();
    });
    document.addEventListener('click', event => {
        if (!event.target.closest('.owner-time-control')) timePickers.forEach(picker => { picker.popup.hidden = true; });
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') timePickers.forEach(picker => { picker.popup.hidden = true; });
    });

    // 2. Facility chip toggles
    document.getElementById('facilityChips')?.addEventListener('click', event => {
        if (event.target.closest('[data-add-facility]')) {
            const modal = document.getElementById('addCustomFacilityModal');
            if (window.bootstrap && modal) bootstrap.Modal.getOrCreateInstance(modal).show();
            return;
        }
        const chip = event.target.closest('.owner-facility-chip');
        if (chip) {
            profileMessage?.classList.add('d-none');
            const selected = chip.classList.toggle('is-selected');
            chip.setAttribute('aria-pressed', selected ? 'true' : 'false');
            if (chip.dataset.facilityId) {
                const id = Number(chip.dataset.facilityId);
                selectedFacilityIds = selected ? [...new Set([...selectedFacilityIds, id])] : selectedFacilityIds.filter(item => item !== id);
            } else if (chip.dataset.customFacility) {
                const facility = customFacilities.find(item => item.name === chip.dataset.facility);
                if (facility) facility.selected = selected;
            }
        }
    });
    document.addEventListener('click', event => {
        const chip = event.target.closest('[data-profile-key]');
        if (!chip) return;
        profileMessage?.classList.add('d-none');
        const key = chip.dataset.profileKey;
        const id = Number(chip.dataset.profileId);
        const selected = chip.classList.toggle('is-selected');
        chip.setAttribute('aria-pressed', String(selected));
        coffeeProfile[key] = selected
            ? [...new Set([...coffeeProfile[key], id])]
            : coffeeProfile[key].filter(item => item !== id);
    });

    document.getElementById('addCustomFacilityButton')?.addEventListener('click', () => {
        const input = document.getElementById('customFacilityName');
        const name = input.value.trim();
        input.setCustomValidity('');
        if (name.length < 2) { input.setCustomValidity('Nama fasilitas minimal 2 karakter.'); input.reportValidity(); return; }
        if (customFacilities.some(item => item.name.localeCompare(name, undefined, { sensitivity: 'accent' }) === 0)
            || facilityCatalog.some(item => item.name.localeCompare(name, undefined, { sensitivity: 'accent' }) === 0)) {
            input.setCustomValidity('Fasilitas tersebut sudah ada.'); input.reportValidity(); return;
        }
        if (customFacilities.length >= 20) { input.setCustomValidity('Maksimal 20 fasilitas tambahan.'); input.reportValidity(); return; }
        customFacilities.push({ name, selected: true });
        renderFacilities(); input.value = '';
        showProfileMessage(`Fasilitas "${name}" berhasil ditambahkan. Simpan perubahan kafe untuk menerapkannya.`, 'success');
        const modal = document.getElementById('addCustomFacilityModal');
        if (window.bootstrap && modal) bootstrap.Modal.getOrCreateInstance(modal).hide();
    });

    // 3. Foto cafe: preview, upload ke storage, dan simpan relasi foto ke cafe.
    const photoLimitModalEl = document.getElementById('photoLimitWarningModal');
    const photoLimitModal = photoLimitModalEl && window.bootstrap ? new bootstrap.Modal(photoLimitModalEl) : null;
    const photoSelectionGrid = document.getElementById('photoLimitSelectionGrid');
    const photoSelectionCount = document.getElementById('photoLimitSelectionCount');
    const confirmPhotoSelection = document.getElementById('confirmPhotoSelection');
    let photoSelectionCandidates = [];
    let photoSelectionRemaining = 0;
    let invalidPhotoCount = 0;
    const updatePhotoSelectionCount = () => {
        const selected = photoSelectionCandidates.filter(photo => photo.selected).length;
        if (photoSelectionCount) photoSelectionCount.textContent = `Dipilih ${selected} dari maksimal ${photoSelectionRemaining} foto yang masih bisa ditambahkan.`;
        if (confirmPhotoSelection) confirmPhotoSelection.disabled = selected === 0 || selected > photoSelectionRemaining;
        if (confirmPhotoSelection) confirmPhotoSelection.textContent = `Tambahkan ${selected} foto terpilih`;
    };
    const openPhotoLimitWarning = (files, remaining, invalidCount) => {
        photoSelectionRemaining = remaining;
        invalidPhotoCount = invalidCount;
        photoSelectionCandidates = files.map(file => ({ file, preview: URL.createObjectURL(file), selected: true }));
        document.getElementById('photoLimitWarningText').textContent = `Kamu memilih ${files.length} foto, sedangkan kuota yang tersisa ${remaining}. Lepas centang foto yang ingin ditolak.`;
        photoSelectionGrid.replaceChildren(...photoSelectionCandidates.map((photo, index) => {
            const label = document.createElement('label'); label.className = 'owner-photo-select-item';
            const image = document.createElement('img'); image.src = photo.preview; image.alt = `Pratinjau foto pilihan ${index + 1}`;
            const choice = document.createElement('span'); choice.className = 'owner-photo-select-choice';
            const checkbox = document.createElement('input'); checkbox.type = 'checkbox'; checkbox.checked = true;
            checkbox.addEventListener('change', () => { photo.selected = checkbox.checked; updatePhotoSelectionCount(); });
            const text = document.createElement('span'); text.textContent = 'Sertakan foto ini';
            choice.append(checkbox, text); label.append(image, choice); return label;
        }));
        updatePhotoSelectionCount();
        photoLimitModal?.show();
    };
    confirmPhotoSelection?.addEventListener('click', () => {
        const accepted = photoSelectionCandidates.filter(photo => photo.selected);
        const rejected = photoSelectionCandidates.filter(photo => !photo.selected);
        accepted.forEach(photo => pendingPhotos.push({ file: photo.file, preview: photo.preview, uploadId: null }));
        rejected.forEach(photo => URL.revokeObjectURL(photo.preview));
        photoSelectionCandidates = [];
        photosChanged ||= accepted.length > 0;
        if (photoStatus) {
            clearTimeout(photoStatusTimer);
            const messages = [`${accepted.length} foto ditambahkan ke antrean unggah.`, `${rejected.length} foto ditolak.`];
            if (invalidPhotoCount) messages.push(`${invalidPhotoCount} foto tidak valid diabaikan.`);
            photoStatus.textContent = messages.join(' ');
            photoStatus.className = 'text-warning-emphasis d-block mt-2 fw-semibold';
            photoStatusTimer = setTimeout(() => {
                photoStatus.textContent = '';
                photoStatus.className = 'text-muted d-block mt-2';
            }, 4000);
        }
        renderCafePhotos();
        photoLimitModal?.hide();
    });
    photoLimitModalEl?.addEventListener('hidden.bs.modal', () => {
        photoSelectionCandidates.forEach(photo => URL.revokeObjectURL(photo.preview));
        photoSelectionCandidates = [];
    });
    photoInput?.addEventListener('change', (event) => {
        const accepted = ['image/jpeg', 'image/png', 'image/webp'];
        const files = Array.from(event.target.files || []);
        const valid = files.filter(file => accepted.includes(file.type) && file.size > 0 && file.size <= 5 * 1024 * 1024);
        const remaining = Math.max(0, photoLimit - existingPhotos.length - pendingPhotos.length);
        if (valid.length > remaining) {
            if (photoLimitModal) {
                openPhotoLimitWarning(valid, remaining, files.length - valid.length);
                photoInput.value = '';
                return;
            }
        }
        valid.slice(0, remaining).forEach(file => pendingPhotos.push({ file, preview: URL.createObjectURL(file), uploadId: null }));
        photosChanged ||= valid.length > 0;
        if (photoStatus) {
            if (valid.length !== files.length) {
                photoStatus.textContent = 'Pilih foto JPG, PNG, atau WEBP dengan ukuran maksimal 5 MB.';
                photoStatus.className = 'text-danger d-block mt-2';
            } else {
                photoStatus.textContent = files.length ? 'Foto siap diunggah saat perubahan disimpan.' : '';
                photoStatus.className = 'text-muted d-block mt-2';
            }
        }
        renderCafePhotos();
        syncPhotoUploadState();
        photoInput.value = '';
    });

    const uploadCafePhotos = async () => {
        for (const photo of pendingPhotos) {
            if (photo.uploadId) continue;
            const ticket = await apiRequest('/api/v1/uploads/presign', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ purpose: 'cafe_photo', content_type: photo.file.type, size_bytes: photo.file.size }),
            });
            const upload = await fetch(ticket.upload_url, { method: 'PUT', credentials: 'same-origin', headers: ticket.headers, body: photo.file });
            if (!upload.ok) throw new Error('Foto cafe gagal diunggah. Silakan coba lagi.');
            const confirmed = await apiRequest('/api/v1/uploads/confirm', {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ upload_id: ticket.upload_id }),
            });
            photo.uploadId = confirmed.upload_id;
            photo.url = confirmed.url;
        }
    };

    // 4. Pratinjau halaman modal
    const previewBtn = document.getElementById('previewCafeBtn');
    const previewModalEl = document.getElementById('cafePreviewModal');
    const previewModal = previewModalEl && window.bootstrap ? new bootstrap.Modal(previewModalEl) : null;

    previewBtn?.addEventListener('click', () => {
        const name = document.getElementById('cafeName')?.value || 'Grind Now Coffe Bar';
        const category = document.getElementById('cafeCategory')?.value || '-';
        const areaSelect = document.getElementById('cafeArea');
        const area = areaSelect?.selectedOptions[0]?.textContent || '-';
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
    let savedModalTimer;
    savedModalEl?.addEventListener('shown.bs.modal', () => {
        clearTimeout(savedModalTimer);
        savedModalTimer = setTimeout(() => savedModal?.hide(), 3000);
    });
    savedModalEl?.addEventListener('hidden.bs.modal', () => clearTimeout(savedModalTimer));

    saveBtn?.addEventListener('click', async () => {
        if (!currentCafe) return;
        if (savedFormState === JSON.stringify(getFormState())) {
            showProfileMessage('Belum ada perubahan untuk disimpan.', 'secondary');
            return;
        }
        saveBtn.disabled = true;
        profileMessage?.classList.add('d-none');
        const hourRows = [...document.querySelectorAll('[data-day-row]')];
        const missingHours = hourRows.filter(row => {
            const isOpen = row.querySelector('.owner-day-checkbox')?.checked && !row.classList.contains('is-closed');
            return isOpen && [...row.querySelectorAll('.owner-time-input')].some(input => !input.value);
        });
        if (missingHours.length) {
            const days = missingHours.map(row => row.querySelector('.owner-hours-day')?.textContent.trim()).filter(Boolean).join(', ');
            showProfileMessage(`Jam buka dan tutup belum lengkap untuk hari: ${days}.`);
            saveBtn.disabled = false;
            return;
        }
        const selectedArea = areas.find(area => Number(area.id) === Number(document.getElementById('cafeArea').value));
        const payload = {
            name: document.getElementById('cafeName').value.trim(),
            tagline: document.getElementById('cafeCategory').value || null,
            description: document.getElementById('cafeDescription').value.trim() || null,
            coffee_note: document.getElementById('coffeeNote').value.trim() || null,
            address: document.getElementById('cafeAddress').value.trim(),
            area_id: Number(document.getElementById('cafeArea').value),
            price_range_new: Number(document.getElementById('cafePriceRange').selectedIndex + 1),
            latitude: Number(selectedArea?.latitude ?? currentCafe.latitude),
            longitude: Number(selectedArea?.longitude ?? currentCafe.longitude),
            opening_hours: hourRows.map(row => {
                const inputs = row.querySelectorAll('.owner-time-input');
                const isClosed = !row.querySelector('.owner-day-checkbox').checked;
                return {
                    day: Number(row.dataset.day),
                    open_time: isClosed ? null : (inputs[0].value || null),
                    close_time: isClosed ? null : (inputs[1].value || null),
                    is_closed: isClosed,
                };
            }),
            facility_ids: [...document.querySelectorAll('#facilityChips .owner-facility-chip.is-selected')]
                .map(chip => Number(chip.dataset.facilityId)).filter(Number.isInteger),
            custom_facilities: customFacilities.filter(item => item.selected).map(item => item.name),
            ...coffeeProfile,
        };
        try {
            if (photosChanged) {
                await uploadCafePhotos();
                payload.keep_photo_urls = existingPhotos.map(photo => photo.url);
                payload.photo_upload_ids = pendingPhotos.map(photo => photo.uploadId);
            }
            const savedCafe = await apiRequest(`/api/v1/owner/cafes/${encodeURIComponent(currentCafe.public_id)}`, {
                method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload),
            });
            if (photosChanged) {
                existingPhotos = [...existingPhotos, ...pendingPhotos.map((photo, index) => ({ url: photo.url, is_cover: !existingPhotos.some(item => item.is_cover) && index === 0 }))];
                pendingPhotos.forEach(photo => URL.revokeObjectURL(photo.preview));
                pendingPhotos = []; photosChanged = false; renderCafePhotos();
                if (photoStatus) photoStatus.textContent = 'Foto kafe berhasil disimpan.';
            }
            currentCafe = savedCafe;
            try {
                currentCafe = await apiRequest(`/api/v1/owner/cafes/${encodeURIComponent(currentCafe.public_id)}`);
                if (currentCafe.photos) { existingPhotos = currentCafe.photos; renderCafePhotos(); }
            } catch (_) {}
            savedFormState = JSON.stringify(getFormState());
            savedModal?.show();
        } catch (error) {
            showProfileMessage(error.message || 'Perubahan profil kafe gagal disimpan.');
        } finally { saveBtn.disabled = false; }
    });
});
