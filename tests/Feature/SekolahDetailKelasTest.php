<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Perusahaan;
use App\Models\PklPlacement;
use App\Models\User;
use App\Support\EmailSiswa;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Menguji seluruh fitur Kelola Kelas & Detail Kelas role Sekolah: pencarian,
 * filter, edit kelas, pembimbing, tambah/edit/hapus/reset sandi siswa, email
 * otomatis, popup detail siswa, dan pembatasan akses antar kelas.
 */
class SekolahDetailKelasTest extends TestCase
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
     * Kelas beserta akun guru pembimbingnya, dibuat lewat alur asli.
     */
    private function buatKelas(string $nama = 'XII RPL 1', string $wali = 'Rizal Himawan'): Kelas
    {
        $this->actingAs($this->sekolah)->post(route('sekolah.kelas.store'), [
            'nama' => $nama,
            'deskripsi' => 'Kelas RPL.',
            'tingkat' => 'Tingkat XII',
            'kata_sandi' => 'rahasia123',
            'wali_nama' => $wali,
            'wali_hp' => '081234567890',
        ]);

        return Kelas::query()->where('nama', $nama)->firstOrFail();
    }

    /**
     * Siswa baru pada sebuah kelas, dibuat lewat alur asli.
     */
    private function tambahSiswa(Kelas $kelas, string $nama = 'Muhammad Zakly', string $nisn = '123456'): User
    {
        $this->actingAs($this->sekolah)
            ->post(route('sekolah.siswa.store', $kelas), ['nama' => $nama, 'nisn' => $nisn]);

        return User::query()->where('name', $nama)->firstOrFail();
    }

    // ---------------------------------------------------------------- Search & filter

    public function test_pencarian_kelas_berdasarkan_nama(): void
    {
        $this->buatKelas('XII RPL 1');
        $this->buatKelas('XI TKJ 2', 'Budi Santoso');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas', ['cari' => 'TKJ']))
            ->assertOk()
            ->assertSee('XI TKJ 2')
            ->assertDontSee('XII RPL 1');
    }

    public function test_pencarian_kelas_juga_mencocokkan_nama_pembimbing(): void
    {
        $this->buatKelas('XII RPL 1', 'Rizal Himawan');
        $this->buatKelas('XI TKJ 2', 'Budi Santoso');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas', ['cari' => 'Budi']))
            ->assertOk()
            ->assertSee('XI TKJ 2')
            ->assertDontSee('XII RPL 1');
    }

    public function test_filter_tingkat_menyaring_daftar_kelas(): void
    {
        $this->buatKelas('XII RPL 1');
        $this->buatKelas('XI TKJ 2', 'Budi Santoso');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas', ['tingkat' => 'Tingkat XI']))
            ->assertOk()
            ->assertSee('XI TKJ 2')
            ->assertDontSee('XII RPL 1');
    }

    public function test_pencarian_dan_filter_dipakai_bersama(): void
    {
        $this->buatKelas('XII RPL 1');
        $this->buatKelas('XI TKJ 2', 'Budi Santoso');
        $this->buatKelas('XII TKJ 3', 'Siti Aminah');

        // Hanya yang tingkat XI *dan* mengandung "TKJ".
        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas', ['cari' => 'TKJ', 'tingkat' => 'Tingkat XI']))
            ->assertOk()
            ->assertSee('XI TKJ 2')
            ->assertDontSee('XII TKJ 3');
    }

    public function test_pencarian_siswa_dalam_kelas(): void
    {
        $kelas = $this->buatKelas();
        $this->tambahSiswa($kelas, 'Muhammad Zakly', '111');
        $this->tambahSiswa($kelas, 'Ahmad Rizky', '222');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas.detail', [$kelas, 'cari' => 'Zakly']))
            ->assertOk()
            ->assertSee('Muhammad Zakly')
            ->assertDontSee('Ahmad Rizky');
    }

    // ---------------------------------------------------------------- Edit kelas

    public function test_edit_kelas_menyimpan_perubahan(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($this->sekolah)
            ->put(route('sekolah.kelas.update', $kelas), [
                'nama' => 'XII RPL 1 Revisi',
                'deskripsi' => 'Deskripsi baru.',
            ])
            ->assertRedirect(route('sekolah.kelas.detail', $kelas));

        $this->assertDatabaseHas('kelas', [
            'id' => $kelas->id,
            'nama' => 'XII RPL 1 Revisi',
            'deskripsi' => 'Deskripsi baru.',
        ]);
    }

    /**
     * Nama kelas adalah kunci kaitan siswa ke kelasnya, jadi siswanya harus ikut
     * pindah — bukan tertinggal pada nama lama.
     */
    public function test_edit_nama_kelas_ikut_memindahkan_siswanya(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas);

        $this->actingAs($this->sekolah)->put(route('sekolah.kelas.update', $kelas), [
            'nama' => 'XII RPL 1 Baru',
            'deskripsi' => null,
        ]);

        $this->assertSame('XII RPL 1 Baru', $siswa->siswaProfile->fresh()->kelas);
    }

    public function test_edit_kelas_tidak_menggandakan_data(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($this->sekolah)->put(route('sekolah.kelas.update', $kelas), [
            'nama' => 'XII RPL 1',
            'deskripsi' => 'Tetap.',
        ]);

        $this->assertSame(1, Kelas::query()->count());
    }

    public function test_edit_kelas_menolak_nama_yang_dipakai_kelas_lain(): void
    {
        $this->buatKelas('XII RPL 1');
        $kedua = $this->buatKelas('XI TKJ 2', 'Budi Santoso');

        $this->actingAs($this->sekolah)
            ->from(route('sekolah.kelas.detail', $kedua))
            ->put(route('sekolah.kelas.update', $kedua), ['nama' => 'XII RPL 1'])
            ->assertSessionHasErrors('nama');
    }

    // ---------------------------------------------------------------- Pembimbing

    public function test_edit_pembimbing_menyimpan_perubahan(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($this->sekolah)
            ->put(route('sekolah.pembimbing.update', $kelas), [
                'wali_nama' => 'Rizal Himawan Saputra',
                'wali_hp' => '0899999999',
            ])
            ->assertRedirect(route('sekolah.kelas.detail', $kelas));

        $this->assertDatabaseHas('kelas', [
            'id' => $kelas->id,
            'wali_nama' => 'Rizal Himawan Saputra',
            'wali_hp' => '0899999999',
        ]);
    }

    /**
     * Nama pada akun guru ikut diperbarui, tetapi emailnya tetap supaya guru
     * masih bisa login.
     */
    public function test_edit_pembimbing_tidak_mengubah_email_akun_guru(): void
    {
        $kelas = $this->buatKelas();
        $email = $kelas->wali_email;
        $guru = $kelas->wali;

        $this->actingAs($this->sekolah)->put(route('sekolah.pembimbing.update', $kelas), [
            'wali_nama' => 'Nama Dikoreksi',
            'wali_hp' => null,
        ]);

        $this->assertSame($email, $kelas->fresh()->wali_email);
        $this->assertSame('Nama Dikoreksi', $guru->fresh()->name);
    }

    public function test_edit_pembimbing_hanya_mengubah_kelas_yang_dipilih(): void
    {
        $pertama = $this->buatKelas('XII RPL 1', 'Rizal Himawan');
        $kedua = $this->buatKelas('XI TKJ 2', 'Budi Santoso');

        $this->actingAs($this->sekolah)->put(route('sekolah.pembimbing.update', $pertama), [
            'wali_nama' => 'Rizal Baru',
            'wali_hp' => null,
        ]);

        $this->assertSame('Budi Santoso', $kedua->fresh()->wali_nama);
    }

    public function test_edit_pembimbing_wajib_nama(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($this->sekolah)
            ->from(route('sekolah.kelas.detail', $kelas))
            ->put(route('sekolah.pembimbing.update', $kelas), ['wali_nama' => ''])
            ->assertSessionHasErrors('wali_nama');
    }

    // ---------------------------------------------------------------- Tambah siswa

    public function test_tambah_siswa_membuat_akun_dan_menghubungkannya_ke_kelas(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($this->sekolah)
            ->post(route('sekolah.siswa.store', $kelas), [
                'nama' => 'Muhammad Zakly',
                'nisn' => '1234567890',
            ])
            ->assertRedirect(route('sekolah.kelas.detail', $kelas));

        $siswa = User::query()->where('name', 'Muhammad Zakly')->firstOrFail();

        $this->assertTrue($siswa->hasRole('siswa'));
        $this->assertTrue($siswa->hasVerifiedEmail());
        $this->assertSame('Muhammad Zakly', $siswa->name);
        $this->assertSame('1234567890', $siswa->siswaProfile->nisn);
        $this->assertSame($kelas->nama, $siswa->siswaProfile->kelas);
    }

    /**
     * Siswa login memakai kata sandi awal kelasnya — nilai yang ditampilkan pada
     * popup Detail Kelas untuk diteruskan sekolah.
     */
    public function test_akun_siswa_memakai_kata_sandi_awal_kelas(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas);

        $this->assertTrue(Hash::check('rahasia123', $siswa->password));
        $this->assertNotSame('rahasia123', $siswa->password, 'Kata sandi tidak boleh tersimpan apa adanya.');
    }

    public function test_siswa_baru_langsung_muncul_pada_daftar(): void
    {
        $kelas = $this->buatKelas();
        $this->tambahSiswa($kelas, 'Muhammad Zakly');

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas.detail', $kelas))
            ->assertOk()
            ->assertSee('Muhammad Zakly');
    }

    public function test_nisn_duplikat_ditolak(): void
    {
        $kelas = $this->buatKelas();
        $this->tambahSiswa($kelas, 'Muhammad Zakly', '999');

        $this->actingAs($this->sekolah)
            ->from(route('sekolah.kelas.detail', $kelas))
            ->post(route('sekolah.siswa.store', $kelas), ['nama' => 'Orang Lain', 'nisn' => '999'])
            ->assertSessionHasErrors('nisn');

        $this->assertNull(User::query()->where('name', 'Orang Lain')->first());
    }

    public function test_nama_siswa_wajib(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($this->sekolah)
            ->from(route('sekolah.kelas.detail', $kelas))
            ->post(route('sekolah.siswa.store', $kelas), ['nama' => '', 'nisn' => null])
            ->assertSessionHasErrors('nama');
    }

    public function test_nisn_harus_angka(): void
    {
        $kelas = $this->buatKelas();

        $this->actingAs($this->sekolah)
            ->from(route('sekolah.kelas.detail', $kelas))
            ->post(route('sekolah.siswa.store', $kelas), ['nama' => 'Muhammad Zakly', 'nisn' => 'abc'])
            ->assertSessionHasErrors('nisn');
    }

    // ---------------------------------------------------------------- Email otomatis

    public function test_email_siswa_dibuat_dari_nama_belakang(): void
    {
        $this->assertSame('zakly.siswa@smkantartika1pkl.com', EmailSiswa::buat('Muhammad Zakly'));
        $this->assertSame('pratama.siswa@smkantartika1pkl.com', EmailSiswa::buat('Ahmad Rizky Pratama'));
        $this->assertSame('santoso.siswa@smkantartika1pkl.com', EmailSiswa::buat('Budi Santoso'));
    }

    public function test_awalan_bukan_nama_dibuang(): void
    {
        // "Muhammad Zakly" bukan `muhammad.siswa`, melainkan nama belakangnya.
        $this->assertSame('zakly', EmailSiswa::namaBelakang('Muhammad Zakly'));
        $this->assertSame('zakly', EmailSiswa::namaBelakang('Zakly'));
    }

    public function test_email_siswa_unik_dengan_nomor_urut(): void
    {
        $kelas = $this->buatKelas();

        $this->tambahSiswa($kelas, 'Ahmad Zakly', '1001');
        $this->tambahSiswa($kelas, 'Budi Zakly', '1002');

        $this->assertDatabaseHas('users', ['email' => 'zakly.siswa@smkantartika1pkl.com']);
        $this->assertDatabaseHas('users', ['email' => 'zakly2.siswa@smkantartika1pkl.com']);
    }

    public function test_pratinjau_email_siswa_dari_server(): void
    {
        $this->actingAs($this->sekolah)
            ->getJson(route('sekolah.email-siswa', ['nama' => 'Muhammad Zakly']))
            ->assertOk()
            ->assertJson(['email' => 'zakly.siswa@smkantartika1pkl.com']);

        $this->actingAs($this->sekolah)
            ->getJson(route('sekolah.email-siswa', ['nama' => '']))
            ->assertOk()
            ->assertJson(['email' => '']);
    }

    /**
     * Alamat yang ditampilkan form harus sama dengan yang benar-benar tersimpan.
     */
    public function test_pratinjau_sama_dengan_email_yang_tersimpan(): void
    {
        $kelas = $this->buatKelas();

        $pratinjau = $this->actingAs($this->sekolah)
            ->getJson(route('sekolah.email-siswa', ['nama' => 'Muhammad Zakly']))
            ->json('email');

        $siswa = $this->tambahSiswa($kelas, 'Muhammad Zakly');

        $this->assertSame($pratinjau, $siswa->email);
    }

    // ---------------------------------------------------------------- Edit siswa

    public function test_edit_siswa_menyimpan_perubahan(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas);

        $this->actingAs($this->sekolah)
            ->put(route('sekolah.siswa.update', [$kelas, $siswa]), [
                'nama' => 'Muhammad Zakly Revisi',
                'nisn' => '777',
            ])
            ->assertRedirect(route('sekolah.kelas.detail', $kelas));

        $this->assertSame('Muhammad Zakly Revisi', $siswa->fresh()->name);
        $this->assertSame('777', $siswa->siswaProfile->fresh()->nisn);
    }

    public function test_edit_siswa_tidak_membuat_akun_baru(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas);
        $sebelum = User::query()->count();

        $this->actingAs($this->sekolah)->put(route('sekolah.siswa.update', [$kelas, $siswa]), [
            'nama' => 'Nama Baru',
            'nisn' => '888',
        ]);

        $this->assertSame($sebelum, User::query()->count());
        $this->assertSame('Nama Baru', $siswa->fresh()->name);
    }

    public function test_edit_siswa_boleh_mempertahankan_nisn_sendiri(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas, 'Muhammad Zakly', '555');

        $this->actingAs($this->sekolah)
            ->put(route('sekolah.siswa.update', [$kelas, $siswa]), ['nama' => 'Nama Baru', 'nisn' => '555'])
            ->assertSessionHasNoErrors();
    }

    public function test_edit_siswa_hanya_mengubah_siswa_yang_dipilih(): void
    {
        $kelas = $this->buatKelas();
        $pertama = $this->tambahSiswa($kelas, 'Muhammad Zakly', '101');
        $kedua = $this->tambahSiswa($kelas, 'Ahmad Rizky', '102');

        $this->actingAs($this->sekolah)->put(route('sekolah.siswa.update', [$kelas, $pertama]), [
            'nama' => 'Zakly Baru',
            'nisn' => '101',
        ]);

        $this->assertSame('Ahmad Rizky', $kedua->fresh()->name);
    }

    // ---------------------------------------------------------------- Hapus siswa

    public function test_hapus_siswa_menghapus_akun_dan_profilnya(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas);

        $this->actingAs($this->sekolah)
            ->delete(route('sekolah.siswa.destroy', [$kelas, $siswa]))
            ->assertRedirect(route('sekolah.kelas.detail', $kelas));

        $this->assertDatabaseMissing('users', ['id' => $siswa->id]);
        $this->assertDatabaseMissing('siswa_profiles', ['user_id' => $siswa->id]);
    }

    /**
     * Data turunan siswa tidak meninggalkan baris yatim setelah akunnya dihapus.
     */
    public function test_hapus_siswa_membersihkan_data_turunannya(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas);

        $perusahaan = Perusahaan::query()->create(['nama' => 'PT Contoh']);

        Absensi::query()->create([
            'user_id' => $siswa->id,
            'perusahaan_id' => $perusahaan->id,
            'tanggal' => now()->toDateString(),
            'status' => 'hadir',
        ]);

        $this->actingAs($this->sekolah)->delete(route('sekolah.siswa.destroy', [$kelas, $siswa]));

        $this->assertSame(0, Absensi::query()->where('user_id', $siswa->id)->count());
    }

    public function test_hapus_siswa_hanya_menghapus_siswa_yang_dipilih(): void
    {
        $kelas = $this->buatKelas();
        $dihapus = $this->tambahSiswa($kelas, 'Muhammad Zakly', '201');
        $tetap = $this->tambahSiswa($kelas, 'Ahmad Rizky', '202');

        $this->actingAs($this->sekolah)->delete(route('sekolah.siswa.destroy', [$kelas, $dihapus]));

        $this->assertDatabaseHas('users', ['id' => $tetap->id]);
    }

    // ---------------------------------------------------------------- Reset sandi

    public function test_reset_sandi_mengembalikan_ke_sandi_awal_kelas(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas);

        $siswa->update(['password' => 'sudah-diganti']);

        $this->actingAs($this->sekolah)
            ->post(route('sekolah.siswa.reset-sandi', [$kelas, $siswa]), ['konfirmasi' => '1'])
            ->assertRedirect(route('sekolah.kelas.detail', $kelas));

        $this->assertTrue(Hash::check('rahasia123', $siswa->fresh()->password));
    }

    /**
     * Modal reset sandi tidak lagi memuat kotak centang, jadi persetujuannya
     * dikirim lewat isian tersembunyi — tetapi server tetap menolak form yang
     * tidak membawa `konfirmasi`.
     */
    public function test_reset_sandi_wajib_membawa_konfirmasi(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas);

        $siswa->update(['password' => 'sudah-diganti']);

        $this->actingAs($this->sekolah)
            ->from(route('sekolah.kelas.detail', $kelas))
            ->post(route('sekolah.siswa.reset-sandi', [$kelas, $siswa]))
            ->assertSessionHasErrors('konfirmasi');

        $this->assertTrue(Hash::check('sudah-diganti', $siswa->fresh()->password));
    }

    // ---------------------------------------------------------------- Detail siswa

    public function test_detail_siswa_mengembalikan_data_dari_database(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas, 'Muhammad Zakly', '123456');

        $this->actingAs($this->sekolah)
            ->getJson(route('sekolah.siswa.detail', [$kelas, $siswa]))
            ->assertOk()
            ->assertJson([
                'nama' => 'Muhammad Zakly',
                'kelas' => $kelas->nama,
                'sekolah' => 'SMK Antartika 1',
                'avatar' => null,
            ]);
    }

    /**
     * Kolom yang belum diisi siswa dibiarkan null, sehingga tampilan
     * menampilkan tanda kosong — bukan nilai karangan.
     */
    public function test_detail_siswa_mengosongkan_kolom_yang_belum_diisi(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas);

        $this->actingAs($this->sekolah)
            ->getJson(route('sekolah.siswa.detail', [$kelas, $siswa]))
            ->assertOk()
            ->assertJson(['avatar' => null, 'mitra' => null]);
    }

    /**
     * Siswa yang sudah ditempatkan membawa data mitra beserta durasi PKL-nya,
     * karena popup Detail Siswa menampilkan keduanya.
     */
    public function test_detail_siswa_membawa_data_mitra_pkl(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas);

        $perusahaan = Perusahaan::query()->create([
            'nama' => 'PT Arunika Digital Nusantara',
            'industri' => 'Teknologi Informasi',
            'alamat' => 'Jl. Raya Jemursari 76',
            'kota' => 'Surabaya',
            'provinsi' => 'Jawa Timur',
            'kode_pos' => '60237',
            'telepon' => '0897654321',
            'is_default' => false,
        ]);

        $siswa->siswaProfile->update(['perusahaan_id' => $perusahaan->id]);

        PklPlacement::query()->create([
            'user_id' => $siswa->id,
            'perusahaan_id' => $perusahaan->id,
            'status' => PklPlacement::STATUS_ACTIVE,
            'jam_masuk_mulai' => '07:00:00',
            'jam_masuk_selesai' => '08:00:00',
            'jam_pulang' => '15:00:00',
            'tanggal_mulai' => '2026-11-20',
            'tanggal_selesai' => '2027-05-22',
        ]);

        $this->actingAs($this->sekolah)
            ->getJson(route('sekolah.siswa.detail', [$kelas, $siswa]))
            ->assertOk()
            ->assertJsonPath('mitra.nama', 'PT Arunika Digital Nusantara')
            ->assertJsonPath('mitra.kota', 'Surabaya')
            // Tanggal sudah berupa teks siap tampil, bukan objek tanggal.
            ->assertJsonPath('mitra.tanggal_mulai', '20/11/2026')
            ->assertJsonPath('mitra.tanggal_selesai', '22/05/2027');
    }

    // ---------------------------------------------------------------- Otorisasi

    public function test_siswa_kelas_lain_tidak_dapat_diubah_lewat_kelas_ini(): void
    {
        $kelasA = $this->buatKelas('XII RPL 1');
        $kelasB = $this->buatKelas('XI TKJ 2', 'Budi Santoso');

        $siswaB = $this->tambahSiswa($kelasB, 'Ahmad Rizky', '900');

        // Id siswa kelas B ditempelkan ke alamat kelas A.
        $this->actingAs($this->sekolah)
            ->put(route('sekolah.siswa.update', [$kelasA, $siswaB]), ['nama' => 'Dibajak', 'nisn' => '900'])
            ->assertNotFound();

        $this->actingAs($this->sekolah)
            ->delete(route('sekolah.siswa.destroy', [$kelasA, $siswaB]))
            ->assertNotFound();

        $this->assertSame('Ahmad Rizky', $siswaB->fresh()->name);
    }

    public function test_role_lain_tidak_dapat_mengelola_kelas(): void
    {
        $kelas = $this->buatKelas();
        $siswa = $this->tambahSiswa($kelas);

        $lain = User::factory()->create();
        $lain->assignRole('perusahaan');

        $this->actingAs($lain)
            ->put(route('sekolah.kelas.update', $kelas), ['nama' => 'Diubah'])
            ->assertForbidden();

        $this->actingAs($lain)
            ->post(route('sekolah.siswa.store', $kelas), ['nama' => 'Penyusup'])
            ->assertForbidden();

        $this->actingAs($lain)
            ->delete(route('sekolah.siswa.destroy', [$kelas, $siswa]))
            ->assertForbidden();
    }

    public function test_perusahaan_tidak_dapat_membuka_halaman_kelas(): void
    {
        $kelas = $this->buatKelas();

        $lain = User::factory()->create();
        $lain->assignRole('perusahaan');

        $this->actingAs($lain)->get(route('sekolah.kelas.detail', $kelas))->assertForbidden();
    }
}