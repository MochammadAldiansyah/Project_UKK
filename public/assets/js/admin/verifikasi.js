/**
 * @file verifikasi.js
 * @description Modal alasan penolakan pada halaman admin Verifikasi Perusahaan.
 *
 * Satu modal dipakai untuk semua baris: URL form dan nama perusahaan diambil
 * dari atribut `data-*` tombol Tolak yang ditekan, sehingga tidak perlu
 * merender satu modal per perusahaan.
 *
 * Patuh kontrak modal: backdrop transparan, scroll dikunci, fokus kembali ke
 * tombol pemicu saat ditutup.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('tolak-modal');
        if (!modal) return;

        const panel = modal.querySelector('[data-tolak-panel]');
        const nama = modal.querySelector('[data-tolak-nama]');
        const alasan = modal.querySelector('textarea[name="catatan_verifikasi"]');

        let pemicu = null;

        const buka = (tombol) => {
            pemicu = tombol;

            panel?.setAttribute('action', tombol.dataset.url);
            if (nama) nama.textContent = tombol.dataset.nama || 'perusahaan ini';

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            window.AppShared?.lockScroll?.();
            alasan?.focus({ preventScroll: true });
        };

        const tutup = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            window.AppShared?.unlockScroll?.();

            if (alasan) alasan.value = '';

            pemicu?.focus({ preventScroll: true });
            pemicu = null;
        };

        // Event delegation: baris perusahaan dirender ulang oleh paginator.
        document.addEventListener('click', (event) => {
            const tombol = event.target.closest('[data-tolak]');
            if (tombol) buka(tombol);
        });

        modal.querySelector('[data-tolak-batal]')?.addEventListener('click', tutup);

        modal.addEventListener('click', (event) => {
            if (event.target === modal) tutup();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) tutup();
        });
    });
})();