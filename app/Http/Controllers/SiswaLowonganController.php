<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Siswa\StorePengajuanRequest;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\LowonganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class SiswaLowonganController
 *
 * Mengelola endpoint pencarian lowongan PKL, pengajuan lamaran oleh siswa,
 * serta ringkasan status mitra PKL dan jadwal aktif siswa.
 */
class SiswaLowonganController extends Controller
{
    public function __construct(
        private readonly LowonganService $lowonganService,
        private readonly AttendanceService $attendanceService
    ) {}

    /**
     * Menampilkan daftar lowongan aktif untuk siswa (JSON),
     * atau merender view pencarian lowongan untuk permintaan HTML biasa.
     */
    public function index(Request $request): View|JsonResponse
    {
        if (! $request->expectsJson()) {
            return view('dashboard.siswa.lowongan');
        }

        $vacancies = $this->lowonganService->listActiveVacancies([
            'search' => $request->query('search'),
            'divisi' => $request->query('divisi'),
            'lokasi' => $request->query('lokasi'),
            'mode_kerja' => $request->query('mode_kerja'),
        ]);

        return response()->json([
            'lowongans' => $vacancies
                ->map(fn (Lowongan $lowongan): array => $this->lowonganService->formatVacancy($lowongan))
                ->values(),
        ]);
    }

    /**
     * Menampilkan detail satu lowongan PKL aktif dalam format JSON.
     */
    public function show(Lowongan $lowongan): JsonResponse
    {
        abort_if(! $lowongan->is_active, 404, 'Lowongan tidak ditemukan.');

        return response()->json([
            'lowongan' => $this->lowonganService->formatVacancy($lowongan),
        ]);
    }

    /**
     * Mengirim pengajuan lamaran PKL siswa ke sebuah lowongan perusahaan.
     */
    public function storePengajuan(StorePengajuanRequest $request, Lowongan $lowongan): JsonResponse
    {
        /** @var User $student */
        $student = $request->user();
        $pengajuan = $this->lowonganService->applyToVacancy(
            $student,
            $lowongan,
            $request->validated('catatan_siswa')
        );

        return response()->json([
            'message' => 'Pengajuan PKL berhasil dikirim.',
            'pengajuan' => $this->lowonganService->formatApplication($pengajuan),
        ], 201);
    }

    /**
     * Menampilkan informasi mitra aktif, jadwal kerja efektif siswa, serta riwayat pengajuan (JSON),
     * atau merender view Mitra PKL untuk permintaan HTML biasa.
     */
    public function mitra(Request $request): View|JsonResponse
    {
        if (! $request->expectsJson()) {
            return view('dashboard.siswa.mitra-pkl');
        }

        /** @var User $student */
        $student = $request->user();
        $student->load('siswaProfile.perusahaan');
        $company = $this->attendanceService->resolveCompanyForStudent($student);
        $schedule = $this->attendanceService->resolveScheduleForStudent($student, $company);

        $applications = $student->pengajuans()
            ->with(['user.siswaProfile', 'lowongan', 'perusahaan'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Pengajuan $pengajuan): array => $this->lowonganService->formatApplication($pengajuan))
            ->values();

        return response()->json([
            'mitra' => [
                'perusahaan_id' => $company->id,
                'nama' => $company->nama,
                'alamat' => $company->alamat,
                'divisi' => $student->siswaProfile?->divisi ?? '-',
                'jadwal' => $schedule,
            ],
            'pengajuans' => $applications,
        ]);
    }
}
