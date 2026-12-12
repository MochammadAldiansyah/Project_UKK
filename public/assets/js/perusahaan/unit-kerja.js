/**
 * @file unit-kerja.js
 * @description Opens the Unit & Jam Kerja popups.
 *
 * Any element carrying data-modal-open="<modal id>" opens that modal; the
 * modal itself closes on its own [data-modal-close] buttons, a backdrop click,
 * or Escape. Scroll is locked through AppShared while any modal is open, and
 * focus goes back to the trigger on close.
 *
 * A unit-kerja-edit trigger may carry data-unit-nama / -deskripsi /
 * -pembimbing / -hp to pre-fill the form; missing values are left as they are
 * in the markup.
 */

(() => {
    'use strict';

    /** Modal terbuka paling atas, dipakai untuk Escape dan klik backdrop. */
    const terbuka = [];

    /**
     * Mengisi field modal edit unit dari data-* pada tombol pemicu.
     *
     * @param {HTMLElement} modal
     * @param {HTMLElement} pemicu
     */
    const isiFormUnit = (modal, pemicu) => {
        const peta = {
            nama: '[data-unit-nama]',
            deskripsi: '[data-unit-deskripsi]',
            pembimbing: '[data-unit-pembimbing]',
            hp: '[data-unit-hp]',
        };

        Object.entries(peta).forEach(([kunci, selector]) => {
            const nilai = pemicu.dataset[`unit${kunci[0].toUpperCase()}${kunci.slice(1)}`];
            if (nilai === undefined) return;

            const field = modal.querySelector(selector);
            if (field) field.value = nilai;
        });
    };

    /**
     * @param {HTMLElement} modal
     * @param {HTMLElement} pemicu
     */
    const buka = (modal, pemicu) => {
        if (modal.id === 'unit-kerja-edit') isiFormUnit(modal, pemicu);

        modal._pemicu = pemicu;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        window.AppShared?.lockScroll?.();
        terbuka.push(modal);

        modal.querySelector('[tabindex="-1"]')?.focus({ preventScroll: true });
    };

    /** @param {HTMLElement} modal */
    const tutup = (modal) => {
        const index = terbuka.lastIndexOf(modal);
        if (index !== -1) terbuka.splice(index, 1);

        modal.classList.add('hidden');
        modal.classList.remove('flex');
        window.AppShared?.unlockScroll?.();

        const pemicu = modal._pemicu;
        modal._pemicu = null;
        pemicu?.focus({ preventScroll: true });
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.addEventListener('click', (event) => {
            const toggle = event.target.closest('[data-modal-open]');
            if (toggle) {
                const modal = document.getElementById(toggle.dataset.modalOpen);
                if (modal) buka(modal, toggle);
                return;
            }

            // Close buttons live inside the modal, so one delegated listener
            // covers every modal on the page.
            const closer = event.target.closest('[data-modal-close]');
            if (closer) tutup(closer.closest('[role="dialog"]'));
        });

        document.querySelectorAll('[role="dialog"]').forEach((modal) => {
            if (!modal.querySelector('[data-modal-close]')) return;

            modal.addEventListener('click', (event) => {
                if (event.target === modal) tutup(modal);
            });
        });

        document.addEventListener('keydown', (event) => {
            const modal = terbuka.at(-1);
            if (event.key === 'Escape' && modal) tutup(modal);
        });
    });
})();
