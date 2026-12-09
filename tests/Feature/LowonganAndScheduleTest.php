<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\PengajuanStatus;
use App\Models\HariLibur;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Class LowonganAndScheduleTest
 *
 * Menguji endpoint lowongan PKL perusahaan, pengaturan jam kerja & hari libur,
 * pengajuan lamaran siswa, serta sinkronisasi otomatis jadwal absensi saat diterima.
 */
class LowonganAndScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $companyAUser;

    private Perusahaan $companyA;

    private User $companyBUser;

    private Perusahaan $companyB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->companyAUser = User::factory()->create(['name' => 'HRD Perusahaan A']);
        $this->companyAUser->assignRole('perusahaan');
        $this->companyA = Perusahaan::query()->create([
            'user_id' => $this->companyAUser->id,
            'nama' => 'PT. ALPHA TEKNOLOGI',
            'alamat' => 'Sidoarjo',
            'jam_masuk_mulai' => '06:00:00',
            'jam_masuk_selesai' => '07:00:00',
            'jam_pulang' => '15:00:00',
            'is_default' => true,
        ]);

        $this->companyBUser = User::factory()->create(['name' => 'HRD Perusahaan B']);
        $this->companyBUser->assignRole('perusahaan');
        $this->companyB = Perusahaan::query()->create([
            'user_id' => $this->companyBUser->id,
            'nama' => 'PT. BETA KREATIF',
            'alamat' => 'Surabaya',
            'jam_masuk_mulai' => '08:00:00',
            'jam_masuk_selesai' => '09:00:00',
            'jam_pulang' => '17:00:00',
            'is_default' => false,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_company_can_crud_vacancies_update_work_hours_and_manage_holidays(): void
    {
        // HTML routes tetap utuh tanpa mengubah tampilan.
        $this->actingAs($this->companyAUser)
            ->get(route('perusahaan.lowongan'))
            ->assertOk();

        $this->actingAs($this->companyAUser)
            ->get(route('perusahaan.pengajuan'))
            ->assertOk();

        // Buka lowongan dengan jam kerja khusus.
        $createResponse = $this->actingAs($this->companyAUser)
            ->postJson(route('perusahaan.lowongan.store'), [
                'posisi' => 'Backend Developer',
                'divisi' => 'Rekayasa Perangkat Lunak',
                'mode_kerja' => 'WFO',
                'lokasi' => 'Sidoarjo',
                'kuota' => 2,
                'jam_masuk_mulai' => '07:30',
                'jam_masuk_selesai' => '08:30',
                'jam_pulang' => '16:30',
            ]);

        $createResponse->assertCreated()
            ->assertJsonPath('lowongan.posisi', 'Backend Developer')
            ->assertJsonPath('lowongan.jam_masuk_mulai', '07:30')
            ->assertJsonPath('lowongan.jam_masuk_selesai', '08:30')
            ->assertJsonPath('lowongan.jam_pulang', '16:30')
            ->assertJsonPath('lowongan.sisa_kuota', 2);

        $lowonganId = (int) $createResponse->json('lowongan.id');

        // Buka lowongan kedua tanpa jam kerja -> mewarisi jam kerja default perusahaan A.
        $defaultHoursResponse = $this->actingAs($this->companyAUser)
            ->postJson(route('perusahaan.lowongan.store'), [
                'posisi' => 'QA Engineer',
                'divisi' => 'Rekayasa Perangkat Lunak',
                'kuota' => 1,
            ]);

        $defaultHoursResponse->assertCreated()
            ->assertJsonPath('lowongan.jam_masuk_mulai', '06:00')
            ->assertJsonPath('lowongan.jam_masuk_selesai', '07:00')
            ->assertJsonPath('lowongan.jam_pulang', '15:00');

        // Validasi jam kerja tidak valid harus ditolak.
        $this->actingAs($this->companyAUser)
            ->postJson(route('perusahaan.lowongan.store'), [
                'posisi' => 'Invalid Shift',
                'divisi' => 'Multimedia',
                'kuota' => 1,
                'jam_masuk_mulai' => '09:00',
                'jam_masuk_selesai' => '08:00',
                'jam_pulang' => '15:00',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['jam_masuk_selesai']);

        // Perusahaan B tidak boleh mengubah atau menghapus lowongan Perusahaan A.
        $this->actingAs($this->companyBUser)
            ->putJson(route('perusahaan.lowongan.update', $lowonganId), ['kuota' => 5])
            ->assertForbidden();

        // Perusahaan A mengubah jam kerja default perusahaan dan menambah hari libur khusus.
        $this->actingAs($this->companyAUser)
            ->putJson(route('perusahaan.jam-kerja.update'), [
                'jam_masuk_mulai' => '07:00',
                'jam_masuk_selesai' => '08:00',
                'jam_pulang' => '16:00',
            ])
            ->assertOk()
            ->assertJsonPath('jam_kerja.jam_pulang', '16:00');

        $holidayResponse = $this->actingAs($this->companyAUser)
            ->postJson(route('perusahaan.hari-libur.store'), [
                'tanggal' => '2026-12-24',
                'keterangan' => 'Cuti Bersama Perusahaan A',
            ])
            ->assertCreated();

        $holidayId = (int) $holidayResponse->json('hari_libur.id');

        // Hari libur nasional tidak boleh dihapus oleh perusahaan.
        $nationalHoliday = HariLibur::query()->create([
            'perusahaan_id' => null,
            'tanggal' => '2026-12-25',
            'keterangan' => 'Hari Raya Natal',
        ]);

        $this->actingAs($this->companyAUser)
            ->deleteJson(route('perusahaan.hari-libur.destroy', $nationalHoliday->id))
            ->assertForbidden();

        $this->actingAs($this->companyAUser)
            ->deleteJson(route('perusahaan.hari-libur.destroy', $holidayId))
            ->assertOk();

        $this->actingAs($this->companyAUser)
            ->deleteJson(route('perusahaan.lowongan.destroy', $lowonganId))
            ->assertOk();
    }

    public function test_accepting_students_in_different_companies_auto_configures_their_attendance_schedules(): void
    {
        $lowonganA = Lowongan::query()->create([
            'perusahaan_id' => $this->companyA->id,
            'posisi' => 'Web Backend',
            'divisi' => 'Rekayasa Perangkat Lunak',
            'mode_kerja' => 'WFO',
            'lokasi' => 'Sidoarjo',
            'kuota' => 2,
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '16:00:00',
            'is_active' => true,
        ]);

        $lowonganB = Lowongan::query()->create([
            'perusahaan_id' => $this->companyB->id,
            'posisi' => 'UI/UX Designer',
            'divisi' => 'Multimedia',
            'mode_kerja' => 'Hybrid',
            'lokasi' => 'Surabaya',
            'kuota' => 1,
            'jam_masuk_mulai' => '09:30:00',
            'jam_masuk_selesai' => '10:30:00',
            'jam_pulang' => '18:30:00',
            'is_active' => true,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 8, 9, 0, 0, 'Asia/Jakarta'));

        $studentA = User::factory()->create(['name' => 'SISWA ALPHA']);
        $studentA->assignRole('siswa');

        $studentB = User::factory()->create(['name' => 'SISWA BETA']);
        $studentB->assignRole('siswa');

        // Halaman HTML siswa tetap utuh dan JSON list lowongan berjalan.
        $this->actingAs($studentA)->get(route('dashboard.siswa.lowongan'))->assertOk();
        $this->actingAs($studentA)->get(route('dashboard.siswa.mitra-pkl'))->assertOk();

        $this->actingAs($studentA)
            ->getJson(route('dashboard.siswa.lowongan', ['lokasi' => 'Surabaya']))
            ->assertOk()
            ->assertJsonCount(1, 'lowongans')
            ->assertJsonPath('lowongans.0.id', $lowonganB->id);

        // Siswa A melamar ke Lowongan A (dan juga melamar ke Lowongan B sebagai cadangan).
        $applyA = $this->actingAs($studentA)
            ->postJson(route('dashboard.siswa.lowongan.ajukan', $lowonganA->id), [
                'catatan_siswa' => 'Siap belajar backend Laravel.',
            ])
            ->assertCreated();

        $this->actingAs($studentA)
            ->postJson(route('dashboard.siswa.lowongan.ajukan', $lowonganB->id))
            ->assertCreated();

        // Lamaran duplikat ke lowongan yang sama ditolak.
        $this->actingAs($studentA)
            ->postJson(route('dashboard.siswa.lowongan.ajukan', $lowonganA->id))
            ->assertStatus(422);

        $applyB = $this->actingAs($studentB)
            ->postJson(route('dashboard.siswa.lowongan.ajukan', $lowonganB->id))
            ->assertCreated();

        $pengajuanAId = (int) $applyA->json('pengajuan.id');
        $pengajuanBId = (int) $applyB->json('pengajuan.id');

        // Perusahaan A menerima Siswa A -> otomatis menempatkan & menyetel jam kerja Lowongan A,
        // serta menutup lamaran pending Siswa A di Lowongan B.
        $this->actingAs($this->companyAUser)
            ->patchJson(route('perusahaan.pengajuan.process', $pengajuanAId), [
                'status' => PengajuanStatus::Diterima->value,
                'catatan_perusahaan' => 'Selamat bergabung.',
            ])
            ->assertOk()
            ->assertJsonPath('pengajuan.status', 'diterima');

        // Perusahaan B menerima Siswa B -> otomatis menyetel jam kerja Lowongan B.
        $this->actingAs($this->companyBUser)
            ->patchJson(route('perusahaan.pengajuan.process', $pengajuanBId), [
                'status' => PengajuanStatus::Diterima->value,
            ])
            ->assertOk()
            ->assertJsonPath('pengajuan.status', 'diterima');

        // Siswa lain tidak bisa lagi melamar Lowongan B karena kuota (1) sudah penuh.
        $studentC = User::factory()->create(['name' => 'SISWA CADANGAN']);
        $studentC->assignRole('siswa');
        $this->actingAs($studentC)
            ->postJson(route('dashboard.siswa.lowongan.ajukan', $lowonganB->id))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lowongan']);

        $studentA->refresh();
        $studentB->refresh();

        // Pastikan Mitra PKL Siswa A & B langsung menampilkan jadwal perusahaannya masing-masing.
        $this->actingAs($studentA)
            ->getJson(route('dashboard.siswa.mitra-pkl'))
            ->assertOk()
            ->assertJsonPath('mitra.perusahaan_id', $this->companyA->id)
            ->assertJsonPath('mitra.jadwal.jam_masuk_mulai', '07:00')
            ->assertJsonPath('mitra.jadwal.jam_masuk_selesai', '08:00')
            ->assertJsonPath('mitra.jadwal.jam_pulang', '16:00');

        $this->actingAs($studentB)
            ->getJson(route('dashboard.siswa.mitra-pkl'))
            ->assertOk()
            ->assertJsonPath('mitra.perusahaan_id', $this->companyB->id)
            ->assertJsonPath('mitra.jadwal.jam_masuk_mulai', '09:30')
            ->assertJsonPath('mitra.jadwal.jam_masuk_selesai', '10:30')
            ->assertJsonPath('mitra.jadwal.jam_pulang', '18:30');

        // Uji langsung di sistem absensi pada pukul 09:15 WIB:
        // Siswa A (batas 08:00) tercatat Terlambat, sedangkan Siswa B (buka 09:30) masih menunggu jam buka.
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 9, 15, 0, 'Asia/Jakarta'));

        $this->actingAs($studentA)
            ->postJson(route('dashboard.siswa.absensi.store'))
            ->assertOk()
            ->assertJsonPath('rows.0.is_terlambat', true);

        $this->actingAs($studentB)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', 'waiting_checkin')
            ->assertJsonPath('buttonState.disabled', true);

        // Jika Perusahaan A mengupdate jam kerja Lowongan A, profil Siswa A ikut tersinkron.
        $this->actingAs($this->companyAUser)
            ->putJson(route('perusahaan.lowongan.update', $lowonganA->id), [
                'jam_masuk_mulai' => '08:00',
                'jam_masuk_selesai' => '09:00',
                'jam_pulang' => '17:00',
            ])
            ->assertOk();

        $studentA->refresh();

        $this->actingAs($studentA)
            ->getJson(route('dashboard.siswa.mitra-pkl'))
            ->assertOk()
            ->assertJsonPath('mitra.jadwal.jam_pulang', '17:00');

        // Pada hari kerja berikutnya (2026-12-09) pukul 17:15:
        // Siswa A (pulang 17:00) belum absen -> Alpha; Siswa B (pulang 18:30) belum absen -> masih Belum Absen.
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 17, 15, 0, 'Asia/Jakarta'));

        $this->actingAs($studentA)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', 'alpha')
            ->assertJsonPath('summary.total_alpha', 1);

        $this->actingAs($this->companyBUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-09']))
            ->assertOk()
            ->assertJsonPath('stats.total_alpha', 0)
            ->assertJsonPath('stats.belum_absen', 1);

        $this->assertSame(
            PengajuanStatus::Ditolak,
            Pengajuan::query()->where('user_id', $studentA->id)->where('lowongan_id', $lowonganB->id)->firstOrFail()->status
        );
    }
}
