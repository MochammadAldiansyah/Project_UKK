<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel `hari_liburs` untuk menyimpan daftar tanggal merah nasional
     * (`perusahaan_id` bernilai null) maupun hari libur khusus perusahaan tertentu.
     */
    public function up(): void
    {
        Schema::create('hari_liburs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('perusahaan_id')->nullable()->constrained('perusahaans')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('keterangan');
            $table->timestamps();

            $table->index(['tanggal', 'perusahaan_id']);
        });
    }

    /**
     * Menghapus tabel `hari_liburs`.
     */
    public function down(): void
    {
        Schema::dropIfExists('hari_liburs');
    }
};
