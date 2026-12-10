/**
 * @file jurnal/detail-modal.js
 * @description Modal Detail Laporan Harian (siswa & perusahaan): membuka detail dari
 * atribut tombol dan menyegarkan datanya dari endpoint detail.
 */

(() => {
    'use strict';

    const app = (window.JurnalApp = window.JurnalApp || {});

    /** Mengelola modal Detail Laporan Harian (siswa & perusahaan). */
    app.initDetailJurnalModal = function initDetailJurnalModal() {
        const detailModal = document.getElementById('jurnal-detail-modal');
        const closeDetailBtns = document.querySelectorAll('[data-close-jurnal-detail]');

        if (!detailModal) return;

        const tanggalEl = document.getElementById('detail-jurnal-tanggal');
        const namaEl = document.getElementById('detail-jurnal-nama');
        const sekolahEl = document.getElementById('detail-jurnal-sekolah');
        const kegiatanEl = document.getElementById('detail-jurnal-kegiatan');
        const waktuEl = document.getElementById('detail-jurnal-waktu');
        const deskripsiEl = document.getElementById('detail-jurnal-deskripsi');
        const buktiContainer = document.getElementById('detail-jurnal-bukti');

        const toggleDetailModal = (isOpen) => {
            const sudahTerbuka = !detailModal.classList.contains('hidden');
            detailModal.classList.toggle('hidden', !isOpen);
            detailModal.classList.toggle('flex', isOpen);

            // Hanya kunci/buka scroll saat statusnya benar-benar berubah,
            // supaya penghitung kunci di shared.js tidak dobel.
            if (isOpen && !sudahTerbuka) window.AppShared?.lockScroll?.();
            if (!isOpen && sudahTerbuka) window.AppShared?.unlockScroll?.();
        };

        /**
         * Mengisi konten modal detail dari atribut data tombol atau payload JSON.
         *
         * @param {Object} data
         */
        const fillDetailModal = (data) => {
            if (tanggalEl && data.tanggal) tanggalEl.textContent = data.tanggal;
            if (namaEl && data.nama) namaEl.textContent = data.nama;
            if (sekolahEl && data.sekolah) sekolahEl.textContent = data.sekolah;
            if (kegiatanEl && data.kegiatan) kegiatanEl.textContent = data.kegiatan;
            if (waktuEl && data.waktu) waktuEl.textContent = data.waktu;
            if (deskripsiEl && data.deskripsi) deskripsiEl.textContent = data.deskripsi;
            window.AttachmentPreview?.render(buktiContainer, data.bukti || null, {
                emptyMessage: 'Tidak ada lampiran.',
            });
        };

        // Delegasi agar tombol detail hasil render ulang tabel tetap berfungsi.
        document.addEventListener('click', async (event) => {
            const btn = event.target.closest('[data-open-jurnal-detail]');
            if (!btn) return;

            const fromAttributes = {
                tanggal: btn.dataset.tanggal,
                nama: btn.dataset.nama,
                sekolah: btn.dataset.sekolah,
                kegiatan: btn.dataset.kegiatan,
                waktu: btn.dataset.waktu,
                deskripsi: btn.dataset.deskripsi,
                bukti: btn.dataset.bukti,
            };

            fillDetailModal(fromAttributes);
            toggleDetailModal(true);

            const journalId = btn.dataset.jurnalId;
            const page = document.getElementById('jurnal-siswa-page') || document.getElementById('jurnal-perusahaan-page');
            const template = page?.dataset.detailUrlTemplate;
            if (!journalId || !template) return;

            try {
                const response = await fetch(template.replace('__ID__', encodeURIComponent(journalId)), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });

                if (!response.ok) return;

                const data = await response.json();
                fillDetailModal({
                    tanggal: data.tanggal_formatted,
                    nama: data.nama,
                    sekolah: data.sekolah,
                    kegiatan: data.kegiatan,
                    waktu: data.waktu,
                    deskripsi: data.deskripsi,
                    bukti: data.bukti_url,
                });
            } catch {
                // Abaikan gangguan jaringan; modal tetap menampilkan data atribut
            }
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
    };
})();
