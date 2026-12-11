<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\PlacementStatus;
use App\Http\Requests\Attendance\StoreLeaveRequest;
use App\Models\Perusahaan;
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
 * Class SiswaDashboardController
 *
 * Mengelola tampilan dashboard siswa, halaman absensi harian real-time,
 * pengajuan izin/sakit, ekspor rekap absensi siswa, serta halaman jurnal.
 */
class SiswaDashboardController extends Controller
{
    /**
     * Injeksi layanan absensi melalui constructor property promotion.
     */
    public function __construct(
        private readonly AttendanceService $attendanceService,
        private readonly JurnalService $jurnalService
    ) {
    }

    /**
     * Menampilkan halaman utama dashboard siswa beserta ringkasan aktivitas
     * dan rekapitulasi absensi bulanan secara real-time.
     */
    public function index(Request $request): View
    {
        /** @var User $student */
        $student = $request->user();
        $now = $this->attendanceService->now();
        $hasActivePlacement = $this->attendanceService->hasActivePlacement($student);

        if (! $hasActivePlacement) {
            return view('dashboard.siswa.index', [
                'student' => $student,
                'hasActivePlacement' => false,
                'company' => new Perusahaan([
                    'nama' => 'Belum Memiliki Mitra PKL',
                    'alamat' => '-',
                    'jam_masuk_mulai' => '00:00:00',
                    'jam_masuk_selesai' => '00:00:00',
                    'jam_pulang' => '00:00:00',
                ]),
                'todayAttendance' => null,
                'buttonState' => [
                    'action' => 'no_placement',
                    'disabled' => true,
                    'hint' => 'Anda belum memiliki mitra PKL aktif.',
                ],
                'monthlyRecap' => [
                    'month_label' => mb_strtoupper($now->copy()->locale('id')->translatedFormat('F Y')),
                    'total' => 0,
                    'hadir' => 0,
                    'izin_sakit' => 0,
                    'alpha' => 0,
                    'hadir_percent' => 0.0,
                    'izin_sakit_percent' => 0.0,
                    'alpha_percent' => 0.0,
                ],
                'journalSummary' => [
                    'day_number' => 0,
                    'total_filled' => 0,
                    'total_missed' => 0,
                    'month_label' => $now->copy()->locale('id')->translatedFormat('F Y'),
                ],
                'hasTodayJournal' => false,
                'todayLabel' => $now->copy()->locale('id')->translatedFormat('l, d F Y'),
                'placementLabel' => '• Belum Memiliki Mitra PKL',
                'placementMode' => '-',
            ]);
        }

        $company = $this->attendanceService->resolveCompanyForStudent($student);
        $this->attendanceService->syncStudentAlpha($student, $now);
        $todayAttendance = $this->attendanceService->getStudentAttendanceForDate($student, $now);
        $buttonState = $this->attendanceService->getStudentButtonState($student, $todayAttendance, $company, $now);
        $monthlyRecap = $this->attendanceService->getStudentMonthlyRecap($student, $now);
        $journalSummary = $this->jurnalService->getStudentJournalSummary($student);
        $hasTodayJournal = $this->jurnalService->studentJournalQuery($student)
            ->whereDate('tanggal', $now->toDateString())
            ->exists();

        return view('dashboard.siswa.index', [
            'student' => $student,
            'hasActivePlacement' => true,
            'company' => $company,
            'todayAttendance' => $todayAttendance,
            'buttonState' => $buttonState,
            'monthlyRecap' => $monthlyRecap,
            'journalSummary' => $journalSummary,
            'hasTodayJournal' => $hasTodayJournal,
            'todayLabel' => $now->copy()->locale('id')->translatedFormat('l, d F Y'),
            'placementLabel' => '• ' . match ($this->attendanceService->placementStatus($student, $now)) {
                PlacementStatus::Scheduled => 'Menunggu Periode PKL Dimulai',
                PlacementStatus::Completed => 'Telah Menyelesaikan PKL',
                PlacementStatus::Terminated => 'PKL Dihentikan',
                default => 'Sedang Aktif Menjalani PKL',
            },
            'placementMode' => $student->siswaProfile?->lowongan?->mode_kerja ?? '-',
        ]);
    }

    /**
     * Menampilkan halaman absensi siswa (atau data JSON untuk pembaruan real-time).
     */
    public function absensi(Request $request): View|JsonResponse|RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();

        if (! $this->attendanceService->hasActivePlacement($student)) {
            // Halaman tetap dibuka dengan kartu "belum punya mitra" — redirect ke
            // Cari Lowongan hanya untuk aksi (absen/izin/export), bukan untuk GET halaman.
            if ($request->expectsJson()) {
                return $this->noPlacementResponse($request);
            }

            return view('dashboard.siswa.absensi', ['belumPunyaMitra' => true]);
        }

