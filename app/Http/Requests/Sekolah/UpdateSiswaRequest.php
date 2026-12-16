<?php

declare(strict_types=1);

namespace App\Http\Requests\Sekolah;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class UpdateSiswaRequest
 *
 * Validasi popup "Edit Siswa".
 *
 * NISN boleh tetap milik siswa ini sendiri (`unique` mengabaikan profilnya),
 * supaya menyimpan tanpa mengubah NISN tetap lolos. Hanya dua kolom ini yang
 * dapat diubah sekolah — foto, alamat, CV, dan portofolio diisi siswa sendiri
 * lewat halaman Profil Siswa.
 */
class UpdateSiswaRequest extends FormRequest
{
    /**
     * Hanya akun role sekolah yang boleh mengubah siswa.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('sekolah');
    }

    /**
     * Merapikan nilai sebelum divalidasi.
     *
     * Penanda `_form` ikut ditambahkan agar halaman tahu modal mana yang harus
     * dibuka kembali saat validasinya gagal (lihat `StoreSiswaRequest`).
     */
    protected function prepareForValidation(): void
    {
        $data = ['_form' => 'edit-siswa'];

        foreach (['nama', 'nisn'] as $field) {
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
            'nama' => ['required', 'string', 'max:150'],
            'nisn' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9]+$/',
                Rule::unique('siswa_profiles', 'nisn')
                    ->ignore($this->route('siswa')?->siswaProfile?->id),
            ],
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
            'nama.required' => 'Nama lengkap siswa wajib diisi.',
            'nama.max' => 'Nama siswa maksimal 150 karakter.',
            'nisn.regex' => 'NISN hanya boleh berisi angka.',
            'nisn.max' => 'NISN maksimal 20 karakter.',
            'nisn.unique' => 'Siswa dengan NISN ini sudah terdaftar.',
        ];
    }
}