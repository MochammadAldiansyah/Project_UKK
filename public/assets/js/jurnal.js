/**
 * @file jurnal.js
 * @description Entry point modul jurnal yang menginisialisasi fitur pada halaman siswa dan perusahaan:
 * modal buat laporan, modal detail laporan, tabel/statistik jurnal, serta navigasi tanggal.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        window.JurnalApp?.initCreateJurnalModal?.();
        window.JurnalApp?.initDetailJurnalModal?.();
        window.JurnalApp?.initStudentJurnalPage?.();
        window.JurnalApp?.initCompanyJurnalPage?.();
    });
})();