<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom `pertanyaan` (JSON) pada `lowongans`, `jawaban` (JSON) pada `pengajuans`,
     * serta `tanggal_mulai_pkl` pada `siswa_profiles` agar perhitungan hari PKL baru
     * berjalan sejak siswa resmi diterima di perusahaan.
     */
    public function up(): void
    {
        Schema::table('lowongans', function (Blueprint $table): void {
            $table->json('pertanyaan')->nullable()->after('deskripsi');
        });

        Schema::table('pengajuans', function (Blueprint $table): void {
            $table->json('jawaban')->nullable()->after('catatan_siswa');
        });

        Schema::table('siswa_profiles', function (Blueprint $table): void {
            $table->date('tanggal_mulai_pkl')->nullable()->after('jam_pulang');
        });
    }

    /**
     * Menghapus kolom `pertanyaan`, `jawaban`, dan `tanggal_mulai_pkl`.
     */
    public function down(): void
    {
        Schema::table('lowongans', function (Blueprint $table): void {
            $table->dropColumn('pertanyaan');
        });

        Schema::table('pengajuans', function (Blueprint $table): void {
            $table->dropColumn('jawaban');
        });

        Schema::table('siswa_profiles', function (Blueprint $table): void {
            $table->dropColumn('tanggal_mulai_pkl');
        });
    }
};
