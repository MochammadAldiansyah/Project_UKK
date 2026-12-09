<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel `pengajuans` untuk mencatat lamaran PKL siswa ke lowongan
     * perusahaan beserta status persetujuannya.
     */
    public function up(): void
    {
        Schema::create('pengajuans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lowongan_id')->constrained('lowongans')->cascadeOnDelete();
            $table->foreignId('perusahaan_id')->constrained('perusahaans')->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->text('catatan_siswa')->nullable();
            $table->text('catatan_perusahaan')->nullable();
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamps();

            $table->index(['perusahaan_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Menghapus tabel `pengajuans`.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuans');
    }
};
