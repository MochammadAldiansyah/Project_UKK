<?php

declare(strict_types=1);

namespace App\Http\Requests\Perusahaan;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class SaveWorkUnitRequest
 *
 * Validasi pembuatan dan pembaruan unit kerja perusahaan, termasuk jadwal kerja,
 * waktu istirahat, hari kerja, dan pembimbing industri.
 */
class SaveWorkUnitRequest extends FormRequest
{
    /**
     * Memastikan hanya akun role perusahaan yang dapat mengelola unit kerja.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('perusahaan');
    }

    /**
     * Aturan validasi unit kerja.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');
        $required = $isUpdate ? 'sometimes' : 'required';

        return [
            'nama' => [$required, 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'pembimbing_nama' => ['nullable', 'string', 'max:150'],
            'pembimbing_hp' => ['nullable', 'string', 'max:30'],
            'jam_masuk_mulai' => ['nullable', 'date_format:H:i'],
            'jam_masuk_selesai' => ['nullable', 'date_format:H:i', 'after:jam_masuk_mulai'],
            'jam_pulang' => ['nullable', 'date_format:H:i', 'after:jam_masuk_selesai'],
            'istirahat_mulai' => ['nullable', 'date_format:H:i'],
            'istirahat_selesai' => ['nullable', 'date_format:H:i', 'after:istirahat_mulai'],
            'hari_kerja' => ['nullable', 'array'],
            'hari_kerja.*' => ['string', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu'],
            'is_active' => ['nullable', 'boolean'],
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
            'nama.required' => 'Nama unit kerja wajib diisi.',
            'nama.max' => 'Nama unit kerja maksimal 150 karakter.',
            'jam_masuk_mulai.date_format' => 'Format jam masuk harus HH:MM.',
            'jam_masuk_selesai.after' => 'Batas jam masuk harus lebih akhir dari jam mulai.',
            'jam_pulang.after' => 'Jam pulang harus lebih akhir dari batas jam masuk.',
            'istirahat_selesai.after' => 'Jam selesai istirahat harus lebih akhir dari jam mulai istirahat.',
            'hari_kerja.*.in' => 'Hari kerja yang dipilih tidak valid.',
        ];
    }
}