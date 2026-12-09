<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Jurnal;
use App\Models\Perusahaan;
use App\Models\SiswaProfile;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Class JurnalTest
 *
 * Menguji alur lengkap fitur jurnal harian PKL: pengisian oleh siswa, tampilan
 * daftar & ringkasan, integrasi real-time ke role perusahaan, detail laporan,
 * pencarian, filter tanggal, ekspor CSV, serta otorisasi antar role.
 */
class JurnalTest extends TestCase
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

        $this->student = User::factory()->create(['name' => 'NATHAN GRISELLA']);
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

    public function test_student_can_create_journal_with_attachment_and_it_appears_on_both_pages(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 17, 23, 0, 'Asia/Jakarta'));

        $file = UploadedFile::fake()->create('kegiatan.jpg', 128, 'image/jpeg');

        $response = $this->actingAs($this->student)
            ->post(route('dashboard.siswa.jurnal.store'), [
                'kegiatan' => 'Praktik Kerja',
                'deskripsi' => 'Melakukan praktik kerja di bengkel produksi sesuai SOP.',
                'bukti' => $file,
            ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('message', 'Laporan jurnal berhasil disimpan.')
            ->assertJsonPath('summary.total_filled', 1)
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.kegiatan', 'Praktik Kerja')
            ->assertJsonPath('rows.0.waktu', '17:23')
            ->assertJsonPath('rows.0.nama', 'NATHAN GRISELLA');

        $this->assertDatabaseHas('jurnals', [
            'user_id' => $this->student->id,
            'perusahaan_id' => $this->company->id,
            'kegiatan' => 'Praktik Kerja',
        ]);

        $journal = Jurnal::query()->firstOrFail();
        $this->assertSame('2026-12-03', $journal->tanggal->toDateString());
        $this->assertNotNull($journal->bukti_path);
        Storage::disk('public')->assertExists($journal->bukti_path);

        // Halaman siswa menampilkan data asli
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.jurnal'))
            ->assertOk()
            ->assertSee('Praktik Kerja')
            ->assertSee('NATHAN GRISELLA');

        // Halaman perusahaan menerima data jurnal yang sama (relasi dua role)
        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.jurnal', ['tanggal' => '2026-12-03']))
            ->assertOk()
            ->assertJsonPath('stats.total_siswa', 1)
            ->assertJsonPath('stats.total_mengisi', 1)
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.kegiatan', 'Praktik Kerja')
            ->assertJsonPath('rows.0.sekolah', 'SMK Antariksa 1 Sidoarjo');
    }

    public function test_journal_detail_can_be_fetched_by_owner_and_company(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 9, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.jurnal.store'), [
                'kegiatan' => 'Pelatihan',
                'deskripsi' => 'Mengikuti pelatihan internal keselamatan kerja.',
            ])
            ->assertOk();

        $journal = Jurnal::query()->firstOrFail();

        $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.jurnal.show', $journal->id))
            ->assertOk()
            ->assertJsonPath('id', $journal->id)
            ->assertJsonPath('kegiatan', 'Pelatihan');

        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.jurnal.show', $journal->id))
            ->assertOk()
            ->assertJsonPath('id', $journal->id)
            ->assertJsonPath('deskripsi', 'Mengikuti pelatihan internal keselamatan kerja.');
    }

    public function test_journal_submission_validates_required_fields(): void
    {
        $this->actingAs($this->student)
            ->postJson(route('dashboard.siswa.jurnal.store'), [
                'kegiatan' => 'Kegiatan Tidak Dikenal',
                'deskripsi' => 'Pendek',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['kegiatan', 'deskripsi']);

        $this->assertDatabaseCount('jurnals', 0);
    }

    public function test_company_search_and_date_filter_work(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 9, 0, 0, 'Asia/Jakarta'));

        $secondStudent = User::factory()->create(['name' => 'BIMA LALA LELE']);
        $secondStudent->assignRole('siswa');
        SiswaProfile::query()->create([
            'user_id' => $secondStudent->id,
            'perusahaan_id' => $this->company->id,
            'divisi' => 'Multimedia',
        ]);

        $this->actingAs($this->student)->postJson(route('dashboard.siswa.jurnal.store'), [
            'kegiatan' => 'Praktik Kerja',
            'deskripsi' => 'Mengerjakan modul backend aplikasi internal.',
        ])->assertOk();

        $this->actingAs($secondStudent)->postJson(route('dashboard.siswa.jurnal.store'), [
            'kegiatan' => 'Multimedia',
            'deskripsi' => 'Mengedit video profil perusahaan.',
        ])->assertStatus(422); // kegiatan tidak valid -> memastikan validasi enum

        $this->actingAs($secondStudent)->postJson(route('dashboard.siswa.jurnal.store'), [
            'kegiatan' => 'Pengerjaan Proyek/Tugas',
            'deskripsi' => 'Mengedit video profil perusahaan.',
        ])->assertOk();

        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.jurnal', ['tanggal' => '2026-12-03', 'search' => 'NATHAN']))
            ->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.nama', 'NATHAN GRISELLA');

        // Jurnal pada bulan lain tidak boleh muncul pada filter tanggal Desember
        Jurnal::query()->create([
            'user_id' => $this->student->id,
            'perusahaan_id' => $this->company->id,
            'tanggal' => '2026-11-20',
            'kegiatan' => 'Rapat/Koordinasi',
            'deskripsi' => 'Rapat koordinasi bulan lalu bersama tim.',
        ]);

        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.jurnal', ['tanggal' => '2026-12-03']))
            ->assertOk()
            ->assertJsonCount(2, 'rows')
            ->assertJsonMissing(['kegiatan' => 'Rapat/Koordinasi']);
    }

    public function test_journal_update_on_same_date_does_not_duplicate(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 9, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->student)->postJson(route('dashboard.siswa.jurnal.store'), [
            'kegiatan' => 'Praktik Kerja',
            'deskripsi' => 'Deskripsi pertama untuk hari ini.',
        ])->assertOk();

        $this->actingAs($this->student)->postJson(route('dashboard.siswa.jurnal.store'), [
            'kegiatan' => 'Evaluasi dan Monitoring',
            'deskripsi' => 'Deskripsi kedua memperbarui laporan hari ini.',
        ])->assertOk();

        $this->assertDatabaseCount('jurnals', 1);

        $journal = Jurnal::query()->firstOrFail();
        $this->assertSame('Evaluasi dan Monitoring', $journal->kegiatan);
        $this->assertSame('Deskripsi kedua memperbarui laporan hari ini.', $journal->deskripsi);
    }

    public function test_journal_pages_render_and_export_csv(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 9, 0, 0, 'Asia/Jakarta'));

        Jurnal::query()->create([
            'user_id' => $this->student->id,
            'perusahaan_id' => $this->company->id,
            'tanggal' => '2026-12-03',
            'kegiatan' => 'Pelatihan',
            'deskripsi' => 'Pelatihan penggunaan mesin CNC.',
        ]);

        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.jurnal'))
            ->assertOk()
            ->assertSee('Daftar Jurnal Harian')
            ->assertSee('Pelatihan');

        $this->actingAs($this->companyUser)
            ->get(route('perusahaan.jurnal'))
            ->assertOk()
            ->assertSee('Jurnal Harian Siswa PKL')
            ->assertSee('NATHAN GRISELLA')
            ->assertSeeInOrder(['No', 'Nama', 'Waktu Pengisian', 'Kegiatan', 'Bukti', 'Aksi']);

        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.jurnal.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->actingAs($this->companyUser)
            ->get(route('perusahaan.jurnal.export', ['tanggal' => '2026-12-03']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_roles_are_enforced_for_journal_routes(): void
    {
        $this->actingAs($this->student)
            ->get(route('perusahaan.jurnal'))
            ->assertForbidden();

        $this->actingAs($this->companyUser)
            ->postJson(route('dashboard.siswa.jurnal.store'), [
                'kegiatan' => 'Praktik Kerja',
                'deskripsi' => 'Perusahaan tidak boleh membuat jurnal siswa.',
            ])
            ->assertForbidden();
    }

    public function test_company_cannot_view_other_company_journal_detail(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 9, 0, 0, 'Asia/Jakarta'));

        $otherCompany = Perusahaan::query()->create([
            'nama' => 'PT. LAIN',
            'alamat' => 'Alamat lain',
            'jam_masuk_mulai' => '05:00:00',
            'jam_masuk_selesai' => '07:00:00',
            'jam_pulang' => '15:00:00',
            'is_default' => false,
        ]);

        $journal = Jurnal::query()->create([
            'user_id' => $this->student->id,
            'perusahaan_id' => $otherCompany->id,
            'tanggal' => '2026-12-03',
            'kegiatan' => 'Pelatihan',
            'deskripsi' => 'Jurnal milik perusahaan lain.',
        ]);

        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.jurnal.show', $journal->id))
            ->assertNotFound();
    }

    public function test_company_attendance_returns_leave_detail_for_popup(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 8, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->student)->postJson(route('dashboard.siswa.absensi.izin'), [
            'status' => 'sakit',
            'tanggal_mulai' => '2026-12-03',
            'tanggal_selesai' => '2026-12-03',
            'keterangan' => 'Sakit demam dan harus istirahat di rumah.',
        ])->assertOk();

        // Data izin harus muncul pada tabel absensi perusahaan lengkap dengan
        // keterangan & lampiran yang dibutuhkan pop-up detail pengajuan izin.
        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-03']))
            ->assertOk()
            ->assertJsonPath('stats.total_izin_sakit', 1)
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.name', 'NATHAN GRISELLA')
            ->assertJsonPath('rows.0.status_key', 'sakit')
            ->assertJsonPath('rows.0.status_label', 'Sakit')
            ->assertJsonPath('rows.0.keterangan', 'Sakit demam dan harus istirahat di rumah.')
            ->assertJsonPath('rows.0.tanggal_value', '2026-12-03')
            ->assertJsonPath('rows.0.user_id', $this->student->id)
            ->assertJsonPath('rows.0.lampiran_url', null);
    }

    public function test_multi_day_leave_appears_on_each_day_and_absent_on_others(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 8, 0, 0, 'Asia/Jakarta'));

        // Izin Kamis 3 Desember s/d Jumat 4 Desember 2026.
        $this->actingAs($this->student)->postJson(route('dashboard.siswa.absensi.izin'), [
            'status' => 'izin',
            'tanggal_mulai' => '2026-12-03',
            'tanggal_selesai' => '2026-12-04',
            'keterangan' => 'Mengurus keperluan keluarga di luar kota.',
        ])->assertOk();

        // Setiap hari dalam rentang tercatat sebagai satu baris absensi tersendiri.
        $this->assertSame(2, Absensi::query()->where('user_id', $this->student->id)->count());

        // Hari Kamis 3 Desember: izin muncul.
        $thursday = Carbon::parse('2026-12-03');
        $this->assertTrue($thursday->isThursday());
        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-03']))
            ->assertOk()
            ->assertJsonPath('stats.total_izin_sakit', 1)
            ->assertJsonPath('rows.0.status_key', 'izin')
            ->assertJsonPath('rows.0.tanggal_value', '2026-12-03');

        // Hari Jumat 4 Desember: izin hari berikutnya otomatis muncul.
        $friday = Carbon::parse('2026-12-04');
        $this->assertTrue($friday->isFriday());
        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-04']))
            ->assertOk()
            ->assertJsonPath('stats.total_izin_sakit', 1)
            ->assertJsonPath('rows.0.status_key', 'izin')
            ->assertJsonPath('rows.0.tanggal_value', '2026-12-04');

        // Di luar rentang pada akhir pekan (Sabtu 5 Desember) berstatus Libur, bukan izin.
        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-05']))
            ->assertOk()
            ->assertJsonPath('stats.total_izin_sakit', 0)
            ->assertJsonPath('rows.0.status_key', 'libur');

        // Pada hari kerja berikutnya (Senin 7 Desember) tampil sebagai "Belum Absen".
        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-07']))
            ->assertOk()
            ->assertJsonPath('stats.total_izin_sakit', 0)
            ->assertJsonPath('rows.0.status_key', 'belum_absen');
    }

    public function test_company_leave_detail_popup_returns_full_leave_request_with_range_and_attachment(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 8, 0, 0, 'Asia/Jakarta'));

        $file = UploadedFile::fake()->create('surat-dokter.pdf', 256, 'application/pdf');

        $this->actingAs($this->student)->post(route('dashboard.siswa.absensi.izin'), [
            'status' => 'dispensasi',
            'tanggal_mulai' => '2026-12-02',
            'tanggal_selesai' => '2026-12-04',
            'keterangan' => 'Mengikuti lomba kompetensi siswa tingkat provinsi.',
            'lampiran' => $file,
        ], ['Accept' => 'application/json'])->assertOk();

        // Klik badge status pada tanggal tengah rentang harus mengembalikan
        // satu pengajuan utuh (rentang 2-4 Desember), bukan hanya hari tersebut.
        $response = $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi.izin.detail', [
                'student' => $this->student->id,
                'tanggal' => '2026-12-03',
            ]));

        $response->assertOk()
            ->assertJsonPath('nama', 'NATHAN GRISELLA')
            ->assertJsonPath('sekolah', 'SMK Antariksa 1 Sidoarjo')
            ->assertJsonPath('status_key', 'dispensasi')
            ->assertJsonPath('status_label', 'Dispensasi')
            ->assertJsonPath('tanggal_mulai', '2026-12-02')
            ->assertJsonPath('tanggal_selesai', '2026-12-04')
            ->assertJsonPath('jumlah_hari', 3)
            ->assertJsonPath('keterangan', 'Mengikuti lomba kompetensi siswa tingkat provinsi.');

        $this->assertNotNull($response->json('lampiran_url'));
    }

    public function test_leave_is_immediately_accepted_without_approval_status(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 8, 0, 0, 'Asia/Jakarta'));

        // Tidak ada langkah persetujuan: begitu dikirim, izin langsung tercatat
        // dan langsung tampil di perusahaan pada tanggal tersebut.
        $this->actingAs($this->student)->postJson(route('dashboard.siswa.absensi.izin'), [
            'status' => 'izin',
            'tanggal_mulai' => '2026-12-03',
            'tanggal_selesai' => '2026-12-03',
            'keterangan' => 'Keperluan keluarga yang tidak bisa ditunda.',
        ])->assertOk();

        $record = Absensi::query()->where('user_id', $this->student->id)->firstOrFail();

        // Status tersimpan final sebagai izin (tidak ada kolom/status "pending"/"menunggu").
        $this->assertSame('izin', $record->status->value);
        $this->assertArrayNotHasKey('status_pengajuan', $record->getAttributes());
        $this->assertFalse(Schema::hasColumn('absensis', 'status_pengajuan'));

        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi', ['tanggal' => '2026-12-03']))
            ->assertOk()
            ->assertJsonPath('rows.0.status_key', 'izin');
    }

    public function test_leave_popup_still_opens_when_selected_date_differs_from_leave_date(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 8, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($this->student)->postJson(route('dashboard.siswa.absensi.izin'), [
            'status' => 'sakit',
            'tanggal_mulai' => '2026-12-03',
            'tanggal_selesai' => '2026-12-03',
            'keterangan' => 'Sakit demam dan harus istirahat di rumah.',
        ])->assertOk();

        // Realtime: walau parameter tanggal berbeda/absen, pop-up tetap mengembalikan
        // izin aktif siswa tersebut (tidak harus sama persis dengan tanggal contoh).
        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi.izin.detail', [
                'student' => $this->student->id,
                'tanggal' => '2026-12-01',
            ]))
            ->assertOk()
            ->assertJsonPath('status_key', 'sakit')
            ->assertJsonPath('tanggal_mulai', '2026-12-03');

        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi.izin.detail', ['student' => $this->student->id]))
            ->assertOk()
            ->assertJsonPath('status_key', 'sakit');
    }

    public function test_company_cannot_open_leave_popup_for_student_outside_its_company(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 8, 0, 0, 'Asia/Jakarta'));

        $outsider = User::factory()->create(['name' => 'SISWA LUAR']);
        $outsider->assignRole('siswa');

        $otherCompany = Perusahaan::query()->create([
            'nama' => 'PT. LAIN',
            'alamat' => 'Alamat lain',
            'jam_masuk_mulai' => '05:00:00',
            'jam_masuk_selesai' => '07:00:00',
            'jam_pulang' => '15:00:00',
            'is_default' => false,
        ]);

        SiswaProfile::query()->create([
            'user_id' => $outsider->id,
            'perusahaan_id' => $otherCompany->id,
            'divisi' => 'Multimedia',
        ]);

        Absensi::query()->create([
            'user_id' => $outsider->id,
            'perusahaan_id' => $otherCompany->id,
            'tanggal' => '2026-12-03',
            'status' => 'izin',
            'keterangan' => 'Keperluan keluarga.',
        ]);

        $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi.izin.detail', [
                'student' => $outsider->id,
                'tanggal' => '2026-12-03',
            ]))
            ->assertNotFound();
    }
}
