<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LowonganStatus;
use App\Enums\PengajuanStatus;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Models\SiswaProfile;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Class LowonganService
 *
 * Mengelola seluruh siklus bisnis lowongan PKL perusahaan, jadwal kerja per lowongan,
 * pengajuan lamaran siswa, serta penempatan otomatis saat lamaran diterima.
 */
class LowonganService
{
    /**
     * Mengambil daftar lowongan milik perusahaan tertentu dengan filter opsional.
     *
     * @param  array{search?: string|null, divisi?: string|null, active_only?: bool}  $filters
     * @return Collection<int, Lowongan>
     */
    public function listCompanyVacancies(Perusahaan $company, array $filters = []): Collection
    {
        return $this->applyVacancyFilters(
            Lowongan::query()
                ->with('perusahaan')
                ->where('perusahaan_id', $company->id),
            $filters
        )->get();
    }

    /**
     * Mengambil daftar lowongan aktif dari seluruh perusahaan untuk siswa.
     *
     * @param  array{search?: string|null, divisi?: string|null, lokasi?: string|null, mode_kerja?: string|null}  $filters
     * @return Collection<int, Lowongan>
     */
    public function listActiveVacancies(array $filters = []): Collection
    {
        return $this->applyVacancyFilters(
            Lowongan::query()
                ->with('perusahaan')
                ->where('is_active', true),
            $filters
        )->get();
    }

    /**
     * Mengambil daftar lowongan aktif untuk siswa secara terpaginasi.
     *
     * @param  array{search?: string|null, divisi?: string|null, lokasi?: string|null, mode_kerja?: string|null}  $filters
     * @return LengthAwarePaginator<int, Lowongan>
     */
    public function paginateActiveVacancies(array $filters = [], int $perPage = 6): LengthAwarePaginator
    {
        return $this->applyVacancyFilters(
            Lowongan::query()
                ->with('perusahaan')
                ->where('is_active', true),
            $filters
        )->paginate($perPage)->withQueryString();
    }

    /**
     * Membuat lowongan PKL baru untuk perusahaan.
     * Jika jadwal jam kerja tidak diisi, otomatis mewarisi jam kerja default perusahaan.
     *
     * @param  array<string, mixed>  $data
     */
    public function createVacancy(Perusahaan $company, array $data): Lowongan
    {
        $statusState = $this->resolveVacancyStatus($data, LowonganStatus::Dibuka);

        /** @var Lowongan */
        return Lowongan::query()->create([
            'perusahaan_id' => $company->id,
            'posisi' => trim((string) $data['posisi']),
            'divisi' => trim((string) $data['divisi']),
            'mode_kerja' => $data['mode_kerja'] ?? 'WFO',
            'lokasi' => $data['lokasi'] ?? $company->alamat,
            'deskripsi' => $data['deskripsi'] ?? null,
            'tugas' => $data['tugas'] ?? [],
            'kualifikasi' => $data['kualifikasi'] ?? [],
            'kompetensi' => $data['kompetensi'] ?? [],
            'pertanyaan' => $data['pertanyaan'] ?? [],
            'kuota' => (int) $data['kuota'],
            'dokumen' => $data['dokumen'] ?? [],
            'fasilitas' => $data['fasilitas'] ?? [],
            'jam_masuk_mulai' => $data['jam_masuk_mulai'] ?? $company->jam_masuk_mulai,
            'jam_masuk_selesai' => $data['jam_masuk_selesai'] ?? $company->jam_masuk_selesai,
            'jam_pulang' => $data['jam_pulang'] ?? $company->jam_pulang,
            'tanggal_mulai' => $data['tanggal_mulai'] ?? null,
            'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
            'is_active' => $statusState['is_active'],
            'status' => $statusState['status'],
        ]);
    }

