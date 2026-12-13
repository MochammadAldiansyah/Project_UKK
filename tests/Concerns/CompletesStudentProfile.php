<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Models\User;

/**
 * Trait CompletesStudentProfile
 *
 * Melengkapi profil siswa sampai 100% pada test.
 *
 * Sejak pengajuan PKL mensyaratkan profil lengkap, setiap test yang menguji
 * alur melamar perlu siswa yang datanya utuh. Helper ini menyatukan caranya
 * agar tidak ada duplikasi di tiap berkas test.
 */
trait CompletesStudentProfile
{
    /**
     * Mengisi bagian profil yang belum terpenuhi agar kelengkapan mencapai 100%.
     *
     * Asumsi: baris `siswa_profiles` sudah berisi data akademik (nisn, kelas,
     * sekolah), sehingga yang perlu ditambah hanya foto, nomor HP, dan CV.
     */
    protected function completeStudentProfile(User $student): User
    {
        $student->update(['avatar' => 'profil/foto/foto.jpg']);

        $student->siswaProfile()->updateOrCreate(
            ['user_id' => $student->id],
            [
                'no_hp' => '08123456789',
                'cv_path' => 'profil/cv/cv.pdf',
            ]
        );

        return $student->fresh();
    }
}