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
     * @param {HTMLSelectElement|null} selectEl
     * @param {HTMLButtonElement|null} prevBtn
     * @param {HTMLButtonElement|null} nextBtn
     */
    app.renderPagination = function renderPagination(pagination, textEl, selectEl, prevBtn, nextBtn) {
        const currentPage = Number(pagination.current_page || 1);
        const lastPage = Math.max(1, Number(pagination.last_page || 1));
        const total = Number(pagination.total || 0);

        if (textEl) {
            textEl.textContent = total > 0
                ? `${pagination.from}-${pagination.to} dari ${total} data`
                : '0 dari 0 data';
        }

        if (selectEl) {
            let options = '';
            for (let page = 1; page <= lastPage; page += 1) {
                options += `<option value="${page}" ${page === currentPage ? 'selected' : ''}>${page}</option>`;
            }
            selectEl.innerHTML = options;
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
