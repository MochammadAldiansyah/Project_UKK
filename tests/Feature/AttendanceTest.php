<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Perusahaan;
use App\Models\SiswaProfile;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Class AttendanceTest
 *
 * Menguji seluruh alur absensi siswa PKL secara real-time, aturan jam masuk (05:00 - 07:00)
 * dan jam pulang (15:00) perusahaan, integrasi ke halaman perusahaan, filter & pencarian,
 * serta akurasi seluruh card ringkasan statistik.
 */
class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private Perusahaan $company;

    private User $companyUser;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->companyUser = User::factory()->create(['name' => 'HRD Test']);
        $this->companyUser->assignRole('perusahaan');

        $this->company = Perusahaan::query()->create([
            'user_id' => $this->companyUser->id,
            'nama' => 'PT. HUMMA TEKNOLOGI INDONESIA',
            'alamat' => 'Perum Gpa Blok A',
            'jam_masuk_mulai' => '05:00:00',
            'jam_masuk_selesai' => '07:00:00',
            'jam_pulang' => '15:00:00',
            'is_default' => true,
        ]);

        $this->student = User::factory()->create(['name' => 'NOVITA HERAWATI LIONO']);
        $this->student->assignRole('siswa');

        SiswaProfile::query()->create([
            'user_id' => $this->student->id,
            'perusahaan_id' => $this->company->id,
            'nisn' => '0064821940',
            'kelas' => 'XII RPL 1',
            'sekolah' => 'SMK Antariksa 1 Sidoarjo',
            'divisi' => 'Rekayasa Perangkat Lunak',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_student_cannot_check_in_before_company_start_time(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 4, 59, 0, 'Asia/Jakarta'));

        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', 'waiting_checkin')
            ->assertJsonPath('buttonState.disabled', true);

        $response = $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['absensi']);

        $this->assertDatabaseCount('absensis', 0);
    }

    public function test_student_cannot_check_in_at_or_after_checkout_time(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 15, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', 'closed')
            ->assertJsonPath('buttonState.disabled', true);

        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['absensi']);

        $this->assertDatabaseCount('absensis', 0);
    }

    public function test_student_can_check_in_on_time_between_05_00_and_07_00(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 6, 45, 0, 'Asia/Jakarta'));

        $response = $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'));

        $response->assertOk()
            ->assertJsonPath('action_type', 'checkin')
            ->assertJsonPath('buttonState.action', 'waiting_checkout')
            ->assertJsonPath('buttonState.disabled', true)
            ->assertJsonPath('summary.total_absensi', 1)
            ->assertJsonPath('summary.total_kehadiran', 1)
            ->assertJsonPath('rows.0.jam_masuk', '06:45')
            ->assertJsonPath('rows.0.is_terlambat', false)
            ->assertJsonPath('rows.0.jam_masuk_badge_class', 'bg-[#e6fcee] text-[#004e1d]');

        $this->assertDatabaseHas('absensis', [
            'user_id' => $this->student->id,
            'perusahaan_id' => $this->company->id,
            'status' => AttendanceStatus::Hadir->value,
            'is_terlambat' => false,
        ]);
    }

    public function test_student_check_in_at_07_01_is_marked_late_with_red_badge(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 7, 1, 0, 'Asia/Jakarta'));

        $response = $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'));

        $response->assertOk()
            ->assertJsonPath('action_type', 'checkin')
            ->assertJsonPath('rows.0.jam_masuk', '07:01')
            ->assertJsonPath('rows.0.is_terlambat', true)
            ->assertJsonPath('rows.0.jam_masuk_badge_class', 'bg-[#fde6e6] text-[#6b0101]');

        $this->assertDatabaseHas('absensis', [
            'user_id' => $this->student->id,
            'is_terlambat' => true,
        ]);
    }

    public function test_student_cannot_check_out_before_15_00_and_can_check_out_at_15_00(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 6, 30, 0, 'Asia/Jakarta'));
        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'))
            ->assertOk();

        // Sebelum jam 15:00 harus ditolak
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 14, 59, 0, 'Asia/Jakarta'));
        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['absensi']);

        // Tepat / lewat jam 15:00 tombol terbuka kembali dan berhasil absen pulang
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 15, 3, 0, 'Asia/Jakarta'));
        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', 'checkout')
            ->assertJsonPath('buttonState.disabled', false);

        $checkoutResponse = $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'));

        $checkoutResponse->assertOk()
            ->assertJsonPath('action_type', 'checkout')
            ->assertJsonPath('rows.0.jam_masuk', '06:30')
            ->assertJsonPath('rows.0.jam_pulang', '15:03')
            ->assertJsonPath('buttonState.action', 'done')
            ->assertJsonPath('buttonState.disabled', true);
    }

    public function test_student_dashboard_and_database_seeder_work_idempotently(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 6, 45, 0, 'Asia/Jakarta'));

        $this->seed();
        $this->seed();

        $seededStudent = User::query()->where('email', 'test@example.com')->firstOrFail();

        $this->actingAs($seededStudent)
            ->get(route('dashboard.siswa'))
            ->assertOk()
            ->assertSee('PT. HUMMA TEKNOLOGI INDONESIA');
    }

    public function test_student_attendance_integrates_in_realtime_with_company_table_and_cards(): void
    {
        $secondStudent = User::factory()->create(['name' => 'BIMA LALA LELE']);
        $secondStudent->assignRole('siswa');
        SiswaProfile::query()->create([
            'user_id' => $secondStudent->id,
            'perusahaan_id' => $this->company->id,
            'divisi' => 'Multimedia',
        ]);

        $thirdStudent = User::factory()->create(['name' => 'JEKLI']);
        $thirdStudent->assignRole('siswa');
        SiswaProfile::query()->create([
            'user_id' => $thirdStudent->id,
            'perusahaan_id' => $this->company->id,
            'divisi' => 'Rekayasa Perangkat Lunak',
        ]);

        // Siswa 1 absen tepat waktu
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 6, 55, 0, 'Asia/Jakarta'));
        $this->actingAs($this->student)->postJson(route('dashboard.siswa.absensi.store'))->assertOk();

        // Siswa 2 mengajukan izin
        $this->actingAs($secondStudent)->postJson(route('dashboard.siswa.absensi.izin'), [
            'status' => 'izin',
            'keterangan' => 'Acara keluarga',
        ])->assertOk();

        // Siswa 3 belum absen
        $companyResponse = $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-01']));

        $companyResponse->assertOk()
            ->assertJsonPath('stats.total_siswa', 3)
            ->assertJsonPath('stats.total_kehadiran', 1)
            ->assertJsonPath('stats.belum_absen', 1)
            ->assertJsonPath('stats.total_izin_sakit', 1)
            ->assertJsonPath('stats.total_alpha', 0);

        // Uji pencarian nama siswa di halaman perusahaan
        $searchResponse = $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', [
                'tanggal' => '2026-12-01',
                'search' => 'NOVITA',
            ]));

        $searchResponse->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.name', 'NOVITA HERAWATI LIONO')
            ->assertJsonPath('rows.0.jam_masuk', '06:55');

        // Uji filter divisi Multimedia
        $divisiResponse = $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', [
                'tanggal' => '2026-12-01',
                'divisi' => 'Multimedia',
            ]));

        $divisiResponse->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.name', 'BIMA LALA LELE')
            ->assertJsonPath('rows.0.status_label', 'Izin');

        // Uji filter status Belum Absen
        $belumAbsenResponse = $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', [
                'tanggal' => '2026-12-01',
                'status' => 'belum_absen',
            ]));

        $belumAbsenResponse->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.name', 'JEKLI')
            ->assertJsonPath('rows.0.status_label', 'Belum Absen');
    }

    public function test_company_and_student_pages_render_and_export_csv(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 7, 10, 0, 'Asia/Jakarta'));

        Absensi::query()->create([
            'user_id' => $this->student->id,
            'perusahaan_id' => $this->company->id,
            'tanggal' => '2026-12-01',
            'status' => AttendanceStatus::Hadir,
            'jam_masuk' => '07:10:00',
            'is_terlambat' => true,
            'keterangan' => 'Terlambat 10 menit',
        ]);

        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertSee('NOVITA HERAWATI LIONO')
            ->assertSee('07:10');

        $this->actingAs($this->companyUser)
            ->get(route('perusahaan.absensi'))
            ->assertOk()
            ->assertSee('NOVITA HERAWATI LIONO')
            ->assertSee('07:10');

        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.absensi.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->actingAs($this->companyUser)
            ->get(route('perusahaan.absensi.export', ['tanggal' => '2026-12-01']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_roles_are_enforced_for_attendance_routes(): void
    {
        $this->actingAs($this->student)
            ->get(route('perusahaan.absensi'))
            ->assertForbidden();

        $this->actingAs($this->companyUser)
            ->postJson(route('dashboard.siswa.absensi.store'))
            ->assertForbidden();
    }

    public function test_leave_modal_validates_short_reason_and_invalid_date_range(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 8, 0, 0, 'Asia/Jakarta'));

        // Keterangan terlalu singkat (< 10 karakter) harus mengembalikan pesan error pada field keterangan
        $shortReasonResponse = $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.izin'), [
                'status' => 'sakit',
                'tanggal_mulai' => '2026-12-02',
                'tanggal_selesai' => '2026-12-02',
                'keterangan' => 'Demam',
            ]);

        $shortReasonResponse->assertStatus(422)
            ->assertJsonValidationErrors(['keterangan']);

        // Tanggal selesai lebih awal dari tanggal mulai harus ditolak
        $invalidRangeResponse = $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.izin'), [
                'status' => 'izin',
                'tanggal_mulai' => '2026-12-05',
                'tanggal_selesai' => '2026-12-03',
                'keterangan' => 'Keperluan keluarga mendadak di luar kota.',
            ]);

        $invalidRangeResponse->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal_selesai']);
    }

    public function test_student_can_submit_dispensasi_date_range_with_attachment_and_syncs_with_company(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 8, 0, 0, 'Asia/Jakarta'));

        $file = UploadedFile::fake()->create('surat-tugas.pdf', 512, 'application/pdf');

        $response = $this->actingAs($this->student)
            ->post(route('dashboard.siswa.absensi.izin'), [
                'status' => 'dispensasi',
                'tanggal_mulai' => '2026-12-02',
                'tanggal_selesai' => '2026-12-04',
                'keterangan' => 'Mengikuti lomba kompetensi siswa tingkat provinsi.',
                'lampiran' => $file,
            ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('summary.total_absensi', 3)
            ->assertJsonPath('summary.total_izin_sakit', 3)
            ->assertJsonPath('buttonState.action', 'leave')
            ->assertJsonPath('buttonState.disabled', true);

        $this->assertDatabaseCount('absensis', 3);

        $firstRecord = Absensi::query()->where('user_id', $this->student->id)->firstOrFail();
        $this->assertNotNull($firstRecord->lampiran_path);
        Storage::disk('public')->assertExists($firstRecord->lampiran_path);

        // Pastikan status dispensasi juga terintegrasi ke halaman perusahaan pada tanggal dalam rentang
        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-03']))
            ->assertOk()
            ->assertJsonPath('stats.total_izin_sakit', 1)
            ->assertJsonPath('stats.belum_absen', 0)
            ->assertJsonPath('rows.0.status_label', 'Dispensasi');
    }

    public function test_overlapping_leave_date_cleans_up_uploaded_attachment(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 6, 30, 0, 'Asia/Jakarta'));

        // Siswa sudah absen masuk pada 2026-12-02
        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'))
            ->assertOk();

        $file = UploadedFile::fake()->create('surat-sakit.pdf', 256, 'application/pdf');

        $response = $this->actingAs($this->student)
            ->post(route('dashboard.siswa.absensi.izin'), [
                'status' => 'sakit',
                'tanggal_mulai' => '2026-12-02',
                'tanggal_selesai' => '2026-12-03',
                'keterangan' => 'Sakit demam dan harus istirahat di rumah.',
                'lampiran' => $file,
            ], ['Accept' => 'application/json']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal_mulai']);

        // Pastikan record tetap hanya 1 dan file orphan dihapus
        $this->assertDatabaseCount('absensis', 1);
        $this->assertSame([], Storage::disk('public')->allFiles('absensi-lampiran'));
    }

    public function test_leave_button_is_disabled_during_active_leave_range_and_re_enables_on_return_date(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 8, 0, 0, 'Asia/Jakarta'));

        // Sebelum mengajukan izin, tombol Buat Izin aktif
        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('leaveButtonState.disabled', false);

        // Siswa mengajukan izin pada hari kerja: Selasa 1 s/d Kamis 3 Desember 2026
        $submitResponse = $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.izin'), [
                'status' => 'izin',
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-03',
                'keterangan' => 'Menghadiri acara keluarga di luar kota.',
            ]);

        $submitResponse->assertOk()
            ->assertJsonPath('leaveButtonState.disabled', true)
            ->assertJsonPath('leaveButtonState.until', '2026-12-03')
            ->assertJsonPath('leaveButtonState.return_date', '2026-12-04');

        // Pada tanggal 2 Desember (masih masa izin), tombol tetap disable dan pengajuan baru ditolak
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 8, 0, 0, 'Asia/Jakarta'));
        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('leaveButtonState.disabled', true);

        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.izin'), [
                'status' => 'sakit',
                'tanggal_mulai' => '2026-12-02',
                'tanggal_selesai' => '2026-12-02',
                'keterangan' => 'Masih kurang sehat dan butuh istirahat.',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        // Pada tanggal 4 Desember (kembali masuk), tombol Buat Izin otomatis terbuka kembali
        Carbon::setTestNow(Carbon::create(2026, 12, 4, 8, 0, 0, 'Asia/Jakarta'));
        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('leaveButtonState.disabled', false);
    }

    public function test_absent_student_without_leave_is_recorded_as_alpha_after_checkout_and_weekends_are_skipped(): void
    {
        // Kamis 2026-12-03 siswa hadir, Jumat 2026-12-04 tidak absen & tidak izin.
        Absensi::query()->create([
            'user_id' => $this->student->id,
            'perusahaan_id' => $this->company->id,
            'tanggal' => '2026-12-03',
            'status' => AttendanceStatus::Hadir,
            'jam_masuk' => '06:30:00',
            'is_terlambat' => false,
        ]);

        // Cek di Senin 2026-12-07 pukul 15:01 (setelah jam pulang 15:00):
        // Jumat (2026-12-04) & Senin (2026-12-07) tercatat Alpha, Sabtu (5) & Minggu (6) libur (tidak tercatat Alpha).
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 15, 1, 0, 'Asia/Jakarta'));

        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', 'alpha')
            ->assertJsonPath('buttonState.disabled', true)
            ->assertJsonPath('summary.total_kehadiran', 1)
            ->assertJsonPath('summary.total_alpha', 2)
            ->assertJsonPath('summary.total_absensi', 3);

        $this->assertTrue(
            Absensi::query()
                ->where('user_id', $this->student->id)
                ->whereDate('tanggal', '2026-12-04')
                ->where('status', AttendanceStatus::Alpha->value)
                ->exists()
        );
        $this->assertTrue(
            Absensi::query()
                ->where('user_id', $this->student->id)
                ->whereDate('tanggal', '2026-12-07')
                ->where('status', AttendanceStatus::Alpha->value)
                ->exists()
        );
        $this->assertFalse(
            Absensi::query()
                ->where('user_id', $this->student->id)
                ->whereDate('tanggal', '2026-12-05')
                ->exists()
        );
        $this->assertFalse(
            Absensi::query()
                ->where('user_id', $this->student->id)
                ->whereDate('tanggal', '2026-12-06')
                ->exists()
        );

        // Halaman perusahaan ikut menampilkan Alpha untuk tanggal 2026-12-07.
        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-07']))
            ->assertOk()
            ->assertJsonPath('stats.total_alpha', 1)
            ->assertJsonPath('stats.belum_absen', 0)
            ->assertJsonPath('rows.0.status_key', AttendanceStatus::Alpha->value);
    }

    public function test_saturday_and_sunday_are_holidays_for_attendance_leave_and_company_monitoring(): void
    {
        // Sabtu 2026-12-05 adalah hari libur.
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 8, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', 'holiday')
            ->assertJsonPath('buttonState.disabled', true);

        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['absensi']);

        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.izin'), [
                'status' => 'izin',
                'tanggal_mulai' => '2026-12-05',
                'tanggal_selesai' => '2026-12-06',
                'keterangan' => 'Keperluan keluarga di akhir pekan.',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['tanggal_mulai']);

        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-05']))
            ->assertOk()
            ->assertJsonPath('stats.belum_absen', 0)
            ->assertJsonPath('stats.total_alpha', 0)
            ->assertJsonPath('rows.0.status_key', 'libur')
            ->assertJsonPath('rows.0.status_label', 'Libur');

        // Pengajuan izin melintasi akhir pekan (Jumat 4 s/d Senin 7 Des) hanya menyimpan 2 hari kerja.
        Carbon::setTestNow(Carbon::create(2026, 12, 4, 8, 0, 0, 'Asia/Jakarta'));
        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.izin'), [
                'status' => 'izin',
                'tanggal_mulai' => '2026-12-04',
                'tanggal_selesai' => '2026-12-07',
                'keterangan' => 'Acara keluarga luar kota selama beberapa hari.',
            ])
            ->assertOk()
            ->assertJsonPath('summary.total_izin_sakit', 2);

        $this->assertDatabaseCount('absensis', 2);

        // Detail izin perusahaan tetap menggabungkan Jumat dan Senin sebagai 1 rentang pengajuan.
        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi.izin.detail', [
                'student' => $this->student->id,
                'tanggal' => '2026-12-04',
            ]))
            ->assertOk()
            ->assertJsonPath('tanggal_mulai', '2026-12-04')
            ->assertJsonPath('tanggal_selesai', '2026-12-07')
            ->assertJsonPath('jumlah_hari', 2);
    }

    public function test_students_follow_their_company_and_custom_lowongan_work_hours_automatically(): void
    {
        $companyBUser = User::factory()->create(['name' => 'HRD Perusahaan B']);
        $companyBUser->assignRole('perusahaan');

        $companyB = Perusahaan::query()->create([
            'user_id' => $companyBUser->id,
            'nama' => 'PT. MITRA DUA',
            'alamat' => 'Surabaya',
            'jam_masuk_mulai' => '08:00:00',
            'jam_masuk_selesai' => '09:00:00',
            'jam_pulang' => '17:00:00',
            'is_default' => false,
        ]);

        // Siswa B mengikuti jam perusahaan B (08:00 - 09:00, pulang 17:00).
        $studentB = User::factory()->create(['name' => 'SISWA B']);
        $studentB->assignRole('siswa');
        SiswaProfile::query()->create([
            'user_id' => $studentB->id,
            'perusahaan_id' => $companyB->id,
            'divisi' => 'Multimedia',
        ]);

        // Siswa C di perusahaan B dengan jam khusus lowongan (09:00 - 10:00, pulang 18:00).
        $studentC = User::factory()->create(['name' => 'SISWA C']);
        $studentC->assignRole('siswa');
        SiswaProfile::query()->create([
            'user_id' => $studentC->id,
            'perusahaan_id' => $companyB->id,
            'divisi' => 'Digital Marketing',
            'jam_masuk_mulai' => '09:00:00',
            'jam_masuk_selesai' => '10:00:00',
            'jam_pulang' => '18:00:00',
        ]);

        // Pukul 08:30 WIB: Siswa A terlambat (>07:00), Siswa B tepat waktu (<=09:00), Siswa C belum buka (<09:00).
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 8, 30, 0, 'Asia/Jakarta'));

        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'))
            ->assertOk()
            ->assertJsonPath('rows.0.is_terlambat', true);

        $this->actingAs($studentB)
            ->postJson(route('dashboard.siswa.absensi.store'))
            ->assertOk()
            ->assertJsonPath('rows.0.is_terlambat', false);

        $this->actingAs($studentC)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', 'waiting_checkin')
            ->assertJsonPath('buttonState.disabled', true);

        // Pukul 15:30 WIB pada hari kerja berikutnya (2026-12-09):
        // Siswa A (pulang 15:00) jika tidak absen tercatat Alpha; Siswa B (17:00) & C (18:00) masih Belum Absen.
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 6, 0, 0, 'Asia/Jakarta'));
        $absentA = User::factory()->create(['name' => 'SISWA ABSEN A']);
        $absentA->assignRole('siswa');
        SiswaProfile::query()->create([
            'user_id' => $absentA->id,
            'perusahaan_id' => $this->company->id,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 9, 15, 30, 0, 'Asia/Jakarta'));

        $this->actingAs($absentA)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', 'alpha')
            ->assertJsonPath('summary.total_alpha', 1);

        $this->actingAs($companyBUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-09']))
            ->assertOk()
            ->assertJsonPath('stats.total_alpha', 0)
            ->assertJsonPath('stats.belum_absen', 2);
    }

    public function test_public_holidays_are_excluded_from_attendance_and_alpha_recording(): void
    {
        HariLibur::query()->create([
            'perusahaan_id' => null,
            'tanggal' => '2026-12-25',
            'keterangan' => 'Hari Raya Natal',
        ]);

        // Kamis 2026-12-24 siswa mulai PKL & hadir agar rentang sinkronisasi dimulai dari tanggal 24.
        $this->student->forceFill([
            'created_at' => Carbon::create(2026, 12, 24, 6, 0, 0, 'Asia/Jakarta'),
        ])->saveQuietly();

        Absensi::query()->create([
            'user_id' => $this->student->id,
            'perusahaan_id' => $this->company->id,
            'tanggal' => '2026-12-24',
            'status' => AttendanceStatus::Hadir,
            'jam_masuk' => '06:30:00',
            'is_terlambat' => false,
        ]);

        // Saat tanggal merah nasional (Jumat 2026-12-25): absensi ditutup dan berstatus Libur.
        Carbon::setTestNow(Carbon::create(2026, 12, 25, 8, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('buttonState.action', 'holiday')
            ->assertJsonPath('buttonState.disabled', true)
            ->assertJsonPath('buttonState.hint', 'Hari libur: Hari Raya Natal.');

        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.absensi.store'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['absensi']);

        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-25']))
            ->assertOk()
            ->assertJsonPath('stats.belum_absen', 0)
            ->assertJsonPath('stats.total_alpha', 0)
            ->assertJsonPath('rows.0.status_key', 'libur');

        // Senin 2026-12-28 pukul 16:00: hanya Senin (28) yang tercatat Alpha;
        // Jumat (25 Natal), Sabtu (26), Minggu (27) tidak boleh tercatat Alpha.
        Carbon::setTestNow(Carbon::create(2026, 12, 28, 16, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertJsonPath('summary.total_alpha', 1);

        $this->assertFalse(
            Absensi::query()->where('user_id', $this->student->id)->whereDate('tanggal', '2026-12-25')->exists()
        );
        $this->assertTrue(
            Absensi::query()
                ->where('user_id', $this->student->id)
                ->whereDate('tanggal', '2026-12-28')
                ->where('status', AttendanceStatus::Alpha->value)
                ->exists()
        );
    }
}
