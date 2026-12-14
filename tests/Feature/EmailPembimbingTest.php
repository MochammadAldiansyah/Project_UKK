<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Support\EmailPembimbing;
use App\Support\SekolahIdentitas;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Menguji aturan pembuatan email guru pembimbing.
 *
 * Aturan ini dipakai bersama oleh form (pratinjau), penyimpanan kelas, dan
 * migrasi data kelas lama, jadi salah di sini akan terasa di tiga tempat.
 *
 * Domainnya berasal dari nama akun ber-role sekolah (`SekolahIdentitas`),
 * sehingga berkas ini memakai database: nama sekolahnya sengaja dibuat seperti
 * di aplikasi nyata, bukan nama orang.
 */
class EmailPembimbingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $sekolah = User::factory()->create(['name' => 'SMK Antartika 1']);
        $sekolah->assignRole('sekolah');
    }

    /**
     * Nama yang diketik sekolah beserta nama panggilan yang seharusnya diambil.
     *
     * @return array<string, array{string, string}>
     */
    public static function nama(): array
    {
        return [
            'dua kata' => ['Rizal Himawan', 'rizal'],
            'tiga kata' => ['Budi Santoso Wijaya', 'budi'],
            'huruf besar semua' => ['HENDRA WIJAYA', 'hendra'],
            'spasi berlebih' => ['  Siti   Aminah  ', 'siti'],
            'satu kata' => ['Sutrisno', 'sutrisno'],
            // "Muhammad" dan variannya bukan nama panggilan sehari-hari.
            'awalan muhammad' => ['Muhammad Rizal Himawan', 'rizal'],
            'awalan mohammad' => ['Mohammad Fauzi', 'fauzi'],
            'awalan mochamad' => ['Mochamad Yusuf', 'yusuf'],
            'awalan muhammad bertingkat' => ['Muhammad Nur Hidayat', 'nur'],
            // Gelar ditulis dengan titik atau koma, jadi tersaring.
            'bergelar titik' => ['Ahmad Fauzi, S.Pd', 'ahmad'],
            'bergelar dua' => ['Dewi Lestari, S.Si., M.Pd', 'dewi'],
            'bergelar singkat' => ['Ir. Bambang Sutrisno', 'bambang'],
            'sapaan haji' => ['H. Abdul Rahman', 'abdul'],
            // "Sri" bukan gelar: selain sapaan, kata itu juga nama depan.
            'nama depan sri' => ['Sri Wahyuni', 'sri'],
            // Seluruh kata tersaring: dipakai kata pertama apa adanya, bukan kosong.
            'hanya awalan' => ['Muhammad', 'muhammad'],
            // Tidak ada nama sama sekali, jadi tidak ada nama panggilan.
            'kosong' => ['', ''],
            'hanya spasi' => ['   ', ''],
        ];
    }

    #[DataProvider('nama')]
    public function test_nama_panggilan_diambil_sesuai_aturan(string $input, string $harapan): void
    {
        $this->assertSame($harapan, EmailPembimbing::namaPanggilan($input));
    }

    /**
     * Domain diambil dari nama sekolah yang sudah diisikan.
     */
    public function test_domain_mengikuti_nama_sekolah(): void
    {
        $this->assertSame('smkantartika1', SekolahIdentitas::slug());
        $this->assertSame('smkantartika1pkl.com', SekolahIdentitas::domain());
    }

    /**
     * Bentuk alamatnya: nama panggilan lebih dulu, baru ".guru".
     */
    public function test_email_memakai_nama_panggilan_lalu_guru(): void
    {
        $this->assertSame('rizal.guru@smkantartika1pkl.com', EmailPembimbing::buat('Rizal Himawan'));
        $this->assertSame('rizal.guru@smkantartika1pkl.com', EmailPembimbing::buat('Muhammad Rizal Himawan'));
    }

    /**
     * Nomor urut memberi alamat pembeda, sehingga dua guru bernama panggilan
     * sama tidak saling menimpa.
     */
    public function test_nomor_urutan_membuat_alamat_berbeda(): void
    {
        $this->assertSame('rizal2.guru@smkantartika1pkl.com', EmailPembimbing::buat('Rizal Himawan', 2));
        $this->assertSame('rizal3.guru@smkantartika1pkl.com', EmailPembimbing::buat('Rizal Himawan', 3));
    }

    public function test_nama_berbeda_menghasilkan_email_berbeda(): void
    {
        $email = [
            EmailPembimbing::buat('Rizal Himawan'),
            EmailPembimbing::buat('Budi Santoso'),
            EmailPembimbing::buat('Siti Aminah'),
        ];

        $this->assertCount(3, array_unique($email));
    }

    /**
     * Nama kosong tidak pernah sampai ke sini — formulir memeriksanya lebih dulu
     * dan `SekolahKelasService::emailTersedia()` mengembalikan string kosong —
     * tetapi alamat yang dihasilkan tetap harus berbentuk email yang sah.
     */
    public function test_nama_kosong_tetap_menghasilkan_alamat_yang_sah(): void
    {
        $this->assertSame('guru@smkantartika1pkl.com', EmailPembimbing::buat(''));
    }

    /**
     * Sekolah yang belum punya akun tetap menghasilkan domain yang terbentuk,
     * bukan alamat tanpa domain.
     */
    public function test_tanpa_akun_sekolah_dipakai_nama_contoh(): void
    {
        User::query()->role('sekolah')->delete();

        $this->assertSame(SekolahIdentitas::NAMA_CONTOH, SekolahIdentitas::nama());
        $this->assertSame('smkantartika1pkl.com', SekolahIdentitas::domain());
    }
}
