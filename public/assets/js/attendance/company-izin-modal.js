/**
 * @file company-izin-modal.js
 * @description Pop-up detail pengajuan ketidakhadiran (izin/sakit/dispensasi) siswa
 * pada halaman Absensi Perusahaan. Dibuka dengan menekan badge status pada tabel.
 */

(() => {
    'use strict';

    const app = (window.AttendanceApp = window.AttendanceApp || {});

    /**
     * Menginisialisasi modal detail pengajuan izin siswa pada halaman perusahaan.
     */
    app.initCompanyIzinModal = function initCompanyIzinModal() {
        const root = document.getElementById('perusahaan-absensi-page');
        const modal = document.getElementById('izin-detail-modal');

        if (!root || !modal) {
            return;
        }

        const urlTemplate = root.dataset.izinDetailUrlTemplate;
        const closeBtns = modal.querySelectorAll('[data-close-izin-detail]');

        const rentangEl = document.getElementById('detail-izin-rentang');
        const namaEl = document.getElementById('detail-izin-nama');
        const sekolahEl = document.getElementById('detail-izin-sekolah');
        const tanggalMulaiEl = document.getElementById('detail-izin-tanggal-mulai');
        const tanggalSelesaiEl = document.getElementById('detail-izin-tanggal-selesai');
        const waktuEl = document.getElementById('detail-izin-waktu');
        const keteranganEl = document.getElementById('detail-izin-keterangan');
        const lampiranContainer = document.getElementById('detail-izin-lampiran');
        const lampiranKosong = document.getElementById('detail-izin-lampiran-kosong');

        const formatSlashDate = (isoDate) => {
            if (!isoDate || typeof isoDate !== 'string') return '-';
            const parts = isoDate.split('-');
            if (parts.length !== 3) return isoDate;
            return `${parts[2]}/${parts[1]}/${parts[0]}`;
        };

        const toggleModal = (isOpen) => {
            const sudahTerbuka = !modal.classList.contains('hidden');
            modal.classList.toggle('hidden', !isOpen);
            modal.classList.toggle('flex', isOpen);

            // Hanya kunci/buka scroll saat statusnya benar-benar berubah,
            // supaya penghitung kunci di shared.js tidak dobel.
            if (isOpen && !sudahTerbuka) window.AppShared?.lockScroll?.();
            if (!isOpen && sudahTerbuka) window.AppShared?.unlockScroll?.();
        };

        /**
         * Mengosongkan isi modal sebelum memuat data baru.
         */
        const resetModal = () => {
            if (rentangEl) rentangEl.textContent = 'Memuat...';
            if (namaEl) namaEl.textContent = '-';
            if (sekolahEl) sekolahEl.textContent = '-';
            if (tanggalMulaiEl) tanggalMulaiEl.textContent = '-';
            if (tanggalSelesaiEl) tanggalSelesaiEl.textContent = '-';
            if (waktuEl) waktuEl.textContent = '-';
            if (keteranganEl) keteranganEl.textContent = '-';
            if (lampiranContainer) {
                window.AttachmentPreview?.render(lampiranContainer, null, {});
            }
            if (lampiranKosong) {
                lampiranKosong.classList.remove('hidden');
            }
        };

        /**
         * Mengisi modal dengan data detail pengajuan izin.
         *
         * @param {Object} data
         */
        const fillModal = (data) => {
            if (rentangEl) rentangEl.textContent = data.rentang_label || '-';
            if (namaEl) namaEl.textContent = data.nama || '-';
            if (sekolahEl) sekolahEl.textContent = data.sekolah || '-';
            if (tanggalMulaiEl) tanggalMulaiEl.textContent = formatSlashDate(data.tanggal_mulai);
            if (tanggalSelesaiEl) tanggalSelesaiEl.textContent = formatSlashDate(data.tanggal_selesai);
            if (waktuEl) {
                waktuEl.textContent = data.waktu_perizinan || '-';
            }
            if (keteranganEl) keteranganEl.textContent = data.keterangan || '-';

            if (lampiranContainer && lampiranKosong) {
                const hasAttachment = Boolean(data.lampiran_url);

                window.AttachmentPreview?.render(lampiranContainer, data.lampiran_url || null, {});

                lampiranContainer.classList.toggle('hidden', !hasAttachment);
                lampiranKosong.classList.toggle('hidden', hasAttachment);
            }
        };

        /**
         * Menampilkan pesan kegagalan di dalam modal.
         *
         * @param {string} message
         */
        const showError = (message) => {
            if (rentangEl) rentangEl.textContent = '-';
            if (keteranganEl) keteranganEl.textContent = message;
        };

        // Delegasi klik agar badge hasil render ulang tabel (polling) tetap berfungsi.
        document.addEventListener('click', async (event) => {
            const badge = event.target.closest('[data-open-izin-detail]');
            if (!badge || !urlTemplate) {
                return;
            }

            const studentId = badge.dataset.studentId;
            if (!studentId) {
                return;
            }

            // Realtime: pakai tanggal baris, atau tanggal halaman aktif sebagai cadangan
            // bila tabel baru dirender tanpa atribut tanggal.
            const date = badge.dataset.date || root.dataset.currentDate || '';

            resetModal();
            toggleModal(true);

            try {
                const url = new URL(urlTemplate.replace('__ID__', encodeURIComponent(studentId)), window.location.origin);
                if (date) {
                    url.searchParams.set('tanggal', date);
                }

                const response = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    const error = await response.json().catch(() => ({}));
                    showError(error.message || 'Detail pengajuan tidak dapat dimuat.');
                    return;
                }

                fillModal(await response.json());
            } catch {
                showError('Terjadi kendala jaringan. Silakan coba kembali.');
            }
        });

        closeBtns.forEach((btn) => btn.addEventListener('click', () => toggleModal(false)));

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                toggleModal(false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                toggleModal(false);
            }
        });
    };
})();
