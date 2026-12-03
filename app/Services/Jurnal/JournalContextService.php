<?php

declare(strict_types=1);

namespace App\Services\Jurnal;

use Carbon\Carbon;

/**
 * Class JournalContextService
 *
 * Menyediakan konteks waktu dasar untuk modul jurnal: zona waktu aplikasi
 * dan waktu saat ini, mengikuti pola `AttendanceContextService`.
 */
class JournalContextService
{
    /**
     * Mengambil zona waktu aplikasi yang digunakan untuk penentuan tanggal jurnal.
     */
    public function timezone(): string
    {
        return (string) config('app.timezone', 'Asia/Jakarta');
    }

    /**
     * Mengembalikan waktu saat ini sesuai zona waktu aplikasi.
     */
    public function now(): Carbon
    {
        return Carbon::now($this->timezone());
    }
}
