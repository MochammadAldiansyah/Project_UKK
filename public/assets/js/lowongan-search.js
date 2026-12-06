/**
 * @file lowongan-search.js
 * @description Filter dummy (frontend-only) pada halaman Cari Lowongan PKL: sembunyikan kartu
 *              lowongan yang tidak cocok dengan kata kunci `?search=` di URL.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const q = new URLSearchParams(location.search).get('search')?.trim().toLowerCase() || '';
        if (!q) return;

        const grid = document.getElementById('lowongan-grid');
        const kosong = document.getElementById('lowongan-kosong');
        const paginasi = document.getElementById('lowongan-paginasi');
        const jumlah = document.getElementById('hasil-jumlah');
        const urutkan = document.getElementById('hasil-urutkan');

        let tampil = 0;
        grid.querySelectorAll('article').forEach((el) => {
            const cocok = el.dataset.search.includes(q);
            el.style.display = cocok ? '' : 'none';
            if (cocok) tampil++;
        });

        jumlah.textContent = `${tampil} lowongan ditemukan`;
        paginasi.querySelector('p').textContent = `Menampilkan 1–${tampil} dari ${tampil} lowongan`;
        paginasi.style.display = tampil === 0 ? 'none' : '';
        urutkan.style.display = tampil === 0 ? 'none' : '';
        grid.style.display = tampil === 0 ? 'none' : '';
        kosong.style.display = tampil === 0 ? 'flex' : 'none';
    });
})();