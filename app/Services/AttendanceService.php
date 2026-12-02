<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Absensi;
use App\Models\Perusahaan;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class AttendanceService
 *
 * Layanan terpusat untuk mengelola seluruh logika bisnis absensi siswa PKL
 * serta integrasi real-time dengan halaman monitoring perusahaan.
 */
class AttendanceService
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

    /**
     * Mengambil catatan absensi siswa pada tanggal tertentu (default: hari ini).
     */
    public function getStudentAttendanceForDate(User $student, ?CarbonInterface $date = null): ?Absensi
    {
        $targetDate = ($date !== null ? Carbon::instance($date) : $this->now())
            ->copy()
            ->timezone($this->timezone())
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
        $now = ($currentTime !== null ? Carbon::instance($currentTime) : $this->now())
            ->copy()
            ->timezone($this->timezone());

        $company = $this->resolveCompanyForStudent($student);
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

            return $this->processCheckOut($existing, $company, $timeFull, $timeMinute);
        });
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
        $startMinute = $company->jamMasukMulaiFormatted();
        $endMinute = $company->jamMasukSelesaiFormatted();
        $checkoutMinute = $company->jamPulangFormatted();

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
            $deadline = Carbon::parse("{$today} {$endMinute}", $this->timezone());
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
        Absensi $absensi,
        Perusahaan $company,
        string $timeFull,
        string $timeMinute
    ): array {
        $checkoutMinute = $company->jamPulangFormatted();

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

    /**
     * Mencatat pengajuan ketidakhadiran siswa (Izin, Sakit, atau Dispensasi Sekolah)
     * untuk satu hari maupun rentang tanggal tertentu beserta lampiran bukti opsional.
     *
     * @return Collection<int, Absensi>
     *
     * @throws ValidationException
     */
    public function recordStudentLeave(
        User $student,
        AttendanceStatus $status,
        string $keterangan,
        ?CarbonInterface $startDate = null,
        ?CarbonInterface $endDate = null,
        ?string $lampiranPath = null
    ): Collection {
        if (! in_array($status, [AttendanceStatus::Izin, AttendanceStatus::Sakit, AttendanceStatus::Dispensasi], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status pengajuan hanya boleh Izin, Sakit, atau Dispensasi Sekolah.',
            ]);
        }

        $timezone = $this->timezone();
        $start = ($startDate !== null ? Carbon::instance($startDate) : $this->now())
            ->copy()
            ->timezone($timezone)
            ->startOfDay();

        $end = ($endDate !== null ? Carbon::instance($endDate) : $start->copy())
            ->copy()
            ->timezone($timezone)
            ->startOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            ]);
        }

        $totalDays = (int) $start->diffInDays($end) + 1;

        if ($totalDays > 31) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Rentang pengajuan izin maksimal 31 hari dalam satu pengajuan.',
            ]);
        }

        $company = $this->resolveCompanyForStudent($student);
        $todayString = $this->now()->toDateString();
        $startString = $start->toDateString();
        $endString = $end->toDateString();
        $dates = [];

        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $dates[] = $cursor->toDateString();
        }

        return DB::transaction(function () use ($student, $company, $dates, $startString, $endString, $todayString, $status, $keterangan, $lampiranPath): Collection {
            /** @var Absensi|null $activeLeave */
            $activeLeave = Absensi::query()
                ->where('user_id', $student->id)
                ->whereDate('tanggal', '>=', $todayString)
                ->whereIn('status', AttendanceStatus::excusedValues())
                ->orderByDesc('tanggal')
                ->lockForUpdate()
                ->first();

            if ($activeLeave !== null) {
                $returnDate = $activeLeave->tanggal->copy()->addDay()->format('d/m/Y');

                throw ValidationException::withMessages([
                    'status' => "Anda masih dalam masa izin hingga {$activeLeave->tanggal->format('d/m/Y')}. Pengajuan baru dapat dilakukan mulai {$returnDate}.",
                ]);
            }

            /** @var Collection<int, Absensi> $conflicts */
            $conflicts = Absensi::query()
                ->where('user_id', $student->id)
                ->whereBetween('tanggal', [$startString, $endString])
                ->lockForUpdate()
                ->get();

            if ($conflicts->isNotEmpty()) {
                $conflictDates = $conflicts
                    ->map(fn (Absensi $item): string => $item->tanggal->format('d/m/Y'))
                    ->implode(', ');

                throw ValidationException::withMessages([
                    'tanggal_mulai' => "Absensi atau izin pada tanggal {$conflictDates} sudah tercatat sebelumnya.",
                ]);
            }

            /** @var Collection<int, Absensi> $created */
            $created = collect();
            $cleanReason = trim($keterangan);

            foreach ($dates as $dateString) {
                $created->push(Absensi::query()->create([
                    'user_id' => $student->id,
                    'perusahaan_id' => $company->id,
                    'tanggal' => $dateString,
                    'status' => $status,
                    'keterangan' => $cleanReason,
                    'lampiran_path' => $lampiranPath,
                ]));
            }

            return $created;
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
        $now = ($currentTime !== null ? Carbon::instance($currentTime) : $this->now())
            ->copy()
            ->timezone($this->timezone());
        $company ??= $this->resolveCompanyForStudent($student);
        $todayAttendance ??= $this->getStudentAttendanceForDate($student, $now);

        $timeMinute = $now->format('H:i');
        $startMinute = $company->jamMasukMulaiFormatted();
        $endMinute = $company->jamMasukSelesaiFormatted();
        $checkoutMinute = $company->jamPulangFormatted();

        if ($todayAttendance === null) {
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
     * Menentukan status tombol "Buat Izin" siswa secara real-time.
     * Jika siswa masih berada dalam masa izin/sakit/dispensasi (mis. tanggal 2-5),
     * tombol dinonaktifkan otomatis hingga tanggal kembali masuk (tanggal 6).
     *
     * @return array{
     *     disabled: bool,
     *     until: string|null,
     *     return_date: string|null,
     *     hint: string,
     * }
     */
    public function getStudentLeaveButtonState(
        User $student,
        ?CarbonInterface $currentTime = null
    ): array {
        $today = ($currentTime !== null ? Carbon::instance($currentTime) : $this->now())
            ->copy()
            ->timezone($this->timezone())
            ->startOfDay();

        /** @var Absensi|null $latestActiveLeave */
        $latestActiveLeave = Absensi::query()
            ->where('user_id', $student->id)
            ->whereDate('tanggal', '>=', $today->toDateString())
            ->whereIn('status', AttendanceStatus::excusedValues())
            ->orderByDesc('tanggal')
            ->first();

        if ($latestActiveLeave === null) {
            return [
                'disabled' => false,
                'until' => null,
                'return_date' => null,
                'hint' => 'Ajukan izin, sakit, atau dispensasi sekolah.',
            ];
        }

        $returnDate = $latestActiveLeave->tanggal->copy()->addDay();

        return [
            'disabled' => true,
            'until' => $latestActiveLeave->tanggal->toDateString(),
            'return_date' => $returnDate->toDateString(),
            'hint' => "Izin aktif s/d {$latestActiveLeave->tanggal->format('d/m/Y')}. Tombol aktif kembali pada {$returnDate->format('d/m/Y')}.",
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
        $targetMonth = ($month !== null ? Carbon::instance($month) : $this->now())
            ->copy()
            ->timezone($this->timezone());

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
     * Mengambil query dasar daftar siswa PKL yang berada di bawah naungan perusahaan.
     *
     * @return Builder<User>
     */
    protected function baseCompanyStudentsQuery(Perusahaan $company, ?string $divisi = null): Builder
    {
        $query = User::query()
            ->whereHas('roles', function (Builder $roleQuery): void {
                $roleQuery->where('name', 'siswa');
            })
            ->where(function (Builder $companyQuery) use ($company): void {
                $companyQuery->whereHas('siswaProfile', function (Builder $profileQuery) use ($company): void {
                    $profileQuery->where('perusahaan_id', $company->id);

                    if ($company->is_default) {
                        $profileQuery->orWhereNull('perusahaan_id');
                    }
                });

                if ($company->is_default) {
                    $companyQuery->orWhereDoesntHave('siswaProfile');
                }
            });

        if ($divisi !== null && $divisi !== '' && $divisi !== 'semua') {
            $query->whereHas('siswaProfile', function (Builder $profileQuery) use ($divisi): void {
                $profileQuery->where('divisi', $divisi);
            });
        }

        return $query;
    }

    /**
     * Menghitung statistik real-time untuk 5 card ringkasan di halaman Absensi Perusahaan
     * pada tanggal tertentu.
     *
     * @return array{
     *     total_siswa: int,
     *     total_kehadiran: int,
     *     belum_absen: int,
     *     total_izin_sakit: int,
     *     total_alpha: int,
     * }
     */
    public function getCompanyDailyStats(
        Perusahaan $company,
        CarbonInterface $date,
        ?string $divisi = null
    ): array {
        $dateString = Carbon::instance($date)->toDateString();

        $studentIds = $this->baseCompanyStudentsQuery($company, $divisi)
            ->pluck('users.id');

        $totalSiswa = $studentIds->count();

        if ($totalSiswa === 0) {
            return [
                'total_siswa' => 0,
                'total_kehadiran' => 0,
                'belum_absen' => 0,
                'total_izin_sakit' => 0,
                'total_alpha' => 0,
            ];
        }

        $statusCounts = Absensi::query()
            ->whereIn('user_id', $studentIds)
            ->whereDate('tanggal', $dateString)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $hadir = (int) ($statusCounts[AttendanceStatus::Hadir->value] ?? 0);
        $izinSakit = (int) ($statusCounts[AttendanceStatus::Izin->value] ?? 0)
            + (int) ($statusCounts[AttendanceStatus::Sakit->value] ?? 0)
            + (int) ($statusCounts[AttendanceStatus::Dispensasi->value] ?? 0);
        $alpha = (int) ($statusCounts[AttendanceStatus::Alpha->value] ?? 0);
        $belumAbsen = max(0, $totalSiswa - ($hadir + $izinSakit + $alpha));

        return [
            'total_siswa' => $totalSiswa,
            'total_kehadiran' => $hadir,
            'belum_absen' => $belumAbsen,
            'total_izin_sakit' => $izinSakit,
            'total_alpha' => $alpha,
        ];
    }

    /**
     * Mengambil query daftar siswa beserta data absensi pada tanggal yang dipilih
     * dengan dukungan pencarian nama, filter divisi, dan filter status.
     *
     * @param  array{search?: string|null, divisi?: string|null, status?: string|null}  $filters
     * @return Builder<User>
     */
    public function getCompanyAttendanceQuery(
        Perusahaan $company,
        CarbonInterface $date,
        array $filters = []
    ): Builder {
        $dateString = Carbon::instance($date)->toDateString();
        $search = trim((string) ($filters['search'] ?? ''));
        $divisi = $filters['divisi'] ?? null;
        $status = $filters['status'] ?? null;

        $query = $this->baseCompanyStudentsQuery($company, $divisi)
            ->with([
                'siswaProfile',
                'absensis' => function ($absensiQuery) use ($dateString): void {
                    $absensiQuery->whereDate('tanggal', $dateString);
                },
            ]);

        if ($search !== '') {
            $query->where('users.name', 'like', "%{$search}%");
        }

        if ($status !== null && $status !== '' && $status !== 'semua') {
            if ($status === 'belum_absen') {
                $query->whereDoesntHave('absensis', function (Builder $absensiQuery) use ($dateString): void {
                    $absensiQuery->whereDate('tanggal', $dateString);
                });
            } elseif ($status === 'terlambat') {
                $query->whereHas('absensis', function (Builder $absensiQuery) use ($dateString): void {
                    $absensiQuery
                        ->whereDate('tanggal', $dateString)
                        ->where('status', AttendanceStatus::Hadir->value)
                        ->where('is_terlambat', true);
                });
            } else {
                $query->whereHas('absensis', function (Builder $absensiQuery) use ($dateString, $status): void {
                    $absensiQuery
                        ->whereDate('tanggal', $dateString)
                        ->where('status', $status);
                });
            }
        }

        // Prioritaskan siswa yang sudah melakukan absensi pada tanggal terpilih di urutan atas
        return $query
            ->orderByRaw(
                'CASE WHEN EXISTS (SELECT 1 FROM absensis WHERE absensis.user_id = users.id AND DATE(absensis.tanggal) = ?) THEN 0 ELSE 1 END ASC',
                [$dateString]
            )
            ->orderByRaw(
                '(SELECT updated_at FROM absensis WHERE absensis.user_id = users.id AND DATE(absensis.tanggal) = ? LIMIT 1) DESC',
                [$dateString]
            )
            ->orderBy('users.name');
    }

    /**
     * Mengambil data absensi perusahaan secara terpaginasi untuk tabel utama.
     *
     * @param  array{search?: string|null, divisi?: string|null, status?: string|null}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function getCompanyAttendancePaginated(
        Perusahaan $company,
        CarbonInterface $date,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->getCompanyAttendanceQuery($company, $date, $filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mengambil daftar pilihan divisi yang unik dari profil siswa perusahaan,
     * digabung dengan daftar divisi bawaan.
     *
     * @return Collection<int, string>
     */
    public function getAvailableDivisions(Perusahaan $company): Collection
    {
        /** @var Collection<int, string> $dbDivisions */
        $dbDivisions = $this->baseCompanyStudentsQuery($company)
            ->with('siswaProfile')
            ->get()
            ->pluck('siswaProfile.divisi')
            ->filter(fn (mixed $divisi): bool => is_string($divisi) && $divisi !== '')
            ->unique()
            ->values();

        return collect(self::DEFAULT_DIVISIONS)
            ->merge($dbDivisions)
            ->unique()
            ->values();
    }

    /**
     * Memformat metadata paginasi Laravel ke struktur array konsisten untuk view dan JSON.
     *
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{current_page: int, last_page: int, per_page: int, total: int, from: int, to: int}
     */
    public function formatPagination(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem() ?? 0,
            'to' => $paginator->lastItem() ?? 0,
        ];
    }

    /**
     * Menghasilkan response unduhan CSV UTF-8 BOM yang kompatibel dengan Excel.
     *
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int>>  $rows
     */
    public function streamCsvDownload(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Excel membaca karakter Indonesia dengan tepat
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Mengubah data seorang siswa + absensinya menjadi struktur array siap JSON
     * untuk pembaruan tabel perusahaan secara real-time.
     *
     * @return array{
     *     user_id: int,
     *     name: string,
     *     divisi: string,
     *     tanggal_formatted: string,
     *     status_key: string,
     *     status_label: string,
     *     status_badge_class: string,
     *     jam_masuk: string|null,
     *     is_terlambat: bool,
     *     jam_masuk_badge_class: string,
     *     jam_pulang: string|null,
     *     jam_pulang_badge_class: string,
     *     keterangan: string,
     *     lampiran_url: string|null,
     * }
     */
    public function formatCompanyRow(User $student, CarbonInterface $date): array
    {
        $absensi = $student->absensis->first();

        if ($absensi === null) {
            return [
                'user_id' => $student->id,
                'name' => $student->name,
                'divisi' => $student->siswaProfile?->divisi ?? '-',
                'tanggal_formatted' => Carbon::instance($date)->copy()->locale('id')->translatedFormat('l, d F Y'),
                'status_key' => 'belum_absen',
                'status_label' => 'Belum Absen',
                'status_badge_class' => 'bg-[#ffe3fc] text-[#9c128d]',
                'jam_masuk' => null,
                'is_terlambat' => false,
                'jam_masuk_badge_class' => '',
                'jam_pulang' => null,
                'jam_pulang_badge_class' => '',
                'keterangan' => '-',
                'lampiran_url' => null,
            ];
        }

        return array_merge(
            [
                'user_id' => $student->id,
                'name' => $student->name,
                'divisi' => $student->siswaProfile?->divisi ?? '-',
            ],
            $this->formatAbsensiFields($absensi)
        );
    }

    /**
     * Mengubah data catatan absensi siswa menjadi struktur array siap JSON
     * untuk pembaruan tabel siswa secara real-time.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     tanggal_formatted: string,
     *     status_key: string,
     *     status_label: string,
     *     status_badge_class: string,
     *     jam_masuk: string|null,
     *     is_terlambat: bool,
     *     jam_masuk_badge_class: string,
     *     jam_pulang: string|null,
     *     jam_pulang_badge_class: string,
     *     keterangan: string,
     *     lampiran_url: string|null,
     * }
     */
    public function formatStudentRow(Absensi $absensi, string $studentName): array
    {
        return array_merge(
            [
                'id' => $absensi->id,
                'name' => $studentName,
            ],
            $this->formatAbsensiFields($absensi)
        );
    }

    /**
     * Memformat atribut inti model Absensi yang dipakai bersama oleh tabel siswa dan perusahaan.
     *
     * @return array{
     *     tanggal_formatted: string,
     *     status_key: string,
     *     status_label: string,
     *     status_badge_class: string,
     *     jam_masuk: string|null,
     *     is_terlambat: bool,
     *     jam_masuk_badge_class: string,
     *     jam_pulang: string|null,
     *     jam_pulang_badge_class: string,
     *     keterangan: string,
     *     lampiran_url: string|null,
     * }
     */
    protected function formatAbsensiFields(Absensi $absensi): array
    {
        $lampiranUrl = null;
        if (! empty($absensi->lampiran_path)) {
            /** @var FilesystemAdapter $publicDisk */
            $publicDisk = Storage::disk('public');
            $lampiranUrl = $publicDisk->url($absensi->lampiran_path);
        }

        return [
            'tanggal_formatted' => $absensi->formattedTanggal(),
            'status_key' => $absensi->status->value,
            'status_label' => $absensi->status->label(),
            'status_badge_class' => $absensi->status->badgeClasses(),
            'jam_masuk' => $absensi->formattedJamMasuk(),
            'is_terlambat' => $absensi->is_terlambat,
            'jam_masuk_badge_class' => $absensi->is_terlambat
                ? 'bg-[#fde6e6] text-[#6b0101]'
                : 'bg-[#e6fcee] text-[#004e1d]',
            'jam_pulang' => $absensi->formattedJamPulang(),
            'jam_pulang_badge_class' => 'bg-[#e6fcee] text-[#004e1d]',
            'keterangan' => $absensi->keterangan ?: '-',
            'lampiran_url' => $lampiranUrl,
        ];
    }
}
