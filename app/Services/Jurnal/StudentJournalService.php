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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Class StudentJournalService
 *
 * Domain jurnal untuk role siswa: penyimpanan laporan harian (beserta lampiran),
 * riwayat terpaginasi, ringkasan card, dan pengambilan detail laporan milik sendiri.
 */
class StudentJournalService
{
    public function __construct(
        private readonly JournalContextService $context
    ) {}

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
        $tanggal = ($date !== null ? Carbon::instance($date) : $this->context->now())
            ->copy()
            ->timezone($this->context->timezone())
            ->toDateString();

        return DB::transaction(function () use ($student, $company, $kegiatan, $deskripsi, $tanggal, $buktiPath): Jurnal {
            /** @var Jurnal|null $existing */
            $existing = Jurnal::query()
                ->where('user_id', $student->id)
                ->whereDate('tanggal', $tanggal)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($buktiPath !== null) {
                    if (! empty($existing->bukti_path)) {
                        Storage::disk('public')->delete($existing->bukti_path);
                    }

                    $existing->bukti_path = $buktiPath;
                }

                $existing->fill([
                    'kegiatan' => trim($kegiatan),
                    'deskripsi' => trim($deskripsi),
                ]);

                $existing->save();

                return $existing->refresh();
            }

            /** @var Jurnal */
            return Jurnal::query()->create([
                'user_id' => $student->id,
                'perusahaan_id' => $company->id,
                'tanggal' => $tanggal,
                'kegiatan' => trim($kegiatan),
                'deskripsi' => trim($deskripsi),
                'bukti_path' => $buktiPath,
            ]);
        });
    }

    /**
     * Mengambil query dasar seluruh jurnal milik siswa, terbaru lebih dahulu.
     *
     * @return Builder<Jurnal>
     */
    public function studentJournalQuery(User $student): Builder
    {
        return Jurnal::query()
            ->where('user_id', $student->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id');
    }

    /**
     * Mengambil daftar jurnal siswa secara terpaginasi, terbaru lebih dahulu.
     *
     * Halaman jurnal siswa tidak memiliki kontrol paginasi pada desain, sehingga
     * daftar selalu menampilkan laporan terbaru pada halaman pertama.
     *
     * @return LengthAwarePaginator<int, Jurnal>
     */
    public function studentJournalPaginated(User $student, int $perPage = 10): LengthAwarePaginator
    {
        return $this->studentJournalQuery($student)
            ->paginate($perPage, ['*'], 'page', 1)
            ->withQueryString();
    }

    /**
     * Menghitung ringkasan card jurnal siswa: nomor hari kerja berjalan, total mengisi,
     * dan total tidak mengisi (hari kerja yang berlalu dari awal PKL tanpa laporan jurnal).
     *
     * @return array{
     *     day_number: int,
     *     total_filled: int,
     *     total_missed: int,
     *     month_label: string,
     * }
     */
    public function getStudentJournalSummary(User $student): array
    {
        $today = $this->context->now()->copy()->startOfDay();

        // Hari Ke dihitung sejak awal bulan berjalan agar konsisten dengan label periode.
        $startDate = $today->copy()->startOfMonth();

        /** @var Collection<int, string> $filledDates */
        $filledDates = Jurnal::query()
            ->where('user_id', $student->id)
            ->whereDate('tanggal', '>=', $startDate->toDateString())
            ->whereDate('tanggal', '<=', $today->toDateString())
            ->pluck('tanggal')
            ->map(fn ($tanggal): string => Carbon::parse($tanggal)->toDateString());

        $totalFilled = $filledDates->count();

        $totalMissed = 0;
        $dayNumber = 0;

        for ($cursor = $startDate->copy(); $cursor->lte($today); $cursor->addDay()) {
            if ($cursor->isWeekend()) {
                continue;
            }

            $dayNumber++;

            if (! $filledDates->contains($cursor->toDateString())) {
                $totalMissed++;
            }
        }

        return [
            'day_number' => $dayNumber,
            'total_filled' => $totalFilled,
            'total_missed' => $totalMissed,
            'month_label' => $today->copy()->locale('id')->translatedFormat('F Y'),
        ];
    }

    /**
     * Mengambil detail satu laporan jurnal milik siswa tertentu.
     */
    public function findStudentJournal(User $student, int $journalId): ?Jurnal
    {
        /** @var Jurnal|null */
        return Jurnal::query()
            ->with('user.siswaProfile')
            ->where('user_id', $student->id)
            ->whereKey($journalId)
            ->first();
    }
}
