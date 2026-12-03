/**
 * @file attendance.js
 * @description Entry point modul absensi yang menginisialisasi fitur pada halaman siswa dan perusahaan.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        window.AttendanceApp?.initStudentAttendancePage?.();
        window.AttendanceApp?.initCompanyAttendancePage?.();
        window.AttendanceApp?.initCompanyIzinModal?.();
    });
})();
