/**
 * @file jurnal/utils.js
 * @description Alias modul jurnal untuk utilitas bersama (AppShared). Siswa dan
 * perusahaan memakai satu implementasi agar tidak ada dua salinan logika.
 */

(() => {
    'use strict';

    const app = (window.JurnalApp = window.JurnalApp || {});
    const shared = (window.AppShared = window.AppShared || {});

    app.csrfToken = function csrfToken() {
        return shared.csrfToken();
    };

    app.escapeHtml = function escapeHtml(value) {
        return shared.escapeHtml(value);
    };

    app.setText = function setText(selector, value) {
        return shared.setText(selector, value);
    };

    /**
     * Memperbarui kontrol paginasi: teks ringkasan, tombol angka, dan prev/next.
     *
     * @param {{current_page:number,last_page:number,total:number,from:number,to:number}} pagination
     * @param {HTMLElement|null} textEl
     * @param {HTMLElement|null} paginationRoot
     * @param {HTMLButtonElement|null} prevBtn
     * @param {HTMLButtonElement|null} nextBtn
     */
    app.renderPagination = function renderPagination(pagination, textEl, paginationRoot, prevBtn, nextBtn) {
        shared.renderPagination(pagination, {
            text: textEl,
            root: paginationRoot,
            prev: prevBtn,
            next: nextBtn,
        });
    };
})();