<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Melengkapi tabel `perusahaans` untuk halaman Profil Perusahaan:
     * kontak & alamat (termasuk koordinat peta), penanggung jawab PKL,
     * serta data verifikasi NIB beserta statusnya.
     *
     * Kolom `logo`, `industri`, `deskripsi`, `didirikan`, `ukuran`, dan `situs`
     * sudah tersedia dari migrasi sebelumnya sehingga tidak diduplikasi di sini.
     */
    public function up(): void
    {
        Schema::table('perusahaans', function (Blueprint $table): void {
            // Kontak dan alamat.
            $table->string('kota', 100)->nullable()->after('alamat');
            $table->string('provinsi', 100)->nullable()->after('kota');
            $table->string('kode_pos', 10)->nullable()->after('provinsi');
            $table->string('telepon', 20)->nullable()->after('kode_pos');
            $table->string('email', 150)->nullable()->after('telepon');

            // Titik peta. Disimpan sebagai koordinat supaya lowongan & kartu
            // perusahaan dapat menampilkan lokasi sebenarnya, bukan gambar statis.
            $table->decimal('latitude', 10, 7)->nullable()->after('email');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');

            // Penanggung jawab PKL (orang, bukan badan usaha).
            $table->string('pj_nama', 150)->nullable()->after('longitude');
            $table->string('pj_jabatan', 100)->nullable()->after('pj_nama');
            $table->string('pj_hp', 20)->nullable()->after('pj_jabatan');
            $table->string('pj_email', 150)->nullable()->after('pj_hp');

            // Verifikasi perusahaan.
            // NIB unik: satu nomor tidak boleh dipakai dua perusahaan berbeda.
            $table->string('nib', 20)->nullable()->unique()->after('pj_email');
            $table->string('bentuk_usaha', 50)->nullable()->after('nib');
            $table->string('dokumen_nib')->nullable()->after('bentuk_usaha');
            $table->string('status_verifikasi', 20)->default('belum')->after('dokumen_nib');
            $table->timestamp('verified_at')->nullable()->after('status_verifikasi');
            $table->text('catatan_verifikasi')->nullable()->after('verified_at');

            $table->index('status_verifikasi');
        });

        // MySQL mengisi default hanya untuk baris baru; baris perusahaan yang
        // sudah ada sebelum kolom ini dibuat akan bernilai NULL dan membuat
        // tampilan gagal memanggil method enum. Nilainya dirapikan di sini.
        DB::table('perusahaans')->whereNull('status_verifikasi')->update([
            'status_verifikasi' => 'belum',
        ]);
    }

    /**
     * Menghapus kolom profil & verifikasi perusahaan.
     */
    public function down(): void
    {
        Schema::table('perusahaans', function (Blueprint $table): void {
            $table->dropColumn([
                'kota',
                'provinsi',
                'kode_pos',
                'telepon',
                'email',
                'latitude',
                'longitude',
                'pj_nama',
                'pj_jabatan',
                'pj_hp',
                'pj_email',
                'nib',
                'bentuk_usaha',
                'dokumen_nib',
                'status_verifikasi',
                'verified_at',
                'catatan_verifikasi',
            ]);
        });
    }
};