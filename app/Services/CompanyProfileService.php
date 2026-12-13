<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\VerificationStatus;
use App\Models\Perusahaan;
use App\Models\User;
use App\Support\CompanyProfileCompleteness;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Class CompanyProfileService
 *
 * Menyimpan Profil Perusahaan (identitas, kontak & alamat, penanggung jawab PKL)
 * serta pengajuan verifikasi NIB, dan menyusun data tampilan untuk halaman
 * Profil Perusahaan maupun ringkasannya.
 *
 * Berkas pengganti selalu disimpan lebih dulu, baru berkas lama dihapus, supaya
 * kegagalan di tengah proses tidak meninggalkan perusahaan tanpa logo/dokumen.
 */
class CompanyProfileService
{
    /** Disk penyimpanan logo & dokumen verifikasi. */
    private const DISK = 'public';

    /** Folder logo perusahaan. */
    private const LOGO_DIR = 'perusahaan/logo';

    /** Folder dokumen NIB. */
    private const DOKUMEN_DIR = 'perusahaan/nib';

    /**
     * Isian per bagian kartu. Dipakai untuk membatasi kolom yang ditulis saat
     * hanya satu kartu yang diedit.
     *
     * @var array<string, list<string>>
     */
    private const FIELD_BAGIAN = [
        'identitas' => ['nama', 'industri', 'deskripsi', 'didirikan', 'ukuran'],
        'kontak' => [
            'alamat', 'kota', 'provinsi', 'kode_pos', 'telepon', 'email',
            'situs', 'latitude', 'longitude',
        ],
        'pj' => ['pj_nama', 'pj_jabatan', 'pj_hp', 'pj_email'],
    ];

    /**
     * Perusahaan milik akun HRD yang sedang login.
     *
     * Akun perusahaan yang dibuat sebelum data perusahaannya ada tetap dapat
     * membuka halaman profil: baris perusahaan dibuatkan sekali di sini agar
     * form tidak pernah menerima null. Nama diisi dari nama akun sebagai nilai
     * awal yang bisa langsung diubah pengguna.
     */
    public function companyFor(User $manager): Perusahaan
    {
        $company = $manager->perusahaan()->first();

        if ($company !== null) {
            return $company;
        }

        return $manager->perusahaan()->create([
            'nama' => $manager->name,
            // Hanya perusahaan pertama yang menjadi acuan jadwal default
            // aplikasi; perusahaan berikutnya tidak boleh menggeser acuan itu.
            'is_default' => Perusahaan::query()->doesntExist(),
            // Ditetapkan eksplisit: default kolom baru berlaku saat baris dibaca
            // ulang, sedangkan objek hasil create() belum membawanya.
            'status_verifikasi' => VerificationStatus::Belum,
        ]);
    }

    /**
     * Menyimpan satu bagian kartu (atau seluruh kartu bila `$bagian` = "profil").
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Perusahaan $company, array $data, string $bagian = 'profil'): Perusahaan
    {
        return DB::transaction(function () use ($company, $data, $bagian): Perusahaan {
            $logoLama = $company->logo;

            if (($data['logo'] ?? null) instanceof UploadedFile) {
                $company->logo = $data['logo']->store(self::LOGO_DIR, self::DISK);
            }

            $field = self::FIELD_BAGIAN[$bagian] ?? array_merge(...array_values(self::FIELD_BAGIAN));

            foreach ($field as $kolom) {
                if (! array_key_exists($kolom, $data)) {
                    continue;
                }

                $company->{$kolom} = in_array($kolom, ['latitude', 'longitude'], true)
                    ? $this->floatOrNull($data[$kolom])
                    : $this->nullIfBlank($data[$kolom]);
            }

            $company->save();

            if ($company->logo !== $logoLama) {
                $this->deleteFile($logoLama);
            }

            return $company->fresh() ?? $company;
        });
    }

    /**
     * Mengajukan verifikasi NIB. Status selalu kembali ke Menunggu karena
     * keputusan sebelumnya tidak lagi berlaku untuk data yang baru dikirim.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitVerification(Perusahaan $company, array $data): Perusahaan
    {
        return DB::transaction(function () use ($company, $data): Perusahaan {
            $dokumenLama = $company->dokumen_nib;

            if (($data['dokumen_nib'] ?? null) instanceof UploadedFile) {
                $company->dokumen_nib = $data['dokumen_nib']->store(self::DOKUMEN_DIR, self::DISK);
            }

            $company->nib = $data['nib'];
            $company->bentuk_usaha = $data['bentuk_usaha'];
            $company->status_verifikasi = VerificationStatus::Menunggu;
            // Alasan penolakan lama tidak relevan lagi setelah diajukan ulang.
            $company->catatan_verifikasi = null;
            $company->verified_at = null;
            $company->save();

            if ($company->dokumen_nib !== $dokumenLama) {
                $this->deleteFile($dokumenLama);
            }

            return $company->fresh() ?? $company;
        });
    }

    /**
     * Menetapkan hasil pengecekan admin.
     */
    public function decide(Perusahaan $company, VerificationStatus $status, ?string $catatan = null): Perusahaan
    {
        $company->status_verifikasi = $status;
        $company->verified_at = $status === VerificationStatus::Terverifikasi ? now() : null;
        $company->catatan_verifikasi = $status === VerificationStatus::Ditolak
            ? $this->nullIfBlank($catatan)
            : null;
        $company->save();

        return $company;
    }

    /**
     * Data halaman Profil Perusahaan.
     *
     * @return array<string, mixed>
     */
    public function viewData(Perusahaan $company): array
    {
        return [
            'perusahaan' => $this->formatProfile($company),
            'kelengkapan' => [
                'persen' => CompanyProfileCompleteness::percent($company),
                'items' => CompanyProfileCompleteness::items($company),
            ],
        ];
    }

    /**
     * Data perusahaan dalam bentuk array siap pakai di Blade.
     *
     * @return array<string, mixed>
     */
    public function formatProfile(Perusahaan $company): array
    {
        return [
            'id' => $company->id,
            'nama' => $company->nama,
            'inisial' => $company->inisial(),
            'logo' => $company->logoUrl(),
            'industri' => $company->industri,
            'deskripsi' => $company->deskripsi,
            'didirikan' => $company->didirikan,
            'ukuran' => $company->ukuran,
            'alamat' => $company->alamat,
            'kota' => $company->kota,
            'provinsi' => $company->provinsi,
            'kode_pos' => $company->kode_pos,
            'telepon' => $company->telepon,
            'email' => $company->email,
            'situs' => $company->situs,
            'latitude' => $company->latitude,
            'longitude' => $company->longitude,
            'alamat_lengkap' => $company->alamatLengkap(),
            'pj_nama' => $company->pj_nama,
            'pj_jabatan' => $company->pj_jabatan,
            'pj_hp' => $company->pj_hp,
            'pj_email' => $company->pj_email,
            'nib' => $company->nib,
            'bentuk_usaha' => $company->bentuk_usaha,
            'dokumen_nib_url' => $company->dokumenNibUrl(),
            // Status lewat accessor: baris lama bisa bernilai null di database.
            'status' => $company->statusVerifikasi(),
            'verified_at' => $company->verified_at,
            'catatan_verifikasi' => $company->catatan_verifikasi,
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

    /**
     * Mengubah koordinat menjadi float, atau null bila belum diatur.
     */
    private function floatOrNull(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }
}