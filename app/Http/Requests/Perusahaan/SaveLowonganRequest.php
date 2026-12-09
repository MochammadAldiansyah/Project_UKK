<?php

declare(strict_types=1);

namespace App\Http\Requests\Perusahaan;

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
     * Aturan validasi input lowongan PKL.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $required = $isUpdate ? 'sometimes' : 'required';

        return array_merge([
            'posisi' => [$required, 'string', 'max:150'],
            'divisi' => [$required, 'string', 'max:150'],
            'mode_kerja' => ['nullable', 'string', Rule::in(['WFO', 'WFH', 'Hybrid'])],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'kuota' => [$required, 'integer', 'min:1', 'max:500'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'is_active' => ['nullable', 'boolean'],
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
            'posisi.required' => 'Posisi lowongan wajib diisi.',
            'divisi.required' => 'Divisi lowongan wajib diisi.',
            'mode_kerja.in' => 'Mode kerja hanya boleh WFO, WFH, atau Hybrid.',
            'kuota.required' => 'Kuota lowongan wajib diisi.',
            'kuota.integer' => 'Kuota lowongan harus berupa angka bulat.',
            'kuota.min' => 'Kuota lowongan minimal 1 siswa.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ], $this->workHoursMessages());
    }
}
