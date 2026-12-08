/**
 * @file utils.js
 * @description Utilitas bersama untuk modul absensi: CSRF token, escaping HTML,
 * format tanggal zona waktu Asia/Jakarta, render baris tabel absensi, dan kontrol paginasi.
 */

(() => {
    'use strict';

    const app = (window.AttendanceApp = window.AttendanceApp || {});

    /**
     * Mengambil CSRF token dari meta tag halaman.
     *
     * @returns {string}
     */
    app.getCsrfToken = function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    };

    /**
     * Melakukan escape HTML untuk mencegah XSS saat merender data dinamis ke DOM.
     *
     * @param {string|number|null|undefined} value
     * @returns {string}
     */
    app.escapeHtml = function escapeHtml(value) {
        if (value === null || value === undefined) {
            return '';
        }

        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    /**
     * Mengembalikan tanggal hari ini sesuai zona waktu Asia/Jakarta (YYYY-MM-DD).
     *
     * @returns {string}
     */
    app.getTodayJakartaDate = function getTodayJakartaDate() {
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
     * Status ketidakhadiran yang memiliki izin dan dapat dibuka detailnya.
     *
     * @type {string[]}
     */
    const LEAVE_STATUSES = ['izin', 'sakit', 'dispensasi'];

    /**
     * Merender baris tabel daftar kehadiran untuk halaman siswa maupun perusahaan.
     *
     * Kolom terakhir berisi "Keterangan" pada tabel siswa dan "Aksi" (ikon mata biru
     * untuk membuka detail izin) pada tabel perusahaan.
     *
     * @param {{
     *   tbody: HTMLElement|null,
     *   rows: Array<Object>,
     *   pagination: {from?: number}|undefined,
     *   emptyMessage: string,
     *   nameCellClass?: string,
     *   dateCellClass?: string,
     *   statusCellClass?: string,
     *   statusBadgeSizeClass?: string,
     *   actionCell?: boolean,
     * }} params
     */
    app.renderAttendanceRows = function renderAttendanceRows({
        tbody,
        rows,
        pagination,
        emptyMessage,
        nameCellClass = 'px-4 py-4',
        dateCellClass = 'px-4 py-4',
        statusCellClass = 'px-4 py-4',
        statusBadgeSizeClass = 'w-[84px]',
        actionCell = false,
    }) {
        if (!tbody) {
            return;
        }

        if (!Array.isArray(rows) || rows.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-[#667182]">${app.escapeHtml(emptyMessage)}</td>
                </tr>
            `;
            return;
        }

        const startNumber = Math.max(1, Number(pagination?.from || 1));

        tbody.innerHTML = rows
            .map((row, index) => {
                const masukHtml = row.jam_masuk
                    ? `<span class="inline-flex w-[84px] justify-center rounded px-3.5 py-1.5 ${app.escapeHtml(row.jam_masuk_badge_class)}">${app.escapeHtml(row.jam_masuk)}</span>`
                    : '';

                const pulangHtml = row.jam_pulang
                    ? `<span class="inline-flex w-[84px] justify-center rounded px-3.5 py-1.5 ${app.escapeHtml(row.jam_pulang_badge_class)}">${app.escapeHtml(row.jam_pulang)}</span>`
                    : '';

                const lastCell = actionCell
                    ? app.renderAttendanceActionCell(row)
                    : (row.keterangan && row.keterangan !== '-' ? app.escapeHtml(row.keterangan) : '');

                return `
                    <tr class="border-b border-[#e7edf5]">
                        <td class="px-4 py-4">${startNumber + index}</td>
                        <td class="${nameCellClass}">${app.escapeHtml(row.name)}</td>
                        <td class="${dateCellClass}">${app.escapeHtml(row.tanggal_formatted)}</td>
                        <td class="${statusCellClass}">
                            <span class="inline-flex ${statusBadgeSizeClass} justify-center rounded px-3.5 py-1.5 ${app.escapeHtml(row.status_badge_class)}">${app.escapeHtml(row.status_label)}</span>
                        </td>
                        <td class="px-4 py-4">${masukHtml}</td>
                        <td class="px-4 py-4">${pulangHtml}</td>
                        <td class="px-4 py-4">${lastCell}</td>
                    </tr>
                `;
            })
            .join('');
    };

    /**
     * Merender sel aksi tabel perusahaan: ikon mata biru untuk membuka pop-up izin.
     *
     * Ikon hanya muncul pada baris hasil izin/sakit/dispensasi siswa.
     *
     * @param {Object} row
     * @returns {string}
     */
    app.renderAttendanceActionCell = function renderAttendanceActionCell(row) {
        if (!LEAVE_STATUSES.includes(row.status_key)) {
            return '';
        }

        return `
            <div class="flex justify-center">
                <button type="button"
                    data-open-izin-detail
                    data-student-id="${app.escapeHtml(row.user_id)}"
                    data-date="${app.escapeHtml(row.tanggal_value || '')}"
                    class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                    aria-label="Lihat detail ${app.escapeHtml(row.status_label)}">
                    <img src="/assets/image/jurnal/icon-eye.svg" alt="" class="h-5 w-[22px]" width="22" height="20">
                </button>
            </div>
        `;
    };

    /**
     * Memperbarui teks ringkasan, tombol angka halaman, serta tombol prev/next pada paginasi.
     *
     * Tombol angka `< 1 2 3 >` di-render ulang di dalam `paginationRoot`.
     *
     * @param {{
     *   pagination: {current_page?: number, last_page?: number, total?: number, from?: number, to?: number},
     *   paginationText: HTMLElement|null,
     *   paginationRoot?: HTMLElement|null,
     *   prevBtn: HTMLButtonElement|null,
     *   nextBtn: HTMLButtonElement|null,
     * }} params
     * @returns {{currentPage: number, lastPage: number}}
     */
    app.renderPaginationControls = function renderPaginationControls({
        pagination,
        paginationText,
        paginationRoot,
        prevBtn,
        nextBtn,
    }) {
        const currentPage = Number(pagination?.current_page || 1);
        const lastPage = Math.max(1, Number(pagination?.last_page || 1));
        const total = Number(pagination?.total || 0);

        if (paginationText) {
            paginationText.textContent =
                total > 0
                    ? `${pagination.from}-${pagination.to} dari ${total} data`
                    : '0 dari 0 data';
        }

        if (paginationRoot) {
            const windowSize = 5;
            const start = Math.max(1, Math.min(currentPage - 2, lastPage - windowSize + 1));
            const end = Math.min(lastPage, start + windowSize - 1);

            let html = '';
            for (let page = start; page <= end; page += 1) {
                const active = page === currentPage;
                const classes = active
                    ? 'border-[#2563eb] bg-[#2563eb] text-white'
                    : 'border-[#e0e7f0] bg-white text-[#34445f] hover:bg-[#f8fafd]';

                html += `<button type="button" data-page-number="${page}"${active ? ' aria-current="page"' : ''} class="flex size-9 items-center justify-center rounded-lg border text-[13px] font-semibold leading-[18px] transition-colors ${classes}">${page}</button>`;
            }

            paginationRoot.querySelectorAll('[data-page-number]').forEach((el) => el.remove());
            prevBtn?.insertAdjacentHTML('afterend', html);
        }

        if (prevBtn) {
            const isFirst = currentPage <= 1;
            prevBtn.disabled = isFirst;
            prevBtn.classList.toggle('opacity-40', isFirst);
            prevBtn.classList.toggle('cursor-not-allowed', isFirst);
        }

        if (nextBtn) {
            const isLast = currentPage >= lastPage;
            nextBtn.disabled = isLast;
            nextBtn.classList.toggle('opacity-40', isLast);
            nextBtn.classList.toggle('cursor-not-allowed', isLast);
        }

        return { currentPage, lastPage };
    };
})();
