/**
 * @file konfirmasi-modal.js
 * @description Confirmation popup for destructive actions on the Lowongan PKL page.
 *
 * Replaces the native window.confirm with a styled modal. Any button carrying
 * data-konfirmasi-* attributes opens it; the copy comes from those attributes
 * so one modal serves every confirmation on the page. The callback receives
 * nothing, so the trigger owns whatever it does on confirm.
 */

(() => {
    'use strict';

    const modal = document.getElementById('konfirmasi-modal');

    /**
     * Opens the confirmation popup.
     *
     * @param {HTMLElement} pemicu Button that opened the popup.
     * @param {() => void} onLanjut Called when the action is confirmed.
     */
    const buka = (pemicu, onLanjut) => {
        const judul = modal.querySelector('[data-konfirmasi-judul]');
        const deskripsi = modal.querySelector('[data-konfirmasi-deskripsi]');
        const lanjut = modal.querySelector('[data-konfirmasi-lanjut]');

        if (judul) judul.textContent = pemicu.dataset.konfirmasiJudul || '';
        if (deskripsi) deskripsi.textContent = pemicu.dataset.konfirmasiDeskripsi || '';
        if (lanjut) lanjut.textContent = pemicu.dataset.konfirmasiLabel || 'Ya, Lanjutkan';

        modal._pemicu = pemicu;
        modal._onLanjut = onLanjut;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        window.AppShared?.lockScroll?.();
        lanjut?.focus({ preventScroll: true });
    };

    const tutup = () => {
        const pemicu = modal._pemicu;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        window.AppShared?.unlockScroll?.();
        modal._pemicu = null;
        modal._onLanjut = null;
        pemicu?.focus({ preventScroll: true });
    };

    /**
     * Wires a trigger button to the popup.
     *
     * @param {HTMLElement} pemicu
     * @param {() => void} onLanjut
     */
    window.AppShared = window.AppShared || {};
    window.AppShared.konfirmasi = (pemicu, onLanjut) => buka(pemicu, onLanjut);

    document.addEventListener('DOMContentLoaded', () => {
        if (!modal) return;

        modal.querySelector('[data-konfirmasi-lanjut]')?.addEventListener('click', () => {
            const onLanjut = modal._onLanjut;
            tutup();
            onLanjut?.();
        });

        modal.querySelector('[data-konfirmasi-batal]')?.addEventListener('click', tutup);

        // Backdrop click and Escape both cancel, matching the other modals.
        modal.addEventListener('click', (event) => {
            if (event.target === modal) tutup();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) tutup();
        });
    });
})();
