/**
 * @file dashboard.js
 * @description Interaksi dashboard admin: modal detail perusahaan dan modal
 * alasan penolakan verifikasi.
 *
 * Kedua modal memakai kontrak bersama AppShared.initModals: pemicu memakai
 * `data-modal-open`, perpindahan antar modal memakai `data-modal-ganti`,
 * penutup memakai `data-modal-close`, dan Escape/klik area gelap ditangani
 * engine-nya.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        window.AppShared?.initModals?.();
    });
})();