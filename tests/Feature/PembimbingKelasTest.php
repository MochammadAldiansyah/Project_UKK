<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Perusahaan;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menguji halaman Kelola Kelas role Guru Pembimbing: data siswa dari kelas yang
 * diampu, kartu ringkasan, status kemitraan, popup detail, aturan satu guru
 * satu kelas, dan pembatasan akses.
 */
class PembimbingKelasTest extends TestCase
{
    use RefreshDatabase;

    private User $sekolah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->sekolah = User::factory()->create(['name' => 'SMK Antartika 1']);
        $this->sekolah->assignRole('sekolah');
    }

    /**
     * Guru pembimbing yang mengampu satu kelas.
     */
    private function buatKelas(string $nama = 'XII RPL 1', string $guru = 'Rizal Himawan'): Kelas
    {
        $this->actingAs($this->sekolah)->post(route('sekolah.kelas.store'), [
            'nama' => $nama,
            'deskripsi' => 'Kelas RPL.',
            'tingkat' => 'Tingkat XII',
            'kata_sandi' => 'rahasia123',
            'wali_nama' => $guru,
            'wali_hp' => '081234567890',
        ]);

        return Kelas::query()->where('nama', $nama)->firstOrFail();
    }

    /**
     * Siswa pada sebuah kelas, dengan atau tanpa mitra aktif.
     */
    private function siswa(Kelas $kelas, string $nama, ?Perusahaan $mitra = null): User
    {
        $siswa = User::factory()->create(['name' => $nama]);
        $siswa->assignRole('siswa');

        $siswa->siswaProfile()->create([
            'kelas' => $kelas->nama,
            'sekolah' => 'SMK Antartika 1',
            'perusahaan_id' => $mitra?->id,
        ]);

        return $siswa->load('siswaProfile');
    }

    private function perusahaan(string $nama): Perusahaan
    {
        return Perusahaan::query()->create(['nama' => $nama]);
    }

    // ---------------------------------------------------------------- akses & kondisi kosong

    public function test_guru_dapat_membuka_halaman_kelas(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($kelas->wali)
            ->get(route('pembimbing.kelas'))
            ->assertOk();
    }

    public function test_kelas_tanpa_siswa_menampilkan_kosong_dan_nol(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($kelas->wali)
            ->get(route('pembimbing.kelas'))
            ->assertOk()
            ->assertSee('Belum ada siswa pada kelas ini')
            ->assertViewHas('ringkasan', fn (array $r): bool => $r === [
                'total_siswa' => 0,
                'sudah_mitra' => 0,
                'belum_mitra' => 0,
            ]);
    }

    public function test_guru_tanpa_kelas_tetap_bisa_membuka_halaman(): void
    {
        $guru = User::factory()->create();
        $guru->assignRole('pembimbing');

        $this->actingAs($guru)
            ->get(route('pembimbing.kelas'))
            ->assertOk()
            ->assertSee('belum ditugaskan sebagai pembimbing');
    }

    // ---------------------------------------------------------------- data siswa

    public function test_daftar_siswa_hanya_dari_kelas_yang_diampu(): void
    {
        $kelasA = $this->buatKelas('XII RPL 1', 'Rizal Himawan');
        $kelasB = $this->buatKelas('XI TKJ 2', 'Budi Santoso');

        $this->siswa($kelasA, 'Siswa Kelas A');
        $this->siswa($kelasB, 'Siswa Kelas B');

        $this->actingAs($kelasA->wali)
            ->get(route('pembimbing.kelas'))
            ->assertOk()
            ->assertSee('Siswa Kelas A')
            ->assertDontSee('Siswa Kelas B');
    }

    public function test_card_ringkasan_menghitung_dari_data_nyata(): void
    {
        $kelas = $this->buatKelas();
        $mitra = $this->perusahaan('PT ABC');

        $this->siswa($kelas, 'Siswa Bermitra', $mitra);
        $this->siswa($kelas, 'Siswa Tanpa Mitra');

        $this->actingAs($kelas->wali)
            ->get(route('pembimbing.kelas'))
            ->assertViewHas('ringkasan', fn (array $r): bool => $r === [
                'total_siswa' => 2,
                'sudah_mitra' => 1,
                'belum_mitra' => 1,
            ]);
    }

    /**
     * Siswa yang punya mitra pada kolom kemitraan ditampilkan Aktif.
     */
    public function test_status_aktif_untuk_siswa_bermitra(): void
    {
        $kelas = $this->buatKelas();
        $this->siswa($kelas, 'Siswa Bermitra', $this->perusahaan('PT ABC'));

        $this->actingAs($kelas->wali)
            ->get(route('pembimbing.kelas'))
            ->assertSee('Aktif');
    }

    /**
     * Pengajuan yang belum diterima tidak menyentuh `perusahaan_id`, jadi siswa
     * tetap dihitung belum punya mitra.
     */
    public function test_siswa_tanpa_mitra_berstatus_belum_punya_mitra(): void
    {
        $kelas = $this->buatKelas();
        $this->siswa($kelas, 'Siswa Tanpa Mitra');

        $this->actingAs($kelas->wali)
            ->get(route('pembimbing.kelas'))
            ->assertSee('Belum Punya Mitra');
    }

    public function test_filter_status_menyaring_tabel(): void
    {
        $kelas = $this->buatKelas();
        $this->siswa($kelas, 'Siswa Bermitra', $this->perusahaan('PT ABC'));
        $this->siswa($kelas, 'Siswa Tanpa Mitra');

        $this->actingAs($kelas->wali)
            ->get(route('pembimbing.kelas', ['status' => 'belum']))
            ->assertOk()
            ->assertSee('Siswa Tanpa Mitra')
            ->assertDontSee('Siswa Bermitra');
    }

    public function test_pencarian_menyaring_tabel(): void
    {
        $kelas = $this->buatKelas();
        $this->siswa($kelas, 'Zakly Ibrahim');
        $this->siswa($kelas, 'Ahmad Rizky');

        $this->actingAs($kelas->wali)
            ->get(route('pembimbing.kelas', ['cari' => 'Zakly']))
            ->assertOk()
            ->assertSee('Zakly Ibrahim')
            ->assertDontSee('Ahmad Rizky');
    }

    /**
     * Ringkasan menggambarkan keadaan kelas, tidak ikut tersaring pencarian.
     */
    public function test_ringkasan_tidak_terpengaruh_filter(): void
    {
        $kelas = $this->buatKelas();
        $this->siswa($kelas, 'Zakly Ibrahim');
        $this->siswa($kelas, 'Ahmad Rizky');

        $this->actingAs($kelas->wali)
            ->get(route('pembimbing.kelas', ['cari' => 'Zakly']))
            ->assertViewHas('ringkasan', fn (array $r): bool => $r['total_siswa'] === 2);
    }

    // ---------------------------------------------------------------- popup detail

    public function test_detail_siswa_mengembalikan_data_dari_database(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->siswa($kelas, 'Siswa Bimbingan');

        $this->actingAs($kelas->wali)
            ->getJson(route('pembimbing.kelas.siswa', $siswa))
            ->assertOk()
            ->assertJson([
                'nama' => 'Siswa Bimbingan',
                'kelas' => $kelas->nama,
                'sekolah' => 'SMK Antartika 1',
                'pembimbing' => $kelas->wali_nama,
            ]);
    }

    public function test_detail_siswa_tanpa_mitra_tidak_error(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->siswa($kelas, 'Siswa Tanpa Mitra');

        $this->actingAs($kelas->wali)
            ->getJson(route('pembimbing.kelas.siswa', $siswa))
            ->assertOk()
            ->assertJson(['punya_mitra' => false, 'perusahaan' => null]);
    }

    public function test_detail_siswa_dengan_mitra_menampilkan_perusahaan(): void
    {
        $kelas = $this->buatKelas();
        $mitra = $this->perusahaan('PT ABC');
        $siswa = $this->siswa($kelas, 'Siswa Bermitra', $mitra);

        $this->actingAs($kelas->wali)
            ->getJson(route('pembimbing.kelas.siswa', $siswa))
            ->assertOk()
            ->assertJson(['punya_mitra' => true, 'perusahaan' => 'PT ABC']);
    }

    // ---------------------------------------------------------------- keamanan

    public function test_guru_tidak_dapat_membuka_detail_siswa_kelas_lain(): void
    {
        $kelasA = $this->buatKelas('XII RPL 1', 'Rizal Himawan');
        $kelasB = $this->buatKelas('XI TKJ 2', 'Budi Santoso');

        $siswaB = $this->siswa($kelasB, 'Siswa Kelas B');

        // Guru kelas A menebak id siswa kelas B.
        $this->actingAs($kelasA->wali)
            ->getJson(route('pembimbing.kelas.siswa', $siswaB))
            ->assertNotFound();
    }

    public function test_guru_tidak_dapat_mengakses_halaman_role_lain(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($kelas->wali)
            ->get(route('sekolah.kelas'))
            ->assertForbidden();
    }

    public function test_role_lain_tidak_dapat_membuka_halaman_pembimbing(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($this->sekolah)
            ->get(route('pembimbing.kelas'))
            ->assertForbidden();
    }

    // ---------------------------------------------------------------- satu guru satu kelas

    public function test_satu_guru_tidak_boleh_mendapat_kelas_kedua(): void
    {
        $this->buatKelas('XII RPL 1', 'Rizal Himawan');

        $this->actingAs($this->sekolah)
            ->from(route('sekolah.kelas'))
            ->post(route('sekolah.kelas.store'), [
                'nama' => 'XII RPL 2',
                'deskripsi' => null,
                'tingkat' => 'Tingkat XII',
                'kata_sandi' => 'rahasia123',
                'wali_nama' => 'Rizal Himawan',
                'wali_hp' => null,
            ])
            ->assertSessionHasErrors('wali_nama');

        $this->assertSame(1, Kelas::query()->count(), 'Kelas kedua tidak boleh terbuat.');
    }

    public function test_guru_berbeda_boleh_mendapat_kelas_masing_masing(): void
    {
        $this->buatKelas('XII RPL 1', 'Rizal Himawan');
        $kelasB = $this->buatKelas('XI TKJ 2', 'Budi Santoso');

        $this->assertSame('Budi Santoso', $kelasB->wali_nama);
        $this->assertSame(2, Kelas::query()->count());
    }

    /**
     * Guru yang sudah ditugaskan tetap bisa login dan hanya melihat kelasnya.
     */
    public function test_akun_guru_terhubung_dengan_kelasnya(): void
    {
        $kelas = $this->buatKelas();

        $guru = $kelas->wali;

        $this->assertTrue($guru->hasRole('pembimbing'));
        $this->assertSame($guru->id, $kelas->wali_user_id);
    }
}