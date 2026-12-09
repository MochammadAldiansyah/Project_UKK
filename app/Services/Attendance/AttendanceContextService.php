<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Absensi;
use App\Models\Perusahaan;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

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
     * Memeriksa apakah tanggal termasuk hari libur akhir pekan (Sabtu atau Minggu).
     */
    public function isHoliday(CarbonInterface $date): bool
    {
        return Carbon::instance($date)
            ->copy()
            ->timezone($this->timezone())
            ->isWeekend();
    }

    /**
     * Mencatat status Alpha otomatis bagi siswa yang tidak absen dan tidak izin
     * pada hari kerja yang telah berakhir (Sabtu dan Minggu libur).
     *
     * @param  Collection<int, User>  $students
     */
    public function syncMissingAlpha(
        Collection $students,
        Perusahaan $company,
        ?CarbonInterface $upToDate = null
    ): void {
        if ($students->isEmpty()) {
            return;
        }

        $timezone = $this->timezone();
        $now = $this->now();
        $today = $now->copy()->startOfDay();

        $cutoffDate = $now->format('H:i') > $company->jamPulangFormatted()
            ? $today->copy()
            : $today->copy()->subDay();

        if ($upToDate !== null) {
            $requested = Carbon::instance($upToDate)->copy()->timezone($timezone)->startOfDay();
            if ($requested->lt($cutoffDate)) {
                $cutoffDate = $requested;
            }
        }

        (new EloquentCollection($students->all()))->loadMissing('siswaProfile');
        $studentIds = $students->pluck('id')->all();

        $earliestByStudent = Absensi::query()
            ->whereIn('user_id', $studentIds)
            ->selectRaw('user_id, MIN(tanggal) as min_tanggal')
            ->groupBy('user_id')
            ->pluck('min_tanggal', 'user_id');

        $studentStartDates = [];
        $globalMinStart = null;

        foreach ($students as $student) {
            $start = $student->created_at !== null
                ? $student->created_at->copy()->timezone($timezone)->startOfDay()
                : $today->copy();

            if ($start->gt($today)) {
                $start = $today->copy();
            }

            if (isset($earliestByStudent[$student->id])) {
                $earliest = Carbon::parse($earliestByStudent[$student->id], $timezone)->startOfDay();
                if ($earliest->lt($start)) {
                    $start = $earliest;
                }
            }

            if ($start->gt($cutoffDate)) {
                continue;
            }

            $studentStartDates[$student->id] = $start;

            if ($globalMinStart === null || $start->lt($globalMinStart)) {
                $globalMinStart = $start->copy();
            }
        }

        if ($globalMinStart === null) {
            return;
        }

        $existingLookup = [];
        $existingRecords = Absensi::query()
            ->whereIn('user_id', array_keys($studentStartDates))
            ->whereDate('tanggal', '>=', $globalMinStart->toDateString())
            ->whereDate('tanggal', '<=', $cutoffDate->toDateString())
            ->get(['user_id', 'tanggal']);

        foreach ($existingRecords as $record) {
            $existingLookup[$record->user_id][$record->tanggal->toDateString()] = true;
        }

        $rowsToInsert = [];
        $timestamp = $now->toDateTimeString();
        $absensiModel = new Absensi();

        foreach ($students as $student) {
            if (! isset($studentStartDates[$student->id])) {
                continue;
            }

            $perusahaanId = $student->siswaProfile?->perusahaan_id ?? $company->id;
            $cursor = $studentStartDates[$student->id]->copy();

            while ($cursor->lte($cutoffDate)) {
                if (! $cursor->isWeekend()) {
                    $dateString = $cursor->toDateString();

                    if (! isset($existingLookup[$student->id][$dateString])) {
                        $rowsToInsert[] = [
                            'user_id' => $student->id,
                            'perusahaan_id' => $perusahaanId,
                            'tanggal' => $absensiModel->fromDateTime($cursor),
                            'status' => AttendanceStatus::Alpha->value,
                            'jam_masuk' => null,
                            'jam_pulang' => null,
                            'is_terlambat' => false,
                            'keterangan' => 'Tanpa keterangan',
                            'lampiran_path' => null,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];
                    }
                }

                $cursor->addDay();
            }
        }

        foreach (array_chunk($rowsToInsert, 50) as $chunk) {
            Absensi::query()->insertOrIgnore($chunk);
        }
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
