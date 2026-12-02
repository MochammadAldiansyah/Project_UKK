/**
 * @file jurnal.js
 * @description Interaksi UI modal Buat Laporan Harian PKL (buka/tutup modal, counter karakter, preview nama file).
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const openModalBtn = document.getElementById('btn-open-jurnal-modal');
        const modal = document.getElementById('jurnal-modal');
        const closeModalBtns = document.querySelectorAll('[data-close-jurnal-modal]');
        const form = document.getElementById('jurnal-form');
        const deskripsiInput = document.getElementById('jurnal-deskripsi');
        const charCountEl = document.getElementById('jurnal-char-count');
        const fileInput = document.getElementById('jurnal-bukti');
        const fileNameEl = document.getElementById('jurnal-file-name');

        if (!modal) return;

        const toggleModal = (isOpen) => {
            modal.classList.toggle('hidden', !isOpen);
            modal.classList.toggle('flex', isOpen);
        };

        openModalBtn?.addEventListener('click', () => toggleModal(true));
        closeModalBtns.forEach((btn) => btn.addEventListener('click', () => toggleModal(false)));
        modal.addEventListener('click', (event) => {
            if (event.target === modal) toggleModal(false);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                toggleModal(false);
            }
        });

        deskripsiInput?.addEventListener('input', () => {
            if (charCountEl) {
                charCountEl.textContent = String(deskripsiInput.value.length);
            }
        });

        fileInput?.addEventListener('change', () => {
            if (!fileNameEl) return;
            const file = fileInput.files?.[0];
            fileNameEl.textContent = file ? file.name : 'Ukuran maksimal file 10 MB';
        });

        form?.addEventListener('submit', (event) => {
            event.preventDefault();
            toggleModal(false);
        });
    });
})();
