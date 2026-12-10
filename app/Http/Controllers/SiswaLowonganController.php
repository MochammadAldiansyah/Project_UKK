<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Siswa\StorePengajuanRequest;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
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
    ) {
    }

    /**
     * Menampilkan daftar lowongan aktif untuk siswa (JSON),
     * atau merender view pencarian lowongan untuk permintaan HTML biasa.
     */
    public function index(Request $request): View|JsonResponse
    {
        $vacancies = $this->lowonganService->listActiveVacancies([
            'search' => $request->query('search'),
            'divisi' => $request->query('divisi'),
            'lokasi' => $request->query('lokasi'),
            'mode_kerja' => $request->query('mode_kerja'),
        ]);

        if (!$request->expectsJson()) {
            $mapped = $vacancies->map(fn(Lowongan $item): array => [
                'id' => $item->id,
                'posisi' => $item->posisi,
                'perusahaan' => $item->perusahaan?->nama ?? '-',
                'industri' => $item->divisi,
                'mode' => $item->mode_kerja,
                'logo' => 'arunika.png',
                'logo_box' => 'relative shrink-0 size-[46px]',
                'logo_img' => 'absolute inset-0 size-full max-w-none object-cover',
                'logo_bg' => '#eaf1ff',
                'lokasi' => $item->lokasi ?? $item->perusahaan?->alamat ?? '-',
                'jurusan' => $item->divisi,
                'periode' => ($item->tanggal_mulai && $item->tanggal_selesai)
                    ? $item->tanggal_mulai->locale('id')->translatedFormat('d M') . '–' . $item->tanggal_selesai->locale('id')->translatedFormat('d M Y')
                    : 'Fleksibel',
            ])->values()->all();

            return view('dashboard.siswa.lowongan', ['lowongan' => $mapped]);
        }

        return response()->json([
            'lowongans' => $vacancies
                ->map(fn(Lowongan $lowongan): array => $this->lowonganService->formatVacancy($lowongan))
                ->values(),
        ]);
    }

    /**
     * Menampilkan detail satu lowongan PKL aktif dalam format JSON.
     */
    public function show(Lowongan $lowongan): JsonResponse
    {
        abort_if(!$lowongan->is_active, 404, 'Lowongan tidak ditemukan.');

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
            $request->validated('catatan_siswa'),
            $request->validated('jawaban')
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
        if (!$request->expectsJson()) {
            return view('dashboard.siswa.mitra-pkl');
        }

        /** @var User $student */
        $student = $request->user();
        $student->load('siswaProfile.perusahaan');
        $company = $this->attendanceService->findCompanyForStudent($student);
        $schedule = $company !== null
            ? $this->attendanceService->resolveScheduleForStudent($student, $company)
            : null;

        $applications = $student->pengajuans()
            ->with(['user.siswaProfile', 'lowongan', 'perusahaan'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn(Pengajuan $pengajuan): array => $this->lowonganService->formatApplication($pengajuan))
            ->values();

        return response()->json([
            'has_active_placement' => $company !== null,
            'mitra' => $company !== null ? [
                'perusahaan_id' => $company->id,
                'nama' => $company->nama,
                'alamat' => $company->alamat,
                'divisi' => $student->siswaProfile?->divisi ?? '-',
                'tanggal_mulai_pkl' => $student->siswaProfile?->tanggal_mulai_pkl?->toDateString(),
                'jadwal' => $schedule,
            ] : null,
            'pengajuans' => $applications,
        ]);
    }

    /**
     * Menampilkan daftar perusahaan mitra beserta jumlah lowongan aktifnya (JSON),
     * atau merender view Daftar Perusahaan untuk permintaan HTML biasa.
     */
    public function perusahaanIndex(Request $request): View|JsonResponse
    {
        if (!$request->expectsJson()) {
            return view('dashboard.siswa.perusahaan');
        }

        $search = trim((string) $request->query('search', ''));
        $lokasi = trim((string) $request->query('lokasi', ''));

        $companies = Perusahaan::query()
            ->withCount(['lowongans as lowongan_aktif_count' => fn($query) => $query->where('is_active', true)])
            ->when($search !== '', fn($query) => $query->where('nama', 'like', "%{$search}%"))
            ->when($lokasi !== '', fn($query) => $query->where('alamat', 'like', "%{$lokasi}%"))
            ->orderBy('nama')
            ->get()
            ->map(fn(Perusahaan $company): array => [
                'id' => $company->id,
                'nama' => $company->nama,
                'alamat' => $company->alamat ?? '-',
                'lowongan_aktif_count' => $company->lowongan_aktif_count,
                'jam_kerja' => [
                    'jam_masuk_mulai' => $company->jamMasukMulaiFormatted(),
                    'jam_masuk_selesai' => $company->jamMasukSelesaiFormatted(),
                    'jam_pulang' => $company->jamPulangFormatted(),
                ],
            ])
            ->values();

        return response()->json(['perusahaans' => $companies]);
    }

    /**
     * Menampilkan detail satu perusahaan beserta daftar lowongan aktifnya (JSON).
     */
    public function perusahaanShow(Perusahaan $perusahaan): JsonResponse
    {
        $vacancies = $perusahaan->lowongans()
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn(Lowongan $lowongan): array => $this->lowonganService->formatVacancy($lowongan))
            ->values();

        return response()->json([
            'perusahaan' => [
                'id' => $perusahaan->id,
                'nama' => $perusahaan->nama,
                'alamat' => $perusahaan->alamat ?? '-',
                'jam_kerja' => [
                    'jam_masuk_mulai' => $perusahaan->jamMasukMulaiFormatted(),
                    'jam_masuk_selesai' => $perusahaan->jamMasukSelesaiFormatted(),
                    'jam_pulang' => $perusahaan->jamPulangFormatted(),
                ],
            ],
            'lowongans' => $vacancies,
        ]);
    }
}
