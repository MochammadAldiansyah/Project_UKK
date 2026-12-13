<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Perusahaan;
use App\Models\PklPlacement;
use App\Models\SiswaProfile;
use App\Models\User;
use App\Services\SekolahDashboardService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menguji Dashboard role Sekolah: kartu ringkasan, Ringkasan Kelas, paginasi,
 * detail kelas, Surat Pengantar, serta pembatasan akses role.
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
            ->assertSee('Ringkasan Kelas')
            ->assertSee('Total Siswa')
            ->assertSee('Jumlah Kelas')
            ->assertSee('Sudah Punya Mitra')
            ->assertSee('Belum Punya Mitra');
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

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.dashboard'))
            ->assertOk()
            ->assertSee('XII RPL 1')
            ->assertSee('XII TPM 1')
            ->assertSee('Muhammad Rizal')
            ->assertSee('Hendra');
    }

    /**
     * Siswa yang belum punya kelas dikelompokkan pada satu baris tersendiri.
     */
    public function test_siswa_tanpa_kelas_muncul_sebagai_kelompok_tersendiri(): void
    {
        $this->buatSiswa('SISWA TANPA KELAS', null);

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.dashboard'))
            ->assertOk()
            ->assertSee(SekolahDashboardService::KELAS_KOSONG);
    }

    public function test_dashboard_menampilkan_empty_state_bila_belum_ada_siswa(): void
    {
        $this->actingAs($this->sekolah)
            ->get(route('sekolah.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada data kelas');
    }

    /**
     * Paginasi benar-benar membagi data, bukan sekadar tampilan.
     */
    public function test_paginasi_kelas_membagi_data_per_halaman(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->buatSiswa("SISWA KELAS {$i}", 'KELAS ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT));
        }

        // Halaman 1 memuat 10 kelas, halaman 2 memuat sisanya.
        $this->actingAs($this->sekolah)
            ->get(route('sekolah.dashboard'))
            ->assertOk()
            ->assertSee('KELAS 01')
            ->assertSee('KELAS 10')
            ->assertDontSee('KELAS 11');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.dashboard', ['kelas_page' => 2]))
            ->assertOk()
            ->assertSee('KELAS 11')
            ->assertSee('KELAS 12')
            ->assertDontSee('KELAS 01');
    }

    public function test_halaman_kelola_kelas_dapat_dibuka(): void
    {
        $this->buatSiswa('SISWA A', 'XII RPL 1', null, 'Muhammad Rizal');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas'))
            ->assertOk()
            ->assertSee('Kelola Kelas')
            ->assertSee('XII RPL 1');
    }

    public function test_detail_kelas_menampilkan_daftar_siswa(): void
    {
        $this->buatSiswa('SISWA DETAIL', 'XII RPL 1');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas.detail', 'XII RPL 1'))
            ->assertOk()
            ->assertSee('SISWA DETAIL')
            ->assertSee('Daftar Siswa');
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
}