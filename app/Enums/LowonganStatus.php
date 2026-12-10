<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Enum LowonganStatus
 *
 * Merepresentasikan status publikasi lowongan PKL yang dikelola perusahaan.
 */
enum LowonganStatus: string
{
    case Dibuka = 'dibuka';
    case Draf = 'draf';
    case Ditutup = 'ditutup';

    /**
     * Menentukan apakah lowongan aktif dan terlihat oleh siswa.
     */
    public function isActive(): bool
    {
        return $this === self::Dibuka;
    }

    /**
     * Mengembalikan label status yang ramah dibaca pengguna.
     */
    public function label(): string
    {
        return match ($this) {
            self::Dibuka => 'Dibuka',
            self::Draf => 'Draf',
            self::Ditutup => 'Ditutup',
        };
    }
}
