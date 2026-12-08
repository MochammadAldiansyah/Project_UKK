/**
 * @file student.js
 * @description Pengelola halaman Absensi Siswa: aksi absen masuk/pulang real-time,
 * pembaruan 4 card ringkasan, tabel riwayat absensi, paginasi AJAX, serta polling otomatis.
 */

(() => {
    'use strict';

    const app = (window.AttendanceApp = window.AttendanceApp || {});

    /**
     * Menginisialisasi logika interaktif real-time pada halaman Absensi Siswa.
     */
    app.initStudentAttendancePage = function initStudentAttendancePage() {
        const root = document.getElementById('siswa-absensi-page');
        if (!root) {
            return;
        }

        const absenBtn = document.getElementById('btn-absen-siswa');
        const alertBox = document.getElementById('siswa-absensi-alert');
        const tbody = document.getElementById('siswa-attendance-tbody');
        const paginationText = document.getElementById('siswa-pagination-text');
        const paginationRoot = document.getElementById('siswa-pagination');
        const prevBtn = document.getElementById('siswa-prev-page');
        const nextBtn = document.getElementById('siswa-next-page');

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
                <span>${app.escapeHtml(message)}</span>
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
        };

        /**
         * Menerapkan payload JSON terbaru ke seluruh bagian halaman siswa.
         *
         * @param {Object} data
         */
        const applyPayload = (data) => {
            updateSummaryCards(data.summary);
            updateAbsenButton(data.buttonState);
            leaveModalApi?.updateLeaveButton(data.leaveButtonState);

            app.renderAttendanceRows({
                tbody,
                rows: data.rows,
                pagination: data.pagination,
                emptyMessage: 'Belum ada data absensi.',
                nameCellClass: 'whitespace-nowrap px-4 py-4',
                dateCellClass: 'whitespace-nowrap px-4 py-4',
            });

            if (data.pagination) {
                const updated = app.renderPaginationControls({
                    pagination: data.pagination,
                    paginationText,
                    paginationRoot,
                    prevBtn,
                    nextBtn,
                });
                currentPage = updated.currentPage;
                lastPage = updated.lastPage;
            }
        };

        const leaveModalApi = app.initStudentLeaveModal?.({
            izinUrl: endpoints.izinUrl,
            onSuccess: applyPayload,
            showAlert,
        });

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

                applyPayload(await response.json());
            } catch {
                // Abaikan error jaringan sementara saat polling
            }
        };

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
                        'X-CSRF-TOKEN': app.getCsrfToken(),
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

        // Tombol angka di-render ulang tiap respons AJAX, jadi pakai delegation.
        paginationRoot?.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-page-number]');
            if (!btn) return;

            const page = Number(btn.dataset.pageNumber);
            if (page && page !== currentPage) {
                fetchStudentData(page);
            }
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

        // Sinkronisasi otomatis setiap 5 detik agar tombol Absen/Izin terupdate real-time
        setInterval(() => {
            if (document.visibilityState === 'visible') {
                fetchStudentData(currentPage);
            }
        }, 5000);
    };
})();
