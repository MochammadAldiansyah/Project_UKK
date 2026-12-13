<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Perusahaan;
use App\Models\PklPlacement;
use App\Models\WorkUnit;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Class WorkUnitService
 *
 * Business logic untuk halaman Unit & Jam Kerja perusahaan: konfigurasi jam kerja
 * standar perusahaan serta CRUD unit kerja beserta jadwal dan pembimbingnya.
 *
 * Unit kerja selalu terikat pada satu perusahaan; seluruh operasi menerima
 * instance `Perusahaan` yang sudah diotorisasi oleh controller sehingga tidak
 * ada akses lintas perusahaan.
 */
class WorkUnitService
{
    /**
     * Memperbarui jam kerja standar perusahaan (jam masuk, pulang, istirahat,
     * dan hari kerja). Nilai ini menjadi bawaan saat membuat unit kerja baru.
     *
     * @param  array{jam_masuk_mulai: string, jam_masuk_selesai: string, jam_pulang: string, istirahat_mulai?: string|null, istirahat_selesai?: string|null, hari_kerja?: array<int, string>}  $data
     */
    public function updateCompanyWorkHours(Perusahaan $company, array $data): Perusahaan
    {
        $this->ensureScheduleOrder($data);

        $company->update([
            'jam_masuk_mulai' => $data['jam_masuk_mulai'],
            'jam_masuk_selesai' => $data['jam_masuk_selesai'],
            'jam_pulang' => $data['jam_pulang'],
            // Array_key_exists memungkinkan istirahat dikosongkan kembali.
            'istirahat_mulai' => $this->nullIfBlank($data['istirahat_mulai'] ?? null),
            'istirahat_selesai' => $this->nullIfBlank($data['istirahat_selesai'] ?? null),
            'hari_kerja' => $this->normalizeHariKerja($data['hari_kerja'] ?? null),
        ]);

        return $company->fresh() ?? $company;
    }

