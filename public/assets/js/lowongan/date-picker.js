/**
 * @file date-picker.js
 * @description Tanggal pada form Buat Lowongan PKL. HRD bisa memilih lewat ikon
 * kalender (date picker bawaan browser) atau mengetik angka yang otomatis
 * tertata jadi dd/mm/yyyy. Nilai terstruktur (YYYY-MM-DD) disimpan di input
 * date tersembunyi yang dipakai form.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const triggers = document.querySelectorAll('[data-date-trigger]');
        if (triggers.length === 0) return;

        /**
         * Ubah 2026-11-20 jadi 20/11/2026. Nilai dari input date selalu YYYY-MM-DD.
         *
         * @param {string} value
         * @returns {string}
         */
        const formatTanggal = (value) => {
            const [tahun, bulan, hari] = String(value).split('-');
            if (!tahun || !bulan || !hari) return '';

            return `${hari}/${Number(bulan)}/${tahun}`;
        };

        /**
         * Tata angka yang diketik jadi dd/mm/yyyy: 20112026 -> 20/11/2026.
         * Segmen penuh melimpah ke segmen berikutnya (bulan "11" + "2" -> tahun "2"),
         * dan pemisah yang diketik HRD sendiri (1/2/2027) hanya mempercepat
         * perpindahan segmen, bukan membuang digitnya.
         *
         * @param {string} raw
         * @returns {string}
         */
        const maskTanggal = (raw) => {
            const maks = [2, 2, 4];
            const bagian = ['', '', ''];
            const dipakai = [false, false, false];
            let seg = 0;

            for (const ch of String(raw)) {
                if (ch === '/') {
                    if (seg < 2 && bagian[seg].length > 0) seg += 1;
                } else if (/\d/.test(ch)) {
                    while (seg < 2 && bagian[seg].length >= maks[seg]) seg += 1;
                    if (bagian[seg].length >= maks[seg]) break;

                    bagian[seg] += ch;
                } else {
                    continue;
                }

                dipakai[seg] = true;
            }

            let hasil = bagian[0];
            if (dipakai[1]) hasil += `/${bagian[1]}`;
            if (dipakai[2]) hasil += `/${bagian[2]}`;

            return hasil;
        };

        /**
         * Ubah teks dd/mm/yyyy jadi YYYY-MM-DD. Kosong kalau tanggalnya tidak
         * lengkap atau tidak ada di kalender (mis. 31/02/2026).
         *
         * @param {string} teks
         * @returns {string}
         */
        const keNilaiTanggal = (teks) => {
            const [hari, bulan, tahun] = String(teks).split('/');
            if (!hari || !bulan || !tahun || tahun.length !== 4) return '';

            const d = Number(hari);
            const b = Number(bulan);
            const t = Number(tahun);
            const cek = new Date(t, b - 1, d);
            if (cek.getFullYear() !== t || cek.getMonth() !== b - 1 || cek.getDate() !== d) return '';

            return `${tahun}-${bulan.padStart(2, '0')}-${hari.padStart(2, '0')}`;
        };

        triggers.forEach((trigger) => {
            const key = trigger.dataset.dateTrigger;
            const teks = document.getElementById(key);
            const nilai = document.querySelector(`[data-date-value="${key}"]`);
            if (!teks || !nilai) return;

            trigger.addEventListener('click', () => {
                if (typeof nilai.showPicker === 'function') {
                    nilai.showPicker();
                } else {
                    nilai.click();
                }
            });

            // Dipilih dari kalender: perbarui teksnya.
            nilai.addEventListener('change', () => {
                if (!nilai.value) return;
                teks.value = formatTanggal(nilai.value);
            });

            // Diketik: rapikan topengnya, lalu simpan nilainya kalau sudah lengkap.
            teks.addEventListener('input', () => {
                const mulai = teks.selectionStart;
                const sebelum = teks.value;
                teks.value = maskTanggal(sebelum);

                // Jaga posisi kursor saat pemisah disisipkan otomatis.
                if (mulai !== null && teks.value.length > sebelum.length) {
                    const geser = teks.value.length - sebelum.length;
                    teks.setSelectionRange(mulai + geser, mulai + geser);
                }

                nilai.value = keNilaiTanggal(teks.value);
            });

            // Tanggal tidak lengkap / tidak ada di kalender: jangan kirim sampah,
            // dan jangan tinggalkan teks yang terlihat sah padahal kosong.
            teks.addEventListener('blur', () => {
                if (keNilaiTanggal(teks.value)) return;

                nilai.value = '';
                teks.value = '';
            });
        });
    });
})();
