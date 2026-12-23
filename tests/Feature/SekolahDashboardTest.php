<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\PengajuanStatus;
use App\Models\Absensi;
use App\Models\Jurnal;
use App\Models\Kelas;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Models\PklPlacement;
use App\Models\SiswaProfile;
use App\Models\User;
use App\Services\SekolahDashboardService;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menguji Dashboard role Sekolah: kartu ringkasan, aktivitas hari ini, grafik
 * kehadiran, penempatan PKL siswa, Kelola Kelas, paginasi, detail kelas, dan
 * Surat Pengantar.
 *
 * Daftar kelas berasal dari tabel `kelas` (data induk yang dikelola sekolah),
 * sedangkan angka siswanya dihitung dari `siswa_profiles` — keduanya dibuat di
 * sini supaya yang diuji benar-benar gabungan datanya.
 */
class SekolahDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $sekolah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->sekolah = User::factory()->create(['name' => 'Admin Sekolah']);
        $this->sekolah->assignRole('sekolah');
    }

    /**
     * Membuat satu kelas pada data induk.
     *
     * Email wali dibuat dari namanya supaya tiap kelas punya alamat unik, sama
     * seperti yang dilakukan `SekolahKelasService`.
     */
    private function buatKelas(string $nama, string $tingkat = 'Tingkat XII', string $wali = 'Hendra Wijaya'): Kelas
    {
        static $urutan = 0;
        $urutan++;

        return Kelas::query()->create([
            'nama' => $nama,
            'tingkat' => $tingkat,
            'kata_sandi' => 'rahasia123',
            'wali_nama' => $wali,
            'wali_email' => 'guru.uji' . $urutan . '@smkantartika1pkl.com',
        ]);
    }

    /**
     * Membuat satu siswa beserta profil akademiknya.
     */
    private function buatSiswa(string $nama, ?string $kelas, ?int $perusahaanId = null, ?string $wali = null): User
    {
        $siswa = User::factory()->create(['name' => $nama]);
        $siswa->assignRole('siswa');

        SiswaProfile::query()->create([
            'user_id' => $siswa->id,
            'nisn' => (string) random_int(1000000000, 9999999999),
            'kelas' => $kelas,
            'sekolah' => 'SMK Antartika 1 Sidoarjo',
            'divisi' => 'Rekayasa Perangkat Lunak',
            'perusahaan_id' => $perusahaanId,
            'pembimbing_sekolah' => $wali,
        ]);

        return $siswa;
    }

    public function test_role_sekolah_dapat_membuka_dashboard(): void
    {
        $this->actingAs($this->sekolah)
            ->get(route('sekolah.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Total Siswa')
            ->assertSee('Jumlah Kelas')
            ->assertSee('Sudah Punya Mitra')
            ->assertSee('Belum Punya Mitra')
            ->assertSee('Aktivitas Siswa Hari ini')
            ->assertSee('Grafik Kehadiran PKL')
            ->assertSee('Penempatan PKL Siswa');
    }

    public function test_role_lain_tidak_boleh_membuka_dashboard_sekolah(): void
    {
        $siswa = User::factory()->create();
        $siswa->assignRole('siswa');

        $this->actingAs($siswa)
            ->get(route('sekolah.dashboard'))
            ->assertForbidden();
    }

    /**
     * Keempat kartu memakai angka dari data nyata, bukan contoh.
     */
    public function test_kartu_ringkasan_menghitung_data_nyata(): void
    {
        $perusahaan = Perusahaan::query()->create([
            'nama' => 'PT Mitra Uji',
            'is_default' => false,
        ]);

        $this->buatSiswa('SISWA A', 'XII RPL 1', $perusahaan->id, 'Muhammad Rizal');
        $this->buatSiswa('SISWA B', 'XII RPL 1', $perusahaan->id, 'Muhammad Rizal');
        $this->buatSiswa('SISWA C', 'XII TPM 1', null, 'Hendra');

        // Siswa tanpa profil tetap terhitung pada total & belum punya mitra.
        $tanpaProfil = User::factory()->create(['name' => 'SISWA D']);
        $tanpaProfil->assignRole('siswa');

        $ringkasan = app(SekolahDashboardService::class)->ringkasan();

        $this->assertSame(4, $ringkasan['total_siswa']);
        $this->assertSame(2, $ringkasan['jumlah_kelas']);
        $this->assertSame(2, $ringkasan['sudah_mitra']);
        $this->assertSame(2, $ringkasan['belum_mitra']);
    }

    /**
     * Tabel Ringkasan Kelas (pada Kelola Kelas) menampilkan kelas dari data
     * induk beserta hitungan siswanya, dan tidak menampilkan kelas yang belum
     * dibuat.
     */
    public function test_tabel_ringkasan_menampilkan_kelas_dari_data_induk(): void
    {
        $perusahaan = Perusahaan::query()->create(['nama' => 'PT Mitra Uji', 'is_default' => false]);

        $this->buatKelas('XII RPL 1', 'Tingkat XII', 'Muhammad Rizal');
        $this->buatKelas('XII TPM 1', 'Tingkat XII', 'Hendra');

        $this->buatSiswa('SISWA A', 'XII RPL 1', $perusahaan->id);
        $this->buatSiswa('SISWA B', 'XII RPL 1');

        // Kelas siswa yang belum terdaftar pada data induk tidak muncul.
        $this->buatSiswa('SISWA C', 'XII AKL 3');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas'))
            ->assertOk()
            ->assertSee('XII RPL 1')
            ->assertSee('XII TPM 1')
            ->assertSee('Muhammad Rizal')
            ->assertDontSee('XII AKL 3');
    }

    public function test_kelola_kelas_menampilkan_empty_state_bila_belum_ada_kelas(): void
    {
        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas'))
            ->assertOk()
            ->assertSee('Belum ada data kelas');
    }

    /**
     * Paginasi benar-benar membagi data, bukan sekadar tampilan.
     */
    public function test_paginasi_kelas_membagi_data_per_halaman(): void
    {
        for ($i = 1; $i <= 17; $i++) {
            $this->buatKelas('KELAS ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT));
        }

        // Halaman 1 memuat 15 kelas, halaman 2 memuat sisanya.
        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas'))
            ->assertOk()
            ->assertSee('KELAS 01')
            ->assertSee('KELAS 15')
            ->assertDontSee('KELAS 16');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas', ['kelas_page' => 2]))
            ->assertOk()
            ->assertSee('KELAS 16')
            ->assertSee('KELAS 17')
            ->assertDontSee('KELAS 01');
    }

    public function test_halaman_kelola_kelas_dapat_dibuka(): void
    {
        $this->buatKelas('XII RPL 1');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas'))
            ->assertOk()
            ->assertSee('Kelola Kelas')
            ->assertSee('XII RPL 1')
            ->assertSee('Tambah Kelas');
    }

    /**
     * Pencarian dan penyaringan tingkat memakai query string, sehingga hasilnya
     * tetap benar walaupun JavaScript dimatikan.
     */
    public function test_kelola_kelas_dapat_dicari_dan_disaring(): void
    {
        $this->buatKelas('XII RPL 1', 'Tingkat XII', 'Rizal Himawan');
        $this->buatKelas('XI RPL 2', 'Tingkat XI', 'Budi Santoso');
        $this->buatKelas('X TPM 1', 'Tingkat X', 'Siti Aminah');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas', ['cari' => 'RPL']))
            ->assertOk()
            ->assertSee('XII RPL 1')
            ->assertSee('XI RPL 2')
            ->assertDontSee('X TPM 1');

        // Nama pembimbing juga bisa dipakai sebagai kata kunci.
        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas', ['cari' => 'Siti']))
            ->assertOk()
            ->assertSee('X TPM 1')
            ->assertDontSee('XII RPL 1');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas', ['tingkat' => 'Tingkat XI']))
            ->assertOk()
            ->assertSee('XI RPL 2')
            ->assertDontSee('XII RPL 1')
            ->assertDontSee('X TPM 1');
    }

    public function test_detail_kelas_menampilkan_daftar_siswa(): void
    {
        $kelas = $this->buatKelas('XII RPL 1', 'Tingkat XII', 'Rizal Himawan');
        $this->buatSiswa('SISWA DETAIL', 'XII RPL 1');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas.detail', $kelas))
            ->assertOk()
            ->assertSee('SISWA DETAIL')
            ->assertSee('Siswa Kelas')
            ->assertSee('Rizal Himawan');
    }

    /**
     * Surat Pengantar hanya memuat siswa yang sudah punya mitra.
     */
    public function test_surat_pengantar_hanya_memuat_siswa_yang_sudah_punya_mitra(): void
    {
        $perusahaan = Perusahaan::query()->create([
            'nama' => 'PT Sudah Mitra',
            'is_default' => false,
        ]);

        $tertempat = $this->buatSiswa('SISWA BERSURAT', 'XII RPL 1', $perusahaan->id);

        PklPlacement::query()->create([
            'user_id' => $tertempat->id,
            'perusahaan_id' => $perusahaan->id,
            'status' => PklPlacement::STATUS_ACTIVE,
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '15:00:00',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-03-31',
        ]);

        $this->buatSiswa('SISWA BELUM MITRA', 'XII RPL 2');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.surat-pengantar'))
            ->assertOk()
            ->assertSee('SISWA BERSURAT')
            ->assertSee('PT Sudah Mitra')
            ->assertDontSee('SISWA BELUM MITRA');
    }

    /**
     * Sidebar role sekolah hanya memuat tiga menu sesuai desain.
     */
    public function test_sidebar_sekolah_memuat_tiga_menu(): void
    {
        $this->actingAs($this->sekolah)
            ->get(route('sekolah.dashboard'))
            ->assertOk()
            ->assertSee('Kelola Kelas')
            ->assertSee('Surat Pengantar');
    }

    // ------------------------------------------------------- data dashboard nyata

    /**
     * Kartu aktivitas hari ini memakai tanggal dan angka dari database: hadir
     * dihitung dari absensi berstatus hadir bertanggal hari ini, jurnal dari
     * jurnal hari ini.
     */
    public function test_aktivitas_hari_ini_memakai_data_nyata(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 21, 8, 0, 0, 'Asia/Jakarta'));

        $perusahaan = Perusahaan::query()->create(['nama' => 'PT Mitra Uji', 'is_default' => false]);
        $bermitra = $this->buatSiswa('SISWA BERMITRA', 'XII RPL 1', $perusahaan->id);
        $hadir = $this->buatSiswa('SISWA HADIR', 'XII RPL 1', $perusahaan->id);
        $this->buatSiswa('SISWA BELUM', 'XII RPL 1');

        Absensi::query()->create([
            'user_id' => $hadir->id,
            'perusahaan_id' => $perusahaan->id,
            'tanggal' => '2026-12-21',
            'status' => AttendanceStatus::Hadir,
        ]);

        // Absensi kemarin dan berstatus izin tidak ikut dihitung.
        Absensi::query()->create([
            'user_id' => $bermitra->id,
            'perusahaan_id' => $perusahaan->id,
            'tanggal' => '2026-12-20',
            'status' => AttendanceStatus::Hadir,
        ]);
        Absensi::query()->create([
            'user_id' => $bermitra->id,
            'perusahaan_id' => $perusahaan->id,
            'tanggal' => '2026-12-21',
            'status' => AttendanceStatus::Izin,
        ]);

        Jurnal::query()->create([
            'user_id' => $hadir->id,
            'perusahaan_id' => $perusahaan->id,
            'tanggal' => '2026-12-21',
            'kegiatan' => 'Praktik Kerja',
            'deskripsi' => 'Mengerjakan tugas divisi.',
        ]);

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.dashboard'))
            ->assertOk()
            ->assertViewHas('aktivitas', fn (array $a): bool => $a['tanggal'] === 'Senin, 21 Desember 2026'
                && $a['hadir'] === 1
                && $a['jurnal'] === 1);
    }

    /**
     * Grafik kehadiran menghitung hadir/izin/alpha per hari pada minggu berjalan.
     */
    public function test_grafik_kehadiran_menghitung_per_hari(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 21, 8, 0, 0, 'Asia/Jakarta'));

        $perusahaan = Perusahaan::query()->create(['nama' => 'PT Mitra Uji', 'is_default' => false]);
        $siswa = $this->buatSiswa('SISWA GRAFIK', 'XII RPL 1', $perusahaan->id);

        Absensi::query()->create([
            'user_id' => $siswa->id,
            'perusahaan_id' => $perusahaan->id,
            'tanggal' => '2026-12-21',
            'status' => AttendanceStatus::Hadir,
        ]);
        Absensi::query()->create([
            'user_id' => $siswa->id,
            'perusahaan_id' => $perusahaan->id,
            'tanggal' => '2026-12-22',
            'status' => AttendanceStatus::Sakit,
        ]);
        Absensi::query()->create([
            'user_id' => $siswa->id,
            'perusahaan_id' => $perusahaan->id,
            'tanggal' => '2026-12-23',
            'status' => AttendanceStatus::Alpha,
        ]);

        $grafik = app(SekolahDashboardService::class)->grafikKehadiran();

        $this->assertCount(6, $grafik['hari']);
        $this->assertSame('Senin', $grafik['hari'][0]['label']);
        $this->assertSame(1, $grafik['hari'][0]['hadir']);
        $this->assertSame(1, $grafik['hari'][1]['izin']);
        $this->assertSame(1, $grafik['hari'][2]['alpha']);
        $this->assertSame(1, $grafik['maks']);
    }

    /**
     * Diagram penempatan membagi siswa menjadi tiga kelompok yang saling
     * melengkapi: sudah bermitra, masih menunggu pengajuan, belum mengajukan.
     */
    public function test_penempatan_membagi_siswa_ke_tiga_kelompok(): void
    {
        $perusahaan = Perusahaan::query()->create(['nama' => 'PT Mitra Uji', 'is_default' => false]);
        $lowongan = Lowongan::query()->create([
            'perusahaan_id' => $perusahaan->id,
            'posisi' => 'Magang',
            'divisi' => 'IT',
            'kuota' => 5,
            'deskripsi' => 'Lowongan uji',
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '15:00:00',
        ]);

        $this->buatSiswa('SISWA BERMITRA', 'XII RPL 1', $perusahaan->id);

        $menunggu = $this->buatSiswa('SISWA MENUNGGU', 'XII RPL 1');
        Pengajuan::query()->create([
            'user_id' => $menunggu->id,
            'lowongan_id' => $lowongan->id,
            'perusahaan_id' => $perusahaan->id,
            'status' => PengajuanStatus::Pending,
        ]);

        $this->buatSiswa('SISWA BELUM', 'XII RPL 1');

        $penempatan = app(SekolahDashboardService::class)->penempatan();

        $this->assertSame([
            'punya_mitra' => 1,
            'dalam_pengajuan' => 1,
            'belum_mengajukan' => 1,
            'total' => 3,
        ], $penempatan);
    }

    /**
     * Angka lama yang ditulis tetap di Blade tidak boleh muncul lagi — dashboard
     * harus menampilkan data nyata, bukan contoh.
     */
    public function test_dashboard_tidak_lagi_menampilkan_angka_contoh(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 21, 8, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.dashboard'))
            ->assertOk()
            ->assertDontSee('Rabu, 25 November 2026')
            ->assertDontSee('November 2026')
            ->assertDontSee('88.89%');
    }
}
