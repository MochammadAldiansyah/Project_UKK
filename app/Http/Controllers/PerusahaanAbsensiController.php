<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class PerusahaanAbsensiController
 *
 * Mengelola halaman monitoring absensi siswa PKL pada role perusahaan,
 * termasuk statistik real-time, pencarian nama, filter divisi & status,
 * navigasi tanggal, paginasi, serta ekspor rekap CSV.
 */
class PerusahaanAbsensiController extends Controller
{
    /**
     * Injeksi layanan absensi melalui constructor property promotion.
     */
    public function __construct(
        private readonly AttendanceService $attendanceService
    ) {
    }

    /**
     * Menampilkan halaman monitoring absensi siswa PKL (atau mengembalikan JSON untuk real-time polling & filter).
     */
    public function index(Request $request): View|JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $selectedDate = $this->parseDate($request->query('tanggal'));
        $filters = $this->extractFilters($request);

        $this->attendanceService->syncCompanyAlpha($company, $selectedDate);

        $isHoliday = $this->attendanceService->isHoliday($selectedDate, $company);
        $stats = $this->attendanceService->getCompanyDailyStats($company, $selectedDate);
        $divisions = $this->attendanceService->getAvailableDivisions($company);
        $paginator = $this->attendanceService->getCompanyAttendancePaginated($company, $selectedDate, $filters, 10);

        $rows = collect($paginator->items())
            ->map(fn ($student): array => $this->attendanceService->formatCompanyRow($student, $selectedDate, $isHoliday))
            ->values()
            ->all();

        $now = $this->attendanceService->now();

        $payload = [
            'company' => $company,
            'stats' => $stats,
            'divisions' => $divisions,
            'rows' => $rows,
            'paginator' => $paginator,
            'pagination' => $this->attendanceService->formatPagination($paginator),
            'filters' => [
                'search' => $filters['search'],
                'divisi' => $filters['divisi'],
                'status' => $filters['status'],
                'tanggal' => $selectedDate->toDateString(),
            ],
            'date_info' => [
                'value' => $selectedDate->toDateString(),
                'display' => $selectedDate->format('d/m/Y'),
                'label' => $selectedDate->copy()->locale('id')->translatedFormat('l, d F Y'),
                'prev' => $selectedDate->copy()->subDay()->toDateString(),
                'next' => $selectedDate->copy()->addDay()->toDateString(),
                'is_today' => $selectedDate->isSameDay($now),
            ],
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'stats' => $payload['stats'],
                'rows' => $payload['rows'],
                'pagination' => $payload['pagination'],
                'filters' => $payload['filters'],
                'date_info' => $payload['date_info'],
            ]);
        }

        return view('dashboard.perusahaan.absensi', $payload);
    }

    /**
     * Menampilkan detail izin/sakit/dispensasi satu siswa untuk pop-up di halaman absensi perusahaan.
     */
    public function leaveDetail(Request $request, User $student): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $rawDate = $request->query('tanggal');
        $date = is_string($rawDate) && trim($rawDate) !== '' ? $rawDate : null;

        // Pastikan siswa memang berada di bawah naungan perusahaan pengguna.
        $referenceDate = $date !== null ? $this->parseDate($date) : $this->attendanceService->now();

        $isManaged = $this->attendanceService
            ->getCompanyAttendanceQuery($company, $referenceDate)
            ->whereKey($student->id)
            ->exists();

        if (! $isManaged) {
            return response()->json(['message' => 'Siswa tidak ditemukan pada perusahaan Anda.'], 404);
        }

        $detail = $this->attendanceService->getLeaveRequestDetail($company, $student, $date);

        if ($detail === null) {
            return response()->json(['message' => 'Siswa ini belum memiliki izin aktif.'], 404);
        }

        return response()->json($detail);
    }

    /**
     * Mengekspor rekap absensi perusahaan pada tanggal dan filter aktif ke format CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $selectedDate = $this->parseDate($request->query('tanggal'));
        $filters = $this->extractFilters($request);

        $this->attendanceService->syncCompanyAlpha($company, $selectedDate);

        $isHoliday = $this->attendanceService->isHoliday($selectedDate, $company);
        $students = $this->attendanceService
            ->getCompanyAttendanceQuery($company, $selectedDate, $filters)
            ->get();

        $filename = 'rekap-absensi-' . $selectedDate->format('Y-m-d') . '.csv';

        $csvRows = $students->values()->map(function ($student, int $index) use ($selectedDate, $isHoliday): array {
            $row = $this->attendanceService->formatCompanyRow($student, $selectedDate, $isHoliday);
            $statusText = $row['status_label'];

            if ($row['is_terlambat']) {
                $statusText .= ' (Terlambat)';
            }

            return [
                $index + 1,
                $row['name'],
                $row['divisi'],
                $row['tanggal_formatted'],
                $statusText,
                $row['jam_masuk'] ?? '-',
                $row['jam_pulang'] ?? '-',
                $row['keterangan'],
            ];
        });

        return $this->attendanceService->streamCsvDownload(
            $filename,
            ['No', 'Nama Siswa', 'Divisi', 'Tanggal', 'Status', 'Jam Masuk', 'Jam Pulang', 'Keterangan'],
            $csvRows
        );
    }

    /**
     * Mem-parsing parameter tanggal dengan fallback ke tanggal hari ini secara aman.
     */
    private function parseDate(mixed $rawDate): Carbon
    {
        $timezone = $this->attendanceService->timezone();

        if (! is_string($rawDate) || trim($rawDate) === '') {
            return $this->attendanceService->now()->startOfDay();
        }

        try {
            return Carbon::createFromFormat('Y-m-d', trim($rawDate), $timezone)->startOfDay();
        } catch (\Throwable) {
            return $this->attendanceService->now()->startOfDay();
        }
    }

    /**
     * Mengambil parameter pencarian dan filter dari query string.
     *
     * @return array{search: string, divisi: string, status: string}
     */
    private function extractFilters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'divisi' => trim((string) $request->query('divisi', 'semua')),
            'status' => trim((string) $request->query('status', 'semua')),
        ];
    }
}
