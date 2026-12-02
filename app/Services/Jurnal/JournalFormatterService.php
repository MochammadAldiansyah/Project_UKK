<?php

declare(strict_types=1);

namespace App\Services\Jurnal;

use App\Models\Jurnal;

/**
 * Class JournalFormatterService
 *
 * Memformat satu laporan jurnal menjadi struktur array siap tampil pada tabel
 * dan modal detail, dipakai bersama oleh role siswa maupun perusahaan.
 */
class JournalFormatterService
{
    /**
     * Mengubah satu laporan jurnal menjadi struktur array siap tampil pada tabel
     * dan modal detail (dipakai bersama oleh role siswa maupun perusahaan).
     *
     * @return array{
     *     id: int,
     *     tanggal_formatted: string,
     *     nama: string,
     *     sekolah: string,
     *     kegiatan: string,
     *     waktu: string,
     *     deskripsi: string,
     *     bukti_url: string|null,
     * }
     */
    public function formatJournalRow(Jurnal $journal): array
    {
        $student = $journal->user;
        $profile = $student?->siswaProfile;

        return [
            'id' => $journal->id,
            'tanggal_formatted' => $journal->formattedTanggal(),
            'nama' => $student?->name ?? '-',
            'sekolah' => $profile?->sekolah ?? '-',
            'kegiatan' => $journal->kegiatan,
            'waktu' => $journal->formattedWaktu(),
            'deskripsi' => $journal->deskripsi,
            'bukti_url' => $journal->buktiUrl(),
        ];
    }
}
