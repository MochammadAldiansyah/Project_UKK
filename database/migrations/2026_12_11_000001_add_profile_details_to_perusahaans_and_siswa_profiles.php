<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan detail profil perusahaan (logo, industri, deskripsi, tahun berdiri,
     * ukuran, situs) serta data kontak siswa & pembimbing PKL yang sebelumnya hanya
     * tersedia pada slicing frontend, agar seluruh halaman dapat ditampilkan dari
     * data nyata tanpa mengubah tampilan.
     */
    public function up(): void
    {
        Schema::table('perusahaans', function (Blueprint $table): void {
            $table->string('logo')->nullable()->after('nama');
            $table->string('industri')->nullable()->after('logo');
            $table->text('deskripsi')->nullable()->after('alamat');
            $table->string('didirikan')->nullable()->after('deskripsi');
            $table->string('ukuran')->nullable()->after('didirikan');
            $table->string('situs')->nullable()->after('ukuran');
        });

        Schema::table('siswa_profiles', function (Blueprint $table): void {
            $table->string('no_hp')->nullable()->after('sekolah');
            $table->string('pembimbing_sekolah')->nullable()->after('no_hp');
            $table->string('pembimbing_sekolah_hp')->nullable()->after('pembimbing_sekolah');
            $table->string('pembimbing_industri')->nullable()->after('pembimbing_sekolah_hp');
            $table->string('pembimbing_industri_hp')->nullable()->after('pembimbing_industri');
        });
    }

    /**
     * Menghapus detail profil perusahaan dan data kontak siswa/pembimbing.
     */
    public function down(): void
    {
        Schema::table('perusahaans', function (Blueprint $table): void {
            $table->dropColumn(['logo', 'industri', 'deskripsi', 'didirikan', 'ukuran', 'situs']);
        });

        Schema::table('siswa_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'no_hp',
                'pembimbing_sekolah',
                'pembimbing_sekolah_hp',
                'pembimbing_industri',
                'pembimbing_industri_hp',
            ]);
        });
    }
};
