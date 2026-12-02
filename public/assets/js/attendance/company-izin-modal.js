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
        const divisiEl = document.getElementById('detail-izin-divisi');
        const statusEl = document.getElementById('detail-izin-status');
        const jumlahHariEl = document.getElementById('detail-izin-jumlah-hari');
        const keteranganEl = document.getElementById('detail-izin-keterangan');
        const lampiranImg = document.getElementById('detail-izin-lampiran');
        const lampiranKosong = document.getElementById('detail-izin-lampiran-kosong');

        const toggleModal = (isOpen) => {
            modal.classList.toggle('hidden', !isOpen);
            modal.classList.toggle('flex', isOpen);
        };

        /**
         * Mengosongkan isi modal sebelum memuat data baru.
         */
        const resetModal = () => {
            if (rentangEl) rentangEl.textContent = 'Memuat...';
            if (namaEl) namaEl.textContent = '-';
            if (sekolahEl) sekolahEl.textContent = '-';
            if (divisiEl) divisiEl.textContent = '-';
            if (statusEl) statusEl.textContent = '-';
            if (jumlahHariEl) jumlahHariEl.textContent = '-';
            if (keteranganEl) keteranganEl.textContent = '-';
            if (lampiranImg) {
                lampiranImg.removeAttribute('src');
                lampiranImg.classList.add('hidden');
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
            if (divisiEl) divisiEl.textContent = data.divisi || '-';
            if (statusEl) {
                statusEl.textContent = data.status_label || '-';
                statusEl.className = `inline-flex justify-center rounded px-3.5 py-1.5 ${data.status_badge_class || 'bg-[#fff7e6] text-[#cc8b00]'}`;
            }
            if (jumlahHariEl) {
                jumlahHariEl.textContent = data.jumlah_hari ? `${data.jumlah_hari} hari` : '-';
            }
            if (keteranganEl) keteranganEl.textContent = data.keterangan || '-';

            if (lampiranImg && lampiranKosong) {
                if (data.lampiran_url) {
                    lampiranImg.src = data.lampiran_url;
                    lampiranImg.classList.remove('hidden');
                    lampiranKosong.classList.add('hidden');
                } else {
                    lampiranImg.removeAttribute('src');
                    lampiranImg.classList.add('hidden');
                    lampiranKosong.classList.remove('hidden');
                }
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
