<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan data profil yang diisi sendiri oleh siswa: foto akun, alamat,
     * berkas CV, dan tautan portofolio.
     *
     * Data akademik (NISN, kelas, sekolah, kompetensi, pembimbing) sengaja tidak
     * disentuh karena berasal dari sekolah dan hanya-baca di halaman profil.
     *
     * Foto disimpan di `users` agar navbar memakai sumber yang sama dengan
     * halaman profil; kolom `avatar` memang sudah dibaca `navbar.blade.php`.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar')->nullable()->after('password');
        });

        Schema::table('siswa_profiles', function (Blueprint $table): void {
            $table->text('alamat')->nullable()->after('no_hp');
            $table->string('cv_path')->nullable()->after('alamat');
            $table->string('portofolio')->nullable()->after('cv_path');
        });
    }

    /**
     * Menghapus kolom profil siswa yang ditambahkan migrasi ini.
     */
    public function down(): void
    {
        Schema::table('siswa_profiles', function (Blueprint $table): void {
            $table->dropColumn(['alamat', 'cv_path', 'portofolio']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('avatar');
        });
    }
};