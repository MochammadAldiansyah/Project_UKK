<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\User;
use App\Services\PembimbingKelasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class PembimbingDashboardController
 *
 * Menangani halaman role Guru Pembimbing: Dashboard dan Kelola Kelas.
 *
 * Guru hanya melihat siswa dari kelas yang diampunya. Pemeriksaan kepemilikan
 * dilakukan di backend (`PembimbingKelasService::kelas()` dan
 * `siswaMilikGuru()`), bukan hanya pada tampilan.
 */
class PembimbingDashboardController extends Controller
{
    public function __construct(
        private readonly PembimbingKelasService $kelasService
    ) {}

    /**
     * Dashboard guru: tiga kartu ringkasan dari kelas yang diampu.
     */
    public function index(Request $request): View
    {
        $kelas = $this->kelasService->kelas($request->user());

        return view('dashboard.pembimbing.index', [
            'ringkasan' => $this->kelasService->ringkasan($kelas),
            'kelas' => $kelas,
        ]);
    }

    /**
     * Kelola Kelas: tabel siswa kelas yang diampu guru.
     */
    public function kelas(Request $request): View
    {
        $kelas = $this->kelasService->kelas($request->user());

        $cari = $request->string('cari')->toString() ?: null;
        $status = $request->string('status')->toString() ?: null;

        return view('dashboard.pembimbing.kelas', [
            'kelas' => $kelas,
            'ringkasan' => $this->kelasService->ringkasan($kelas),
            'siswa' => $this->kelasService->daftarSiswa($kelas, $cari, $status),
            'filter' => [
                'cari' => $cari ?? '',
                'status' => $status ?? '',
            ],
        ]);
    }

    /**
     * Data popup Detail Siswa untuk siswa di kelas guru.
     *
     * Menolak (404) siswa yang bukan anggota kelas yang diampu guru ini, supaya
     * id siswa kelas lain tidak bisa dibaca lewat URL.
     */
    public function detailSiswa(Request $request, User $siswa): JsonResponse
    {
        $guru = $request->user();
        $kelas = $this->kelasService->kelas($guru);

        abort_if($kelas === null || ! $this->kelasService->siswaMilikGuru($guru, $siswa), 404);

        return response()->json($this->kelasService->detailSiswa($siswa, $kelas));
    }
}