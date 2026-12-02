<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Http\Requests\Attendance\StoreLeaveRequest;
use App\Models\User;
use App\Services\AttendanceService;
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
        private readonly AttendanceService $attendanceService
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
        $company = $this->attendanceService->resolveCompanyForStudent($student);
        $todayAttendance = $this->attendanceService->getStudentAttendanceForDate($student, $now);
        $buttonState = $this->attendanceService->getStudentButtonState($student, $todayAttendance, $company, $now);
        $monthlyRecap = $this->attendanceService->getStudentMonthlyRecap($student, $now);

        return view('dashboard.siswa.index', [
            'student' => $student,
            'company' => $company,
            'todayAttendance' => $todayAttendance,
            'buttonState' => $buttonState,
            'monthlyRecap' => $monthlyRecap,
            'todayLabel' => $now->copy()->locale('id')->translatedFormat('l, d F Y'),
        ]);
    }

    /**
     * Menampilkan halaman absensi siswa (atau data JSON untuk pembaruan real-time).
     */
    public function absensi(Request $request): View|JsonResponse
    {
        /** @var User $student */
        $student = $request->user();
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

        try {
            $result = $this->attendanceService->recordStudentAttendance($student);
        } catch (ValidationException $exception) {
            $errorMessage = $exception->validator->errors()->first() ?: 'Gagal mencatat absensi.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $errorMessage,
                    'errors' => $exception->errors(),
                ], 422);
            }

            return back()->withErrors($exception->errors());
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

            $errorMessage = $exception->validator->errors()->first() ?: 'Gagal menyimpan pengajuan.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $errorMessage,
                    'errors' => $exception->errors(),
                ], 422);
            }

            return back()->withErrors($exception->errors())->withInput();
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
    public function exportAbsensi(Request $request): StreamedResponse
    {
        /** @var User $student */
        $student = $request->user();
        $records = $student->absensis()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $filename = 'absensi-' . Str::slug($student->name) . '-' . $this->attendanceService->now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($records, $student): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // Tambahkan UTF-8 BOM agar Excel membaca karakter Indonesia dengan benar
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['No', 'Nama', 'Tanggal', 'Status', 'Jam Masuk', 'Jam Pulang', 'Keterangan']);

            foreach ($records as $index => $absensi) {
                $statusLabel = $absensi->status->label();

                if ($absensi->status === AttendanceStatus::Hadir && $absensi->is_terlambat) {
                    $statusLabel .= ' (Terlambat)';
                }

                fputcsv($handle, [
                    $index + 1,
                    $student->name,
                    $absensi->formattedTanggal(),
                    $statusLabel,
                    $absensi->formattedJamMasuk() ?? '-',
                    $absensi->formattedJamPulang() ?? '-',
                    $absensi->keterangan ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Menampilkan halaman jurnal harian siswa.
     */
    public function jurnal(): View
    {
        return view('dashboard.siswa.jurnal');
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
            'pagination' => [
                'current_page' => $attendances->currentPage(),
                'last_page' => $attendances->lastPage(),
                'per_page' => $attendances->perPage(),
                'total' => $attendances->total(),
                'from' => $attendances->firstItem() ?? 0,
                'to' => $attendances->lastItem() ?? 0,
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
    }
}
