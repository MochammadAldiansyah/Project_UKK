<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\PlacementStatus;
use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Lowongan;
use App\Models\Perusahaan;
use App\Models\PklPlacement;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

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

        // Penempatan aktif menyimpan snapshot jadwal hasil salinan dari unit kerja
        // saat siswa diterima, jadi jadwal inilah yang berlaku untuk absensi.
        $placement = $this->findActivePlacement($student);

        if ($placement !== null) {
            return [
                'jam_masuk_mulai' => substr((string) $placement->jam_masuk_mulai, 0, 5),
                'jam_masuk_selesai' => substr((string) $placement->jam_masuk_selesai, 0, 5),
                'jam_pulang' => substr((string) $placement->jam_pulang, 0, 5),
            ];
        }

        $student->loadMissing('siswaProfile');
        $profile = $student->siswaProfile;

        return [
            'jam_masuk_mulai' => substr((string) ($profile?->jam_masuk_mulai ?: $company->jam_masuk_mulai), 0, 5),
            'jam_masuk_selesai' => substr((string) ($profile?->jam_masuk_selesai ?: $company->jam_masuk_selesai), 0, 5),
            'jam_pulang' => substr((string) ($profile?->jam_pulang ?: $company->jam_pulang), 0, 5),
        ];
    }

    /**
     * Mengambil penempatan PKL aktif milik siswa (bila ada).
     */
    public function findActivePlacement(User $student): ?PklPlacement
    {
        /** @var PklPlacement|null */
        return PklPlacement::query()
            ->with('workUnit')
            ->where('user_id', $student->id)
            ->where('status', PklPlacement::STATUS_ACTIVE)
            ->latest('id')
            ->first();
    }

    /**
     * Daftar hari kerja efektif siswa: dari snapshot penempatan bila ada,
     * atau dari jam kerja perusahaan sebagai cadangan.
     *
     * @return list<string>
     */
    public function resolveWorkDaysForStudent(User $student, ?Perusahaan $company = null): array
    {
        $placement = $this->findActivePlacement($student);

        if ($placement !== null) {
            return $placement->hariKerja();
        }

        $company ??= $this->resolveCompanyForStudent($student);

        return $company->hariKerja();
    }

    /**
     * Mengembalikan keterangan hari libur jika tanggal termasuk akhir pekan (Sabtu/Minggu)
     * atau tanggal merah (nasional / khusus perusahaan), atau null jika hari kerja.
     */
    /**
     * Mengembalikan keterangan hari libur bila tanggal bukan hari kerja siswa
     * (berdasarkan hari kerja penempatan/perusahaan) atau termasuk tanggal merah.
     *
     * @param  list<string>|null  $hariKerja  Daftar hari kerja; null berarti mengikuti perusahaan.
     */
    public function holidayReason(CarbonInterface $date, ?Perusahaan $company = null, ?array $hariKerja = null): ?string
    {
        $localDate = Carbon::instance($date)->copy()->timezone($this->timezone());
        $namaHari = $localDate->locale('id')->translatedFormat('l');

        // Hari kerja mengikuti konfigurasi penempatan (snapshot unit) bila ada,
        // bukan sekadar Sabtu/Minggu, karena unit bisa bekerja di hari lain.
        $hariKerja ??= $company?->hariKerja() ?? Perusahaan::HARI_KERJA_DEFAULT;

        if (! in_array($namaHari, $hariKerja, true)) {
            return "Hari {$namaHari} bukan hari kerja PKL.";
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
     * Keterangan hari libur untuk seorang siswa, memakai hari kerja snapshot
     * penempatannya bila sudah ada.
     */
    public function holidayReasonForStudent(User $student, CarbonInterface $date, ?Perusahaan $company = null): ?string
    {
        $company ??= $this->resolveCompanyForStudent($student);

        return $this->holidayReason($date, $company, $this->resolveWorkDaysForStudent($student, $company));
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

        (new EloquentCollection($students->all()))->loadMissing('siswaProfile.lowongan');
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

            // Alpha hanya berlaku di dalam periode PKL: sebelum periode dimulai tidak ada
            // kewajiban absen, dan setelah periode berakhir kewajibannya juga selesai.
            $period = $this->placementPeriod($student);

            if ($period !== null) {
                if ($period['end']->lt($cutoffDate)) {
                    $cutoffDate = $period['end']->copy();
                }

                if ($period['start']->gt($today)) {
                    continue;
                }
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

            // Clamp terakhir: alpha tidak boleh dimulai sebelum periode PKL berjalan,
            // walau ada catatan absensi yang lebih awal.
            if ($period !== null && $period['start']->gt($start)) {
                $start = $period['start']->copy();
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

            // Alpha hanya dicatat pada hari kerja siswa (mengikuti snapshot unit),
            // bukan sekadar Senin–Jumat, karena unit bisa bekerja di hari lain.
            $hariKerjaSiswa = $this->resolveWorkDaysForStudent($student, $company);

            while ($cursor->lte($cutoff)) {
                $dateString = $cursor->toDateString();
                $namaHari = $cursor->locale('id')->translatedFormat('l');

                if (in_array($namaHari, $hariKerjaSiswa, true)
                    && ! isset($holidayLookup[$dateString])
                    && ! isset($existingLookup[$student->id][$dateString])) {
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
        // Sumber kebenaran penempatan adalah tabel pkl_placements; profil hanya
        // cadangan untuk data lama yang belum sempat dimigrasi.
        if ($this->findActivePlacement($student) !== null) {
            return true;
        }

        $student->loadMissing('siswaProfile');

        return $student->siswaProfile?->perusahaan_id !== null;
    }

    /**
     * Mengambil lowongan PKL tempat siswa diterima beserta periode pelaksanaannya.
     */
    public function findPlacementLowongan(User $student): ?Lowongan
    {
        $student->loadMissing('siswaProfile.lowongan');

        return $student->siswaProfile?->lowongan;
    }

    /**
     * Menentukan periode pelaksanaan PKL siswa (tanggal mulai & selesai), atau null
     * bila salah satu tanggal belum ditentukan oleh lowongan perusahaan.
     *
     * Periode lowongan menjadi acuan utama karena perusahaan menetapkannya saat membuka
     * lowongan; `tanggal_mulai_pkl` hanya dipakai sebagai cadangan bila lowongan belum
     * mencantumkan tanggal mulai.
     *
     * @return array{start: Carbon, end: Carbon}|null
     */
    public function placementPeriod(User $student): ?array
    {
        $placement = $this->findActivePlacement($student);

        $start = $placement?->tanggal_mulai;
        $end = $placement?->tanggal_selesai;

        if ($start === null || $end === null) {
            // Cadangan: lowongan yang ditempati siswa sebelum ada penempatan tersimpan.
            $student->loadMissing('siswaProfile');
            $lowongan = $this->findPlacementLowongan($student);
            $start ??= $lowongan?->tanggal_mulai ?? $student->siswaProfile?->tanggal_mulai_pkl;
            $end ??= $lowongan?->tanggal_selesai;
        }

        if ($start === null || $end === null) {
            return null;
        }

        return [
            'start' => Carbon::instance($start)->copy()->timezone($this->timezone())->startOfDay(),
            'end' => Carbon::instance($end)->copy()->timezone($this->timezone())->startOfDay(),
        ];
    }

    /**
     * Menentukan status pelaksanaan PKL siswa (Scheduled, Active, Completed, Terminated)
     * berdasarkan periode lowongan yang diterima.
     *
     * Terminated dianggap tidak relevan pada aturan bisnis project saat ini, sehingga
     * status hanya dihitung dari periode pelaksanaan yang tersedia.
     */
    public function placementStatus(User $student, ?CarbonInterface $now = null): PlacementStatus
    {
        if (! $this->hasActivePlacement($student)) {
            return PlacementStatus::Scheduled;
        }

        $period = $this->placementPeriod($student);

        if ($period === null) {
            // Tanpa periode yang jelas, siswa yang sudah diterima dianggap aktif
            // agar perilaku absensi tidak berubah dari sebelumnya.
            return PlacementStatus::Active;
        }

        $today = ($now !== null ? Carbon::instance($now) : $this->now())
            ->copy()
            ->timezone($this->timezone())
            ->startOfDay();

        if ($today->lt($period['start'])) {
            return PlacementStatus::Scheduled;
        }

        return $today->gt($period['end'])
            ? PlacementStatus::Completed
            : PlacementStatus::Active;
    }

    /**
     * Memastikan siswa berada pada periode PKL aktif sebelum diizinkan mencatat
     * aktivitas baru. Validasi ini wajib dilakukan di backend, bukan hanya di frontend.
     *
     * @throws ValidationException
     */
    public function ensurePlacementAllowsActivity(User $student, ?CarbonInterface $now = null): void
    {
        $status = $this->placementStatus($student, $now);

        if ($status->allowsActivity()) {
            return;
        }

        $period = $this->placementPeriod($student);
        $startLabel = $period['start']->locale('id')->translatedFormat('d F Y');
        $endLabel = $period['end']->locale('id')->translatedFormat('d F Y');

        $message = match ($status) {
            PlacementStatus::Scheduled => "Periode PKL Anda baru dimulai pada {$startLabel}. Absensi dan jurnal belum dapat diisi.",
            PlacementStatus::Completed => "Periode PKL Anda telah berakhir pada {$endLabel}. Absensi dan jurnal baru sudah ditutup.",
            default => 'Status peserta PKL Anda tidak lagi aktif.',
        };

        throw ValidationException::withMessages(['absensi' => $message]);
    }

    /**
     * Mengambil perusahaan tempat siswa menjalani PKL (atau null jika belum diterima).
     */
    public function findCompanyForStudent(User $student): ?Perusahaan
    {
        // Perusahaan mengikuti penempatan aktif bila ada; profil jadi cadangan.
        $placement = $this->findActivePlacement($student);

        if ($placement !== null) {
            $placement->loadMissing('perusahaan');

            return $placement->perusahaan;
        }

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
