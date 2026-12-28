<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\VerificationStatus;
use App\Models\Perusahaan;
use App\Models\User;
use App\Support\CompanyProfileCompleteness;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Menguji halaman Profil Perusahaan: tampilan tiga keadaan (lengkapi, ringkas,
 * ubah satu kartu), penyimpanan per kartu, pengajuan verifikasi, dan keputusan
 * admin atas antrean verifikasi.
 */
class CompanyProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Perusahaan $company;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->manager = User::factory()->create(['name' => 'HRD Perusahaan']);
        $this->manager->assignRole('perusahaan');

        $this->company = Perusahaan::query()->create([
            'user_id' => $this->manager->id,
            'nama' => 'PT Arunika Digital Nusantara',
            'status_verifikasi' => VerificationStatus::Belum,
            'is_default' => true,
        ]);
    }

    /**
     * Mengisi seluruh kartu langkah 1.
     *
     * @return array<string, mixed>
     */
    private function dataProfil(): array
    {
        return [
            'nama' => 'PT Arunika Digital Nusantara',
            'industri' => 'Teknologi Informasi',
            'deskripsi' => 'Perusahaan pengembang aplikasi web untuk UMKM.',
            'didirikan' => '2002',
            'ukuran' => '1-50',
            'alamat' => 'Jl. Raya Jemursari 76',
            'kota' => 'Surabaya',
            'provinsi' => 'Jawa Timur',
            'kode_pos' => '60237',
            'telepon' => '0897654321',
            'email' => 'arunikadigitalnusantara@gmail.com',
            'situs' => 'https://arunika.co.id',
            'latitude' => -7.3169,
            'longitude' => 112.7381,
            'pj_nama' => 'Bobby Gunawan',
            'pj_jabatan' => 'HRD',
            'pj_hp' => '0877777777',
            'pj_email' => 'bobygunaawan@gmail.com',
        ];
    }

    public function test_halaman_profil_dapat_dibuka_role_perusahaan(): void
    {
        $this->actingAs($this->manager)
            ->get(route('perusahaan.profil'))
            ->assertOk()
            ->assertSee('Profil Perusahaan')
            ->assertSee('Kelengkapan Profil Perusahaan')
            ->assertSee('Lengkapi Profil Perusahaan')
            ->assertSee('Verifikasi Perusahaan')
            ->assertSee('Bidang Industri')
            ->assertSee('Penanggung Jawab PKL');
    }

    /**
     * Halaman ini dibuka lewat kartu profil di header, bukan menu sidebar.
     */
    public function test_profil_perusahaan_tidak_ada_di_menu_sidebar(): void
    {
        $this->actingAs($this->manager)
            ->get(route('perusahaan.lowongan'))
            ->assertOk()
            ->assertSee('Kelola Siswa PKL')
            ->assertDontSee('menu-icon-perusahaan-profil', false);

        // Kartu profil di header mengarah ke halaman Profil Perusahaan.
        $this->assertSame(route('perusahaan.profil'), $this->manager->profileRoute());
    }

    /**
     * Nama PT di header mengikuti isian Profil Perusahaan.
     */
    public function test_subjudul_header_memakai_nama_perusahaan(): void
    {
        $this->assertSame('HRD • PT Arunika Digital Nusantara', $this->manager->fresh()->profileSubtitle());

        $this->actingAs($this->manager)->post(route('perusahaan.profil.update'), [
            'bagian' => 'identitas',
            'nama' => 'CV Nama Baru',
            'industri' => 'Teknologi Informasi',
            'deskripsi' => 'Deskripsi.',
            'didirikan' => '2010',
            'ukuran' => '1-10',
        ]);

        $this->assertSame('HRD • CV Nama Baru', $this->manager->fresh()->profileSubtitle());
    }

    public function test_role_lain_tidak_boleh_membuka_profil_perusahaan(): void
    {
        $siswa = User::factory()->create();
        $siswa->assignRole('siswa');

        $this->actingAs($siswa)
            ->get(route('perusahaan.profil'))
            ->assertForbidden();
    }

    /**
     * Kelengkapan berbobot 20% per bagian. Tanpa logo, tiga kartu terisi
     * bernilai 60%; verifikasi yang disetujui admin melengkapinya ke 100%.
     */
    public function test_perhitungan_kelengkapan_profil_perusahaan(): void
    {
        $this->assertSame(0, CompanyProfileCompleteness::percent($this->company));

        $this->actingAs($this->manager)
            ->post(route('perusahaan.profil.update'), ['bagian' => 'profil'] + $this->dataProfil())
            ->assertRedirect(route('perusahaan.profil', ['langkah' => 2]));

        // Identitas, kontak, dan penanggung jawab terisi = 60% (tanpa logo).
        $this->company->refresh();
        $this->assertSame(60, CompanyProfileCompleteness::percent($this->company));
        $this->assertFalse(CompanyProfileCompleteness::isComplete($this->company));

        // Dengan logo menjadi 80%, lalu verifikasi menutup 20% terakhir.
        $this->company->update(['logo' => 'perusahaan/logo/logo.png']);
        $this->assertSame(80, CompanyProfileCompleteness::percent($this->company));
    }

    public function test_simpan_lanjut_mengisi_kartu_dan_berpindah_ke_langkah_dua(): void
    {
        $this->actingAs($this->manager)
            ->post(route('perusahaan.profil.update'), ['bagian' => 'profil'] + $this->dataProfil())
            ->assertRedirect(route('perusahaan.profil', ['langkah' => 2]));

        $this->assertDatabaseHas('perusahaans', [
            'id' => $this->company->id,
            'nama' => 'PT Arunika Digital Nusantara',
            'industri' => 'Teknologi Informasi',
            'kota' => 'Surabaya',
            'kode_pos' => '60237',
            'pj_nama' => 'Bobby Gunawan',
        ]);
    }

    /**
     * Tombol pensil hanya menulis kartu yang dibuka; kartu lain tidak tersentuh
     * meskipun isiannya tidak ikut dikirim.
     */
    public function test_ubah_satu_kartu_tidak_menimpa_kartu_lain(): void
    {
        $this->actingAs($this->manager)->post(
            route('perusahaan.profil.update'),
            ['bagian' => 'profil'] + $this->dataProfil()
        );

        $this->actingAs($this->manager)
            ->post(route('perusahaan.profil.update'), [
                'bagian' => 'pj',
                'pj_nama' => 'Nama Baru',
                'pj_jabatan' => 'Manager',
                'pj_hp' => '0811111111',
                'pj_email' => 'baru@example.com',
            ])
            ->assertRedirect(route('perusahaan.profil'));

        $this->company->refresh();
        $this->assertSame('Nama Baru', $this->company->pj_nama);
        $this->assertSame('PT Arunika Digital Nusantara', $this->company->nama);
        $this->assertSame('Surabaya', $this->company->kota);
    }

    public function test_alamat_dan_peta_dapat_dibuka_lewat_parameter_bagian(): void
    {
        $this->actingAs($this->manager)->post(
            route('perusahaan.profil.update'),
            ['bagian' => 'profil'] + $this->dataProfil()
        );

        $this->actingAs($this->manager)
            ->get(route('perusahaan.profil', ['bagian' => 'kontak']))
            ->assertOk()
            ->assertSee('Alamat Lengkap Perusahaan')
            ->assertSee('data-peta-perusahaan', false)
            // Kartu lain tetap ringkas, bukan form.
            ->assertSee('Bobby Gunawan');
    }

    /**
     * Tahun berapa pun diterima: yang mengisi adalah perusahaan sendiri, jadi
     * tidak ada batas tahun berjalan atau tahun minimum.
     */
    public function test_tahun_didirikan_menerima_tahun_apa_saja(): void
    {
        foreach (['1850', '2026', '2099'] as $tahun) {
            $this->actingAs($this->manager)
                ->post(route('perusahaan.profil.update'), ['bagian' => 'identitas'] + [
                    'nama' => 'PT Arunika Digital Nusantara',
                    'industri' => 'Teknologi Informasi',
                    'deskripsi' => 'Pengembang aplikasi web.',
                    'didirikan' => $tahun,
                    'ukuran' => '1-50',
                ])
                ->assertSessionHasNoErrors();

            $this->assertSame($tahun, $this->company->refresh()->didirikan);
        }

        // Bentuknya tetap dijaga: bukan 4 digit ditolak.
        $this->actingAs($this->manager)
            ->post(route('perusahaan.profil.update'), ['bagian' => 'identitas'] + [
                'nama' => 'PT Arunika Digital Nusantara',
                'industri' => 'Teknologi Informasi',
                'deskripsi' => 'Pengembang aplikasi web.',
                'didirikan' => '20',
                'ukuran' => '1-50',
            ])
            ->assertSessionHasErrors('didirikan');
    }

    public function test_logo_dapat_diunggah_dan_menambah_kelengkapan(): void
    {
        // Tanpa logo: hanya kartu identitas yang terpenuhi (20%).
        $this->actingAs($this->manager)
            ->post(route('perusahaan.profil.update'), ['bagian' => 'identitas'] + [
                'nama' => 'PT Arunika Digital Nusantara',
                'industri' => 'Teknologi Informasi',
                'deskripsi' => 'Pengembang aplikasi web.',
                'didirikan' => '2002',
                'ukuran' => '1-50',
            ]);

        $this->assertSame(20, CompanyProfileCompleteness::percent($this->company->refresh()));

        $this->actingAs($this->manager)
            ->post(route('perusahaan.profil.update'), ['bagian' => 'identitas'] + [
                'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
                'nama' => 'PT Arunika Digital Nusantara',
                'industri' => 'Teknologi Informasi',
                'deskripsi' => 'Pengembang aplikasi web.',
                'didirikan' => '2002',
                'ukuran' => '1-50',
            ])
            ->assertRedirect(route('perusahaan.profil'));

        $this->company->refresh();
        $this->assertNotNull($this->company->logo);
        Storage::disk('public')->assertExists($this->company->logo);
        // Logo menambah bagian "Foto Profil": 20% -> 40%.
        $this->assertSame(40, CompanyProfileCompleteness::percent($this->company));
    }

    public function test_pengajuan_verifikasi_mengubah_status_menjadi_menunggu(): void
    {
        $this->actingAs($this->manager)
            ->post(route('perusahaan.profil.verifikasi'), [
                'nib' => '0123456789123',
                'bentuk_usaha' => 'Perseroan Terbatas (PT)',
                'dokumen_nib' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('perusahaan.profil'));

        $this->company->refresh();
        $this->assertSame(VerificationStatus::Menunggu, $this->company->status_verifikasi);
        $this->assertSame('0123456789123', $this->company->nib);
        Storage::disk('public')->assertExists($this->company->dokumen_nib);

        // Halaman ringkas menampilkan status baru, bukan form verifikasi.
        $this->actingAs($this->manager)
            ->get(route('perusahaan.profil'))
            ->assertOk()
            ->assertSee('Menunggu Pengecekan')
            ->assertDontSee('data-verifikasi-form', false);
    }

    public function test_nib_harus_13_digit_dan_unik(): void
    {
        $lain = User::factory()->create();
        $lain->assignRole('perusahaan');
        Perusahaan::query()->create([
            'user_id' => $lain->id,
            'nama' => 'PT Lain',
            'nib' => '9999999999999',
            'is_default' => false,
        ]);

        $this->actingAs($this->manager)
            ->post(route('perusahaan.profil.verifikasi'), [
                'nib' => '123',
                'bentuk_usaha' => 'Perseroan Terbatas (PT)',
                'dokumen_nib' => UploadedFile::fake()->create('nib.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors('nib');

        $this->actingAs($this->manager)
            ->post(route('perusahaan.profil.verifikasi'), [
                'nib' => '9999999999999',
                'bentuk_usaha' => 'Perseroan Terbatas (PT)',
                'dokumen_nib' => UploadedFile::fake()->create('nib.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors('nib');

        $this->assertSame(VerificationStatus::Belum, $this->company->refresh()->status_verifikasi);
    }

    public function test_perusahaan_menunggu_tidak_dapat_mengajukan_verifikasi_dua_kali(): void
    {
        $this->company->update(['status_verifikasi' => VerificationStatus::Menunggu]);

        $this->actingAs($this->manager)
            ->post(route('perusahaan.profil.verifikasi'), [
                'nib' => '0123456789123',
                'bentuk_usaha' => 'Perseroan Terbatas (PT)',
                'dokumen_nib' => UploadedFile::fake()->create('nib.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirect(route('perusahaan.profil'))
            ->assertSessionHas('error');
    }

    /**
     * Perusahaan yang ditolak melihat alasan penolakan dan dapat mengajukan ulang.
     */
    public function test_perusahaan_ditolak_melihat_alasan_dan_dapat_mengajukan_ulang(): void
    {
        $this->company->update([
            'status_verifikasi' => VerificationStatus::Ditolak,
            'nib' => '0123456789123',
            'bentuk_usaha' => 'Perseroan Terbatas (PT)',
            'dokumen_nib' => 'perusahaan/nib/nib.pdf',
            'catatan_verifikasi' => 'Nomor NIB tidak cocok dengan nama usaha di OSS.',
        ]);

        $this->actingAs($this->manager)
            ->get(route('perusahaan.profil'))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Alasan Penolakan')
            ->assertSee('Nomor NIB tidak cocok dengan nama usaha di OSS.')
            ->assertSee('Ajukan Ulang')
            ->assertSee('id="verifikasi-ulang-modal"', false);

        $this->actingAs($this->manager)
            ->post(route('perusahaan.profil.verifikasi'), [
                'nib' => '0123456789123',
                'bentuk_usaha' => 'Perseroan Terbatas (PT)',
                // Dokumen lama dipakai ulang: tidak perlu diunggah lagi.
            ])
            ->assertRedirect(route('perusahaan.profil'));

        $this->company->refresh();
        $this->assertSame(VerificationStatus::Menunggu, $this->company->status_verifikasi);
        $this->assertNull($this->company->catatan_verifikasi);
    }

    /**
     * Nomor HP hanya boleh berisi angka & pemisah yang wajar.
     */
    public function test_nomor_telepon_menolak_huruf(): void
    {
        $this->actingAs($this->manager)
            ->post(route('perusahaan.profil.update'), ['bagian' => 'kontak'] + [
                'alamat' => 'Jl. Raya Jemursari 76',
                'kota' => 'Surabaya',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '60237',
                'telepon' => '0897abc654321',
                'email' => 'arunikadigitalnusantara@gmail.com',
            ])
            ->assertSessionHasErrors('telepon');
    }

    public function test_admin_dapat_memverifikasi_perusahaan(): void
    {
        $this->company->update([
            'status_verifikasi' => VerificationStatus::Menunggu,
            'nib' => '0123456789123',
            'bentuk_usaha' => 'Perseroan Terbatas (PT)',
        ]);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.verifikasi-perusahaan'))
            ->assertOk()
            ->assertSee('PT Arunika Digital Nusantara')
            ->assertSee('Daftar Perusahaan Menunggu Verifikasi');

        $this->actingAs($admin)
            ->patch(route('admin.verifikasi-perusahaan.putus', $this->company->id), [
                'status' => VerificationStatus::Terverifikasi->value,
            ])
            ->assertRedirect();

        $this->company->refresh();
        $this->assertSame(VerificationStatus::Terverifikasi, $this->company->status_verifikasi);
        $this->assertNotNull($this->company->verified_at);

        // Verifikasi menutup bagian kelima: perusahaan yang profilnya lengkap
        // sekarang bernilai 100%.
        $this->company->update($this->dataProfil());
        $this->assertTrue(CompanyProfileCompleteness::isComplete($this->company));
    }

    public function test_alasan_penolakan_wajib_diisi_admin(): void
    {
        $this->company->update(['status_verifikasi' => VerificationStatus::Menunggu]);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->patch(route('admin.verifikasi-perusahaan.putus', $this->company->id), [
                'status' => VerificationStatus::Ditolak->value,
                'catatan_verifikasi' => '',
            ])
            ->assertSessionHasErrors('catatan_verifikasi');

        $this->assertSame(VerificationStatus::Menunggu, $this->company->refresh()->status_verifikasi);
    }

    public function test_role_perusahaan_tidak_dapat_memutuskan_verifikasi(): void
    {
        $this->company->update(['status_verifikasi' => VerificationStatus::Menunggu]);

        $this->actingAs($this->manager)
            ->patch(route('admin.verifikasi-perusahaan.putus', $this->company->id), [
                'status' => VerificationStatus::Terverifikasi->value,
            ])
            ->assertForbidden();
    }
}