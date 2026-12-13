<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Perusahaan\SaveWorkUnitRequest;
use App\Http\Requests\Perusahaan\UpdateJamKerjaRequest;
use App\Models\Perusahaan;
use App\Models\PklPlacement;
use App\Models\WorkUnit;
use App\Services\AttendanceService;
use App\Services\WorkUnitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class PerusahaanUnitKerjaController
 *
 * Menangani halaman "Unit & Jam Kerja" perusahaan: pengaturan jam kerja standar,
 * daftar & detail unit kerja, serta CRUD unit beserta jadwal dan pembimbingnya.
 *
 * Seluruh operasi memakai perusahaan hasil otorisasi dari `AttendanceService`,
 * sehingga tidak ada akses lintas perusahaan.
 */
class PerusahaanUnitKerjaController extends Controller
{
    public function __construct(
        private readonly WorkUnitService $workUnitService,
        private readonly AttendanceService $attendanceService
    ) {}

    /**
     * Menampilkan halaman Unit & Jam Kerja (HTML) atau daftar unit (JSON).
     */
    public function index(Request $request): View|JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $units = $this->workUnitService->listUnits($company);

        if ($request->expectsJson()) {
            return response()->json([
                'company' => $this->formatCompanySchedule($company),
                'units' => $units->map(fn (WorkUnit $unit): array => $this->formatUnit($unit))->values(),
            ]);
        }

