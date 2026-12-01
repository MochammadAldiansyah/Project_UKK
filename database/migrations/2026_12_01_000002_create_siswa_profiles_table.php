<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel `siswa_profiles` untuk menyimpan informasi akademik siswa PKL
     * dan relasinya ke perusahaan tempat PKL.
     */
    public function up(): void
    {
        Schema::create('siswa_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('perusahaan_id')->nullable()->constrained('perusahaans')->nullOnDelete();
            $table->string('nisn')->nullable();
            $table->string('kelas')->nullable();
            $table->string('sekolah')->nullable();
            $table->string('divisi')->default('Rekayasa Perangkat Lunak');
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel `siswa_profiles`.
     */
    public function down(): void
    {
        Schema::dropIfExists('siswa_profiles');
    }
};
