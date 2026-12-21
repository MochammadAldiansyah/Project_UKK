<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Class EmailSiswa
 *
 * Membuat email akun siswa dari namanya, mengikuti pola
 * `<nama-belakang>.siswa@<domain-sekolah>`, mis. `zakly.siswa@smkantartika1pkl.com`.
 *
 * Berbeda dengan `EmailPembimbing` yang memakai nama depan, siswa memakai nama
 * **belakang**: nama depan siswa jauh lebih sering sama ("Ahmad", "Muhammad"),
 * sehingga alamatnya akan cepat bentrok. Nama belakang membuat satu angkatan
 * lebih mudah dibedakan.
 *
 * Karena yang dipakai kata terakhir, awalan seperti "Muhammad" otomatis tidak
 * ikut: "Muhammad Zakly" menghasilkan `zakly`.
 *
 * Domainnya mengikuti nama sekolah yang sedang berlaku (`SekolahIdentitas`),
 * bukan ditulis tetap, jadi sekolah yang mengganti namanya ikut mengubah alamat
 * email akun siswanya.
 */
final class EmailSiswa
{
    /**
     * Gelar & sapaan yang ikut dibuang bila ditulis tanpa titik.
     *
     * @var list<string>
     */
    private const GELAR = [
        'dr', 'drs', 'dra', 'ir', 'prof', 'hj', 'h',
    ];

    /**
     * Nama belakang yang dipakai sebagai bagian email (huruf kecil, tanpa tanda
     * baca). Mengembalikan string kosong bila namanya tidak berisi huruf.
     */
    public static function namaBelakang(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama)) ?: [];

        $layak = [];

        foreach ($kata as $bagian) {
            // Gelar biasanya ditulis dengan titik ("S.Si") atau koma ("M.Pd").
            if (str_contains($bagian, '.') || str_contains($bagian, ',')) {
                continue;
            }

            $bersih = strtolower(preg_replace('/[^a-z]/i', '', $bagian) ?? '');

            if ($bersih === '' || in_array($bersih, self::GELAR, true)) {
                continue;
            }

            $layak[] = $bersih;
        }

        // Satu kata saja (mis. "Zakly"): itulah nama belakangnya. Nama yang
        // seluruh katanya tersaring tetap memakai kata pertama apa adanya,
        // supaya emailnya terbentuk dan bukan kosong.
        if (count($layak) <= 1) {
            return $layak[0] ?? strtolower(preg_replace('/[^a-z]/i', '', $kata[0] ?? '') ?? '');
        }

        return $layak[count($layak) - 1];
    }

    /**
     * Bagian sebelum "@" pada email siswa, mis. `zakly.siswa`.
     *
     * Dipisahkan dari `buat()` supaya pemanggil yang mencoba beberapa nomor urut
     * (mencari alamat yang belum terpakai) cukup mengambil domain satu kali.
     *
     * Bila namanya tidak berisi huruf, hasilnya `siswa` — bukan `siswa.siswa`,
     * dan tetap bagian alamat yang sah.
     */
    public static function pengguna(string $nama, int $urutan = 1): string
    {
        $belakang = self::namaBelakang($nama);

        return ($belakang !== '' ? $belakang . '.siswa' : 'siswa')
            . ($urutan > 1 ? $urutan : '');
    }

    /**
     * Email siswa lengkap, mis. `zakly.siswa@smkantartika1pkl.com`.
     */
    public static function buat(string $nama, int $urutan = 1, ?string $domain = null): string
    {
        return self::pengguna($nama, $urutan) . '@' . ($domain ?? SekolahIdentitas::domain());
    }

    /**
     * Email siswa yang belum terpakai untuk nama tersebut.
     *
     * Mencoba nomor urut 1, 2, ... sampai menemukan alamat yang `$terpakai`
     * anggap bebas. Dipakai bersama oleh penambahan siswa dan import berkas,
     * supaya aturan keunikan email hanya ada di satu tempat — termasuk saat
     * beberapa siswa dalam satu berkas menghasilkan nama belakang yang sama.
     *
     * @param  callable(string): bool  $terpakai  true bila alamat sudah dipakai
     */
    public static function tersedia(string $nama, callable $terpakai): string
    {
        $domain = SekolahIdentitas::domain();
        $urutan = 1;

        do {
            $email = self::pengguna($nama, $urutan) . '@' . $domain;
            $urutan++;
        } while ($terpakai($email) && $urutan <= 50);

        return $email;
    }
}