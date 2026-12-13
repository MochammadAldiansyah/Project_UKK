/**
 * @file unit-kerja.js
 * @description Interaksi halaman Unit & Jam Kerja: buka/tutup popup, isi form edit
 * dari data tombol, simpan unit (buat/perbarui), nonaktifkan unit, dan simpan
 * jam kerja standar perusahaan.
 *
 * Semua pengiriman memakai JSON + token CSRF agar halaman tidak perlu reload
 * manual ketika endpoint merespons daftar terbaru.
 */

(() => {
    'use strict';

    /** Modal terbuka paling atas, dipakai untuk Escape dan klik backdrop. */
    const terbuka = [];

    const csrf = () => window.AppShared?.csrfToken?.() || '';

    /**
     * Mengirim permintaan JSON.
     *
     * @param {string} url
     * @param {string} method
     * @param {Object|null} body
     * @returns {Promise<Response>}
     */
    const kirim = (url, method, body = null) =>
        fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: body ? JSON.stringify(body) : null,
        });

    /**
     * Menampilkan atau menyembunyikan pesan galat di dalam modal.
     *
     * @param {HTMLElement} modal
     * @param {string[]} messages
     */
    const tampilkanGalat = (modal, messages) => {
        const box = modal.querySelector('[data-unit-form-error], [data-jam-kerja-error]');
        if (!box) return;

        if (!messages.length) {
            box.classList.add('hidden');
            box.textContent = '';
            return;
        }

        box.textContent = messages.join(' ');
        box.classList.remove('hidden');
    };

    /**
     * Membaca pesan galat dari respons API.
     *
     * @param {Object} data
     * @param {string} fallback
     * @returns {string[]}
     */
    const pesanGalat = (data, fallback) =>
        data?.errors ? Object.values(data.errors).flat().map(String) : [data?.message || fallback];

    /**
     * Mengisi field modal edit unit dari data-* pada tombol pemicu.
     *
     * @param {HTMLElement} modal
     * @param {HTMLElement} pemicu
     */
    const isiFormUnit = (modal, pemicu) => {
        const peta = {
            nama: '[data-unit-nama]',
            deskripsi: '[data-unit-deskripsi]',
            pembimbing: '[data-unit-pembimbing]',
            hp: '[data-unit-hp]',
        };

        Object.entries(peta).forEach(([kunci, selector]) => {
            const nilai = pemicu.dataset[`unit${kunci[0].toUpperCase()}${kunci.slice(1)}`];
            if (nilai === undefined) return;

            const field = modal.querySelector(selector);
            if (field) field.value = nilai;
        });

        // ID unit disimpan untuk menentukan URL PUT saat menyimpan.
        modal.dataset.unitId = pemicu.dataset.unitId || '';

        // Jadwal unit ikut diisi agar popup edit dapat mengubah jadwalnya juga.
        const jadwal = {
            jam_masuk_mulai: pemicu.dataset.unitJamMasuk,
            jam_masuk_selesai: pemicu.dataset.unitJamMasukSelesai,
            jam_pulang: pemicu.dataset.unitJamPulang,
            istirahat_mulai: pemicu.dataset.unitIstirahatMulai,
            istirahat_selesai: pemicu.dataset.unitIstirahatSelesai,
        };

        Object.entries(jadwal).forEach(([nama, nilai]) => {
            const field = modal.querySelector(`[data-jam-field="${nama}"]`);
            if (field && nilai !== undefined) field.value = nilai || '';
        });

        const dipilih = (pemicu.dataset.unitHariKerja || '').split(',').filter(Boolean);
        modal.querySelectorAll('[data-hari-kerja]').forEach((checkbox) => {
            if (dipilih.length) checkbox.checked = dipilih.includes(checkbox.value);
        });
    };

    /**
     * Mengisi field modal jam kerja dari data-* pada tombol pemicu.
     *
     * @param {HTMLElement} modal
     * @param {HTMLElement} pemicu
     */
    const isiFormJamKerja = (modal, pemicu) => {
        const mapping = {
            jam_masuk_mulai: 'jamMasukMulai',
            jam_masuk_selesai: 'jamMasukSelesai',
            jam_pulang: 'jamPulang',
            istirahat_mulai: 'jamIstirahatMulai',
            istirahat_selesai: 'jamIstirahatSelesai',
        };

        Object.entries(mapping).forEach(([nama, dataKey]) => {
            const field = modal.querySelector(`[data-jam-field="${nama}"]`);
            const nilai = pemicu.dataset[dataKey];
            if (field && nilai !== undefined) field.value = nilai || '';
        });

        const dipilih = (pemicu.dataset.jamHariKerja || '').split(',').filter(Boolean);
        modal.querySelectorAll('[data-hari-kerja]').forEach((checkbox) => {
            checkbox.checked = dipilih.includes(checkbox.value);
        });
    };

    /**
     * @param {HTMLElement} modal
     * @param {HTMLElement} pemicu
     */
    const buka = (modal, pemicu) => {
        if (modal.id === 'unit-kerja-edit') isiFormUnit(modal, pemicu);
        if (modal.id === 'jam-kerja-edit') isiFormJamKerja(modal, pemicu);

        modal._pemicu = pemicu;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        window.AppShared?.lockScroll?.();
        terbuka.push(modal);

        modal.querySelector('[tabindex="-1"]')?.focus({ preventScroll: true });
    };

    /** @param {HTMLElement} modal */
    const tutup = (modal) => {
        const index = terbuka.lastIndexOf(modal);
        if (index !== -1) terbuka.splice(index, 1);

        modal.classList.add('hidden');
        modal.classList.remove('flex');
        window.AppShared?.unlockScroll?.();

        const pemicu = modal._pemicu;
        modal._pemicu = null;
        pemicu?.focus({ preventScroll: true });
    };

    /**
     * Mengumpulkan isian form unit dari modal.
     *
     * @param {HTMLElement} modal
     * @returns {Object}
     */
    const payloadUnit = (modal) => {
        const payload = {
            nama: modal.querySelector('[data-unit-nama]')?.value.trim() || '',
            deskripsi: modal.querySelector('[data-unit-deskripsi]')?.value.trim() || '',
            pembimbing_nama: modal.querySelector('[data-unit-pembimbing]')?.value.trim() || '',
            pembimbing_hp: modal.querySelector('[data-unit-hp]')?.value.trim() || '',
        };

        // Jadwal hanya ikut dikirim untuk mode edit, karena modal edit memuatnya.
        if (modal.dataset.unitForm === 'edit') {
            const jam = (nama) => modal.querySelector(`[data-jam-field="${nama}"]`)?.value || null;

            Object.assign(payload, {
                jam_masuk_mulai: jam('jam_masuk_mulai'),
                jam_masuk_selesai: jam('jam_masuk_selesai'),
                jam_pulang: jam('jam_pulang'),
                istirahat_mulai: jam('istirahat_mulai'),
                istirahat_selesai: jam('istirahat_selesai'),
                hari_kerja: [...modal.querySelectorAll('[data-hari-kerja]:checked')].map((el) => el.value),
            });
        }

        return payload;
    };

    /**
     * Menyimpan form unit (buat atau perbarui).
     *
     * @param {HTMLElement} modal
     * @param {HTMLButtonElement} button
     */
    const simpanUnit = async (modal, button) => {
        const isEdit = modal.dataset.unitForm === 'edit';
        const url = isEdit
            ? modal.dataset.updateUrlTemplate?.replace('__ID__', modal.dataset.unitId || '')
            : modal.dataset.storeUrl;

        if (!url) return;

        const payload = payloadUnit(modal);
        if (!payload.nama) {
            tampilkanGalat(modal, ['Nama unit kerja wajib diisi.']);
            return;
        }

        button.disabled = true;
        try {
            const response = await kirim(url, isEdit ? 'PUT' : 'POST', payload);
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                tampilkanGalat(modal, pesanGalat(data, 'Gagal menyimpan unit kerja.'));
                button.disabled = false;
                return;
            }

            window.location.reload();
        } catch {
            tampilkanGalat(modal, ['Terjadi gangguan jaringan saat menyimpan unit kerja.']);
            button.disabled = false;
        }
    };

    /**
     * Menonaktifkan unit kerja.
     *
     * @param {HTMLElement} button
     */
    const nonaktifkanUnit = async (button) => {
        const root = document.getElementById('unit-kerja');
        const url = root?.dataset.deleteUrlTemplate?.replace('__ID__', button.dataset.hapusUnit || '');

        if (!url) return;

        button.disabled = true;
        try {
            const response = await kirim(url, 'DELETE');
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                window.alert(pesanGalat(data, 'Gagal menonaktifkan unit kerja.').join(' '));
                button.disabled = false;
                return;
            }

            window.location.reload();
        } catch {
            window.alert('Terjadi gangguan jaringan saat menonaktifkan unit kerja.');
            button.disabled = false;
        }
    };

    /**
     * Menyimpan jam kerja standar perusahaan.
     *
     * @param {HTMLElement} modal
     * @param {HTMLButtonElement} button
     */
    const simpanJamKerja = async (modal, button) => {
        const url = modal.dataset.updateUrl;
        if (!url) return;

        const val = (nama) => modal.querySelector(`[data-jam-field="${nama}"]`)?.value || null;

        const payload = {
            jam_masuk_mulai: val('jam_masuk_mulai'),
            jam_masuk_selesai: val('jam_masuk_selesai'),
            jam_pulang: val('jam_pulang'),
            istirahat_mulai: val('istirahat_mulai'),
            istirahat_selesai: val('istirahat_selesai'),
            hari_kerja: [...modal.querySelectorAll('[data-hari-kerja]:checked')].map((el) => el.value),
        };

        button.disabled = true;
        try {
            const response = await kirim(url, 'PUT', payload);
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                tampilkanGalat(modal, pesanGalat(data, 'Gagal menyimpan jam kerja.'));
                button.disabled = false;
                return;
            }

            window.location.reload();
        } catch {
            tampilkanGalat(modal, ['Terjadi gangguan jaringan saat menyimpan jam kerja.']);
            button.disabled = false;
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.addEventListener('click', (event) => {
            const toggle = event.target.closest('[data-modal-open]');
            if (toggle) {
                const modal = document.getElementById(toggle.dataset.modalOpen);
                if (modal) buka(modal, toggle);
                return;
            }

            const closer = event.target.closest('[data-modal-close]');
            if (closer) tutup(closer.closest('[role="dialog"]'));
        });

        // Tombol simpan di dalam modal.
        document.querySelectorAll('[data-unit-form]').forEach((modal) => {
            modal.querySelector('[data-unit-submit]')?.addEventListener('click', (event) => {
                simpanUnit(modal, event.currentTarget);
            });
        });

        document.querySelectorAll('[data-jam-kerja-form]').forEach((modal) => {
            modal.querySelector('[data-jam-kerja-submit]')?.addEventListener('click', (event) => {
                simpanJamKerja(modal, event.currentTarget);
            });
        });

        // Tombol nonaktifkan pada tiap kartu unit.
        document.querySelectorAll('[data-hapus-unit]').forEach((button) => {
            button.addEventListener('click', () => nonaktifkanUnit(button));
        });

        document.querySelectorAll('[role="dialog"]').forEach((modal) => {
            if (!modal.querySelector('[data-modal-close]')) return;

            modal.addEventListener('click', (event) => {
                if (event.target === modal) tutup(modal);
            });
        });

        document.addEventListener('keydown', (event) => {
            const modal = terbuka.at(-1);
            if (event.key === 'Escape' && modal) tutup(modal);
        });
    });
})();