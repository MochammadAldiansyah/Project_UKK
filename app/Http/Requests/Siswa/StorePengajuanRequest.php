<?php

declare(strict_types=1);

namespace App\Http\Requests\Siswa;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class StorePengajuanRequest
 *
 * Validasi pengajuan lamaran PKL oleh siswa ke sebuah lowongan perusahaan.
 */
class StorePengajuanRequest extends FormRequest
{
    /**
     * Memastikan hanya akun role siswa yang dapat melamar lowongan PKL.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('siswa');
    }

    /**
     * Aturan validasi pengajuan PKL siswa.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'catatan_siswa' => ['nullable', 'string', 'max:1000'],
            'jawaban' => ['nullable', 'array'],
            'jawaban.*' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Pesan validasi kustom dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan_siswa.max' => 'Catatan pengajuan maksimal 1000 karakter.',
        ];
    }
}
