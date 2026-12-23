<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\PengajuanStatus;
use App\Models\Absensi;
use App\Models\Jurnal;
use App\Models\Kelas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Class SekolahDashboardService
 *
 * Menyusun angka untuk halaman role Sekolah dari tabel yang sudah ada. Dua
 * sumber datanya:
 *
 * - `users` ber-role siswa : sumber jumlah siswa, sehingga siswa yang belum
 *                            punya baris profil tetap terhitung.
 * - `siswa_profiles`       : sumber kelas, wali kelas, dan status mitra.
 *
 * Dashboard juga memuat aktivitas hari ini (`absensis`, `jurnals`), grafik
 * kehadiran minggu berjalan, dan sebaran penempatan PKL siswa.
 *
 * "Belum punya mitra" berarti siswa belum punya perusahaan PKL
 * (`siswa_profiles.perusahaan_id` masih kosong) — bukan status pengajuan.
 */
class SekolahDashboardService
{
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
     * Ringkasan aktivitas siswa hari ini untuk kartu "Aktivitas Siswa Hari ini".
     *
     * Jumlah siswa yang sudah punya mitra tidak diulang di sini — kartu yang
     * sama memakai `ringkasan()['sudah_mitra']`.
     *
     * @return array{tanggal: string, hadir: int, jurnal: int}
     */
    public function aktivitasHariIni(): array
    {
        $hariIni = now()->startOfDay();

        return [
            'tanggal' => $hariIni->copy()->locale('id')->translatedFormat('l, d F Y'),
            'hadir' => Absensi::query()
                ->whereDate('tanggal', $hariIni->toDateString())
                ->where('status', AttendanceStatus::Hadir->value)
                ->count(),
            'jurnal' => Jurnal::query()
                ->whereDate('tanggal', $hariIni->toDateString())
                ->count(),
        ];
    }

    /**
     * Grafik kehadiran per hari pada minggu berjalan (Senin–Sabtu), beserta
     * nilai maksimum untuk skala sumbu Y.
     *
     * @return array{
     *     minggu: int,
     *     bulan: string,
     *     maks: int,
     *     hari: list<array{label: string, hadir: int, izin: int, alpha: int}>
     * }
     */
    public function grafikKehadiran(): array
    {
        $senin = now()->startOfWeek(Carbon::MONDAY);
        $namaHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        $agregat = Absensi::query()
            ->whereBetween('tanggal', [$senin->toDateString(), $senin->copy()->addDays(5)->toDateString()])
            // Alias `tanggal_hari` (bukan `tanggal`) supaya tidak di-cast menjadi
            // Carbon oleh model — nilainya dipakai sebagai kunci string.
            ->selectRaw('DATE(tanggal) as tanggal_hari')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as hadir', [AttendanceStatus::Hadir->value])
            ->selectRaw(
                'SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END) as izin',
                AttendanceStatus::excusedValues()
            )
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as alpha', [AttendanceStatus::Alpha->value])
            ->groupBy(DB::raw('DATE(tanggal)'))
            ->get()
            ->keyBy('tanggal_hari');

        $hari = [];
        $maks = 0;

        foreach ($namaHari as $offset => $label) {
            $tanggal = $senin->copy()->addDays($offset)->toDateString();
            $baris = $agregat->get($tanggal);

            $hadir = (int) ($baris->hadir ?? 0);
            $izin = (int) ($baris->izin ?? 0);
            $alpha = (int) ($baris->alpha ?? 0);

            $maks = max($maks, $hadir, $izin, $alpha);

            $hari[] = [
                'label' => $label,
                'hadir' => $hadir,
                'izin' => $izin,
                'alpha' => $alpha,
            ];
        }

        return [
            'minggu' => (int) ceil($senin->day / 7),
            'bulan' => $senin->copy()->locale('id')->translatedFormat('F Y'),
            'maks' => $maks,
            'hari' => $hari,
        ];
    }

