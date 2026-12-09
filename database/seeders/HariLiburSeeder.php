<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HariLibur;
use Illuminate\Database\Seeder;

/**
 * Class HariLiburSeeder
 *
 * Mengisi daftar hari libur nasional (tanggal merah) secara idempoten
 * agar sistem absensi otomatis mengecualikannya dari pencatatan Alpha.
 */
class HariLiburSeeder extends Seeder
{
    /**
     * Daftar hari libur nasional Indonesia tahun 2026.
     *
     * @var list<array{tanggal: string, keterangan: string}>
     */
    private const NATIONAL_HOLIDAYS_2026 = [
        ['tanggal' => '2026-01-01', 'keterangan' => 'Tahun Baru 2026 Masehi'],
        ['tanggal' => '2026-01-16', 'keterangan' => 'Isra Mikraj Nabi Muhammad SAW'],
        ['tanggal' => '2026-02-17', 'keterangan' => 'Tahun Baru Imlek 2577 Kongzili'],
        ['tanggal' => '2026-03-19', 'keterangan' => 'Hari Suci Nyepi Tahun Baru Saka 1948'],
        ['tanggal' => '2026-03-21', 'keterangan' => 'Hari Raya Idulfitri 1447 Hijriah'],
        ['tanggal' => '2026-03-22', 'keterangan' => 'Hari Raya Idulfitri 1447 Hijriah'],
        ['tanggal' => '2026-04-03', 'keterangan' => 'Wafat Yesus Kristus'],
        ['tanggal' => '2026-04-05', 'keterangan' => 'Hari Kebangkitan Yesus Kristus (Paskah)'],
        ['tanggal' => '2026-05-01', 'keterangan' => 'Hari Buruh Internasional'],
        ['tanggal' => '2026-05-14', 'keterangan' => 'Kenaikan Yesus Kristus'],
        ['tanggal' => '2026-05-27', 'keterangan' => 'Hari Raya Iduladha 1447 Hijriah'],
        ['tanggal' => '2026-05-31', 'keterangan' => 'Hari Raya Waisak 2570 BE'],
        ['tanggal' => '2026-06-01', 'keterangan' => 'Hari Lahir Pancasila'],
        ['tanggal' => '2026-06-16', 'keterangan' => 'Tahun Baru Islam 1448 Hijriah'],
        ['tanggal' => '2026-08-17', 'keterangan' => 'Hari Kemerdekaan Republik Indonesia'],
        ['tanggal' => '2026-08-25', 'keterangan' => 'Maulid Nabi Muhammad SAW'],
        ['tanggal' => '2026-12-25', 'keterangan' => 'Hari Raya Natal'],
    ];

    /**
     * Menjalankan seeder hari libur nasional secara idempoten.
     */
    public function run(): void
    {
        foreach (self::NATIONAL_HOLIDAYS_2026 as $holiday) {
            HariLibur::query()->firstOrCreate(
                [
                    'perusahaan_id' => null,
                    'tanggal' => $holiday['tanggal'],
                ],
                [
                    'keterangan' => $holiday['keterangan'],
                ]
            );
        }
    }
}
