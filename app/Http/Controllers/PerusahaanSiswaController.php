<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Perusahaan;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class PerusahaanSiswaController
 *
 * Mengelola halaman Kelola Siswa PKL perusahaan secara real-time berdasarkan
 * siswa yang telah resmi ditempatkan di perusahaan terkait.
 */
class PerusahaanSiswaController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService
    ) {}

    /**
     * Menampilkan daftar siswa PKL binaan perusahaan (HTML atau JSON real-time).
     */
    public function index(Request $request): View|JsonResponse|StreamedResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $search = trim((string) $request->query('search', ''));
        $today = $this->attendanceService->now()->startOfDay();

        $students = User::query()
            ->with(['siswaProfile.lowongan'])
            ->whereHas('roles', fn (Builder $q) => $q->where('name', 'siswa'))
            ->whereHas('siswaProfile', fn (Builder $q) => $q->where('perusahaan_id', $company->id))
            ->when($search !== '', fn (Builder $q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get();

        $aktif = [];
        $belumMulai = [];
        $selesai = [];

        foreach ($students as $student) {
            $profile = $student->siswaProfile;
            $lowongan = $profile?->lowongan;
            $row = [
                'id' => $student->id,
                'nama' => $student->name,
                'departemen' => $profile?->divisi ?? '-',
                'sekolah' => $profile?->sekolah ?? '-',
                'hp' => $profile?->no_hp ?? '-',
            ];

            $startDate = $profile?->tanggal_mulai_pkl ?? $lowongan?->tanggal_mulai;
            $endDate = $lowongan?->tanggal_selesai;

            if ($endDate !== null && Carbon::instance($endDate)->startOfDay()->lt($today)) {
                $selesai[] = $row;
            } elseif ($startDate !== null && Carbon::instance($startDate)->startOfDay()->gt($today)) {
                $belumMulai[] = $row;
            } else {
                $aktif[] = $row;
            }
        }

        if ($request->boolean('export')) {
            return $this->exportStudents($company, $students);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'aktif' => $aktif,
                'belum_mulai' => $belumMulai,
                'selesai' => $selesai,
            ]);
        }

        $rowsByTab = [
            'aktif' => $aktif,
            'belum-mulai' => $belumMulai,
            'selesai' => $selesai,
        ];

        $paginationByTab = [];
        foreach ($rowsByTab as $key => $rows) {
            $total = count($rows);
            $paginationByTab[$key] = [
                'current_page' => 1,
                'last_page' => 1,
                'total' => $total,
                'from' => $total > 0 ? 1 : 0,
                'to' => $total,
            ];
        }

        return view('dashboard.perusahaan.kelola-siswa', [
            'statistik' => [
                ['label' => 'Total Siswa PKL Aktif', 'nilai' => count($aktif), 'unit' => null, 'icon' => 'stat-total.svg', 'tile' => 'bg-[#2563eb]', 'bg' => 'bg-[#e9effd]'],
                ['label' => 'Total Siswa PKL Belum Dimulai', 'nilai' => count($belumMulai), 'unit' => null, 'icon' => 'stat-aktif.svg', 'tile' => 'bg-[#eb25d7]', 'bg' => 'bg-[#ffe3fc]'],
                ['label' => 'Total Siswa PKL Selesai', 'nilai' => count($selesai), 'unit' => 'Siswa', 'icon' => 'stat-selesai.svg', 'tile' => 'bg-[#ffae00]', 'bg' => 'bg-[#fff7e6]'],
            ],
            'tabs' => [
                ['key' => 'aktif', 'label' => 'PKL Aktif', 'heading' => 'Daftar Siswa PKL Aktif', 'sertifikat' => false],
                ['key' => 'belum-mulai', 'label' => 'PKL Belum Mulai', 'heading' => 'Daftar Siswa PKL Belum Mulai', 'sertifikat' => false],
                ['key' => 'selesai', 'label' => 'PKL Selesai', 'heading' => 'Daftar Siswa PKL Selesai', 'sertifikat' => true],
            ],
            'rowsByTab' => $rowsByTab,
            'paginationByTab' => $paginationByTab,
        ]);
    }

    /**
     * Mengekspor daftar siswa PKL perusahaan ke CSV.
     *
     * @param  Collection<int, User>  $students
     */
    private function exportStudents(Perusahaan $company, Collection $students): StreamedResponse
    {
        $rows = $students->values()->map(fn (User $student, int $index): array => [
            $index + 1,
            $student->name,
            $student->siswaProfile?->divisi ?? '-',
            $student->siswaProfile?->sekolah ?? '-',
            $student->siswaProfile?->no_hp ?? '-',
        ]);

        $filename = 'siswa-pkl-' . $company->id . '-' . $this->attendanceService->now()->format('Ymd') . '.csv';

        return $this->attendanceService->streamCsvDownload(
            $filename,
            ['No', 'Nama', 'Departemen', 'Sekolah', 'Nomor HP'],
            $rows
        );
    }
}
