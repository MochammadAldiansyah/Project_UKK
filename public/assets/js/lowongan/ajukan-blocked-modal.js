/**
 * @file ajukan-blocked-modal.js
 * @description Popup "Kamu sudah memiliki Mitra Aktif" di halaman Detail Lowongan.
 *
 * Siswa yang sudah ditempatkan tetap boleh membuka detail lowongan; hanya tombol
 * "Ajukan PKL" yang ditahan. Tombol itu dirender sebagai link menuju form
 * pengajuan dengan atribut data-ajukan-blocked, jadi di sini cukup cegah
 * navigasinya lalu tampilkan popup.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('mitra-aktif-modal');
        if (!modal) return;

        const panel = modal.querySelector('[data-mitra-aktif-panel]');
        let pemicu = null;

        const buka = (tombol) => {
            pemicu = tombol;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            window.AppShared?.lockScroll?.();
            panel?.focus({ preventScroll: true });
        };

        const tutup = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            window.AppShared?.unlockScroll?.();
            pemicu?.focus({ preventScroll: true });
            pemicu = null;
        };

        // Delegation: tombol bisa dirender ulang, tapi saat ini statis.
        document.addEventListener('click', (event) => {
            const tombol = event.target.closest('[data-ajukan-blocked]');
            if (tombol) {
                event.preventDefault();
                buka(tombol);
                return;
            }

            if (!modal.classList.contains('hidden') && event.target === modal) {
                tutup();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                tutup();
            }
        });
    });
})();