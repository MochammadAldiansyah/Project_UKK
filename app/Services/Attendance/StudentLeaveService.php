<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Absensi;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Class StudentLeaveService
 *
 * Mengelola pengajuan izin, sakit, dan dispensasi sekolah siswa PKL
 * serta status tombol pengajuan izin secara real-time.
 */
class StudentLeaveService
{
    public function __construct(
        private readonly AttendanceContextService $context
    ) {}

    /**
     * Mencatat pengajuan ketidakhadiran siswa (Izin, Sakit, atau Dispensasi Sekolah)
     * untuk satu hari maupun rentang tanggal tertentu beserta lampiran bukti opsional.
     *
     * @return Collection<int, Absensi>
     *
     * @throws ValidationException
     */
    public function recordStudentLeave(
        User $student,
        AttendanceStatus $status,
        string $keterangan,
        ?CarbonInterface $startDate = null,
        ?CarbonInterface $endDate = null,
        ?string $lampiranPath = null
    ): Collection {
        if (! in_array($status, [AttendanceStatus::Izin, AttendanceStatus::Sakit, AttendanceStatus::Dispensasi], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status pengajuan hanya boleh Izin, Sakit, atau Dispensasi Sekolah.',
            ]);
        }

        // Pengajuan izin baru hanya berlaku selama periode PKL sedang berjalan.
        $this->context->ensurePlacementAllowsActivity($student, $startDate);

        $timezone = $this->context->timezone();
        $start = ($startDate !== null ? Carbon::instance($startDate) : $this->context->now())
            ->copy()
            ->timezone($timezone)
            ->startOfDay();

        $end = ($endDate !== null ? Carbon::instance($endDate) : $start->copy())
            ->copy()
            ->timezone($timezone)
            ->startOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            ]);
        }

        $totalDays = (int) $start->diffInDays($end) + 1;

        if ($totalDays > 31) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Rentang pengajuan izin maksimal 31 hari dalam satu pengajuan.',
            ]);
        }

        $company = $this->context->resolveCompanyForStudent($student);
        $dates = [];

        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            if (! $this->context->isHoliday($cursor, $company)) {
                $dates[] = $cursor->toDateString();
            }
        }

        if ($dates === []) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Tanggal yang dipilih merupakan hari libur. Pengajuan izin tidak diperlukan pada hari libur.',
            ]);
        }

        $todayString = $this->context->now()->toDateString();
        $startString = $dates[0];
        $endString = $dates[count($dates) - 1];

        return DB::transaction(function () use ($student, $company, $dates, $startString, $endString, $todayString, $status, $keterangan, $lampiranPath): Collection {
            /** @var Absensi|null $activeLeave */
            $activeLeave = Absensi::query()
                ->where('user_id', $student->id)
                ->whereDate('tanggal', '>=', $todayString)
                ->whereIn('status', AttendanceStatus::excusedValues())
                ->orderByDesc('tanggal')
                ->lockForUpdate()
                ->first();

            if ($activeLeave !== null) {
                $returnDate = $activeLeave->tanggal->copy()->addDay()->format('d/m/Y');

                throw ValidationException::withMessages([
                    'status' => "Anda masih dalam masa izin hingga {$activeLeave->tanggal->format('d/m/Y')}. Pengajuan baru dapat dilakukan mulai {$returnDate}.",
                ]);
            }

            /** @var Collection<int, Absensi> $conflicts */
            $conflicts = Absensi::query()
                ->where('user_id', $student->id)
                ->whereBetween('tanggal', [$startString, $endString])
                ->lockForUpdate()
                ->get();

            if ($conflicts->isNotEmpty()) {
                $conflictDates = $conflicts
                    ->map(fn (Absensi $item): string => $item->tanggal->format('d/m/Y'))
                    ->implode(', ');

                throw ValidationException::withMessages([
                    'tanggal_mulai' => "Absensi atau izin pada tanggal {$conflictDates} sudah tercatat sebelumnya.",
                ]);
            }

            /** @var Collection<int, Absensi> $created */
            $created = collect();
            $cleanReason = trim($keterangan);

            foreach ($dates as $dateString) {
                $created->push(Absensi::query()->create([
                    'user_id' => $student->id,
                    'perusahaan_id' => $company->id,
                    'tanggal' => $dateString,
                    'status' => $status,
                    'keterangan' => $cleanReason,
                    'lampiran_path' => $lampiranPath,
                ]));
            }

            return $created;
        });
    }

    /**
     * Menentukan status tombol "Buat Izin" siswa secara real-time.
     * Jika siswa masih berada dalam masa izin/sakit/dispensasi (mis. tanggal 2-5),
     * tombol dinonaktifkan otomatis hingga tanggal kembali masuk (tanggal 6).
     *
     * @return array{
     *     disabled: bool,
     *     until: string|null,
     *     return_date: string|null,
     *     hint: string,
     * }
     */
    public function getStudentLeaveButtonState(
        User $student,
        ?CarbonInterface $currentTime = null
    ): array {
        $today = ($currentTime !== null ? Carbon::instance($currentTime) : $this->context->now())
            ->copy()
            ->timezone($this->context->timezone())
            ->startOfDay();

        /** @var Absensi|null $latestActiveLeave */
        $latestActiveLeave = Absensi::query()
            ->where('user_id', $student->id)
            ->whereDate('tanggal', '>=', $today->toDateString())
            ->whereIn('status', AttendanceStatus::excusedValues())
            ->orderByDesc('tanggal')
            ->first();

        if ($latestActiveLeave === null) {
            return [
                'disabled' => false,
                'until' => null,
                'return_date' => null,
                'hint' => 'Ajukan izin, sakit, atau dispensasi sekolah.',
            ];
        }

        $returnDate = $latestActiveLeave->tanggal->copy()->addDay();

        return [
            'disabled' => true,
            'until' => $latestActiveLeave->tanggal->toDateString(),
            'return_date' => $returnDate->toDateString(),
            'hint' => "Izin aktif s/d {$latestActiveLeave->tanggal->format('d/m/Y')}. Tombol aktif kembali pada {$returnDate->format('d/m/Y')}.",
        ];
    }
}
