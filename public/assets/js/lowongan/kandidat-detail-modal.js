/**
 * @file kandidat-detail-modal.js
 * @description Buka/tutup modal Detail Kandidat PKL pada halaman Pengajuan PKL.
 * Ikon mata di kolom Aksi jadi pemicunya, tombol Tutup/Kembali/backdrop jadi penutupnya.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('pengajuan-perusahaan');
        const modal = document.getElementById('kandidat-detail-modal');
        if (!root || !modal) return;

        // Posisi scroll sebelum modal dibuka & elemen pemicunya (untuk fokus balik).
        let pemicu = null;

        const buka = (tombol) => {
            pemicu = tombol;

            // Modal selalu dibuka dari atas. Tanpa ini, posisi scroll modal dari
            // pembukaan sebelumnya ikut terbawa dan yang terlihat cuma badan
            // panel yang putih (judulnya sudah lewat di atas viewport).
            modal.scrollTop = 0;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            window.AppShared?.lockScroll?.();

            modal.querySelector('[data-close-kandidat-detail]')?.focus({ preventScroll: true });
        };

        const tutup = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            window.AppShared?.unlockScroll?.();

            // preventScroll: fokus tidak boleh menggeser halaman yang baru dipulihkan.
            pemicu?.focus({ preventScroll: true });
            pemicu = null;
        };

        root.querySelectorAll('[data-kandidat-detail]').forEach((tombol) => {
            tombol.addEventListener('click', () => buka(tombol));
        });

        modal.querySelectorAll('[data-close-kandidat-detail]').forEach((tombol) => {
            tombol.addEventListener('click', tutup);
        });

        // Klik area gelap di luar panel menutup modal; klik di dalam panel tidak.
        modal.addEventListener('click', (event) => {
            if (event.target === modal) tutup();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) tutup();
        });
    });
})();
