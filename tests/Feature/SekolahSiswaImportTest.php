<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\SiswaProfile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Menguji import data siswa melalui berkas CSV pada halaman Detail Kelas:
 * pembacaan, validasi per baris, aturan kelas/jurusan, email otomatis, dan
 * penyimpanan yang tidak meninggalkan data setengah jadi.
 *
 * Alurnya satu langkah: berkas dipilih lewat tombol, server memeriksa lalu
 * menyimpan baris yang valid, dan halaman dimuat ulang dengan hasilnya.
 */
class SekolahSiswaImportTest extends TestCase
{
    use RefreshDatabase;

    private User $sekolah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->sekolah = User::factory()->create(['name' => 'SMK Antartika 1']);
        $this->sekolah->assignRole('sekolah');
    }

    /**
     * Kelas dengan jurusan tersimpan di `deskripsi` (lihat jurusan-dropdown).
     */
    private function buatKelas(string $nama = 'XII RPL 1', string $jurusan = 'Rekayasa Perangkat Lunak'): Kelas
    {
        $this->actingAs($this->sekolah)->post(route('sekolah.kelas.store'), [
            'nama' => $nama,
            'deskripsi' => $jurusan,
            'tingkat' => 'Tingkat XII',
            'kata_sandi' => 'rahasia123',
            'wali_nama' => 'Rizal Himawan',
            'wali_hp' => '081234567890',
        ]);

        return Kelas::query()->where('nama', $nama)->firstOrFail();
    }

    /**
     * Berkas CSV palsu berisi baris-baris yang diberikan.
     *
     * @param  list<string>  $baris
     */
    private function berkasCsv(array $baris): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'siswa.csv',
            implode("\n", $baris)
        );
    }

    /**
     * Mengunggah berkas ke route import dan mengembalikan redirect-nya.
     */
    private function unggah(Kelas $kelas, UploadedFile $berkas, ?User $sebagai = null): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($sebagai ?? $this->sekolah)
            ->post(route('sekolah.siswa.import', $kelas), ['berkas' => $berkas]);
    }

    // ---------------------------------------------------------------- import berhasil

    public function test_berkas_valid_menyimpan_siswa_dan_membuat_akun(): void
    {
        $kelas = $this->buatKelas();

        $this->unggah($kelas, $this->berkasCsv([
            'Nama,NISN,Kelas,Jurusan',
            'Muhammad Zakly,123456,XII RPL 1,Rekayasa Perangkat Lunak',
        ]))->assertRedirect(route('sekolah.kelas.detail', $kelas));

        $siswa = User::query()->where('name', 'Muhammad Zakly')->firstOrFail();

        $this->assertTrue($siswa->hasRole('siswa'));
        $this->assertSame('123456', $siswa->siswaProfile->nisn);
        $this->assertSame($kelas->nama, $siswa->siswaProfile->kelas);
        $this->assertSame('zakly.siswa@smkantartika1pkl.com', $siswa->email);
    }

    public function test_siswa_yang_diimpor_muncul_pada_tabel(): void
    {
        $kelas = $this->buatKelas();

        $this->unggah($kelas, $this->berkasCsv([
            'Nama,NISN',
            'Muhammad Zakly,123456',
        ]));

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas.detail', $kelas))
            ->assertOk()
            ->assertSee('Muhammad Zakly');
    }

    public function test_baris_tidak_valid_dilewati_dan_dilaporkan(): void
    {
        $kelas = $this->buatKelas();

        $this->unggah($kelas, $this->berkasCsv([
            'Nama,NISN',
            'Muhammad Zakly,111',
            ',222',
        ]))->assertSessionHas('import_hasil', fn (array $h): bool => $h['berhasil'] === 1
            && $h['tidak_valid'] === 1
            && $h['gagal'][0]['alasan'] === 'Nama siswa wajib diisi.');

        $this->assertSame(1, User::query()->where('name', 'Muhammad Zakly')->count());
    }

    public function test_semua_baris_tidak_valid_tidak_menyimpan_apa_pun(): void
    {
        $kelas = $this->buatKelas();

        $this->unggah($kelas, $this->berkasCsv([
            'Nama,NISN',
            ',111',
            ',222',
        ]))->assertSessionHas('galat');

        $this->assertSame(0, SiswaProfile::query()->where('kelas', $kelas->nama)->count());
    }

    // ---------------------------------------------------------------- aturan kelas & jurusan

    public function test_kelas_berkas_tidak_sesuai_ditolak(): void
    {
        $kelas = $this->buatKelas();

        $this->unggah($kelas, $this->berkasCsv([
            'Nama,NISN,Kelas,Jurusan',
            'Muhammad Zakly,123456,XI TKJ 2,Rekayasa Perangkat Lunak',
        ]));

        $this->assertNull(User::query()->where('name', 'Muhammad Zakly')->first());
    }

    /**
     * Variasi penulisan kelas tetap diterima: angka biasa, angka Romawi, atau
     * sekadar tingkatnya.
     */
    public function test_variasi_penulisan_kelas_diterima(): void
    {
        foreach (['12', 'XII', 'kelas 12', 'Tingkat XII', '12 RPL', 'XII RPL'] as $variasi) {
            $nama = 'Siswa ' . md5($variasi);
            $kelas = $this->buatKelas();

            $this->unggah($kelas, $this->berkasCsv([
                'Nama,NISN,Kelas',
                "{$nama},123456,{$variasi}",
            ]));

            $this->assertNotNull(
                User::query()->where('name', $nama)->first(),
                "Kelas '{$variasi}' seharusnya diterima untuk kelas {$kelas->nama}."
            );
        }
    }

    /**
     * Jurusan di berkas tidak dijadikan penentu — siswa disimpan pada kelas
     * yang sedang dibuka, dan jurusan melekat pada kelas itu.
     */
    public function test_jurusan_berbeda_di_berkas_tetap_diterima(): void
    {
        $kelas = $this->buatKelas();

        $this->unggah($kelas, $this->berkasCsv([
            'Nama,NISN,Kelas,Jurusan',
            'Muhammad Zakly,123456,12,Rekayasa Perangkat Lunak 1',
        ]));

        $siswa = User::query()->where('name', 'Muhammad Zakly')->first();

        $this->assertNotNull($siswa);
        $this->assertSame($kelas->nama, $siswa->siswaProfile->kelas);
    }

    public function test_kolom_kelas_dan_jurusan_boleh_dikosongkan(): void
    {
        $kelas = $this->buatKelas();

        $this->unggah($kelas, $this->berkasCsv([
            'Nama,NISN,Kelas,Jurusan',
            'Muhammad Zakly,123456,,',
        ]));

        $siswa = User::query()->where('name', 'Muhammad Zakly')->first();

        $this->assertNotNull($siswa);
        $this->assertSame($kelas->nama, $siswa->siswaProfile->kelas);
    }

    // ---------------------------------------------------------------- duplikasi

    public function test_nama_ganda_dalam_satu_berkas_hanya_disimpan_sekali(): void
    {
        $kelas = $this->buatKelas();

        $this->unggah($kelas, $this->berkasCsv([
            'Nama,NISN',
            'Muhammad Zakly,111',
            'Muhammad Zakly,222',
        ]));

        $this->assertSame(1, User::query()->where('name', 'Muhammad Zakly')->count());
    }

    public function test_nisn_yang_sudah_terdaftar_ditolak(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($this->sekolah)
            ->post(route('sekolah.siswa.store', $kelas), ['nama' => 'Siswa Lama', 'nisn' => '999']);

        $this->unggah($kelas, $this->berkasCsv([
            'Nama,NISN',
            'Siswa Baru,999',
        ]));

        $this->assertNull(User::query()->where('name', 'Siswa Baru')->first());
    }

    public function test_nisn_bukan_angka_ditolak(): void
    {
        $kelas = $this->buatKelas();

        $this->unggah($kelas, $this->berkasCsv([
            'Nama,NISN',
            'Muhammad Zakly,abc123',
        ]));

        $this->assertNull(User::query()->where('name', 'Muhammad Zakly')->first());
    }

    public function test_email_tidak_duplikat_untuk_nama_belakang_sama(): void
    {
        $kelas = $this->buatKelas();

        $this->unggah($kelas, $this->berkasCsv([
            'Nama,NISN',
            'Ahmad Zakly,1001',
            'Budi Zakly,1002',
        ]));

        $email = User::query()->whereIn('name', ['Ahmad Zakly', 'Budi Zakly'])->pluck('email')->all();

        $this->assertCount(2, $email);
        $this->assertCount(2, array_unique($email));
    }

    // ---------------------------------------------------------------- format & keamanan

    public function test_format_tidak_didukung_ditolak(): void
    {
        $kelas = $this->buatKelas();

        $berkas = UploadedFile::fake()->create('siswa.pdf', 10, 'application/pdf');

        $this->actingAs($this->sekolah)
            ->from(route('sekolah.kelas.detail', $kelas))
            ->post(route('sekolah.siswa.import', $kelas), ['berkas' => $berkas])
            ->assertSessionHasErrors('berkas');
    }

    public function test_berkas_wajib_dipilih(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($this->sekolah)
            ->from(route('sekolah.kelas.detail', $kelas))
            ->post(route('sekolah.siswa.import', $kelas), [])
            ->assertSessionHasErrors('berkas');
    }

    public function test_role_lain_tidak_dapat_mengimpor(): void
    {
        $kelas = $this->buatKelas();
        $lain = User::factory()->create();
        $lain->assignRole('perusahaan');

        $berkas = $this->berkasCsv(['Nama,NISN', 'Muhammad Zakly,123456']);

        $this->actingAs($lain)
            ->post(route('sekolah.siswa.import', $kelas), ['berkas' => $berkas])
            ->assertForbidden();
    }

    public function test_berkas_kosong_tidak_error(): void
    {
        $kelas = $this->buatKelas();

        $this->unggah($kelas, $this->berkasCsv([]))
            ->assertRedirect(route('sekolah.kelas.detail', $kelas))
            ->assertSessionHas('galat');

        $this->assertSame(0, User::query()->where('name', '!=', 'SMK Antartika 1')->count());
    }
}