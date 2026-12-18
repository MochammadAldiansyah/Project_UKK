/**
 * Halaman Kelola Kelas role guru pembimbing.
 *
 * Menangani dua hal saja:
 * 1. Filter pencarian dan status — form dikirim saat Enter ditekan atau status
 *    dipilih, sama seperti halaman Detail Kelas milik sekolah.
 * 2. Popup Detail Siswa — isinya diambil dari server sesuai tombol yang diklik,
 *    sehingga guru selalu melihat siswa yang benar, dan server tetap menolak
 *    siswa di luar kelas yang diampu.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        // ---------------------------------------------------------------- filter
        const filter = document.querySelector('[data-kelas-filter]');

        if (filter) {
            // Memilih status langsung menyaring.
            filter.addEventListener('change', (event) => {
                if (event.target.matches('select')) filter.submit();
            });

            // Pencarian dikirim saat Enter ditekan.
            filter.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' && event.target.matches('input[type="search"]')) {
                    event.preventDefault();
                    filter.submit();
                }
            });
        }

        // ---------------------------------------------------------------- popup detail
        const modal = document.querySelector('[data-siswa-detail]');
        if (!modal) return;

        const { open } = window.AppShared?.initModals?.() || {};

        /** Menulis satu nilai ke elemen ber-`data-siswa-<kunci>`. */
        const isi = (kunci, nilai) => {
            const el = modal.querySelector(`[data-siswa-${kunci}]`);
            if (el) el.textContent = nilai || '-';
        };

        /** Menampilkan/menyembunyikan elemen berdasarkan ada tidaknya nilai. */
        const atur = (kunci, tampil) => {
            const el = modal.querySelector(`[data-siswa-${kunci}]`);
            if (!el) return;

            el.classList.toggle('hidden', !tampil);
            el.classList.toggle('flex', tampil);
        };

        const buka = async (url) => {
            open?.(modal);

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) return;

                const data = await response.json();

                // Identitas
                isi('nama', data.nama);
                isi('sekolah', data.sekolah);
                isi('nisn', data.nisn);
                isi('hp', data.no_hp);
                isi('email', data.email);
                isi('pembimbing', data.pembimbing);
                isi('alamat', data.alamat);
                isi('inisial', data.inisial);

                const kelas = modal.querySelector('[data-siswa-kelas]');
                if (kelas) {
                    kelas.textContent = data.kelas || '';
                    atur('kelas', Boolean(data.kelas));
                }

                const avatar = modal.querySelector('[data-siswa-avatar]');
                if (avatar && data.avatar) {
                    avatar.src = data.avatar;
                    avatar.classList.remove('hidden');
                    atur('inisial', false);
                }

                // Mitra PKL hanya ditampilkan bila benar-benar ada.
                atur('mitra', Boolean(data.punya_mitra));
                if (data.punya_mitra) {
                    isi('mitra-nama', data.perusahaan);
                    isi('mitra-industri', data.perusahaan_industri);
                    isi('mitra-alamat', data.perusahaan_alamat);
                    isi('mitra-kota', data.perusahaan_kota);
                    isi('mitra-provinsi', data.perusahaan_provinsi);
                    isi('mitra-kode-pos', data.perusahaan_kode_pos);
                    isi('mitra-telepon', data.perusahaan_telepon);

                    const logo = modal.querySelector('[data-siswa-mitra-logo]');
                    if (logo && data.perusahaan_logo) {
                        logo.src = data.perusahaan_logo;
                        logo.classList.remove('hidden');
                    }
                }
            } catch {
                // Modal sudah terbuka dengan tanda kosong; tidak ada data yang
                // ditampilkan asal-asalan.
            }
        };

        // Setiap tombol mata membawa alamat detail siswanya sendiri, sehingga
        // siswa yang dibaca adalah siswa pada baris yang diklik.
        document.querySelectorAll('[data-detail-url]').forEach((tombol) => {
            tombol.addEventListener('click', () => buka(tombol.dataset.detailUrl));
        });
    });
})();