<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Models\Absensi;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class AttendanceFormatterService
 *
 * Memformat baris tabel absensi (siswa & perusahaan), metadata paginasi,
 * serta menghasilkan response unduhan CSV UTF-8 BOM.
 */
class AttendanceFormatterService
{
    /**
     * Memformat metadata paginasi Laravel ke struktur array konsisten untuk view dan JSON.
     *
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{current_page: int, last_page: int, per_page: int, total: int, from: int, to: int}
     */
    public function formatPagination(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem() ?? 0,
            'to' => $paginator->lastItem() ?? 0,
        ];
    }

    /**
     * Menghasilkan response unduhan CSV UTF-8 BOM yang kompatibel dengan Excel.
     *
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int>>  $rows
     */
    public function streamCsvDownload(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        /** @var ResponseFactory $responseFactory */
        $responseFactory = app(ResponseFactory::class);

        return $responseFactory->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Excel membaca karakter Indonesia dengan tepat
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Mengubah data seorang siswa + absensinya menjadi struktur array siap JSON
     * untuk pembaruan tabel perusahaan secara real-time.
     *
     * @return array{
     *     user_id: int,
     *     name: string,
     *     divisi: string,
     *     tanggal_formatted: string,
     *     status_key: string,
     *     status_label: string,
     *     status_badge_class: string,
     *     jam_masuk: string|null,
     *     is_terlambat: bool,
     *     jam_masuk_badge_class: string,
     *     jam_pulang: string|null,
     *     jam_pulang_badge_class: string,
     *     keterangan: string,
     *     lampiran_url: string|null,
     * }
     */
    public function formatCompanyRow(User $student, CarbonInterface $date, ?bool $isHoliday = null): array
    {
        $absensi = $student->absensis->first();

        if ($absensi === null) {
            $isHoliday ??= Carbon::instance($date)->isWeekend();

            return [
                'user_id' => $student->id,
                'name' => $student->name,
                'divisi' => $student->siswaProfile?->divisi ?? '-',
                'tanggal_value' => Carbon::instance($date)->toDateString(),
                'tanggal_formatted' => Carbon::instance($date)->copy()->locale('id')->translatedFormat('l, d F Y'),
                'status_key' => $isHoliday ? 'libur' : 'belum_absen',
                'status_label' => $isHoliday ? 'Libur' : 'Belum Absen',
                'status_badge_class' => $isHoliday
                    ? 'bg-[#e9effd] text-[#1e4fbc]'
                    : 'bg-[#ffe3fc] text-[#9c128d]',
                'jam_masuk' => null,
                'is_terlambat' => false,
                'jam_masuk_badge_class' => '',
                'jam_pulang' => null,
                'jam_pulang_badge_class' => '',
                'keterangan' => $isHoliday ? 'Hari Libur' : '-',
                'lampiran_url' => null,
            ];
        }

        return array_merge(
            [
                'user_id' => $student->id,
                'name' => $student->name,
                'divisi' => $student->siswaProfile?->divisi ?? '-',
                'tanggal_value' => Carbon::instance($date)->toDateString(),
            ],
            $this->formatAbsensiFields($absensi)
        );
    }

    /**
     * Mengubah data catatan absensi siswa menjadi struktur array siap JSON
     * untuk pembaruan tabel siswa secara real-time.
     *
     * @return array{
     *     id: int,
     *     name: string,
     *     tanggal_formatted: string,
     *     status_key: string,
     *     status_label: string,
     *     status_badge_class: string,
     *     jam_masuk: string|null,
     *     is_terlambat: bool,
     *     jam_masuk_badge_class: string,
     *     jam_pulang: string|null,
     *     jam_pulang_badge_class: string,
     *     keterangan: string,
     *     lampiran_url: string|null,
     * }
     */
    public function formatStudentRow(Absensi $absensi, string $studentName): array
    {
        return array_merge(
            [
                'id' => $absensi->id,
                'name' => $studentName,
            ],
            $this->formatAbsensiFields($absensi)
        );
    }

    /**
     * Memformat atribut inti model Absensi yang dipakai bersama oleh tabel siswa dan perusahaan.
     *
     * @return array{
     *     tanggal_formatted: string,
     *     status_key: string,
     *     status_label: string,
     *     status_badge_class: string,
     *     jam_masuk: string|null,
     *     is_terlambat: bool,
     *     jam_masuk_badge_class: string,
     *     jam_pulang: string|null,
     *     jam_pulang_badge_class: string,
     *     keterangan: string,
     *     lampiran_url: string|null,
     * }
     */
    protected function formatAbsensiFields(Absensi $absensi): array
    {
        $lampiranUrl = null;
        if (! empty($absensi->lampiran_path)) {
            /** @var FilesystemAdapter $publicDisk */
            $publicDisk = Storage::disk('public');
            $lampiranUrl = $publicDisk->url($absensi->lampiran_path);
        }

        return [
            'tanggal_formatted' => $absensi->formattedTanggal(),
            'status_key' => $absensi->status->value,
            'status_label' => $absensi->status->label(),
            'status_badge_class' => $absensi->status->badgeClasses(),
            'jam_masuk' => $absensi->formattedJamMasuk(),
            'is_terlambat' => $absensi->is_terlambat,
            'jam_masuk_badge_class' => $absensi->is_terlambat
                ? 'bg-[#fde6e6] text-[#6b0101]'
                : 'bg-[#e6fcee] text-[#004e1d]',
            'jam_pulang' => $absensi->formattedJamPulang(),
            'jam_pulang_badge_class' => 'bg-[#e6fcee] text-[#004e1d]',
            'keterangan' => $absensi->keterangan ?: '-',
            'lampiran_url' => $lampiranUrl,
        ];
    }
}
