<?php

declare(strict_types=1);

namespace App\Http\Requests\Perusahaan;

use App\Enums\PengajuanStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class ProcessPengajuanRequest
 *
 * Validasi keputusan perusahaan saat menerima atau menolak pengajuan PKL siswa.
 */
class ProcessPengajuanRequest extends FormRequest
{
    /**
     * Memastikan hanya akun role perusahaan yang dapat memproses pengajuan.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('perusahaan');
    }

    /**
     * Aturan validasi pemrosesan pengajuan PKL.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    PengajuanStatus::Diterima->value,
                    PengajuanStatus::Ditolak->value,
                ]),
            ],
            'catatan_perusahaan' => ['nullable', 'string', 'max:500'],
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
            'status.required' => 'Keputusan status pengajuan wajib dipilih.',
            'status.in' => 'Status keputusan hanya boleh diterima atau ditolak.',
            'catatan_perusahaan.max' => 'Catatan perusahaan maksimal 500 karakter.',
        ];
    }
}
