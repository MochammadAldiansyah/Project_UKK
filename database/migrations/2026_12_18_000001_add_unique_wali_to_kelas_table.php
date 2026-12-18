<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menjaga aturan **satu guru pembimbing hanya untuk satu kelas** di level
     * database.
     *
     * Sebelumnya `kelas.wali_user_id` hanya berupa foreign key biasa, sehingga
     * dua baris kelas bisa menunjuk akun guru yang sama. Validasi di form saja
     * tidak cukup: request API atau penulisan langsung bisa melewatinya.
     *
     * Unique index membatasi satu akun guru muncul paling banyak sekali di
     * kolom ini. Kolomnya nullable, jadi banyak kelas tanpa guru (null) tetap
     * sah — beberapa database menganggap null berbeda satu sama lain pada
     * unique index, sehingga kelas yang belum punya wali tidak saling bentrok.
     *
     * Satu kelas tetap satu guru karena `wali_user_id` adalah satu kolom pada
     * baris kelas itu sendiri.
     *
     * CATATAN: bila database sudah terlanjur berisi satu guru pada dua kelas,
     * migrasi ini akan gagal dan TIDAK mengubah data apa pun. Data seperti itu
     * harus dibereskan lebih dulu secara manual.
     */
    public function up(): void
    {
        Schema::table('kelas', function (Blueprint $table): void {
            $table->unique('wali_user_id', 'kelas_wali_user_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table): void {
            $table->dropUnique('kelas_wali_user_id_unique');
        });
    }
};