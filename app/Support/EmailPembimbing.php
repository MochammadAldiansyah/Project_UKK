<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Class EmailPembimbing
 *
 * Membuat email akun guru pembimbing dari namanya, mengikuti pola
 * `<nama-panggilan>.guru@<domain-sekolah>`, mis. `rizal.guru@smkantartika1pkl.com`.
 *
 * Domainnya mengikuti nama sekolah yang sedang berlaku (`SekolahIdentitas`),
 * bukan ditulis tetap di sini, sehingga sekolah yang mengganti namanya ikut
 * mengubah alamat email akun gurunya.
 *
 * Nama panjang disederhanakan lebih dulu supaya emailnya tetap enak dibaca dan
 * tidak bentrok. Aturan pengambilan nama panggilan:
 *
 * 1. Awalan yang bukan nama panggilan dibuang — "Muhammad", "Mohammad", dan
 *    variannya. Contoh: "Muhammad Rizal Himawan" -> `rizal`.
 * 2. Gelar dibuang, yaitu kata bergelar titik/koma ("S.Si", "M.Pd") dan
 *    singkatan pendek ("Ir", "Dr").
 * 3. Sisanya diambil kata pertama, karena itulah yang dipakai sehari-hari.
 *    Contoh: "Rizal Himawan" -> `rizal`.
 *
 * Semua contoh di atas menghasilkan email yang berbeda, sehingga wali kelas
 * dari kelas lain tidak saling menimpa saat nama depannya sama.
 */
final class EmailPembimbing
{
    /**
     * Contoh alamat untuk placeholder form. Ditulis sebagai satu string utuh —
     * bukan disusun dari bagian-bagian — supaya bentuk contohnya tetap terbaca
     * sebagai pola, bukan sebagai alamat milik orang tertentu.
     */
    public const CONTOH = 'guru.nama@smkantartika1pkl.com';

    /**
     * Awalan nama yang dilewati karena bukan nama panggilan sehari-hari.
     *
     * @var list<string>
     */
    private const AWALAN_DILEWATI = [
        'muhammad',
        'mohammad',
        'muhamad',
        'mochamad',
        'mochammad',
        'muhammmad',
    ];

    /**
     * Gelar & sapaan yang dilewati. Ditulis tanpa titik karena kata bergelar
     * titik sudah tersaring lebih dulu. "Sri" sengaja tidak ada di sini: selain
     * sapaan, kata itu juga nama depan yang lazim.
     *
     * @var list<string>
     */
    private const GELAR = [
        'dr', 'drs', 'dra', 'ir', 'prof', 'hj', 'h',
        'm', 'mm', 'mh', 'mt', 'se', 'st', 'ssi', 'spd', 'mpd', 'amd', 'sh',
    ];

    /**
     * Nama panggilan yang dipakai sebagai bagian email (huruf kecil, tanpa
     * tanda baca). Mengembalikan string kosong bila tidak ada kata yang layak.
     */
    public static function namaPanggilan(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama)) ?: [];

        $layak = [];

        foreach ($kata as $bagian) {
            $bersih = strtolower(preg_replace('/[^a-z]/i', '', $bagian) ?? '');

            if ($bersih === '') {
                continue;
            }

            // Gelar biasanya ditulis dengan titik ("S.Si") atau koma ("M.Pd").
            if (str_contains($bagian, '.') || str_contains($bagian, ',')) {
                continue;
            }

            if (in_array($bersih, self::AWALAN_DILEWATI, true)) {
                continue;
            }

            if (in_array($bersih, self::GELAR, true)) {
                continue;
            }

            $layak[] = $bersih;
        }

        // Bila seluruh kata tersaring (mis. nama hanya "Muhammad"), dipakai kata
        // pertama apa adanya agar emailnya tetap terbentuk, bukan kosong.
        if ($layak === []) {
            $layak[] = strtolower(preg_replace('/[^a-z]/i', '', $kata[0] ?? '') ?? '');
        }

        return $layak[0];
    }

    /**
     * Bagian sebelum "@" pada email guru, mis. `rizal.guru`.
     *
     * Dipisahkan dari `buat()` supaya pemanggil yang mencoba beberapa nomor urut
     * (mencari alamat yang belum terpakai) cukup mengambil domain satu kali,
     * bukan sekali per percobaan.
     *
     * Bila nama panggilannya tidak ada, hasilnya `guru` — bukan `guru.guru`,
     * dan tetap sebuah bagian alamat yang sah.
     */
    public static function pengguna(string $nama, int $urutan = 1): string
    {
        $panggilan = self::namaPanggilan($nama);

        return ($panggilan !== '' ? $panggilan . '.guru' : 'guru')
            . ($urutan > 1 ? $urutan : '');
    }

    /**
     * Email guru pembimbing lengkap, mis. `rizal.guru@smkantartika1pkl.com`.
     *
     * `$urutan` dipakai untuk membuat alamat pembeda ketika nama panggilannya
     * sudah terpakai (`rizal2.guru@…`).
     */
    public static function buat(string $nama, int $urutan = 1, ?string $domain = null): string
    {
        return self::pengguna($nama, $urutan) . '@' . ($domain ?? SekolahIdentitas::domain());
    }
}
