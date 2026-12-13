<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PengajuanStatus;
use App\Enums\PlacementStatus;
use App\Http\Requests\Siswa\StorePengajuanRequest;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\LowonganService;
use App\Support\StudentProfileCompleteness;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class SiswaLowonganController
 *
 * Mengelola endpoint pencarian lowongan PKL, pengajuan lamaran oleh siswa,
 * serta ringkasan status mitra PKL dan jadwal aktif siswa.
 */
class SiswaLowonganController extends Controller
{
    public function __construct(
        private readonly LowonganService $lowonganService,
        private readonly AttendanceService $attendanceService
    ) {
    }

    /**
     * Menampilkan daftar lowongan aktif untuk siswa (JSON),
     * atau merender view pencarian lowongan untuk permintaan HTML biasa.
     */
    public function index(Request $request): View|JsonResponse
    {
        $filters = $this->vacancyFilters($request);

        if (! $request->expectsJson()) {
            $paginator = $this->lowonganService->paginateActiveVacancies($filters, 6);

            return view('dashboard.siswa.lowongan', [
                'lowongan' => collect($paginator->items())
                    ->map(fn(Lowongan $item): array => $this->mapVacancyCard($item))
                    ->values(),
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem() ?? 0,
                    'to' => $paginator->lastItem() ?? 0,
                ],
            ]);
        }

        $vacancies = $this->lowonganService->listActiveVacancies($filters);

