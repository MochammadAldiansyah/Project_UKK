<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Absensi;
use App\Models\Perusahaan;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Class CompanyAttendanceService
 *
 * Mengelola query monitoring absensi perusahaan: daftar siswa binaan,
 * statistik harian 5 card, pencarian, filter divisi & status, dan paginasi.
 */
class CompanyAttendanceService
{
    public function __construct(
        private readonly AttendanceContextService $context
    ) {}

    /**
     * Mengambil query dasar daftar siswa PKL yang berada di bawah naungan perusahaan.
     *
     * @return Builder<User>
     */
    public function baseCompanyStudentsQuery(Perusahaan $company, ?string $divisi = null): Builder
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

        return collect(AttendanceContextService::DEFAULT_DIVISIONS)
            ->merge($dbDivisions)
            ->unique()
            ->values();
    }
}
