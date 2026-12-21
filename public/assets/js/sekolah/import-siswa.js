/**
 * Import siswa (tombol "Tambah Siswa (File Excel)" pada Detail Kelas).
 *
 * Input berkasnya tersembunyi; tombolnya label yang membuka dialog berkas
 * bawaan browser. Begitu berkas dipilih, form langsung terkirim — tidak ada
 * tombol "Periksa" atau popup perantara. Server memeriksa tiap baris, menyimpan
 * yang valid, lalu halaman dimuat ulang dengan hasilnya.
 */
(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('[data-import-siswa]');
        const input = form?.querySelector('input[type="file"]');

        if (!form || !input) return;

        input.addEventListener('change', () => {
            if (input.files.length > 0) form.submit();
        });
    });
})();