    /**
     * Memperbarui data lowongan dan menyinkronkan perubahan divisi / jam kerja
     * ke profil siswa yang sudah ditempatkan pada lowongan ini.
     *
     * Ketika lowongan sudah memiliki pelamar atau siswa ditempatkan, field inti
     * yang dibekukan (lihat `Lowongan::LOCKED_FIELDS`) tidak boleh ikut dikirim.
     * Form terkunci hanya mengirim deskripsi dan kuota, sehingga isi lowongan
     * tetap utuh sementara dua field tersebut masih dapat disesuaikan.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updateVacancy(Lowongan $lowongan, array $data): Lowongan
    {
        $this->ensureLockedFieldsUnchanged($lowongan, $data);

        return DB::transaction(function () use ($lowongan, $data): Lowongan {
            if (array_key_exists('status', $data) || array_key_exists('is_active', $data)) {
                $statusState = $this->resolveVacancyStatus($data, $lowongan->status);
                $data['status'] = $statusState['status'];
                $data['is_active'] = $statusState['is_active'];
            }

            $lowongan->fill($data);
            $lowongan->save();

            SiswaProfile::query()
                ->where('lowongan_id', $lowongan->id)
                ->update([
                    'divisi' => $lowongan->divisi,
                    'jam_masuk_mulai' => $lowongan->jam_masuk_mulai,
                    'jam_masuk_selesai' => $lowongan->jam_masuk_selesai,
                    'jam_pulang' => $lowongan->jam_pulang,
                ]);

            return $lowongan->fresh('perusahaan') ?? $lowongan;
        });
    }

    /**
     * Menolak pembaruan yang menyertakan field terkunci pada lowongan yang sudah
     * memiliki pelamar atau siswa ditempatkan.
     *
     * Form terkunci tidak mengirim field tersebut sama sekali, sehingga payload
     * yang masih memuatnya berarti perubahan tidak sah dan harus ditolak.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function ensureLockedFieldsUnchanged(Lowongan $lowongan, array $data): void
    {
        if (! $lowongan->isLocked()) {
            return;
        }

        $changed = array_intersect(Lowongan::LOCKED_FIELDS, array_keys($data));

        if ($changed === []) {
            return;
        }

        $labels = array_map(
            static fn (string $field): string => Lowongan::LOCKED_FIELD_LABELS[$field] ?? $field,
            $changed
        );

        throw ValidationException::withMessages([
            'posisi' => 'Lowongan ini sudah memiliki pelamar, sehingga '
                . implode(', ', $labels)
                . ' tidak dapat diubah lagi. Anda masih dapat memperbarui deskripsi dan kuota.',
        ]);
    }
    /**
     * Memperbarui jadwal jam kerja default perusahaan.
     *
     * @param  array{jam_masuk_mulai: string, jam_masuk_selesai: string, jam_pulang: string}  $data
     */
    public function updateCompanyWorkHours(Perusahaan $company, array $data): Perusahaan
    {
        $company->update([
            'jam_masuk_mulai' => $data['jam_masuk_mulai'],
            'jam_masuk_selesai' => $data['jam_masuk_selesai'],
            'jam_pulang' => $data['jam_pulang'],
        ]);

        return $company->fresh() ?? $company;
    }

