<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Perusahaan\SaveCompanyProfileRequest;
use App\Http\Requests\Perusahaan\SubmitCompanyVerificationRequest;
use App\Models\Perusahaan;
use App\Models\User;
use App\Services\CompanyProfileService;
use App\Support\CompanyProfileOptions;
use App\Support\WilayahIndonesia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class PerusahaanProfilController
 *
 * Menangani halaman "Profil Perusahaan": pengisian identitas, kontak & alamat,
 * penanggung jawab PKL, serta pengajuan verifikasi NIB.
 *
 * Halaman menyimpan per kartu (`bagian`), sehingga tombol pensil pada tampilan
 * ringkas hanya menulis kartu yang diedit. Verifikasi menjadi read-only setelah
 * diajukan, kecuali pada keadaan belummengajukan atau ditolak.
 */
class PerusahaanProfilController extends Controller
{
    public function __construct(
        private readonly CompanyProfileService $profileService
    ) {}

    /**
     * Menampilkan halaman Profil Perusahaan.
     */
    public function edit(Request $request): View
    {
        $company = $this->companyFor($request);
        $bagian = $request->query('bagian');
        $bagian = in_array($bagian, ['identitas', 'kontak', 'pj'], true) ? $bagian : null;

        return view('dashboard.perusahaan.profil', $this->profileService->viewData($company) + [
            'opsi' => [
                'industri' => CompanyProfileOptions::INDUSTRI,
                'ukuran' => CompanyProfileOptions::UKURAN,
                'bentuk_usaha' => CompanyProfileOptions::BENTUK_USAHA,
                'provinsi' => WilayahIndonesia::PROVINSI,
                'kota' => WilayahIndonesia::KOTA,
            ],
            // Langkah 2 hanya relevan ketika profil belum pernah diverifikasi.
            'langkah' => $request->query('langkah') === '2' ? 2 : 1,
            'bagian' => $bagian,
        ]);
    }

    /**
     * Menyimpan satu kartu profil (identitas / kontak / seluruh profil).
     *
     * Data identitas, kontak, dan penanggung jawab tetap dapat diperbaiki
     * kapan pun — termasuk saat verifikasi sedang diproses. Yang dikunci oleh
     * status verifikasi hanyalah isian NIB, bukan keseluruhan profil.
     */
    public function update(SaveCompanyProfileRequest $request): RedirectResponse
    {
        $company = $this->companyFor($request);

        $this->profileService->update($company, $request->validated(), $request->bagian());

        return redirect()
            ->route('perusahaan.profil', $request->bagian() === 'profil' ? ['langkah' => 2] : [])
            ->with('status', 'Profil perusahaan berhasil disimpan.');
    }

    /**
     * Mengajukan (atau mengajukan ulang) verifikasi NIB.
     */
    public function ajukanVerifikasi(SubmitCompanyVerificationRequest $request): RedirectResponse
    {
        $company = $this->companyFor($request);

        if (! $company->statusVerifikasi()->dapatDiubah()) {
            return $this->kembaliDenganGalat('Verifikasi sudah diajukan dan sedang diproses.');
        }

        $this->profileService->submitVerification($company, $request->validated());

        return redirect()
            ->route('perusahaan.profil')
            ->with('status', 'Pengajuan verifikasi dikirim. Data akan dicek admin portal.');
    }

    /**
     * Perusahaan milik akun HRD yang sedang login.
     */
    private function companyFor(Request $request): Perusahaan
    {
        /** @var User $user */
        $user = $request->user();

        return $this->profileService->companyFor($user);
    }

    /**
     * Mengembalikan pengguna ke halaman profil dengan pesan galat.
     */
    private function kembaliDenganGalat(string $pesan): RedirectResponse
    {
        return redirect()
            ->route('perusahaan.profil')
            ->with('error', $pesan);
    }
}