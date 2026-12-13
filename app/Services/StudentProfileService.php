<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Support\StudentProfileCompleteness;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Class StudentProfileService
 *
 * Menyimpan data profil yang diisi siswa sendiri (foto, nomor HP, alamat, email,
 * CV, portofolio) serta menyusun data profil untuk halaman siswa dan modal
 * Detail Kandidat perusahaan.
 *
 * Data akademik tidak pernah diubah di sini: nilainya milik sekolah.
 */
class StudentProfileService
{
    /** Disk penyimpanan foto profil dan CV. */
    private const DISK = 'public';

    /** Folder penyimpanan foto profil siswa. */
    private const FOTO_DIR = 'profil/foto';

    /** Folder penyimpanan berkas CV siswa. */
    private const CV_DIR = 'profil/cv';

    /**
     * Menyimpan perubahan profil siswa.
     *
     * Berkas lama dihapus setelah berkas baru tersimpan dan transaksi berhasil,
     * supaya kegagalan di tengah jalan tidak meninggalkan profil tanpa foto.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $student, array $data): User
    {
        // Profil selalu ada: akun yang dibuat admin bisa saja belum punya baris
        // profil, dan tanpa ini penyimpanan gagal tanpa pesan yang jelas.
        $profile = $student->siswaProfile()->firstOrCreate(['user_id' => $student->id]);

        return DB::transaction(function () use ($student, $profile, $data): User {
            $fotoLama = $student->avatar;
            $cvLama = $profile->cv_path;

            if (($data['foto'] ?? null) instanceof UploadedFile) {
                $student->avatar = $data['foto']->store(self::FOTO_DIR, self::DISK);
            }

            $student->email = $data['email'];
            // Email berubah berarti verifikasi lama tidak lagi mewakili alamat ini.
            if ($student->isDirty('email')) {
                $student->email_verified_at = null;
            }
            $student->save();

            if (($data['cv'] ?? null) instanceof UploadedFile) {
                $profile->cv_path = $data['cv']->store(self::CV_DIR, self::DISK);
            }

            $profile->fill([
                'no_hp' => $this->nullIfBlank($data['no_hp'] ?? null),
                'alamat' => $this->nullIfBlank($data['alamat'] ?? null),
                'portofolio' => $this->nullIfBlank($data['portofolio'] ?? null),
            ]);
            $profile->save();

            // Berkas pengganti sudah tersimpan permanen; yang lama aman dihapus.
            if ($student->avatar !== $fotoLama) {
                $this->deleteFile($fotoLama);
            }

            if ($profile->cv_path !== $cvLama) {
                $this->deleteFile($cvLama);
            }

            return $student->fresh('siswaProfile') ?? $student;
        });
    }

    /**
     * Data halaman Profil Siswa.
     *
     * @return array<string, mixed>
     */
    public function viewData(User $student): array
    {
        // `load` (bukan `loadMissing`) supaya halaman selalu membaca profil
        // terbaru sesudah disimpan, bukan relasi lama yang masih tersimpan di model.
        $student->load('siswaProfile');
        $profile = $student->siswaProfile;

        return [
            'siswa' => [
                'nama' => $student->name,
                'inisial' => $student->initials(),
                'foto' => $student->avatarUrl(),
                'email' => $student->email,
                'nisn' => $profile?->nisn,
                'kelas' => $profile?->kelas,
                'sekolah' => $profile?->sekolah,
                'kompetensi' => $profile?->divisi,
                'pembimbing_sekolah' => $profile?->pembimbing_sekolah,
                'pembimbing_sekolah_hp' => $profile?->pembimbing_sekolah_hp,
                'no_hp' => $profile?->no_hp,
                'alamat' => $profile?->alamat,
                'cv_url' => $profile?->cvUrl(),
                'cv_nama' => $profile?->cvFilename(),
                'portofolio' => $profile?->portofolioUrl(),
            ],
            'kelengkapan' => [
                'persen' => StudentProfileCompleteness::percent($student),
                'items' => StudentProfileCompleteness::items($student),
            ],
            // Status centang pada judul kartu Kontak & Alamat dan Dokumen.
            'kartu' => StudentProfileCompleteness::cardCompletion($student),
        ];
    }

    /**
     * Data profil kandidat untuk modal Detail Kandidat di halaman Pengajuan PKL
     * perusahaan, sehingga HRD dapat melihat hasil pengisian profil siswa
     * sebelum memutuskan menerima atau menolak.
     *
     * @return array<string, mixed>
     */
    public function candidateData(User $student): array
    {
        $student->load('siswaProfile');
        $profile = $student->siswaProfile;

        return [
            'nama' => $student->name,
            'inisial' => $student->initials(),
            'foto' => $student->avatarUrl(),
            'nisn' => $profile?->nisn,
            'kelas' => $profile?->kelas,
            'sekolah' => $profile?->sekolah,
            'kompetensi' => $profile?->divisi,
            'no_hp' => $profile?->no_hp,
            'alamat' => $profile?->alamat,
            'email' => $student->email,
            'pembimbing_sekolah' => $profile?->pembimbing_sekolah,
            'pembimbing_sekolah_hp' => $profile?->pembimbing_sekolah_hp,
            'cv_url' => $profile?->cvUrl(),
            'cv_nama' => $profile?->cvFilename(),
            'portofolio' => $profile?->portofolioUrl(),
            'kelengkapan_persen' => StudentProfileCompleteness::percent($student),
            'kelengkapan' => StudentProfileCompleteness::items($student),
        ];
    }

    /**
     * Menghapus berkas lama dari disk publik bila memang ada.
     */
    private function deleteFile(?string $path): void
    {
        if ($path === null || trim($path) === '') {
            return;
        }

        Storage::disk(self::DISK)->delete($path);
    }

    /**
     * Mengubah string kosong menjadi null agar kolom opsional tetap bersih.
     */
    private function nullIfBlank(mixed $value): ?string
    {
        $string = trim((string) ($value ?? ''));

        return $string !== '' ? $string : null;
    }
}