    /**
     * Mencatat pengajuan PKL siswa ke lowongan tertentu dengan validasi kuota dan duplikasi.
     *
     * @param  array<int, mixed>|null  $jawaban
     *
     * @throws ValidationException
     */
    public function applyToVacancy(
        User $student,
        Lowongan $lowongan,
        ?string $catatanSiswa = null,
        ?array $jawaban = null
    ): Pengajuan {
        return DB::transaction(function () use ($student, $lowongan, $catatanSiswa, $jawaban): Pengajuan {
            /** @var Lowongan $lockedLowongan */
            $lockedLowongan = Lowongan::query()
                ->whereKey($lowongan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedLowongan->is_active) {
                throw ValidationException::withMessages([
                    'lowongan' => 'Lowongan ini sudah tidak aktif atau ditutup.',
                ]);
            }

            if ($lockedLowongan->remainingQuota() <= 0) {
                throw ValidationException::withMessages([
                    'lowongan' => 'Kuota lowongan ini sudah penuh.',
                ]);
            }

            $alreadyAccepted = Pengajuan::query()
                ->where('user_id', $student->id)
                ->where('status', PengajuanStatus::Diterima->value)
                ->exists();

            if ($alreadyAccepted) {
                throw ValidationException::withMessages([
                    'lowongan' => 'Anda sudah diterima di sebuah mitra PKL.',
                ]);
            }

            $duplicatePending = Pengajuan::query()
                ->where('user_id', $student->id)
                ->where('lowongan_id', $lockedLowongan->id)
                ->where('status', PengajuanStatus::Pending->value)
                ->exists();

            if ($duplicatePending) {
                throw ValidationException::withMessages([
                    'lowongan' => 'Anda sudah mengajukan lamaran pada lowongan ini.',
                ]);
            }

            // Seluruh pertanyaan lowongan wajib dijawab sebelum lamaran diterima sistem.
            $answers = $jawaban ?? [];
            $missing = [];

            foreach ($lockedLowongan->pertanyaan ?? [] as $index => $question) {
                if (trim((string) ($answers[$index] ?? '')) === '') {
                    $missing[$index + 1] = true;
                }
            }

            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'jawaban' => 'Seluruh pertanyaan lowongan wajib dijawab: nomor ' . implode(', ', array_keys($missing)) . '.',
                ]);
            }

