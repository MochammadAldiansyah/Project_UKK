<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PengajuanStatus;
use App\Http\Requests\Perusahaan\ProcessPengajuanRequest;
use App\Models\Pengajuan;
use App\Services\AttendanceService;
use App\Services\LowonganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class PerusahaanPengajuanController
 *
 * Mengelola daftar lamaran PKL yang masuk ke perusahaan serta pemrosesan
 * penerimaan/penolakan yang otomatis menyetel perusahaan dan jadwal kerja siswa.
 */
class PerusahaanPengajuanController extends Controller
{
    public function __construct(
        private readonly LowonganService $lowonganService,
        private readonly AttendanceService $attendanceService
    ) {}

    /**
     * Menampilkan daftar pengajuan PKL yang masuk ke perusahaan (JSON),
     * atau merender view perusahaan untuk permintaan HTML biasa.
     */
    public function index(Request $request): View|JsonResponse
    {
        if (! $request->expectsJson()) {
            return view('dashboard.perusahaan.pengajuan');
        }

        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $status = trim((string) $request->query('status', 'semua'));
        $applications = $this->lowonganService->listCompanyApplications($company, $status);

        return response()->json([
            'pengajuans' => $applications
                ->map(fn (Pengajuan $pengajuan): array => $this->lowonganService->formatApplication($pengajuan))
                ->values(),
        ]);
    }

    /**
     * Memproses penerimaan atau penolakan pengajuan PKL siswa oleh perusahaan.
     */
    public function process(ProcessPengajuanRequest $request, Pengajuan $pengajuan): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        abort_if($pengajuan->perusahaan_id !== $company->id, 403, 'Anda tidak berwenang memproses pengajuan perusahaan lain.');

        $validated = $request->validated();
        $status = PengajuanStatus::from($validated['status']);

        $processed = $this->lowonganService->processApplication(
            $pengajuan,
            $status,
            $validated['catatan_perusahaan'] ?? null
        );

        $message = $status === PengajuanStatus::Diterima
            ? 'Pengajuan siswa diterima dan jadwal kerja otomatis diterapkan.'
            : 'Pengajuan siswa ditolak.';

        return response()->json([
            'message' => $message,
            'pengajuan' => $this->lowonganService->formatApplication($processed),
        ]);
    }
}
