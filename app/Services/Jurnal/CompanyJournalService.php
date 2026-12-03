<?php

declare(strict_types=1);

namespace App\Services\Jurnal;

use App\Models\Jurnal;
use App\Models\Perusahaan;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Class CompanyJournalService
 *
 * Domain jurnal untuk role perusahaan: daftar jurnal siswa binaan pada suatu periode,
 * pencarian & filter, statistik card harian, serta pengambilan detail laporan.
 */
class CompanyJournalService
{
    /**
     * Mengambil query dasar daftar siswa PKL binaan perusahaan.
     *
     * Query ini dipakai bersama oleh statistik jurnal dan pengecekan kepemilikan
     * agar aturan cakupan siswa perusahaan tidak terduplikasi.
     *
     * @return Builder<User>
     */
    public function baseCompanyStudentsQuery(Perusahaan $company): Builder
    {
        return User::query()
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
    }

    /**
     * Mengambil query daftar jurnal siswa binaan perusahaan pada rentang tanggal
     * dengan dukungan pencarian nama, filter kegiatan, dan filter divisi.
     *
     * @param  array{search?: string|null, divisi?: string|null, kegiatan?: string|null}  $filters
     * @return Builder<Jurnal>
     */
    public function companyJournalQuery(
        Perusahaan $company,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        array $filters = []
    ): Builder {
        $start = Carbon::instance($startDate)->toDateString();
        $end = Carbon::instance($endDate)->toDateString();
        $search = trim((string) ($filters['search'] ?? ''));
        $kegiatan = $filters['kegiatan'] ?? null;
        $divisi = $filters['divisi'] ?? null;

        $query = Jurnal::query()
            ->with(['user.siswaProfile'])
            ->whereBetween('tanggal', [$start, $end])
            ->where(function (Builder $companyQuery) use ($company): void {
                $companyQuery->where('perusahaan_id', $company->id);

                if ($company->is_default) {
                    $companyQuery->orWhereHas('user.siswaProfile', function (Builder $profileQuery): void {
                        $profileQuery->whereNull('perusahaan_id');
                    });
                }
            });

        if ($search !== '') {
            $query->whereHas('user', function (Builder $userQuery) use ($search): void {
                $userQuery->where('name', 'like', "%{$search}%");
            });
        }

        if ($kegiatan !== null && $kegiatan !== '' && $kegiatan !== 'semua') {
            $query->where('kegiatan', $kegiatan);
        }

        if ($divisi !== null && $divisi !== '' && $divisi !== 'semua') {
            $query->whereHas('user.siswaProfile', function (Builder $profileQuery) use ($divisi): void {
                $profileQuery->where('divisi', $divisi);
            });
        }

        return $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id');
    }

    /**
     * Mengambil daftar jurnal perusahaan secara terpaginasi.
     *
     * @param  array{search?: string|null, divisi?: string|null, kegiatan?: string|null}  $filters
     * @return LengthAwarePaginator<int, Jurnal>
     */
    public function companyJournalPaginated(
        Perusahaan $company,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->companyJournalQuery($company, $startDate, $endDate, $filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Menghitung statistik jurnal harian perusahaan pada satu tanggal:
     * total siswa PKL, jumlah siswa yang mengisi, belum mengisi, dan tidak mengisi
     * (hari kerja yang berlalu tanpa laporan).
     *
     * @return array{
     *     total_siswa: int,
     *     total_mengisi: int,
     *     belum_mengisi: int,
     *     total_tidak_mengisi: int,
     * }
     */
    public function getCompanyDailyStats(Perusahaan $company, CarbonInterface $date): array
    {
        $day = Carbon::instance($date)->copy()->startOfDay();
        $dateString = $day->toDateString();

        /** @var Collection<int, User> $students */
        $students = $this->baseCompanyStudentsQuery($company)->get();

        $totalSiswa = $students->count();

        if ($totalSiswa === 0) {
            return [
                'total_siswa' => 0,
                'total_mengisi' => 0,
                'belum_mengisi' => 0,
                'total_tidak_mengisi' => 0,
            ];
        }

        $studentIds = $students->pluck('id');

        /** @var Collection<int, int> $filledStudentIds */
        $filledStudentIds = Jurnal::query()
            ->whereIn('user_id', $studentIds)
            ->whereDate('tanggal', $dateString)
            ->pluck('user_id')
            ->unique();

        $totalMengisi = $filledStudentIds->count();

        // Siswa yang belum pernah mengisi jurnal apa pun s/d tanggal tertentu dianggap "belum mengisi",
        // sedangkan siswa yang sudah pernah mengisi namun melewatkan tanggal ini dianggap "tidak mengisi".
        /** @var Collection<int, int> $everFilledStudentIds */
        $everFilledStudentIds = Jurnal::query()
            ->whereIn('user_id', $studentIds)
            ->whereDate('tanggal', '<=', $dateString)
            ->pluck('user_id')
            ->unique();

        $totalTidakMengisi = $studentIds
            ->reject(fn (int $id): bool => $filledStudentIds->contains($id))
            ->filter(fn (int $id): bool => $everFilledStudentIds->contains($id))
            ->count();

        $belumMengisi = max(0, $totalSiswa - $totalMengisi - $totalTidakMengisi);

        return [
            'total_siswa' => $totalSiswa,
            'total_mengisi' => $totalMengisi,
            'belum_mengisi' => $belumMengisi,
            'total_tidak_mengisi' => $totalTidakMengisi,
        ];
    }

    /**
     * Mengambil detail satu laporan jurnal yang berada di bawah naungan perusahaan.
     */
    public function findCompanyJournal(Perusahaan $company, int $journalId): ?Jurnal
    {
        /** @var Jurnal|null */
        return Jurnal::query()
            ->with('user.siswaProfile')
            ->where('perusahaan_id', $company->id)
            ->whereKey($journalId)
            ->first();
    }
}
