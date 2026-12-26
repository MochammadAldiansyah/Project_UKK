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

class AttendanceService
{
    /**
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

    public function timezone(): string
    {
        return $this->contextService->timezone();
    }

    public function now(): Carbon
    {
        return $this->contextService->now();
    }

    public function isHoliday(CarbonInterface $date, ?Perusahaan $company = null): bool
    {
        return $this->contextService->isHoliday($date, $company);
    }

    /**
     * @return array{jam_masuk_mulai: string, jam_masuk_selesai: string, jam_pulang: string}
     */
    public function resolveScheduleForStudent(User $student, ?Perusahaan $company = null): array
    {
        return $this->contextService->resolveScheduleForStudent($student, $company);
    }

    public function syncStudentAlpha(User $student, ?CarbonInterface $upToDate = null): void
    {
        $this->studentAttendanceService->syncStudentAlpha($student, $upToDate);
    }

    public function syncCompanyAlpha(Perusahaan $company, ?CarbonInterface $upToDate = null): void
    {
        $this->companyAttendanceService->syncCompanyAlpha($company, $upToDate);
    }

    public function getDefaultCompany(): Perusahaan
    {
        return $this->contextService->getDefaultCompany();
    }

    public function hasActivePlacement(User $student): bool
    {
        return $this->contextService->hasActivePlacement($student);
    }

    public function findCompanyForStudent(User $student): ?Perusahaan
    {
        return $this->contextService->findCompanyForStudent($student);
    }

    public function placementStatus(User $student, ?CarbonInterface $now = null): PlacementStatus
    {
        return $this->contextService->placementStatus($student, $now);
    }

    public function findActivePlacement(User $student): ?PklPlacement
    {
        return $this->contextService->findActivePlacement($student);
    }

    /**
     * @return list<string>
     */
    public function resolveWorkDaysForStudent(User $student, ?Perusahaan $company = null): array
    {
        return $this->contextService->resolveWorkDaysForStudent($student, $company);
    }

    /**
     * @return array{start: Carbon, end: Carbon}|null
     */
    public function placementPeriod(User $student): ?array
    {
        return $this->contextService->placementPeriod($student);
    }

    /**
     * @throws ValidationException
     */
    public function ensurePlacementAllowsActivity(User $student, ?CarbonInterface $now = null): void
    {
        $this->contextService->ensurePlacementAllowsActivity($student, $now);
    }

    public function resolveCompanyForStudent(User $student): Perusahaan
    {
        return $this->contextService->resolveCompanyForStudent($student);
    }

    public function resolveCompanyForManager(User $manager): Perusahaan
    {
        return $this->contextService->resolveCompanyForManager($manager);
    }

    public function getStudentAttendanceForDate(User $student, ?CarbonInterface $date = null): ?Absensi
    {
        return $this->studentAttendanceService->getStudentAttendanceForDate($student, $date);
    }

    /**
     * @return array{type: string, absensi: Absensi, message: string}
     * @throws ValidationException
     */
    public function recordStudentAttendance(User $student, ?CarbonInterface $currentTime = null): array
    {
        return $this->studentAttendanceService->recordStudentAttendance($student, $currentTime);
    }

    /**
     * @return Collection<int, Absensi>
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
     * @return array{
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
     * @return array{
     */
    public function getStudentLeaveButtonState(
        User $student,
        ?CarbonInterface $currentTime = null
    ): array {
        return $this->studentLeaveService->getStudentLeaveButtonState($student, $currentTime);
    }

    /**
     * @return array{
     */
    public function getStudentSummary(User $student): array
    {
        return $this->studentAttendanceService->getStudentSummary($student);
    }

    /**
     * @return array{
     */
    public function getStudentMonthlyRecap(User $student, ?CarbonInterface $month = null): array
    {
        return $this->studentAttendanceService->getStudentMonthlyRecap($student, $month);
    }

    /**
     * @return LengthAwarePaginator<int, Absensi>
     */
    public function getStudentAttendanceHistory(User $student, int $perPage = 10): LengthAwarePaginator
    {
        return $this->studentAttendanceService->getStudentAttendanceHistory($student, $perPage);
    }

    /**
     * @return array{
     */
    public function getCompanyDailyStats(
        Perusahaan $company,
        CarbonInterface $date,
        ?string $divisi = null
    ): array {
        return $this->companyAttendanceService->getCompanyDailyStats($company, $date, $divisi);
    }

    /**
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
     * @return array{
     */
    public function getLeaveRequestDetail(Perusahaan $company, User $student, ?string $date = null): ?array
    {
        return $this->companyAttendanceService->getLeaveRequestDetail($company, $student, $date);
    }

    /**
     * @return Collection<int, string>
     */
    public function getAvailableDivisions(Perusahaan $company): Collection
    {
        return $this->companyAttendanceService->getAvailableDivisions($company);
    }

    /**
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{current_page: int, last_page: int, per_page: int, total: int, from: int, to: int}
     */
    public function formatPagination(LengthAwarePaginator $paginator): array
    {
        return $this->formatterService->formatPagination($paginator);
    }

    /**
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int>>  $rows
     */
    public function streamCsvDownload(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return $this->formatterService->streamCsvDownload($filename, $headers, $rows);
    }

    /**
     * @return array{
     */
    public function formatCompanyRow(User $student, CarbonInterface $date, ?bool $isHoliday = null): array
    {
        return $this->formatterService->formatCompanyRow($student, $date, $isHoliday);
    }

    /**
     * @return array{
     */
    public function formatStudentRow(Absensi $absensi, string $studentName): array
    {
        return $this->formatterService->formatStudentRow($absensi, $studentName);
    }
}
