<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Jurnal\StoreJurnalRequest;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\Jurnal\JurnalService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class SiswaJurnalController
 *
 * Mengelola halaman jurnal harian siswa: daftar laporan terpaginasi, ringkasan card,
 * penyimpanan laporan baru beserta lampiran bukti, serta ekspor CSV.
 */
class SiswaJurnalController extends Controller
{
    public function __construct(
        private readonly JurnalService $jurnalService,
        private readonly AttendanceService $attendanceService
    ) {}

    /**
     * Menampilkan halaman jurnal harian siswa (atau data JSON untuk pembaruan real-time).
     */
    public function index(Request $request): View|JsonResponse|RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();

        if (! $this->attendanceService->hasActivePlacement($student)) {
            // Halaman tetap dibuka dengan kartu "belum punya mitra" — redirect ke
            // Cari Lowongan hanya untuk aksi (simpan/export/show), bukan untuk GET halaman.
            if ($request->expectsJson()) {
                return $this->noPlacementResponse($request);
            }

            return view('dashboard.siswa.jurnal', ['belumPunyaMitra' => true]);
        }

        $weekInfo = $this->parseWeek($request->query('tanggal'));
        $payload = $this->buildPayload($student, $weekInfo);

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return view('dashboard.siswa.jurnal', $payload);
    }

    /**
     * Menyimpan laporan jurnal harian siswa beserta lampiran bukti pendukung opsional.
     */
    public function store(StoreJurnalRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();

        if (! $this->attendanceService->hasActivePlacement($student)) {
            return $this->noPlacementResponse($request);
        }

        $validated = $request->validated();

        try {
            $this->attendanceService->ensurePlacementAllowsActivity(
                $student,
                isset($validated['tanggal'])
                    ? Carbon::parse($validated['tanggal'], $this->jurnalService->timezone())
                    : null
            );
        } catch (ValidationException $exception) {
            return $this->validationErrorResponse($request, $exception, 'Gagal menyimpan laporan jurnal.');
        }

        $company = $this->attendanceService->resolveCompanyForStudent($student);

        $buktiPath = null;
        if ($request->hasFile('bukti')) {
            $buktiPath = $request->file('bukti')?->store('jurnal-bukti', 'public');
        }

        try {
            $journal = $this->jurnalService->recordStudentJournal(
                $student,
                $company,
                $validated['kegiatan'],
                $validated['deskripsi'],
                isset($validated['tanggal'])
                    ? Carbon::parse($validated['tanggal'], $this->jurnalService->timezone())
                    : null,
                $buktiPath
            );
        } catch (\Throwable $exception) {
            report($exception);

            // Hapus file yang baru terunggah jika penyimpanan gagal agar tidak menjadi orphan
            if ($buktiPath !== null) {
                Storage::disk('public')->delete($buktiPath);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Gagal menyimpan laporan jurnal. Silakan coba kembali.',
                    'errors' => ['jurnal' => ['Gagal menyimpan laporan jurnal.']],
                ], 422);
            }

            return back()->withErrors(['jurnal' => 'Gagal menyimpan laporan jurnal.'])->withInput();
        }

        $message = 'Laporan jurnal berhasil disimpan.';

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                $this->buildPayload($student, $this->parseWeek(null)),
                [
                    'message' => $message,
                    'saved_id' => $journal->id,
                ]
            ));
        }

        return back()->with('status', $message);
    }

    /**
     * Menampilkan detail satu laporan jurnal milik siswa (JSON untuk modal detail).
     */
    public function show(Request $request, int $jurnal): JsonResponse|RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();

        if (! $this->attendanceService->hasActivePlacement($student)) {
            return $this->noPlacementResponse($request);
        }
        $journal = $this->jurnalService->findStudentJournal($student, $jurnal);

        if ($journal === null) {
            return response()->json(['message' => 'Laporan jurnal tidak ditemukan.'], 404);
        }

        return response()->json($this->jurnalService->formatJournalRow($journal));
    }

    /**
     * Mengekspor seluruh riwayat jurnal siswa ke format CSV yang kompatibel dengan Excel.
     */
    public function export(Request $request): StreamedResponse|JsonResponse|RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();

        if (! $this->attendanceService->hasActivePlacement($student)) {
            return $this->noPlacementResponse($request);
        }
        $records = $this->jurnalService->studentJournalQuery($student)->get();

        $filename = 'jurnal-' . Str::slug($student->name) . '-' . $this->jurnalService->now()->format('Ymd') . '.csv';

        $csvRows = $records->values()->map(fn ($journal, int $index): array => [
            $index + 1,
            $journal->formattedTanggal(),
            $journal->formattedWaktu(),
            $journal->kegiatan,
            $journal->deskripsi,
            $journal->buktiUrl() ?? '-',
        ]);

        return $this->jurnalService->streamCsvDownload(
            $filename,
            ['No', 'Tanggal', 'Waktu Pengisian', 'Kegiatan', 'Deskripsi', 'Bukti'],
            $csvRows
        );
    }

    /**
     * Mengembalikan response standar ketika siswa belum memiliki mitra PKL aktif.
     */
    private function noPlacementResponse(Request $request): JsonResponse|RedirectResponse
    {
        $message = 'Halaman Jurnal baru dapat diakses setelah Anda diterima di mitra PKL.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'has_active_placement' => false,
                'rows' => [],
            ], 403);
        }

        return redirect()->route('dashboard.siswa.lowongan')->with('error', $message);
    }

    /**
     * Mengembalikan response error validasi yang konsisten untuk request JSON maupun web.
     */
    private function validationErrorResponse(
        Request $request,
        ValidationException $exception,
        string $fallbackMessage
    ): JsonResponse|RedirectResponse {
        $errorMessage = $exception->validator->errors()->first() ?: $fallbackMessage;

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $errorMessage,
                'errors' => $exception->errors(),
            ], 422);
        }

        return back()->withErrors($exception->errors())->withInput();
    }

    /**
     * Mem-parsing parameter tanggal acuan dan menghitung rentang minggu (Senin s/d Minggu).
     *
     * @return array{
     *     value: string,
     *     start: string,
     *     end: string,
     *     number: int,
     *     month_label: string,
     *     label: string,
     *     prev: string,
     *     next: string,
     * }
     */
    private function parseWeek(mixed $rawDate): array
    {
        $timezone = $this->jurnalService->timezone();
        $reference = null;

        if (is_string($rawDate) && trim($rawDate) !== '') {
            try {
                $reference = Carbon::createFromFormat('Y-m-d', trim($rawDate), $timezone)->startOfDay();
            } catch (\Throwable) {
                $reference = null;
            }
        }

        $reference ??= $this->jurnalService->now()->startOfDay();
        $start = $reference->copy()->startOfWeek(Carbon::MONDAY);
        $end = $start->copy()->endOfWeek(Carbon::SUNDAY);

        return [
            'value' => $reference->toDateString(),
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'number' => (int) ceil($reference->day / 7),
            'month_label' => $reference->copy()->locale('id')->translatedFormat('F Y'),
            'label' => $start->copy()->locale('id')->translatedFormat('d M') . ' - ' . $end->copy()->locale('id')->translatedFormat('d M Y'),
            'prev' => $reference->copy()->subWeek()->toDateString(),
            'next' => $reference->copy()->addWeek()->toDateString(),
        ];
    }

    /**
     * Menyusun payload terpadu untuk view dan JSON endpoint halaman jurnal siswa.
     *
     * @param  array{value: string, start: string, end: string, number: int, month_label: string, label: string, prev: string, next: string}  $weekInfo
     * @return array{
     *     summary: array{day_number: int, total_filled: int, total_missed: int, month_label: string},
     *     journals: \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, \App\Models\Jurnal>,
     *     rows: list<array<string, mixed>>,
     *     pagination: array{current_page: int, last_page: int, per_page: int, total: int, from: int, to: int},
     *     week_info: array{value: string, start: string, end: string, number: int, month_label: string, label: string, prev: string, next: string},
     *     today_label: string,
     *     today_value: string,
     * }
     */
    private function buildPayload(User $student, array $weekInfo): array
    {
        $now = $this->jurnalService->now();
        $summary = $this->jurnalService->getStudentJournalSummary($student);
        $journals = $this->jurnalService->studentJournalPaginated($student, 10);

        $rows = collect($journals->items())
            ->map(fn ($journal): array => $this->jurnalService->formatJournalRow($journal))
            ->values()
            ->all();

        return [
            'summary' => $summary,
            'journals' => $journals,
            'rows' => $rows,
            'pagination' => $this->jurnalService->formatPagination($journals),
            'week_info' => $weekInfo,
            'today_label' => $now->copy()->locale('id')->translatedFormat('l, d F Y'),
            'today_value' => $now->toDateString(),
        ];
    }
}
