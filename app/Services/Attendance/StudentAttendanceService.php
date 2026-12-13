<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\PlacementStatus;
use App\Models\Absensi;
use App\Models\Perusahaan;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Class StudentAttendanceService
 *
 * Mengelola alur absensi harian siswa PKL: pencatatan absen masuk & pulang,
 * status tombol real-time, ringkasan statistik, rekap bulanan, dan riwayat absensi.
 */
class StudentAttendanceService
{
    public function __construct(
        private readonly AttendanceContextService $context
    ) {}

    /**
     * Menyelaraskan status Alpha otomatis untuk hari kerja yang telah terlewat.
     */
    public function syncStudentAlpha(User $student, ?CarbonInterface $upToDate = null): void
    {
        $company = $this->context->resolveCompanyForStudent($student);
        $this->context->syncMissingAlpha(collect([$student]), $company, $upToDate);
    }

    /**
     * Mengambil catatan absensi siswa pada tanggal tertentu (default: hari ini).
     */
    public function getStudentAttendanceForDate(User $student, ?CarbonInterface $date = null): ?Absensi
    {
        $targetDate = ($date !== null ? Carbon::instance($date) : $this->context->now())
            ->copy()
            ->timezone($this->context->timezone())
            ->toDateString();

        /** @var Absensi|null */
        return Absensi::query()
            ->where('user_id', $student->id)
            ->whereDate('tanggal', $targetDate)
            ->first();
    }

