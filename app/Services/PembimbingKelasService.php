<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Kelas;
use App\Models\User;
use App\Support\StudentProfileCompleteness;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Class PembimbingKelasService
 *
 * Menyiapkan data halaman Kelola Kelas milik role Guru Pembimbing.
 *
 * Aturan yang dijaga di sini: **satu guru hanya mengampu satu kelas**
 * (`kelas.wali_user_id` dijaga unik oleh database, lihat migrasi
 * `2026_12_18_000001_...`). Karena itu seluruh query di kelas ini berangkat dari
 * satu kelas yang diampu guru tersebut — bukan dari daftar kelas — sehingga
 * siswa kelas lain tidak mungkin ikut terbaca.
 *
 * Status kemitraan dihitung dari `siswa_profiles.perusahaan_id`, satu-satunya
 * kolom yang ditulis **hanya** ketika perusahaan menerima pengajuan
 * (`PlacementService::syncStudentProfile`). Pengajuan yang masih menunggu atau
 * ditolak tidak menyentuh kolom itu, jadi siswa tersebut tetap terhitung
 * "Belum Punya Mitra".
 */
class PembimbingKelasService
{
    /**
     * Kelas yang diampu guru ini, atau null bila belum ditugaskan.
     *
     * Guru yang belum punya kelas tetap bisa membuka halamannya: halaman
     * menampilkan keadaan kosong, bukan error.
     */
    public function kelas(User $guru): ?Kelas
    {
        return Kelas::query()->where('wali_user_id', $guru->id)->first();
    }

    /**
     * Ringkasan tiga kartu untuk kelas guru.
     *
     * Dihitung dari seluruh siswa kelas, tidak ikut tersaring oleh pencarian
     * atau filter status — angkanya menggambarkan keadaan kelas, bukan hasil
     * penyaringan tabel.
     *
     * @return array{total_siswa: int, sudah_mitra: int, belum_mitra: int}
     */
    public function ringkasan(?Kelas $kelas): array
    {
        if ($kelas === null) {
            return ['total_siswa' => 0, 'sudah_mitra' => 0, 'belum_mitra' => 0];
        }

        // Satu query agregat, bukan tiga kali count(): ketiganya berasal dari
        // himpunan siswa yang sama.
        $agregat = $this->siswa($kelas)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN sp.perusahaan_id IS NULL THEN 0 ELSE 1 END) as sudah_mitra')
            ->first();

        $total = (int) ($agregat->total ?? 0);
        $sudahMitra = (int) ($agregat->sudah_mitra ?? 0);

