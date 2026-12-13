<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SekolahDashboardService;
use Illuminate\View\View;

/**
 * Class SekolahDashboardController
 *
 * Menangani halaman role Sekolah: dashboard (empat kartu ringkasan + tabel
 * Ringkasan Kelas), Kelola Kelas, detail satu kelas, serta Surat Pengantar.
 *
 * Seluruh data berasal dari tabel yang sudah ada melalui
 * `SekolahDashboardService`; tidak ada tabel maupun endpoint baru.
 */
class SekolahDashboardController extends Controller
{
    public function __construct(
        private readonly SekolahDashboardService $dashboardService
    ) {}

    /**
     * Dashboard sekolah: empat kartu ringkasan + tabel Ringkasan Kelas.
     */
    public function index(): View
    {
        return view('dashboard.sekolah.index', [
            'ringkasan' => $this->dashboardService->ringkasan(),
            'kelas' => $this->dashboardService->ringkasanKelas(),
        ]);
    }

    /**
     * Kelola Kelas: daftar seluruh kelas beserta jumlah siswanya.
     */
    public function kelasIndex(): View
    {
        return view('dashboard.sekolah.kelas', [
            'kelas' => $this->dashboardService->ringkasanKelas(15),
        ]);
    }

    /**
     * Detail satu kelas beserta daftar siswanya.
     */
    public function kelas(string $kelas): View
    {
        return view('dashboard.sekolah.kelas-detail', [
            'kelas' => $kelas,
            'siswa' => $this->dashboardService->siswaKelas($kelas),
        ]);
    }

    /**
     * Surat Pengantar: siswa yang sudah punya mitra PKL, karena surat pengantar
     * ditujukan untuk siswa yang sudah ditempatkan.
     */
    public function suratPengantar(): View
    {
        return view('dashboard.sekolah.surat-pengantar', [
            'siswa' => $this->dashboardService->siswaSiapSurat(),
        ]);
    }
}