        return response()->json([
            'lowongans' => $vacancies
                ->map(fn(Lowongan $lowongan): array => $this->lowonganService->formatVacancy($lowongan))
                ->values(),
        ]);
    }

    /**
     * Menyusun filter pencarian lowongan dari query string halaman Cari Lowongan,
     * termasuk checkbox kompetensi keahlian dan tempat kerja yang dikirim sebagai array.
     *
     * @return array{search: string|null, divisi: string|null, lokasi: string|null, mode_kerja: string|null}
     */
    private function vacancyFilters(Request $request): array
    {
        $pickFirst = static function (mixed $value): ?string {
            if (is_array($value)) {
                $first = collect($value)->filter(fn (mixed $item): bool => trim((string) $item) !== '')->first();

                return $first !== null ? trim((string) $first) : null;
            }

            $string = trim((string) $value);

            return $string !== '' ? $string : null;
        };

        return [
            'search' => $pickFirst($request->query('search')),
            'divisi' => $pickFirst($request->query('kompetensi')),
            'lokasi' => $pickFirst($request->query('lokasi')),
            'mode_kerja' => $pickFirst($request->query('tempat_kerja')),
        ];
    }

    /**
     * Memetakan satu lowongan ke struktur kartu halaman Cari Lowongan sesuai desain.
     *
     * @return array<string, mixed>
     */
    private function mapVacancyCard(Lowongan $item): array
    {
        $company = $item->perusahaan;

        return [
            'id' => $item->id,
            'posisi' => $item->posisi,
            'perusahaan' => $company?->nama ?? '-',
            'industri' => $company?->industri ?? $item->divisi,
            'logo' => $company?->logoUrl(),
            'inisial' => $company?->inisial() ?? 'P',
            'mode' => $item->mode_kerja,
            'lokasi' => $item->lokasi ?? $company?->alamat ?? '-',
            'jurusan' => ! empty($item->kompetensi) ? implode(', ', $item->kompetensi) : $item->divisi,
            'periode' => ($item->tanggal_mulai && $item->tanggal_selesai)
                ? $item->tanggal_mulai->locale('id')->translatedFormat('d M') . '–' . $item->tanggal_selesai->locale('id')->translatedFormat('d M Y')
                : 'Fleksibel',
        ];
    }

    /**
     * Menampilkan detail satu lowongan PKL aktif (JSON untuk AJAX,
     * atau halaman Detail Lowongan untuk permintaan HTML biasa).
     */
    public function show(Request $request, Lowongan $lowongan): View|JsonResponse
    {
        abort_if(! $lowongan->is_active, 404, 'Lowongan tidak ditemukan.');

        if (! $request->expectsJson()) {
            return view('dashboard.siswa.lowongan-detail', [
                'lowongan' => $this->lowonganService->formatVacancy($lowongan),
                'sudahMengajukan' => $this->hasApplied($request->user(), $lowongan),
                'sudahPunyaMitra' => $this->attendanceService->hasActivePlacement($request->user()),
                // Menentukan popup mana yang muncul saat tombol Ajukan ditekan.
                'profilLengkap' => StudentProfileCompleteness::isComplete($request->user()),
            ]);
        }

        return response()->json([
            'lowongan' => $this->lowonganService->formatVacancy($lowongan),
        ]);
    }

    /**
     * Menampilkan halaman formulir pengajuan PKL untuk satu lowongan aktif.
     */
    public function pengajuan(Request $request, Lowongan $lowongan): View|RedirectResponse
    {
        abort_if(! $lowongan->is_active, 404, 'Lowongan tidak ditemukan.');

        /** @var User $student */
        $student = $request->user();
        $student->load('siswaProfile');

        // Form tidak dibuka bila profil belum lengkap: aturan yang sama
        // ditegakkan di backend, bukan hanya lewat popup di sisi tampilan.
        if (! StudentProfileCompleteness::isComplete($student)) {
            return redirect()
                ->route('dashboard.siswa.profil')
                ->with('error', 'Lengkapi profil Anda terlebih dahulu sebelum mengajukan lowongan PKL.');
        }

        return view('dashboard.siswa.lowongan-pengajuan', [
            'lowongan' => $this->lowonganService->formatVacancy($lowongan),
            'profilSiswa' => [
                'nama' => $student->name,
                'nisn' => $student->siswaProfile?->nisn,
                'kelas' => $student->siswaProfile?->kelas,
                'sekolah' => $student->siswaProfile?->sekolah,
                'kompetensi' => $student->siswaProfile?->divisi,
                'no_hp' => $student->siswaProfile?->no_hp,
                'email' => $student->email,
                'alamat' => $student->siswaProfile?->alamat,
                'pembimbing_sekolah' => $student->siswaProfile?->pembimbing_sekolah,
                'pembimbing_sekolah_hp' => $student->siswaProfile?->pembimbing_sekolah_hp,
                'cv_url' => $student->siswaProfile?->cvUrl(),
            ],
        ]);
    }

    /**
     * Memeriksa apakah siswa sudah memiliki pengajuan aktif pada lowongan tertentu,
     * agar halaman detail & formulir tidak mengizinkan pengajuan ganda.
     */
    private function hasApplied(User $student, Lowongan $lowongan): bool
    {
        return Pengajuan::query()
            ->where('user_id', $student->id)
            ->where('lowongan_id', $lowongan->id)
            ->whereIn('status', [PengajuanStatus::Pending->value, PengajuanStatus::Diterima->value])
            ->exists();
    }

    /**
     * Mengirim pengajuan lamaran PKL siswa ke sebuah lowongan perusahaan.
     */
    public function storePengajuan(StorePengajuanRequest $request, Lowongan $lowongan): JsonResponse
    {
        /** @var User $student */
        $student = $request->user();
        $pengajuan = $this->lowonganService->applyToVacancy(
            $student,
            $lowongan,
            $request->validated('catatan_siswa'),
            $request->validated('jawaban')
        );

        return response()->json([
            'message' => 'Pengajuan PKL berhasil dikirim.',
            'pengajuan' => $this->lowonganService->formatApplication($pengajuan),
        ], 201);
    }

    /**
     * Menampilkan informasi mitra aktif, jadwal kerja efektif siswa, serta riwayat pengajuan (JSON),
     * atau merender view Mitra PKL untuk permintaan HTML biasa.
     */
    public function mitra(Request $request): View|JsonResponse
    {
        /** @var User $student */
        $student = $request->user();
        $student->load('siswaProfile.perusahaan', 'siswaProfile.lowongan');
        $company = $this->attendanceService->findCompanyForStudent($student);
        $schedule = $company !== null
            ? $this->attendanceService->resolveScheduleForStudent($student, $company)
            : null;

        $applications = $student->pengajuans()
            ->with(['user.siswaProfile', 'lowongan', 'perusahaan'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        if (! $request->expectsJson()) {
            return view('dashboard.siswa.mitra-pkl', [
                'mitra' => $company !== null ? $this->buildMitraViewData($student, $company, $schedule) : null,
                'pengajuans' => $applications
                    ->map(fn (Pengajuan $pengajuan): array => $this->lowonganService->formatApplicationCard($pengajuan))
                    ->values(),
                'pengajuanAktif' => $applications->filter(
                    fn (Pengajuan $pengajuan): bool => $pengajuan->status === PengajuanStatus::Pending
                )->count(),
            ]);
        }

        return response()->json([
            'has_active_placement' => $company !== null,
            'mitra' => $company !== null ? [
                'perusahaan_id' => $company->id,
                'nama' => $company->nama,
                'alamat' => $company->alamat,
                'divisi' => $student->siswaProfile?->divisi ?? '-',
                'tanggal_mulai_pkl' => $student->siswaProfile?->tanggal_mulai_pkl?->toDateString(),
                'jadwal' => $schedule,
            ] : null,
            'pengajuans' => $applications
                ->map(fn(Pengajuan $pengajuan): array => $this->lowonganService->formatApplication($pengajuan))
                ->values(),
        ]);
    }

    /**
     * Menyusun data kartu "Mitra Aktif" sesuai struktur yang dipakai desain halaman.
     *
     * @param  array{jam_masuk_mulai: string, jam_masuk_selesai: string, jam_pulang: string}|null  $schedule
     * @return array<string, mixed>
     */
    private function buildMitraViewData(User $student, Perusahaan $company, ?array $schedule): array
    {
        $profile = $student->siswaProfile;
        // Unit & pembimbing diambil dari penempatan aktif (snapshot), bukan profil.
        $placement = $this->attendanceService->findActivePlacement($student);
        $lowongan = $placement?->lowongan ?? $student->siswaProfile?->lowongan;

        $period = $this->attendanceService->placementPeriod($student);

        return [
            'perusahaan_id' => $company->id,
            // Teks status mempertahankan penamaan desain kartu "Mitra Aktif",
            // dengan penanda tambahan saat periode PKL belum dimulai atau sudah selesai.
            'status' => match ($this->attendanceService->placementStatus($student)) {
                PlacementStatus::Scheduled => 'Mitra PKL Aktif (Belum Dimulai)',
                PlacementStatus::Completed => 'Mitra PKL Aktif (PKL Selesai)',
                PlacementStatus::Terminated => 'Mitra PKL Aktif (Dihentikan)',
                default => 'Mitra PKL Aktif',
            },
            'nama' => $company->nama,
            'industri' => $company->industri ?? '-',
            'logo' => $company->logoUrl(),
            'inisial' => $company->inisial(),
            'ringkasan' => [
                [
                    ['label' => 'Periode PKL', 'nilai' => $period !== null
                        ? $period['start']->locale('id')->translatedFormat('d/m/Y') . ' - ' . $period['end']->locale('id')->translatedFormat('d/m/Y')
                        : '-'],
                    $this->withSecondary('Pembimbing Sekolah', $profile?->pembimbing_sekolah, $profile?->pembimbing_sekolah_hp),
                ],
                [
                    ['label' => 'Posisi PKL', 'nilai' => $lowongan?->posisi ?? '-'],
                    ['label' => 'Tempat Kerja', 'nilai' => $lowongan?->mode_kerja ?? '-'],
                ],
                [
                    // Pembimbing industri mengikuti snapshot penempatan.
                    $this->withSecondary(
                        'Pembimbing Industri',
                        $placement?->pembimbing_nama ?? $profile?->pembimbing_industri,
                        $placement?->pembimbing_hp ?? $profile?->pembimbing_industri_hp
                    ),
                    ['label' => 'Lokasi PKL', 'nilai' => $lowongan?->lokasi ?? $company->alamat ?? '-'],
                    ['label' => 'Unit Kerja', 'nilai' => $placement?->workUnit?->nama ?? $lowongan?->divisi ?? '-'],
                ],
            ],
            'jadwal' => $this->buildWeeklySchedule($schedule, $company),
        ];
    }

    /**
     * Menyusun satu baris ringkasan yang hanya menyertakan nilai sekunder (mis. nomor HP)
     * bila benar-benar terisi, agar desain tidak menampilkan titik pemisah kosong.
     *
     * @return array{label: string, nilai: string, kedua?: string}
     */
    private function withSecondary(string $label, ?string $value, ?string $secondary): array
    {
        $row = [
            'label' => $label,
            'nilai' => $value !== null && trim($value) !== '' ? $value : '-',
        ];

        if ($secondary !== null && trim($secondary) !== '') {
            $row['kedua'] = $secondary;
        }

        return $row;
    }

    /**
     * Menyusun jadwal jam kerja mingguan (Senin s/d Minggu) memakai jam kerja efektif siswa.
     *
     * @param  array{jam_masuk_mulai: string, jam_masuk_selesai: string, jam_pulang: string}|null  $schedule
     * @return list<array{hari: string, sesi: string, jam: string, aktif?: bool}>
     */
    private function buildWeeklySchedule(?array $schedule, Perusahaan $company): array
    {
        $schedule ??= [
            'jam_masuk_mulai' => $company->jamMasukMulaiFormatted(),
            'jam_masuk_selesai' => $company->jamMasukSelesaiFormatted(),
            'jam_pulang' => $company->jamPulangFormatted(),
        ];

        $todayName = $this->attendanceService->now()->locale('id')->translatedFormat('l');

        return collect(['Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu', 'Minggu'])
            ->map(fn (string $hari): array => [
                'hari' => $hari,
                'sesi' => 'Sesi 1',
                'jam' => "Jam {$schedule['jam_masuk_selesai']} - {$schedule['jam_pulang']} WIB",
                'aktif' => $hari === $todayName,
            ])
            ->all();
    }

    /**
     * Menampilkan daftar perusahaan mitra beserta jumlah lowongan aktifnya (JSON),
     * atau merender view Daftar Perusahaan untuk permintaan HTML biasa.
     */
    public function perusahaanIndex(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $lokasi = trim((string) $request->query('lokasi', ''));

        $companies = Perusahaan::query()
            ->withCount(['lowongans as lowongan_aktif_count' => fn($query) => $query->where('is_active', true)])
            ->when($search !== '', fn($query) => $query->where('nama', 'like', "%{$search}%"))
            ->when($lokasi !== '', fn($query) => $query->where('alamat', 'like', "%{$lokasi}%"))
            ->orderBy('nama')
            ->get();

        if (! $request->expectsJson()) {
            return view('dashboard.siswa.perusahaan', [
                'perusahaans' => $companies
                    ->map(fn(Perusahaan $company): array => $this->mapCompanyCard($company))
                    ->values(),
                'lokasi' => $lokasi,
            ]);
        }

        return response()->json([
            'perusahaans' => $companies
                ->map(fn(Perusahaan $company): array => [
                    'id' => $company->id,
                    'nama' => $company->nama,
                    'alamat' => $company->alamat ?? '-',
                    'lowongan_aktif_count' => $company->lowongan_aktif_count,
                    'jam_kerja' => [
                        'jam_masuk_mulai' => $company->jamMasukMulaiFormatted(),
                        'jam_masuk_selesai' => $company->jamMasukSelesaiFormatted(),
                        'jam_pulang' => $company->jamPulangFormatted(),
                    ],
                ])
                ->values(),
        ]);
    }

    /**
     * Memetakan satu perusahaan ke struktur kartu halaman Daftar Perusahaan.
     *
     * @return array<string, mixed>
     */
    private function mapCompanyCard(Perusahaan $company): array
    {
        return [
            'id' => $company->id,
            'nama' => $company->nama,
            'industri' => $company->industri ?? '-',
            'logo' => $company->logoUrl(),
            'inisial' => $company->inisial(),
            'lokasi' => $company->alamat ?? '-',
            'lowongan' => $company->lowongan_aktif_count > 0 ? $company->lowongan_aktif_count : null,
        ];
    }

    /**
     * Menampilkan detail satu perusahaan beserta daftar lowongan aktifnya
     * (JSON untuk AJAX, atau halaman Detail Perusahaan untuk permintaan HTML biasa).
     */
    public function perusahaanShow(Request $request, Perusahaan $perusahaan): View|JsonResponse
    {
        $vacancies = $perusahaan->lowongans()
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->get();

        if (! $request->expectsJson()) {
            return view('dashboard.siswa.perusahaan-detail', [
                'perusahaan' => [
                    'id' => $perusahaan->id,
                    'nama' => $perusahaan->nama,
                    'industri' => $perusahaan->industri ?? '-',
                    'logo' => $perusahaan->logoUrl(),
                    'inisial' => $perusahaan->inisial(),
                    'lowongan_tersedia' => $vacancies->count(),
                    'lokasi' => $perusahaan->alamat ?? '-',
                    'deskripsi' => $perusahaan->deskripsi,
                    'didirikan' => $perusahaan->didirikan,
                    'ukuran' => $perusahaan->ukuran,
                    'situs' => $perusahaan->situs,
                    'alamat' => $perusahaan->alamat ?? '-',
                ],
                'lowongan' => $vacancies
                    ->map(fn(Lowongan $item): array => $this->mapVacancyCard($item))
                    ->values(),
            ]);
        }

        return response()->json([
            'perusahaan' => [
                'id' => $perusahaan->id,
                'nama' => $perusahaan->nama,
                'alamat' => $perusahaan->alamat ?? '-',
                'jam_kerja' => [
                    'jam_masuk_mulai' => $perusahaan->jamMasukMulaiFormatted(),
                    'jam_masuk_selesai' => $perusahaan->jamMasukSelesaiFormatted(),
                    'jam_pulang' => $perusahaan->jamPulangFormatted(),
                ],
            ],
            'lowongans' => $vacancies
                ->map(fn(Lowongan $lowongan): array => $this->lowonganService->formatVacancy($lowongan))
                ->values(),
        ]);
    }
}
