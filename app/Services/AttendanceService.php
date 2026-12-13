<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\PlacementStatus;
use App\Models\Absensi;
use App\Models\Perusahaan;
use App\Models\PklPlacement;
use App\Models\User;
use App\Services\Attendance\AttendanceContextService;
use App\Services\Attendance\AttendanceFormatterService;
use App\Services\Attendance\CompanyAttendanceService;
use App\Services\Attendance\StudentAttendanceService;
use App\Services\Attendance\StudentLeaveService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class AttendanceService
 *
 * Facade layanan absensi siswa PKL dan monitoring perusahaan yang mendelegasikan
 * masing-masing domain ke sub-service terpisah di `App\Services\Attendance`.
 */
class AttendanceService
{
    /**
     * Daftar divisi PKL standar yang tersedia untuk filter perusahaan.
     *
     * @var list<string>
     */
    public const DEFAULT_DIVISIONS = AttendanceContextService::DEFAULT_DIVISIONS;

    public function __construct(
        private readonly AttendanceContextService $contextService,
        private readonly StudentAttendanceService $studentAttendanceService,
        private readonly StudentLeaveService $studentLeaveService,
        private readonly CompanyAttendanceService $companyAttendanceService,
        private readonly AttendanceFormatterService $formatterService
    ) {}

    /**
     * Mengambil zona waktu aplikasi yang digunakan untuk perhitungan absensi real-time.
     */
    public function timezone(): string
    {
        return $this->contextService->timezone();
    }

    /**
     * Mengembalikan waktu saat ini sesuai zona waktu aplikasi.
     */
    public function now(): Carbon
    {
        return $this->contextService->now();
    }

    /**
     * Memeriksa apakah tanggal termasuk hari libur (Sabtu, Minggu, atau tanggal merah).
     */
    public function isHoliday(CarbonInterface $date, ?Perusahaan $company = null): bool
    {
        return $this->contextService->isHoliday($date, $company);
    }

    /**
     * Menentukan jadwal jam kerja efektif (HH:MM) untuk seorang siswa.
     *
     * @return array{jam_masuk_mulai: string, jam_masuk_selesai: string, jam_pulang: string}
     */
    public function resolveScheduleForStudent(User $student, ?Perusahaan $company = null): array
    {
        return $this->contextService->resolveScheduleForStudent($student, $company);
    }

    /**
     * Menyelaraskan catatan Alpha otomatis untuk satu siswa hingga tanggal tertentu.
     */
    public function syncStudentAlpha(User $student, ?CarbonInterface $upToDate = null): void
    {
        $this->studentAttendanceService->syncStudentAlpha($student, $upToDate);
    }

    /**
     * Menyelaraskan catatan Alpha otomatis untuk seluruh siswa binaan perusahaan hingga tanggal tertentu.
     */
    public function syncCompanyAlpha(Perusahaan $company, ?CarbonInterface $upToDate = null): void
    {
        $this->companyAttendanceService->syncCompanyAlpha($company, $upToDate);
    }

    /**
     * Mengambil perusahaan default sistem (atau membuatnya otomatis jika belum ada).
     */
    public function getDefaultCompany(): Perusahaan
    {
        return $this->contextService->getDefaultCompany();
    }

    /**
     * Memeriksa apakah siswa sudah memiliki penempatan mitra PKL aktif.
     */
    public function hasActivePlacement(User $student): bool
    {
        return $this->contextService->hasActivePlacement($student);
    }

    /**
     * Mengambil perusahaan tempat siswa menjalani PKL (atau null jika belum diterima).
     */
    public function findCompanyForStudent(User $student): ?Perusahaan
    {
        return $this->contextService->findCompanyForStudent($student);
    }

    /**
     * Menentukan status pelaksanaan PKL siswa (Scheduled, Active, Completed).
     */
    public function placementStatus(User $student, ?CarbonInterface $now = null): PlacementStatus
    {
        return $this->contextService->placementStatus($student, $now);
    }

    /**
     * Mengambil penempatan PKL aktif milik siswa beserta unit kerjanya.
     */
    public function findActivePlacement(User $student): ?PklPlacement
    {
        return $this->contextService->findActivePlacement($student);
    }

    /**
     * Daftar hari kerja efektif siswa (snapshot penempatan bila ada).
     *
     * @return list<string>
     */
    public function resolveWorkDaysForStudent(User $student, ?Perusahaan $company = null): array
    {
        return $this->contextService->resolveWorkDaysForStudent($student, $company);
    }

    /**
     * Menentukan periode pelaksanaan PKL siswa, atau null bila belum ditetapkan.
     *
     * @return array{start: Carbon, end: Carbon}|null
     */
    public function placementPeriod(User $student): ?array
    {
        return $this->contextService->placementPeriod($student);
    }

