/**
 * @file kelas.js
 * @description Halaman Kelola Kelas role sekolah.
 *
 * Tiga hal yang ditangani di sini:
 * 1. Membuka modal "Tambah Kelas" — termasuk saat halaman baru dimuat ulang
 *    karena validasi gagal, supaya isian yang sudah diketik tidak hilang.
 * 2. Menampilkan pratinjau email akun pembimbing saat nama pembimbing diketik.
 * 3. Mengirim form filter begitu pilihan tingkatnya berubah.
 *
 * Email dihitung di server (`EmailPembimbing`), bukan di JavaScript, supaya
 * aturan penamaan nama hanya ada di satu tempat. Permintaannya ditunda sesaat
 * (debounce) agar tidak dikirim pada tiap ketukan tombol.
 */

(() => {
    'use strict';

    /** Jeda sebelum permintaan email dikirim, dalam milidetik. */
    const JEDA_EMAIL = 350;

    document.addEventListener('DOMContentLoaded', () => {
        // Filter tingkat langsung menyaring begitu pilihan diambil. Dropdown
        // pilih memancarkan `change` dari input tersembunyinya, jadi yang
        // didengarkan adalah formnya — penanda itu memang dipasang di form.
        // Kolom pencarian tetap dikirim saat Enter ditekan.
        document.querySelector('[data-kelas-filter]')?.addEventListener('change', (event) => {
            if (event.target.name === 'tingkat') event.currentTarget.submit();
        });

        const modal = document.querySelector('[data-kelas-modal]');
        if (!modal) return;

        // Perilaku buka/tutup modal dipakai bersama halaman lain.
        const { open } = window.AppShared?.initModals?.() || {};

        // Validasi gagal: halaman dimuat ulang dengan pesan galat per kolom, jadi
        // modalnya dibuka kembali agar pengguna bisa langsung memperbaiki isian.
        if (modal.dataset.kelasAdaGalat) {
            open?.(modal);
        }

        const fieldNama = modal.querySelector('[data-kelas-wali]');
        const fieldEmail = modal.querySelector('[data-kelas-email]');
        if (!fieldNama || !fieldEmail) return;

        let jeda = null;

        fieldNama.addEventListener('input', () => {
            window.clearTimeout(jeda);

            const nama = fieldNama.value.trim();

            // Nama kosong cukup ditampilkan sebagai contoh pada placeholder.
            if (nama === '') {
                fieldEmail.value = '';
                return;
            }

            jeda = window.setTimeout(async () => {
                try {
                    const url = `${modal.dataset.emailUrl}?${new URLSearchParams({ wali_nama: nama })}`;
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) return;

                    const data = await response.json();

                    // Jawaban dari ketikan yang sudah tidak relevan diabaikan,
                    // supaya email yang tampil selalu cocok dengan nama terakhir.
                    if (fieldNama.value.trim() !== nama) return;

                    fieldEmail.value = data.email || '';
                } catch {
                    // Pratinjau hanyalah bantuan tampilan; bila jaringan bermasalah
                    // form tetap bisa dikirim dan emailnya dibuat server.
                    fieldEmail.value = '';
                }
            }, JEDA_EMAIL);
        });
    });
})();
