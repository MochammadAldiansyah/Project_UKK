<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

/**
 * Class SekolahIdentitas
 *
 * Identitas sekolah yang dipakai untuk menyusun domain email akun guru.
 *
 * Sekolah belum punya tabel profil tersendiri, jadi nama sekolah diambil dari
 * nama akun ber-role `sekolah` — akun itulah yang mewakili institusinya. Bila
 * belum ada akun sekolah sama sekali (mis. saat migrasi awal), dipakai nama
 * contoh supaya domainnya tetap terbentuk dan tidak kosong.
 *
 * Hasilnya menjadi domain `<nama-sekolah>pkl.com`: "SMK Antartika 1" ->
 * `smkantartika1pkl.com`. Nama dinormalkan lebih dulu (huruf kecil, tanpa
 * spasi/tanda baca) karena spasi dan titik tidak sah di dalam domain.
 *
 * Sengaja tidak di-cache: nilainya hanya dipakai saat membuat email atau saat
 * form menampilkan contoh, sehingga satu query tambahan di jalur itu tidak
 * sepadan dengan risiko cache basi ketika sekolah mengganti namanya.
 */
final class SekolahIdentitas
{
    /** Nama yang dipakai bila sekolah belum pernah mengisi identitasnya. */
    public const NAMA_CONTOH = 'SMK Antartika 1';

    /** Akhiran domain email sekolah. */
    public const AKHIRAN_DOMAIN = 'pkl.com';

    /**
     * Nama sekolah yang sedang berlaku.
     *
     * Bila ada beberapa akun ber-role sekolah, dipakai yang pertama — untuk saat
     * ini hanya ada satu sekolah per instalasi.
     */
    public static function nama(): string
    {
        $nama = User::query()->role('sekolah')->value('name');

        return filled($nama) ? trim((string) $nama) : self::NAMA_CONTOH;
    }

    /**
     * Nama sekolah dalam bentuk yang sah sebagai bagian domain.
     */
    public static function slug(): string
    {
        $slug = preg_replace('/[^a-z0-9]/', '', strtolower(self::nama())) ?? '';

        return $slug !== '' ? $slug : 'sekolah';
    }

    /**
     * Domain email sekolah, mis. `smkantartika1pkl.com`.
     */
    public static function domain(): string
    {
        return self::slug() . self::AKHIRAN_DOMAIN;
    }
}
