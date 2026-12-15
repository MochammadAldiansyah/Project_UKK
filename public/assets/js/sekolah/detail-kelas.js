/**
 * @file detail-kelas.js
 * @description Halaman Detail Kelas role sekolah.
 *
 * Tiga hal yang ditangani di sini:
 * 1. Menyalakan modal "Detail Kelas" dan "Detail Pembimbing" lewat kontrak
 *    bersama `AppShared.initModals`.
 * 2. Mengirim form filter begitu pilihan statusnya diambil atau pencarian
 *    ditekan Enter, sama seperti halaman Kelola Kelas.
 * 3. Menanggapi menu aksi per baris tabel (Edit / Reset Sandi / Hapus Siswa /
 *    Detail). Barunya masih sebatas memberi tahu pengguna: aksi ubah dan hapus
 *    data siswa belum punya endpoint-nya, jadi sengaja tidak dibuat agar tidak
 *    ada tombol yang terlihat berfungsi padahal tidak.
 *
 * Menu aksinya sendiri memakai komponen dropdown bersama
 * (`AppShared.initPilih`), yang memancarkan event `pilih` dari tombol pemicunya.
 */

(() => {
    'use strict';

    /**
     * Isi modal "Edit Siswa" dengan data baris yang menunya dipilih, lalu buka.
     *
     * Nama dan NISN dibaca dari atribut `data-*` barisnya, bukan dari teks
     * selnya: sel NISN menampilkan "-" bila kosong, sedangkan isian modal harus
     * benar-benar kosong supaya pengguna tahu belum ada nilainya.
     *
     * @param {HTMLElement} baris  wadah `[data-siswa-aksi]` pada baris tabel
     */
    const editSiswa = (baris) => {
        const modal = document.getElementById('edit-siswa-modal');
        if (!modal) return;

        modal.querySelector('[data-siswa-edit-nama]').value = baris.dataset.nama ?? '';
        modal.querySelector('[data-siswa-edit-nisn]').value = baris.dataset.nisn ?? '';

        window.AppShared?.initModals?.()?.open(modal);
    };

    /**
     * Buka konfirmasi hapus siswa.
     *
     * Judul dan deskripsinya generik (tidak menyebut nama), jadi tidak ada data
     * baris yang perlu disalin ke modalnya.
     */
    const hapusSiswa = () => {
        window.AppShared?.initModals?.()?.open(document.getElementById('hapus-siswa-modal'));
    };

    document.addEventListener('DOMContentLoaded', () => {
        // Modal "Detail Kelas" dan "Detail Pembimbing" dibuka lewat
        // data-modal-open; perilaku buka/tutupnya dari kontrak bersama.
        window.AppShared?.initModals?.();

        // Filter: pilihan status memakai dropdown (memancarkan `change` dari
        // input tersembunyinya), pencarian dikirim saat Enter ditekan.
        document.querySelector('[data-kelas-filter]')?.addEventListener('change', (event) => {
            if (event.target.name === 'status') event.currentTarget.submit();
        });

        // Menu aksi tiap baris tabel siswa.
        document.querySelectorAll('[data-siswa-aksi]').forEach((baris) => {
            baris.querySelector('[data-pilih-trigger]')?.addEventListener('pilih', (event) => {
                const nama = baris.dataset.nama ?? 'siswa ini';

                if (event.detail.nilai === 'detail') {
                    window.alert(
                        `Detail ${nama}\n\nNISN: ${baris.dataset.nisn || '-'}\nEmail: ${baris.dataset.email || '-'}\nStatus PKL: ${baris.dataset.status || '-'}`
                    );
                    return;
                }

                if (event.detail.nilai === 'edit') {
                    editSiswa(baris, event.detail.baris);
                    return;
                }

                if (event.detail.nilai === 'hapus') {
                    hapusSiswa();
                    return;
                }

                window.alert(`Aksi "${event.detail.baris.textContent.trim()}" untuk ${nama} belum tersedia.`);
            });
        });
    });
})();
