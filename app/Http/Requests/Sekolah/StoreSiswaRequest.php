<?php

declare(strict_types=1);

namespace App\Http\Requests\Sekolah;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi popup "Tambah Siswa" pada halaman Detail Kelas.
 *
 * Email tidak divalidasi karena tidak dikirim form: nilainya dibuat sistem dari
 * nama siswa (`EmailSiswa`), jadi yang diperiksa di sini hanya nama dan NISN.
 */
class StoreSiswaRequest extends FormRequest
{
    /**
     * Hanya akun role sekolah yang boleh menambah siswa.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('sekolah');
    }

    /**
     * Merapikan nilai sebelum divalidasi.
     *
     * Penanda `_form` ikut ditambahkan: beberapa modal halaman ini memakai nama
     * kolom yang sama (`nama`), sehingga halaman perlu tahu modal mana yang
     * harus dibuka kembali saat validasinya gagal. Nilainya tidak dipakai untuk
     * apa pun selain itu.
     */
    protected function prepareForValidation(): void
    {
        $data = ['_form' => 'tambah-siswa'];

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
     * NISN dibuat unik di seluruh profil siswa: nomor itu identitas nasional,
     * jadi siswa yang sama tidak boleh tercatat dua kali pada kelas mana pun.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'nisn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+$/', 'unique:siswa_profiles,nisn'],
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