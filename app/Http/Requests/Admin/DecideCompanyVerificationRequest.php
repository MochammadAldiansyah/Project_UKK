<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\VerificationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class DecideCompanyVerificationRequest
 *
 * Validasi keputusan admin atas pengajuan verifikasi perusahaan. Alasan
 * penolakan wajib diisi karena ditampilkan kembali kepada perusahaan; alasan
 * pada keputusan "terverifikasi" diabaikan.
 */
class DecideCompanyVerificationRequest extends FormRequest
{
    /**
     * Hanya admin yang boleh memutuskan verifikasi.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('admin');
    }

    /**
     * Merapikan alasan penolakan sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'catatan_verifikasi' => trim((string) $this->input('catatan_verifikasi', '')),
        ]);
    }

    /**
     * Aturan keputusan verifikasi.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([VerificationStatus::Terverifikasi->value, VerificationStatus::Ditolak->value]),
            ],
            'catatan_verifikasi' => ['required_if:status,' . VerificationStatus::Ditolak->value, 'nullable', 'string', 'max:500'],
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
            'status.required' => 'Keputusan verifikasi wajib dipilih.',
            'status.in' => 'Keputusan verifikasi tidak valid.',
            'catatan_verifikasi.required_if' => 'Alasan penolakan wajib diisi.',
            'catatan_verifikasi.max' => 'Alasan penolakan maksimal 500 karakter.',
        ];
    }
}