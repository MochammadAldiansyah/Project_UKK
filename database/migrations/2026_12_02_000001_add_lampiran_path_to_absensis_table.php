<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom `lampiran_path` pada tabel `absensis` untuk menyimpan
     * path bukti pendukung saat siswa mengajukan izin, sakit, atau dispensasi.
     */
    public function up(): void
    {
        Schema::table('absensis', function (Blueprint $table): void {
            $table->string('lampiran_path')->nullable()->after('keterangan');
        });
    }

    /**
     * Menghapus kolom `lampiran_path` dari tabel `absensis`.
     */
    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table): void {
            $table->dropColumn('lampiran_path');
        });
    }
};
