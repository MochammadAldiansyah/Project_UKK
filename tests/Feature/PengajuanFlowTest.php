<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\PengajuanStatus;
use App\Enums\PlacementStatus;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Models\SiswaProfile;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CompletesStudentProfile;
use Tests\TestCase;

/**
 * Class PengajuanFlowTest
 *
 * Menguji alur pengajuan PKL end-to-end: siswa melamar, kandidat tampil di lowongan
 * yang tepat pada role perusahaan, keputusan terima/tolak tersinkron ke Mitra PKL,
 * serta aktivasi Absensi & Jurnal berdasarkan periode pelaksanaan PKL.
 */
class PengajuanFlowTest extends TestCase
{
    use CompletesStudentProfile, RefreshDatabase;

    private User $companyUser;

    private Perusahaan $company;

    private Lowongan $frontendVacancy;

    private Lowongan $backendVacancy;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->companyUser = User::factory()->create(['name' => 'HRD Pengajuan']);
        $this->companyUser->assignRole('perusahaan');

        $this->company = Perusahaan::query()->create([
            'user_id' => $this->companyUser->id,
            'nama' => 'PT. UJI PENGAJUAN',
            'alamat' => 'Sidoarjo',
            'jam_masuk_mulai' => '06:00:00',
            'jam_masuk_selesai' => '07:00:00',
            'jam_pulang' => '15:00:00',
            'is_default' => true,
        ]);

        $this->frontendVacancy = $this->createVacancy('Frontend Developer', 'Frontend', 2, '2026-12-01', '2027-03-31');
        $this->backendVacancy = $this->createVacancy('Backend Developer', 'Backend', 2, '2026-12-01', '2027-03-31');

        $this->student = User::factory()->create(['name' => 'SISWA PELAMAR']);
        $this->student->assignRole('siswa');

        SiswaProfile::query()->create([
            'user_id' => $this->student->id,
            'nisn' => '1234567890',
            'kelas' => 'XII RPL 1',
            'sekolah' => 'SMK Uji',
            'divisi' => 'Rekayasa Perangkat Lunak',
            'no_hp' => '081200000001',
            'pembimbing_sekolah' => 'Pak Guru',
            'pembimbing_sekolah_hp' => '081200000002',
        ]);

        // Pengajuan hanya boleh dikirim bila profil lengkap.
        $this->completeStudentProfile($this->student);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createVacancy(string $posisi, string $divisi, int $kuota, string $mulai, string $selesai): Lowongan
    {
        return Lowongan::query()->create([
            'perusahaan_id' => $this->company->id,
            'posisi' => $posisi,
            'divisi' => $divisi,
            'mode_kerja' => 'WFO',
            'lokasi' => 'Sidoarjo',
            'deskripsi' => 'Lowongan ' . $posisi,
            'tugas' => ['Tugas contoh'],
            'kualifikasi' => ['Kualifikasi contoh'],
            'kompetensi' => ['RPL/PPLG'],
            'pertanyaan' => [
                ['pertanyaan' => 'Kenapa memilih divisi ini?', 'tipe' => 'esai'],
            ],
            'kuota' => $kuota,
            'dokumen' => ['CV'],
            'fasilitas' => ['Uang saku'],
            'jam_masuk_mulai' => '06:00:00',
            'jam_masuk_selesai' => '07:00:00',
            'jam_pulang' => '15:00:00',
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'is_active' => true,
            'status' => 'dibuka',
        ]);
    }

    /**
     * Mengirim lamaran siswa ke sebuah lowongan beserta jawaban pertanyaan wajib.
     */
    private function applyTo(Lowongan $lowongan, User $student): \Illuminate\Testing\TestResponse
    {
        $answers = collect($lowongan->pertanyaan ?? [])
            ->map(fn (): string => 'Jawaban uji untuk pertanyaan lowongan.')
            ->all();

        return $this->actingAs($student)->postJson(
            route('dashboard.siswa.lowongan.ajukan', $lowongan->id),
            ['jawaban' => $answers]
        );
    }

