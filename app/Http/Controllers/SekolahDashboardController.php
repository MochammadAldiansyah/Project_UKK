<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Sekolah\ImportSiswaRequest;
use App\Http\Requests\Sekolah\SaveKelasRequest;
use App\Http\Requests\Sekolah\StoreSiswaRequest;
use App\Http\Requests\Sekolah\UpdateKelasRequest;
use App\Http\Requests\Sekolah\UpdatePembimbingRequest;
use App\Http\Requests\Sekolah\UpdateSiswaRequest;
use App\Models\Kelas;
use App\Models\User;
use App\Services\SekolahDashboardService;
use App\Services\SekolahKelasService;
use App\Services\SekolahSiswaImportService;
use App\Services\SekolahSiswaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class SekolahDashboardController
 *
 * Menangani halaman role Sekolah: dashboard (empat kartu ringkasan, aktivitas
 * hari ini, grafik kehadiran, penempatan PKL), Kelola Kelas beserta penambahan
 * kelas, detail satu kelas, serta Surat Pengantar.
 *
 * Tiga service dipakai sesuai tugasnya: `SekolahDashboardService` menyusun angka
 * ringkasan siswa, `SekolahKelasService` mengurus data induk kelas beserta
 * pembimbingnya, dan `SekolahSiswaService` mengurus siswa di dalam satu kelas.
 */
class SekolahDashboardController extends Controller
{
    public function __construct(
        private readonly SekolahDashboardService $dashboardService,
        private readonly SekolahKelasService $kelasService,
        private readonly SekolahSiswaService $siswaService,
        private readonly SekolahSiswaImportService $importService
    ) {}

    /**
     * Dashboard sekolah: empat kartu ringkasan, aktivitas hari ini, grafik
     * kehadiran minggu berjalan, dan penempatan PKL siswa.
     */
    public function index(): View
    {
        return view('dashboard.sekolah.index', [
            'ringkasan' => $this->dashboardService->ringkasan(),
            'aktivitas' => $this->dashboardService->aktivitasHariIni(),
            'grafikKehadiran' => $this->dashboardService->grafikKehadiran(),
            'penempatan' => $this->dashboardService->penempatan(),
        ]);
    }

    /**
     * Kelola Kelas: daftar kelas yang dikelola sekolah, lengkap dengan
     * pencarian dan penyaringan tingkat.
     */
    public function kelasIndex(Request $request): View
    {
        return view('dashboard.sekolah.kelas', [
            'ringkasan' => $this->dashboardService->ringkasan(),
            'kelas' => $this->kelasService->daftar(
                perPage: 15,
                tingkat: $request->string('tingkat')->toString() ?: null,
                cari: $request->string('cari')->toString() ?: null,
            ),
            'filter' => [
                'tingkat' => $request->string('tingkat')->toString(),
                'cari' => $request->string('cari')->toString(),
            ],
        ]);
    }

    /**
     * Menyimpan kelas baru beserta akun guru pembimbingnya.
     *
     * `SaveKelasRequest` sudah memastikan hanya role sekolah yang sampai ke sini.
     */
    public function kelasStore(SaveKelasRequest $request): RedirectResponse
    {
        $this->kelasService->simpan($request->validated());

        return redirect()
            ->route('sekolah.kelas')
            ->with('berhasil', 'Kelas baru berhasil ditambahkan.');
    }

    /**
     * Menyimpan perubahan popup "Edit Detail Kelas".
     */
    public function kelasUpdate(UpdateKelasRequest $request, Kelas $kelas): RedirectResponse
    {
        $this->kelasService->ubah($kelas, $request->validated());

        return $this->kembaliKeDetail($kelas, 'Data kelas berhasil diperbarui.');
    }

    /**
     * Menyimpan perubahan popup "Ganti Pembimbing" dan "Edit Detail Pembimbing".
     */
    public function pembimbingUpdate(UpdatePembimbingRequest $request, Kelas $kelas): RedirectResponse
    {
        $this->kelasService->ubahPembimbing($kelas, $request->validated());

        return $this->kembaliKeDetail($kelas, 'Data pembimbing berhasil diperbarui.');
    }

    /**
     * Popup "Tambah Siswa": membuat akun siswa dan menempatkannya di kelas ini.
     */
    public function siswaStore(StoreSiswaRequest $request, Kelas $kelas): RedirectResponse
    {
        $siswa = $this->siswaService->tambah($kelas, $request->validated());

        return $this->kembaliKeDetail($kelas, "Siswa {$siswa->name} berhasil ditambahkan dengan akun {$siswa->email}.");
    }

    /**
     * Menyimpan perubahan popup "Edit Siswa".
     */
    public function siswaUpdate(UpdateSiswaRequest $request, Kelas $kelas, User $siswa): RedirectResponse
    {
        $this->pastikanSiswaKelas($kelas, $siswa);

        $this->siswaService->ubah($siswa, $kelas, $request->validated());

        return $this->kembaliKeDetail($kelas, 'Data siswa berhasil diperbarui.');
    }

    /**
     * Menghapus siswa setelah dikonfirmasi pada popup hapus.
     */
    public function siswaDestroy(Kelas $kelas, User $siswa): RedirectResponse
    {
        $this->pastikanSiswaKelas($kelas, $siswa);

        $this->siswaService->hapus($siswa);

        return $this->kembaliKeDetail($kelas, "Siswa {$siswa->name} berhasil dihapus.");
    }

