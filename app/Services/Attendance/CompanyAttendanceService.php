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
     * Menyelaraskan catatan Alpha otomatis untuk seluruh siswa binaan perusahaan
     * hingga tanggal yang dipilih.
     */
    public function syncCompanyAlpha(Perusahaan $company, ?CarbonInterface $upToDate = null): void
    {
        $students = $this->baseCompanyStudentsQuery($company)->get();
        $this->context->syncMissingAlpha($students, $company, $upToDate);
    }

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
        $belumAbsen = $this->context->isHoliday($date, $company)
            ? 0
            : max(0, $totalSiswa - ($hadir + $izinSakit + $alpha));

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
                if ($this->context->isHoliday($date, $company)) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereDoesntHave('absensis', function (Builder $absensiQuery) use ($dateString): void {
                        $absensiQuery->whereDate('tanggal', $dateString);
                    });
                }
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
     * Mengambil detail satu pengajuan ketidakhadiran (izin/sakit/dispensasi) yang
     * diisi siswa untuk ditampilkan pada pop-up di halaman absensi perusahaan.
     *
     * Menggabungkan seluruh hari dalam satu pengajuan (status, keterangan, dan lampiran
     * yang sama) menjadi satu rentang tanggal kontinu.
     *
     * @return array{
     *     user_id: int,
     *     nama: string,
     *     sekolah: string,
     *     divisi: string,
     *     status_key: string,
     *     status_label: string,
     *     status_badge_class: string,
     *     tanggal_mulai: string,
     *     tanggal_selesai: string,
     *     rentang_label: string,
     *     jumlah_hari: int,
     *     keterangan: string,
     *     lampiran_url: string|null,
     * }|null
     */
    public function getLeaveRequestDetail(Perusahaan $company, User $student, ?string $date = null): ?array
    {
        // Realtime: utamakan pengajuan pada tanggal terpilih. Bila tidak ada (mis. tanggal
        // berubah sebelum tabel diperbarui), gunakan pengajuan izin aktif terbaru siswa.
        $anchorQuery = Absensi::query()
            ->where('user_id', $student->id)
            ->whereIn('status', AttendanceStatus::excusedValues());

        /** @var Absensi|null $anchor */
        $anchor = null;

        if ($date !== null && trim($date) !== '') {
            $anchor = (clone $anchorQuery)->whereDate('tanggal', $date)->first();
        }

        $anchor ??= $anchorQuery->orderByDesc('tanggal')->first();

        if ($anchor === null) {
            return null;
        }

        $belongsToCompany = $anchor->perusahaan_id === $company->id
            || ($company->is_default && $student->siswaProfile?->perusahaan_id === null);

        if (! $belongsToCompany) {
            return null;
        }

        // Kumpulkan seluruh hari pengajuan yang identik (status, keterangan, lampiran).
        /** @var Collection<int, Absensi> $records */
        $records = Absensi::query()
            ->where('user_id', $student->id)
            ->where('perusahaan_id', $anchor->perusahaan_id)
            ->where('status', $anchor->status->value)
            ->where('keterangan', $anchor->keterangan)
            ->when(
                $anchor->lampiran_path === null,
                fn (Builder $query) => $query->whereNull('lampiran_path'),
                fn (Builder $query) => $query->where('lampiran_path', $anchor->lampiran_path)
            )
            ->orderBy('tanggal')
            ->get();

        /** @var Collection<int, Absensi> $contiguous */
        $contiguous = $this->contiguousRun($records, $anchor, $company);

        $start = $contiguous->first()?->tanggal ?? $anchor->tanggal;
        $end = $contiguous->last()?->tanggal ?? $anchor->tanggal;

        $lampiranUrl = null;
        if (! empty($anchor->lampiran_path)) {
            /** @var \Illuminate\Filesystem\FilesystemAdapter $publicDisk */
            $publicDisk = \Illuminate\Support\Facades\Storage::disk('public');
            $lampiranUrl = $publicDisk->url($anchor->lampiran_path);
        }

        $student->loadMissing('siswaProfile');

        return [
            'user_id' => $student->id,
            'nama' => $student->name,
            'sekolah' => $student->siswaProfile?->sekolah ?? '-',
            'divisi' => $student->siswaProfile?->divisi ?? '-',
            'status_key' => $anchor->status->value,
            'status_label' => $anchor->status->label(),
            'status_badge_class' => $anchor->status->badgeClasses(),
            'tanggal_mulai' => $start->toDateString(),
            'tanggal_selesai' => $end->toDateString(),
            'waktu_perizinan' => $anchor->created_at?->copy()->timezone($this->context->timezone())->format('d/m/Y - H:i') ?? '-',
            'rentang_label' => $start->copy()->locale('id')->translatedFormat('d F Y')
                . ' - '
                . $end->copy()->locale('id')->translatedFormat('d F Y'),
            'jumlah_hari' => $contiguous->count(),
            'keterangan' => $anchor->keterangan ?: '-',
            'lampiran_url' => $lampiranUrl,
        ];
    }

    /**
     * Mengambil deretan hari kerja berurutan (melewati hari libur) yang memuat tanggal anchor.
     *
     * @param  Collection<int, Absensi>  $records
     * @return Collection<int, Absensi>
     */
    private function contiguousRun(Collection $records, Absensi $anchor, Perusahaan $company): Collection
    {
        $sorted = $records->sortBy(fn (Absensi $item): string => $item->tanggal->toDateString())->values();

        $anchorIndex = $sorted->search(fn (Absensi $item): bool => $item->id === $anchor->id);

        if ($anchorIndex === false) {
            return collect([$anchor]);
        }

        $run = collect([$sorted[$anchorIndex]]);

        for ($index = $anchorIndex - 1; $index >= 0; $index--) {
            $expected = $run->first()->tanggal->copy()->subDay();
            while ($this->context->isHoliday($expected, $company)) {
                $expected->subDay();
            }

            if ($sorted[$index]->tanggal->toDateString() !== $expected->toDateString()) {
                break;
            }

            $run->prepend($sorted[$index]);
        }

        for ($index = $anchorIndex + 1; $index < $sorted->count(); $index++) {
            $expected = $run->last()->tanggal->copy()->addDay();
            while ($this->context->isHoliday($expected, $company)) {
                $expected->addDay();
            }

            if ($sorted[$index]->tanggal->toDateString() !== $expected->toDateString()) {
                break;
            }

            $run->push($sorted[$index]);
        }

        return $run->values();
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
