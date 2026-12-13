<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Lowongan;
use App\Models\Perusahaan;
use App\Models\SiswaProfile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CompletesStudentProfile;
use Tests\TestCase;

/**
 * Siswa yang sudah punya mitra aktif tetap boleh melihat lowongan dan detailnya,
 * tetapi tombol "Ajukan PKL" menampilkan popup penolakan (bukan form pengajuan).
 */
class AjukanBlockedTest extends TestCase
{
    use CompletesStudentProfile, RefreshDatabase;

    private User $student;

    private Lowongan $lowongan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $mitraUser = User::factory()->create(['name' => 'HRD Mitra']);
        $mitraUser->assignRole('perusahaan');
        $mitra = Perusahaan::query()->create([
            'user_id' => $mitraUser->id,
            'nama' => 'PT Mitra Aktif',
            'alamat' => 'Jl. Mitra 1',
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '15:00:00',
            'is_default' => true,
        ]);

        $lainUser = User::factory()->create(['name' => 'HRD Lain']);
        $lainUser->assignRole('perusahaan');
        $lain = Perusahaan::query()->create([
            'user_id' => $lainUser->id,
            'nama' => 'PT Lain',
            'alamat' => 'Jl. Lain 2',
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '15:00:00',
            'is_default' => false,
        ]);

        $this->lowongan = Lowongan::query()->create([
            'perusahaan_id' => $lain->id,
            'posisi' => 'Backend Developer',
            'deskripsi' => 'Membantu tim backend.',
            'divisi' => 'Rekayasa Perangkat Lunak',
            'mode_kerja' => 'WFO',
            'lokasi' => 'Surabaya',
            'kuota' => 3,
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '15:00:00',
            'is_active' => true,
        ]);

        $this->student = User::factory()->create(['name' => 'SISWA DITEMPATKAN']);
        $this->student->assignRole('siswa');
        SiswaProfile::query()->create([
            'user_id' => $this->student->id,
            'perusahaan_id' => $mitra->id,
            'nisn' => '0099999999',
            'kelas' => 'XII RPL 1',
            'sekolah' => 'SMK Test',
            'divisi' => 'Rekayasa Perangkat Lunak',
        ]);
    }

    public function test_placed_student_can_still_open_detail_page(): void
    {
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.lowongan.show', $this->lowongan->id))
            ->assertOk()
            ->assertSee('Backend Developer')
            ->assertSee('data-ajukan-blocked', false);
    }

    public function test_detail_page_renders_the_blocked_modal(): void
    {
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.lowongan.show', $this->lowongan->id))
            ->assertOk()
            ->assertSee('id="mitra-aktif-modal"', false)
            ->assertSee('Kamu sudah memiliki Mitra Aktif');
    }

    /**
     * Siswa tanpa mitra tetapi profilnya belum lengkap melihat popup
     * "Lengkapi Profilmu" dengan tombol menuju halaman Profil Siswa.
     */
    public function test_incomplete_profile_shows_the_complete_profile_popup(): void
    {
        $baru = User::factory()->create(['name' => 'SISWA PROFIL KOSONG']);
        $baru->assignRole('siswa');

        SiswaProfile::query()->create([
            'user_id' => $baru->id,
            'nisn' => '0011223344',
            'kelas' => 'XII RPL 1',
            'sekolah' => 'SMK Test',
            'divisi' => 'Rekayasa Perangkat Lunak',
        ]);

        $html = $this->actingAs($baru)
            ->get(route('dashboard.siswa.lowongan.show', $this->lowongan->id))
            ->assertOk()
            ->assertSee('id="profil-belum-lengkap-modal"', false)
            ->assertSee('Lengkapi Profilmu Terlebih Dahulu')
            ->assertSee('Lengkapi Profil')
            ->getContent();

        $this->assertStringContainsString('data-ajukan-blocked="profil-belum-lengkap-modal"', $html);
        $this->assertStringNotContainsString('data-ajukan-blocked="mitra-aktif-modal"', $html);
    }

    /**
     * Formulir pengajuan tidak dibuka bila profil belum lengkap: siswa
     * diarahkan ke halaman profil, bukan dibiarkan mengisi lamaran.
     */
    public function test_incomplete_profile_cannot_open_the_application_form(): void
    {
        $baru = User::factory()->create(['name' => 'SISWA PROFIL KOSONG']);
        $baru->assignRole('siswa');

        $this->actingAs($baru)
            ->get(route('dashboard.siswa.lowongan.pengajuan', $this->lowongan->id))
            ->assertRedirect(route('dashboard.siswa.profil'));
    }

    public function test_unplaced_student_has_no_blocked_marker(): void
    {
        // Profil dilengkapi lebih dulu: tanpa itu tombol memang ditahan karena
        // alasan profil, sehingga penanda blokir tetap muncul.
        $this->completeStudentProfile($this->student);
        $this->student->siswaProfile->update(['perusahaan_id' => null]);

        $html = $this->actingAs($this->student)
            ->get(route('dashboard.siswa.lowongan.show', $this->lowongan->id))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('data-ajukan-blocked', $html);
    }
}