    /**
     * Daftar unit kerja milik perusahaan, terbaru lebih dulu. Filter `aktif`
     * dipakai dropdown lowongan agar unit nonaktif tidak bisa dipilih.
     *
     * @return Collection<int, WorkUnit>
     */
    public function listUnits(Perusahaan $company, bool $activeOnly = false): Collection
    {
        return WorkUnit::query()
            ->where('perusahaan_id', $company->id)
            ->when($activeOnly, fn ($query) => $query->where('is_active', true))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * memastikan urutan jadwal masuk → pulang dan istirahat konsisten.
     *
     * Aturan urutan diletakkan di sini (bukan di FormRequest) karena field jadwal
     * boleh kosong dan diwarisi perusahaan; validasi hanya berlaku untuk nilai
     * yang benar-benar diisi.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function ensureScheduleOrder(array $data): void
    {
        $masuk = $data['jam_masuk_mulai'] ?? null;
        $batas = $data['jam_masuk_selesai'] ?? null;
        $pulang = $data['jam_pulang'] ?? null;

        if ($masuk !== null && $batas !== null && $batas <= $masuk) {
            throw ValidationException::withMessages([
                'jam_masuk_selesai' => 'Batas jam masuk harus lebih akhir dari jam mulai.',
            ]);
        }

        if ($batas !== null && $pulang !== null && $pulang <= $batas) {
            throw ValidationException::withMessages([
                'jam_pulang' => 'Jam pulang harus lebih akhir dari batas jam masuk.',
            ]);
        }

        $istirahatMulai = $data['istirahat_mulai'] ?? null;
        $istirahatSelesai = $data['istirahat_selesai'] ?? null;

        if ($istirahatMulai !== null && $istirahatSelesai !== null && $istirahatSelesai <= $istirahatMulai) {
            throw ValidationException::withMessages([
                'istirahat_selesai' => 'Jam selesai istirahat harus lebih akhir dari jam mulai istirahat.',
            ]);
        }
    }

    /**
     * Membuat unit kerja baru. Jadwal yang tidak diisi diwarisi dari jam kerja
     * standar perusahaan agar unit langsung memiliki konfigurasi lengkap.
     *
     * @param  array<string, mixed>  $data
     */
    public function createUnit(Perusahaan $company, array $data): WorkUnit
    {
        $this->ensureScheduleOrder($data);

        /** @var WorkUnit */
        return WorkUnit::query()->create([
            'perusahaan_id' => $company->id,
            'nama' => trim((string) $data['nama']),
            'deskripsi' => $this->nullIfBlank($data['deskripsi'] ?? null),
            'pembimbing_nama' => $this->nullIfBlank($data['pembimbing_nama'] ?? null),
            'pembimbing_hp' => $this->nullIfBlank($data['pembimbing_hp'] ?? null),
            'jam_masuk_mulai' => $data['jam_masuk_mulai'] ?? $company->jam_masuk_mulai,
            'jam_masuk_selesai' => $data['jam_masuk_selesai'] ?? $company->jam_masuk_selesai,
            'jam_pulang' => $data['jam_pulang'] ?? $company->jam_pulang,
            // Nilai istirahat kosong sengaja dinormalkan ke null, bukan diwarisi,
            // agar kolom opsional tidak berisi string kosong.
            'istirahat_mulai' => $this->nullIfBlank($data['istirahat_mulai'] ?? $company->istirahat_mulai),
            'istirahat_selesai' => $this->nullIfBlank($data['istirahat_selesai'] ?? $company->istirahat_selesai),
            'hari_kerja' => $this->normalizeHariKerja($data['hari_kerja'] ?? $company->hari_kerja),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    /**
     * Memperbarui unit kerja. Perubahan jadwal TIDAK mengubah snapshot jadwal
     * pada penempatan siswa yang sudah berjalan.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateUnit(WorkUnit $unit, array $data): WorkUnit
    {
        $this->ensureScheduleOrder($data);

        $unit->fill([
            'nama' => isset($data['nama']) ? trim((string) $data['nama']) : $unit->nama,
            'deskripsi' => $this->nullIfBlank($data['deskripsi'] ?? $unit->deskripsi),
            'pembimbing_nama' => $this->nullIfBlank($data['pembimbing_nama'] ?? $unit->pembimbing_nama),
            'pembimbing_hp' => $this->nullIfBlank($data['pembimbing_hp'] ?? $unit->pembimbing_hp),
            'jam_masuk_mulai' => $data['jam_masuk_mulai'] ?? $unit->jam_masuk_mulai,
            'jam_masuk_selesai' => $data['jam_masuk_selesai'] ?? $unit->jam_masuk_selesai,
            'jam_pulang' => $data['jam_pulang'] ?? $unit->jam_pulang,
            // Istirahat memakai array_key_exists agar HRD dapat mengosongkannya
            // kembali; `??` akan diam-diam mempertahankan nilai lama.
            'istirahat_mulai' => array_key_exists('istirahat_mulai', $data)
                ? $this->nullIfBlank($data['istirahat_mulai'])
                : $unit->istirahat_mulai,
            'istirahat_selesai' => array_key_exists('istirahat_selesai', $data)
                ? $this->nullIfBlank($data['istirahat_selesai'])
                : $unit->istirahat_selesai,
            'hari_kerja' => array_key_exists('hari_kerja', $data)
                ? $this->normalizeHariKerja($data['hari_kerja'])
                : $unit->hari_kerja,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $unit->is_active,
        ]);

        $unit->save();

        return $unit->fresh() ?? $unit;
    }

    /**
     * Menonaktifkan unit kerja, bukan menghapusnya, agar riwayat penempatan,
     * absensi, dan jurnal yang memakainya tetap utuh.
     *
     * @throws ValidationException
     */
    public function deactivateUnit(WorkUnit $unit): WorkUnit
    {
        if ($unit->placements()->where('status', PklPlacement::STATUS_ACTIVE)->exists()) {
            throw ValidationException::withMessages([
                'unit' => 'Unit ini masih memiliki siswa aktif. Unit tidak dapat dinonaktifkan sampai seluruh siswanya menyelesaikan PKL.',
            ]);
        }

        $unit->update(['is_active' => false]);

        return $unit->fresh() ?? $unit;
    }

    /**
     * Menormalkan pilihan hari kerja: hanya nama hari yang dikenal, unik, dan
     * selalu berurutan Senin sampai Minggu.
     *
     * @param  array<int, string>|null  $hari
     * @return list<string>
     */
    private function normalizeHariKerja(?array $hari): array
    {
        $dipilih = collect($hari ?? [])
            ->map(fn (mixed $item): string => trim((string) $item))
            ->intersect(Perusahaan::HARI_KERJA_PILIHAN)
            ->unique()
            ->all();

        // Pertahankan urutan baku hari agar tampilan konsisten.
        return array_values(array_filter(
            Perusahaan::HARI_KERJA_PILIHAN,
            static fn (string $nama): bool => in_array($nama, $dipilih, true)
        ));
    }

    /**
     * Mengubah string kosong menjadi null agar kolom opsional tetap bersih.
     */
    private function nullIfBlank(mixed $value): ?string
    {
        $string = trim((string) ($value ?? ''));

        return $string !== '' ? $string : null;
    }
}