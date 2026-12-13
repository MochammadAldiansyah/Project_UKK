<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Class SekolahDashboardService
 *
 * Menyusun data halaman role Sekolah dari tabel yang sudah ada — tidak ada tabel
 * maupun endpoint baru. Dua sumber datanya:
 *
 * - `users` ber-role siswa : sumber jumlah siswa, sehingga siswa yang belum
 *                            punya baris profil tetap terhitung.
 * - `siswa_profiles`       : sumber kelas, wali kelas, dan status mitra.
 *
 * "Ringkasan Kelas" dikelompokkan dari kolom `siswa_profiles.kelas` yang sudah
 * dipakai aplikasi. Sekolah belum punya tabel kelas tersendiri, sehingga wali
 * kelas diambil dari `pembimbing_sekolah` milik siswa di kelas tersebut.
 */
class SekolahDashboardService
{
    /** Jumlah baris kelas per halaman pada tabel Ringkasan Kelas. */
    public const PER_PAGE = 10;

    /** Label untuk siswa yang belum memiliki kelas pada profilnya. */
    public const KELAS_KOSONG = 'Belum Ada Kelas';

    /**
     * Ringkasan empat kartu dashboard.
     *
     * @return array{total_siswa: int, jumlah_kelas: int, sudah_mitra: int, belum_mitra: int}
     */
    public function ringkasan(): array
    {
        $totalSiswa = $this->siswa()->count();

        $jumlahKelas = $this->siswa()
            ->whereNotNull('sp.kelas')
            ->where('sp.kelas', '!=', '')
            ->distinct()
            ->count('sp.kelas');

        // Status mitra mengikuti kolom yang dipakai aplikasi saat pengajuan
        // diterima/ditolak: `siswa_profiles.perusahaan_id`.
        $sudahMitra = $this->siswa()->whereNotNull('sp.perusahaan_id')->count();

        return [
            'total_siswa' => $totalSiswa,
            'jumlah_kelas' => $jumlahKelas,
            'sudah_mitra' => $sudahMitra,
            'belum_mitra' => max(0, $totalSiswa - $sudahMitra),
        ];
    }

    /**
     * Ringkasan per kelas beserta jumlah siswa dan status mitranya.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function ringkasanKelas(int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        $paginator = $this->siswa()
            ->selectRaw('COALESCE(NULLIF(TRIM(sp.kelas), \'\'), ?) as kelas', [self::KELAS_KOSONG])
            ->selectRaw('MAX(sp.pembimbing_sekolah) as pembimbing')
            ->selectRaw('COUNT(*) as jumlah_siswa')
            ->selectRaw('SUM(CASE WHEN sp.perusahaan_id IS NULL THEN 0 ELSE 1 END) as sudah_mitra')
            ->groupBy('kelas')
            ->orderBy('kelas')
            ->paginate($perPage, pageName: 'kelas_page')
            ->withQueryString();

        $mulai = ($paginator->currentPage() - 1) * $paginator->perPage();

        return $paginator->through(fn (object $baris, int $index): array => [
            'no' => $mulai + $index + 1,
            'kelas' => $baris->kelas,
            'pembimbing' => $baris->pembimbing,
            'jumlah_siswa' => (int) $baris->jumlah_siswa,
            'sudah_mitra' => (int) $baris->sudah_mitra,
            'belum_mitra' => (int) $baris->jumlah_siswa - (int) $baris->sudah_mitra,
        ]);
    }

    /**
     * Daftar siswa pada satu kelas.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function siswaKelas(string $kelas, int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->siswa()->select([
            'users.id',
            'users.name',
            'sp.nisn',
            'sp.pembimbing_sekolah',
            'sp.perusahaan_id',
        ])->orderBy('users.name');

        // "Belum Ada Kelas" adalah label tampilan, bukan nilai tersimpan.
        if ($kelas === self::KELAS_KOSONG) {
            $query->where(fn (Builder $q) => $q->whereNull('sp.kelas')->orWhere('sp.kelas', ''));
        } else {
            $query->where('sp.kelas', $kelas);
        }

        $paginator = $query->paginate($perPage);
        $mulai = ($paginator->currentPage() - 1) * $paginator->perPage();

        return $paginator->through(fn (User $siswa, int $index): array => [
            'no' => $mulai + $index + 1,
            'nama' => $siswa->name,
            'nisn' => $siswa->nisn,
            'pembimbing' => $siswa->pembimbing_sekolah,
            'punya_mitra' => $siswa->perusahaan_id !== null,
        ]);
    }

    /**
     * Siswa yang sudah punya mitra PKL — dasar halaman Surat Pengantar, karena
     * surat pengantar PKL ditujukan untuk siswa yang sudah ditempatkan.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function siswaSiapSurat(int $perPage = 15): LengthAwarePaginator
    {
        // Memakai relasi yang sudah ada (`siswaProfile`, `activePlacement`)
        // alih-alih JOIN manual: satu siswa hanya menghasilkan satu baris,
        // meski ia punya lebih dari satu catatan penempatan.
        $paginator = User::query()
            ->role('siswa')
            ->whereHas('siswaProfile', fn (Builder $q) => $q->whereNotNull('perusahaan_id'))
            ->with(['siswaProfile.perusahaan', 'activePlacement'])
            ->orderBy('name')
            ->paginate($perPage);

        $mulai = ($paginator->currentPage() - 1) * $paginator->perPage();

        return $paginator->through(function (User $siswa, int $index) use ($mulai): array {
            $penempatan = $siswa->activePlacement;

            return [
                'no' => $mulai + $index + 1,
                'nama' => $siswa->name,
                'nisn' => $siswa->siswaProfile?->nisn,
                'kelas' => $siswa->siswaProfile?->kelas,
                'perusahaan' => $siswa->siswaProfile?->perusahaan?->nama ?? '-',
                'periode' => $this->periode($penempatan?->tanggal_mulai, $penempatan?->tanggal_selesai),
            ];
        });
    }

    /**
     * Periode PKL dalam format "d M Y – d M Y", atau "-" bila belum ada.
     */
    private function periode(mixed $mulai, mixed $selesai): string
    {
        if ($mulai === null && $selesai === null) {
            return '-';
        }

        $format = fn (mixed $tanggal): string => $tanggal === null
            ? '-'
            : \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('d M Y');

        return $format($mulai) . ' – ' . $format($selesai);
    }

    /**
     * Query dasar siswa ber-role siswa dengan profilnya disambungkan.
     *
     * LEFT JOIN dipakai supaya siswa yang belum punya baris profil tetap muncul,
     * bukan hilang dari hitungan sekolah.
     *
     * @return Builder<User>
     */
    private function siswa(): Builder
    {
        return User::query()
            ->role('siswa')
            ->leftJoin('siswa_profiles as sp', 'sp.user_id', '=', 'users.id');
    }
}