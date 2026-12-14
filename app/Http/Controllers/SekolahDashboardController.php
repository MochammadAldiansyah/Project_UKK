<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Sekolah\SaveKelasRequest;
use App\Models\Kelas;
use App\Services\SekolahDashboardService;
use App\Services\SekolahKelasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class SekolahDashboardController
 *
 * Menangani halaman role Sekolah: dashboard (empat kartu ringkasan + tabel
 * Ringkasan Kelas), Kelola Kelas beserta penambahan kelas, detail satu kelas,
 * serta Surat Pengantar.
 *
 * Dua service dipakai sesuai tugasnya: `SekolahDashboardService` menyusun angka
 * ringkasan siswa, `SekolahKelasService` mengurus data induk kelas.
 */
class SekolahDashboardController extends Controller
{
    public function __construct(
        private readonly SekolahDashboardService $dashboardService,
        private readonly SekolahKelasService $kelasService
    ) {}

    /**
     * Dashboard sekolah: empat kartu ringkasan + tabel Ringkasan Kelas.
     */
    public function index(): View
    {
        return view('dashboard.sekolah.index', [
            'ringkasan' => $this->dashboardService->ringkasan(),
            'kelas' => $this->kelasService->daftar(pageName: 'kelas_page'),
        ]);
    }

    /**
     * Kelola Kelas: daftar kelas yang dikelola sekolah, lengkap dengan
     * pencarian dan penyaringan tingkat.
     */
    public function kelasIndex(Request $request): View
    {
        return view('dashboard.sekolah.kelas', [
            'ringkasan' => $this->dashboardService->ringkasan(),
            'kelas' => $this->kelasService->daftar(
                perPage: 15,
                tingkat: $request->string('tingkat')->toString() ?: null,
                cari: $request->string('cari')->toString() ?: null,
            ),
            'filter' => [
                'tingkat' => $request->string('tingkat')->toString(),
                'cari' => $request->string('cari')->toString(),
            ],
        ]);
    }

    /**
     * Menyimpan kelas baru beserta akun guru pembimbingnya.
     *
     * `SaveKelasRequest` sudah memastikan hanya role sekolah yang sampai ke sini.
     */
    public function kelasStore(SaveKelasRequest $request): RedirectResponse
    {
        $this->kelasService->simpan($request->validated());

        return redirect()
            ->route('sekolah.kelas')
            ->with('berhasil', 'Kelas baru berhasil ditambahkan.');
    }

    /**
     * Pratinjau email guru pembimbing dari nama yang sedang diketik.
     *
     * Email dibuat di server, bukan di JavaScript, supaya aturan penamaannya
     * hanya ada di satu tempat (`EmailPembimbing`). Alamat yang tampil di form
     * karena itu selalu sama dengan yang benar-benar tersimpan saat disimpan —
     * termasuk tambahan angka bila nama panggilannya sudah dipakai kelas lain.
     */
    public function emailPembimbing(Request $request): JsonResponse
    {
        $nama = $request->string('wali_nama')->toString();

        return response()->json([
            'email' => $this->kelasService->emailTersedia($nama),
        ]);
    }

    /**
     * Detail satu kelas: kartu informasi kelas, kartu pembimbing, tiga kartu
     * statistik, dan tabel siswanya.
     */
    public function kelas(Request $request, Kelas $kelas): View
    {
        $status = $request->string('status')->toString();
        $cari = $request->string('cari')->toString();

        $detail = $this->dashboardService->detailKelas($kelas, $status, $cari);

        return view('dashboard.sekolah.kelas-detail', [
            'kelas' => $kelas,
            'statistik' => $detail['statistik'],
            'siswa' => $detail['siswa'],
            'filter' => [
                'status' => $status,
                'cari' => $cari,
            ],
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