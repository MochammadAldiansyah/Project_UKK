<?php

namespace Database\Seeders;

use App\Models\Perusahaan;
use App\Models\SiswaProfile;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            HariLiburSeeder::class,
        ]);

        $perusahaanUser = $this->buatAkun('HRD Humma Teknologi', 'perusahaan@example.com', 'perusahaan');

        $company = Perusahaan::firstOrCreate(
            ['is_default' => true],
            [
                'user_id' => $perusahaanUser->id,
                'nama' => 'PT. HUMMA TEKNOLOGI INDONESIA',
                'alamat' => 'Perum Gpa Blok A',
                'jam_masuk_mulai' => '05:00:00',
                'jam_masuk_selesai' => '07:00:00',
                'jam_pulang' => '15:00:00',
                'istirahat_mulai' => '12:00:00',
                'istirahat_selesai' => '13:00:00',
                'hari_kerja' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
            ]
        );

        // Akun untuk setiap role dashboard, supaya semua halaman bisa dicoba
        // tanpa membuat akun manual lewat tinker.
        $this->buatAkun('Admin Sekolah', 'admin@example.com', 'admin');
        $this->buatAkun('Hendra Wijaya', 'pembimbing@example.com', 'pembimbing');

        // Akun sekolah dinamai institusinya, bukan nama orang: dari nama inilah
        // domain email akun guru disusun (`SekolahIdentitas`). "SMK Antartika 1"
        // menjadi smkantartika1pkl.com.
        //
        // Berbeda dari akun lain, namanya ikut diperbarui bila akunnya sudah ada
        // — `buatAkun` memakai firstOrCreate yang membiarkan nama lama, padahal
        // nilai lama itu ikut menentukan seluruh alamat email guru.
        $sekolah = $this->buatAkun('SMK Antartika 1', 'sekolah@example.com', 'sekolah');

        if ($sekolah->name !== 'SMK Antartika 1') {
            $sekolah->update(['name' => 'SMK Antartika 1']);
        }

        $student = $this->buatAkun('Test User', 'test@example.com', 'siswa');

        SiswaProfile::firstOrCreate(
            ['user_id' => $student->id],
            [
                'perusahaan_id' => $company->id,
                'nisn' => '0064821940',
                'kelas' => 'XII RPL 1',
                'sekolah' => 'SMK Antariksa 1 Sidoarjo',
                'divisi' => 'Rekayasa Perangkat Lunak',
                'pembimbing_sekolah' => 'Tirta Mandira',
            ]
        );
    }

    /**
     * Membuat akun contoh beserta role-nya.
     *
     * Memakai firstOrCreate supaya `db:seed` berulang tidak menggandakan akun,
     * dan markEmailAsVerified supaya langsung bisa login tanpa verifikasi.
     */
    private function buatAkun(string $nama, string $email, string $role): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $nama,
                'password' => 'password123',
            ]
        );

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }

        return $user;
    }
}