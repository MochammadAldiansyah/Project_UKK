/**
 * @file jurnal/company.js
 * @description Halaman jurnal perusahaan: card statistik, pencarian nama, navigasi
 * tanggal, paginasi, ekspor, dan tabel jurnal dengan polling real-time.
 */

(() => {
    'use strict';

    const app = (window.JurnalApp = window.JurnalApp || {});

    /**
     * Menginisialisasi halaman jurnal perusahaan bila elemen root tersedia.
     */
    app.initCompanyJurnalPage = function initCompanyJurnalPage() {
        const root = document.getElementById('jurnal-perusahaan-page');
        if (!root || !root.dataset.fetchUrl) return;

        const searchInput = document.getElementById('jurnal-search-input');
        const prevDateBtn = document.getElementById('jurnal-prev-date');
        const nextDateBtn = document.getElementById('jurnal-next-date');
        const dateInput = document.getElementById('jurnal-date-input');
        const dateTrigger = document.getElementById('jurnal-date-trigger');
        const dateDisplay = document.getElementById('jurnal-date-display');
        const exportBtn = document.getElementById('jurnal-export-btn');
        const paginationText = document.getElementById('jurnal-pagination-text');
        const paginationRoot = document.getElementById('jurnal-pagination');
        const prevPageBtn = document.getElementById('jurnal-prev-page');
        const nextPageBtn = document.getElementById('jurnal-next-page');

        const state = {
            fetchUrl: root.dataset.fetchUrl,
            exportUrl: root.dataset.exportUrl,
            search: searchInput?.value || '',
            tanggal: dateInput?.value || root.dataset.currentDate || '',
            page: Number(root.dataset.currentPage || 1),
            lastPage: Number(root.dataset.lastPage || 1),
            prevDate: root.dataset.prevDate || '',
            nextDate: root.dataset.nextDate || '',
        };

        let debounceTimer = null;

        /** Menyusun query string dari filter aktif. */
        const buildParams = (includePage = true) => {
            const params = new URLSearchParams();
            if (state.search.trim() !== '') params.set('search', state.search.trim());
            if (state.tanggal) params.set('tanggal', state.tanggal);
            if (includePage && state.page > 1) params.set('page', String(state.page));
            return params;
        };

        /** Menyinkronkan href tombol ekspor agar sesuai filter aktif. */
        const syncExportLink = () => {
            if (!exportBtn || !state.exportUrl) return;
            const query = buildParams(false).toString();
            exportBtn.setAttribute('href', query ? `${state.exportUrl}?${query}` : state.exportUrl);
        };

        /** Mengambil data jurnal perusahaan terbaru dan memperbarui UI. */
        const fetchCompanyData = async (pushHistory = true) => {
            const query = buildParams(true).toString();
            const requestUrl = query ? `${state.fetchUrl}?${query}` : state.fetchUrl;

            syncExportLink();
            if (pushHistory) window.history.replaceState(null, '', requestUrl);

            try {
                const response = await fetch(requestUrl, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!response.ok) return;

                const data = await response.json();

                if (data.stats) {
                    Object.entries(data.stats).forEach(([key, value]) => {
                        app.setText(`[data-company-jurnal-stat="${key}"]`, value);
                    });
                }

                if (data.pagination) {
                    app.companyPagination = data.pagination;
                }

                app.renderCompanyTable(data.rows || []);

                if (data.pagination) {
                    app.renderPagination(data.pagination, paginationText, paginationRoot, prevPageBtn, nextPageBtn);
                    state.page = Number(data.pagination.current_page || 1);
                    state.lastPage = Math.max(1, Number(data.pagination.last_page || 1));
                }

                if (data.date_info) {
                    state.tanggal = data.date_info.value;
                    state.prevDate = data.date_info.prev;
                    state.nextDate = data.date_info.next;
                    if (dateDisplay) dateDisplay.textContent = data.date_info.display;
                    if (dateInput) dateInput.value = data.date_info.value;
                }
            } catch {
                // Abaikan gangguan jaringan sementara
            }
        };

        searchInput?.addEventListener('input', () => {
            state.search = searchInput.value;
            state.page = 1;
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => fetchCompanyData(true), 300);
        });

        prevDateBtn?.addEventListener('click', () => {
            if (!state.prevDate) return;
            state.tanggal = state.prevDate;
            state.page = 1;
            fetchCompanyData(true);
        });

        nextDateBtn?.addEventListener('click', () => {
            if (!state.nextDate) return;
            state.tanggal = state.nextDate;
            state.page = 1;
            fetchCompanyData(true);
        });

        dateTrigger?.addEventListener('click', () => {
            if (typeof dateInput?.showPicker === 'function') {
                dateInput.showPicker();
            } else {
                dateInput?.click();
            }
        });

        dateInput?.addEventListener('change', () => {
            if (!dateInput.value) return;
            state.tanggal = dateInput.value;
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

        setInterval(() => {
            if (document.visibilityState === 'visible') {
                fetchCompanyData(false);
            }
        }, 4000);
    };

    /**
     * Merender baris tabel jurnal perusahaan.
     *
     * @param {Array<Object>} rows
     */
    app.renderCompanyTable = function renderCompanyTable(rows) {
        const tbody = document.querySelector('#jurnal-perusahaan-page table tbody');
        if (!tbody) return;

        if (rows.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-[#667182]">Belum ada jurnal siswa.</td>
                </tr>
            `;
            return;
        }

        const pageStart = Number(app.companyPagination?.from || 0);

        tbody.innerHTML = rows.map((row, index) => {
            const bukti = row.bukti_url
                ? `<img src="${app.escapeHtml(row.bukti_url)}" alt="Bukti jurnal ${app.escapeHtml(row.kegiatan)}"
                        class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">`
                : '';

            return `
                <tr class="divide-x divide-[#e7edf5]">
                    <td class="px-4 py-4">${pageStart > 0 ? pageStart + index : index + 1}</td>
                    <td class="whitespace-nowrap px-4 py-4">${app.escapeHtml(row.nama)}</td>
                    <td class="whitespace-nowrap px-4 py-4">${app.escapeHtml(row.waktu)}</td>
                    <td class="whitespace-nowrap px-4 py-4">${app.escapeHtml(row.kegiatan)}</td>
                    <td class="px-4 py-4">${bukti}</td>
                    <td class="px-4 py-4">
                        <div class="flex justify-center">
                            <button type="button"
                                data-open-jurnal-detail
                                data-jurnal-id="${app.escapeHtml(row.id)}"
                                data-tanggal="${app.escapeHtml(row.tanggal_formatted)}"
                                data-nama="${app.escapeHtml(row.nama)}"
                                data-sekolah="${app.escapeHtml(row.sekolah)}"
                                data-kegiatan="${app.escapeHtml(row.kegiatan)}"
                                data-waktu="${app.escapeHtml(row.waktu)}"
                                data-deskripsi="${app.escapeHtml(row.deskripsi)}"
                                data-bukti="${app.escapeHtml(row.bukti_url || '')}"
                                class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                aria-label="Lihat jurnal ${app.escapeHtml(row.kegiatan)}">
                                <img src="/assets/image/jurnal/icon-eye.svg" alt="" class="h-5 w-[22px]" width="22" height="20">
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    };
})();
