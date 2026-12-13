<?php

declare(strict_types=1);

namespace App\Http\Requests\Perusahaan;

use App\Http\Requests\Concerns\HasWorkHoursRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class UpdateJamKerjaRequest
 *
 * Validasi pembaruan jadwal jam masuk dan jam pulang default perusahaan.
 */
class UpdateJamKerjaRequest extends FormRequest
{
    use HasWorkHoursRules;

    /**
     * Memastikan hanya akun role perusahaan yang dapat mengubah jam kerja perusahaan.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('perusahaan');
    }

    /**
     * Menormalkan nilai waktu dari input HTML (HH:MM atau HH:MM:SS) ke HH:MM.
     */
    protected function prepareForValidation(): void
    {
        $this->normalizeWorkHourInput();
    }

    /**
     * Aturan validasi pembaruan jadwal jam kerja perusahaan.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge($this->workHoursRules(true), [
            'istirahat_mulai' => ['nullable', 'date_format:H:i'],
            'istirahat_selesai' => ['nullable', 'date_format:H:i', 'after:istirahat_mulai'],
            'hari_kerja' => ['nullable', 'array'],
            'hari_kerja.*' => ['string', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu,Minggu'],
        ]);
    }

    /**
     * Pesan validasi kustom dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->workHoursMessages(), [
            'istirahat_mulai.date_format' => 'Format jam mulai istirahat harus HH:MM.',
            'istirahat_selesai.after' => 'Jam selesai istirahat harus lebih akhir dari jam mulai istirahat.',
            'hari_kerja.*.in' => 'Hari kerja yang dipilih tidak valid.',
        ]);
    }
}
