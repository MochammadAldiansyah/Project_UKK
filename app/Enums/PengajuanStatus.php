<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Enum PengajuanStatus
 *
 * Merepresentasikan status lamaran PKL siswa pada sebuah lowongan perusahaan.
 */
enum PengajuanStatus: string
{
    case Pending = 'pending';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';

    /**
     * Mengembalikan label status yang ramah dibaca pengguna.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Dalam Proses',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
        };
    }
}
