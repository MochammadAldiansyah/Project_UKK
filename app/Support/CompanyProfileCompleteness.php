<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\VerificationStatus;
use App\Models\Perusahaan;

/**
 * Class CompanyProfileCompleteness
 *
 * Sumber tunggal perhitungan kelengkapan profil perusahaan. Dipakai kartu
 * "Kelengkapan Profil Perusahaan" dan status centang pada judul tiap kartu,
 * sehingga angka serta centang tidak mungkin berbeda antar tempat.
 *
 * Lima bagian berbobot sama (20% masing-masing): Foto Profil, Identitas,
 * Kontak Dan Alamat, Penanggung Jawab PKL, dan Verifikasi Perusahaan. Bagian
 * verifikasi baru terpenuhi setelah admin menyetujui pengajuan NIB.
 */
final class CompanyProfileCompleteness
{
    public const FOTO = 'foto';

    public const IDENTITAS = 'identitas';

    public const KONTAK = 'kontak';

    public const PENANGGUNG_JAWAB = 'penanggung_jawab';

    public const VERIFIKASI = 'verifikasi';

    /**
     * Bobot tiap bagian dalam persen. Totalnya 100.
     *
     * @var array<string, int>
     */
    private const WEIGHTS = [
        self::FOTO => 20,
        self::IDENTITAS => 20,
        self::KONTAK => 20,
        self::PENANGGUNG_JAWAB => 20,
        self::VERIFIKASI => 20,
    ];

    /**
     * Urutan dan label bagian pada kartu kelengkapan.
     *
     * @var array<string, string>
     */
    private const LABELS = [
        self::FOTO => 'Foto Profil',
        self::IDENTITAS => 'Identitas',
        self::KONTAK => 'Kontak Dan Alamat',
        self::PENANGGUNG_JAWAB => 'Penanggung Jawab PKL',
        self::VERIFIKASI => 'Verifikasi Perusahaan',
    ];

    /**
     * Daftar bagian kelengkapan beserta status terpenuhinya.
     *
     * @return list<array{key: string, label: string, complete: bool}>
     */
    public static function items(Perusahaan $company): array
    {
        $terpenuhi = self::satisfiedKeys($company);

        return collect(self::LABELS)
            ->map(fn (string $label, string $key): array => [
                'key' => $key,
                'label' => $label,
                'complete' => in_array($key, $terpenuhi, true),
            ])
            ->values()
            ->all();
    }

    /**
     * Persentase kelengkapan profil perusahaan (0-100).
     */
    public static function percent(Perusahaan $company): int
    {
        $terpenuhi = self::satisfiedKeys($company);

        $total = 0;

        foreach (self::WEIGHTS as $key => $weight) {
            if (in_array($key, $terpenuhi, true)) {
                $total += $weight;
            }
        }

        return $total;
    }

    /**
     * Apakah seluruh bagian profil perusahaan sudah terpenuhi (100%).
     * Verifikasi ikut dihitung: profil baru dianggap tuntas setelah NIB disetujui.
     */
    public static function isComplete(Perusahaan $company): bool
    {
        return self::percent($company) === 100;
    }

    /**
     * Kunci bagian yang sudah terpenuhi.
     *
     * @return list<string>
     */
    private static function satisfiedKeys(Perusahaan $company): array
    {
        $terpenuhi = [];

        if (self::filled($company->logo)) {
            $terpenuhi[] = self::FOTO;
        }

        if (
            self::filled($company->nama)
            && self::filled($company->industri)
            && self::filled($company->deskripsi)
            && self::filled($company->didirikan)
            && self::filled($company->ukuran)
        ) {
            $terpenuhi[] = self::IDENTITAS;
        }

        if (
            self::filled($company->alamat)
            && self::filled($company->kota)
            && self::filled($company->provinsi)
            && self::filled($company->kode_pos)
            && self::filled($company->telepon)
            && self::filled($company->email)
        ) {
            $terpenuhi[] = self::KONTAK;
        }

        if (
            self::filled($company->pj_nama)
            && self::filled($company->pj_jabatan)
            && self::filled($company->pj_hp)
            && self::filled($company->pj_email)
        ) {
            $terpenuhi[] = self::PENANGGUNG_JAWAB;
        }

        if ($company->statusVerifikasi() === VerificationStatus::Terverifikasi) {
            $terpenuhi[] = self::VERIFIKASI;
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