        return [
            'total_siswa' => $total,
            'sudah_mitra' => $sudahMitra,
            'belum_mitra' => max(0, $total - $sudahMitra),
        ];
    }

    /**
     * Daftar siswa pada kelas guru, siap dirender tabel.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function daftarSiswa(
        ?Kelas $kelas,
        ?string $cari = null,
        ?string $status = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        // Guru tanpa kelas: paginator kosong yang sah, sehingga tabel dan
        // paginasinya tetap dirender tanpa query yang mungkin salah.
        if ($kelas === null) {
            return $this->kosong($perPage);
        }

        $paginator = $this->siswa($kelas)
            // Kolom profil diambil dengan aliasnya sendiri. Tanpa alias, nama
            // `perusahaan_id`/`nisn` dibaca dari `users` yang tidak punya kolom
            // itu, sehingga status kemitraan akan selalu kosong.
            ->select([
                'users.id',
                'users.name',
                'users.email',
                'sp.nisn as nisn',
                'sp.perusahaan_id as perusahaan_id',
            ])
            ->when(filled($cari), fn (Builder $q) => $q->where(fn (Builder $dalam) => $dalam
                ->where('users.name', 'like', '%' . $cari . '%')
                ->orWhere('sp.nisn', 'like', '%' . $cari . '%')
                ->orWhere('users.email', 'like', '%' . $cari . '%')))
            ->when($status === 'aktif', fn (Builder $q) => $q->whereNotNull('sp.perusahaan_id'))
            ->when($status === 'belum', fn (Builder $q) => $q->whereNull('sp.perusahaan_id'))
            ->orderBy('users.name')
            ->paginate($perPage)
            ->withQueryString();

        $mulai = ($paginator->currentPage() - 1) * $paginator->perPage();

        return $paginator->through(fn (User $siswa, int $index): array => [
            'no' => $mulai + $index + 1,
            'id' => $siswa->id,
            'nama' => $siswa->name,
            'nisn' => $siswa->getAttribute('nisn'),
            'email' => $siswa->email,
            'punya_mitra' => $siswa->getAttribute('perusahaan_id') !== null,
        ]);
    }

    /**
     * Memastikan siswa benar-benar anggota kelas yang diampu guru ini.
     *
     * Dipakai endpoint detail siswa. Tanpa pemeriksaan ini, id siswa mana pun
     * bisa ditempelkan ke URL untuk membaca data siswa kelas lain.
     */
    public function siswaMilikGuru(User $guru, User $siswa): bool
    {
        $kelas = $this->kelas($guru);

        if ($kelas === null) {
            return false;
        }

        return $siswa->siswaProfile?->kelas === $kelas->nama;
    }

    /**
     * Isi popup Detail Siswa.
     *
     * Datanya dibaca dari sumber yang sama dengan halaman Profil Siswa, lalu
     * dilengkapi identitas kelas, guru pembimbing, dan mitra PKL bila ada.
     * Kolom yang belum diisi dibiarkan null supaya tampilan menampilkan tanda
     * kosong, bukan nilai karangan.
     *
     * @return array<string, string|null>
     */
    public function detailSiswa(User $siswa, Kelas $kelas): array
    {
        $profil = $siswa->siswaProfile;
        $perusahaan = $profil?->perusahaan;

        return [
            'nama' => $siswa->name,
            'inisial' => $siswa->initials(),
            'email' => $siswa->email,
            'avatar' => $siswa->avatarUrl(),
            'nisn' => $profil?->nisn,
            'kelas' => $profil?->kelas,
            'sekolah' => $profil?->sekolah,
            'no_hp' => $profil?->no_hp,
            'alamat' => $profil?->alamat,
            'pembimbing' => $kelas->wali_nama,

            // Mitra PKL: null bila siswa belum punya mitra aktif.
            'perusahaan' => $perusahaan?->nama,
            'perusahaan_logo' => $this->logoUrl($perusahaan?->logo),
            'perusahaan_industri' => $perusahaan?->industri,
            'perusahaan_alamat' => $perusahaan?->alamat,
            'perusahaan_kota' => $perusahaan?->kota,
            'perusahaan_provinsi' => $perusahaan?->provinsi,
            'perusahaan_kode_pos' => $perusahaan?->kode_pos,
            'perusahaan_telepon' => $perusahaan?->telepon,

            'punya_mitra' => $perusahaan !== null,
            'kelengkapan_persen' => StudentProfileCompleteness::percent($siswa),
        ];
    }

    /**
     * Query dasar siswa satu kelas: role `siswa` yang profilnya berkelas sama.
     *
     * INNER JOIN dipakai karena `sp.kelas` adalah syarat keanggotaan kelas itu
     * sendiri — tanpa baris profil, seorang siswa tidak terdaftar di kelas mana
     * pun, sehingga memang bukan anggota kelas ini. Kondisi itu sudah ditulis
     * eksplisit, jadi bentuk JOIN tidak mengubah hasilnya.
     *
     * @return Builder<User>
     */
    private function siswa(Kelas $kelas): Builder
    {
        return User::query()
            ->role('siswa')
            ->join('siswa_profiles as sp', 'sp.user_id', '=', 'users.id')
            ->where('sp.kelas', $kelas->nama);
    }

    /**
     * Paginator kosong untuk guru yang belum ditugaskan ke kelas mana pun.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function kosong(int $perPage): LengthAwarePaginator
    {
        return new \Illuminate\Pagination\LengthAwarePaginator(
            items: [],
            total: 0,
            perPage: $perPage,
            currentPage: 1,
        );
    }

    /**
     * URL logo perusahaan, bila ada.
     */
    private function logoUrl(?string $logo): ?string
    {
        $logo = trim((string) $logo);

        return $logo !== '' ? asset('storage/' . ltrim($logo, '/')) : null;
    }
}