    /**
     * Sebaran penempatan PKL siswa untuk diagram "Penempatan PKL Siswa".
     *
     * Tiga kelompok yang saling melengkapi: sudah punya mitra, masih menunggu
     * pengajuan (pending), dan belum mengajukan.
     *
     * @return array{punya_mitra: int, dalam_pengajuan: int, belum_mengajukan: int, total: int}
     */
    public function penempatan(): array
    {
        $total = $this->siswa()->count();
        $punyaMitra = $this->siswa()->whereNotNull('sp.perusahaan_id')->count();

        $dalamPengajuan = $this->siswa()
            ->whereNull('sp.perusahaan_id')
            ->whereExists(function ($q): void {
                $q->select(DB::raw(1))
                    ->from('pengajuans as p')
                    ->whereColumn('p.user_id', 'users.id')
                    ->where('p.status', PengajuanStatus::Pending->value);
            })
            ->count();

        return [
            'punya_mitra' => $punyaMitra,
            'dalam_pengajuan' => $dalamPengajuan,
            'belum_mengajukan' => max(0, $total - $punyaMitra - $dalamPengajuan),
            'total' => $total,
        ];
    }

    /**
     * Seluruh data halaman Detail Kelas: angka tiga kartu statistik dan daftar
     * siswanya.
     *
     * Statistik dihitung dari **seluruh** siswa kelas, bukan dari hasil
     * pencarian: angkanya menggambarkan keadaan kelas, sehingga menyaring tabel
     * tidak boleh mengubahnya. `$status` dan `$cari` hanya menyaring tabelnya.
     *
     * Statistik memakai satu query agregat, bukan tiga kali `count()`, karena
     * ketiganya berasal dari himpunan siswa yang sama.
     *
     * @return array{
     *     statistik: array{total_siswa: int, sudah_mitra: int, belum_mitra: int},
     *     siswa: LengthAwarePaginator<int, array<string, mixed>>
     * }
     */
    public function detailKelas(Kelas $kelas, ?string $status = null, ?string $cari = null, int $perPage = 10): array
    {
        $agregat = $this->siswa()
            ->where('sp.kelas', $kelas->nama)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN sp.perusahaan_id IS NULL THEN 0 ELSE 1 END) as sudah_mitra')
            ->first();

        $total = (int) ($agregat->total ?? 0);
        $sudahMitra = (int) ($agregat->sudah_mitra ?? 0);

        $query = $this->siswa()
            ->select(['users.id', 'users.name', 'users.email', 'sp.nisn', 'sp.perusahaan_id'])
            ->where('sp.kelas', $kelas->nama)
            ->when(filled($cari), fn (Builder $q) => $q->where(fn (Builder $dalam) => $dalam
                ->where('users.name', 'like', '%' . $cari . '%')
                ->orWhere('sp.nisn', 'like', '%' . $cari . '%')
                ->orWhere('users.email', 'like', '%' . $cari . '%')))
            ->when($status === 'aktif', fn (Builder $q) => $q->whereNotNull('sp.perusahaan_id'))
            ->when($status === 'belum', fn (Builder $q) => $q->whereNull('sp.perusahaan_id'))
            ->orderBy('users.name');

        $paginator = $query->paginate($perPage)->withQueryString();
        $mulai = ($paginator->currentPage() - 1) * $paginator->perPage();

        return [
            'statistik' => [
                'total_siswa' => $total,
                'sudah_mitra' => $sudahMitra,
                'belum_mitra' => max(0, $total - $sudahMitra),
            ],
            'siswa' => $paginator->through(fn (User $siswa, int $index): array => [
                'no' => $mulai + $index + 1,
                // Dipakai aksi per baris (edit, reset sandi, hapus, detail) untuk
                // menunjuk siswa yang bersangkutan.
                'id' => $siswa->id,
                'nama' => $siswa->name,
                'nisn' => $siswa->nisn,
                'email' => $siswa->email,
                'punya_mitra' => $siswa->perusahaan_id !== null,
            ]),
        ];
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