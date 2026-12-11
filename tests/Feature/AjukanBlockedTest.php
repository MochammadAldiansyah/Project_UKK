<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Lowongan;
use App\Models\Perusahaan;
use App\Models\SiswaProfile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Siswa yang sudah punya mitra aktif tetap boleh melihat lowongan dan detailnya,
 * tetapi tombol "Ajukan PKL" menampilkan popup penolakan (bukan form pengajuan).
 */
class AjukanBlockedTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_unplaced_student_has_no_blocked_marker(): void
    {
        $this->student->siswaProfile->update(['perusahaan_id' => null]);

        $html = $this->actingAs($this->student)
            ->get(route('dashboard.siswa.lowongan.show', $this->lowongan->id))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('data-ajukan-blocked', $html);
    }
}