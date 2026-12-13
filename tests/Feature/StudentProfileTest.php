<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PengajuanStatus;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Models\SiswaProfile;
use App\Models\User;
use App\Support\StudentProfileCompleteness;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Menguji halaman Profil Siswa: perhitungan kelengkapan, penyimpanan, dan
 * tampilan hasil pengisian pada modal Detail Kandidat perusahaan.
 */
class StudentProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private SiswaProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->student = User::factory()->create(['email' => 'siswa@example.com']);
        $this->student->assignRole('siswa');

        $this->profile = SiswaProfile::query()->create([
            'user_id' => $this->student->id,
            'nisn' => '0064821940',
            'kelas' => 'XII RPL 1',
            'sekolah' => 'SMK Antariksa 1 Sidoarjo',
            'divisi' => 'Rekayasa Perangkat Lunak',
        ]);
    }

    /** Profil baru tanpa foto/HP/CV bernilai 20% (hanya data sekolah). */
    public function test_kelengkapan_awal_hanya_data_sekolah(): void
    {
        $this->assertSame(20, StudentProfileCompleteness::percent($this->student->fresh()));
        $this->assertFalse(StudentProfileCompleteness::isComplete($this->student->fresh()));
    }

    /** Setelah foto diunggah, kelengkapan naik ke 30% sesuai desain. */
    public function test_mengunggah_foto_menaikkan_kelengkapan_ke_tiga_puluh_persen(): void
    {
        $this->student->update(['avatar' => 'profil/foto/foto.jpg']);

        $this->assertSame(30, StudentProfileCompleteness::percent($this->student->fresh()));
    }

    /** Profil lengkap bernilai 100%. */
    public function test_profil_lengkap_bernilai_seratus_persen(): void
    {
        $this->student->update(['avatar' => 'profil/foto/foto.jpg']);
        $this->profile->update(['no_hp' => '08123456789', 'cv_path' => 'profil/cv/cv.pdf']);

        $siswa = $this->student->fresh();

        $this->assertSame(100, StudentProfileCompleteness::percent($siswa));
        $this->assertTrue(StudentProfileCompleteness::isComplete($siswa));
    }

    /** Bagian kelengkapan mengikuti urutan desain kartu. */
    public function test_urutan_bagian_kelengkapan_sesuai_desain(): void
    {
        $label = array_column(StudentProfileCompleteness::items($this->student->fresh()), 'label');

        $this->assertSame(['Foto Profil', 'Data dari sekolah', 'Nomor HP', 'Dokumen'], $label);
    }

    /** Halaman profil dapat dibuka dan menampilkan data nyata. */
    public function test_halaman_profil_dapat_dibuka(): void
    {
        $response = $this->actingAs($this->student)->get(route('dashboard.siswa.profil'));

        $response->assertOk();
        $response->assertSee('Profil Siswa');
        $response->assertSee('SMK Antariksa 1 Sidoarjo');
        $response->assertSee('Terkunci');
    }

    /** Hanya role siswa yang boleh menyimpan profil siswa. */
    public function test_role_selain_siswa_tidak_boleh_menyimpan(): void
    {
        $lain = User::factory()->create();
        $lain->assignRole('perusahaan');

        $this->actingAs($lain)
            ->post(route('dashboard.siswa.profil.update'), ['email' => 'lain@example.com'])
            ->assertForbidden();
    }

    /** Menyimpan kontak, alamat, CV, dan portofolio sekaligus. */
    public function test_menyimpan_profil_dengan_cv_dan_portofolio(): void
    {
        $response = $this->actingAs($this->student)->post(route('dashboard.siswa.profil.update'), [
            'email' => 'siswa@example.com',
            'no_hp' => '08123456789',
            'alamat' => 'Perumahan Pondok Jati Blok A',
            'portofolio' => 'https://portofolio.example.com',
            'cv' => UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf'),
            'foto' => UploadedFile::fake()->image('foto.jpg', 300, 300),
        ]);

        $response->assertRedirect(route('dashboard.siswa.profil'));

        $siswa = $this->student->fresh();
        $profil = $siswa->siswaProfile;

        $this->assertSame('08123456789', $profil->no_hp);
        $this->assertSame('Perumahan Pondok Jati Blok A', $profil->alamat);
        $this->assertSame('https://portofolio.example.com', $profil->portofolio);
        $this->assertNotNull($siswa->avatar);
        $this->assertNotNull($profil->cv_path);

        Storage::disk('public')->assertExists($siswa->avatar);
        Storage::disk('public')->assertExists($profil->cv_path);
    }

    /** Data akademik tidak dapat diubah meski dikirim pada payload. */
    public function test_data_sekolah_tidak_dapat_diubah_siswa(): void
    {
        $this->actingAs($this->student)->post(route('dashboard.siswa.profil.update'), [
            'email' => 'siswa@example.com',
            'nisn' => '0000000000',
            'sekolah' => 'Sekolah Palsu',
        ]);

        $profil = $this->student->fresh()->siswaProfile;

        $this->assertSame('0064821940', $profil->nisn);
        $this->assertSame('SMK Antariksa 1 Sidoarjo', $profil->sekolah);
    }

    /** Email wajib valid dan unik. */
    public function test_email_kembar_ditolak(): void
    {
        User::factory()->create(['email' => 'dipakai@example.com']);

        $this->actingAs($this->student)
            ->post(route('dashboard.siswa.profil.update'), ['email' => 'dipakai@example.com'])
            ->assertSessionHasErrors('email');
    }

    /** Berkas CV harus PDF/DOC/DOCX. */
    public function test_format_cv_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->student)->post(route('dashboard.siswa.profil.update'), [
            'email' => 'siswa@example.com',
            'cv' => UploadedFile::fake()->image('cv.jpg'),
        ])->assertSessionHasErrors('cv');
    }

    /** Nomor HP yang memuat huruf ditolak backend. */
    public function test_nomor_hp_berisi_huruf_ditolak(): void
    {
        $this->actingAs($this->student)
            ->post(route('dashboard.siswa.profil.update'), [
                'email' => 'siswa@example.com',
                'no_hp' => '0812abc345',
            ])
            ->assertSessionHasErrors('no_hp');

        $this->assertNull($this->profile->fresh()->no_hp);
    }

    /** Nomor HP dengan pemisah wajar (+, -, spasi, kurung) tetap diterima. */
    public function test_nomor_hp_dengan_pemisah_diterima(): void
    {
        $this->actingAs($this->student)
            ->post(route('dashboard.siswa.profil.update'), [
                'email' => 'siswa@example.com',
                'no_hp' => '+62 812-3456(78)',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('+62 812-3456(78)', $this->profile->fresh()->no_hp);
    }

    /** Unggah CV pengganti menghapus berkas lama dari disk. */
    public function test_cv_lama_dihapus_saat_diganti(): void
    {
        Storage::disk('public')->put('profil/cv/lama.pdf', 'isi lama');
        $this->profile->update(['cv_path' => 'profil/cv/lama.pdf']);

        $this->actingAs($this->student)->post(route('dashboard.siswa.profil.update'), [
            'email' => 'siswa@example.com',
            'cv' => UploadedFile::fake()->create('baru.pdf', 200, 'application/pdf'),
        ]);

        Storage::disk('public')->assertMissing('profil/cv/lama.pdf');
    }

    /** Profil lama tidak boleh hilang saat data lain diubah tanpa unggahan. */
    public function test_foto_dan_cv_tetap_ada_bila_tidak_diunggah_ulang(): void
    {
        $this->student->update(['avatar' => 'profil/foto/foto.jpg']);
        $this->profile->update(['cv_path' => 'profil/cv/cv.pdf']);

        $this->actingAs($this->student)->post(route('dashboard.siswa.profil.update'), [
            'email' => 'siswa@example.com',
            'no_hp' => '08999999999',
        ]);

        $siswa = $this->student->fresh();

        $this->assertSame('profil/foto/foto.jpg', $siswa->avatar);
        $this->assertSame('profil/cv/cv.pdf', $siswa->siswaProfile->cv_path);
    }

    /**
     * Modal Detail Kandidat perusahaan memuat hasil pengisian profil siswa,
     * termasuk foto, alamat, CV, dan persentase kelengkapan.
     */
    public function test_modal_kandidat_menampilkan_profil_siswa(): void
    {
        $manager = User::factory()->create();
        $manager->assignRole('perusahaan');

        $company = Perusahaan::query()->create([
            'user_id' => $manager->id,
            'nama' => 'PT Contoh Sejahtera',
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '16:00:00',
            'is_default' => false,
        ]);

        $lowongan = Lowongan::query()->create([
            'perusahaan_id' => $company->id,
            'posisi' => 'Web Developer',
            'divisi' => 'Rekayasa Perangkat Lunak',
            'mode_kerja' => 'WFO',
            'kuota' => 2,
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '16:00:00',
            'is_active' => true,
        ]);

        Pengajuan::query()->create([
            'user_id' => $this->student->id,
            'lowongan_id' => $lowongan->id,
            'perusahaan_id' => $company->id,
            'status' => PengajuanStatus::Pending,
        ]);

        $this->student->update(['avatar' => 'profil/foto/foto.jpg']);
        $this->profile->update([
            'no_hp' => '08123456789',
            'alamat' => 'Perumahan Pondok Jati Blok A',
            'cv_path' => 'profil/cv/cv.pdf',
        ]);

        $response = $this->actingAs($manager)->get(route('perusahaan.pengajuan'));

        $response->assertOk();
        $response->assertSee('Perumahan Pondok Jati Blok A');
        $response->assertSee('08123456789');
        $response->assertSee('Kelengkapan Profil');
    }
}