    public function test_student_can_apply_and_application_is_stored_with_pending_status(): void
    {
        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.lowongan.ajukan', $this->frontendVacancy->id), [
                'jawaban' => ['Saya ingin mendalami Frontend.'],
            ])
            ->assertCreated()
            ->assertJsonPath('pengajuan.status', 'pending');

        $this->assertDatabaseHas('pengajuans', [
            'user_id' => $this->student->id,
            'lowongan_id' => $this->frontendVacancy->id,
            'perusahaan_id' => $this->company->id,
            'status' => PengajuanStatus::Pending->value,
        ]);

        // Pengajuan tanpa menjawab pertanyaan lowongan ditolak backend.
        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.lowongan.ajukan', $this->frontendVacancy->id), ['jawaban' => ['']])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['jawaban']);

        $this->assertSame(1, Pengajuan::query()->where('lowongan_id', $this->frontendVacancy->id)->count());
    }

    public function test_duplicate_application_to_the_same_vacancy_is_rejected(): void
    {
        $this->applyTo($this->frontendVacancy, $this->student)->assertCreated();

        $this->applyTo($this->frontendVacancy, $this->student)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lowongan']);

        $this->assertSame(1, Pengajuan::query()->where('lowongan_id', $this->frontendVacancy->id)->count());
    }

    public function test_company_only_sees_candidates_of_the_selected_vacancy(): void
    {
        $otherStudent = User::factory()->create(['name' => 'SISWA BACKEND']);
        $otherStudent->assignRole('siswa');
        SiswaProfile::query()->create([
            'user_id' => $otherStudent->id,
            'nisn' => '999',
            'kelas' => 'XII RPL 2',
            'sekolah' => 'SMK Uji',
            'divisi' => 'Rekayasa Perangkat Lunak',
        ]);
        $this->completeStudentProfile($otherStudent);

        $this->applyTo($this->frontendVacancy, $this->student)->assertCreated();
        $this->applyTo($this->backendVacancy, $otherStudent)->assertCreated();

        // Halaman pengajuan khusus lowongan Frontend hanya menampilkan pelamarnya.
        $this->actingAs($this->companyUser)
            ->get(route('perusahaan.pengajuan', ['lowongan' => $this->frontendVacancy->id]))
            ->assertOk()
            ->assertSee('SISWA PELAMAR')
            ->assertDontSee('SISWA BACKEND');

        // Filter JSON juga memisahkan kandidat per lowongan.
        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.pengajuan', ['lowongan' => $this->backendVacancy->id]))
            ->assertOk()
            ->assertJsonCount(1, 'pengajuans')
            ->assertJsonPath('pengajuans.0.nama_siswa', 'SISWA BACKEND');

        // Kandidat Backend tidak boleh diproses lewat lowongan Frontend, namun keputusan
        // dilakukan per pengajuan; pastikan perusahaan lain tidak bisa memproses.
        $backendApplication = Pengajuan::query()
            ->where('lowongan_id', $this->backendVacancy->id)
            ->firstOrFail();

        $otherCompanyUser = User::factory()->create(['name' => 'HRD Lain']);
        $otherCompanyUser->assignRole('perusahaan');
        Perusahaan::query()->create([
            'user_id' => $otherCompanyUser->id,
            'nama' => 'PT. LAIN',
            'is_default' => false,
        ]);

        $this->actingAs($otherCompanyUser)
            ->patchJson(route('perusahaan.pengajuan.process', $backendApplication->id), ['status' => 'diterima'])
            ->assertForbidden();
    }

    public function test_accepting_creates_placement_and_activates_attendance_and_journal(): void
    {
        // Sebelum diterima: siswa belum punya mitra, absensi & jurnal terkunci.
        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertForbidden();

        $pengajuanId = (int) $this->applyTo($this->frontendVacancy, $this->student)
            ->assertCreated()
            ->json('pengajuan.id');

        Carbon::setTestNow(Carbon::create(2026, 12, 2, 7, 30, 0, 'Asia/Jakarta'));

        $this->actingAs($this->companyUser)
            ->patchJson(route('perusahaan.pengajuan.process', $pengajuanId), [
                'status' => PengajuanStatus::Diterima->value,
                'catatan_perusahaan' => 'Selamat bergabung.',
            ])
            ->assertOk()
            ->assertJsonPath('pengajuan.status', 'diterima');

        // Data peserta PKL dibuat & terhubung ke lowongan yang benar.
        $profile = SiswaProfile::query()->where('user_id', $this->student->id)->firstOrFail();
        $this->assertSame($this->company->id, $profile->perusahaan_id);
        $this->assertSame($this->frontendVacancy->id, $profile->lowongan_id);
        $this->assertSame('Frontend', $profile->divisi);

        // Mitra PKL Saya langsung menampilkan mitra aktif.
        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.mitra-pkl'))
            ->assertOk()
            ->assertJsonPath('has_active_placement', true)
            ->assertJsonPath('mitra.perusahaan_id', $this->company->id);

        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.mitra-pkl'))
            ->assertOk()
            ->assertSee('PT. UJI PENGAJUAN')
            ->assertSee('Frontend Developer')
            ->assertDontSee('Kamu belum memiliki Mitra Aktif');

        // Absensi & jurnal aktif pada hari kerja dalam periode PKL.
        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', 'checkin');

        // Siswa muncul di Kelola Siswa PKL perusahaan.
        $this->actingAs($this->companyUser)
            ->get(route('perusahaan.kelola-siswa'))
            ->assertOk()
            ->assertSee('SISWA PELAMAR');

        // Keputusan berulang ditolak.
        $this->actingAs($this->companyUser)
            ->patchJson(route('perusahaan.pengajuan.process', $pengajuanId), [
                'status' => PengajuanStatus::Diterima->value,
            ])
            ->assertStatus(422);
    }

    public function test_rejecting_keeps_history_and_does_not_create_placement(): void
    {
        $pengajuanId = (int) $this->applyTo($this->frontendVacancy, $this->student)
            ->assertCreated()
            ->json('pengajuan.id');

        $this->actingAs($this->companyUser)
            ->patchJson(route('perusahaan.pengajuan.process', $pengajuanId), [
                'status' => PengajuanStatus::Ditolak->value,
                'catatan_perusahaan' => 'Belum sesuai kebutuhan divisi.',
            ])
            ->assertOk()
            ->assertJsonPath('pengajuan.status', 'ditolak');

        $this->assertDatabaseHas('pengajuans', [
            'id' => $pengajuanId,
            'status' => PengajuanStatus::Ditolak->value,
            'catatan_perusahaan' => 'Belum sesuai kebutuhan divisi.',
        ]);

        $this->assertDatabaseHas('siswa_profiles', [
            'user_id' => $this->student->id,
            'perusahaan_id' => null,
        ]);

        // Pengajuan tersimpan sebagai riwayat pada Mitra PKL Saya.
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.mitra-pkl'))
            ->assertOk()
            ->assertSee('Frontend Developer')
            ->assertSee('Ditolak')
            ->assertSee('Belum sesuai kebutuhan divisi.');
    }

    public function test_quota_is_enforced_when_accepting(): void
    {
        $vacancy = $this->createVacancy('Single Slot', 'Frontend', 1, '2026-12-01', '2027-03-31');

        $applicants = collect();

        for ($i = 1; $i <= 2; $i++) {
            $student = User::factory()->create(['name' => "PELAMAR {$i}"]);
            $student->assignRole('siswa');
            SiswaProfile::query()->create([
                'user_id' => $student->id,
                'nisn' => "77{$i}",
                'kelas' => 'XII RPL 1',
                'sekolah' => 'SMK Uji',
                'divisi' => 'Rekayasa Perangkat Lunak',
            ]);
            $this->completeStudentProfile($student);

            $applicants->push((int) $this->applyTo($vacancy, $student)
                ->assertCreated()
                ->json('pengajuan.id'));
        }

        $this->actingAs($this->companyUser)
            ->patchJson(route('perusahaan.pengajuan.process', $applicants[0]), [
                'status' => PengajuanStatus::Diterima->value,
            ])
            ->assertOk();

        // Penerimaan kedua melebihi kuota -> ditolak backend.
        $this->actingAs($this->companyUser)
            ->patchJson(route('perusahaan.pengajuan.process', $applicants[1]), [
                'status' => PengajuanStatus::Diterima->value,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_placement_period_gates_attendance_and_journal_by_date(): void
    {
        $pengajuanId = (int) $this->applyTo($this->frontendVacancy, $this->student)
            ->json('pengajuan.id');

        // Lowongan berjalan 1 Des 2026 - 31 Mar 2027; diterima 20 Nov 2026.
        Carbon::setTestNow(Carbon::create(2026, 11, 20, 9, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->companyUser)
            ->patchJson(route('perusahaan.pengajuan.process', $pengajuanId), [
                'status' => PengajuanStatus::Diterima->value,
            ])
            ->assertOk();

        // Diterima tetapi periode belum dimulai: halaman terbuka, aksi dikunci backend.
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.absensi'))
            ->assertOk();

        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.disabled', true)
            ->assertJsonPath('buttonState.action', PlacementStatus::Scheduled->value);

        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'))
            ->assertStatus(422);

        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.jurnal.store'), [
                'kegiatan' => 'Praktik Kerja',
                'deskripsi' => 'Mengerjakan tugas harian yang diberikan pembimbing industri.',
            ])
            ->assertStatus(422);

        // Setelah periode berakhir: aksi baru juga ditutup, riwayat tetap ada.
        Carbon::setTestNow(Carbon::create(2027, 5, 1, 9, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', PlacementStatus::Completed->value)
            ->assertJsonPath('buttonState.disabled', true);

        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'))
            ->assertStatus(422);
    }

    public function test_attendance_and_journal_json_are_still_forbidden_without_placement(): void
    {
        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertForbidden()
            ->assertJsonPath('has_active_placement', false);

        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.jurnal'))
            ->assertForbidden()
            ->assertJsonPath('has_active_placement', false);

        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.jurnal.store'), [
                'kegiatan' => 'Praktik Kerja',
                'deskripsi' => 'Mencoba mengirim jurnal tanpa mitra aktif sama sekali.',
            ])
            ->assertForbidden();
    }

    public function test_student_pages_render_real_vacancy_and_company_data(): void
    {
        // Detail lowongan memakai data nyata, bukan slicing.
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.lowongan.show', $this->frontendVacancy->id))
            ->assertOk()
            ->assertSee('Frontend Developer')
            ->assertSee('PT. UJI PENGAJUAN')
            ->assertDontSee('PT Arunika Digital Nusantara');

        // Formulir pengajuan menampilkan profil nyata siswa.
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.lowongan.pengajuan', $this->frontendVacancy->id))
            ->assertOk()
            ->assertSee('SISWA PELAMAR')
            ->assertSee('1234567890')
            ->assertSee('SMK Uji')
            ->assertSee('081200000001')
            ->assertDontSee('NATHAN GRISELLA');

        // Daftar perusahaan & detailnya memakai data perusahaan nyata.
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.perusahaan'))
            ->assertOk()
            ->assertSee('PT. UJI PENGAJUAN')
            ->assertDontSee('PT Arunika Digital Nusantara');

        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.perusahaan.show', $this->company->id))
            ->assertOk()
            ->assertSee('PT. UJI PENGAJUAN')
            ->assertSee('Lowongan Tersedia');
    }
}