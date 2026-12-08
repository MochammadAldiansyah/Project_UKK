/**
 * @file jurnal/utils.js
 * @description Utilitas bersama modul jurnal: token CSRF, escape HTML,
 * penulisan teks elemen, dan kontrol paginasi.
 */

(() => {
    'use strict';

    const app = (window.JurnalApp = window.JurnalApp || {});

    /**
     * Mengambil token CSRF dari meta tag halaman.
     *
     * @returns {string}
     */
    app.csrfToken = function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    };

    /**
     * Melakukan escape HTML untuk mencegah XSS saat merender data dinamis.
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
     * Mengatur textContent sebuah elemen berdasarkan selector.
     *
     * @param {string} selector
     * @param {string|number} value
     */
    app.setText = function setText(selector, value) {
        const el = document.querySelector(selector);
        if (el) el.textContent = String(value);
    };

    /**
     * Memperbarui kontrol paginasi (teks, dropdown halaman, tombol prev/next).
     *
     * @param {{current_page:number,last_page:number,total:number,from:number,to:number}} pagination
     * @param {HTMLElement|null} textEl
     * @param {HTMLElement|null} paginationRoot Container tombol angka (gaya Detail Perusahaan)
     * @param {HTMLButtonElement|null} prevBtn
     * @param {HTMLButtonElement|null} nextBtn
     */
    app.renderPagination = function renderPagination(pagination, textEl, paginationRoot, prevBtn, nextBtn) {
        const currentPage = Number(pagination.current_page || 1);
        const lastPage = Math.max(1, Number(pagination.last_page || 1));
        const total = Number(pagination.total || 0);

        if (textEl) {
            textEl.textContent = total > 0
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
    };
})();
