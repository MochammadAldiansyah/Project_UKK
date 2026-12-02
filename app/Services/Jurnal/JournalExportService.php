<?php

declare(strict_types=1);

namespace App\Services\Jurnal;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Routing\ResponseFactory;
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
}
