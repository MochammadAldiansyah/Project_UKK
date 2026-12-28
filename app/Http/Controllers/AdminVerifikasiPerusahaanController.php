<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\VerificationStatus;
use App\Http\Requests\Admin\DecideCompanyVerificationRequest;
use App\Models\Perusahaan;
use App\Services\CompanyProfileService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class AdminVerifikasiPerusahaanController
 *
 * Halaman admin untuk mengecek pengajuan verifikasi perusahaan. Inilah satu-
 * satunya tempat status berubah dari "Menunggu Pengecekan" menjadi
 * "Terverifikasi" atau "Ditolak", sehingga antrean tidak pernah menggantung.
 *
 * Perusahaan yang ditolak wajib disertai alasan: alasannya ditampilkan kembali
 * kepada perusahaan pada kotak "Alasan Penolakan" di halaman Profil Perusahaan.
 */
class AdminVerifikasiPerusahaanController extends Controller
{
    /** Status yang tampil sebagai tab pada halaman antrean. */
    private const TAB_STATUS = [
        VerificationStatus::Menunggu,
        VerificationStatus::Terverifikasi,
        VerificationStatus::Ditolak,
    ];

    public function __construct(
        private readonly CompanyProfileService $profileService
    ) {}

    /**
     * Menampilkan antrean verifikasi beserta riwayat keputusannya.
     */
    public function index(Request $request): View
    {
        [$status, $cari] = $this->filter($request);

        $daftar = $this->daftarQuery($status, $cari)
            ->paginate(10)
            ->withQueryString();

        $jumlah = [
            'menunggu' => Perusahaan::query()->where('status_verifikasi', VerificationStatus::Menunggu)->count(),
            'terverifikasi' => Perusahaan::query()->where('status_verifikasi', VerificationStatus::Terverifikasi)->count(),
            'ditolak' => Perusahaan::query()->where('status_verifikasi', VerificationStatus::Ditolak)->count(),
        ];

        $mulai = ($daftar->currentPage() - 1) * $daftar->perPage();

        return view('dashboard.admin.index', [
            'daftar' => $daftar->through(fn (Perusahaan $company, int $index): array => $this->profileService->formatProfile($company) + [
                'no' => $mulai + $index + 1,
                'diajukan' => $company->updated_at?->format('d/m/Y') ?? '-',
            ]),
            'status' => $status,
            'cari' => $cari,
            'jumlah' => $jumlah,
            'tab' => collect(self::TAB_STATUS)
                ->map(fn (VerificationStatus $case): array => [
                    'nilai' => $case->value,
                    'label' => match ($case) {
                        VerificationStatus::Menunggu => 'Menunggu',
                        VerificationStatus::Terverifikasi => 'Terverifikasi',
                        VerificationStatus::Ditolak => 'Ditolak',
                        default => $case->label(),
                    },
                    'jumlah' => $jumlah[$case->value],
                ])
                ->all(),
        ]);
    }

    /**
     * Menetapkan keputusan admin atas satu pengajuan verifikasi.
     */
    public function decide(DecideCompanyVerificationRequest $request, Perusahaan $perusahaan): RedirectResponse
    {
        $status = VerificationStatus::from((string) $request->validated('status'));

        $this->profileService->decide($perusahaan, $status, $request->validated('catatan_verifikasi'));

        $pesan = $status === VerificationStatus::Terverifikasi
            ? $perusahaan->nama . ' berhasil diverifikasi.'
            : 'Pengajuan ' . $perusahaan->nama . ' ditolak.';

        return redirect()
            ->route('admin.dashboard', $request->only('status'))
            ->with('status', $pesan);
    }

    /**
     * Data lengkap satu perusahaan untuk modal "Detail Perusahaan".
     */
    public function detail(Perusahaan $perusahaan): JsonResponse
    {
        return response()->json($this->profileService->formatProfile($perusahaan));
    }

    /**
     * Mengunduh daftar perusahaan pada status & pencarian yang sedang dibuka.
     */
    public function export(Request $request): StreamedResponse
    {
        [$status, $cari] = $this->filter($request);

        $daftar = $this->daftarQuery($status, $cari)->get();

        return response()->streamDownload(function () use ($daftar): void {
            $keluaran = fopen('php://output', 'w');

            fputcsv($keluaran, ['No', 'Perusahaan', 'Bentuk Usaha', 'NIB', 'Diajukan'], ',', '"', '');

            foreach ($daftar as $indeks => $company) {
                fputcsv($keluaran, [
                    $indeks + 1,
                    $company->nama,
                    $company->bentuk_usaha,
                    $company->nib,
                    $company->updated_at?->format('d/m/Y') ?? '-',
                ], ',', '"', '');
            }

            fclose($keluaran);
        }, 'verifikasi-perusahaan-' . $status . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Status tab & kata kunci pencarian yang dipakai halaman.
     *
     * @return array{0: string, 1: string}
     */
    private function filter(Request $request): array
    {
        $nilaiStatus = array_map(
            fn (VerificationStatus $case): string => $case->value,
            self::TAB_STATUS
        );

        $status = (string) $request->query('status', VerificationStatus::Menunggu->value);

        if (! in_array($status, $nilaiStatus, true)) {
            $status = VerificationStatus::Menunggu->value;
        }

        return [$status, trim((string) $request->query('cari', ''))];
    }

    /**
     * Query dasar daftar perusahaan pada satu status, dengan pencarian nama/NIB.
     *
     * @return Builder<Perusahaan>
     */
    private function daftarQuery(string $status, string $cari): Builder
    {
        return Perusahaan::query()
            ->where('status_verifikasi', $status)
            ->when($cari !== '', function (Builder $query) use ($cari): void {
                $query->where(function (Builder $inner) use ($cari): void {
                    $inner->where('nama', 'like', '%' . $cari . '%')
                        ->orWhere('nib', 'like', '%' . $cari . '%');
                });
            })
            ->orderByDesc('updated_at');
    }
}
