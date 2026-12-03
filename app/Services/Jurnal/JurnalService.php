<?php

declare(strict_types=1);

namespace App\Services\Jurnal;

use App\Models\Jurnal;
use App\Models\Perusahaan;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class JurnalService
 *
 * Facade modul jurnal harian PKL yang mendelegasikan setiap domain ke sub-service
 * terpisah: konteks waktu, jurnal siswa, jurnal perusahaan, formatter, dan ekspor.
 */
class JurnalService
{
    public function __construct(
        private readonly JournalContextService $context,
        private readonly StudentJournalService $studentJournal,
        private readonly CompanyJournalService $companyJournal,
        private readonly JournalFormatterService $formatter,
        private readonly JournalExportService $export
    ) {}

    /**
     * Mengambil zona waktu aplikasi yang digunakan untuk penentuan tanggal jurnal.
     */
    public function timezone(): string
    {
        return $this->context->timezone();
    }

    /**
     * Mengembalikan waktu saat ini sesuai zona waktu aplikasi.
     */
    public function now(): Carbon
    {
        return $this->context->now();
    }

    /**
     * Mencatat laporan jurnal harian siswa untuk perusahaan tempat PKL-nya,
     * atau memperbarui laporan pada tanggal yang sama jika sudah ada.
     *
     * @throws \Throwable
     */
    public function recordStudentJournal(
        User $student,
        Perusahaan $company,
        string $kegiatan,
        string $deskripsi,
        ?CarbonInterface $date = null,
        ?string $buktiPath = null
    ): Jurnal {
        return $this->studentJournal->recordStudentJournal(
            $student,
            $company,
            $kegiatan,
            $deskripsi,
            $date,
            $buktiPath
        );
    }

    /**
     * Mengambil query dasar seluruh jurnal milik siswa, terbaru lebih dahulu.
     *
     * @return Builder<Jurnal>
     */
    public function studentJournalQuery(User $student): Builder
    {
        return $this->studentJournal->studentJournalQuery($student);
    }

    /**
     * Mengambil daftar jurnal siswa secara terpaginasi, terbaru lebih dahulu.
     *
     * @return LengthAwarePaginator<int, Jurnal>
     */
    public function studentJournalPaginated(User $student, int $perPage = 10): LengthAwarePaginator
    {
        return $this->studentJournal->studentJournalPaginated($student, $perPage);
    }

    /**
     * Menghitung ringkasan card jurnal siswa: nomor hari kerja berjalan, total mengisi,
     * dan total tidak mengisi.
     *
     * @return array{day_number: int, total_filled: int, total_missed: int, month_label: string}
     */
    public function getStudentJournalSummary(User $student): array
    {
        return $this->studentJournal->getStudentJournalSummary($student);
    }

    /**
     * Mengambil detail satu laporan jurnal milik siswa tertentu.
     */
    public function findStudentJournal(User $student, int $journalId): ?Jurnal
    {
        return $this->studentJournal->findStudentJournal($student, $journalId);
    }

    /**
     * Mengambil query daftar jurnal siswa binaan perusahaan pada rentang tanggal.
     *
     * @param  array{search?: string|null, divisi?: string|null, kegiatan?: string|null}  $filters
     * @return Builder<Jurnal>
     */
    public function companyJournalQuery(
        Perusahaan $company,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        array $filters = []
    ): Builder {
        return $this->companyJournal->companyJournalQuery($company, $startDate, $endDate, $filters);
    }

    /**
     * Mengambil daftar jurnal perusahaan secara terpaginasi.
     *
     * @param  array{search?: string|null, divisi?: string|null, kegiatan?: string|null}  $filters
     * @return LengthAwarePaginator<int, Jurnal>
     */
    public function companyJournalPaginated(
        Perusahaan $company,
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        array $filters = [],
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->companyJournal->companyJournalPaginated($company, $startDate, $endDate, $filters, $perPage);
    }

    /**
     * Menghitung statistik jurnal harian perusahaan pada satu tanggal.
     *
     * @return array{total_siswa: int, total_mengisi: int, belum_mengisi: int, total_tidak_mengisi: int}
     */
    public function getCompanyDailyStats(Perusahaan $company, CarbonInterface $date): array
    {
        return $this->companyJournal->getCompanyDailyStats($company, $date);
    }

    /**
     * Mengambil detail satu laporan jurnal yang berada di bawah naungan perusahaan.
     */
    public function findCompanyJournal(Perusahaan $company, int $journalId): ?Jurnal
    {
        return $this->companyJournal->findCompanyJournal($company, $journalId);
    }

    /**
     * Mengubah satu laporan jurnal menjadi struktur array siap tampil.
     *
     * @return array{id: int, tanggal_formatted: string, nama: string, sekolah: string, kegiatan: string, waktu: string, deskripsi: string, bukti_url: string|null}
     */
    public function formatJournalRow(Jurnal $journal): array
    {
        return $this->formatter->formatJournalRow($journal);
    }

    /**
     * Memformat metadata paginasi Laravel ke struktur array konsisten.
     *
     * @param  LengthAwarePaginator<int, mixed>  $paginator
     * @return array{current_page: int, last_page: int, per_page: int, total: int, from: int, to: int}
     */
    public function formatPagination(LengthAwarePaginator $paginator): array
    {
        return $this->export->formatPagination($paginator);
    }

    /**
     * Menghasilkan response unduhan CSV UTF-8 BOM yang kompatibel dengan Excel.
     *
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int>>  $rows
     */
    public function streamCsvDownload(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return $this->export->streamCsvDownload($filename, $headers, $rows);
    }
}