    /**
     * Memastikan siswa berada pada periode PKL aktif sebelum mencatat aktivitas baru.
     *
     * @throws ValidationException
     */
    public function ensurePlacementAllowsActivity(User $student, ?CarbonInterface $now = null): void
    {
        $this->contextService->ensurePlacementAllowsActivity($student, $now);
    }

    /**
     * Menentukan perusahaan tempat siswa menjalani PKL.
     */
    public function resolveCompanyForStudent(User $student): Perusahaan
    {
        return $this->contextService->resolveCompanyForStudent($student);
    }

    /**
     * Menentukan perusahaan yang dikelola oleh akun ber-role perusahaan.
     */
    public function resolveCompanyForManager(User $manager): Perusahaan
    {
        return $this->contextService->resolveCompanyForManager($manager);
    }

    /**
     * Mengambil catatan absensi siswa pada tanggal tertentu (default: hari ini).
     */
    public function getStudentAttendanceForDate(User $student, ?CarbonInterface $date = null): ?Absensi
    {
        return $this->studentAttendanceService->getStudentAttendanceForDate($student, $date);
    }

    /**
     * Memproses klik tombol "Absen" oleh siswa secara real-time (Absen Masuk atau Absen Pulang).
     *
     * @return array{type: string, absensi: Absensi, message: string}
     *
     * @throws ValidationException
     */
    public function recordStudentAttendance(User $student, ?CarbonInterface $currentTime = null): array
    {
        return $this->studentAttendanceService->recordStudentAttendance($student, $currentTime);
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
        return $this->studentLeaveService->recordStudentLeave(
            $student,
            $status,
            $keterangan,
            $startDate,
            $endDate,
            $lampiranPath
        );
    }

    /**
     * Menentukan status tombol "Absen" siswa secara real-time.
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
        return $this->studentAttendanceService->getStudentButtonState(
            $student,
            $todayAttendance,
            $company,
            $currentTime
        );
    }

    /**
     * Menentukan status tombol "Buat Izin" siswa secara real-time.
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
        return $this->studentLeaveService->getStudentLeaveButtonState($student, $currentTime);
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
        return $this->studentAttendanceService->getStudentSummary($student);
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
        return $this->studentAttendanceService->getStudentMonthlyRecap($student, $month);
    }

    /**
     * Mengambil daftar riwayat absensi siswa secara terpaginasi.
     *
     * @return LengthAwarePaginator<int, Absensi>
     */
    public function getStudentAttendanceHistory(User $student, int $perPage = 10): LengthAwarePaginator
    {
        return $this->studentAttendanceService->getStudentAttendanceHistory($student, $perPage);
    }

    /**
     * Menghitung statistik real-time untuk 5 card ringkasan di halaman Absensi Perusahaan.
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
        return $this->companyAttendanceService->getCompanyDailyStats($company, $date, $divisi);
    }

    /**
     * Mengambil query daftar siswa beserta data absensi pada tanggal yang dipilih.
     *
     * @param  array{search?: string|null, divisi?: string|null, status?: string|null}  $filters
     * @return Builder<User>
     */
    public function getCompanyAttendanceQuery(
        Perusahaan $company,
        CarbonInterface $date,
        array $filters = []
    ): Builder {
        return $this->companyAttendanceService->getCompanyAttendanceQuery($company, $date, $filters);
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
        return $this->companyAttendanceService->getCompanyAttendancePaginated($company, $date, $filters, $perPage);
    }

    /**
     * Mengambil detail satu pengajuan ketidakhadiran siswa (izin/sakit/dispensasi)
     * untuk ditampilkan pada pop-up di halaman absensi perusahaan.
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
        return $this->companyAttendanceService->getLeaveRequestDetail($company, $student, $date);
    }

    /**
     * Mengambil daftar pilihan divisi yang unik dari profil siswa perusahaan.
     *
     * @return Collection<int, string>
     */
    public function getAvailableDivisions(Perusahaan $company): Collection
    {
        return $this->companyAttendanceService->getAvailableDivisions($company);
    }

    /**
     * Memformat metadata paginasi Laravel ke struktur array konsisten untuk view dan JSON.
     *
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{current_page: int, last_page: int, per_page: int, total: int, from: int, to: int}
     */
    public function formatPagination(LengthAwarePaginator $paginator): array
    {
        return $this->formatterService->formatPagination($paginator);
    }

    /**
     * Menghasilkan response unduhan CSV UTF-8 BOM yang kompatibel dengan Excel.
     *
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int>>  $rows
     */
    public function streamCsvDownload(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return $this->formatterService->streamCsvDownload($filename, $headers, $rows);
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
    public function formatCompanyRow(User $student, CarbonInterface $date, ?bool $isHoliday = null): array
    {
        return $this->formatterService->formatCompanyRow($student, $date, $isHoliday);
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
        return $this->formatterService->formatStudentRow($absensi, $studentName);
    }
}
