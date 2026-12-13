<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

/**
 * Class StudentProfileCompleteness
 *
 * Sumber tunggal perhitungan kelengkapan profil siswa. Dipakai halaman Profil
 * Siswa, kartu dashboard, dan modal Detail Kandidat perusahaan agar angka serta
 * daftar centang di seluruh aplikasi tidak pernah berbeda.
 *
 * Bobot mengikuti desain kartu "Kelengkapan Profil": Data dari sekolah 20%,
 * Foto Profil 10%, Nomor HP 30%, dan Dokumen 40% (total 100%). Dengan begitu
 * profil yang baru memiliki data akademik bernilai 20%, dan bertambah menjadi
 * 30% setelah foto diunggah — persis seperti dua keadaan pada desain.
 */
final class StudentProfileCompleteness
{
    /** Kunci bagian kelengkapan. */
    public const FOTO = 'foto';

    public const DATA_SEKOLAH = 'data_sekolah';

    public const NOMOR_HP = 'nomor_hp';

    public const DOKUMEN = 'dokumen';

    /**
     * Bobot tiap bagian dalam persen. Totalnya 100.
     *
     * @var array<string, int>
     */
    private const WEIGHTS = [
        self::DATA_SEKOLAH => 20,
        self::FOTO => 10,
        self::NOMOR_HP => 30,
        self::DOKUMEN => 40,
    ];

    /**
     * Urutan dan label bagian pada kartu "Kelengkapan Profil".
     *
     * @var array<string, string>
     */
    private const LABELS = [
        self::FOTO => 'Foto Profil',
        self::DATA_SEKOLAH => 'Data dari sekolah',
        self::NOMOR_HP => 'Nomor HP',
        self::DOKUMEN => 'Dokumen',
    ];

    /**
     * Daftar bagian kelengkapan beserta status terpenuhinya.
     *
     * @return list<array{key: string, label: string, weight: int, complete: bool}>
     */
    public static function items(User $user): array
    {
        $terpenuhi = self::satisfiedKeys($user);

        return collect(self::LABELS)
            ->map(fn (string $label, string $key): array => [
                'key' => $key,
                'label' => $label,
                'weight' => self::WEIGHTS[$key],
                'complete' => in_array($key, $terpenuhi, true),
            ])
            ->values()
            ->all();
    }

    /**
     * Persentase kelengkapan profil (0-100).
     */
    public static function percent(User $user): int
    {
        $terpenuhi = self::satisfiedKeys($user);

        $total = 0;

        foreach (self::WEIGHTS as $key => $weight) {
            if (in_array($key, $terpenuhi, true)) {
                $total += $weight;
            }
        }

        return $total;
    }

    /**
     * Apakah seluruh bagian profil sudah terpenuhi (100%).
     */
    public static function isComplete(User $user): bool
    {
        return self::percent($user) === 100;
    }

    /**
     * Kelengkapan per kartu halaman Profil Siswa. Kartu "Kontak Dan Alamat"
     * dan "Dokumen" menampilkan lingkaran abu-abu, lalu berganti centang biru
     * begitu seluruh isi kartunya terpenuhi.
     *
     * @return array{kontak: bool, dokumen: bool}
     */
    public static function cardCompletion(User $user): array
    {
        $profile = $user->siswaProfile()->first();

        return [
            'kontak' => $profile !== null
                && self::filled($profile->no_hp)
                && self::filled($profile->alamat)
                && self::filled($user->email),
            'dokumen' => $profile !== null && self::filled($profile->cv_path),
        ];
    }

    /**
     * Kunci bagian yang sudah terpenuhi.
     *
     * Relasi `siswaProfile` dimuat ulang setiap kali dipanggil agar centang dan
     * persentase selalu mencerminkan data tersimpan, termasuk tepat setelah
     * halaman profil menyimpan perubahan pada request yang sama.
     *
     * @return list<string>
     */
    private static function satisfiedKeys(User $user): array
    {
        $profile = $user->siswaProfile()->first();

        $terpenuhi = [];

        // Data akademik berasal dari sekolah, jadi seluruhnya harus terisi.
        if ($profile !== null && self::filled($profile->nisn) && self::filled($profile->kelas) && self::filled($profile->sekolah)) {
            $terpenuhi[] = self::DATA_SEKOLAH;
        }

        if (self::filled($user->avatar)) {
            $terpenuhi[] = self::FOTO;
        }

        if ($profile !== null && self::filled($profile->no_hp)) {
            $terpenuhi[] = self::NOMOR_HP;
        }

        if ($profile !== null && self::filled($profile->cv_path)) {
            $terpenuhi[] = self::DOKUMEN;
        }

        return $terpenuhi;
    }

    /**
     * Memeriksa nilai teks benar-benar terisi (bukan null/string kosong).
     */
    private static function filled(?string $value): bool
    {
        return $value !== null && trim($value) !== '';
    }
}