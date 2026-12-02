<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Jurnal;
use App\Services\AttendanceService;
use App\Services\Jurnal\JurnalService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class PerusahaanJurnalController
 *
 * Mengelola halaman pemantauan jurnal harian siswa PKL pada role perusahaan:
 * statistik card, daftar jurnal dengan pencarian & tanggal, detail laporan, serta ekspor rekap.
 */
class PerusahaanJurnalController extends Controller
{
    public function __construct(
        private readonly JurnalService $jurnalService,
        private readonly AttendanceService $attendanceService
    ) {}

    /**
     * Menampilkan halaman jurnal siswa PKL (atau JSON untuk real-time polling & filter).
     */
    public function index(Request $request): View|JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $selectedDate = $this->parseDate($request->query('tanggal'));
        $search = trim((string) $request->query('search', ''));
        $divisi = trim((string) $request->query('divisi', 'semua'));
        $kegiatan = trim((string) $request->query('kegiatan', 'semua'));

        // Ringkasan memakai tanggal terpilih; tabel memakai periode satu bulan penuh dari tanggal tersebut.
        $stats = $this->jurnalService->getCompanyDailyStats($company, $selectedDate);

        $startOfMonth = $selectedDate->copy()->startOfMonth();
        $endOfMonth = $selectedDate->copy()->endOfMonth();

        $paginator = $this->jurnalService->companyJournalPaginated(
            $company,
            $startOfMonth,
            $endOfMonth,
            [
                'search' => $search,
                'divisi' => $divisi,
                'kegiatan' => $kegiatan,
            ],
            10
        );

        $rows = collect($paginator->items())
            ->map(fn (Jurnal $journal): array => $this->jurnalService->formatJournalRow($journal))
            ->values()
            ->all();

        $now = $this->jurnalService->now();

        $payload = [
            'company' => $company,
            'stats' => $stats,
            'rows' => $rows,
            'paginator' => $paginator,
            'pagination' => $this->jurnalService->formatPagination($paginator),
            'kegiatan_options' => Jurnal::KEGIATAN_OPTIONS,
            'filters' => [
                'search' => $search,
                'divisi' => $divisi,
                'kegiatan' => $kegiatan,
                'tanggal' => $selectedDate->toDateString(),
            ],
            'date_info' => [
                'value' => $selectedDate->toDateString(),
                'display' => $selectedDate->format('d/m/Y'),
                'label' => $selectedDate->copy()->locale('id')->translatedFormat('l, d F Y'),
                'prev' => $selectedDate->copy()->subDay()->toDateString(),
                'next' => $selectedDate->copy()->addDay()->toDateString(),
                'is_today' => $selectedDate->isSameDay($now),
                'period_label' => $startOfMonth->copy()->locale('id')->translatedFormat('F Y'),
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

        return view('dashboard.perusahaan.jurnal', $payload);
    }

    /**
     * Menampilkan detail satu laporan jurnal siswa binaan perusahaan (JSON untuk modal detail).
     */
    public function show(Request $request, int $jurnal): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $journal = $this->jurnalService->findCompanyJournal($company, $jurnal);

        if ($journal === null) {
            return response()->json(['message' => 'Laporan jurnal tidak ditemukan.'], 404);
        }

        return response()->json($this->jurnalService->formatJournalRow($journal));
    }

    /**
     * Mengekspor rekap jurnal siswa PKL perusahaan pada periode dan filter aktif ke format CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $selectedDate = $this->parseDate($request->query('tanggal'));
        $search = trim((string) $request->query('search', ''));
        $divisi = trim((string) $request->query('divisi', 'semua'));
        $kegiatan = trim((string) $request->query('kegiatan', 'semua'));

        $records = $this->jurnalService
            ->companyJournalQuery(
                $company,
                $selectedDate->copy()->startOfMonth(),
                $selectedDate->copy()->endOfMonth(),
                ['search' => $search, 'divisi' => $divisi, 'kegiatan' => $kegiatan]
            )
            ->get();

        $filename = 'rekap-jurnal-' . $selectedDate->format('Y-m-d') . '.csv';

        $csvRows = $records->values()->map(fn (Jurnal $journal, int $index): array => [
            $index + 1,
            $journal->user?->name ?? '-',
            $journal->user?->siswaProfile?->sekolah ?? '-',
            $journal->formattedTanggal(),
            $journal->formattedWaktu(),
            $journal->kegiatan,
            $journal->deskripsi,
            $journal->buktiUrl() ?? '-',
        ]);

        return $this->jurnalService->streamCsvDownload(
            $filename,
            ['No', 'Nama Siswa', 'Sekolah', 'Tanggal', 'Waktu Pengisian', 'Kegiatan', 'Deskripsi', 'Bukti'],
            $csvRows
        );
    }

    /**
     * Mem-parsing parameter tanggal dengan fallback ke tanggal hari ini secara aman.
     */
    private function parseDate(mixed $rawDate): Carbon
    {
        $timezone = $this->jurnalService->timezone();

        if (! is_string($rawDate) || trim($rawDate) === '') {
            return $this->jurnalService->now()->startOfDay();
        }

        try {
            return Carbon::createFromFormat('Y-m-d', trim($rawDate), $timezone)->startOfDay();
        } catch (\Throwable) {
            return $this->jurnalService->now()->startOfDay();
        }
    }
}
