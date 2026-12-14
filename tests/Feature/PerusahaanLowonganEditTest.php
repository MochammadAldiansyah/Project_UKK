<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Models\SiswaProfile;
use App\Models\WorkUnit;
use App\Models\User;
use App\Enums\PengajuanStatus;
use App\Enums\VerificationStatus;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for the perusahaan lowongan pages: the shared page header, the two
 * edit-form lock states (editable vs. frozen), the close-vacancy confirmation,
 * and the backend rule that keeps frozen fields from changing.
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

    /**
     * Menambahkan satu pengajuan pada lowongan sebagai pemicu status terkunci.
     */
    private function addApplicant(Lowongan $lowongan): Pengajuan
    {
        $student = User::factory()->create(['name' => 'SISWA PELAMAR']);
        $student->assignRole('siswa');

        SiswaProfile::query()->create([
            'user_id' => $student->id,
            'nisn' => '0099887766',
            'kelas' => 'XII RPL 1',
            'sekolah' => 'SMK Uji',
            'divisi' => 'Rekayasa Perangkat Lunak',
        ]);

        return Pengajuan::query()->create([
            'user_id' => $student->id,
            'lowongan_id' => $lowongan->id,
            'perusahaan_id' => $this->company->id,
            'status' => PengajuanStatus::Pending,
        ]);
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

    public function test_edit_form_shows_the_saved_values(): void
    {
        $lowongan = $this->makeVacancy([
            'posisi' => 'Backend Engineer',
            'divisi' => 'Teknologi Informasi',
            'deskripsi' => 'Membangun REST API.',
            'kuota' => 4,
            'tugas' => ['Membuat endpoint', 'Menulis migrasi'],
            'lokasi' => 'Sidoarjo',
        ]);

        $this->actingAs($this->manager)
            ->get(route('perusahaan.lowongan.edit', $lowongan->id))
            ->assertOk()
            ->assertSee('Backend Engineer')
            ->assertSee('Membangun REST API.')
            ->assertSee('Membuat endpoint')
            ->assertSee('Menulis migrasi')
            ->assertSee('Sidoarjo')
            ->assertSee('value="4"', false);
    }

    public function test_edit_form_with_applicants_locks_the_frozen_fields(): void
    {
        $lowongan = $this->makeVacancy();
        $this->addApplicant($lowongan);

        $html = $this->actingAs($this->manager)
            ->get(route('perusahaan.lowongan.edit', $lowongan->id))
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

    public function test_locked_fields_cannot_be_changed_but_description_and_quota_can(): void
    {
        $lowongan = $this->makeVacancy(['posisi' => 'Software Development']);
        $this->addApplicant($lowongan);

        // Mengubah posisi pada lowongan terkunci ditolak.
        $this->actingAs($this->manager)
            ->putJson(route('perusahaan.lowongan.update', $lowongan->id), [
                'posisi' => 'Posisi Baru',
                'deskripsi' => 'Deskripsi baru.',
                'kuota' => 5,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['posisi']);

        $this->assertSame('Software Development', $lowongan->fresh()->posisi);

        // Deskripsi dan kuota tetap dapat diperbarui.
        $this->actingAs($this->manager)
            ->putJson(route('perusahaan.lowongan.update', $lowongan->id), [
                'deskripsi' => 'Deskripsi baru.',
                'kuota' => 5,
            ])
            ->assertOk()
            ->assertJsonPath('lowongan.deskripsi', 'Deskripsi baru.')
            ->assertJsonPath('lowongan.kuota', 5);
    }

    public function test_unlocked_vacancy_can_change_any_field(): void
    {
        $lowongan = $this->makeVacancy();

        $this->actingAs($this->manager)
            ->putJson(route('perusahaan.lowongan.update', $lowongan->id), [
                'posisi' => 'Posisi Baru',
                'divisi' => 'Multimedia',
                'kuota' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('lowongan.posisi', 'Posisi Baru')
            ->assertJsonPath('lowongan.divisi', 'Multimedia');
    }

    public function test_edit_button_points_at_the_edit_route(): void
    {
        $lowongan = $this->makeVacancy(['posisi' => 'Ada Pelamar']);

        $html = $this->actingAs($this->manager)
            ->get(route('perusahaan.lowongan'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(
            route('perusahaan.lowongan.edit', ['lowongan' => '__ID__']),
            $html,
            'template URL edit ada di root'
        );

        $this->assertStringContainsString('data-edit-lowongan="' . $lowongan->id . '"', $html);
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
        // Kartu unit kini berasal dari database, jadi siapkan satu unit nyata.
        \App\Models\WorkUnit::query()->create([
            'perusahaan_id' => $this->company->id,
            'nama' => 'Engineering',
            'deskripsi' => 'Pengembangan & Pengujian Aplikasi',
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '15:00:00',
            'hari_kerja' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
            'is_active' => true,
        ]);

        $this->actingAs($this->manager)
            ->get(route('perusahaan.unit-kerja'))
            ->assertOk()
            ->assertSee('Unit &amp; Jam Kerja', false)
            ->assertSee('Total Unit Kerja')
            ->assertSee('Jam Kerja Standar Perusahaan')
            ->assertSee('Hari Kerja')
            ->assertSee('Istirahat Mulai')
            ->assertSee('Tambah Unit Kerja')
            ->assertSee('Engineering')
            ->assertSee('icon-edit.svg', false)
            ->assertSee('icon-hapus-putih.svg', false)
            ->assertSee('icon-check-putih.svg', false);
    }

    public function test_navigation_points_at_unit_kerja(): void
    {
        $routes = collect(app('router')->getRoutes())->map(fn ($route) => $route->getName());

        $this->assertTrue($routes->contains('perusahaan.unit-kerja'));
        $this->assertFalse($routes->contains('perusahaan.divisi'), 'route divisi sudah diganti');

        $this->actingAs($this->manager)
            ->get(route('perusahaan.unit-kerja'))
            ->assertOk()
            ->assertSee('Unit &amp; Jam Kerja', false);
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

    public function test_unit_kerja_page_has_the_three_popups(): void
    {
        $html = $this->actingAs($this->manager)
            ->get(route('perusahaan.unit-kerja'))
            ->assertOk()
            ->assertSee('id="unit-kerja-create"', false)
            ->assertSee('id="unit-kerja-edit"', false)
            ->assertSee('id="jam-kerja-edit"', false)
            ->assertSee('Buat Unit Kerja Baru')
            ->assertSee('Edit Jam Kerja Standar Perusahaan')
            ->assertSee('unit-kerja.js', false)
            ->getContent();

        // Each modal has exactly one trigger on this page; the unit card's edit
        // button only renders once a unit exists.
        $this->assertSame(1, substr_count($html, 'data-modal-open="unit-kerja-create"'));
        $this->assertSame(1, substr_count($html, 'data-modal-open="jam-kerja-edit"'));
    }

    public function test_unit_kerja_page_shows_a_unit_card_with_its_edit_trigger(): void
    {
        $unit = $this->makeWorkUnit();

        $html = $this->actingAs($this->manager)
            ->get(route('perusahaan.unit-kerja'))
            ->assertOk()
            ->assertSee('Engineering')
            ->assertSee('Lihat Detail')
            ->getContent();

        $this->assertStringContainsString('data-modal-open="unit-kerja-edit"', $html);
        $this->assertStringContainsString('data-unit-id="' . $unit->id . '"', $html);
        $this->assertStringContainsString(
            'href="' . route('perusahaan.unit-kerja.detail', $unit) . '"',
            $html,
            'tombol Lihat Detail mengarah ke halaman detail unit'
        );
    }

    public function test_unit_kerja_detail_page_renders_the_sliced_layout(): void
    {
        $unit = $this->makeWorkUnit();

        $html = $this->actingAs($this->manager)
            ->get(route('perusahaan.unit-kerja.detail', $unit))
            ->assertOk()
            ->assertSee('Detail Unit Kerja')
            ->assertSee('Kembali ke Unit Kerja')
            ->assertSee('Total Siswa')
            ->assertSee('Pembimbing')
            ->assertSee('Pak Ilham')
            ->assertSee('Atur jam kerja khusus')
            ->assertSee('Ikuti jam kerja perusahaan')
            ->assertSee('Daftar Siswa')
            ->assertSee('Ekspor Rekap')
            ->assertSee('icon-page-next.svg', false)
            ->assertSee('jam-kerja-mode', false)
            ->getContent();

        // The detail page reuses the unit-edit popup; the shared work-hours
        // fields are inline here, so this page has no jam-kerja modal.
        $this->assertStringContainsString('id="unit-kerja-edit"', $html);
        $this->assertStringNotContainsString('id="unit-kerja-create"', $html);
        $this->assertStringContainsString('data-modal-open="unit-kerja-edit"', $html);
    }

    /**
     * Unit kerja milik perusahaan penguji, dipakai halaman unit kerja.
     */
    private function makeWorkUnit(array $attributes = []): WorkUnit
    {
        return WorkUnit::query()->create(array_merge([
            'perusahaan_id' => $this->company->id,
            'nama' => 'Engineering',
            'deskripsi' => 'Pengembangan & Pengujian Aplikasi',
            'pembimbing_nama' => 'Pak Ilham',
            'pembimbing_hp' => '08222222222',
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '16:00:00',
            'istirahat_mulai' => '12:00:00',
            'istirahat_selesai' => '13:00:00',
            'hari_kerja' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
            'is_active' => true,
        ], $attributes));
    }

    public function test_dashboard_shows_the_unverified_state_for_a_new_company(): void
    {
        $this->actingAs($this->manager)
            ->get(route('perusahaan.dashboard'))
            ->assertOk()
            ->assertSee('Perusahaan Belum Terverifikasi')
            ->assertSee('Perusahaan Belum Dapat Menerbitkan Lowongan')
            ->assertSee('Kelengkapan Profil')
            ->assertSee('Lengkapi Profil Perusahaan')
            ->assertSee('Total Siswa PKL')
            ->assertSee('Pengajuan Menunggu Keputusan')
            ->assertSee('icon-circle-alert.svg', false);
    }

    public function test_dashboard_switches_to_the_verified_state(): void
    {
        $this->company->update([
            'status_verifikasi' => VerificationStatus::Terverifikasi,
            'verified_at' => now(),
        ]);

        $html = $this->actingAs($this->manager)
            ->get(route('perusahaan.dashboard'))
            ->assertOk()
            ->assertSee('Perusahaan Terverifikasi')
            ->assertSee('Pengisian Jurnal Hari Ini')
            ->assertSee('Absensi Hari Ini')
            ->assertSee('Lowongan Dibuka')
            ->assertSee('Izin Ketidakhadiran Masuk')
            ->assertSee('Kelola Lowongan')
            ->getContent();

        $this->assertStringNotContainsString('Perusahaan Belum Terverifikasi', $html);
        $this->assertStringNotContainsString('Perusahaan Belum Dapat Menerbitkan Lowongan', $html);
    }
}
