<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Halaman error kustom (400/401/403/404/408/500/502) harus tampil otomatis
 * lewat view `resources/views/errors/{kode}.blade.php` beserta tombol aksinya.
 */
class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        // Route bantu untuk memicu kode HTTP yang tidak dipakai route nyata.
        Route::middleware('web')->get('/_uji/{kode}', function (string $kode) {
            abort((int) $kode);
        })->whereNumber('kode');
    }

    public function test_url_tidak_dikenal_menampilkan_halaman_404_kustom(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('Page Not Found')
            ->assertSee('Halaman yang kamu cari tidak ditemukan')
            ->assertSee('Kembali Ke Beranda')
            ->assertSee('assets/image/error/404-3d.png');
    }

    public function test_halaman_403_tampil_untuk_role_yang_tidak_berwenang(): void
    {
        $siswa = User::factory()->create();
        $siswa->assignRole('siswa');

        $this->actingAs($siswa)
            ->get(route('sekolah.dashboard'))
            ->assertForbidden()
            ->assertSee('403')
            ->assertSee('Access Denied')
            ->assertSee('Kamu tidak memiliki akses untuk membuka halaman ini.');
    }

    public function test_halaman_401_tampil_dengan_tombol_masuk(): void
    {
        $this->get('/_uji/401')
            ->assertStatus(401)
            ->assertSee('401')
            ->assertSee('Unauthorized')
            ->assertSee('Masuk Sekarang');
    }

    public function test_kode_error_lain_menampilkan_halaman_kustomnya(): void
    {
        $harapan = [
            400 => ['Bad Request', 'Kembali Ke Beranda'],
            408 => ['Request Timeout', 'Coba Lagi'],
            500 => ['Internal Server Error', 'Coba Lagi'],
            502 => ['Bad Gateway', 'Coba Lagi'],
        ];

        foreach ($harapan as $kode => [$judul, $tombol]) {
            $this->get('/_uji/' . $kode)
                ->assertStatus($kode)
                ->assertSee((string) $kode)
                ->assertSee($judul)
                ->assertSee($tombol)
                ->assertSee('assets/image/error/' . $kode . '-3d.png');
        }
    }

    public function test_tombol_beranda_mengarah_ke_dashboard_bila_sudah_login(): void
    {
        $sekolah = User::factory()->create();
        $sekolah->assignRole('sekolah');

        $this->actingAs($sekolah)
            ->get('/_uji/404')
            ->assertNotFound()
            ->assertSee('href="' . route('dashboard') . '"', false);
    }
}
