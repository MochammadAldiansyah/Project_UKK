/**
 * @file ajukan-blocked-modal.js
 * @description Popup penahan pengajuan PKL di halaman Detail Lowongan.
 *
 * Dua keadaan memakai partial dan skrip yang sama:
 * 1. `data-ajukan-blocked="mitra-aktif-modal"` — siswa sudah punya mitra aktif.
 * 2. `data-ajukan-blocked="profil-belum-lengkap-modal"` — profil belum lengkap.
 *
 * Hanya tombol "Ajukan PKL" yang ditahan; halaman detail tetap bisa dibaca.
 * Tombol tetap dirender sebagai link supaya tanpa JS pengguna tetap sampai ke
 * form, lalu JS mencegat navigasinya untuk menampilkan popup yang sesuai.
 */

(() => {
    'use strict';

    /** Modal yang sedang terbuka, beserta tombol pemicunya untuk fokus balik. */
    let modalAktif = null;
    let pemicuAktif = null;

    /**
     * Membuka modal yang ditunjuk tombol pemicu.
     *
     * @param {HTMLElement} tombol
     */
    const buka = (tombol) => {
        const modal = document.getElementById(tombol.dataset.ajukanBlocked || '');
        if (!modal) return;

        modalAktif = modal;
        pemicuAktif = tombol;

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        window.AppShared?.lockScroll?.();
        modal.querySelector('[data-blocked-panel]')?.focus({ preventScroll: true });
    };

    /** Menutup modal yang sedang terbuka dan mengembalikan fokus ke pemicunya. */
    const tutup = () => {
        if (!modalAktif) return;

        modalAktif.classList.add('hidden');
        modalAktif.classList.remove('flex');
        window.AppShared?.unlockScroll?.();

        pemicuAktif?.focus({ preventScroll: true });
        modalAktif = null;
        pemicuAktif = null;
    };

    document.addEventListener('click', (event) => {
        const tombol = event.target.closest('[data-ajukan-blocked]');

        if (tombol) {
            event.preventDefault();
            buka(tombol);
            return;
        }

        // Klik area gelap di luar panel menutup modal; klik di dalam panel tidak.
        if (modalAktif && event.target === modalAktif) {
            tutup();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modalAktif) {
            tutup();
        }
    });
})();