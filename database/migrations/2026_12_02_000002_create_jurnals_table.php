<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel `jurnals` untuk menyimpan laporan jurnal harian PKL siswa
     * yang menjadi penghubung antara role siswa (pengisi) dan perusahaan (pemantau).
     */
    public function up(): void
    {
        Schema::create('jurnals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('perusahaan_id')->constrained('perusahaans')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('kegiatan', 100);
            $table->text('deskripsi');
            $table->string('bukti_path')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'tanggal']);
            $table->index(['perusahaan_id', 'tanggal']);
        });
    }

    /**
     * Menghapus tabel `jurnals`.
     */
    public function down(): void
    {
        Schema::dropIfExists('jurnals');
    }
};
