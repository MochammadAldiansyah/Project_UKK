<?php

declare(strict_types=1);

namespace App\Http\Requests\Perusahaan;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class StoreHariLiburRequest
 *
 * Validasi penambahan hari libur khusus perusahaan.
 */
class StoreHariLiburRequest extends FormRequest
{
    /**
     * Memastikan hanya akun role perusahaan yang dapat menambahkan hari libur perusahaannya.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('perusahaan');
    }

    /**
     * Aturan validasi tanggal merah / hari libur khusus perusahaan.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'keterangan' => ['required', 'string', 'min:3', 'max:255'],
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
            'tanggal.required' => 'Tanggal hari libur wajib diisi.',
            'tanggal.date' => 'Format tanggal hari libur tidak valid.',
            'keterangan.required' => 'Keterangan hari libur wajib diisi.',
            'keterangan.min' => 'Keterangan hari libur minimal 3 karakter.',
        ];
    }
}
