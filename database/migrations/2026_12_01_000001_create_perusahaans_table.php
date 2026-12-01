<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel `perusahaans` untuk menyimpan profil mitra perusahaan PKL
     * beserta konfigurasi jam masuk dan jam pulang masing-masing perusahaan.
     */
    public function up(): void
    {
        Schema::create('perusahaans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama');
            $table->string('alamat')->nullable();
            $table->time('jam_masuk_mulai')->default('05:00:00');
            $table->time('jam_masuk_selesai')->default('07:00:00');
            $table->time('jam_pulang')->default('15:00:00');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel `perusahaans`.
     */
    public function down(): void
    {
        Schema::dropIfExists('perusahaans');
    }
};
