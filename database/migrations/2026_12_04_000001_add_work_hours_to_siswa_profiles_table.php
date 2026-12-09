<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom jadwal kerja opsional pada `siswa_profiles` agar siswa yang
     * diterima pada lowongan dengan jam kerja khusus otomatis mengikuti jadwal tersebut,
     * dengan fallback ke jadwal default perusahaan terkait.
     */
    public function up(): void
    {
        Schema::table('siswa_profiles', function (Blueprint $table): void {
            $table->time('jam_masuk_mulai')->nullable()->after('divisi');
            $table->time('jam_masuk_selesai')->nullable()->after('jam_masuk_mulai');
            $table->time('jam_pulang')->nullable()->after('jam_masuk_selesai');
        });
    }

    /**
     * Menghapus kolom jadwal kerja khusus pada `siswa_profiles`.
     */
    public function down(): void
    {
        Schema::table('siswa_profiles', function (Blueprint $table): void {
            $table->dropColumn(['jam_masuk_mulai', 'jam_masuk_selesai', 'jam_pulang']);
        });
    }
};
