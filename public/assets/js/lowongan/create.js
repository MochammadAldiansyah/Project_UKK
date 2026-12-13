/**
 * @file create.js
 * @description Menangani interaksi form Buat/Edit Lowongan PKL: baris dinamis
 * tugas/kualifikasi/fasilitas, pengelolaan pertanyaan (minimal 1 pertanyaan wajib),
 * serta pengiriman data (POST saat buat, PUT saat edit).
 *
 * Saat lowongan sudah memiliki pelamar, field inti dibungkus `inert` sehingga
 * tidak dapat diubah dari browser; handler baris dinamis sengaja tidak
 * dipasang agar tombol tambah/hapus tidak aktif.
 */

(() => {
    'use strict';

    const INPUT_BASE =
        'w-full rounded-lg border border-[#8897ad] bg-white px-3 text-sm text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none h-[42px]';

    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('lowongan-buat');
        if (!root) return;

        const hapusIconUrl = root.dataset.hapusIcon || '';
        // Lowongan dengan pelamar membekukan field inti lewat `inert` di server.
        const terkunci = root.dataset.adaPelamar === '1';

        initDepartemenSelect();

        if (terkunci) {
            // Field inti dibekukan oleh server; hanya deskripsi dan kuota yang dikirim.
            initSubmit(root, { terkunci: true });
            return;
        }

        initLocationToggle(root);
        initDynamicLists(root, hapusIconUrl);
        initQuestions(root, hapusIconUrl);
        initSubmit(root, { terkunci: false });
    });

    /**
     * Sinkronisasi warna teks placeholder pada dropdown departemen saat dipilih.
     */
    function initDepartemenSelect() {
        const select = document.getElementById('departemen');
        if (!select) return;

        const syncColor = () => {
            const empty = select.value === '';
            select.classList.toggle('text-[#8897ad]', empty);
            select.classList.toggle('text-[#3d444e]', !empty);
        };

        syncColor();
        select.addEventListener('change', syncColor);
    }

    /**
     * Jika HRD mengetik alamat khusus, otomatis matikan centang lokasi sama dengan perusahaan.
     *
     * @param {HTMLElement} root
     */
    function initLocationToggle(root) {
        const checkbox = root.querySelector('input[name="lokasi_sama"]');
        const customInput = root.querySelector('[data-lokasi-custom]');
        if (!checkbox || !customInput) return;

        customInput.addEventListener('input', () => {
            if (customInput.value.trim() !== '') {
                checkbox.checked = false;
            }
        });
    }

    /**
     * Membuat satu baris input dengan tombol hapus untuk daftar tugas/kualifikasi/fasilitas.
     *
     * @param {string} label
     * @param {number} index
     * @param {string} hapusIconUrl
     * @returns {HTMLDivElement}
     */
    function createListRowElement(label, index, hapusIconUrl) {
        const row = document.createElement('div');
        row.dataset.listRow = '';
        row.className = 'flex items-center gap-2.5';
        row.innerHTML = `
            <input type="text" data-list-input placeholder="${window.AppShared.escapeHtml(label)} ${index}" class="${INPUT_BASE}">
            <button type="button" data-list-remove
                class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] transition-colors hover:bg-[#d10000]"
                aria-label="Hapus ${window.AppShared.escapeHtml(label.toLowerCase())} ${index}">
                <img src="${window.AppShared.escapeHtml(hapusIconUrl)}" alt="" class="size-5" width="20" height="20">
            </button>
        `;
        return row;
    }

    /**
     * Mengelola tambah/hapus baris untuk daftar tugas, kualifikasi, dan fasilitas.
     *
     * @param {HTMLElement} root
     * @param {string} hapusIconUrl
     */
    function initDynamicLists(root, hapusIconUrl) {
        const renumber = (container) => {
            const label = container.dataset.itemLabel || 'Item';
            container.querySelectorAll('[data-list-row]').forEach((row, idx) => {
                const nomor = idx + 1;
                const input = row.querySelector('[data-list-input]');
                const removeBtn = row.querySelector('[data-list-remove]');
                if (input) input.placeholder = `${label} ${nomor}`;
                if (removeBtn) removeBtn.setAttribute('aria-label', `Hapus ${label.toLowerCase()} ${nomor}`);
            });
        };

        root.querySelectorAll('[data-list-container]').forEach((container) => {
            const addBtn = container.querySelector('[data-list-add]');
            if (!addBtn) return;

            addBtn.addEventListener('click', () => {
                const count = container.querySelectorAll('[data-list-row]').length;
                const label = container.dataset.itemLabel || 'Item';
                const row = createListRowElement(label, count + 1, hapusIconUrl);
                container.insertBefore(row, addBtn);
                row.querySelector('[data-list-input]')?.focus();
            });

            container.addEventListener('click', (event) => {
                const removeBtn = event.target.closest('[data-list-remove]');
                if (!removeBtn) return;

                const rows = container.querySelectorAll('[data-list-row]');
                const row = removeBtn.closest('[data-list-row]');
                if (!row) return;

                if (rows.length <= 1) {
                    const input = row.querySelector('[data-list-input]');
                    if (input) input.value = '';
                    return;
                }

                row.remove();
                renumber(container);
            });
        });
    }

    /**
     * Membuat satu baris opsi jawaban untuk pertanyaan pilihan ganda.
     *
     * @param {number} index
     * @param {string} hapusIconUrl
     * @returns {HTMLDivElement}
     */
    function createOptionRowElement(index, hapusIconUrl) {
        const row = document.createElement('div');
        row.dataset.optionRow = '';
        row.className = 'flex items-center gap-2';
        row.innerHTML = `
            <input type="text" data-option-input placeholder="Pilihan ${index}" class="${INPUT_BASE} max-w-[346px]">
            <button type="button" data-option-remove
                class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] transition-colors hover:bg-[#d10000]"
                aria-label="Hapus pilihan ${index}">
                <img src="${window.AppShared.escapeHtml(hapusIconUrl)}" alt="" class="size-5" width="20" height="20">
            </button>
        `;
        return row;
    }

    /**
     * Membuat blok wrapper pilihan ganda beserta 2 baris pilihan awal dan tombol tambah pilihan.
     *
     * @param {string} hapusIconUrl
     * @returns {HTMLDivElement}
     */
    function createOptionsWrapperElement(hapusIconUrl) {
        const wrapper = document.createElement('div');
        wrapper.dataset.optionsWrapper = '';
        wrapper.className = 'mt-4 flex flex-col gap-3';
        wrapper.appendChild(createOptionRowElement(1, hapusIconUrl));
        wrapper.appendChild(createOptionRowElement(2, hapusIconUrl));

        const addOptionBtn = document.createElement('button');
        addOptionBtn.type = 'button';
        addOptionBtn.dataset.optionAdd = '';
        addOptionBtn.className =
            'inline-flex h-10 w-fit cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]';
        addOptionBtn.innerHTML = '<span aria-hidden="true" class="text-lg leading-none font-normal">+</span>Tambah Pilihan';

        wrapper.appendChild(addOptionBtn);
        return wrapper;
    }

    /**
     * Membuat kartu pertanyaan baru (esai atau pilihan ganda) bernomor >= 2.
     *
     * @param {'esai'|'pilihan_ganda'} tipe
     * @param {number} nomor
     * @param {string} hapusIconUrl
     * @returns {HTMLDivElement}
     */
    function createQuestionCardElement(tipe, nomor, hapusIconUrl) {
        const isMcq = tipe === 'pilihan_ganda';
        const card = document.createElement('div');
        card.dataset.questionCard = '';
        card.dataset.questionType = tipe;
        card.className = 'rounded-lg border border-[#dadfe6] bg-white p-3';
        card.innerHTML = `
            <div class="flex items-center justify-between gap-3">
                <p data-question-title class="text-base leading-[19px] text-[#3d444e]">Pertanyaan ${nomor}</p>
                <button type="button" data-question-type-toggle title="Klik untuk ganti tipe pertanyaan"
                    class="cursor-pointer rounded-md bg-[#e9effd] px-2 py-0.5 text-xs text-[#1e4fbc]">${isMcq ? 'Pilihan Ganda' : 'Isian'}</button>
            </div>
            <input type="text" data-question-input placeholder="Tulis Pertanyaan" class="${INPUT_BASE} mt-4">
        `;

        if (isMcq) {
            card.appendChild(createOptionsWrapperElement(hapusIconUrl));
        }

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.dataset.questionRemove = '';
        removeBtn.className =
            'mt-3 inline-flex h-10 w-fit cursor-pointer items-center gap-2 rounded-lg bg-[#ee0202] px-4 text-sm font-medium text-white transition-colors hover:bg-[#d10000]';
        removeBtn.innerHTML = `
            <img src="${window.AppShared.escapeHtml(hapusIconUrl)}" alt="" class="size-5" width="20" height="20">
            <span>Hapus Pertanyaan ${nomor}</span>
        `;
        card.appendChild(removeBtn);

        return card;
    }

    /**
     * Mengelola tambah/hapus/ganti tipe pertanyaan. Pertanyaan 1 tidak bisa dihapus.
     *
     * @param {HTMLElement} root
     * @param {string} hapusIconUrl
     */
    function initQuestions(root, hapusIconUrl) {
        const list = root.querySelector('[data-question-list]');
        const actions = root.querySelector('[data-question-actions]');
        if (!list || !actions) return;

        const renumberQuestions = () => {
            list.querySelectorAll('[data-question-card]').forEach((card, idx) => {
                const nomor = idx + 1;
                const title = card.querySelector('[data-question-title]');
                const removeLabel = card.querySelector('[data-question-remove] span');
                if (title) title.textContent = `Pertanyaan ${nomor}`;
                if (removeLabel) removeLabel.textContent = `Hapus Pertanyaan ${nomor}`;
            });
        };

        const renumberOptions = (wrapper) => {
            wrapper.querySelectorAll('[data-option-row]').forEach((row, idx) => {
                const nomor = idx + 1;
                const input = row.querySelector('[data-option-input]');
                const removeBtn = row.querySelector('[data-option-remove]');
                if (input) input.placeholder = `Pilihan ${nomor}`;
                if (removeBtn) removeBtn.setAttribute('aria-label', `Hapus pilihan ${nomor}`);
            });
        };

        list.addEventListener('click', (event) => {
            const addQuestionBtn = event.target.closest('[data-add-question]');
            if (addQuestionBtn) {
                const tipe = addQuestionBtn.dataset.addQuestion === 'pilihan_ganda' ? 'pilihan_ganda' : 'esai';
                const count = list.querySelectorAll('[data-question-card]').length;
                const card = createQuestionCardElement(tipe, count + 1, hapusIconUrl);
                list.insertBefore(card, actions);
                card.querySelector('[data-question-input]')?.focus();
                return;
            }

            const toggleTypeBtn = event.target.closest('[data-question-type-toggle]');
            if (toggleTypeBtn) {
                const card = toggleTypeBtn.closest('[data-question-card]');
                if (!card) return;

                const nextType = card.dataset.questionType === 'pilihan_ganda' ? 'esai' : 'pilihan_ganda';
                card.dataset.questionType = nextType;
                toggleTypeBtn.textContent = nextType === 'pilihan_ganda' ? 'Pilihan Ganda' : 'Isian';

                const existingWrapper = card.querySelector('[data-options-wrapper]');
                if (nextType === 'pilihan_ganda') {
                    if (existingWrapper) {
                        existingWrapper.classList.remove('hidden');
                    } else {
                        const removeBtn = card.querySelector('[data-question-remove]');
                        const newWrapper = createOptionsWrapperElement(hapusIconUrl);
                        card.insertBefore(newWrapper, removeBtn || null);
                    }
                } else if (existingWrapper) {
                    existingWrapper.classList.add('hidden');
                }
                return;
            }

            const removeQuestionBtn = event.target.closest('[data-question-remove]');
            if (removeQuestionBtn) {
                const card = removeQuestionBtn.closest('[data-question-card]');
                if (!card || card.dataset.questionRequired === 'true') return;

                card.remove();
                renumberQuestions();
                return;
            }

            const addOptionBtn = event.target.closest('[data-option-add]');
            if (addOptionBtn) {
                const wrapper = addOptionBtn.closest('[data-options-wrapper]');
                if (!wrapper) return;

                const count = wrapper.querySelectorAll('[data-option-row]').length;
                const optionRow = createOptionRowElement(count + 1, hapusIconUrl);
                wrapper.insertBefore(optionRow, addOptionBtn);
                optionRow.querySelector('[data-option-input]')?.focus();
                return;
            }

            const removeOptionBtn = event.target.closest('[data-option-remove]');
            if (removeOptionBtn) {
                const wrapper = removeOptionBtn.closest('[data-options-wrapper]');
                const optionRow = removeOptionBtn.closest('[data-option-row]');
                if (!wrapper || !optionRow) return;

                const rows = wrapper.querySelectorAll('[data-option-row]');
                if (rows.length <= 2) {
                    const input = optionRow.querySelector('[data-option-input]');
                    if (input) input.value = '';
                    return;
                }

                optionRow.remove();
                renumberOptions(wrapper);
            }
        });
    }

    /**
     * Mengumpulkan seluruh nilai string tidak kosong dari sebuah daftar dinamis.
     *
     * @param {HTMLElement} root
     * @param {string} name
     * @returns {string[]}
     */
    function collectListValues(root, name) {
        return [...root.querySelectorAll(`[data-list-container="${name}"] [data-list-input]`)]
            .map((input) => input.value.trim())
            .filter((val) => val !== '');
    }

    /**
     * Mengumpulkan daftar pertanyaan untuk payload backend.
     * Kartu pertanyaan ke-2 dst. yang dibiarkan kosong seluruhnya dilewati.
     *
     * @param {HTMLElement} root
     * @returns {Array<{pertanyaan: string, tipe: string, opsi?: string[]}>}
     */
    function collectQuestions(root) {
        const result = [];

        root.querySelectorAll('[data-question-card]').forEach((card, idx) => {
            const tipe = card.dataset.questionType === 'pilihan_ganda' ? 'pilihan_ganda' : 'esai';
            const text = card.querySelector('[data-question-input]')?.value.trim() || '';
            const opsi =
                tipe === 'pilihan_ganda'
                    ? [...card.querySelectorAll('[data-option-input]')]
                          .map((input) => input.value.trim())
                          .filter((val) => val !== '')
                    : [];

            const isFirst = idx === 0 || card.dataset.questionRequired === 'true';
            if (!isFirst && text === '' && opsi.length === 0) {
                return;
            }

            const item = { pertanyaan: text, tipe };
            if (tipe === 'pilihan_ganda') {
                item.opsi = opsi;
            }

            result.push(item);
        });

        return result;
    }

    /**
     * Mengambil nilai mode kerja yang dipilih dengan normalisasi huruf kapital.
     *
     * @param {HTMLElement} root
     * @returns {string}
     */
    function resolveModeKerja(root) {
        const raw = root.querySelector('input[name="tempat_kerja"]:checked')?.value || 'WFO';
        if (raw.toUpperCase() === 'HYBRID') return 'Hybrid';
        if (raw.toUpperCase() === 'WFH') return 'WFH';
        return 'WFO';
    }

    /**
     * Menampilkan atau menyembunyikan pesan error submit form.
     *
     * @param {HTMLElement|null} errorBox
     * @param {string[]} messages
     */
    function renderErrors(errorBox, messages) {
        if (!errorBox) return;

        if (!messages.length) {
            errorBox.classList.add('hidden');
            errorBox.innerHTML = '';
            return;
        }

        const listItems = messages
            .map((msg) => `<li>${window.AppShared.escapeHtml(msg)}</li>`)
            .join('');
        errorBox.innerHTML = `<ul class="list-disc pl-5 space-y-1">${listItems}</ul>`;
        errorBox.classList.remove('hidden');
        errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    /**
     * Mengirim payload lowongan ke endpoint backend.
     *
     * Mode buat memakai POST ke `data-store-url`; mode edit memakai PUT ke
     * `data-update-url`. Pada lowongan terkunci hanya deskripsi dan kuota yang
     * dikirim, karena field inti tidak boleh berubah dan backend menolak payload
     * yang masih memuatnya.
     *
     * @param {HTMLElement} root
     * @param {{terkunci: boolean}} opsi
     */
    function initSubmit(root, { terkunci }) {
        const updateUrl = root.dataset.updateUrl;
        const url = updateUrl || root.dataset.storeUrl;
        const method = updateUrl ? 'PUT' : 'POST';

        const errorBox = document.getElementById('lowongan-form-error');
        const submitButtons = [...root.querySelectorAll('[data-submit-status]')];
        if (!url || !submitButtons.length) return;

        const originalLabels = new Map(submitButtons.map((btn) => [btn, btn.textContent.trim()]));

        const setLoading = (activeBtn, isLoading) => {
            submitButtons.forEach((btn) => {
                btn.disabled = isLoading;
                btn.classList.toggle('opacity-60', isLoading);
                btn.classList.toggle('cursor-not-allowed', isLoading);
                if (!isLoading) {
                    btn.textContent = originalLabels.get(btn) || '';
                }
            });
            if (isLoading && activeBtn) {
                activeBtn.textContent = 'Menyimpan...';
            }
        };

        /**
         * Mengumpulkan isian form menjadi payload backend.
         *
         * @param {string} status
         * @returns {{payload: Object, clientErrors: string[]}}
         */
        const buildPayload = (status) => {
            const deskripsi = document.getElementById('deskripsi')?.value.trim() || '';
            const kuotaRaw = document.getElementById('kuota')?.value.trim() || '';

            // Field inti dibekukan: hanya kirim yang boleh berubah.
            if (terkunci) {
                const clientErrors = [];
                if (!kuotaRaw || Number(kuotaRaw) < 1) clientErrors.push('Kuota siswa minimal 1.');

                return {
                    payload: { deskripsi: deskripsi || null, kuota: Number(kuotaRaw) },
                    clientErrors,
                };
            }

            const posisi = document.getElementById('posisi')?.value.trim() || '';
            // Dropdown Departemen memakai ID unit kerja; backend menurunkan divisi & jadwal.
            const workUnitId = document.getElementById('departemen')?.value || '';
            const lokasiSama = Boolean(root.querySelector('input[name="lokasi_sama"]')?.checked);
            const lokasiCustom = root.querySelector('[data-lokasi-custom]')?.value.trim() || '';
            const tanggalMulai = root.querySelector('[data-date-value="tanggal-mulai"]')?.value || null;
            const tanggalSelesai = root.querySelector('[data-date-value="tanggal-selesai"]')?.value || null;

            const clientErrors = [];
            if (!posisi) clientErrors.push('Posisi PKL wajib diisi.');
            if (!workUnitId) clientErrors.push('Departemen (unit kerja) wajib dipilih.');
            if (!kuotaRaw || Number(kuotaRaw) < 1) clientErrors.push('Kuota siswa minimal 1.');
            if (!lokasiSama && !lokasiCustom) {
                clientErrors.push('Lokasi PKL wajib diisi jika alamat berbeda dari perusahaan.');
            }

            const pertanyaan = collectQuestions(root);
            if (!pertanyaan.length || !pertanyaan[0].pertanyaan) {
                clientErrors.push('Minimal harus mengisi teks Pertanyaan 1.');
            }

            pertanyaan.forEach((item, idx) => {
                if (item.tipe === 'pilihan_ganda' && (!item.opsi || item.opsi.length < 2)) {
                    clientErrors.push(`Pertanyaan ${idx + 1} pilihan ganda minimal memiliki 2 pilihan yang diisi.`);
                }
            });

            return {
                payload: {
                    posisi,
                    work_unit_id: workUnitId ? Number(workUnitId) : null,
                    deskripsi: deskripsi || null,
                    tugas: collectListValues(root, 'tugas'),
                    kualifikasi: collectListValues(root, 'kualifikasi'),
                    kompetensi: [...root.querySelectorAll('input[name="kompetensi[]"]:checked')].map(
                        (el) => el.value
                    ),
                    mode_kerja: resolveModeKerja(root),
                    lokasi: lokasiSama ? null : lokasiCustom,
                    tanggal_mulai: tanggalMulai || null,
                    tanggal_selesai: tanggalSelesai || null,
                    kuota: Number(kuotaRaw),
                    dokumen: [...root.querySelectorAll('input[name="dokumen[]"]:checked')].map(
                        (el) => el.value
                    ),
                    fasilitas: collectListValues(root, 'fasilitas'),
                    pertanyaan,
                    status,
                    is_active: status === 'dibuka',
                },
                clientErrors,
            };
        };

        submitButtons.forEach((button) => {
            button.addEventListener('click', async () => {
                renderErrors(errorBox, []);

                const status = button.dataset.submitStatus === 'draf' ? 'draf' : 'dibuka';
                const { payload, clientErrors } = buildPayload(status);

                if (clientErrors.length) {
                    renderErrors(errorBox, clientErrors);
                    return;
                }

                setLoading(button, true);

                try {
                    const response = await fetch(url, {
                        method,
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': window.AppShared.csrfToken(),
                        },
                        body: JSON.stringify(payload),
                    });

                    const data = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        const serverErrors = data?.errors
                            ? Object.values(data.errors).flat().map(String)
                            : [data?.message || 'Gagal menyimpan lowongan. Periksa kembali isian Anda.'];
                        renderErrors(errorBox, serverErrors);
                        setLoading(button, false);
                        return;
                    }

                    window.location.href =
                        data.redirect_url || root.dataset.redirectUrl || '/dashboard/perusahaan/lowongan';
                } catch {
                    renderErrors(errorBox, ['Terjadi gangguan jaringan saat menghubungi server.']);
                    setLoading(button, false);
                }
            });
        });
    }
})();