    /**
     * Mengatur ulang kata sandi akun siswa menjadi kata sandi awal kelasnya.
     *
     * Aksi ini mengubah kredensial login. Persetujuan sekolah dikirim lewat
     * isian `konfirmasi` pada form reset sandi (kini isian tersembunyi, karena
     * desain modalnya tidak lagi memuat kotak centang).
     */
    public function siswaResetSandi(Request $request, Kelas $kelas, User $siswa): RedirectResponse
    {
        $this->pastikanSiswaKelas($kelas, $siswa);

        $request->validate(
            ['konfirmasi' => ['accepted']],
            ['konfirmasi.accepted' => 'Formulir reset sandi tidak sah.']
        );

        $this->siswaService->resetSandi($siswa, $kelas);

        return $this->kembaliKeDetail(
            $kelas,
            "Kata sandi {$siswa->name} diatur ulang. Sandi awalnya sama dengan kata sandi kelas ini."
        );
    }

    /**
     * Data popup "Detail Siswa" dalam bentuk JSON.
     *
     * Datanya diambil dari sumber yang sama dengan halaman Profil Siswa, sehingga
     * yang dilihat sekolah selalu sama dengan yang diisi siswanya.
     */
    public function siswaDetail(Kelas $kelas, User $siswa): JsonResponse
    {
        $this->pastikanSiswaKelas($kelas, $siswa);

        return response()->json($this->siswaService->detail($siswa));
    }

    /**
     * Kembali ke halaman Detail Kelas dengan pesan berhasil.
     */
    private function kembaliKeDetail(Kelas $kelas, string $pesan): RedirectResponse
    {
        return redirect()
            ->route('sekolah.kelas.detail', $kelas)
            ->with('berhasil', $pesan);
    }

    /**
     * Menolak siswa yang bukan anggota kelas pada URL.
     *
     * Tanpa pemeriksaan ini, id siswa mana pun bisa ditempelkan ke alamat kelas
     * lain sehingga satu kelas dapat mengubah atau menghapus siswa kelas lain.
     * Siswa yang tidak punya baris profil dianggap bukan anggota kelas mana pun.
     */
    private function pastikanSiswaKelas(Kelas $kelas, User $siswa): void
    {
        abort_unless($siswa->siswaProfile?->kelas === $kelas->nama, 404);
    }

    /**
     * Import siswa dari berkas CSV/XLSX yang dipilih pada tombol "Tambah Siswa
     * (File Excel)".
     *
     * Satu langkah: berkas diperiksa baris demi baris, baris yang valid langsung
     * disimpan, dan baris yang tidak valid dicatat untuk ditampilkan pada area
     * hasil di halaman. Tidak ada konfirmasi perantara — sama seperti mengisi
     * data lewat form lalu menyimpan.
     */
    public function siswaImport(ImportSiswaRequest $request, Kelas $kelas): RedirectResponse
    {
        $baris = $this->importService->baca($request->file('berkas'), $kelas);

        $berhasil = $this->importService->simpan($baris, $kelas);

        $gagal = array_values(array_filter(
            $baris,
            fn (array $baris): bool => $baris['status'] !== 'valid'
        ));

        $redirect = redirect()
            ->route('sekolah.kelas.detail', $kelas)
            ->with('import_hasil', [
                'berhasil' => $berhasil,
                'tidak_valid' => count($gagal),
                'gagal' => $gagal,
            ]);

        if ($berhasil === 0 && $gagal === []) {
            return $redirect->with('galat', 'Berkas tidak berisi data siswa yang dapat dibaca.');
        }

        if ($berhasil === 0) {
            return $redirect->with('galat', 'Tidak ada siswa yang disimpan. Semua baris tidak valid — lihat rinciannya di bawah.');
        }

        return $redirect->with('berhasil', "{$berhasil} siswa berhasil diimpor ke kelas ini.");
    }

    /**
     * Pratinjau email akun siswa dari nama yang sedang diketik.
     *
     * Sama seperti email pembimbing, aturannya hanya ada di server
     * (`EmailSiswa`) supaya alamat pada form tidak mungkin berbeda dengan yang
     * benar-benar tersimpan — termasuk tambahan angka bila sudah terpakai.
     */
    public function emailSiswa(Request $request): JsonResponse
    {
        $nama = $request->string('nama')->toString();

        return response()->json([
            'email' => trim($nama) === '' ? '' : $this->siswaService->emailTersedia($nama),
        ]);
    }

    /**
     * Pratinjau email guru pembimbing dari nama yang sedang diketik.
     *
     * Email dibuat di server, bukan di JavaScript, supaya aturan penamaannya
     * hanya ada di satu tempat (`EmailPembimbing`). Alamat yang tampil di form
     * karena itu selalu sama dengan yang benar-benar tersimpan saat disimpan —
     * termasuk tambahan angka bila nama panggilannya sudah dipakai kelas lain.
     */
    public function emailPembimbing(Request $request): JsonResponse
    {
        $nama = $request->string('wali_nama')->toString();

        return response()->json([
            'email' => $this->kelasService->emailTersedia($nama),
        ]);
    }

    /**
     * Detail satu kelas: kartu informasi kelas, kartu pembimbing, tiga kartu
     * statistik, dan tabel siswanya.
     */
    public function kelas(Request $request, Kelas $kelas): View
    {
        $status = $request->string('status')->toString();
        $cari = $request->string('cari')->toString();

        $detail = $this->dashboardService->detailKelas($kelas, $status, $cari);

        return view('dashboard.sekolah.kelas-detail', [
            'kelas' => $kelas,
            'statistik' => $detail['statistik'],
            'siswa' => $detail['siswa'],
            'filter' => [
                'status' => $status,
                'cari' => $cari,
            ],
        ]);
    }

    /**
     * Surat Pengantar: siswa yang sudah punya mitra PKL, karena surat pengantar
     * ditujukan untuk siswa yang sudah ditempatkan.
     */
    public function suratPengantar(): View
    {
        return view('dashboard.sekolah.surat-pengantar', [
            'siswa' => $this->dashboardService->siswaSiapSurat(),
        ]);
    }
}