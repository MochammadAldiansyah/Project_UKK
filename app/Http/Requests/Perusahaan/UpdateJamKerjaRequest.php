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
     * Aturan validasi pembaruan jadwal jam kerja perusahaan.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->workHoursRules(true);
    }

    /**
     * Pesan validasi kustom dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->workHoursMessages();
    }
}
