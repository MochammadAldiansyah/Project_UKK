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

        $perusahaanUser = User::firstOrCreate(
            ['email' => 'perusahaan@example.com'],
            [
                'name' => 'HRD Humma Teknologi',
                'password' => 'password123',
            ]
        );

        if (! $perusahaanUser->hasVerifiedEmail()) {
            $perusahaanUser->markEmailAsVerified();
        }

        if (! $perusahaanUser->hasRole('perusahaan')) {
            $perusahaanUser->assignRole('perusahaan');
        }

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

        $student = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password123',
            ]
        );

        if (! $student->hasVerifiedEmail()) {
            $student->markEmailAsVerified();
        }

        if (! $student->hasRole('siswa')) {
            $student->assignRole('siswa');
        }

        SiswaProfile::firstOrCreate(
            ['user_id' => $student->id],
            [
                'perusahaan_id' => $company->id,
                'nisn' => '0064821940',
                'kelas' => 'XII RPL 1',
                'sekolah' => 'SMK Antariksa 1 Sidoarjo',
                'divisi' => 'Rekayasa Perangkat Lunak',
            ]
        );
    }
}
