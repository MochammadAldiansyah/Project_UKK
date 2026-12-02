<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Models\Perusahaan;
use App\Models\User;
use Carbon\Carbon;

/**
 * Class AttendanceContextService
 *
 * Menyediakan konteks dasar sistem absensi: zona waktu, waktu saat ini,
 * perusahaan default, serta resolusi perusahaan untuk siswa maupun manajer.
 */
class AttendanceContextService
{
    /**
     * Daftar divisi PKL standar yang tersedia untuk filter perusahaan.
     *
     * @var list<string>
     */
    public const DEFAULT_DIVISIONS = [
        'Rekayasa Perangkat Lunak',
        'Multimedia',
        'Digital Marketing',
    ];

    /**
     * Mengambil zona waktu aplikasi yang digunakan untuk perhitungan absensi real-time.
     */
    public function timezone(): string
    {
        return (string) config('app.timezone', 'Asia/Jakarta');
    }

    /**
     * Mengembalikan waktu saat ini sesuai zona waktu aplikasi.
     */
    public function now(): Carbon
    {
        return Carbon::now($this->timezone());
    }

    /**
     * Mengambil perusahaan default sistem (atau membuatnya otomatis jika belum ada).
     * Pengaturan awal: jam masuk 05:00 - 07:00 WIB, jam pulang 15:00 WIB.
     */
    public function getDefaultCompany(): Perusahaan
    {
        /** @var Perusahaan|null $company */
        $company = Perusahaan::query()
            ->where('is_default', true)
            ->first()
            ?? Perusahaan::query()->first();

        if ($company !== null) {
            return $company;
        }

        /** @var Perusahaan */
        return Perusahaan::query()->create([
            'nama' => 'PT. HUMMA TEKNOLOGI INDONESIA',
            'alamat' => 'Perum Gpa Blok A',
            'jam_masuk_mulai' => '05:00:00',
            'jam_masuk_selesai' => '07:00:00',
            'jam_pulang' => '15:00:00',
            'is_default' => true,
        ]);
    }

    /**
     * Menentukan perusahaan tempat siswa menjalani PKL.
     * Jika profil penempatan siswa belum ditentukan, otomatis diarahkan ke perusahaan default.
     */
    public function resolveCompanyForStudent(User $student): Perusahaan
    {
        $student->loadMissing('siswaProfile.perusahaan');

        return $student->siswaProfile?->perusahaan ?? $this->getDefaultCompany();
    }

    /**
     * Menentukan perusahaan yang dikelola oleh akun ber-role perusahaan.
     * Jika user perusahaan belum terhubung ke record perusahaan spesifik,
     * sistem mengarahkan ke perusahaan default.
     */
    public function resolveCompanyForManager(User $manager): Perusahaan
    {
        $manager->loadMissing('perusahaan');

        return $manager->perusahaan ?? $this->getDefaultCompany();
    }
}
