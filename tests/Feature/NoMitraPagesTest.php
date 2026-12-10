<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Siswa tanpa mitra aktif: halaman Absensi & Jurnal tetap terbuka dengan kartu
 * "belum punya mitra" (bukan redirect ke Cari Lowongan). Aksi (simpan/export)
 * tetap diarahkan ke Cari Lowongan.
 */
class NoMitraPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->student = User::factory()->create(['name' => 'SISWA TANPA MITRA']);
        $this->student->assignRole('siswa');
    }

    public function test_absensi_page_opens_with_empty_mitra_card(): void
    {
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertSee('Kamu belum memiliki Mitra Aktif')
            ->assertSee('Miliki Mitra PKL untuk dapat menggunakan fitur Absensi Harian Siswa PKL')
            ->assertSee('Total Absensi')
            ->assertDontSee('Daftar Kehadiran');
    }

    public function test_jurnal_page_opens_with_empty_mitra_card(): void
    {
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.jurnal'))
            ->assertOk()
            ->assertSee('Kamu belum memiliki Mitra Aktif')
            ->assertSee('Miliki Mitra PKL untuk dapat menggunakan fitur Jurnal Harian PKL')
            ->assertSee('Hari Ke')
            ->assertDontSee('Daftar Jurnal Harian');
    }

    public function test_absensi_json_request_still_reports_no_placement(): void
    {
        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertForbidden()
            ->assertJsonPath('has_active_placement', false);
    }

    public function test_jurnal_export_still_redirects_to_lowongan(): void
    {
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.jurnal.export'))
            ->assertRedirect(route('dashboard.siswa.lowongan'));
    }

    public function test_absensi_post_still_redirects_to_lowongan(): void
    {
        $this->actingAs($this->student)
            ->post(route('dashboard.siswa.absensi'))
            ->assertRedirect(route('dashboard.siswa.lowongan'));
    }
}