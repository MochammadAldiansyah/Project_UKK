/**
 * @file student-leave-modal.js
 * @description Pengelola pop-up/modal Buat Izin Ketidakhadiran PKL (Sakit, Izin, Dispensasi Sekolah),
 * mencakup rentang tanggal, validasi keterangan inline, drag-and-drop lampiran, serta submit FormData.
 */

(() => {
    'use strict';

    const app = (window.AttendanceApp = window.AttendanceApp || {});

    /**
     * Menginisialisasi modal pengajuan izin siswa dan mengembalikan kontrol pembaruan tombol.
     *
     * @param {{
     *   izinUrl: string|undefined,
     *   onSuccess: (data: Object) => void,
     *   showAlert: (message: string, type?: 'success'|'error') => void,
     * }} options
     * @returns {{updateLeaveButton: (leaveButtonState: {disabled: boolean, hint: string}|undefined) => void}}
     */
    app.initStudentLeaveModal = function initStudentLeaveModal({ izinUrl, onSuccess, showAlert }) {
        const openLeaveBtn = document.getElementById('btn-open-izin-modal');
        const leaveModal = document.getElementById('izin-modal');
        const closeLeaveBtns = document.querySelectorAll('[data-close-izin-modal]');
        const leaveForm = document.getElementById('izin-form');
        const leaveSubmitBtn = document.getElementById('btn-submit-izin');
        const leaveErrorBox = document.getElementById('izin-form-error');
        const leaveStartDate = document.getElementById('izin-tanggal-mulai');
        const leaveEndDate = document.getElementById('izin-tanggal-selesai');
        const leaveReasonInput = document.getElementById('izin-keterangan');
        const leaveReasonError = document.getElementById('izin-keterangan-error');
        const leaveFileInput = document.getElementById('izin-lampiran');
        const leaveFileLabel = leaveFileInput?.closest('label');
        const leaveFilePrompt = leaveFileLabel?.querySelector('span.text-xs');
        const defaultFilePromptHtml = leaveFilePrompt?.innerHTML || '';

        // Nonaktifkan tooltip validasi bawaan browser agar pesan error tampil rapi di bawah textarea
        if (leaveForm) {
            leaveForm.noValidate = true;
        }

        /**
         * Menampilkan atau menyembunyikan pesan error inline di bawah input keterangan.
         *
         * @param {string} message
         */
        const setReasonError = (message = '') => {
            if (!leaveReasonError) {
                return;
            }

            if (message) {
                leaveReasonError.textContent = message;
                leaveReasonError.classList.remove('hidden');
                leaveReasonInput?.classList.add('border-red-400');
                leaveReasonInput?.classList.remove('border-[#dadfe6]');
                return;
            }

            leaveReasonError.textContent = '';
            leaveReasonError.classList.add('hidden');
            leaveReasonInput?.classList.remove('border-red-400');
            leaveReasonInput?.classList.add('border-[#dadfe6]');
        };

        /**
         * Menampilkan atau menyembunyikan pesan error umum pada bagian atas form modal.
         *
         * @param {string} message
         */
        const setFormError = (message = '') => {
            if (!leaveErrorBox) {
                return;
            }

            if (message) {
                leaveErrorBox.textContent = message;
                leaveErrorBox.classList.remove('hidden');
                return;
            }

            leaveErrorBox.textContent = '';
            leaveErrorBox.classList.add('hidden');
        };

        /**
         * Memperbarui label nama file yang dipilih atau dijatuhkan pada area lampiran.
         *
         * @param {File|null} file
         */
        const updateSelectedFileDisplay = (file) => {
            if (!leaveFilePrompt) {
                return;
            }

            if (!file) {
                leaveFilePrompt.innerHTML = defaultFilePromptHtml;
                return;
            }

            const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
            leaveFilePrompt.innerHTML =
                `File dipilih: <span class="font-semibold text-[#4F11F0]">${app.escapeHtml(file.name)}</span> (${sizeMb} MB)`;
        };

        /**
         * Membuka atau menutup modal pengajuan izin dan mereset state error sebelumnya.
         *
         * @param {boolean} isOpen
         */
        const toggleLeaveModal = (isOpen) => {
            if (!leaveModal) {
                return;
            }

            const sudahTerbuka = !leaveModal.classList.contains('hidden');
            leaveModal.classList.toggle('hidden', !isOpen);
            leaveModal.classList.toggle('flex', isOpen);

            // Hanya kunci/buka scroll saat statusnya benar-benar berubah,
            // supaya penghitung kunci di shared.js tidak dobel.
            if (isOpen && !sudahTerbuka) window.AppShared?.lockScroll?.();
            if (!isOpen && sudahTerbuka) window.AppShared?.unlockScroll?.();

            if (isOpen) {
                const today = app.getTodayJakartaDate();
                if (leaveStartDate && !leaveStartDate.value) {
                    leaveStartDate.value = today;
                }
                if (leaveEndDate) {
                    const baseStart = leaveStartDate?.value || today;
                    leaveEndDate.min = baseStart;
                    if (!leaveEndDate.value || leaveEndDate.value < baseStart) {
                        leaveEndDate.value = baseStart;
                    }
                }
            }

            setFormError('');
            setReasonError('');
        };

        openLeaveBtn?.addEventListener('click', () => {
            if (openLeaveBtn.disabled) {
                return;
            }
            toggleLeaveModal(true);
        });

        closeLeaveBtns.forEach((btn) => btn.addEventListener('click', () => toggleLeaveModal(false)));

        leaveModal?.addEventListener('click', (event) => {
            if (event.target === leaveModal) {
                toggleLeaveModal(false);
            }
        });

        leaveStartDate?.addEventListener('change', () => {
            if (!leaveEndDate || !leaveStartDate.value) {
                return;
            }

            leaveEndDate.min = leaveStartDate.value;
            if (!leaveEndDate.value || leaveEndDate.value < leaveStartDate.value) {
                leaveEndDate.value = leaveStartDate.value;
            }
        });

        leaveReasonInput?.addEventListener('input', () => {
            if (leaveReasonInput.value.trim().length >= 10) {
                setReasonError('');
            }
        });

        leaveFileInput?.addEventListener('change', () => {
            updateSelectedFileDisplay(leaveFileInput.files?.[0] || null);
        });

        if (leaveFileLabel && leaveFileInput) {
            ['dragenter', 'dragover'].forEach((eventName) => {
                leaveFileLabel.addEventListener(eventName, (event) => {
                    event.preventDefault();
                    leaveFileLabel.classList.add('border-[#4F11F0]', 'bg-slate-50/50');
                });
            });

            ['dragleave', 'drop'].forEach((eventName) => {
                leaveFileLabel.addEventListener(eventName, (event) => {
                    event.preventDefault();
                    leaveFileLabel.classList.remove('border-[#4F11F0]', 'bg-slate-50/50');
                });
            });

            leaveFileLabel.addEventListener('drop', (event) => {
                const droppedFiles = event.dataTransfer?.files;
                if (droppedFiles && droppedFiles.length > 0) {
                    const transfer = new DataTransfer();
                    transfer.items.add(droppedFiles[0]);
                    leaveFileInput.files = transfer.files;
                    updateSelectedFileDisplay(droppedFiles[0]);
                }
            });
        }

        leaveForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!izinUrl) {
                return;
            }

            setFormError('');
            setReasonError('');

            const reasonText = (leaveReasonInput?.value || '').trim();
            if (reasonText.length === 0) {
                setReasonError('Alasan/keterangan wajib diisi agar pengajuan dapat diproses.');
                leaveReasonInput?.focus();
                return;
            }
            if (reasonText.length < 10) {
                setReasonError('Keterangan terlalu singkat, mohon jelaskan minimal 10 karakter.');
                leaveReasonInput?.focus();
                return;
            }

            const selectedFile = leaveFileInput?.files?.[0];
            if (selectedFile && selectedFile.size > 10 * 1024 * 1024) {
                setFormError('Ukuran file lampiran maksimal 10 MB.');
                return;
            }

            const formData = new FormData(leaveForm);
            const previousSubmitText = leaveSubmitBtn?.textContent || 'Kirim Izin';

            if (leaveSubmitBtn) {
                leaveSubmitBtn.disabled = true;
                leaveSubmitBtn.textContent = 'Mengirim...';
            }

            try {
                const response = await fetch(izinUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': app.getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });

                const data = await response.json();

                if (!response.ok) {
                    const errors = data.errors || {};
                    if (errors.keterangan?.length > 0) {
                        setReasonError(errors.keterangan[0]);
                    }

                    const otherErrors = Object.entries(errors)
                        .filter(([field]) => field !== 'keterangan')
                        .flatMap(([, messages]) => messages);

                    if (otherErrors.length > 0) {
                        setFormError(otherErrors[0]);
                    } else if (!errors.keterangan) {
                        setFormError(data.message || 'Gagal menyimpan pengajuan.');
                    }
                    return;
                }

                leaveForm.reset();
                updateSelectedFileDisplay(null);
                setReasonError('');
                toggleLeaveModal(false);
                onSuccess(data);
                showAlert(data.message || 'Pengajuan berhasil disimpan.', 'success');
            } catch {
                setFormError('Terjadi kendala jaringan. Silakan coba kembali.');
            } finally {
                if (leaveSubmitBtn) {
                    leaveSubmitBtn.disabled = false;
                    leaveSubmitBtn.textContent = previousSubmitText;
                }
            }
        });

        return {
            /**
             * Memperbarui status disabled tombol "Buat Izin" jika siswa masih dalam masa izin aktif.
             *
             * @param {{disabled: boolean, hint: string}|undefined} leaveButtonState
             */
            updateLeaveButton(leaveButtonState) {
                if (!openLeaveBtn || !leaveButtonState) {
                    return;
                }

                openLeaveBtn.disabled = Boolean(leaveButtonState.disabled);
                openLeaveBtn.title = leaveButtonState.hint || '';
            },
        };
    };
})();
