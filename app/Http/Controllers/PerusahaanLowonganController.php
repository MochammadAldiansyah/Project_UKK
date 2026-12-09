<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Perusahaan\SaveLowonganRequest;
use App\Http\Requests\Perusahaan\StoreHariLiburRequest;
use App\Http\Requests\Perusahaan\UpdateJamKerjaRequest;
use App\Models\HariLibur;
use App\Models\Lowongan;
use App\Models\Perusahaan;
use App\Services\AttendanceService;
use App\Services\LowonganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class PerusahaanLowonganController
 *
 * Mengelola endpoint lowongan PKL perusahaan, pengaturan jam kerja default perusahaan,
 * serta pengelolaan hari libur khusus perusahaan.
 */
class PerusahaanLowonganController extends Controller
{
    public function __construct(
        private readonly LowonganService $lowonganService,
        private readonly AttendanceService $attendanceService
    ) {}

    /**
     * Menampilkan daftar lowongan perusahaan beserta jadwal kerja dan hari libur (JSON),
     * atau merender halaman view perusahaan untuk permintaan HTML biasa.
     */
    public function index(Request $request): View|JsonResponse
    {
        if (! $request->expectsJson()) {
            return view('dashboard.perusahaan.lowongan');
        }

        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $vacancies = $this->lowonganService->listCompanyVacancies($company, [
            'search' => $request->query('search'),
            'divisi' => $request->query('divisi'),
        ]);

        $holidays = HariLibur::query()
            ->where('perusahaan_id', $company->id)
            ->orderBy('tanggal')
            ->get()
            ->map(fn (HariLibur $holiday): array => [
                'id' => $holiday->id,
                'tanggal' => $holiday->tanggal->toDateString(),
                'keterangan' => $holiday->keterangan,
            ])
            ->values();

        return response()->json([
            'company' => [
                'id' => $company->id,
                'nama' => $company->nama,
                'jam_masuk_mulai' => $company->jamMasukMulaiFormatted(),
                'jam_masuk_selesai' => $company->jamMasukSelesaiFormatted(),
                'jam_pulang' => $company->jamPulangFormatted(),
            ],
            'lowongans' => $vacancies
                ->map(fn (Lowongan $lowongan): array => $this->lowonganService->formatVacancy($lowongan))
                ->values(),
            'hari_liburs' => $holidays,
        ]);
    }

    /**
     * Membuka lowongan PKL baru untuk perusahaan beserta jam kerja lowongan.
     */
    public function store(SaveLowonganRequest $request): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $lowongan = $this->lowonganService->createVacancy($company, $request->validated());

        return response()->json([
            'message' => 'Lowongan PKL berhasil dibuka.',
            'lowongan' => $this->lowonganService->formatVacancy($lowongan),
        ], 201);
    }

    /**
     * Menampilkan detail satu lowongan PKL milik perusahaan.
     */
    public function show(Request $request, Lowongan $lowongan): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $this->ensureCompanyOwns($lowongan->perusahaan_id, $company);

        return response()->json([
            'lowongan' => $this->lowonganService->formatVacancy($lowongan),
        ]);
    }

    /**
     * Memperbarui data lowongan PKL dan menyinkronkan jam kerja siswa yang ditempatkan.
     */
    public function update(SaveLowonganRequest $request, Lowongan $lowongan): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $this->ensureCompanyOwns($lowongan->perusahaan_id, $company);

        $updated = $this->lowonganService->updateVacancy($lowongan, $request->validated());

        return response()->json([
            'message' => 'Lowongan PKL berhasil diperbarui.',
            'lowongan' => $this->lowonganService->formatVacancy($updated),
        ]);
    }

    /**
     * Menghapus lowongan PKL milik perusahaan.
     */
    public function destroy(Request $request, Lowongan $lowongan): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $this->ensureCompanyOwns($lowongan->perusahaan_id, $company);

        $lowongan->delete();

        return response()->json([
            'message' => 'Lowongan PKL berhasil dihapus.',
        ]);
    }

    /**
     * Memperbarui jadwal jam masuk dan jam pulang default milik perusahaan.
     */
    public function updateJamKerja(UpdateJamKerjaRequest $request): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $updated = $this->lowonganService->updateCompanyWorkHours($company, $request->validated());

        return response()->json([
            'message' => 'Jadwal jam kerja perusahaan berhasil diperbarui.',
            'jam_kerja' => [
                'jam_masuk_mulai' => $updated->jamMasukMulaiFormatted(),
                'jam_masuk_selesai' => $updated->jamMasukSelesaiFormatted(),
                'jam_pulang' => $updated->jamPulangFormatted(),
            ],
        ]);
    }

    /**
     * Menambahkan hari libur khusus perusahaan.
     */
    public function storeHariLibur(StoreHariLiburRequest $request): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $validated = $request->validated();

        $holiday = HariLibur::query()->updateOrCreate(
            [
                'perusahaan_id' => $company->id,
                'tanggal' => $validated['tanggal'],
            ],
            [
                'keterangan' => trim((string) $validated['keterangan']),
            ]
        );

        return response()->json([
            'message' => 'Hari libur perusahaan berhasil disimpan.',
            'hari_libur' => [
                'id' => $holiday->id,
                'tanggal' => $holiday->tanggal->toDateString(),
                'keterangan' => $holiday->keterangan,
            ],
        ], 201);
    }

    /**
     * Menghapus hari libur khusus milik perusahaan.
     */
    public function destroyHariLibur(Request $request, HariLibur $hariLibur): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        abort_if($hariLibur->perusahaan_id !== $company->id, 403, 'Anda tidak berwenang menghapus hari libur ini.');

        $hariLibur->delete();

        return response()->json([
            'message' => 'Hari libur perusahaan berhasil dihapus.',
        ]);
    }

    /**
     * Memastikan sumber daya dimiliki oleh perusahaan yang sedang login.
     */
    private function ensureCompanyOwns(int $ownerCompanyId, Perusahaan $company): void
    {
        abort_if($ownerCompanyId !== $company->id, 403, 'Anda tidak berwenang mengakses lowongan perusahaan lain.');
    }
}
