<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Enum AttendanceStatus
 *
 * Merepresentasikan status kehadiran siswa PKL yang tersimpan di database.
 */
enum AttendanceStatus: string
{
    case Hadir = 'hadir';
    case Izin = 'izin';
    case Sakit = 'sakit';
    case Alpha = 'alpha';

    /**
     * Mengembalikan label status yang ramah dibaca pengguna.
     */
    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Izin => 'Izin',
            self::Sakit => 'Sakit',
            self::Alpha => 'Alpha',
        };
    }

    /**
     * Mengembalikan kelas Tailwind untuk badge status pada tabel absensi.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Hadir => 'bg-[#e6fcee] text-[#004e1d]',
            self::Izin, self::Sakit => 'bg-[#fff7e6] text-[#cc8b00]',
            self::Alpha => 'bg-[#fde6e6] text-[#6b0101]',
        };
    }
}
