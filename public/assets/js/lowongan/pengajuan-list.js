/**
 * @file pengajuan-list.js
 * @description Filter klien pada daftar kandidat halaman Pengajuan PKL perusahaan:
 * pencarian nama kandidat dan penyaringan berdasarkan status pengajuan.
 * Data kandidat sudah disaring di backend per lowongan; filter ini hanya
 * menyembunyikan baris yang tidak cocok tanpa memuat ulang halaman.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('pengajuan-perusahaan');
        if (!root) return;

        const tbody = document.getElementById('pengajuan-kandidat-tbody');
        const searchInput = document.getElementById('filter-kandidat-search');
        const statusSelect = document.getElementById('filter-status');
        if (!tbody) return;

        const emptyRow = tbody.querySelector('[data-kandidat-empty]');
        const rows = [...tbody.querySelectorAll('[data-kandidat-row]')];

        if (!rows.length) return;

        const applyFilters = () => {
            const keyword = (searchInput?.value || '').trim().toLowerCase();
            const status = statusSelect?.value || 'semua';
            let tampil = 0;

            rows.forEach((row) => {
                const cocokNama = !keyword || (row.dataset.nama || '').includes(keyword);
                const cocokStatus = status === 'semua' || row.dataset.status === status;
                const cocok = cocokNama && cocokStatus;

                row.style.display = cocok ? '' : 'none';
                if (cocok) tampil += 1;
            });

            // Nomor urut dirapikan ulang supaya tetap berurutan setelah difilter.
            let nomor = 0;
            rows.forEach((row) => {
                if (row.style.display === 'none') return;
                nomor += 1;
                const sel = row.querySelector('td');
                if (sel) sel.textContent = String(nomor);
            });

            if (emptyRow) {
                emptyRow.style.display = tampil === 0 ? '' : 'none';
            }
        };

        searchInput?.addEventListener('input', applyFilters);
        statusSelect?.addEventListener('change', applyFilters);
    });
})();
