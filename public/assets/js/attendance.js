/**
 * @file attendance.js
 * @description Pengelola interaksi real-time untuk halaman Absensi Siswa dan Absensi Perusahaan,
 * meliputi jam digital real-time, aksi tombol absen (masuk/pulang), modal pengajuan izin/sakit,
 * pencarian, filter divisi/status, navigasi tanggal, paginasi AJAX, serta polling otomatis.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        initLiveClock();
        initStudentAttendancePage();
        initCompanyAttendancePage();
    });

    /**
     * Mengambil CSRF token dari meta tag halaman.
     *
     * @returns {string}
     */
    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    /**
     * Melakukan escape HTML untuk mencegah XSS saat merender data dinamis ke DOM.
     *
     * @param {string|number|null|undefined} value
     * @returns {string}
     */
    function escapeHtml(value) {
        if (value === null || value === undefined) {
            return '';
        }

        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    /**
     * Menginisialisasi jam digital real-time berbasis waktu server (WIB / Asia/Jakarta).
     */
    function initLiveClock() {
        const clockElements = document.querySelectorAll('[data-live-clock]');
        if (clockElements.length === 0) {
            return;
        }

        const formatter = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        });

        const dateFormatter = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            weekday: 'long',
            day: '2-digit',
            month: 'long',
            year: 'numeric',
        });

        const updateClocks = () => {
            const now = new Date();
            const timeText = `${formatter.format(now).replace(/\./g, ':')} WIB`;
            const dateText = dateFormatter.format(now);

            clockElements.forEach((el) => {
                el.textContent = timeText;
            });

            document.querySelectorAll('[data-live-date]').forEach((el) => {
                el.textContent = dateText;
            });
        };

        updateClocks();
        setInterval(updateClocks, 1000);
    }

    /**
     * Menginisialisasi logika interaktif real-time pada halaman Absensi Siswa.
     */
    function initStudentAttendancePage() {
        const root = document.getElementById('siswa-absensi-page');
        if (!root) {
            return;
        }

        const absenBtn = document.getElementById('btn-absen-siswa');
        const absenHint = document.getElementById('absen-button-hint');
        const alertBox = document.getElementById('siswa-absensi-alert');
        const tbody = document.getElementById('siswa-attendance-tbody');
        const paginationText = document.getElementById('siswa-pagination-text');
        const pageSelect = document.getElementById('siswa-page-select');
        const prevBtn = document.getElementById('siswa-prev-page');
        const nextBtn = document.getElementById('siswa-next-page');

        // Modal Izin / Sakit / Dispensasi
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

        const endpoints = {
            fetchUrl: root.dataset.fetchUrl,
            storeUrl: root.dataset.storeUrl,
            izinUrl: root.dataset.izinUrl,
        };

        let currentPage = Number(root.dataset.currentPage || 1);
        let lastPage = Number(root.dataset.lastPage || 1);

        /**
         * Menampilkan notifikasi status (sukses atau error) pada halaman siswa.
         *
         * @param {string} message
         * @param {'success'|'error'} type
         */
        const showAlert = (message, type = 'success') => {
            if (!alertBox) {
                return;
            }

            const isSuccess = type === 'success';
            alertBox.className = `rounded-xl border px-4 py-3 text-sm font-medium flex items-center justify-between gap-3 ${
                isSuccess
                    ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                    : 'border-red-200 bg-red-50 text-red-700'
            }`;
            alertBox.innerHTML = `
                <span>${escapeHtml(message)}</span>
                <button type="button" class="text-xs opacity-70 hover:opacity-100" aria-label="Tutup">&times;</button>
            `;
            alertBox.classList.remove('hidden');

            alertBox.querySelector('button')?.addEventListener('click', () => {
                alertBox.classList.add('hidden');
            });
        };

        /**
         * Merender ulang 4 card ringkasan absensi siswa.
         *
         * @param {{total_absensi: number, total_kehadiran: number, total_izin_sakit: number, total_alpha: number}} summary
         */
        const updateSummaryCards = (summary) => {
            if (!summary) {
                return;
            }

            const mapping = {
                total_absensi: `${summary.total_absensi} Kali`,
                total_kehadiran: `${summary.total_kehadiran} Kali`,
                total_izin_sakit: `${summary.total_izin_sakit} Kali`,
                total_alpha: `${summary.total_alpha} Kali`,
            };

            Object.entries(mapping).forEach(([key, text]) => {
                const el = root.querySelector(`[data-stat="${key}"]`);
                if (el) {
                    el.textContent = text;
                }
            });
        };

        /**
         * Memperbarui teks, tampilan, dan status tombol Absen.
         *
         * @param {{action: string, label: string, disabled: boolean, hint: string, button_class: string}} buttonState
         */
        /**
         * Memperbarui status disabled tombol Absen sesuai jadwal masuk & pulang
         * tanpa mengubah tampilan atau label tombol asli.
         *
         * @param {{action: string, disabled: boolean, hint: string}} buttonState
         */
        const updateAbsenButton = (buttonState) => {
            if (!absenBtn || !buttonState) {
                return;
            }

            absenBtn.textContent = 'Absen';
            absenBtn.dataset.action = buttonState.action;
            absenBtn.title = buttonState.hint || '';
            absenBtn.disabled = Boolean(buttonState.disabled);
            absenBtn.className =
                'inline-flex h-10 items-center justify-center whitespace-nowrap rounded-lg bg-[#00df52] px-4 text-xs font-medium text-white transition-all duration-200 hover:brightness-95 disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm';
        };

        /**
         * Merender ulang baris tabel absensi siswa sesuai desain awal.
         *
         * @param {Array<Object>} rows
         * @param {{from: number}} pagination
         */
        const renderRows = (rows, pagination) => {
            if (!tbody) {
                return;
            }

            if (!Array.isArray(rows) || rows.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-[#667182]">Belum ada data absensi.</td>
                    </tr>
                `;
                return;
            }

            const startNumber = Math.max(1, Number(pagination?.from || 1));

            tbody.innerHTML = rows
                .map((row, index) => {
                    const masukHtml = row.jam_masuk
                        ? `<span class="inline-flex w-[84px] justify-center rounded px-3.5 py-1.5 ${escapeHtml(row.jam_masuk_badge_class)}">${escapeHtml(row.jam_masuk)}</span>`
                        : '';

                    const pulangHtml = row.jam_pulang
                        ? `<span class="inline-flex w-[84px] justify-center rounded px-3.5 py-1.5 ${escapeHtml(row.jam_pulang_badge_class)}">${escapeHtml(row.jam_pulang)}</span>`
                        : '';

                    const ket = row.keterangan && row.keterangan !== '-' ? escapeHtml(row.keterangan) : '';

                    return `
                        <tr class="border-b border-[#e7edf5]">
                            <td class="px-4 py-4">${startNumber + index}</td>
                            <td class="whitespace-nowrap px-4 py-4">${escapeHtml(row.name)}</td>
                            <td class="whitespace-nowrap px-4 py-4">${escapeHtml(row.tanggal_formatted)}</td>
                            <td class="px-4 py-4">
                                <span class="inline-flex w-[84px] justify-center rounded px-3.5 py-1.5 ${escapeHtml(row.status_badge_class)}">${escapeHtml(row.status_label)}</span>
                            </td>
                            <td class="px-4 py-4">${masukHtml}</td>
                            <td class="px-4 py-4">${pulangHtml}</td>
                            <td class="px-4 py-4">${ket}</td>
                        </tr>
                    `;
                })
                .join('');
        };

        /**
         * Memperbarui kontrol paginasi pada halaman siswa.
         *
         * @param {{current_page: number, last_page: number, total: number, from: number, to: number}} pagination
         */
        const updatePagination = (pagination) => {
            if (!pagination) {
                return;
            }

            currentPage = Number(pagination.current_page || 1);
            lastPage = Math.max(1, Number(pagination.last_page || 1));

            if (paginationText) {
                paginationText.textContent =
                    pagination.total > 0
                        ? `${pagination.from}-${pagination.to} dari ${pagination.total} data`
                        : '0 dari 0 data';
            }

            if (pageSelect) {
                let options = '';
                for (let page = 1; page <= lastPage; page += 1) {
                    options += `<option value="${page}" ${page === currentPage ? 'selected' : ''}>${page}</option>`;
                }
                pageSelect.innerHTML = options;
            }

            if (prevBtn) {
                prevBtn.disabled = currentPage <= 1;
                prevBtn.classList.toggle('opacity-40', currentPage <= 1);
                prevBtn.classList.toggle('cursor-not-allowed', currentPage <= 1);
            }

            if (nextBtn) {
                nextBtn.disabled = currentPage >= lastPage;
                nextBtn.classList.toggle('opacity-40', currentPage >= lastPage);
                nextBtn.classList.toggle('cursor-not-allowed', currentPage >= lastPage);
            }
        };

        /**
         * Memperbarui status disabled tombol "Buat Izin" jika siswa masih dalam masa izin aktif.
         *
         * @param {{disabled: boolean, hint: string}} leaveButtonState
         */
        const updateLeaveButton = (leaveButtonState) => {
            if (!openLeaveBtn || !leaveButtonState) {
                return;
            }

            openLeaveBtn.disabled = Boolean(leaveButtonState.disabled);
            openLeaveBtn.title = leaveButtonState.hint || '';
        };

        /**
         * Menerapkan payload JSON terbaru ke seluruh bagian halaman siswa.
         *
         * @param {Object} data
         */
        const applyPayload = (data) => {
            updateSummaryCards(data.summary);
            updateAbsenButton(data.buttonState || data.button_state);
            updateLeaveButton(data.leaveButtonState);
            renderRows(data.rows, data.pagination);
            updatePagination(data.pagination);
        };

        /**
         * Mengambil ulang data absensi siswa untuk halaman tertentu secara AJAX.
         *
         * @param {number} page
         */
        const fetchStudentData = async (page = currentPage) => {
            if (!endpoints.fetchUrl) {
                return;
            }

            try {
                const url = new URL(endpoints.fetchUrl, window.location.origin);
                url.searchParams.set('page', String(page));

                const response = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();
                applyPayload(data);
            } catch {
                // Abaikan error jaringan sementara saat polling
            }
        };

        // Klik tombol Absen (Masuk / Pulang)
        absenBtn?.addEventListener('click', async () => {
            if (absenBtn.disabled || !endpoints.storeUrl) {
                return;
            }

            const previousText = absenBtn.textContent;
            absenBtn.disabled = true;
            absenBtn.textContent = 'Memproses...';

            try {
                const response = await fetch(endpoints.storeUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({}),
                });

                const data = await response.json();

                if (!response.ok) {
                    showAlert(data.message || 'Gagal mencatat absensi.', 'error');
                    absenBtn.disabled = false;
                    absenBtn.textContent = previousText;
                    await fetchStudentData(1);
                    return;
                }

                applyPayload(data);
                showAlert(data.message || 'Absensi berhasil dicatat.', 'success');
            } catch {
                showAlert('Terjadi kendala koneksi saat mengirim absensi.', 'error');
                absenBtn.disabled = false;
                absenBtn.textContent = previousText;
            }
        });

        // Nonaktifkan validasi tooltip bawaan browser agar pesan error tampil rapi di bawah textarea
        if (leaveForm) {
            leaveForm.noValidate = true;
        }

        /**
         * Mengembalikan tanggal hari ini sesuai zona waktu Asia/Jakarta (YYYY-MM-DD).
         *
         * @returns {string}
         */
        const getTodayJakartaDate = () => {
            const parts = new Intl.DateTimeFormat('en-CA', {
                timeZone: 'Asia/Jakarta',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
            }).formatToParts(new Date());

            const map = Object.fromEntries(parts.map((part) => [part.type, part.value]));
            return `${map.year}-${map.month}-${map.day}`;
        };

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
            } else {
                leaveReasonError.textContent = '';
                leaveReasonError.classList.add('hidden');
                leaveReasonInput?.classList.remove('border-red-400');
                leaveReasonInput?.classList.add('border-[#dadfe6]');
            }
        };

        /**
         * Memperbarui teks nama file yang dipilih/dijatuhkan pada area lampiran.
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
            leaveFilePrompt.innerHTML = `File dipilih: <span class="font-semibold text-[#4F11F0]">${escapeHtml(file.name)}</span> (${sizeMb} MB)`;
        };

        // Kontrol Modal Buat Izin
        const toggleLeaveModal = (isOpen) => {
            if (!leaveModal) {
                return;
            }

            leaveModal.classList.toggle('hidden', !isOpen);
            leaveModal.classList.toggle('flex', isOpen);

            if (isOpen) {
                const today = getTodayJakartaDate();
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

            if (leaveErrorBox) {
                leaveErrorBox.classList.add('hidden');
                leaveErrorBox.textContent = '';
            }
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
            const val = leaveReasonInput.value.trim();
            if (val.length >= 10) {
                setReasonError('');
            }
        });

        leaveFileInput?.addEventListener('change', () => {
            const selected = leaveFileInput.files?.[0] || null;
            updateSelectedFileDisplay(selected);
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
            if (!endpoints.izinUrl) {
                return;
            }

            if (leaveErrorBox) {
                leaveErrorBox.classList.add('hidden');
                leaveErrorBox.textContent = '';
            }
            setReasonError('');

            // Validasi keterangan di sisi client agar langsung tampil di bawah textarea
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

            // Validasi ukuran file maksimal 10 MB sebelum diunggah
            const selectedFile = leaveFileInput?.files?.[0];
            if (selectedFile && selectedFile.size > 10 * 1024 * 1024) {
                if (leaveErrorBox) {
                    leaveErrorBox.textContent = 'Ukuran file lampiran maksimal 10 MB.';
                    leaveErrorBox.classList.remove('hidden');
                }
                return;
            }

            const formData = new FormData(leaveForm);
            const previousSubmitText = leaveSubmitBtn?.textContent || 'Kirim Izin';

            if (leaveSubmitBtn) {
                leaveSubmitBtn.disabled = true;
                leaveSubmitBtn.textContent = 'Mengirim...';
            }

            try {
                const response = await fetch(endpoints.izinUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });

                const data = await response.json();

                if (!response.ok) {
                    const errors = data.errors || {};
                    if (errors.keterangan && errors.keterangan.length > 0) {
                        setReasonError(errors.keterangan[0]);
                    }

                    const otherErrors = Object.entries(errors)
                        .filter(([field]) => field !== 'keterangan')
                        .flatMap(([, messages]) => messages);

                    if (otherErrors.length > 0 && leaveErrorBox) {
                        leaveErrorBox.textContent = otherErrors[0];
                        leaveErrorBox.classList.remove('hidden');
                    } else if (!errors.keterangan && leaveErrorBox) {
                        leaveErrorBox.textContent = data.message || 'Gagal menyimpan pengajuan.';
                        leaveErrorBox.classList.remove('hidden');
                    }
                    return;
                }

                leaveForm.reset();
                updateSelectedFileDisplay(null);
                setReasonError('');
                toggleLeaveModal(false);
                applyPayload(data);
                showAlert(data.message || 'Pengajuan berhasil disimpan.', 'success');
            } catch {
                if (leaveErrorBox) {
                    leaveErrorBox.textContent = 'Terjadi kendala jaringan. Silakan coba kembali.';
                    leaveErrorBox.classList.remove('hidden');
                }
            } finally {
                if (leaveSubmitBtn) {
                    leaveSubmitBtn.disabled = false;
                    leaveSubmitBtn.textContent = previousSubmitText;
                }
            }
        });

        // Kontrol Paginasi
        pageSelect?.addEventListener('change', () => {
            fetchStudentData(Number(pageSelect.value || 1));
        });

        prevBtn?.addEventListener('click', () => {
            if (currentPage > 1) {
                fetchStudentData(currentPage - 1);
            }
        });

        nextBtn?.addEventListener('click', () => {
            if (currentPage < lastPage) {
                fetchStudentData(currentPage + 1);
            }
        });

        // Sinkronisasi otomatis setiap 5 detik agar tombol Absen otomatis terbuka saat masuk waktu pulang
        setInterval(() => {
            if (document.visibilityState === 'visible') {
                fetchStudentData(currentPage);
            }
        }, 5000);
    }

    /**
     * Menginisialisasi pencarian, filter, navigasi tanggal, paginasi, ekspor,
     * serta polling real-time pada halaman Absensi Perusahaan.
     */
    function initCompanyAttendancePage() {
        const root = document.getElementById('perusahaan-absensi-page');
        if (!root) {
            return;
        }

        const searchInput = document.getElementById('perusahaan-search-input');
        const divisiSelect = document.getElementById('perusahaan-divisi-select');
        const statusSelect = document.getElementById('perusahaan-status-select');
        const prevDateBtn = document.getElementById('perusahaan-prev-date');
        const nextDateBtn = document.getElementById('perusahaan-next-date');
        const datePickerInput = document.getElementById('perusahaan-date-input');
        const datePickerTrigger = document.getElementById('perusahaan-date-trigger');
        const dateDisplay = document.getElementById('perusahaan-date-display');
        const exportBtn = document.getElementById('perusahaan-export-btn');
        const tbody = document.getElementById('perusahaan-attendance-tbody');
        const paginationText = document.getElementById('perusahaan-pagination-text');
        const pageSelect = document.getElementById('perusahaan-page-select');
        const prevPageBtn = document.getElementById('perusahaan-prev-page');
        const nextPageBtn = document.getElementById('perusahaan-next-page');

        const fetchUrl = root.dataset.fetchUrl;
        const exportBaseUrl = root.dataset.exportUrl;

        const state = {
            search: searchInput?.value || '',
            divisi: divisiSelect?.value || 'semua',
            status: statusSelect?.value || 'semua',
            tanggal: datePickerInput?.value || root.dataset.currentDate || '',
            page: Number(root.dataset.currentPage || 1),
            lastPage: Number(root.dataset.lastPage || 1),
            prevDate: root.dataset.prevDate || '',
            nextDate: root.dataset.nextDate || '',
        };

        let debounceTimer = null;

        /**
         * Menyusun query string dari filter aktif saat ini.
         *
         * @param {boolean} includePage
         * @returns {URLSearchParams}
         */
        const buildQueryParams = (includePage = true) => {
            const params = new URLSearchParams();
            if (state.search.trim() !== '') {
                params.set('search', state.search.trim());
            }
            if (state.divisi && state.divisi !== 'semua') {
                params.set('divisi', state.divisi);
            }
            if (state.status && state.status !== 'semua') {
                params.set('status', state.status);
            }
            if (state.tanggal) {
                params.set('tanggal', state.tanggal);
            }
            if (includePage && state.page > 1) {
                params.set('page', String(state.page));
            }
            return params;
        };

        /**
         * Memperbarui href tombol Ekspor Rekap agar sesuai dengan filter aktif.
         */
        const syncExportLink = () => {
            if (!exportBtn || !exportBaseUrl) {
                return;
            }

            const params = buildQueryParams(false);
            const query = params.toString();
            exportBtn.setAttribute('href', query ? `${exportBaseUrl}?${query}` : exportBaseUrl);
        };

        /**
         * Memperbarui 5 card ringkasan statistik perusahaan secara real-time.
         *
         * @param {{total_siswa: number, total_kehadiran: number, belum_absen: number, total_izin_sakit: number, total_alpha: number}} stats
         */
        const updateStatsCards = (stats) => {
            if (!stats) {
                return;
            }

            Object.entries(stats).forEach(([key, value]) => {
                const el = root.querySelector(`[data-company-stat="${key}"]`);
                if (el) {
                    el.textContent = String(value);
                }
            });
        };

        /**
         * Merender ulang baris tabel daftar kehadiran perusahaan.
         *
         * @param {Array<Object>} rows
         * @param {{from: number}} pagination
         */
        const renderTable = (rows, pagination) => {
            if (!tbody) {
                return;
            }

            if (!Array.isArray(rows) || rows.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-[#667182]">Tidak ada data siswa.</td>
                    </tr>
                `;
                return;
            }

            const startNumber = Math.max(1, Number(pagination?.from || 1));

            tbody.innerHTML = rows
                .map((row, index) => {
                    const masukHtml = row.jam_masuk
                        ? `<span class="inline-flex w-[84px] justify-center rounded px-3.5 py-1.5 ${escapeHtml(row.jam_masuk_badge_class)}">${escapeHtml(row.jam_masuk)}</span>`
                        : '';

                    const pulangHtml = row.jam_pulang
                        ? `<span class="inline-flex w-[84px] justify-center rounded px-3.5 py-1.5 ${escapeHtml(row.jam_pulang_badge_class)}">${escapeHtml(row.jam_pulang)}</span>`
                        : '';

                    const ket = row.keterangan && row.keterangan !== '-' ? escapeHtml(row.keterangan) : '';

                    return `
                        <tr class="border-b border-[#e7edf5]">
                            <td class="px-4 py-4">${startNumber + index}</td>
                            <td class="px-4 py-4">${escapeHtml(row.name)}</td>
                            <td class="px-4 py-4">${escapeHtml(row.tanggal_formatted)}</td>
                            <td class="px-4 py-4 text-center">
                                <span class="inline-flex min-w-[84px] justify-center whitespace-nowrap rounded px-3.5 py-1.5 ${escapeHtml(row.status_badge_class)}">${escapeHtml(row.status_label)}</span>
                            </td>
                            <td class="px-4 py-4">${masukHtml}</td>
                            <td class="px-4 py-4">${pulangHtml}</td>
                            <td class="px-4 py-4">${ket}</td>
                        </tr>
                    `;
                })
                .join('');
        };

        /**
         * Memperbarui teks dan kontrol paginasi perusahaan.
         *
         * @param {{current_page: number, last_page: number, total: number, from: number, to: number}} pagination
         */
        const updatePagination = (pagination) => {
            if (!pagination) {
                return;
            }

            state.page = Number(pagination.current_page || 1);
            state.lastPage = Math.max(1, Number(pagination.last_page || 1));

            if (paginationText) {
                paginationText.textContent =
                    pagination.total > 0
                        ? `${pagination.from}-${pagination.to} dari ${pagination.total} data`
                        : '0 dari 0 data';
            }

            if (pageSelect) {
                let options = '';
                for (let page = 1; page <= state.lastPage; page += 1) {
                    options += `<option value="${page}" ${page === state.page ? 'selected' : ''}>${page}</option>`;
                }
                pageSelect.innerHTML = options;
            }

            if (prevPageBtn) {
                prevPageBtn.disabled = state.page <= 1;
                prevPageBtn.classList.toggle('opacity-40', state.page <= 1);
                prevPageBtn.classList.toggle('cursor-not-allowed', state.page <= 1);
            }

            if (nextPageBtn) {
                nextPageBtn.disabled = state.page >= state.lastPage;
                nextPageBtn.classList.toggle('opacity-40', state.page >= state.lastPage);
                nextPageBtn.classList.toggle('cursor-not-allowed', state.page >= state.lastPage);
            }
        };

        /**
         * Mengambil data absensi perusahaan terbaru via AJAX dan memperbarui UI.
         *
         * @param {boolean} pushHistory
         */
        const fetchCompanyData = async (pushHistory = true) => {
            if (!fetchUrl) {
                return;
            }

            const params = buildQueryParams(true);
            const queryString = params.toString();
            const requestUrl = queryString ? `${fetchUrl}?${queryString}` : fetchUrl;

            syncExportLink();

            if (pushHistory) {
                window.history.replaceState(null, '', requestUrl);
            }

            try {
                const response = await fetch(requestUrl, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    return;
                }

                const data = await response.json();
                updateStatsCards(data.stats);
                renderTable(data.rows, data.pagination);
                updatePagination(data.pagination);

                if (data.date_info) {
                    state.tanggal = data.date_info.value;
                    state.prevDate = data.date_info.prev;
                    state.nextDate = data.date_info.next;
                    if (dateDisplay) {
                        dateDisplay.textContent = data.date_info.display;
                    }
                    if (datePickerInput) {
                        datePickerInput.value = data.date_info.value;
                    }
                }
            } catch {
                // Abaikan gangguan jaringan sementara saat polling
            }
        };

        // Pencarian real-time (debounce 300ms)
        searchInput?.addEventListener('input', () => {
            state.search = searchInput.value;
            state.page = 1;
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                fetchCompanyData(true);
            }, 300);
        });

        // Filter Divisi
        divisiSelect?.addEventListener('change', () => {
            state.divisi = divisiSelect.value;
            state.page = 1;
            fetchCompanyData(true);
        });

        // Filter Status
        statusSelect?.addEventListener('change', () => {
            state.status = statusSelect.value;
            state.page = 1;
            fetchCompanyData(true);
        });

        // Navigasi Tanggal
        prevDateBtn?.addEventListener('click', () => {
            if (!state.prevDate) {
                return;
            }
            state.tanggal = state.prevDate;
            state.page = 1;
            fetchCompanyData(true);
        });

        nextDateBtn?.addEventListener('click', () => {
            if (!state.nextDate) {
                return;
            }
            state.tanggal = state.nextDate;
            state.page = 1;
            fetchCompanyData(true);
        });

        datePickerTrigger?.addEventListener('click', () => {
            if (typeof datePickerInput?.showPicker === 'function') {
                datePickerInput.showPicker();
            } else {
                datePickerInput?.click();
            }
        });

        datePickerInput?.addEventListener('change', () => {
            if (!datePickerInput.value) {
                return;
            }
            state.tanggal = datePickerInput.value;
            state.page = 1;
            fetchCompanyData(true);
        });

        // Kontrol Paginasi
        pageSelect?.addEventListener('change', () => {
            state.page = Number(pageSelect.value || 1);
            fetchCompanyData(true);
        });

        prevPageBtn?.addEventListener('click', () => {
            if (state.page > 1) {
                state.page -= 1;
                fetchCompanyData(true);
            }
        });

        nextPageBtn?.addEventListener('click', () => {
            if (state.page < state.lastPage) {
                state.page += 1;
                fetchCompanyData(true);
            }
        });

        syncExportLink();

        // Polling otomatis setiap 4 detik agar absensi siswa muncul secara real-time di halaman perusahaan
        setInterval(() => {
            if (document.visibilityState === 'visible') {
                fetchCompanyData(false);
            }
        }, 4000);
    }
})();
