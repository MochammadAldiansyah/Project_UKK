<?php

declare(strict_types=1);

use App\Support\EmailPembimbing;
use App\Support\SekolahIdentitas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Membuat tabel `kelas`.
     *
     * Sebelumnya kelas hanya berupa teks pada `siswa_profiles.kelas`, sehingga
     * deskripsi, tingkat, kata sandi awal, dan wali kelas tidak punya tempat
     * untuk disimpan. Tabel ini menjadi sumber data kelas untuk role sekolah.
     */
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table): void {
            $table->id();
            $table->string('nama')->unique();
            $table->text('deskripsi')->nullable();
            $table->string('tingkat', 20);

            // Kata sandi awal untuk akun siswa di kelas ini. Disimpan
            // terenkripsi lewat cast `encrypted` pada model Kelas — bukan
            // di-hash — karena nilainya perlu bisa ditampilkan kembali kepada
            // sekolah untuk diteruskan ke siswa.
            $table->string('kata_sandi');

            // Wali kelas sekaligus pemegang akun pembimbing role `pembimbing`.
            $table->string('wali_nama');
            $table->string('wali_hp', 20)->nullable();
            $table->string('wali_email')->unique();
            $table->foreignId('wali_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });

        $this->pindahkanKelasLama();
    }

    /**
     * Memindahkan kelas yang selama ini hanya berupa teks pada
     * `siswa_profiles.kelas` ke tabel baru.
     *
     * Tanpa langkah ini, daftar kelas pada halaman Kelola Kelas akan kosong
     * setelah migrasi meski siswanya sudah punya kelas — tabel baru belum tahu
     * kelas apa saja yang ada.
     *
     * Kata sandi awal diisi acak karena tidak ada nilai aslinya yang tersimpan;
     * sekolah menetapkan kata sandi siswa lewat form saat kelasnya diperbarui.
     * Nilainya dienkripsi seperti penyimpanan biasa agar bisa dibaca kembali.
     */
    private function pindahkanKelasLama(): void
    {
        $namaKelas = DB::table('siswa_profiles')
            ->selectRaw('TRIM(kelas) as kelas')
            ->selectRaw('MAX(pembimbing_sekolah) as pembimbing')
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->groupBy('kelas')
            ->orderBy('kelas')
            ->get();

        $dipakai = [];

        foreach ($namaKelas as $baris) {
            $pembimbing = trim((string) $baris->pembimbing);
            $nama = $pembimbing !== '' ? $pembimbing : 'Belum Ditentukan';

            DB::table('kelas')->insert([
                'nama' => $baris->kelas,
                'deskripsi' => null,
                'tingkat' => $this->tebakTingkat($baris->kelas),
                'kata_sandi' => Crypt::encryptString(Str::random(12)),
                'wali_nama' => $nama,
                'wali_hp' => null,
                'wali_email' => $this->emailUnik($nama, $dipakai),
                'wali_user_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Tingkat kelas dari namanya, mis. "XII RPL 1" -> "Tingkat XII".
     * Bila tidak terbaca, dipakai tingkat X agar barisnya tetap tersimpan.
     */
    private function tebakTingkat(string $nama): string
    {
        foreach (['XII', 'XI', 'X'] as $tingkat) {
            if (preg_match('/\b' . $tingkat . '\b/i', $nama) === 1) {
                return 'Tingkat ' . $tingkat;
            }
        }

        return 'Tingkat X';
    }

    /**
     * Email wali yang belum terpakai, mengikuti pola `EmailPembimbing`.
     * Nama pembimbing yang sama menghasilkan alamat berbeda dengan tambahan
     * angka, sehingga batasan unik pada kolomnya tidak terlanggar.
     *
     * Domainnya diambil sekali di luar loop: `SekolahIdentitas::domain()`
     * membaca nama sekolah dari tabel users, dan pada saat migrasi ini berjalan
     * sekolahnya biasanya belum ada sehingga yang dipakai adalah nama contoh.
     *
     * @param  list<string>  $dipakai
     */
    private function emailUnik(string $nama, array &$dipakai): string
    {
        $domain = SekolahIdentitas::domain();
        $urutan = 1;

        do {
            $email = EmailPembimbing::pengguna($nama, $urutan) . '@' . $domain;
            $urutan++;
        } while (in_array($email, $dipakai, true));

        $dipakai[] = $email;

        return $email;
    }

    /**
     * Menghapus tabel `kelas`.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};