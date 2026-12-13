<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Class CompanyProfileStyles
 *
 * Satu sumber kelas Tailwind untuk form Profil Perusahaan.
 *
 * Sebelumnya string kelas label/input/select ditulis ulang di setiap partial
 * kartu (Identitas, Kontak, Penanggung Jawab, Verifikasi), sehingga perubahan
 * gaya harus dilakukan di empat tempat. Semuanya kini diambil dari sini.
 */
final class CompanyProfileStyles
{
    /** Label kecil di atas setiap isian. */
    public const LABEL = 'text-[13px] font-medium leading-[17px] text-[#3d444e]';

    /** Isian teks & area teks. */
    public const INPUT = 'h-[36px] w-full rounded-[6px] border border-[#94a3b8] bg-white px-3 text-[14px] leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none';

    /** Area teks yang tingginya mengikuti `rows`. */
    public const TEXTAREA = 'w-full resize-none rounded-[6px] border border-[#94a3b8] bg-white px-3 py-2 text-[14px] leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none';

    /**
     * Dropdown: panah bawaan browser diganti ikon chevron proyek agar tampilnya
     * sama di semua browser.
     */
    public static function select(): string
    {
        return self::INPUT
            . ' appearance-none bg-[url(' . asset('assets/image/perusahaan/chevron-down.svg') . ')]'
            . ' bg-[length:16px_16px] bg-[right_12px_center] bg-no-repeat pr-9';
    }

    /**
     * Warna teks sebuah dropdown/isian: abu-abu selama masih placeholder.
     */
    public static function warnaNilai(?string $nilai): string
    {
        return filled($nilai) ? 'text-[#3d444e]' : 'text-[#8897ad]';
    }
}