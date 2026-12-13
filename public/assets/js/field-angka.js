/**
 * @file field-angka.js
 * @description Menjaga field angka agar hanya berisi karakter yang wajar.
 *
 * Dua penanda:
 * - `data-hanya-angka`  : angka + pemisah nomor telepon (+ - ( ) dan spasi).
 * - `data-hanya-digit`  : angka saja (kode pos, NIB).
 *
 * Backend tetap memvalidasi lewat aturan `regex`/`digits`, jadi penjagaan ini
 * hanya mencegah salah ketik lebih awal — bukan satu-satunya pengaman.
 * Dipakai bersama oleh Profil Siswa, Profil Perusahaan, dan modal Unit Kerja.
 */

(() => {
    'use strict';

    /** Pola karakter terlarang per penanda. */
    const POLA = [
        ['data-hanya-angka', /[^0-9+\-() ]/g],
        ['data-hanya-digit', /[^0-9]/g],
    ];

    /**
     * Membuang karakter terlarang tanpa menggeser posisi kursor pengguna.
     *
     * @param {HTMLInputElement} field
     * @param {RegExp} pola
     */
    const bersihkan = (field, pola) => {
        const asal = field.value;
        const bersih = asal.replace(pola, '');

        if (bersih === asal) return;

        // Selisih panjang dipakai untuk mengoreksi posisi kursor, supaya
        // pengguna yang mengetik di tengah angka tidak melompat ke akhir kolom.
        const posisi = Math.max(0, (field.selectionStart ?? bersih.length) - (asal.length - bersih.length));

        field.value = bersih;
        field.setSelectionRange(posisi, posisi);
    };

    // Satu listener untuk seluruh halaman. Event `input` juga terpicu saat
    // menempel teks dan autofill, sehingga cara pengisian apa pun tersaring.
    document.addEventListener(
        'input',
        (event) => {
            const field = event.target;

            if (!(field instanceof HTMLInputElement)) return;

            POLA.forEach(([penanda, pola]) => {
                if (field.hasAttribute(penanda)) bersihkan(field, pola);
            });
        },
        true
    );
})();