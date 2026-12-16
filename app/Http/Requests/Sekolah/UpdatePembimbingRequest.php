<?php

declare(strict_types=1);

namespace App\Http\Requests\Sekolah;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class UpdatePembimbingRequest
 *
 * Validasi popup "Ganti Pembimbing" dan "Edit Detail Pembimbing".
 *
 * Kedua form mengirim isian yang sama (nama dan nomor HP), jadi cukup satu
 * request untuk keduanya. Email akun tidak dikirim dari form: nilainya dibuat
 * sistem saat kelas dibuat dan tidak diubah supaya guru tetap bisa login.
 */
class UpdatePembimbingRequest extends FormRequest
{
    /**
     * Hanya akun role sekolah yang boleh mengubah pembimbing.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('sekolah');
    }

    /**
     * Merapikan nilai sebelum divalidasi.
     *
     * `_form` menandai modal mana yang dibuka kembali saat validasinya gagal:
     * kedua form pembimbing memakai kolom yang sama, jadi hanya tombol yang
     * ditekan pengguna yang tahu form mana yang sedang dipakai.
     */
    protected function prepareForValidation(): void
    {
        $data = ['_form' => (string) $this->input('_form', 'edit-pembimbing')];

        foreach (['wali_nama', 'wali_hp'] as $field) {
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
            'wali_nama.required' => 'Nama pembimbing atau wali kelas wajib diisi.',
            'wali_nama.max' => 'Nama pembimbing maksimal 150 karakter.',
            'wali_hp.regex' => 'Nomor HP pembimbing hanya boleh berisi angka.',
            'wali_hp.max' => 'Nomor HP pembimbing maksimal 20 karakter.',
        ];
    }
}