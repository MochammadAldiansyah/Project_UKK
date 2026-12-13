<?php

declare(strict_types=1);

use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\SiswaProfile;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menghubungkan lowongan ke unit kerja, lalu membuat tabel `pkl_placements`
     * sebagai entitas penempatan PKL tersendiri (menggantikan data penempatan
     * yang sebelumnya menumpang di `siswa_profiles`).
     *
     * Penempatan menyimpan snapshot jadwal kerja supaya perubahan jadwal unit di
     * kemudian hari tidak mengubah jadwal siswa yang sudah diterima.
     */
    public function up(): void
    {
        Schema::table('lowongans', function (Blueprint $table): void {
            // Nullable: lowongan lama (dan lowongan tanpa unit) tetap valid.
            $table->foreignId('work_unit_id')
                ->nullable()
                ->after('perusahaan_id')
                ->constrained('work_units')
                ->nullOnDelete();
        });

        Schema::create('pkl_placements', function (Blueprint $table): void {
            $table->id();
            // Satu pengajuan hanya boleh menghasilkan satu penempatan.
            $table->foreignId('pengajuan_id')->nullable()->unique()->constrained('pengajuans')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('perusahaan_id')->constrained('perusahaans')->cascadeOnDelete();
            $table->foreignId('lowongan_id')->nullable()->constrained('lowongans')->nullOnDelete();
            // Unit kerja tidak dihapus paksa; penempatan tetap menyimpan riwayatnya.
            $table->foreignId('work_unit_id')->nullable()->constrained('work_units')->nullOnDelete();

            // Pembimbing industri (snapshot nama & kontak saat diterima).
            $table->string('pembimbing_nama')->nullable();
            $table->string('pembimbing_hp')->nullable();

            // Snapshot jadwal kerja saat penempatan dibuat.
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->time('jam_masuk_mulai');
            $table->time('jam_masuk_selesai');
            $table->time('jam_pulang');
            $table->time('istirahat_mulai')->nullable();
            $table->time('istirahat_selesai')->nullable();
            $table->json('hari_kerja')->nullable();

            // Status pelaksanaan terpisah dari status pengajuan.
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['perusahaan_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index(['work_unit_id']);
        });

        $this->backfillExistingPlacements();
    }

    /**
     * Memindahkan data penempatan lama dari `siswa_profiles` ke `pkl_placements`
     * agar siswa yang sudah diterima sebelumnya tetap memiliki mitra aktif.
     * Idempoten: hanya membuat baris untuk siswa yang belum punya penempatan.
     */
    private function backfillExistingPlacements(): void
    {
        $profiles = DB::table('siswa_profiles')
            ->whereNotNull('perusahaan_id')
            ->orderBy('id')
            ->get();

        foreach ($profiles as $profile) {
            $ownership = [
                'user_id' => $profile->user_id,
                'perusahaan_id' => $profile->perusahaan_id,
            ];

            if (DB::table('pkl_placements')->where($ownership)->exists()) {
                continue;
            }

            // Ambil pengajuan diterima bila ada, agar relasinya lengkap.
            $pengajuan = DB::table('pengajuans')
                ->where('user_id', $profile->user_id)
                ->where('status', 'diterima')
                ->orderByDesc('id')
                ->first();

            $lowongan = $profile->lowongan_id !== null
                ? DB::table('lowongans')->where('id', $profile->lowongan_id)->first()
                : null;

            $schedule = $lowongan ?? DB::table('perusahaans')->where('id', $profile->perusahaan_id)->first();

            DB::table('pkl_placements')->insert(array_merge($ownership, [
                'pengajuan_id' => $pengajuan->id ?? null,
                'lowongan_id' => $profile->lowongan_id,
                'work_unit_id' => $lowongan->work_unit_id ?? null,
                'pembimbing_nama' => $profile->pembimbing_industri ?? null,
                'pembimbing_hp' => $profile->pembimbing_industri_hp ?? null,
                'tanggal_mulai' => $lowongan->tanggal_mulai ?? $profile->tanggal_mulai_pkl,
                'tanggal_selesai' => $lowongan->tanggal_selesai ?? null,
                'jam_masuk_mulai' => $profile->jam_masuk_mulai ?? $schedule->jam_masuk_mulai ?? '05:00:00',
                'jam_masuk_selesai' => $profile->jam_masuk_selesai ?? $schedule->jam_masuk_selesai ?? '07:00:00',
                'jam_pulang' => $profile->jam_pulang ?? $schedule->jam_pulang ?? '15:00:00',
                'istirahat_mulai' => $schedule->istirahat_mulai ?? null,
                'istirahat_selesai' => $schedule->istirahat_selesai ?? null,
                'hari_kerja' => isset($schedule->hari_kerja) ? json_encode($schedule->hari_kerja) : null,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    /**
     * Menghapus tabel penempatan, relasi unit pada lowongan, dan tabel unit kerja.
     */
    public function down(): void
    {
        Schema::dropIfExists('pkl_placements');

        Schema::table('lowongans', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('work_unit_id');
        });
    }
};