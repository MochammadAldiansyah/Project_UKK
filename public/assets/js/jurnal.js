/**
 * @file jurnal.js
 * @description Interaksi UI modal Buat Laporan Harian PKL dan modal Detail Laporan Harian.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        initCreateJurnalModal();
        initDetailJurnalModal();
    });

    /** Mengelola modal Buat Laporan Harian PKL (siswa). */
    function initCreateJurnalModal() {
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
    }

    /** Mengelola modal Detail Laporan Harian (siswa & perusahaan). */
    function initDetailJurnalModal() {
        const detailModal = document.getElementById('jurnal-detail-modal');
        const closeDetailBtns = document.querySelectorAll('[data-close-jurnal-detail]');
        const openDetailBtns = document.querySelectorAll('[data-open-jurnal-detail]');

        if (!detailModal) return;

        const tanggalEl = document.getElementById('detail-jurnal-tanggal');
        const namaEl = document.getElementById('detail-jurnal-nama');
        const sekolahEl = document.getElementById('detail-jurnal-sekolah');
        const kegiatanEl = document.getElementById('detail-jurnal-kegiatan');
        const waktuEl = document.getElementById('detail-jurnal-waktu');
        const deskripsiEl = document.getElementById('detail-jurnal-deskripsi');
        const buktiImg = document.getElementById('detail-jurnal-bukti');

        const toggleDetailModal = (isOpen) => {
            detailModal.classList.toggle('hidden', !isOpen);
            detailModal.classList.toggle('flex', isOpen);
        };

        openDetailBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (tanggalEl && btn.dataset.tanggal) tanggalEl.textContent = btn.dataset.tanggal;
                if (namaEl && btn.dataset.nama) namaEl.textContent = btn.dataset.nama;
                if (sekolahEl && btn.dataset.sekolah) sekolahEl.textContent = btn.dataset.sekolah;
                if (kegiatanEl && btn.dataset.kegiatan) kegiatanEl.textContent = btn.dataset.kegiatan;
                if (waktuEl && btn.dataset.waktu) waktuEl.textContent = btn.dataset.waktu;
                if (deskripsiEl && btn.dataset.deskripsi) deskripsiEl.textContent = btn.dataset.deskripsi;
                if (buktiImg && btn.dataset.bukti) buktiImg.src = btn.dataset.bukti;

                toggleDetailModal(true);
            });
        });

        closeDetailBtns.forEach((btn) => btn.addEventListener('click', () => toggleDetailModal(false)));
        detailModal.addEventListener('click', (event) => {
            if (event.target === detailModal) toggleDetailModal(false);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !detailModal.classList.contains('hidden')) {
                toggleDetailModal(false);
            }
        });
    }
})();
