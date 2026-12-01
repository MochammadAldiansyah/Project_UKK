<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel `absensis` untuk mencatat absensi harian siswa PKL
     * yang terintegrasi antara role siswa dan perusahaan.
     */
    public function up(): void
    {
        Schema::create('absensis', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('perusahaan_id')->constrained('perusahaans')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('status', 20)->default('hadir');
            $table->time('jam_masuk')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->boolean('is_terlambat')->default(false);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'tanggal']);
            $table->index(['perusahaan_id', 'tanggal']);
            $table->index(['tanggal', 'status']);
        });
    }

    /**
     * Menghapus tabel `absensis`.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensis');
    }
};
