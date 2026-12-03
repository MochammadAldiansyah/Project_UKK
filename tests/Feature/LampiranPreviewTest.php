<?php

declare(strict_types=1);

namespace Tests\Feature;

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
 * Class LampiranPreviewTest
 *
 * Memastikan lampiran bukti (jurnal siswa dan izin/sakit) dapat dilihat kembali:
 * URL lampiran tersedia pada kedua role dan markup pratinjau ter-render.
 */
class LampiranPreviewTest extends TestCase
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

    public function test_student_leave_attachment_is_previewable_by_student_and_company(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 8, 0, 0, 'Asia/Jakarta'));

        $file = UploadedFile::fake()->create('surat-dokter.png', 64, 'image/png');

        $this->actingAs($this->student)->post(route('dashboard.siswa.absensi.izin'), [
            'status' => 'sakit',
            'tanggal_mulai' => '2026-12-03',
            'tanggal_selesai' => '2026-12-03',
            'keterangan' => 'Sakit demam dan harus istirahat di rumah.',
            'lampiran' => $file,
        ], ['Accept' => 'application/json'])->assertOk();

        // Siswa: tabel absensi tidak menampilkan tombol pratinjau lampiran.
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.absensi'))
            ->assertOk()
            ->assertDontSee('data-open-lampiran-preview', false);

        // Perusahaan: detail pop-up izin mengembalikan URL lampiran untuk ditampilkan.
        $response = $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.absensi.izin.detail', [
                'student' => $this->student->id,
                'tanggal' => '2026-12-03',
            ]))
            ->assertOk();

        $lampiranUrl = $response->json('lampiran_url');
        $this->assertNotNull($lampiranUrl);
        $this->assertStringContainsString('/storage/absensi-lampiran/', $lampiranUrl);
        $this->assertTrue(Storage::disk('public')->exists($this->lampiranPath()));
    }

    public function test_student_journal_attachment_url_is_served_on_both_roles(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 17, 23, 0, 'Asia/Jakarta'));

        $file = UploadedFile::fake()->create('kegiatan.png', 64, 'image/png');

        $this->actingAs($this->student)
            ->post(route('dashboard.siswa.jurnal.store'), [
                'kegiatan' => 'Praktik Kerja',
                'deskripsi' => 'Melakukan praktik kerja di bengkel produksi sesuai SOP.',
                'bukti' => $file,
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $studentRow = $this->actingAs($this->student)
            ->getJson(route('dashboard.siswa.jurnal'))
            ->assertOk()
            ->json('rows.0');

        $companyRow = $this->actingAs($this->companyUser)
            ->getJson(route('perusahaan.jurnal', ['tanggal' => '2026-12-03']))
            ->assertOk()
            ->json('rows.0');

        $this->assertNotNull($studentRow['bukti_url']);
        $this->assertSame($studentRow['bukti_url'], $companyRow['bukti_url']);
        $this->assertStringContainsString('/storage/jurnal-bukti/', $studentRow['bukti_url']);
    }

    public function test_attachment_preview_script_is_rendered_on_dashboard_pages(): void
    {
        $this->actingAs($this->student)
            ->get(route('dashboard.siswa.jurnal'))
            ->assertOk()
            ->assertSee('attachment-preview.js', false);

        $this->actingAs($this->companyUser)
            ->get(route('perusahaan.jurnal'))
            ->assertOk()
            ->assertSee('attachment-preview.js', false);
    }

    /**
     * Mengambil path lampiran dari baris absensi siswa pada database.
     */
    private function lampiranPath(): string
    {
        return \App\Models\Absensi::query()
            ->where('user_id', $this->student->id)
            ->whereNotNull('lampiran_path')
            ->value('lampiran_path');
    }
}