<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Siswa\UpdateStudentProfileRequest;
use App\Models\User;
use App\Services\StudentProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class SiswaProfilController
 *
 * Menampilkan dan menyimpan halaman Profil Siswa: foto profil, ringkasan data
 * akademik dari sekolah (hanya-baca), kontak & alamat, dokumen CV, dan tautan
 * portofolio.
 */
class SiswaProfilController extends Controller
{
    public function __construct(
        private readonly StudentProfileService $profileService
    ) {}

    /**
     * Menampilkan halaman Profil Siswa.
     */
    public function edit(Request $request): View
    {
        /** @var User $student */
        $student = $request->user();

        return view('dashboard.siswa.profil', $this->profileService->viewData($student));
    }

    /**
     * Menyimpan perubahan profil lalu kembali ke halaman profil.
     *
     * Redirect biasa (bukan kembali ke form isian lama) sengaja dipakai supaya
     * halaman sesudah simpan menampilkan data baru beserta centang dan bar
     * kelengkapan yang sudah diperbarui — sesuai keadaan "sudah diisi" pada desain.
     */
    public function update(UpdateStudentProfileRequest $request): RedirectResponse
    {
        /** @var User $student */
        $student = $request->user();

        $this->profileService->update($student, $request->validated());

        return redirect()
            ->route('dashboard.siswa.profil')
            ->with('status', 'Profil berhasil disimpan.');
    }
}