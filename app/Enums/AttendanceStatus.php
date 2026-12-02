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
    case Dispensasi = 'dispensasi';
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
            self::Dispensasi => 'Dispensasi',
            self::Alpha => 'Alpha',
        };
    }

    /**
     * Mengembalikan daftar nilai status ketidakhadiran yang sah (izin, sakit, dispensasi).
     *
     * @return list<string>
     */
    public static function excusedValues(): array
    {
        return [
            self::Izin->value,
            self::Sakit->value,
            self::Dispensasi->value,
        ];
    }

    /**
     * Mengembalikan kelas Tailwind untuk badge status pada tabel absensi.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Hadir => 'bg-[#e6fcee] text-[#004e1d]',
            self::Izin, self::Sakit => 'bg-[#fff7e6] text-[#cc8b00]',
            self::Dispensasi => 'bg-[#e9effd] text-[#1e4fbc]',
            self::Alpha => 'bg-[#fde6e6] text-[#6b0101]',
        };
    }
}
