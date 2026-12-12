<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\LowonganStatus;
use App\Enums\PengajuanStatus;
use App\Http\Requests\Perusahaan\SaveLowonganRequest;
use App\Http\Requests\Perusahaan\StoreHariLiburRequest;
use App\Http\Requests\Perusahaan\UpdateJamKerjaRequest;
use App\Models\HariLibur;
use App\Models\Lowongan;
use App\Models\Pengajuan;
use App\Models\Perusahaan;
use App\Services\AttendanceService;
use App\Services\LowonganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Class PerusahaanLowonganController
 *
 * Mengelola endpoint lowongan PKL perusahaan, pengaturan jam kerja default perusahaan,
 * serta pengelolaan hari libur khusus perusahaan.
 */
class PerusahaanLowonganController extends Controller
{
    public function __construct(
        private readonly LowonganService $lowonganService,
        private readonly AttendanceService $attendanceService
    ) {}

    /**
     * Menampilkan daftar lowongan perusahaan beserta jadwal kerja dan hari libur (JSON),
     * atau merender halaman view perusahaan untuk permintaan HTML biasa.
     */
    public function index(Request $request): View|JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $vacancies = $this->lowonganService->listCompanyVacancies($company, [
            'search' => $request->query('search'),
            'divisi' => $request->query('divisi'),
        ]);

        if (! $request->expectsJson()) {
            return view(
                'dashboard.perusahaan.lowongan',
                $this->buildViewData($company, $vacancies, (string) $request->query('tab', 'dibuka'))
            );
        }

        $holidays = HariLibur::query()
            ->where('perusahaan_id', $company->id)
            ->orderBy('tanggal')
            ->get()
            ->map(fn (HariLibur $holiday): array => [
                'id' => $holiday->id,
                'tanggal' => $holiday->tanggal->toDateString(),
                'keterangan' => $holiday->keterangan,
            ])
            ->values();

