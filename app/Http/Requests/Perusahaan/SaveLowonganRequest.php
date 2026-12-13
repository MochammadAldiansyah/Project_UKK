<?php

declare(strict_types=1);

namespace App\Http\Requests\Perusahaan;

use App\Enums\LowonganStatus;
use App\Http\Requests\Concerns\HasWorkHoursRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class SaveLowonganRequest
 *
 * Validasi terpadu untuk pembuatan dan pembaruan lowongan PKL oleh role perusahaan,
 * termasuk jam kerja khusus lowongan (opsional; fallback ke jam perusahaan bila kosong).
 */
class SaveLowonganRequest extends FormRequest
{
    use HasWorkHoursRules;

    /**
     * Memastikan hanya akun role perusahaan yang dapat mengelola lowongan.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('perusahaan');
    }

    /**
     * Menormalkan nilai mode kerja dan array daftar opsional sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $normalizeList = static function (mixed $items): ?array {
            if (! is_array($items)) {
                return null;
            }

            return array_values(array_filter(
                array_map(static fn (mixed $item): string => trim((string) $item), $items),
                static fn (string $item): bool => $item !== ''
            ));
        };

        $merged = [];
        $mode = $this->input('mode_kerja');
        if ($this->has('mode_kerja') && is_string($mode)) {
            $merged['mode_kerja'] = match (strtoupper(trim($mode))) {
                'WFO' => 'WFO',
                'WFH' => 'WFH',
                'HYBRID' => 'Hybrid',
                default => $mode,
            };
        }

        foreach (['tugas', 'kualifikasi', 'kompetensi', 'dokumen', 'fasilitas'] as $field) {
            if ($this->has($field)) {
                $merged[$field] = $normalizeList($this->input($field));
            }
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * Aturan validasi input lowongan PKL.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $required = $isUpdate ? 'sometimes' : 'required';

        return array_merge([
            'work_unit_id' => ['nullable', 'integer', 'exists:work_units,id'],
            'posisi' => [$required, 'string', 'max:150'],
            // Divisi diturunkan dari unit kerja; wajib hanya bila lowongan tidak memakai unit.
            'divisi' => ['nullable', 'string', 'max:150'],
            'mode_kerja' => ['nullable', 'string', Rule::in(['WFO', 'WFH', 'Hybrid'])],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'tugas' => ['nullable', 'array'],
            'tugas.*' => ['string', 'max:255'],
            'kualifikasi' => ['nullable', 'array'],
            'kualifikasi.*' => ['string', 'max:255'],
            'kompetensi' => ['nullable', 'array'],
            'kompetensi.*' => ['string', 'max:150'],
            'pertanyaan' => [$required, 'array', 'min:1'],
            'pertanyaan.*.pertanyaan' => ['required', 'string', 'max:500'],
            'pertanyaan.*.tipe' => ['required', 'string', Rule::in(['esai', 'pilihan_ganda'])],
            'pertanyaan.*.opsi' => ['nullable', 'required_if:pertanyaan.*.tipe,pilihan_ganda', 'array', 'min:2'],
            'pertanyaan.*.opsi.*' => ['required_with:pertanyaan.*.opsi', 'string', 'max:255'],
            'kuota' => [$required, 'integer', 'min:1', 'max:500'],
            'dokumen' => ['nullable', 'array'],
            'dokumen.*' => ['string', 'max:100'],
            'fasilitas' => ['nullable', 'array'],
            'fasilitas.*' => ['string', 'max:255'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'is_active' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::enum(LowonganStatus::class)],
        ], $this->workHoursRules(false));
    }

    /**
     * Pesan validasi kustom dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge([
            'work_unit_id.exists' => 'Unit kerja yang dipilih tidak valid.',
            'posisi.required' => 'Posisi lowongan wajib diisi.',
            'divisi.required' => 'Divisi lowongan wajib diisi.',
            'mode_kerja.in' => 'Mode kerja hanya boleh WFO, WFH, atau Hybrid.',
            'pertanyaan.required' => 'Minimal harus ada 1 pertanyaan untuk lowongan.',
            'pertanyaan.min' => 'Minimal harus ada 1 pertanyaan untuk lowongan.',
            'pertanyaan.*.pertanyaan.required' => 'Teks pertanyaan wajib diisi.',
            'pertanyaan.*.tipe.required' => 'Tipe pertanyaan wajib dipilih.',
            'pertanyaan.*.tipe.in' => 'Tipe pertanyaan hanya boleh esai atau pilihan_ganda.',
            'pertanyaan.*.opsi.required_if' => 'Opsi jawaban wajib diisi untuk pertanyaan pilihan ganda.',
            'pertanyaan.*.opsi.min' => 'Pertanyaan pilihan ganda minimal memiliki 2 opsi.',
            'kuota.required' => 'Kuota lowongan wajib diisi.',
            'kuota.integer' => 'Kuota lowongan harus berupa angka bulat.',
            'kuota.min' => 'Kuota lowongan minimal 1 siswa.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ], $this->workHoursMessages());
    }
}