            /** @var Pengajuan */
            return Pengajuan::query()->create([
                'user_id' => $student->id,
                'lowongan_id' => $lockedLowongan->id,
                'perusahaan_id' => $lockedLowongan->perusahaan_id,
                'status' => PengajuanStatus::Pending,
                'catatan_siswa' => $catatanSiswa !== null ? trim($catatanSiswa) : null,
                'jawaban' => array_values($answers),
            ]);
        });
    }

    /**
     * Mengambil daftar pengajuan lamaran yang masuk ke perusahaan.
     *
     * @return Collection<int, Pengajuan>
     */
    public function listCompanyApplications(Perusahaan $company, ?string $status = null): Collection
    {
        return Pengajuan::query()
            ->with(['user.siswaProfile', 'lowongan', 'perusahaan'])
            ->where('perusahaan_id', $company->id)
            ->when(
                $status !== null && $status !== '' && $status !== 'semua',
                fn (Builder $query) => $query->where('status', $status)
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Memproses keputusan perusahaan (terima/tolak) atas lamaran siswa.
     * Jika diterima, sistem otomatis menghubungkan siswa ke perusahaan & lowongan tersebut
     * serta menyetel jadwal jam masuk/pulang di profil siswa.
     *
     * @throws ValidationException
     */
    public function processApplication(
        Pengajuan $pengajuan,
        PengajuanStatus $status,
        ?string $catatanPerusahaan = null
    ): Pengajuan {
        if (! in_array($status, [PengajuanStatus::Diterima, PengajuanStatus::Ditolak], true)) {
            throw ValidationException::withMessages([
                'status' => 'Keputusan hanya boleh berupa Diterima atau Ditolak.',
            ]);
        }

        return DB::transaction(function () use ($pengajuan, $status, $catatanPerusahaan): Pengajuan {
            /** @var Pengajuan $lockedPengajuan */
            $lockedPengajuan = Pengajuan::query()
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPengajuan->status !== PengajuanStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah diproses sebelumnya.',
                ]);
            }

            /** @var Lowongan $lockedLowongan */
            $lockedLowongan = Lowongan::query()
                ->whereKey($lockedPengajuan->lowongan_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($status === PengajuanStatus::Diterima) {
                if ($lockedLowongan->remainingQuota() <= 0) {
                    throw ValidationException::withMessages([
                        'status' => 'Kuota lowongan ini sudah penuh.',
                    ]);
                }

                SiswaProfile::query()->updateOrCreate(
                    ['user_id' => $lockedPengajuan->user_id],
                    [
                        'perusahaan_id' => $lockedLowongan->perusahaan_id,
                        'lowongan_id' => $lockedLowongan->id,
                        'divisi' => $lockedLowongan->divisi,
                        'jam_masuk_mulai' => $lockedLowongan->jam_masuk_mulai,
                        'jam_masuk_selesai' => $lockedLowongan->jam_masuk_selesai,
                        'jam_pulang' => $lockedLowongan->jam_pulang,
                        'tanggal_mulai_pkl' => now()->toDateString(),
                    ]
                );

                // Batalkan pengajuan lain milik siswa yang masih pending agar tidak ganda.
                Pengajuan::query()
                    ->where('user_id', $lockedPengajuan->user_id)
                    ->whereKeyNot($lockedPengajuan->id)
                    ->where('status', PengajuanStatus::Pending->value)
                    ->update([
                        'status' => PengajuanStatus::Ditolak->value,
                        'catatan_perusahaan' => 'Ditutup otomatis karena siswa telah diterima di lowongan lain.',
                        'diproses_pada' => now(),
                    ]);
            }

            $lockedPengajuan->update([
                'status' => $status,
                'catatan_perusahaan' => $catatanPerusahaan !== null ? trim($catatanPerusahaan) : null,
                'diproses_pada' => now(),
            ]);

            return $lockedPengajuan->fresh(['user.siswaProfile', 'lowongan', 'perusahaan']) ?? $lockedPengajuan;
        });
    }

    /**
     * Memformat data satu lowongan PKL ke struktur JSON yang konsisten.
     *
     * @return array<string, mixed>
     */
    public function formatVacancy(Lowongan $lowongan): array
    {
        $lowongan->loadMissing('perusahaan');
        $schedule = $lowongan->formattedSchedule();

        return [
            'id' => $lowongan->id,
            'perusahaan_id' => $lowongan->perusahaan_id,
            'perusahaan_nama' => $lowongan->perusahaan?->nama ?? '-',
            'perusahaan_logo' => $lowongan->perusahaan?->logoUrl(),
            'perusahaan_inisial' => $lowongan->perusahaan?->inisial() ?? 'P',
            'perusahaan_industri' => $lowongan->perusahaan?->industri ?? $lowongan->divisi,
            'perusahaan_alamat' => $lowongan->lokasi ?? $lowongan->perusahaan?->alamat ?? '-',
            'perusahaan_deskripsi' => $lowongan->perusahaan?->deskripsi,
            'posisi' => $lowongan->posisi,
            'divisi' => $lowongan->divisi,
            'mode_kerja' => $lowongan->mode_kerja,
            'lokasi' => $lowongan->lokasi ?? $lowongan->perusahaan?->alamat ?? '-',
            'deskripsi' => $lowongan->deskripsi,
            'tugas' => $lowongan->tugas ?? [],
            'kualifikasi' => $lowongan->kualifikasi ?? [],
            'kompetensi' => $lowongan->kompetensi ?? [],
            'pertanyaan' => $lowongan->pertanyaan ?? [],
            'kuota' => $lowongan->kuota,
            'dokumen' => $lowongan->dokumen ?? [],
            'fasilitas' => $lowongan->fasilitas ?? [],
            'sisa_kuota' => $lowongan->remainingQuota(),
            'jam_masuk_mulai' => $schedule['jam_masuk_mulai'],
            'jam_masuk_selesai' => $schedule['jam_masuk_selesai'],
            'jam_pulang' => $schedule['jam_pulang'],
            'tanggal_mulai' => $lowongan->tanggal_mulai?->toDateString(),
            'tanggal_selesai' => $lowongan->tanggal_selesai?->toDateString(),
            'is_active' => $lowongan->is_active,
            'status' => $lowongan->status?->value ?? ($lowongan->is_active ? LowonganStatus::Dibuka->value : LowonganStatus::Ditutup->value),
        ];
    }

    /**
     * Menyinkronkan nilai enum `status` dan flag `is_active` secara konsisten.
     *
     * @param  array<string, mixed>  $data
     * @return array{status: LowonganStatus, is_active: bool}
     */
    private function resolveVacancyStatus(array $data, ?LowonganStatus $fallback = null): array
    {
        if (! empty($data['status'])) {
            $status = $data['status'] instanceof LowonganStatus
                ? $data['status']
                : LowonganStatus::from((string) $data['status']);

            return [
                'status' => $status,
                'is_active' => $status->isActive(),
            ];
        }

        if (array_key_exists('is_active', $data)) {
            $isActive = (bool) $data['is_active'];

            return [
                'status' => $isActive ? LowonganStatus::Dibuka : LowonganStatus::Ditutup,
                'is_active' => $isActive,
            ];
        }

        $resolved = $fallback ?? LowonganStatus::Dibuka;

        return [
            'status' => $resolved,
            'is_active' => $resolved->isActive(),
        ];
    }

    /**
     * Memformat data satu pengajuan PKL ke struktur JSON yang konsisten.
     *
     * @return array<string, mixed>
     */
    public function formatApplication(Pengajuan $pengajuan): array
    {
        $pengajuan->loadMissing(['user.siswaProfile', 'lowongan', 'perusahaan']);
        $schedule = $pengajuan->lowongan?->formattedSchedule();

        return [
            'id' => $pengajuan->id,
            'user_id' => $pengajuan->user_id,
            'nama_siswa' => $pengajuan->user?->name ?? '-',
            'sekolah' => $pengajuan->user?->siswaProfile?->sekolah ?? '-',
            'lowongan_id' => $pengajuan->lowongan_id,
            'posisi' => $pengajuan->lowongan?->posisi ?? '-',
            'divisi' => $pengajuan->lowongan?->divisi ?? '-',
            'perusahaan_id' => $pengajuan->perusahaan_id,
            'perusahaan_nama' => $pengajuan->perusahaan?->nama ?? '-',
            'status' => $pengajuan->status->value,
            'status_label' => $pengajuan->status->label(),
            'jam_masuk_mulai' => $schedule['jam_masuk_mulai'] ?? null,
            'jam_masuk_selesai' => $schedule['jam_masuk_selesai'] ?? null,
            'jam_pulang' => $schedule['jam_pulang'] ?? null,
            'catatan_siswa' => $pengajuan->catatan_siswa,
            'jawaban' => $pengajuan->jawaban ?? [],
            'catatan_perusahaan' => $pengajuan->catatan_perusahaan,
            'diproses_pada' => $pengajuan->diproses_pada?->toIso8601String(),
        ];
    }

    /**
     * Menerapkan filter pencarian umum pada query lowongan agar tidak terduplikasi
     * antara daftar lowongan perusahaan dan daftar lowongan siswa.
     *
     * @param  Builder<Lowongan>  $query
     * @param  array{search?: string|null, divisi?: string|null, lokasi?: string|null, mode_kerja?: string|null, active_only?: bool}  $filters
     * @return Builder<Lowongan>
     */
    private function applyVacancyFilters(Builder $query, array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $divisi = trim((string) ($filters['divisi'] ?? ''));
        $lokasi = trim((string) ($filters['lokasi'] ?? ''));
        $modeKerja = trim((string) ($filters['mode_kerja'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $sub) use ($search): void {
                $sub->where('posisi', 'like', "%{$search}%")
                    ->orWhere('divisi', 'like', "%{$search}%")
                    ->orWhereHas('perusahaan', function (Builder $companyQuery) use ($search): void {
                        $companyQuery->where('nama', 'like', "%{$search}%");
                    });
            });
        }

        if ($divisi !== '' && $divisi !== 'semua') {
            $query->where('divisi', $divisi);
        }

        if ($lokasi !== '') {
            $query->where('lokasi', 'like', "%{$lokasi}%");
        }

        if ($modeKerja !== '' && $modeKerja !== 'semua') {
            $query->where('mode_kerja', $modeKerja);
        }

        if (! empty($filters['active_only'])) {
            $query->where('is_active', true);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