        return response()->json([
            'company' => [
                'id' => $company->id,
                'nama' => $company->nama,
                'jam_masuk_mulai' => $company->jamMasukMulaiFormatted(),
                'jam_masuk_selesai' => $company->jamMasukSelesaiFormatted(),
                'jam_pulang' => $company->jamPulangFormatted(),
            ],
            'lowongans' => $vacancies
                ->map(fn (Lowongan $lowongan): array => $this->lowonganService->formatVacancy($lowongan))
                ->values(),
            'hari_liburs' => $holidays,
        ]);
    }

    /**
     * Membuka lowongan PKL baru untuk perusahaan beserta jam kerja lowongan.
     */
    public function store(SaveLowonganRequest $request): JsonResponse|RedirectResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $lowongan = $this->lowonganService->createVacancy($company, $request->validated());
        $statusValue = $lowongan->status?->value ?? LowonganStatus::Dibuka->value;
        $redirectUrl = route('perusahaan.lowongan', ['tab' => $statusValue]);
        $message = $lowongan->status === LowonganStatus::Draf
            ? 'Lowongan PKL berhasil disimpan sebagai draf.'
            : 'Lowongan PKL berhasil diterbitkan.';

        if (! $request->expectsJson()) {
            return redirect($redirectUrl)->with('status', $message);
        }

        return response()->json([
            'message' => $message,
            'redirect_url' => $redirectUrl,
            'lowongan' => $this->lowonganService->formatVacancy($lowongan),
        ], 201);
    }

    /**
     * Menampilkan form Edit Lowongan dengan isi lowongan yang tersimpan.
     *
     * Field inti terkunci begitu lowongan punya pengajuan atau siswa ditempatkan;
     * status kunci dikirim ke view agar form menampilkan gembok dan `inert`.
     */
    public function edit(Request $request, Lowongan $lowongan): View
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $this->ensureCompanyOwns($lowongan->perusahaan_id, $company);

        return view('dashboard.perusahaan.lowongan-buat', [
            'modeHalaman' => 'edit',
            'lowongan' => $lowongan,
            'adaPelamar' => $lowongan->isLocked(),
        ]);
    }

    /**
     * Menampilkan detail satu lowongan PKL milik perusahaan.
     */
    public function show(Request $request, Lowongan $lowongan): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $this->ensureCompanyOwns($lowongan->perusahaan_id, $company);

        return response()->json([
            'lowongan' => $this->lowonganService->formatVacancy($lowongan),
        ]);
    }

    /**
     * Memperbarui data lowongan PKL dan menyinkronkan jam kerja siswa yang ditempatkan.
     *
     * Field inti lowongan yang sudah terkunci tidak dapat diubah; permintaan yang
     * mencoba mengubahnya ditolak sebelum data disentuh.
     */
    public function update(SaveLowonganRequest $request, Lowongan $lowongan): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $this->ensureCompanyOwns($lowongan->perusahaan_id, $company);

        $updated = $this->lowonganService->updateVacancy($lowongan, $request->validated());

        return response()->json([
            'message' => 'Lowongan PKL berhasil diperbarui.',
            'lowongan' => $this->lowonganService->formatVacancy($updated),
        ]);
    }

    /**
     * Menghapus lowongan PKL milik perusahaan.
     */
    public function destroy(Request $request, Lowongan $lowongan): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $this->ensureCompanyOwns($lowongan->perusahaan_id, $company);

        $lowongan->delete();

        return response()->json([
            'message' => 'Lowongan PKL berhasil dihapus.',
        ]);
    }

    /**
     * Memperbarui jadwal jam masuk dan jam pulang default milik perusahaan.
     */
    public function updateJamKerja(UpdateJamKerjaRequest $request): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $updated = $this->lowonganService->updateCompanyWorkHours($company, $request->validated());

        return response()->json([
            'message' => 'Jadwal jam kerja perusahaan berhasil diperbarui.',
            'jam_kerja' => [
                'jam_masuk_mulai' => $updated->jamMasukMulaiFormatted(),
                'jam_masuk_selesai' => $updated->jamMasukSelesaiFormatted(),
                'jam_pulang' => $updated->jamPulangFormatted(),
            ],
        ]);
    }

    /**
     * Menambahkan hari libur khusus perusahaan.
     */
    public function storeHariLibur(StoreHariLiburRequest $request): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        $validated = $request->validated();

        $holiday = HariLibur::query()->updateOrCreate(
            [
                'perusahaan_id' => $company->id,
                'tanggal' => $validated['tanggal'],
            ],
            [
                'keterangan' => trim((string) $validated['keterangan']),
            ]
        );

        return response()->json([
            'message' => 'Hari libur perusahaan berhasil disimpan.',
            'hari_libur' => [
                'id' => $holiday->id,
                'tanggal' => $holiday->tanggal->toDateString(),
                'keterangan' => $holiday->keterangan,
            ],
        ], 201);
    }

    /**
     * Menghapus hari libur khusus milik perusahaan.
     */
    public function destroyHariLibur(Request $request, HariLibur $hariLibur): JsonResponse
    {
        $company = $this->attendanceService->resolveCompanyForManager($request->user());
        abort_if($hariLibur->perusahaan_id !== $company->id, 403, 'Anda tidak berwenang menghapus hari libur ini.');

        $hariLibur->delete();

        return response()->json([
            'message' => 'Hari libur perusahaan berhasil dihapus.',
        ]);
    }

    /**
     * Memastikan sumber daya dimiliki oleh perusahaan yang sedang login.
     */
    private function ensureCompanyOwns(int $ownerCompanyId, Perusahaan $company): void
    {
        abort_if($ownerCompanyId !== $company->id, 403, 'Anda tidak berwenang mengakses lowongan perusahaan lain.');
    }

    /**
     * Menyusun data statistik dan tab lowongan real-time untuk tampilan halaman perusahaan.
     *
     * @param  \Illuminate\Support\Collection<int, Lowongan>  $vacancies
     * @return array<string, mixed>
     */
    private function buildViewData(
        Perusahaan $company,
        \Illuminate\Support\Collection $vacancies,
        string $requestedTab = 'dibuka'
    ): array {
        $vacancies->loadCount([
            'pengajuans as diterima_count' => fn ($q) => $q->where('status', PengajuanStatus::Diterima->value),
            'pengajuans as total_pengajuan_count',
        ]);

        $mapCard = fn (Lowongan $item): array => [
            'id' => $item->id,
            'judul' => $item->posisi,
            'perusahaan' => $company->nama,
            'divisi' => $item->divisi,
            'mode' => $item->mode_kerja,
            'jurusan' => ! empty($item->kompetensi) ? implode(', ', $item->kompetensi) : $item->divisi,
            'periode' => ($item->tanggal_mulai && $item->tanggal_selesai)
                ? $item->tanggal_mulai->locale('id')->translatedFormat('d M') . ' - ' . $item->tanggal_selesai->locale('id')->translatedFormat('d M Y')
                : 'Fleksibel',
            'kuota' => "{$item->diterima_count}/{$item->kuota}",
            'pengajuan' => $item->total_pengajuan_count,
        ];

        $resolveStatus = static fn (Lowongan $item): LowonganStatus => $item->status
            ?? ($item->is_active ? LowonganStatus::Dibuka : LowonganStatus::Ditutup);

        $dibuka = $vacancies->filter(fn (Lowongan $item): bool => $resolveStatus($item) === LowonganStatus::Dibuka)->map($mapCard)->values()->all();
        $draf = $vacancies->filter(fn (Lowongan $item): bool => $resolveStatus($item) === LowonganStatus::Draf)->map($mapCard)->values()->all();
        $ditutup = $vacancies->filter(fn (Lowongan $item): bool => $resolveStatus($item) === LowonganStatus::Ditutup)->map($mapCard)->values()->all();

        $activeTab = in_array($requestedTab, ['dibuka', 'draf', 'ditutup'], true) ? $requestedTab : 'dibuka';

        $totalPengajuan = Pengajuan::query()->where('perusahaan_id', $company->id)->count();
        $menungguKeputusan = Pengajuan::query()
            ->where('perusahaan_id', $company->id)
            ->where('status', PengajuanStatus::Pending->value)
            ->count();

        return [
            'activeTab' => $activeTab,
            'statistik' => [
                ['label' => 'Total Lowongan', 'nilai' => $vacancies->count(), 'unit' => null, 'icon' => 'stat-total.svg', 'tile' => 'bg-[#2563eb]', 'bg' => 'bg-[#e9effd]'],
                ['label' => 'Draf Lowongan', 'nilai' => count($draf), 'unit' => 'Belum Diterbitkan', 'icon' => 'stat-draf.svg', 'tile' => 'bg-[#ffae00]', 'bg' => 'bg-[#fff3d9]'],
                ['label' => 'Pengajuan Masuk', 'nilai' => $totalPengajuan, 'unit' => 'Total', 'icon' => 'stat-pengajuan.svg', 'tile' => 'bg-[#00df52]', 'bg' => 'bg-[#e6fcee]'],
                ['label' => 'Menunggu Keputusan', 'nilai' => $menungguKeputusan, 'unit' => 'Pengajuan', 'icon' => 'stat-belum.svg', 'tile' => 'bg-[#eb25d7]', 'bg' => 'bg-[#ffe3fc]'],
            ],
            'lowongan' => [
                'dibuka' => $dibuka,
                'draf' => $draf,
                'ditutup' => $ditutup,
            ],
            'tabs' => [
                ['key' => 'dibuka', 'label' => 'Dibuka (' . count($dibuka) . ')'],
                ['key' => 'draf', 'label' => 'Draf (' . count($draf) . ')'],
                ['key' => 'ditutup', 'label' => 'Ditutup (' . count($ditutup) . ')'],
            ],
        ];
    }
}
