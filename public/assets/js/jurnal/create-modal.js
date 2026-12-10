/**
 * @file jurnal/create-modal.js
 * @description Modal Buat Laporan Harian PKL (siswa): buka/tutup, hitung karakter,
 * tampilkan nama lampiran, validasi, dan submit laporan ke server.
 */

(() => {
    'use strict';

    const app = (window.JurnalApp = window.JurnalApp || {});

    /** Mengelola modal Buat Laporan Harian PKL (siswa). */
    app.initCreateJurnalModal = function initCreateJurnalModal() {
        const openModalBtn = document.getElementById('btn-open-jurnal-modal');
        const modal = document.getElementById('jurnal-modal');
        const closeModalBtns = document.querySelectorAll('[data-close-jurnal-modal]');
        const form = document.getElementById('jurnal-form');
        const deskripsiInput = document.getElementById('jurnal-deskripsi');
        const charCountEl = document.getElementById('jurnal-char-count');
        const fileInput = document.getElementById('jurnal-bukti');
        const fileNameEl = document.getElementById('jurnal-file-name');
        const formError = document.getElementById('jurnal-form-error');
        const submitBtn = form?.querySelector('button[type="submit"]');

        if (!modal || !form) return;

        const toggleModal = (isOpen) => {
            const sudahTerbuka = !modal.classList.contains('hidden');
            modal.classList.toggle('hidden', !isOpen);
            modal.classList.toggle('flex', isOpen);

            // Hanya kunci/buka scroll saat statusnya benar-benar berubah,
            // supaya penghitung kunci di shared.js tidak dobel.
            if (isOpen && !sudahTerbuka) window.AppShared?.lockScroll?.();
            if (!isOpen && sudahTerbuka) window.AppShared?.unlockScroll?.();

            if (isOpen) {
                setFormError('');
            }
        };

        /**
         * Menampilkan atau menyembunyikan pesan error form jurnal.
         *
         * @param {string} message
         */
        const setFormError = (message = '') => {
            if (!formError) return;

            if (message) {
                formError.textContent = message;
                formError.classList.remove('hidden');
                return;
            }

            formError.textContent = '';
            formError.classList.add('hidden');
        };

        openModalBtn?.addEventListener('click', () => toggleModal(true));
        closeModalBtns.forEach((btn) => btn.addEventListener('click', () => toggleModal(false)));
        modal.addEventListener('click', (event) => {
            if (event.target === modal) toggleModal(false);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                toggleModal(false);
            }
        });

        deskripsiInput?.addEventListener('input', () => {
            if (charCountEl) {
                charCountEl.textContent = String(deskripsiInput.value.length);
            }
        });

        fileInput?.addEventListener('change', () => {
            if (!fileNameEl) return;
            const file = fileInput.files?.[0];
            fileNameEl.textContent = file ? file.name : 'Ukuran maksimal file 10 MB';
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            setFormError('');

            const storeUrl = document.getElementById('jurnal-siswa-page')?.dataset.storeUrl
                || form.getAttribute('action')
                || window.location.href;

            const description = (deskripsiInput?.value || '').trim();
            if (description.length < 10) {
                setFormError('Deskripsi kegiatan minimal 10 karakter.');
                deskripsiInput?.focus();
                return;
            }

            const selectedFile = fileInput?.files?.[0];
            if (selectedFile && selectedFile.size > 10 * 1024 * 1024) {
                setFormError('Ukuran file lampiran maksimal 10 MB.');
                return;
            }

            const previousText = submitBtn?.textContent || 'Kirim Laporan';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Mengirim...';
            }

            try {
                const response = await fetch(storeUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': app.csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    const errors = data.errors || {};
                    const firstError = Object.values(errors).flat?.()?.[0] || data.message;
                    setFormError(firstError || 'Gagal menyimpan laporan jurnal.');
                    return;
                }

                form.reset();
                if (charCountEl) charCountEl.textContent = '0';
                if (fileNameEl) fileNameEl.textContent = 'Ukuran maksimal file 10 MB';
                toggleModal(false);

                // Perbarui tabel & card siswa tanpa reload penuh
                app.applyStudentPayload(data);
                app.showStudentAlert(data.message || 'Laporan jurnal berhasil disimpan.', 'success');
            } catch {
                setFormError('Terjadi kendala jaringan. Silakan coba kembali.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = previousText;
                }
            }
        });
    };
})();
