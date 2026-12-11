<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Enum PlacementStatus
 *
 * Merepresentasikan status pelaksanaan PKL siswa, terpisah dari status pengajuan
 * (lihat `PengajuanStatus`). Status ini dihitung otomatis dari periode lowongan
 * yang diterima siswa sehingga tidak perlu disimpan sebagai kolom terpisah.
 */
enum PlacementStatus: string
{
    case Scheduled = 'scheduled';
    case Active = 'active';
    case Completed = 'completed';
    case Terminated = 'terminated';

    /**
     * Mengembalikan label status pelaksanaan yang ramah dibaca pengguna.
     */
    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Belum Dimulai',
            self::Active => 'Sedang Berjalan',
            self::Completed => 'Selesai',
            self::Terminated => 'Dihentikan',
        };
    }

    /**
     * Menentukan apakah absensi dan jurnal baru boleh diisi pada status ini.
     */
    public function allowsActivity(): bool
    {
        return $this === self::Active;
    }
}
