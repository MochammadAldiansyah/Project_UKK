<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Absensi;
use App\Models\HariLibur;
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
     * Menentukan jadwal jam kerja efektif (HH:MM) untuk seorang siswa.
     * Memprioritaskan jadwal khusus pada profil/lowongan siswa jika diisi,
     * dan otomatis memakai jadwal default perusahaan bila belum ditentukan.
     *
     * @return array{jam_masuk_mulai: string, jam_masuk_selesai: string, jam_pulang: string}
     */
    public function resolveScheduleForStudent(User $student, ?Perusahaan $company = null): array
    {
        $company ??= $this->resolveCompanyForStudent($student);
        $student->loadMissing('siswaProfile');
        $profile = $student->siswaProfile;

        return [
            'jam_masuk_mulai' => substr((string) ($profile?->jam_masuk_mulai ?: $company->jam_masuk_mulai), 0, 5),
            'jam_masuk_selesai' => substr((string) ($profile?->jam_masuk_selesai ?: $company->jam_masuk_selesai), 0, 5),
            'jam_pulang' => substr((string) ($profile?->jam_pulang ?: $company->jam_pulang), 0, 5),
        ];
    }

    /**
     * Mengembalikan keterangan hari libur jika tanggal termasuk akhir pekan (Sabtu/Minggu)
     * atau tanggal merah (nasional / khusus perusahaan), atau null jika hari kerja.
     */
    public function holidayReason(CarbonInterface $date, ?Perusahaan $company = null): ?string
    {
        $localDate = Carbon::instance($date)->copy()->timezone($this->timezone());

        if ($localDate->isWeekend()) {
            return 'Hari Sabtu dan Minggu merupakan hari libur PKL.';
        }

        $holiday = HariLibur::query()
            ->forCompany($company)
            ->whereDate('tanggal', $localDate->toDateString())
            ->orderByRaw('perusahaan_id IS NULL ASC')
            ->first();

        return $holiday !== null ? "Hari libur: {$holiday->keterangan}." : null;
    }

    /**
     * Memeriksa apakah tanggal termasuk hari libur (Sabtu, Minggu, atau tanggal merah).
     */
    public function isHoliday(CarbonInterface $date, ?Perusahaan $company = null): bool
    {
        return $this->holidayReason($date, $company) !== null;
    }

    /**
     * Mengambil peta tanggal merah dalam rentang tanggal tertentu dalam 1 query
     * untuk menghindari N+1 query saat sinkronisasi Alpha massal.
     *
     * @return array<string, true>
     */
    public function holidayDatesInRange(
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        ?Perusahaan $company = null
    ): array {
        $start = Carbon::instance($startDate)->copy()->timezone($this->timezone())->toDateString();
        $end = Carbon::instance($endDate)->copy()->timezone($this->timezone())->toDateString();

        $dates = [];
        $records = HariLibur::query()
            ->forCompany($company)
            ->whereDate('tanggal', '>=', $start)
            ->whereDate('tanggal', '<=', $end)
            ->get(['tanggal']);

        foreach ($records as $record) {
            $dates[$record->tanggal->toDateString()] = true;
        }

        return $dates;
    }

    /**
     * Mencatat status Alpha otomatis bagi siswa yang tidak absen dan tidak izin
     * pada hari kerja yang telah berakhir (mengecualikan Sabtu, Minggu, dan tanggal merah).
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
        $nowTime = $now->format('H:i');
        $today = $now->copy()->startOfDay();
        $requested = $upToDate !== null
            ? Carbon::instance($upToDate)->copy()->timezone($timezone)->startOfDay()
            : null;

        (new EloquentCollection($students->all()))->loadMissing('siswaProfile');
        $studentIds = $students->pluck('id')->all();

        $earliestByStudent = Absensi::query()
            ->whereIn('user_id', $studentIds)
            ->selectRaw('user_id, MIN(tanggal) as min_tanggal')
            ->groupBy('user_id')
            ->pluck('min_tanggal', 'user_id');

        $studentRanges = [];
        $globalMinStart = null;
        $globalMaxCutoff = null;

        foreach ($students as $student) {
            if ($student->siswaProfile?->perusahaan_id === null) {
                continue;
            }

            $schedule = $this->resolveScheduleForStudent($student, $company);
            $cutoffDate = $nowTime > $schedule['jam_pulang']
                ? $today->copy()
                : $today->copy()->subDay();

            if ($requested !== null && $requested->lt($cutoffDate)) {
                $cutoffDate = $requested->copy();
            }

            $start = $student->siswaProfile?->tanggal_mulai_pkl !== null
                ? $student->siswaProfile->tanggal_mulai_pkl->copy()->timezone($timezone)->startOfDay()
                : ($student->created_at !== null
                    ? $student->created_at->copy()->timezone($timezone)->startOfDay()
                    : $today->copy());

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

            $studentRanges[$student->id] = [
                'start' => $start,
                'cutoff' => $cutoffDate,
            ];

            if ($globalMinStart === null || $start->lt($globalMinStart)) {
                $globalMinStart = $start->copy();
            }

            if ($globalMaxCutoff === null || $cutoffDate->gt($globalMaxCutoff)) {
                $globalMaxCutoff = $cutoffDate->copy();
            }
        }

        if ($globalMinStart === null || $globalMaxCutoff === null) {
            return;
        }

        $holidayLookup = $this->holidayDatesInRange($globalMinStart, $globalMaxCutoff, $company);
        $existingLookup = [];
        $existingRecords = Absensi::query()
            ->whereIn('user_id', array_keys($studentRanges))
            ->whereDate('tanggal', '>=', $globalMinStart->toDateString())
            ->whereDate('tanggal', '<=', $globalMaxCutoff->toDateString())
            ->get(['user_id', 'tanggal']);

        foreach ($existingRecords as $record) {
            $existingLookup[$record->user_id][$record->tanggal->toDateString()] = true;
        }

        $rowsToInsert = [];
        $timestamp = $now->toDateTimeString();
        $absensiModel = new Absensi();

        foreach ($students as $student) {
            if (! isset($studentRanges[$student->id])) {
                continue;
            }

            $perusahaanId = $student->siswaProfile?->perusahaan_id ?? $company->id;
            $cursor = $studentRanges[$student->id]['start']->copy();
            $cutoff = $studentRanges[$student->id]['cutoff'];

            while ($cursor->lte($cutoff)) {
                $dateString = $cursor->toDateString();

                if (! $cursor->isWeekend() && ! isset($holidayLookup[$dateString]) && ! isset($existingLookup[$student->id][$dateString])) {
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
     * Memeriksa apakah siswa sudah memiliki penempatan mitra PKL aktif.
     */
    public function hasActivePlacement(User $student): bool
    {
        $student->loadMissing('siswaProfile');

        return $student->siswaProfile?->perusahaan_id !== null;
    }

    /**
     * Mengambil perusahaan tempat siswa menjalani PKL (atau null jika belum diterima).
     */
    public function findCompanyForStudent(User $student): ?Perusahaan
    {
        $student->loadMissing('siswaProfile.perusahaan');

        return $student->siswaProfile?->perusahaan;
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
