<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PlacementStatus;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\PklPlacement;
use App\Models\SiswaProfile;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Class PlacementService
 *
 * Menangani pembuatan penempatan PKL dari pengajuan yang diterima. Seluruh proses
 * berjalan dalam satu transaksi database dengan row lock agar kuota tidak
 * terlampaui dan satu pengajuan tidak pernah menghasilkan dua penempatan.
 *
 * Jadwal kerja disalin (snapshot) dari unit kerja saat penempatan dibuat, jadi
 * perubahan jadwal unit di kemudian hari tidak mengubah jadwal siswa yang sudah
 * diterima.
 */
class PlacementService
{
    /**
     * Membuat penempatan untuk sebuah pengajuan yang sudah berstatus diterima.
     *
     * Dipanggil dari dalam transaksi penerimaan (`LowonganService::processApplication`)
     * sehingga kegagalan di sini membatalkan perubahan status pengajuan sekaligus.
     *
     * @param  CarbonInterface|null  $acceptedAt  Waktu penerimaan, dipakai sebagai tanggal mulai PKL bila lowongan belum menentukannya.
     *
     * @throws ValidationException
     */
    public function createForApplication(Pengajuan $pengajuan, ?CarbonInterface $acceptedAt = null): PklPlacement
    {
        return DB::transaction(function () use ($pengajuan, $acceptedAt): PklPlacement {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::query()->whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

            // Satu pengajuan hanya boleh menghasilkan satu penempatan.
            $existing = PklPlacement::query()->where('pengajuan_id', $locked->id)->first();

            if ($existing !== null) {
                return $existing;
            }

            /** @var Lowongan $lowongan */
            $lowongan = Lowongan::query()
                ->with('workUnit', 'perusahaan')
                ->whereKey($locked->lowongan_id)
                ->lockForUpdate()
                ->firstOrFail();

            $schedule = $this->resolveSchedule($lowongan);

            /** @var PklPlacement */
            return PklPlacement::query()->create([
                'pengajuan_id' => $locked->id,
                'user_id' => $locked->user_id,
                'perusahaan_id' => $locked->perusahaan_id,
                'lowongan_id' => $locked->lowongan_id,
                'work_unit_id' => $lowongan->work_unit_id,
                'pembimbing_nama' => $schedule['pembimbing_nama'],
                'pembimbing_hp' => $schedule['pembimbing_hp'],
                'tanggal_mulai' => $lowongan->tanggal_mulai?->toDateString()
                    ?? ($acceptedAt !== null ? $this->toDateString($acceptedAt) : now()->toDateString()),
                'tanggal_selesai' => $lowongan->tanggal_selesai?->toDateString(),
                'jam_masuk_mulai' => $schedule['jam_masuk_mulai'],
                'jam_masuk_selesai' => $schedule['jam_masuk_selesai'],
                'jam_pulang' => $schedule['jam_pulang'],
                'istirahat_mulai' => $schedule['istirahat_mulai'],
                'istirahat_selesai' => $schedule['istirahat_selesai'],
                'hari_kerja' => $schedule['hari_kerja'],
                'status' => PklPlacement::STATUS_ACTIVE,
            ]);
        });
    }

    /**
     * Menyusun jadwal penempatan: memakai jadwal unit kerja bila lowongan terhubung
     * ke unit, atau jadwal lowongan/ perusahaan sebagai cadangan.
     *
     * Snapshot diambil pada saat penerimaan sehingga nilai di sini adalah nilai
     * final yang akan berlaku sepanjang PKL siswa.
     *
     * @return array{
     *     jam_masuk_mulai: string,
     *     jam_masuk_selesai: string,
     *     jam_pulang: string,
     *     istirahat_mulai: string|null,
     *     istirahat_selesai: string|null,
     *     hari_kerja: list<string>,
     *     pembimbing_nama: string|null,
     *     pembimbing_hp: string|null
     * }
     */
    private function resolveSchedule(Lowongan $lowongan): array
    {
        $unit = $lowongan->workUnit;
        $company = $lowongan->perusahaan;

        return [
            'jam_masuk_mulai' => $unit?->jam_masuk_mulai ?? $lowongan->jam_masuk_mulai,
            'jam_masuk_selesai' => $unit?->jam_masuk_selesai ?? $lowongan->jam_masuk_selesai,
            'jam_pulang' => $unit?->jam_pulang ?? $lowongan->jam_pulang,
            'istirahat_mulai' => $unit?->istirahat_mulai ?? $company?->istirahat_mulai,
            'istirahat_selesai' => $unit?->istirahat_selesai ?? $company?->istirahat_selesai,
            'hari_kerja' => $unit?->hariKerja() ?? ($company?->hariKerja() ?? Perusahaan::HARI_KERJA_DEFAULT),
            'pembimbing_nama' => $unit?->pembimbing_nama,
            'pembimbing_hp' => $unit?->pembimbing_hp,
        ];
    }

    /**
     * Sinkronisasi profil siswa dengan penempatan aktifnya agar halaman lama
     * (dashboard, mitra, absensi) yang membaca `siswa_profiles` tetap konsisten.
     */
    public function syncStudentProfile(User $student, PklPlacement $placement): void
    {
        SiswaProfile::query()->updateOrCreate(
            ['user_id' => $student->id],
            [
                'perusahaan_id' => $placement->perusahaan_id,
                'lowongan_id' => $placement->lowongan_id,
                'divisi' => $placement->workUnit?->nama ?? $placement->lowongan?->divisi ?? 'Rekayasa Perangkat Lunak',
                'jam_masuk_mulai' => $placement->jam_masuk_mulai,
                'jam_masuk_selesai' => $placement->jam_masuk_selesai,
                'jam_pulang' => $placement->jam_pulang,
                'tanggal_mulai_pkl' => $placement->tanggal_mulai,
            ]
        );
    }

    /**
     * Menentukan status pelaksanaan PKL dari periode penempatan.
     */
    public function statusFor(PklPlacement $placement, ?CarbonInterface $now = null): PlacementStatus
    {
        if ($placement->status === PklPlacement::STATUS_COMPLETED) {
            return PlacementStatus::Completed;
        }

        $today = ($now !== null ? $now : now())->copy()->startOfDay();

        if ($placement->tanggal_mulai !== null && $today->lt($placement->tanggal_mulai->copy()->startOfDay())) {
            return PlacementStatus::Scheduled;
        }

        if ($placement->tanggal_selesai !== null && $today->gt($placement->tanggal_selesai->copy()->startOfDay())) {
            return PlacementStatus::Completed;
        }

        return PlacementStatus::Active;
    }

    /**
     * Mengubah CarbonInterface menjadi string tanggal Y-m-d.
     */
    private function toDateString(CarbonInterface $value): string
    {
        return $value->copy()->toDateString();
    }
}