<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyimpan konfigurasi jam kerja standar perusahaan (termasuk istirahat dan
     * hari kerja) serta membuat tabel `work_units` sebagai unit kerja milik
     * perusahaan yang nantinya dipilih saat membuka lowongan.
     */
    public function up(): void
    {
        Schema::table('perusahaans', function (Blueprint $table): void {
            $table->time('istirahat_mulai')->nullable()->after('jam_pulang');
            $table->time('istirahat_selesai')->nullable()->after('istirahat_mulai');
            // Hari kerja disimpan sebagai daftar nama hari, mis. ["Senin","Selasa"].
            $table->json('hari_kerja')->nullable()->after('istirahat_selesai');
        });

        Schema::create('work_units', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('perusahaan_id')->constrained('perusahaans')->cascadeOnDelete();
            $table->string('nama');
            $table->text('deskripsi')->nullable();

            // Pembimbing industri yang ditugaskan pada unit ini.
            $table->string('pembimbing_nama')->nullable();
            $table->string('pembimbing_hp')->nullable();

            // Jadwal kerja unit; nilainya diwarisi dari jam kerja standar perusahaan
            // saat unit dibuat, lalu dapat disesuaikan per unit.
            $table->time('jam_masuk_mulai');
            $table->time('jam_masuk_selesai');
            $table->time('jam_pulang');
            $table->time('istirahat_mulai')->nullable();
            $table->time('istirahat_selesai')->nullable();
            $table->json('hari_kerja')->nullable();

            // Unit nonaktif tidak ditawarkan untuk lowongan baru, tetapi riwayat
            // penempatan yang memakainya tetap utuh.
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['perusahaan_id', 'is_active']);
        });
    }

    /**
     * Menghapus tabel `work_units` dan kolom jam kerja tambahan pada perusahaan.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_units');

        Schema::table('perusahaans', function (Blueprint $table): void {
            $table->dropColumn(['istirahat_mulai', 'istirahat_selesai', 'hari_kerja']);
        });
    }
};