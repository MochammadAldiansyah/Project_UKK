<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel `lowongans` untuk menyimpan lowongan PKL yang dibuka oleh
     * masing-masing perusahaan beserta jadwal jam kerja yang berlaku.
     */
    public function up(): void
    {
        Schema::create('lowongans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('perusahaan_id')->constrained('perusahaans')->cascadeOnDelete();
            $table->string('posisi');
            $table->string('divisi');
            $table->string('mode_kerja', 20)->default('WFO');
            $table->string('lokasi')->nullable();
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('kuota')->default(1);
            $table->time('jam_masuk_mulai');
            $table->time('jam_masuk_selesai');
            $table->time('jam_pulang');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['perusahaan_id', 'is_active']);
        });

        Schema::table('siswa_profiles', function (Blueprint $table): void {
            $table->foreignId('lowongan_id')
                ->nullable()
                ->after('perusahaan_id')
                ->constrained('lowongans')
                ->nullOnDelete();
        });
    }

    /**
     * Menghapus relasi `lowongan_id` pada `siswa_profiles` dan tabel `lowongans`.
     */
    public function down(): void
    {
        Schema::table('siswa_profiles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('lowongan_id');
        });

        Schema::dropIfExists('lowongans');
    }
};
