/**
 * @file perusahaan-search.js
 * @description Filter dummy (frontend-only) pada halaman Daftar Perusahaan: sembunyikan kartu
 *              yang tidak cocok dengan `?search=` dan/atau `?lokasi=` di URL, lalu sesuaikan
 *              judul jadi "Perusahaan di "<kota>"" saat siswa mengisi kota.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const params = new URLSearchParams(location.search);
        const q = (params.get('search') || '').trim().toLowerCase();
        const kota = (params.get('lokasi') || '').trim();

        const grid = document.getElementById('perusahaan-grid');
        const kosong = document.getElementById('perusahaan-kosong');
        const jumlah = document.getElementById('perusahaan-jumlah');
        const judul = document.getElementById('perusahaan-judul');
        if (!grid) return;

        if (judul && kota) {
            judul.textContent = `Perusahaan di "${kota}"`;
        }

        if (!q && !kota) return;

        const kotaLower = kota.toLowerCase();
        let tampil = 0;

        grid.querySelectorAll('article').forEach((el) => {
            const cocok = (!q || el.dataset.search.includes(q)) && (!kotaLower || el.dataset.search.includes(kotaLower));
            el.style.display = cocok ? '' : 'none';
            if (cocok) tampil++;
        });

        if (jumlah) jumlah.textContent = `${tampil} Perusahaan ditemukan`;
        grid.style.display = tampil === 0 ? 'none' : '';
        kosong.style.display = tampil === 0 ? 'flex' : 'none';
    });
})();