    /**
     * Memproses klik tombol "Absen" oleh siswa secara real-time (Absen Masuk atau Absen Pulang).
     *
     * Aturan waktu mengikuti konfigurasi perusahaan:
     * - Absen masuk dibuka mulai `jam_masuk_mulai` (default 05:00).
     * - Absen masuk dianggap tepat waktu s/d `jam_masuk_selesai` (default 07:00).
     * - Lewat dari `jam_masuk_selesai` (mis. 07:01), status masuk ditandai terlambat (`is_terlambat = true`).
     * - Absen pulang dapat dilakukan mulai `jam_pulang` (default 15:00).
     *
     * @return array{type: string, absensi: Absensi, message: string}
     *
     * @throws ValidationException
     */
    public function recordStudentAttendance(User $student, ?CarbonInterface $currentTime = null): array
    {
        $now = ($currentTime !== null ? Carbon::instance($currentTime) : $this->context->now())
            ->copy()
            ->timezone($this->context->timezone());

        // Absensi baru hanya boleh dicatat saat periode PKL sedang berjalan.
        $this->context->ensurePlacementAllowsActivity($student, $now);

        $company = $this->context->resolveCompanyForStudent($student);
        $holidayReason = $this->context->holidayReasonForStudent($student, $now, $company);

        if ($holidayReason !== null) {
            throw ValidationException::withMessages([
                'absensi' => "{$holidayReason} Absensi tidak tersedia.",
            ]);
        }

        $today = $now->toDateString();
        $timeFull = $now->format('H:i:s');
        $timeMinute = $now->format('H:i');

        return DB::transaction(function () use ($student, $company, $today, $timeFull, $timeMinute, $now): array {
            $existing = Absensi::query()
                ->where('user_id', $student->id)
                ->whereDate('tanggal', $today)
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                return $this->processCheckIn($student, $company, $today, $timeFull, $timeMinute, $now);
            }

            if ($existing->status === AttendanceStatus::Alpha) {
                throw ValidationException::withMessages([
                    'absensi' => 'Anda sudah tercatat Alpha untuk hari ini.',
                ]);
            }

            if ($existing->status !== AttendanceStatus::Hadir) {
                throw ValidationException::withMessages([
                    'absensi' => "Anda sudah tercatat {$existing->status->label()} untuk hari ini.",
                ]);
            }

            if (! empty($existing->jam_pulang)) {
                throw ValidationException::withMessages([
                    'absensi' => 'Anda sudah menyelesaikan absen masuk dan absen pulang hari ini.',
                ]);
            }

            return $this->processCheckOut($student, $existing, $company, $timeFull, $timeMinute);
        });
    }

    /**
     * Menentukan status tombol "Absen" siswa secara real-time berdasarkan kondisi hari ini
     * dan jadwal jam masuk / pulang perusahaan.
     *
     * @return array{
     *     action: string,
     *     disabled: bool,
     *     hint: string,
     * }
     */
    public function getStudentButtonState(
        User $student,
        ?Absensi $todayAttendance = null,
        ?Perusahaan $company = null,
        ?CarbonInterface $currentTime = null
    ): array {
        $now = ($currentTime !== null ? Carbon::instance($currentTime) : $this->context->now())
            ->copy()
            ->timezone($this->context->timezone());
        $company ??= $this->context->resolveCompanyForStudent($student);
        $todayAttendance ??= $this->getStudentAttendanceForDate($student, $now);

        // Di luar periode PKL, tombol absen dikunci pada backend mengikuti status pelaksanaan.
        $placementStatus = $this->context->placementStatus($student, $now);

        if (! $placementStatus->allowsActivity()) {
            $period = $this->context->placementPeriod($student);
            $label = $period !== null
                ? $period['start']->locale('id')->translatedFormat('d F Y') . ' - ' . $period['end']->locale('id')->translatedFormat('d F Y')
                : null;

            return [
                'action' => $placementStatus->value,
                'disabled' => true,
                'hint' => match ($placementStatus) {
                    PlacementStatus::Scheduled => 'Periode PKL Anda belum dimulai' . ($label !== null ? " ({$label})." : '.'),
                    PlacementStatus::Completed => 'Periode PKL Anda telah berakhir' . ($label !== null ? " ({$label})." : '.'),
                    default => 'Status peserta PKL Anda tidak lagi aktif.',
                },
            ];
        }

        $schedule = $this->context->resolveScheduleForStudent($student, $company);
        $timeMinute = $now->format('H:i');
        $startMinute = $schedule['jam_masuk_mulai'];
        $endMinute = $schedule['jam_masuk_selesai'];
        $checkoutMinute = $schedule['jam_pulang'];

        if ($todayAttendance === null) {
            $holidayReason = $this->context->holidayReasonForStudent($student, $now, $company);

            if ($holidayReason !== null) {
                return [
                    'action' => 'holiday',
                    'disabled' => true,
                    'hint' => $holidayReason,
                ];
            }

            if ($timeMinute < $startMinute) {
                return [
                    'action' => 'waiting_checkin',
                    'disabled' => true,
                    'hint' => "Absen masuk dibuka pukul {$startMinute} - {$endMinute} WIB.",
                ];
            }

            if ($timeMinute >= $checkoutMinute) {
                return [
                    'action' => 'closed',
                    'disabled' => true,
                    'hint' => "Waktu absen masuk hari ini sudah ditutup (batas pulang {$checkoutMinute} WIB).",
                ];
            }

            return [
                'action' => 'checkin',
                'disabled' => false,
                'hint' => $timeMinute > $endMinute
                    ? "Melewati batas {$endMinute} WIB (tercatat terlambat)."
                    : "Batas tepat waktu hingga pukul {$endMinute} WIB.",
            ];
        }

        if ($todayAttendance->status === AttendanceStatus::Alpha) {
            return [
                'action' => 'alpha',
                'disabled' => true,
                'hint' => 'Anda tercatat Alpha untuk hari ini karena tidak absen dan tanpa izin.',
            ];
        }

        if ($todayAttendance->status !== AttendanceStatus::Hadir) {
            return [
                'action' => 'leave',
                'disabled' => true,
                'hint' => 'Anda sudah mengajukan keterangan untuk hari ini.',
            ];
        }

        if (empty($todayAttendance->jam_pulang)) {
            $canCheckout = $timeMinute >= $checkoutMinute;

            return [
                'action' => $canCheckout ? 'checkout' : 'waiting_checkout',
                'disabled' => ! $canCheckout,
                'hint' => $canCheckout
                    ? 'Silakan lakukan absen pulang sekarang.'
                    : "Absen pulang dibuka mulai pukul {$checkoutMinute} WIB.",
            ];
        }

        return [
            'action' => 'done',
            'disabled' => true,
            'hint' => "Masuk {$todayAttendance->formattedJamMasuk()} WIB • Pulang {$todayAttendance->formattedJamPulang()} WIB",
        ];
    }

    /**
     * Menghitung ringkasan total absensi untuk 4 card di halaman Absensi Siswa secara real-time.
     *
     * @return array{
     *     total_absensi: int,
     *     total_kehadiran: int,
     *     total_izin_sakit: int,
     *     total_alpha: int,
     * }
     */
    public function getStudentSummary(User $student): array
    {
        $counts = Absensi::query()
            ->where('user_id', $student->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $hadir = (int) ($counts[AttendanceStatus::Hadir->value] ?? 0);
        $izin = (int) ($counts[AttendanceStatus::Izin->value] ?? 0);
        $sakit = (int) ($counts[AttendanceStatus::Sakit->value] ?? 0);
        $dispensasi = (int) ($counts[AttendanceStatus::Dispensasi->value] ?? 0);
        $alpha = (int) ($counts[AttendanceStatus::Alpha->value] ?? 0);

        return [
            'total_absensi' => $hadir + $izin + $sakit + $dispensasi + $alpha,
            'total_kehadiran' => $hadir,
            'total_izin_sakit' => $izin + $sakit + $dispensasi,
            'total_alpha' => $alpha,
        ];
    }

    /**
     * Menghitung rekapitulasi absensi bulanan siswa untuk widget dashboard utama siswa.
     *
     * @return array{
     *     month_label: string,
     *     total: int,
     *     hadir: int,
     *     izin_sakit: int,
     *     alpha: int,
     *     hadir_percent: float,
     *     izin_sakit_percent: float,
     *     alpha_percent: float,
     * }
     */
    public function getStudentMonthlyRecap(User $student, ?CarbonInterface $month = null): array
    {
        $targetMonth = ($month !== null ? Carbon::instance($month) : $this->context->now())
            ->copy()
            ->timezone($this->context->timezone());

        $counts = Absensi::query()
            ->where('user_id', $student->id)
            ->whereBetween('tanggal', [
                $targetMonth->copy()->startOfMonth()->toDateString(),
                $targetMonth->copy()->endOfMonth()->toDateString(),
            ])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $hadir = (int) ($counts[AttendanceStatus::Hadir->value] ?? 0);
        $izinSakit = (int) ($counts[AttendanceStatus::Izin->value] ?? 0)
            + (int) ($counts[AttendanceStatus::Sakit->value] ?? 0)
            + (int) ($counts[AttendanceStatus::Dispensasi->value] ?? 0);
        $alpha = (int) ($counts[AttendanceStatus::Alpha->value] ?? 0);
        $total = $hadir + $izinSakit + $alpha;

        $divisor = $total > 0 ? $total : 1;

        return [
            'month_label' => mb_strtoupper($targetMonth->copy()->locale('id')->translatedFormat('F Y')),
            'total' => $total,
            'hadir' => $hadir,
            'izin_sakit' => $izinSakit,
            'alpha' => $alpha,
            'hadir_percent' => $total > 0 ? round(($hadir / $divisor) * 100, 1) : 0.0,
            'izin_sakit_percent' => $total > 0 ? round(($izinSakit / $divisor) * 100, 1) : 0.0,
            'alpha_percent' => $total > 0 ? round(($alpha / $divisor) * 100, 1) : 0.0,
        ];
    }

    /**
     * Mengambil daftar riwayat absensi siswa secara terpaginasi.
     *
     * @return LengthAwarePaginator<int, Absensi>
     */
    public function getStudentAttendanceHistory(User $student, int $perPage = 10): LengthAwarePaginator
    {
        return Absensi::query()
            ->where('user_id', $student->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mencatat absen masuk siswa sekaligus mengecek batas keterlambatan perusahaan.
     *
     * @return array{type: string, absensi: Absensi, message: string}
     *
     * @throws ValidationException
     */
    protected function processCheckIn(
        User $student,
        Perusahaan $company,
        string $today,
        string $timeFull,
        string $timeMinute,
        Carbon $now
    ): array {
        $schedule = $this->context->resolveScheduleForStudent($student, $company);
        $startMinute = $schedule['jam_masuk_mulai'];
        $endMinute = $schedule['jam_masuk_selesai'];
        $checkoutMinute = $schedule['jam_pulang'];

        if ($timeMinute < $startMinute) {
            throw ValidationException::withMessages([
                'absensi' => "Absen masuk baru dibuka mulai pukul {$startMinute} WIB.",
            ]);
        }

        if ($timeMinute >= $checkoutMinute) {
            throw ValidationException::withMessages([
                'absensi' => "Waktu absen masuk telah ditutup karena sudah memasuki jam pulang ({$checkoutMinute} WIB).",
            ]);
        }

        $isTerlambat = $timeMinute > $endMinute;
        $keterangan = null;

        if ($isTerlambat) {
            $deadline = Carbon::parse("{$today} {$endMinute}", $this->context->timezone());
            $lateMinutes = (int) $deadline->diffInMinutes($now);
            $keterangan = $this->formatLateDuration($lateMinutes);
        }

        /** @var Absensi $absensi */
        $absensi = Absensi::query()->create([
            'user_id' => $student->id,
            'perusahaan_id' => $company->id,
            'tanggal' => $today,
            'status' => AttendanceStatus::Hadir,
            'jam_masuk' => $timeFull,
            'is_terlambat' => $isTerlambat,
            'keterangan' => $keterangan,
        ]);

        $message = $isTerlambat
            ? "Absen masuk berhasil dicatat pada {$timeMinute} WIB (Terlambat)."
            : "Absen masuk berhasil dicatat pada {$timeMinute} WIB (Tepat Waktu).";

        return [
            'type' => 'checkin',
            'absensi' => $absensi,
            'message' => $message,
        ];
    }

    /**
     * Mencatat absen pulang siswa sesuai jam pulang yang ditentukan perusahaan.
     *
     * @return array{type: string, absensi: Absensi, message: string}
     *
     * @throws ValidationException
     */
    protected function processCheckOut(
        User $student,
        Absensi $absensi,
        Perusahaan $company,
        string $timeFull,
        string $timeMinute
    ): array {
        $checkoutMinute = $this->context->resolveScheduleForStudent($student, $company)['jam_pulang'];

        if ($timeMinute < $checkoutMinute) {
            throw ValidationException::withMessages([
                'absensi' => "Absen pulang baru dapat dilakukan mulai pukul {$checkoutMinute} WIB.",
            ]);
        }

        $absensi->update([
            'jam_pulang' => $timeFull,
        ]);

        return [
            'type' => 'checkout',
            'absensi' => $absensi->fresh() ?? $absensi,
            'message' => "Absen pulang berhasil dicatat pada {$timeMinute} WIB.",
        ];
    }

    /**
     * Memformat durasi keterlambatan dalam bahasa Indonesia yang mudah dibaca.
     */
    protected function formatLateDuration(int $totalMinutes): string
    {
        if ($totalMinutes < 60) {
            return "Terlambat {$totalMinutes} menit";
        }

        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        if ($minutes === 0) {
            return "Terlambat {$hours} jam";
        }

        return "Terlambat {$hours} jam {$minutes} menit";
    }
}
