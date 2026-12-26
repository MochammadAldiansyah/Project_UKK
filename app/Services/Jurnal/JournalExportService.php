<?php

declare(strict_types=1);

namespace App\Services\Jurnal;

use App\Support\PaginationExport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class JournalExportService
 *
 * Menangani output lintas controller modul jurnal: metadata paginasi untuk
 * view/JSON dan response unduhan CSV UTF-8 BOM yang kompatibel dengan Excel.
 */
class JournalExportService
{
    /**
     * Memformat metadata paginasi Laravel ke struktur array konsisten untuk view dan JSON.
     *
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{current_page: int, last_page: int, per_page: int, total: int, from: int, to: int}
     */
    public function formatPagination(LengthAwarePaginator $paginator): array
    {
        return PaginationExport::metadata($paginator);
    }

    /**
     * Menghasilkan response unduhan CSV UTF-8 BOM yang kompatibel dengan Excel.
     *
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int>>  $rows
     */
    public function streamCsvDownload(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return PaginationExport::streamCsv($filename, $headers, $rows);
    }
}
