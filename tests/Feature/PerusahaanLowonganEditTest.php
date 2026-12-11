<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Models\SiswaProfile;
use App\Models\User;
use App\Enums\PengajuanStatus;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Display-only coverage for the perusahaan lowongan pages: the shared page
 * header, the two edit-form lock states, and the close-vacancy confirmation.
 */
class PerusahaanLowonganEditTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Perusahaan $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->manager = User::factory()->create(['name' => 'HRD TEST']);
        $this->manager->assignRole('perusahaan');

        $this->company = Perusahaan::query()->create([
            'user_id' => $this->manager->id,
            'nama' => 'PT TEST',
            'alamat' => 'Jl. Test',
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '15:00:00',
            'is_default' => true,
        ]);
    }

    private function makeVacancy(array $attributes = []): Lowongan
    {
        return Lowongan::query()->create(array_merge([
            'perusahaan_id' => $this->company->id,
            'posisi' => 'Software Development',
            'divisi' => 'Rekayasa Perangkat Lunak',
            'mode_kerja' => 'WFO',
            'lokasi' => 'Surabaya',
            'deskripsi' => 'Deskripsi uji.',
            'kuota' => 3,
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '15:00:00',
            'is_active' => true,
        ], $attributes));
    }

    public function test_create_form_keeps_every_field_editable(): void
    {
        $html = $this->actingAs($this->manager)
            ->get(route('perusahaan.lowongan.buat'))
            ->assertOk()
            ->assertSee('Buat Lowongan PKL')
            ->assertSee('Terbitkan Lowongan')
            ->assertDontSee('Perbarui')
            ->getContent();

        $this->assertStringNotContainsString('inert', $html);
        $this->assertStringNotContainsString('lock.svg', $html);
    }

    public function test_edit_form_without_applicants_keeps_every_field_editable(): void
    {
        $lowongan = $this->makeVacancy();

        $html = $this->actingAs($this->manager)
            ->get(route('perusahaan.lowongan.edit', $lowongan->id))
            ->assertOk()
            ->assertSee('Edit Lowongan PKL')
            ->assertSee('Perbarui')
            ->assertDontSee('Terbitkan Lowongan')
            ->getContent();

        $this->assertStringNotContainsString('inert', $html);
        $this->assertStringNotContainsString('lock.svg', $html);
    }

    public function test_edit_form_with_applicants_locks_the_frozen_fields(): void
    {
        $lowongan = $this->makeVacancy();

        $html = $this->actingAs($this->manager)
            ->get(route('perusahaan.lowongan.edit', ['lowongan' => $lowongan->id, 'ada_pelamar' => 1]))
            ->assertOk()
            ->assertSee('Edit Lowongan PKL')
            ->assertSee('Perbarui')
            ->getContent();

        // Four section headings plus four field labels carry the padlock.
        $this->assertSame(8, substr_count($html, 'lock.svg'), 'jumlah ikon gembok');
        $this->assertStringContainsString('inert', $html);
        // Deskripsi and Kuota stay editable even when the vacancy has applicants.
        $this->assertStringContainsString('id="deskripsi"', $html);
        $this->assertStringContainsString('id="kuota"', $html);
    }

    public function test_edit_button_points_at_the_edit_route(): void
    {
        $denganPelamar = $this->makeVacancy(['posisi' => 'Ada Pelamar']);
        $tanpaPelamar = $this->makeVacancy(['posisi' => 'Tanpa Pelamar']);

        $student = User::factory()->create(['name' => 'SISWA UJI']);
        $student->assignRole('siswa');
        SiswaProfile::query()->create([
            'user_id' => $student->id,
            'nisn' => '0011223344',
            'kelas' => 'XII RPL 1',
            'sekolah' => 'SMK Uji',
            'divisi' => 'Rekayasa Perangkat Lunak',
        ]);

        Pengajuan::query()->create([
            'user_id' => $student->id,
            'lowongan_id' => $denganPelamar->id,
            'perusahaan_id' => $this->company->id,
            'status' => PengajuanStatus::Pending,
        ]);

        $html = $this->actingAs($this->manager)
            ->get(route('perusahaan.lowongan'))
            ->assertOk()
            ->getContent();

        // The template lives on the root, which the script reads.
        $this->assertStringContainsString(
            route('perusahaan.lowongan.edit', ['lowongan' => '__ID__']),
            $html,
            'template URL edit ada di root'
        );

        preg_match('#data-edit-lowongan="' . $denganPelamar->id . '"[^>]*data-ada-pelamar="(\d)"#s', $html, $a);
        $this->assertSame('1', $a[1] ?? null, 'lowongan dengan pelamar ditandai');

        preg_match('#data-edit-lowongan="' . $tanpaPelamar->id . '"[^>]*data-ada-pelamar="(\d)"#s', $html, $b);
        $this->assertSame('0', $b[1] ?? null, 'lowongan tanpa pelamar tidak ditandai');
    }

    public function test_every_page_uses_the_shared_header(): void
    {
        foreach ([
            route('perusahaan.lowongan'),
            route('perusahaan.lowongan.buat'),
            route('perusahaan.kelola-siswa'),
            route('perusahaan.absensi'),
            route('perusahaan.jurnal'),
            route('perusahaan.unit-kerja'),
        ] as $url) {
            $html = $this->actingAs($this->manager)->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('briefcase.png', $html, "header ilustrasi di {$url}");
            $this->assertStringContainsString('ring-kanan.svg', $html, "ornamen di {$url}");
        }
    }

    public function test_unit_kerja_page_renders_the_sliced_layout(): void
    {
        $this->actingAs($this->manager)
            ->get(route('perusahaan.unit-kerja'))
            ->assertOk()
            ->assertSee('Unit Kerja &amp; Shift', false)
            ->assertSee('Total Unit Kerja')
            ->assertSee('Tambah Unit Kerja')
            ->assertSee('Engineering')
            ->assertSee('icon-edit.svg', false)
            ->assertSee('icon-hapus-putih.svg', false);
    }

    public function test_navigation_points_at_unit_kerja(): void
    {
        $routes = collect(app('router')->getRoutes())->map(fn ($route) => $route->getName());

        $this->assertTrue($routes->contains('perusahaan.unit-kerja'));
        $this->assertFalse($routes->contains('perusahaan.divisi'), 'route divisi sudah diganti');

        $this->actingAs($this->manager)
            ->get(route('perusahaan.unit-kerja'))
            ->assertOk()
            ->assertSee('Unit Kerja &amp; Shift', false);
    }

    public function test_sidebar_has_no_pengajuan_entry(): void
    {
        $menu = file_get_contents(resource_path('views/dashboard/layouts/menu/perusahaan.blade.php'));

        $this->assertStringNotContainsString('>Pengajuan PKL<', $menu, 'menu pengajuan sudah digabung ke Lowongan PKL');
        $this->assertStringNotContainsString('menu-icon-perusahaan-pengajuan', $menu);

        // The page it used to link to is still reachable, and its owner menu lights up.
        $html = $this->actingAs($this->manager)
            ->get(route('perusahaan.pengajuan'))
            ->assertOk()
            ->assertSee('Kembali ke Lowongan PKL')
            ->getContent();

        preg_match('#<a href="[^"]*lowongan"[^>]*class="([^"]*)"#', $html, $match);
        $this->assertStringContainsString('bg-[#2563EB]', $match[1] ?? '', 'menu Lowongan PKL menyala di halaman pengajuan');
    }

    public function test_close_vacancy_uses_the_styled_confirmation_modal(): void
    {
        $this->actingAs($this->manager)
            ->get(route('perusahaan.lowongan'))
            ->assertOk()
            ->assertSee('id="konfirmasi-modal"', false)
            ->assertSee('data-konfirmasi-judul', false)
            ->assertSee('Tutup Lowongan');
    }
}
