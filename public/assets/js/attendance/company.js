/**
 * @file company.js
 * @description Pengelola halaman Absensi Perusahaan: pencarian nama, filter divisi & status,
 * navigasi tanggal, ekspor CSV, paginasi AJAX, pembaruan 5 card statistik, serta polling real-time.
 */

(() => {
    'use strict';

    const app = (window.AttendanceApp = window.AttendanceApp || {});

    /**
     * Menginisialisasi pencarian, filter, navigasi tanggal, paginasi, ekspor,
     * serta polling real-time pada halaman Absensi Perusahaan.
     */
    app.initCompanyAttendancePage = function initCompanyAttendancePage() {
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
        const paginationRoot = document.getElementById('perusahaan-pagination');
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

            const query = buildQueryParams(false).toString();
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
         * Mengambil data absensi perusahaan terbaru via AJAX dan memperbarui UI.
         *
         * @param {boolean} pushHistory
         */
        const fetchCompanyData = async (pushHistory = true) => {
            if (!fetchUrl) {
                return;
            }

            const queryString = buildQueryParams(true).toString();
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

                app.renderAttendanceRows({
                    tbody,
                    rows: data.rows,
                    pagination: data.pagination,
                    emptyMessage: 'Tidak ada data siswa.',
                    statusCellClass: 'px-4 py-4 text-center',
                    statusBadgeSizeClass: 'min-w-[84px] whitespace-nowrap',
                    actionCell: true,
                });

                if (data.pagination) {
                    const updated = app.renderPaginationControls({
                        pagination: data.pagination,
                        paginationText,
                        paginationRoot,
                        prevBtn: prevPageBtn,
                        nextBtn: nextPageBtn,
                    });
                    state.page = updated.currentPage;
                    state.lastPage = updated.lastPage;
                }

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

        divisiSelect?.addEventListener('change', () => {
            state.divisi = divisiSelect.value;
            state.page = 1;
            fetchCompanyData(true);
        });

        statusSelect?.addEventListener('change', () => {
            state.status = statusSelect.value;
            state.page = 1;
            fetchCompanyData(true);
        });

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

        // Tombol angka di-render ulang tiap respons AJAX, jadi pakai delegation.
        paginationRoot?.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-page-number]');
            if (!btn) return;

            const page = Number(btn.dataset.pageNumber);
            if (page && page !== state.page) {
                state.page = page;
                fetchCompanyData(true);
            }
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
    };
})();
