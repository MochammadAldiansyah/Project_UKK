<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LowonganStatus;
use App\Enums\PengajuanStatus;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Models\User;
use App\Models\WorkUnit;
use App\Support\StudentProfileCompleteness;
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
    public function __construct(
        private readonly PlacementService $placementService
    ) {}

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

        // Bila unit kerja dipilih, lowongan mengikuti jadwal unit tersebut.
        // Snapshot jadwal siswa nanti diambil dari unit saat pengajuan diterima.
        $unit = $this->resolveOwnedUnit($company, $data['work_unit_id'] ?? null);

        /** @var Lowongan */
        return Lowongan::query()->create([
            'perusahaan_id' => $company->id,
            'work_unit_id' => $unit?->id,
            'posisi' => trim((string) $data['posisi']),
            'divisi' => $unit?->nama ?? (trim((string) ($data['divisi'] ?? '')) ?: 'Umum'),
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
            'jam_masuk_mulai' => $data['jam_masuk_mulai'] ?? $unit?->jam_masuk_mulai ?? $company->jam_masuk_mulai,
            'jam_masuk_selesai' => $data['jam_masuk_selesai'] ?? $unit?->jam_masuk_selesai ?? $company->jam_masuk_selesai,
            'jam_pulang' => $data['jam_pulang'] ?? $unit?->jam_pulang ?? $company->jam_pulang,
            'tanggal_mulai' => $data['tanggal_mulai'] ?? null,
            'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
            'is_active' => $statusState['is_active'],
            'status' => $statusState['status'],
        ]);
    }

    /**
     * Memastikan unit kerja yang dipilih benar milik perusahaan dan masih aktif.
     * Mengembalikan null bila lowongan memang tidak memakai unit.
     *
     * @throws ValidationException
     */
    private function resolveOwnedUnit(Perusahaan $company, mixed $workUnitId): ?WorkUnit
    {
        if ($workUnitId === null || $workUnitId === '') {
            return null;
        }

        $unit = WorkUnit::query()
            ->where('perusahaan_id', $company->id)
            ->whereKey((int) $workUnitId)
            ->first();

        if ($unit === null) {
            throw ValidationException::withMessages([
                'work_unit_id' => 'Unit kerja yang dipilih tidak ditemukan pada perusahaan Anda.',
            ]);
        }

        if (! $unit->is_active) {
            throw ValidationException::withMessages([
                'work_unit_id' => 'Unit kerja yang dipilih sudah tidak aktif.',
            ]);
        }

        return $unit;
    }

    /**
     * Memperbarui data lowongan.
     *
     * Ketika lowongan sudah memiliki pelamar atau siswa ditempatkan, field inti
     * yang dibekukan (lihat `Lowongan::LOCKED_FIELDS`) tidak boleh ikut dikirim.
     * Form terkunci hanya mengirim deskripsi dan kuota, sehingga isi lowongan
     * tetap utuh sementara dua field tersebut masih dapat disesuaikan.
     *
     * Perubahan jadwal TIDAK disalin ke profil siswa yang sudah ditempatkan:
     * jadwal mereka tersimpan sebagai snapshot pada `pkl_placements` saat diterima.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updateVacancy(Lowongan $lowongan, array $data): Lowongan
    {
        $this->ensureLockedFieldsUnchanged($lowongan, $data);

        return DB::transaction(function () use ($lowongan, $data): Lowongan {
            // Unit kerja hanya boleh diganti selama lowongan belum terkunci.
            if (array_key_exists('work_unit_id', $data) && ! $lowongan->isLocked()) {
                $unit = $this->resolveOwnedUnit($lowongan->perusahaan, $data['work_unit_id']);
                $data['work_unit_id'] = $unit?->id;

                if ($unit !== null) {
                    // Lowongan yang memakai unit mengikuti jadwal unit tersebut.
                    $data['divisi'] = $unit->nama;
                    $data['jam_masuk_mulai'] = $unit->jam_masuk_mulai;
                    $data['jam_masuk_selesai'] = $unit->jam_masuk_selesai;
                    $data['jam_pulang'] = $unit->jam_pulang;
                }
            }

            if (array_key_exists('status', $data) || array_key_exists('is_active', $data)) {
                $statusState = $this->resolveVacancyStatus($data, $lowongan->status);
                $data['status'] = $statusState['status'];
                $data['is_active'] = $statusState['is_active'];
            }

            $lowongan->fill($data);
            $lowongan->save();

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

            // Syarat yang sama dengan popup di halaman detail: pengajuan hanya
            // boleh dikirim bila profil sudah lengkap. Ditegakkan di sini agar
            // tidak bisa dilewati dengan memanggil endpoint langsung.
            if (! StudentProfileCompleteness::isComplete($student)) {
                throw ValidationException::withMessages([
                    'profil' => 'Lengkapi profil Anda terlebih dahulu sebelum mengajukan lowongan PKL.',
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

                // Penempatan dibuat di dalam transaksi yang sama: bila pembuatan
                // penempatan gagal, perubahan status pengajuan ikut dibatalkan.
                $placement = $this->placementService->createForApplication($lockedPengajuan, now());

                // Profil siswa disinkronkan agar halaman lama (dashboard, mitra,
                // absensi) tetap membaca perusahaan & jadwal yang benar.
                $this->placementService->syncStudentProfile($lockedPengajuan->user, $placement);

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
        $lowongan->loadMissing('perusahaan', 'workUnit');
        $schedule = $lowongan->formattedSchedule();
        $unit = $lowongan->workUnit;

        return [
            'id' => $lowongan->id,
            'perusahaan_id' => $lowongan->perusahaan_id,
            'perusahaan_nama' => $lowongan->perusahaan?->nama ?? '-',
            'perusahaan_logo' => $lowongan->perusahaan?->logoUrl(),
            'perusahaan_inisial' => $lowongan->perusahaan?->inisial() ?? 'P',
            'perusahaan_industri' => $lowongan->perusahaan?->industri ?? $lowongan->divisi,
            'perusahaan_alamat' => $lowongan->lokasi ?? $lowongan->perusahaan?->alamat ?? '-',
            'perusahaan_deskripsi' => $lowongan->perusahaan?->deskripsi,
            'work_unit_id' => $lowongan->work_unit_id,
            'work_unit_nama' => $unit?->nama ?? $lowongan->divisi,
            'work_unit_deskripsi' => $unit?->deskripsi,
            'pembimbing_nama' => $unit?->pembimbing_nama,
            'pembimbing_hp' => $unit?->pembimbing_hp,
            'hari_kerja' => $unit?->hariKerja() ?? $lowongan->perusahaan?->hariKerja() ?? Perusahaan::HARI_KERJA_DEFAULT,
            'istirahat_mulai' => $unit?->istirahat_mulai !== null ? substr((string) $unit->istirahat_mulai, 0, 5) : null,
            'istirahat_selesai' => $unit?->istirahat_selesai !== null ? substr((string) $unit->istirahat_selesai, 0, 5) : null,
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
        $pengajuan->loadMissing(['user.siswaProfile', 'lowongan.workUnit', 'perusahaan']);
        $schedule = $pengajuan->lowongan?->formattedSchedule();
        $unit = $pengajuan->lowongan?->workUnit;

        return [
            'id' => $pengajuan->id,
            'user_id' => $pengajuan->user_id,
            'nama_siswa' => $pengajuan->user?->name ?? '-',
            'sekolah' => $pengajuan->user?->siswaProfile?->sekolah ?? '-',
            'lowongan_id' => $pengajuan->lowongan_id,
            'work_unit_id' => $unit?->id,
            'work_unit_nama' => $unit?->nama ?? $pengajuan->lowongan?->divisi ?? '-',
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
     * Memformat satu pengajuan menjadi kartu ringkas untuk dashboard & halaman
     * Mitra PKL: hanya data yang ditampilkan pada kartu, tanpa detail kandidat.
     *
     * Dibuat di service agar dashboard dan halaman mitra memakai bentuk data yang
     * sama dan tidak menduplikasi struktur kartu di masing-masing controller.
     *
     * @return array<string, mixed>
     */
    public function formatApplicationCard(Pengajuan $pengajuan): array
    {
        $pengajuan->loadMissing(['lowongan', 'perusahaan']);
        $company = $pengajuan->perusahaan;
        $lowongan = $pengajuan->lowongan;

        return [
            'id' => $pengajuan->id,
            'posisi' => $lowongan?->posisi ?? '-',
            'perusahaan' => $company?->nama ?? '-',
            'industri' => $company?->industri ?? '-',
            'logo' => $company?->logoUrl(),
            'inisial' => $company?->inisial() ?? 'P',
            'mode' => $lowongan?->mode_kerja ?? '-',
            'lokasi' => $lowongan?->lokasi ?? $company?->alamat ?? '-',
            'jurusan' => $lowongan?->divisi ?? '-',
            'tanggal' => $pengajuan->created_at?->locale('id')->translatedFormat('d/m/Y') ?? '-',
            'status' => $pengajuan->status->label(),
            'catatan_perusahaan' => $pengajuan->catatan_perusahaan,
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
