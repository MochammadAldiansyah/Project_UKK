<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PengajuanStatus;
use App\Http\Requests\Perusahaan\ProcessPengajuanRequest;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Services\AttendanceService;
use App\Services\LowonganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
    public function index(Request $request): View|JsonResponse|StreamedResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $status = trim((string) $request->query('status', 'semua'));

        if ($request->boolean('export')) {
            return $this->export($request);
        }

        $applications = $this->filterApplications($company, $status, $request->query('lowongan'));

        if (! $request->expectsJson()) {
            return view('dashboard.perusahaan.pengajuan', $this->buildViewData($company, $applications, $request->query('lowongan')));
        }

        return response()->json([
            'pengajuans' => $applications
                ->map(fn (Pengajuan $pengajuan): array => $this->lowonganService->formatApplication($pengajuan))
                ->values(),
        ]);
    }

    /**
     * Mengekspor daftar pengajuan PKL perusahaan (opsional per lowongan) ke CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $applications = $this->filterApplications(
            $company,
            trim((string) $request->query('status', 'semua')),
            $request->query('lowongan')
        );

        $rows = $applications->values()->map(fn (Pengajuan $pengajuan, int $index): array => [
            $index + 1,
            $pengajuan->user?->name ?? '-',
            $pengajuan->lowongan?->posisi ?? '-',
            $pengajuan->user?->siswaProfile?->sekolah ?? '-',
            $pengajuan->user?->siswaProfile?->no_hp ?? '-',
            $pengajuan->status->label(),
            $pengajuan->catatan_perusahaan ?? '-',
        ]);

        $filename = 'pengajuan-pkl-' . $company->id . '-' . $this->attendanceService->now()->format('Ymd') . '.csv';

        return $this->attendanceService->streamCsvDownload(
            $filename,
            ['No', 'Nama', 'Mengajukan di', 'Sekolah', 'Nomor HP', 'Keterangan', 'Catatan Perusahaan'],
            $rows
        );
    }

    /**
     * Mengambil daftar pengajuan perusahaan dengan filter status dan lowongan.
     *
     * @return \Illuminate\Support\Collection<int, Pengajuan>
     */
    private function filterApplications(Perusahaan $company, string $status, mixed $lowonganId): Collection
    {
        $applications = $this->lowonganService->listCompanyApplications($company, $status);

        // Filter per lowongan: hanya kandidat lowongan inilah yang tampil,
        // sehingga pengajuan Frontend dan Backend tidak tercampur.
        if ($lowonganId !== null && $lowonganId !== '' && $lowonganId !== 'semua') {
            $applications = $applications
                ->where('lowongan_id', (int) $lowonganId)
                ->values();
        }

        return $applications;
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

    /**
     * Menyusun data tampilan halaman Pengajuan PKL perusahaan dari data nyata.
     *
     * @param  Collection<int, Pengajuan>  $applications
     * @return array<string, mixed>
     */
    private function buildViewData(Perusahaan $company, Collection $applications, mixed $lowonganId): array
    {
        $lowongan = $lowonganId !== null && $lowonganId !== '' && $lowonganId !== 'semua'
            ? Lowongan::query()
                ->with('perusahaan')
                ->where('perusahaan_id', $company->id)
                ->whereKey((int) $lowonganId)
                ->first()
            : null;

        $totalMasuk = Pengajuan::query()
            ->where('perusahaan_id', $company->id)
            ->when($lowongan !== null, fn ($query) => $query->where('lowongan_id', $lowongan->id))
            ->count();

        $menunggu = $applications
            ->filter(fn (Pengajuan $pengajuan): bool => $pengajuan->status === PengajuanStatus::Pending)
            ->count();

        return [
            'lowongan' => $lowongan,
            'statistik' => [
                [
                    'label' => 'Total Pengajuan Masuk',
                    'nilai' => $totalMasuk,
                    'unit' => null,
                    'icon' => 'stat-pengajuan.svg',
                    'tile' => 'bg-[#2563eb]',
                    'bg' => 'bg-[#e9effd]',
                ],
                [
                    'label' => 'Total Menunggu Keputusan',
                    'nilai' => $menunggu,
                    'unit' => null,
                    'icon' => 'stat-menunggu.svg',
                    'tile' => 'bg-[#eb25d7]',
                    'bg' => 'bg-[#ffe3fc]',
                ],
            ],
            'kandidat' => $applications
                ->map(fn (Pengajuan $pengajuan): array => [
                    'id' => $pengajuan->id,
                    'nama' => $pengajuan->user?->name ?? '-',
                    'inisial' => $pengajuan->user?->initials() ?? 'S',
                    'posisi' => $pengajuan->lowongan?->posisi ?? '-',
                    'divisi' => $pengajuan->lowongan?->divisi ?? '-',
                    'sekolah' => $pengajuan->user?->siswaProfile?->sekolah ?? '-',
                    'kelas' => $pengajuan->user?->siswaProfile?->kelas ?? '-',
                    'nisn' => $pengajuan->user?->siswaProfile?->nisn ?? '-',
                    'kompetensi' => $pengajuan->user?->siswaProfile?->divisi ?? '-',
                    'hp' => $pengajuan->user?->siswaProfile?->no_hp ?? '-',
                    'email' => $pengajuan->user?->email ?? '-',
                    'pembimbing_sekolah' => $pengajuan->user?->siswaProfile?->pembimbing_sekolah ?? '-',
                    'pembimbing_sekolah_hp' => $pengajuan->user?->siswaProfile?->pembimbing_sekolah_hp,
                    'dokumen' => $pengajuan->lowongan?->dokumen ?? [],
                    'jawaban' => $pengajuan->jawaban ?? [],
                    'pertanyaan' => $pengajuan->lowongan?->pertanyaan ?? [],
                    'catatan_siswa' => $pengajuan->catatan_siswa,
                    'catatan_perusahaan' => $pengajuan->catatan_perusahaan,
                    'diajukan_pada' => $pengajuan->created_at?->locale('id')->translatedFormat('d/m/Y [H:i]') ?? '-',
                    'status' => $pengajuan->status->label(),
                    'status_key' => $pengajuan->status->value,
                ])
                ->values()
                ->all(),
            'pagination' => [
                'current_page' => 1,
                'last_page' => 1,
                'total' => $applications->count(),
                'from' => $applications->isEmpty() ? 0 : 1,
                'to' => $applications->count(),
            ],
        ];
    }
}