        $payload = $this->buildStudentAbsensiPayload($student);

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return view('dashboard.siswa.absensi', $payload);
    }

    /**
     * Memproses klik tombol "Absen" oleh siswa (Absen Masuk atau Absen Pulang) secara real-time.
     */
    public function storeAbsensi(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();

        if (! $this->attendanceService->hasActivePlacement($student)) {
            return $this->noPlacementResponse($request);
        }

        try {
            $result = $this->attendanceService->recordStudentAttendance($student);
        } catch (ValidationException $exception) {
            return $this->validationErrorResponse($request, $exception, 'Gagal mencatat absensi.');
        }

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                $this->buildStudentAbsensiPayload($student),
                [
                    'message' => $result['message'],
                    'action_type' => $result['type'],
                ]
            ));
        }

        return back()->with('status', $result['message']);
    }

    /**
     * Menyimpan pengajuan izin, sakit, atau dispensasi sekolah dari siswa
     * beserta rentang tanggal dan lampiran bukti pendukung (opsional).
     */
    public function storeIzin(StoreLeaveRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();

        if (! $this->attendanceService->hasActivePlacement($student)) {
            return $this->noPlacementResponse($request);
        }
        $validated = $request->validated();
        $timezone = $this->attendanceService->timezone();

        $status = AttendanceStatus::from($validated['status']);
        $rawStart = $validated['tanggal_mulai'] ?? $validated['tanggal'] ?? null;
        $startDate = ! empty($rawStart)
            ? Carbon::parse($rawStart, $timezone)
            : $this->attendanceService->now();

        $endDate = ! empty($validated['tanggal_selesai'])
            ? Carbon::parse($validated['tanggal_selesai'], $timezone)
            : $startDate->copy();

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')?->store('absensi-lampiran', 'public');
        }

        try {
            $createdRecords = $this->attendanceService->recordStudentLeave(
                $student,
                $status,
                $validated['keterangan'],
                $startDate,
                $endDate,
                $lampiranPath
            );
        } catch (ValidationException $exception) {
            // Hapus file lampiran yang baru terunggah jika penyimpanan dibatalkan oleh validasi bisnis
            if ($lampiranPath !== null) {
                Storage::disk('public')->delete($lampiranPath);
            }

            return $this->validationErrorResponse($request, $exception, 'Gagal menyimpan pengajuan.', true);
        }

        $daysCount = $createdRecords->count();
        $successMessage = $daysCount > 1
            ? "Pengajuan {$status->label()} selama {$daysCount} hari berhasil disimpan."
            : "Pengajuan {$status->label()} berhasil disimpan.";

        if ($request->expectsJson()) {
            return response()->json(array_merge(
                $this->buildStudentAbsensiPayload($student),
                ['message' => $successMessage]
            ));
        }

        return back()->with('status', $successMessage);
    }

    /**
     * Mengekspor seluruh riwayat absensi siswa ke format CSV yang kompatibel dengan Excel.
     */
    public function exportAbsensi(Request $request): StreamedResponse|JsonResponse|RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();

        if (! $this->attendanceService->hasActivePlacement($student)) {
            return $this->noPlacementResponse($request);
        }
        $this->attendanceService->syncStudentAlpha($student);
        $records = $student->absensis()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $filename = 'absensi-' . Str::slug($student->name) . '-' . $this->attendanceService->now()->format('Ymd') . '.csv';

        $csvRows = $records->values()->map(function ($absensi, int $index) use ($student): array {
            $statusLabel = $absensi->status->label();

            if ($absensi->status === AttendanceStatus::Hadir && $absensi->is_terlambat) {
                $statusLabel .= ' (Terlambat)';
            }

            return [
                $index + 1,
                $student->name,
                $absensi->formattedTanggal(),
                $statusLabel,
                $absensi->formattedJamMasuk() ?? '-',
                $absensi->formattedJamPulang() ?? '-',
                $absensi->keterangan ?? '-',
            ];
        });

        return $this->attendanceService->streamCsvDownload(
            $filename,
            ['No', 'Nama', 'Tanggal', 'Status', 'Jam Masuk', 'Jam Pulang', 'Keterangan'],
            $csvRows
        );
    }

    /**
     * Mengembalikan response standar ketika siswa belum memiliki mitra PKL aktif.
     */
    private function noPlacementResponse(Request $request): JsonResponse|RedirectResponse
    {
        $message = 'Halaman Absensi baru dapat diakses setelah Anda diterima di mitra PKL.';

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
     * Menghasilkan response error validasi yang konsisten untuk request JSON maupun web.
     */
    private function validationErrorResponse(
        Request $request,
        ValidationException $exception,
        string $fallbackMessage,
        bool $withInput = false
    ): JsonResponse|RedirectResponse {
        $errorMessage = $exception->validator->errors()->first() ?: $fallbackMessage;

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $errorMessage,
                'errors' => $exception->errors(),
            ], 422);
        }

        $redirect = back()->withErrors($exception->errors());

        return $withInput ? $redirect->withInput() : $redirect;
    }

    /**
     * Menyusun payload terpadu untuk view dan JSON endpoint halaman absensi siswa.
     *
     * @return array<string, mixed>
     */
    private function buildStudentAbsensiPayload(User $student): array
    {
        $now = $this->attendanceService->now();
        $company = $this->attendanceService->resolveCompanyForStudent($student);
        $this->attendanceService->syncStudentAlpha($student, $now);
        $todayAttendance = $this->attendanceService->getStudentAttendanceForDate($student, $now);
        $buttonState = $this->attendanceService->getStudentButtonState($student, $todayAttendance, $company, $now);
        $leaveButtonState = $this->attendanceService->getStudentLeaveButtonState($student, $now);
        $summary = $this->attendanceService->getStudentSummary($student);
        $attendances = $this->attendanceService->getStudentAttendanceHistory($student, 10);

        $rows = collect($attendances->items())
            ->map(fn ($absensi): array => $this->attendanceService->formatStudentRow($absensi, $student->name))
            ->values()
            ->all();

        return [
            'student' => $student,
            'company' => $company,
            'summary' => $summary,
            'todayAttendance' => $todayAttendance,
            'buttonState' => $buttonState,
            'leaveButtonState' => $leaveButtonState,
            'attendances' => $attendances,
            'rows' => $rows,
            'pagination' => $this->attendanceService->formatPagination($attendances),
        ];
    }
}
