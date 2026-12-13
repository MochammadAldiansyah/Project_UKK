<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\PlacementStatus;
use App\Http\Requests\Attendance\StoreLeaveRequest;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\Jurnal\JurnalService;
use App\Services\LowonganService;
use App\Support\StudentProfileCompleteness;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
     * Injeksi layanan absensi, jurnal, dan lowongan melalui constructor property promotion.
     */
    public function __construct(
        private readonly AttendanceService $attendanceService,
        private readonly JurnalService $jurnalService,
        private readonly LowonganService $lowonganService
    ) {
    }

    /**
     * Menampilkan halaman utama dashboard siswa.
     *
     * Dashboard melayani dua keadaan dengan layout yang sama:
     * - Belum punya mitra: kartu ajakan mencari mitra + kelengkapan profil, dan
     *   daftar "Pengajuan Saya".
     * - Sudah punya mitra: kartu mitra + aktivitas hari ini.
     * Data keadaan (penempatan, absensi, jurnal) hanya dihitung saat siswa sudah
     * memiliki mitra aktif, agar tidak ada query yang tidak perlu.
     */
    public function index(Request $request): View
    {
        /** @var User $student */
        $student = $request->user();
        $now = $this->attendanceService->now();
        $hasActivePlacement = $this->attendanceService->hasActivePlacement($student);

        // Data bersama untuk kedua keadaan.
        $payload = [
            'student' => $student,
            'hasActivePlacement' => $hasActivePlacement,
            'profileCompleteness' => StudentProfileCompleteness::percent($student),
            'pengajuans' => $this->recentApplications($student),
            'todayLabel' => $now->copy()->locale('id')->translatedFormat('l, d F Y'),
        ];

        if (! $hasActivePlacement) {
            return view('dashboard.siswa.index', $payload + $this->emptyPlacementData($now));
        }

        return view('dashboard.siswa.index', $payload + $this->activePlacementData($student, $now));
    }

    /**
     * Data dashboard ketika siswa BELUM memiliki penempatan aktif.
     *
     * @return array<string, mixed>
     */
    private function emptyPlacementData(Carbon $now): array
    {
        return [
            'company' => null,
            'todayAttendance' => null,
            'buttonState' => [
                'action' => 'no_placement',
                'disabled' => true,
                'hint' => 'Anda belum memiliki mitra PKL aktif.',
            ],
            'monthlyRecap' => $this->emptyMonthlyRecap($now),
            'journalSummary' => [
                'day_number' => 0,
                'total_filled' => 0,
                'total_missed' => 0,
                'month_label' => $now->copy()->locale('id')->translatedFormat('F Y'),
            ],
            'hasTodayJournal' => false,
            'placementLabel' => 'Belum Memiliki Mitra PKL',
            'placementActive' => false,
            'placementMode' => '-',
            'workDaysLabel' => '-',
            'jamKerjaLabel' => '-',
            'placementLocation' => '-',
        ];
    }

    /**
     * Data dashboard ketika siswa SUDAH memiliki penempatan aktif.
     *
     * @return array<string, mixed>
     */
    private function activePlacementData(User $student, Carbon $now): array
    {
        $company = $this->attendanceService->resolveCompanyForStudent($student);
        $this->attendanceService->syncStudentAlpha($student, $now);

        $todayAttendance = $this->attendanceService->getStudentAttendanceForDate($student, $now);
        $placement = $this->attendanceService->findActivePlacement($student);
        $schedule = $this->attendanceService->resolveScheduleForStudent($student, $company);
        $workDays = $this->attendanceService->resolveWorkDaysForStudent($student, $company);

        return [
            'company' => $company,
            'todayAttendance' => $todayAttendance,
            'buttonState' => $this->attendanceService->getStudentButtonState($student, $todayAttendance, $company, $now),
            'monthlyRecap' => $this->attendanceService->getStudentMonthlyRecap($student, $now),
            'journalSummary' => $this->jurnalService->getStudentJournalSummary($student),
            'hasTodayJournal' => $this->jurnalService->studentJournalQuery($student)
                ->whereDate('tanggal', $now->toDateString())
                ->exists(),
            'placementLabel' => $this->placementLabel($student, $now),
            'placementActive' => true,
            'placementMode' => $placement?->lowongan?->mode_kerja ?? $student->siswaProfile?->lowongan?->mode_kerja ?? '-',
            'workDaysLabel' => $this->formatWorkDays($workDays),
            'jamKerjaLabel' => $schedule['jam_masuk_selesai'] . ' - ' . $schedule['jam_pulang'],
            'placementLocation' => $placement?->lowongan?->lokasi ?? $company->alamat ?? '-',
        ];
    }

    /**
     * Label status pada bubble header dashboard siswa.
     */
    private function placementLabel(User $student, Carbon $now): string
    {
        return match ($this->attendanceService->placementStatus($student, $now)) {
            PlacementStatus::Scheduled => 'Menunggu Periode PKL Dimulai',
            PlacementStatus::Completed => 'Telah Menyelesaikan PKL',
            PlacementStatus::Terminated => 'PKL Dihentikan',
            default => 'Sedang Aktif Menjalani PKL',
        };
    }

    /**
     * Menyusun label hari kerja dari daftar hari, mis. "Senin - Jumat".
     *
     * Hari selalu diurutkan mengikuti urutan baku (Senin–Minggu) lebih dulu,
     * supaya ringkasan tetap benar walau sumbernya tidak berurutan.
     *
     * @param  list<string>  $workDays
     */
    private function formatWorkDays(array $workDays): string
    {
        // Urutkan sesuai urutan baku, sekaligus membuang nama hari yang tidak dikenal.
        $terurut = array_values(array_filter(
            Perusahaan::HARI_KERJA_PILIHAN,
            static fn (string $hari): bool => in_array($hari, $workDays, true)
        ));

        if ($terurut === []) {
            return '-';
        }

        $awal = $terurut[0];
        $akhir = $terurut[count($terurut) - 1];

        // Hari yang berurutan tanpa jeda diringkas menjadi "Awal - Akhir".
        return count($terurut) > 1 && $this->isConsecutive($terurut)
            ? "{$awal} - {$akhir}"
            : implode(', ', $terurut);
    }

    /**
     * Memeriksa apakah hari-hari pada daftar berurutan tanpa jeda.
     *
     * @param  list<string>  $hari
     */
    private function isConsecutive(array $hari): bool
    {
        $urutan = Perusahaan::HARI_KERJA_PILIHAN;
        $posisi = array_map(static fn (string $nama): int => (int) array_search($nama, $urutan, true), $hari);
        sort($posisi);

        return $posisi === range($posisi[0], $posisi[count($posisi) - 1]);
    }

    /**
     * Daftar pengajuan siswa (untuk kartu "Pengajuan Saya").
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function recentApplications(User $student): Collection
    {
        return $student->pengajuans()
            ->with(['lowongan', 'perusahaan'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Pengajuan $pengajuan): array => $this->lowonganService->formatApplicationCard($pengajuan))
            ->values();
    }

    /**
     * Rekap absensi kosong untuk siswa yang belum memiliki penempatan.
     *
     * @return array<string, mixed>
     */
    private function emptyMonthlyRecap(Carbon $now): array
    {
        return [
            'month_label' => mb_strtoupper($now->copy()->locale('id')->translatedFormat('F Y')),
            'total' => 0,
            'hadir' => 0,
            'izin_sakit' => 0,
            'alpha' => 0,
            'hadir_percent' => 0.0,
            'izin_sakit_percent' => 0.0,
            'alpha_percent' => 0.0,
        ];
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
