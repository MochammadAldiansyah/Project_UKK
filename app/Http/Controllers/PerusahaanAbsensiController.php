<?php

declare(strict_types=1);

namespace App\Http\Controllers;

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

        $stats = $this->attendanceService->getCompanyDailyStats($company, $selectedDate);
        $divisions = $this->attendanceService->getAvailableDivisions($company);
        $paginator = $this->attendanceService->getCompanyAttendancePaginated($company, $selectedDate, $filters, 10);

        $rows = collect($paginator->items())
            ->map(fn ($student): array => $this->attendanceService->formatCompanyRow($student, $selectedDate))
            ->values()
            ->all();

        $now = $this->attendanceService->now();

        $payload = [
            'company' => $company,
            'stats' => $stats,
            'divisions' => $divisions,
            'rows' => $rows,
            'paginator' => $paginator,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem() ?? 0,
                'to' => $paginator->lastItem() ?? 0,
            ],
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
            'schedule' => [
                'jam_masuk_mulai' => $company->jamMasukMulaiFormatted(),
                'jam_masuk_selesai' => $company->jamMasukSelesaiFormatted(),
                'jam_pulang' => $company->jamPulangFormatted(),
            ],
            'server_now' => [
                'iso' => $now->toIso8601String(),
                'time' => $now->format('H:i:s'),
                'date_label' => $now->copy()->locale('id')->translatedFormat('l, d F Y'),
            ],
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'stats' => $payload['stats'],
                'rows' => $payload['rows'],
                'pagination' => $payload['pagination'],
                'filters' => $payload['filters'],
                'date_info' => $payload['date_info'],
                'schedule' => $payload['schedule'],
                'server_now' => $payload['server_now'],
            ]);
        }

        return view('dashboard.perusahaan.absensi', $payload);
    }

    /**
     * Mengekspor rekap absensi perusahaan pada tanggal dan filter aktif ke format CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $selectedDate = $this->parseDate($request->query('tanggal'));
        $filters = $this->extractFilters($request);

        $students = $this->attendanceService
            ->getCompanyAttendanceQuery($company, $selectedDate, $filters)
            ->get();

        $filename = 'rekap-absensi-' . $selectedDate->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($students, $selectedDate): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Excel mengenali karakter Unicode dengan tepat
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['No', 'Nama Siswa', 'Divisi', 'Tanggal', 'Status', 'Jam Masuk', 'Jam Pulang', 'Keterangan']);

            foreach ($students as $index => $student) {
                $row = $this->attendanceService->formatCompanyRow($student, $selectedDate);
                $statusText = $row['status_label'];

                if ($row['is_terlambat']) {
                    $statusText .= ' (Terlambat)';
                }

                fputcsv($handle, [
                    $index + 1,
                    $row['name'],
                    $row['divisi'],
                    $row['tanggal_formatted'],
                    $statusText,
                    $row['jam_masuk'] ?? '-',
                    $row['jam_pulang'] ?? '-',
                    $row['keterangan'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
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