        return view('dashboard.perusahaan.unit-kerja', [
            'company' => $company,
            'units' => $units,
        ]);
    }

    /**
     * Menampilkan halaman detail satu unit kerja beserta siswa yang tergabung.
     */
    public function show(Request $request, WorkUnit $workUnit): View|JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $this->ensureCompanyOwns($workUnit, $company);

        $students = $workUnit->placements()
            ->with(['user.siswaProfile', 'lowongan'])
            ->where('status', PklPlacement::STATUS_ACTIVE)
            ->get()
            ->map(fn (PklPlacement $placement): array => [
                'nama' => $placement->user?->name ?? '-',
                'posisi' => $placement->lowongan?->posisi ?? '-',
                'sekolah' => $placement->user?->siswaProfile?->sekolah ?? '-',
                'periode' => $this->formatPeriod($placement),
                'status' => 'Aktif',
            ])
            ->values();

        if ($request->expectsJson()) {
            return response()->json([
                'unit' => $this->formatUnit($workUnit),
                'siswa' => $students,
            ]);
        }

        return view('dashboard.perusahaan.unit-kerja-detail', [
            'company' => $company,
            'unit' => $workUnit,
            'students' => $students,
        ]);
    }

    /**
     * Menyimpan unit kerja baru.
     */
    public function store(SaveWorkUnitRequest $request): JsonResponse|RedirectResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $unit = $this->workUnitService->createUnit($company, $request->validated());

        if (! $request->expectsJson()) {
            return redirect()
                ->route('perusahaan.unit-kerja')
                ->with('status', 'Unit kerja berhasil dibuat.');
        }

        return response()->json([
            'message' => 'Unit kerja berhasil dibuat.',
            'unit' => $this->formatUnit($unit),
        ], 201);
    }

    /**
     * Memperbarui unit kerja yang sudah ada.
     */
    public function update(SaveWorkUnitRequest $request, WorkUnit $workUnit): JsonResponse|RedirectResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $this->ensureCompanyOwns($workUnit, $company);

        $updated = $this->workUnitService->updateUnit($workUnit, $request->validated());

        if (! $request->expectsJson()) {
            return redirect()
                ->route('perusahaan.unit-kerja')
                ->with('status', 'Unit kerja berhasil diperbarui.');
        }

        return response()->json([
            'message' => 'Unit kerja berhasil diperbarui.',
            'unit' => $this->formatUnit($updated),
        ]);
    }

    /**
     * Menonaktifkan unit kerja (bukan menghapus) agar riwayat PKL tetap utuh.
     */
    public function destroy(Request $request, WorkUnit $workUnit): JsonResponse|RedirectResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $this->ensureCompanyOwns($workUnit, $company);

        $this->workUnitService->deactivateUnit($workUnit);

        if (! $request->expectsJson()) {
            return redirect()
                ->route('perusahaan.unit-kerja')
                ->with('status', 'Unit kerja berhasil dinonaktifkan.');
        }

        return response()->json(['message' => 'Unit kerja berhasil dinonaktifkan.']);
    }

    /**
     * Memperbarui jam kerja standar perusahaan.
     */
    public function updateJamKerja(UpdateJamKerjaRequest $request): JsonResponse|RedirectResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $updated = $this->workUnitService->updateCompanyWorkHours($company, $request->validated());

        if (! $request->expectsJson()) {
            return redirect()
                ->route('perusahaan.unit-kerja')
                ->with('status', 'Jam kerja standar perusahaan berhasil diperbarui.');
        }

        return response()->json([
            'message' => 'Jam kerja standar perusahaan berhasil diperbarui.',
            // `jam_kerja` dipertahankan untuk kompatibilitas klien lama.
            'jam_kerja' => [
                'jam_masuk_mulai' => $updated->jamMasukMulaiFormatted(),
                'jam_masuk_selesai' => $updated->jamMasukSelesaiFormatted(),
                'jam_pulang' => $updated->jamPulangFormatted(),
            ],
            'company' => $this->formatCompanySchedule($updated),
        ]);
    }

    /**
     * Memastikan unit milik perusahaan yang sedang login.
     */
    private function ensureCompanyOwns(WorkUnit $unit, Perusahaan $company): void
    {
        abort_if($unit->perusahaan_id !== $company->id, 403, 'Anda tidak berwenang mengakses unit perusahaan lain.');
    }

    /**
     * Format konfigurasi jam kerja perusahaan untuk JSON.
     *
     * @return array<string, mixed>
     */
    private function formatCompanySchedule(Perusahaan $company): array
    {
        return [
            'id' => $company->id,
            'nama' => $company->nama,
            'jam_masuk_mulai' => $company->jamMasukMulaiFormatted(),
            'jam_masuk_selesai' => $company->jamMasukSelesaiFormatted(),
            'jam_pulang' => $company->jamPulangFormatted(),
            'istirahat_mulai' => $company->istirahatMulaiFormatted(),
            'istirahat_selesai' => $company->istirahatSelesaiFormatted(),
            'hari_kerja' => $company->hariKerja(),
        ];
    }

    /**
     * Format satu unit kerja untuk JSON.
     *
     * @return array<string, mixed>
     */
    private function formatUnit(WorkUnit $unit): array
    {
        $schedule = $unit->formattedSchedule();

        return [
            'id' => $unit->id,
            'nama' => $unit->nama,
            'deskripsi' => $unit->deskripsi,
            'pembimbing_nama' => $unit->pembimbing_nama,
            'pembimbing_hp' => $unit->pembimbing_hp,
            'jam_masuk_mulai' => $schedule['jam_masuk_mulai'],
            'jam_masuk_selesai' => $schedule['jam_masuk_selesai'],
            'jam_pulang' => $schedule['jam_pulang'],
            'istirahat_mulai' => $schedule['istirahat_mulai'],
            'istirahat_selesai' => $schedule['istirahat_selesai'],
            'hari_kerja' => $schedule['hari_kerja'],
            'jumlah_siswa' => $unit->activeStudentCount(),
            'is_active' => $unit->is_active,
        ];
    }

    /**
     * Format rentang periode penempatan untuk tabel siswa unit.
     */
    private function formatPeriod(PklPlacement $placement): string
    {
        if ($placement->tanggal_mulai === null) {
            return '-';
        }

        $mulai = $placement->tanggal_mulai->locale('id')->translatedFormat('d/m/Y');

        return $placement->tanggal_selesai !== null
            ? $mulai . ' - ' . $placement->tanggal_selesai->locale('id')->translatedFormat('d/m/Y')
            : $mulai;
    }
}