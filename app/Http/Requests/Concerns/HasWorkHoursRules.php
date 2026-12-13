<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

/**
 * Trait HasWorkHoursRules
 *
 * Menyediakan aturan validasi dan pesan kesalahan terpadu untuk jadwal jam masuk
 * dan jam pulang perusahaan/lowongan agar tidak terduplikasi antar FormRequest.
 */
trait HasWorkHoursRules
{
    /**
     * Field jadwal kerja yang dinormalisasi dari input HTML.
     *
     * @var list<string>
     */
    private const WORK_HOUR_FIELDS = [
        'jam_masuk_mulai',
        'jam_masuk_selesai',
        'jam_pulang',
        'istirahat_mulai',
        'istirahat_selesai',
    ];

    /**
     * Menormalkan nilai waktu dari input HTML (HH:MM atau HH:MM:SS) ke HH:MM.
     *
     * Beberapa browser mengirim detik pada input time; tanpa normalisasi,
     * aturan date_format:H:i akan menolaknya. Dipakai bersama oleh FormRequest
     * yang mengelola jadwal agar tidak ada logika duplikat.
     */
    protected function normalizeWorkHourInput(): void
    {
        $normalisasi = [];

        foreach (self::WORK_HOUR_FIELDS as $field) {
            $nilai = $this->input($field);

            if (is_string($nilai) && $nilai !== '') {
                $normalisasi[$field] = substr($nilai, 0, 5);
            }
        }

        if ($normalisasi !== []) {
            $this->merge($normalisasi);
        }
    }

    /**
     * Aturan validasi jadwal kerja (`jam_masuk_mulai`, `jam_masuk_selesai`, `jam_pulang`).
     *
     * @return array<string, list<string>>
     */
    protected function workHoursRules(bool $required = true): array
    {
        $presence = $required
            ? ['required']
            : ['nullable', 'required_with:jam_masuk_mulai,jam_masuk_selesai,jam_pulang'];

        return [
            'jam_masuk_mulai' => [...$presence, 'date_format:H:i'],
            'jam_masuk_selesai' => [...$presence, 'date_format:H:i', 'after:jam_masuk_mulai'],
            'jam_pulang' => [...$presence, 'date_format:H:i', 'after:jam_masuk_selesai'],
        ];
    }

    /**
     * Pesan validasi jadwal kerja dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    protected function workHoursMessages(): array
    {
        return [
            'jam_masuk_mulai.required' => 'Jam mulai absen masuk wajib diisi.',
            'jam_masuk_mulai.required_with' => 'Jam mulai, batas masuk, dan jam pulang harus diisi lengkap.',
            'jam_masuk_mulai.date_format' => 'Format jam mulai absen masuk harus HH:MM (contoh: 07:00).',
            'jam_masuk_selesai.required' => 'Batas akhir jam masuk tepat waktu wajib diisi.',
            'jam_masuk_selesai.required_with' => 'Jam mulai, batas masuk, dan jam pulang harus diisi lengkap.',
            'jam_masuk_selesai.date_format' => 'Format batas jam masuk harus HH:MM (contoh: 08:00).',
            'jam_masuk_selesai.after' => 'Batas jam masuk harus lebih akhir dari jam mulai absen masuk.',
            'jam_pulang.required' => 'Jam pulang wajib diisi.',
            'jam_pulang.required_with' => 'Jam mulai, batas masuk, dan jam pulang harus diisi lengkap.',
            'jam_pulang.date_format' => 'Format jam pulang harus HH:MM (contoh: 16:00).',
            'jam_pulang.after' => 'Jam pulang harus lebih akhir dari batas jam masuk.',
        ];
    }
}
