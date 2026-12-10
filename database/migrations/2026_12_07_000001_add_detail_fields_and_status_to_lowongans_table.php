<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom status publikasi dan detail lowongan (tugas, kualifikasi,
     * kompetensi, dokumen persyaratan, fasilitas) ke tabel `lowongans`.
     */
    public function up(): void
    {
        Schema::table('lowongans', function (Blueprint $table): void {
            $table->string('status', 20)->default('dibuka')->after('is_active');
            $table->json('tugas')->nullable()->after('deskripsi');
            $table->json('kualifikasi')->nullable()->after('tugas');
            $table->json('kompetensi')->nullable()->after('kualifikasi');
            $table->json('dokumen')->nullable()->after('kuota');
            $table->json('fasilitas')->nullable()->after('dokumen');
        });

        DB::table('lowongans')
            ->where('is_active', false)
            ->update(['status' => 'ditutup']);
    }

    /**
     * Menghapus kolom status publikasi dan detail lowongan dari tabel `lowongans`.
     */
    public function down(): void
    {
        Schema::table('lowongans', function (Blueprint $table): void {
            $table->dropColumn([
                'status',
                'tugas',
                'kualifikasi',
                'kompetensi',
                'dokumen',
                'fasilitas',
            ]);
        });
    }
};
