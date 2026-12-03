<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menormalkan kolom `waktu_pengisian` yang hanya ada pada sebagian database lokal
 * (sisa draft migration yang tidak pernah di-commit). Kolom ini NOT NULL tanpa
 * default sehingga seluruh INSERT jurnal gagal. Dibuat nullable dan diisi dari
 * `created_at` agar data lama tetap utuh dan insert baru tidak lagi ditolak.
 *
 * Tidak ada kode aplikasi yang membaca kolom ini; waktu pengisian ditampilkan
 * dari `created_at` (lihat Jurnal::formattedWaktu()).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('jurnals', 'waktu_pengisian')) {
            return;
        }

        Schema::table('jurnals', function (Blueprint $table): void {
            $table->time('waktu_pengisian')->nullable()->change();
        });

        DB::table('jurnals')
            ->whereNull('waktu_pengisian')
            ->whereNotNull('created_at')
            ->update(['waktu_pengisian' => DB::raw('TIME(created_at)')]);
    }

    public function down(): void
    {
        // Kolom ini tidak ada pada schema resmi, jadi tidak dikembalikan.
    }
};