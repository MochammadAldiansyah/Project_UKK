<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PengajuanStatus;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Models\PklPlacement;
use App\Models\SiswaProfile;
use App\Models\User;
use App\Models\WorkUnit;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Class UnitKerjaIntegrationTest
 *
 * Menguji rantai integrasi Unit Kerja → Lowongan → Pengajuan → Penempatan →
 * Absensi/Jurnal, termasuk otorisasi lintas perusahaan, kuota, snapshot jadwal,
 * dan proteksi penghapusan unit yang masih dipakai.
 */
class UnitKerjaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Perusahaan $company;

    private WorkUnit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->manager = User::factory()->create(['name' => 'HRD UNIT']);
        $this->manager->assignRole('perusahaan');

        $this->company = Perusahaan::query()->create([
            'user_id' => $this->manager->id,
            'nama' => 'PT UNIT TEST',
            'alamat' => 'Sidoarjo',
            'jam_masuk_mulai' => '06:00:00',
            'jam_masuk_selesai' => '07:00:00',
            'jam_pulang' => '15:00:00',
            'istirahat_mulai' => '12:00:00',
            'istirahat_selesai' => '13:00:00',
            'hari_kerja' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
            'is_default' => true,
        ]);

        $this->unit = WorkUnit::query()->create([
            'perusahaan_id' => $this->company->id,
            'nama' => 'Engineering',
            'deskripsi' => 'Pengembangan aplikasi',
            'pembimbing_nama' => 'Pak Ilham',
            'pembimbing_hp' => '08222222222',
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '16:00:00',
            'istirahat_mulai' => '12:00:00',
            'istirahat_selesai' => '13:00:00',
            'hari_kerja' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Membuat satu pengajuan dari siswa baru pada sebuah lowongan.
     */
    private function makeApplication(Lowongan $lowongan, string $nama = 'SISWA UNIT'): Pengajuan
    {
        $student = User::factory()->create(['name' => $nama]);
        $student->assignRole('siswa');

        SiswaProfile::query()->create([
            'user_id' => $student->id,
            'nisn' => '1231231234',
            'kelas' => 'XII RPL 1',
            'sekolah' => 'SMK Unit',
            'divisi' => 'Rekayasa Perangkat Lunak',
        ]);

        return Pengajuan::query()->create([
            'user_id' => $student->id,
            'lowongan_id' => $lowongan->id,
            'perusahaan_id' => $this->company->id,
            'status' => PengajuanStatus::Pending,
        ]);
    }

    private function makeVacancy(int $kuota = 2): Lowongan
    {
        return Lowongan::query()->create([
            'perusahaan_id' => $this->company->id,
            'work_unit_id' => $this->unit->id,
            'posisi' => 'Software Development',
            'divisi' => $this->unit->nama,
            'mode_kerja' => 'WFO',
            'lokasi' => 'Sidoarjo',
            'kuota' => $kuota,
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '16:00:00',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-03-31',
            'is_active' => true,
            'status' => 'dibuka',
        ]);
    }

    public function test_company_can_create_unit_inheriting_company_hours(): void
    {
        $this->actingAs($this->manager)
            ->postJson(route('perusahaan.unit-kerja.store'), [
                'nama' => 'Desain',
                'deskripsi' => 'Desain antarmuka',
                'pembimbing_nama' => 'Bu Sari',
                'pembimbing_hp' => '08111111111',
            ])
            ->assertCreated()
            ->assertJsonPath('unit.nama', 'Desain')
            ->assertJsonPath('unit.jam_masuk_mulai', '06:00')
            ->assertJsonPath('unit.jam_pulang', '15:00');

        $this->assertDatabaseHas('work_units', [
            'perusahaan_id' => $this->company->id,
            'nama' => 'Desain',
        ]);
    }

    public function test_company_can_update_company_work_hours_with_break_and_workdays(): void
    {
        $this->actingAs($this->manager)
            ->putJson(route('perusahaan.unit-kerja.jam-kerja'), [
                'jam_masuk_mulai' => '07:00',
                'jam_masuk_selesai' => '08:00',
                'jam_pulang' => '16:00',
                'istirahat_mulai' => '12:00',
                'istirahat_selesai' => '13:00',
                'hari_kerja' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
            ])
            ->assertOk()
            ->assertJsonPath('company.istirahat_mulai', '12:00');

        $this->assertSame(
            ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
            $this->company->fresh()->hari_kerja
        );
    }

    public function test_company_cannot_touch_another_company_unit(): void
    {
        $otherManager = User::factory()->create(['name' => 'HRD LAIN']);
        $otherManager->assignRole('perusahaan');
        $otherCompany = Perusahaan::query()->create([
            'user_id' => $otherManager->id,
            'nama' => 'PT LAIN',
            'is_default' => false,
        ]);

        $this->actingAs($otherManager)
            ->get(route('perusahaan.unit-kerja.detail', $this->unit->id))
            ->assertForbidden();

        $this->actingAs($otherManager)
            ->putJson(route('perusahaan.unit-kerja.update', $this->unit->id), ['nama' => 'Hijack'])
            ->assertForbidden();

        $this->actingAs($otherManager)
            ->deleteJson(route('perusahaan.unit-kerja.destroy', $this->unit->id))
            ->assertForbidden();
    }

    public function test_unit_detail_counts_only_active_placements(): void
    {
        $vacancy = $this->makeVacancy();
        $application = $this->makeApplication($vacancy);

        // Terima siswa → penempatan aktif dibuat.
        $this->actingAs($this->manager)
            ->patchJson(route('perusahaan.pengajuan.process', $application->id), [
                'status' => PengajuanStatus::Diterima->value,
            ])
            ->assertOk();

        // Pengajuan lain yang masih pending tidak boleh dihitung sebagai siswa unit.
        $this->makeApplication($vacancy, 'SISWA PENDING');

        $this->actingAs($this->manager)
            ->getJson(route('perusahaan.unit-kerja.detail', $this->unit->id))
            ->assertOk()
            ->assertJsonPath('unit.jumlah_siswa', 1);

        $this->actingAs($this->manager)
            ->getJson(route('perusahaan.unit-kerja'))
            ->assertOk()
            ->assertJsonPath('units.0.jumlah_siswa', 1);
    }

    public function test_vacancy_creation_rejects_unit_from_another_company(): void
    {
        $otherManager = User::factory()->create(['name' => 'HRD LAIN 2']);
        $otherManager->assignRole('perusahaan');
        $otherCompany = Perusahaan::query()->create([
            'user_id' => $otherManager->id,
            'nama' => 'PT LAIN 2',
            'is_default' => false,
        ]);

        $foreignUnit = WorkUnit::query()->create([
            'perusahaan_id' => $otherCompany->id,
            'nama' => 'Foreign Unit',
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '16:00:00',
            'is_active' => true,
        ]);

        $this->actingAs($this->manager)
            ->postJson(route('perusahaan.lowongan.store'), [
                'work_unit_id' => $foreignUnit->id,
                'posisi' => 'Hijack Vacancy',
                'kuota' => 1,
                'pertanyaan' => [['pertanyaan' => 'Tes?', 'tipe' => 'esai']],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['work_unit_id']);
    }

    public function test_vacancy_uses_unit_hours_and_cannot_use_inactive_unit(): void
    {
        $this->actingAs($this->manager)
            ->postJson(route('perusahaan.lowongan.store'), [
                'work_unit_id' => $this->unit->id,
                'posisi' => 'Backend',
                'kuota' => 2,
                'pertanyaan' => [['pertanyaan' => 'Tes?', 'tipe' => 'esai']],
            ])
            ->assertCreated()
            ->assertJsonPath('lowongan.jam_pulang', '16:00')
            ->assertJsonPath('lowongan.work_unit_nama', 'Engineering');

        $this->unit->update(['is_active' => false]);

        $this->actingAs($this->manager)
            ->postJson(route('perusahaan.lowongan.store'), [
                'work_unit_id' => $this->unit->id,
                'posisi' => 'Backend 2',
                'kuota' => 1,
                'pertanyaan' => [['pertanyaan' => 'Tes?', 'tipe' => 'esai']],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['work_unit_id']);
    }

    public function test_acceptance_creates_single_placement_with_schedule_snapshot(): void
    {
        $vacancy = $this->makeVacancy();
        $application = $this->makeApplication($vacancy);

        $this->actingAs($this->manager)
            ->patchJson(route('perusahaan.pengajuan.process', $application->id), [
                'status' => PengajuanStatus::Diterima->value,
            ])
            ->assertOk();

        $placement = PklPlacement::query()->where('pengajuan_id', $application->id)->firstOrFail();

        $this->assertSame($this->unit->id, $placement->work_unit_id);
        $this->assertSame('08:00', substr($placement->jam_masuk_selesai, 0, 5));
        $this->assertSame('Pak Ilham', $placement->pembimbing_nama);
        $this->assertSame(PklPlacement::STATUS_ACTIVE, $placement->status);

        // Satu pengajuan tidak boleh menghasilkan penempatan ganda.
        $this->assertSame(1, PklPlacement::query()->where('pengajuan_id', $application->id)->count());

        // Keputusan kedua ditolak.
        $this->actingAs($this->manager)
            ->patchJson(route('perusahaan.pengajuan.process', $application->id), [
                'status' => PengajuanStatus::Diterima->value,
            ])
            ->assertStatus(422);
    }

    public function test_unit_schedule_change_does_not_alter_existing_placement_snapshot(): void
    {
        $vacancy = $this->makeVacancy();
        $application = $this->makeApplication($vacancy);

        $this->actingAs($this->manager)
            ->patchJson(route('perusahaan.pengajuan.process', $application->id), [
                'status' => PengajuanStatus::Diterima->value,
            ]);

        $placement = PklPlacement::query()->where('pengajuan_id', $application->id)->firstOrFail();

        // Ubah jam unit setelah siswa diterima.
        $this->actingAs($this->manager)
            ->putJson(route('perusahaan.unit-kerja.update', $this->unit->id), [
                'nama' => $this->unit->nama,
                'jam_masuk_mulai' => '09:00',
                'jam_masuk_selesai' => '10:00',
                'jam_pulang' => '18:00',
            ])
            ->assertOk();

        // Snapshot penempatan tidak boleh berubah.
        $this->assertSame('16:00', substr($placement->fresh()->jam_pulang, 0, 5));

        // Absensi siswa memakai jam snapshot (18:00 bukan jam berlaku).
        $student = $placement->user;
        $this->assertSame(
            '16:00',
            $this->app->make(\App\Services\AttendanceService::class)
                ->resolveScheduleForStudent($student, $this->company)['jam_pulang']
        );
    }

    public function test_unit_with_active_students_cannot_be_deactivated(): void
    {
        $vacancy = $this->makeVacancy();
        $application = $this->makeApplication($vacancy);

        $this->actingAs($this->manager)
            ->patchJson(route('perusahaan.pengajuan.process', $application->id), [
                'status' => PengajuanStatus::Diterima->value,
            ]);

        $this->actingAs($this->manager)
            ->deleteJson(route('perusahaan.unit-kerja.destroy', $this->unit->id))
            ->assertStatus(422);

        $this->assertTrue($this->unit->fresh()->is_active);
    }

    public function test_quota_is_enforced_across_placements(): void
    {
        $vacancy = $this->makeVacancy(kuota: 1);
        $first = $this->makeApplication($vacancy, 'SISWA SATU');
        $second = $this->makeApplication($vacancy, 'SISWA DUA');

        $this->actingAs($this->manager)
            ->patchJson(route('perusahaan.pengajuan.process', $first->id), [
                'status' => PengajuanStatus::Diterima->value,
            ])
            ->assertOk();

        $this->actingAs($this->manager)
            ->patchJson(route('perusahaan.pengajuan.process', $second->id), [
                'status' => PengajuanStatus::Diterima->value,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertSame(1, PklPlacement::query()->where('lowongan_id', $vacancy->id)->count());
    }

    public function test_student_without_placement_cannot_access_attendance_and_journal(): void
    {
        $student = User::factory()->create(['name' => 'SISWA BEBAS']);
        $student->assignRole('siswa');
        SiswaProfile::query()->create([
            'user_id' => $student->id,
            'nisn' => '555',
            'kelas' => 'XII RPL 1',
            'sekolah' => 'SMK Unit',
            'divisi' => 'Rekayasa Perangkat Lunak',
        ]);

        $this->actingAs($student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertForbidden();

        $this->actingAs($student)
            ->postJson(route('dashboard.siswa.jurnal.store'), [
                'kegiatan' => 'Praktik Kerja',
                'deskripsi' => 'Mencoba tanpa penempatan aktif sama sekali.',
            ])
            ->assertForbidden();
    }

    public function test_student_with_active_placement_can_access_attendance(): void
    {
        $vacancy = $this->makeVacancy();
        $application = $this->makeApplication($vacancy);

        Carbon::setTestNow(Carbon::create(2026, 12, 2, 7, 30, 0, 'Asia/Jakarta'));

        $this->actingAs($this->manager)
            ->patchJson(route('perusahaan.pengajuan.process', $application->id), [
                'status' => PengajuanStatus::Diterima->value,
            ]);

        $this->actingAs($application->user)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', 'checkin');
    }

    public function test_work_unit_pages_render_from_database(): void
    {
        $this->actingAs($this->manager)
            ->get(route('perusahaan.unit-kerja'))
            ->assertOk()
            ->assertSee('Engineering')
            ->assertSee('Pak Ilham');

        $this->actingAs($this->manager)
            ->get(route('perusahaan.unit-kerja.detail', $this->unit->id))
            ->assertOk()
            ->assertSee('Engineering')
            ->assertSee('Pak Ilham');
    }

    public function test_vacancy_form_lists_only_own_units(): void
    {
        $otherManager = User::factory()->create(['name' => 'HRD LAIN 3']);
        $otherManager->assignRole('perusahaan');
        $otherCompany = Perusahaan::query()->create([
            'user_id' => $otherManager->id,
            'nama' => 'PT LAIN 3',
            'is_default' => false,
        ]);

        WorkUnit::query()->create([
            'perusahaan_id' => $otherCompany->id,
            'nama' => 'Unit Asing',
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '16:00:00',
            'is_active' => true,
        ]);

        $this->actingAs($this->manager)
            ->get(route('perusahaan.lowongan.buat'))
            ->assertOk()
            ->assertSee('Engineering')
            ->assertDontSee('Unit Asing');
    }
}