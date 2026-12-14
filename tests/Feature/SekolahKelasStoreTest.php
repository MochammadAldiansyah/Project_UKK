<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Menguji "Tambah Kelas" role Sekolah: penyimpanan kelas, pembuatan akun guru
 * pembimbing, aturan emailnya, dan pembatasan akses.
 */
class SekolahKelasStoreTest extends TestCase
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
     * Isian modal Tambah Kelas yang valid.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isian(array $ubah = []): array
    {
        return array_merge([
            'nama' => 'XII RPL 1',
            'deskripsi' => 'Kelas Rekayasa Perangkat Lunak angkatan 12.',
            'tingkat' => 'Tingkat XII',
            'kata_sandi' => 'rahasia123',
            'wali_nama' => 'Muhammad Rizal Himawan',
            'wali_hp' => '081234567890',
        ], $ubah);
    }

    public function test_role_sekolah_dapat_menambah_kelas(): void
    {
        $this->actingAs($this->sekolah)
            ->post(route('sekolah.kelas.store'), $this->isian())
            ->assertRedirect(route('sekolah.kelas'));

        $this->assertDatabaseHas('kelas', [
            'nama' => 'XII RPL 1',
            'tingkat' => 'Tingkat XII',
            'wali_nama' => 'Muhammad Rizal Himawan',
            'wali_email' => 'rizal.guru@smkantartika1pkl.com',
        ]);
    }

    /**
     * Kelas baru langsung terlihat pada daftar, dan pesan berhasilnya tampil.
     */
    public function test_kelas_baru_muncul_pada_halaman_kelola_kelas(): void
    {
        $this->actingAs($this->sekolah)->post(route('sekolah.kelas.store'), $this->isian());

        $this->actingAs($this->sekolah)
            ->get(route('sekolah.kelas'))
            ->assertOk()
            ->assertSee('XII RPL 1')
            ->assertSee('Kelas baru berhasil ditambahkan');
    }

    /**
     * Akun guru pembimbing ikut dibuat, sudah terverifikasi, dan bisa login
     * dengan kata sandi yang diketik sekolah.
     */
    public function test_akun_guru_pembimbing_dibuat_dan_dapat_login(): void
    {
        $this->actingAs($this->sekolah)->post(route('sekolah.kelas.store'), $this->isian());

        $guru = User::query()->where('email', 'rizal.guru@smkantartika1pkl.com')->first();

        $this->assertNotNull($guru);
        $this->assertSame('Muhammad Rizal Himawan', $guru->name);
        $this->assertTrue($guru->hasRole('pembimbing'));
        $this->assertTrue($guru->hasVerifiedEmail());
        $this->assertTrue(Hash::check('rahasia123', $guru->password));

        // Akunnya tersambung ke kelas yang dibuat.
        $this->assertDatabaseHas('kelas', [
            'nama' => 'XII RPL 1',
            'wali_user_id' => $guru->id,
        ]);
    }

    /**
     * Nama panggilan yang sama tidak boleh menghasilkan email yang bentrok —
     * emailnya diberi nomor urut, bukan menggagalkan penyimpanan.
     */
    public function test_nama_pembimbing_sama_mendapat_email_berbeda(): void
    {
        $this->actingAs($this->sekolah)->post(route('sekolah.kelas.store'), $this->isian());

        $this->actingAs($this->sekolah)->post(
            route('sekolah.kelas.store'),
            $this->isian(['nama' => 'XII RPL 2', 'wali_nama' => 'Rizal Himawan'])
        );

        $this->assertDatabaseHas('kelas', ['nama' => 'XII RPL 1', 'wali_email' => 'rizal.guru@smkantartika1pkl.com']);
        $this->assertDatabaseHas('kelas', ['nama' => 'XII RPL 2', 'wali_email' => 'rizal2.guru@smkantartika1pkl.com']);
    }

    /**
     * Pratinjau email memakai aturan yang sama dengan yang disimpan, jadi
     * alamat pada form tidak pernah berbeda dari alamat akunnya.
     */
    public function test_pratinjau_email_mengikuti_nama_pembimbing(): void
    {
        $this->actingAs($this->sekolah)
            ->getJson(route('sekolah.email-pembimbing', ['wali_nama' => 'Muhammad Rizal Himawan']))
            ->assertOk()
            ->assertJson(['email' => 'rizal.guru@smkantartika1pkl.com']);

        // Nama kosong: form cukup menampilkan contoh di placeholder.
        $this->actingAs($this->sekolah)
            ->getJson(route('sekolah.email-pembimbing', ['wali_nama' => '']))
            ->assertOk()
            ->assertJson(['email' => '']);
    }

    /**
     * Pratinjau harus menyebut alamat yang benar-benar akan dipakai, termasuk
     * nomor urutnya saat nama panggilannya sudah terpakai.
     */
    public function test_pratinjau_email_menyertakan_nomor_urut_bila_sudah_terpakai(): void
    {
        $this->actingAs($this->sekolah)->post(route('sekolah.kelas.store'), $this->isian());

        $this->actingAs($this->sekolah)
            ->getJson(route('sekolah.email-pembimbing', ['wali_nama' => 'Rizal Himawan']))
            ->assertOk()
            ->assertJson(['email' => 'rizal2.guru@smkantartika1pkl.com']);
    }

    public function test_nama_kelas_tidak_boleh_terduplikat(): void
    {
        $this->actingAs($this->sekolah)->post(route('sekolah.kelas.store'), $this->isian());

        $this->actingAs($this->sekolah)
            ->from(route('sekolah.kelas'))
            ->post(route('sekolah.kelas.store'), $this->isian(['wali_nama' => 'Budi Santoso']))
            ->assertSessionHasErrors('nama');

        $this->assertSame(1, Kelas::query()->count());
    }

    /**
     * Isian yang tidak lolos validasi tidak boleh menyisakan akun guru tanpa
     * kelasnya.
     */
    public function test_isian_tidak_valid_tidak_membuat_akun_guru(): void
    {
        $this->actingAs($this->sekolah)
            ->from(route('sekolah.kelas'))
            ->post(route('sekolah.kelas.store'), $this->isian(['tingkat' => 'Tingkat XIII']))
            ->assertSessionHasErrors('tingkat');

        $this->assertSame(0, Kelas::query()->count());
        $this->assertSame(1, User::query()->count(), 'Hanya akun sekolah yang seharusnya ada.');
    }

    public function test_kata_sandi_terlalu_pendek_ditolak(): void
    {
        $this->actingAs($this->sekolah)
            ->from(route('sekolah.kelas'))
            ->post(route('sekolah.kelas.store'), $this->isian(['kata_sandi' => '123']))
            ->assertSessionHasErrors('kata_sandi');
    }

    /**
     * Hanya role sekolah yang boleh menambah kelas.
     */
    public function test_role_lain_tidak_boleh_menambah_kelas(): void
    {
        $siswa = User::factory()->create();
        $siswa->assignRole('siswa');

        $this->actingAs($siswa)
            ->post(route('sekolah.kelas.store'), $this->isian())
            ->assertForbidden();

        $this->actingAs($siswa)
            ->getJson(route('sekolah.email-pembimbing', ['wali_nama' => 'Rizal']))
            ->assertForbidden();

        $this->assertSame(0, Kelas::query()->count());
    }
}
