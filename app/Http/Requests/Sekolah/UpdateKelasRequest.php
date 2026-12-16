<?php

declare(strict_types=1);

namespace App\Http\Requests\Sekolah;

use App\Models\Kelas;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class UpdateKelasRequest
 *
 * Validasi popup "Edit Detail Kelas".
 *
 * Berbeda dari `SaveKelasRequest`, tingkat dan kata sandi awal tidak ikut
 * divalidasi: keduanya tidak ada pada form edit, jadi nilainya dipertahankan
 * apa adanya. Mengubah tingkat akan membuat siswa berhenti cocok dengan
 * kelasnya (`siswa_profiles.kelas` menyimpan nama, bukan tingkat).
 */
class UpdateKelasRequest extends FormRequest
{
    /**
     * Hanya akun role sekolah yang boleh mengubah kelas.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('sekolah');
    }

    /**
     * Merapikan nilai sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $data = ['_form' => 'edit-kelas'];

        foreach (['nama', 'deskripsi'] as $field) {
            $nilai = $this->input($field);

            if (is_string($nilai)) {
                $data[$field] = trim($nilai);
            }
        }

        $this->merge($data);
    }

    /**
     * Aturan validasi.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama' => [
                'required',
                'string',
                'max:100',
                // Nama kelas unik, kecuali milik kelas yang sedang diedit.
                Rule::unique('kelas', 'nama')->ignore($this->route('kelas')),
            ],
            'deskripsi' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Pesan validasi dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama kelas wajib diisi.',
            'nama.unique' => 'Nama kelas ini sudah dipakai.',
            'nama.max' => 'Nama kelas maksimal 100 karakter.',
            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',
        ];
    }
}