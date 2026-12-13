<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\VerificationStatus;
use App\Http\Requests\Admin\DecideCompanyVerificationRequest;
use App\Models\Perusahaan;
use App\Services\CompanyProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class AdminVerifikasiPerusahaanController
 *
 * Halaman admin untuk mengecek pengajuan verifikasi perusahaan. Inilah satu-
 * satunya tempat status berubah dari "Menunggu Pengecekan" menjadi
 * "Terverifikasi" atau "Ditolak", sehingga antrean tidak pernah menggantung.
 *
 * Perusahaan yang ditolak wajib disertai alasan: alasannya ditampilkan kembali
 * kepada perusahaan pada kotak "Alasan Penolakan" di halaman Profil Perusahaan.
 */
class AdminVerifikasiPerusahaanController extends Controller
{
    public function __construct(
        private readonly CompanyProfileService $profileService
    ) {}

    /**
     * Menampilkan antrean verifikasi beserta riwayat keputusannya.
     */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', VerificationStatus::Menunggu->value);

        $nilaiStatus = array_map(
            fn (VerificationStatus $case): string => $case->value,
            VerificationStatus::cases()
        );

        $daftar = Perusahaan::query()
            ->when(
                in_array($status, $nilaiStatus, true),
                fn ($query) => $query->where('status_verifikasi', $status)
            )
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.admin.verifikasi-perusahaan', [
            'daftar' => $daftar->through(fn (Perusahaan $company): array => $this->profileService->formatProfile($company)),
            'status' => $status,
            'jumlah' => [
                'menunggu' => Perusahaan::query()->where('status_verifikasi', VerificationStatus::Menunggu)->count(),
            ],
            'tab' => collect(VerificationStatus::cases())
                ->map(fn (VerificationStatus $case): array => ['nilai' => $case->value, 'label' => $case->label()])
                ->all(),
        ]);
    }

    /**
     * Menetapkan keputusan admin atas satu pengajuan verifikasi.
     */
    public function decide(DecideCompanyVerificationRequest $request, Perusahaan $perusahaan): RedirectResponse
    {
        $status = VerificationStatus::from((string) $request->validated('status'));

        $this->profileService->decide($perusahaan, $status, $request->validated('catatan_verifikasi'));

        $pesan = $status === VerificationStatus::Terverifikasi
            ? $perusahaan->nama . ' berhasil diverifikasi.'
            : 'Pengajuan ' . $perusahaan->nama . ' ditolak.';

        return redirect()
            ->route('admin.verifikasi-perusahaan', $request->only('status'))
            ->with('status', $pesan);
    }
}