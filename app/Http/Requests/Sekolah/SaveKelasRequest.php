<?php

declare(strict_types=1);

namespace App\Http\Requests\Sekolah;

use App\Models\Kelas;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Class SaveKelasRequest
 *
 * Validasi form "Tambah Kelas" role sekolah.
 *
 * Email guru pembimbing tidak dikirim dari form: nilainya dibuat sistem dari
 * nama pembimbing (`SekolahKelasService::emailTersedia()`), jadi yang diperiksa
 * di sini cukup nama, tingkat, dan kata sandinya.
 */
class SaveKelasRequest extends FormRequest
{
    /**
     * Hanya akun role sekolah yang boleh mengelola kelas.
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
        $data = [];

        foreach (['nama', 'deskripsi', 'wali_nama', 'wali_hp'] as $field) {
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
            'nama' => ['required', 'string', 'max:100', Rule::unique('kelas', 'nama')],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'tingkat' => ['required', 'string', Rule::in(Kelas::TINGKAT)],
            'kata_sandi' => ['required', 'string', Password::min(6)],
            'wali_nama' => ['required', 'string', 'max:150'],
            'wali_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-() ]+$/'],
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
            'tingkat.required' => 'Tingkat kelas wajib dipilih.',
            'tingkat.in' => 'Tingkat kelas yang dipilih tidak tersedia.',
            'kata_sandi.required' => 'Kata sandi awal wajib diisi.',
            'kata_sandi.min' => 'Kata sandi minimal :min karakter.',
            'wali_nama.required' => 'Nama pembimbing atau wali kelas wajib diisi.',
            'wali_hp.regex' => 'Nomor HP pembimbing hanya boleh berisi angka.',
            'wali_hp.max' => 'Nomor HP pembimbing maksimal 20 karakter.',
        ];
    }
}