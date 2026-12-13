<?php

declare(strict_types=1);

namespace App\Http\Requests\Perusahaan;

use App\Support\CompanyProfileOptions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class SubmitCompanyVerificationRequest
 *
 * Validasi pengajuan verifikasi perusahaan (Nomor NIB, Bentuk Usaha, dan
 * dokumen NIB). Nomor NIB wajib unik lintas perusahaan karena satu NIB hanya
 * mewakili satu badan usaha.
 *
 * Pemakaian ulang: form yang sama dipakai pada kartu langkah 2 dan pada modal
 * "Ajukan Ulang" setelah penolakan, sehingga aturan cukup ditulis sekali.
 */
class SubmitCompanyVerificationRequest extends FormRequest
{
    /** Batas unggahan dokumen NIB dalam kilobyte (10 MB sesuai desain). */
    public const MAX_KILOBYTE = 10240;

    /**
     * Hanya akun role perusahaan yang boleh mengajukan verifikasi.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('perusahaan');
    }

    /**
     * Membuang spasi pada NIB: nomor ini sering ditempel dengan spasi/titik
     * dari dokumen OSS, padahal yang disimpan hanya 13 digit.
     */
    protected function prepareForValidation(): void
    {
        $nib = preg_replace('/\D+/', '', (string) $this->input('nib', ''));

        $this->merge(['nib' => $nib]);
    }

    /**
     * Aturan pengajuan verifikasi.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $perusahaanId = $this->user()?->perusahaan?->id;

        return [
            'nib' => [
                'required',
                'digits:13',
                Rule::unique('perusahaans', 'nib')->ignore($perusahaanId),
            ],
            'bentuk_usaha' => ['required', 'string', Rule::in(CompanyProfileOptions::BENTUK_USAHA)],
            // Dokumen hanya wajib bila belum pernah diunggah. Pengajuan ulang
            // boleh memakai dokumen lama yang masih tersimpan.
            'dokumen_nib' => array_filter([
                $this->user()?->perusahaan?->dokumen_nib ? 'nullable' : 'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:' . self::MAX_KILOBYTE,
            ]),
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
            'nib.required' => 'Nomor NIB wajib diisi.',
            'nib.digits' => 'Nomor NIB harus 13 digit angka.',
            'nib.unique' => 'Nomor NIB ini sudah terdaftar pada perusahaan lain.',
            'bentuk_usaha.required' => 'Bentuk usaha wajib dipilih.',
            'bentuk_usaha.in' => 'Bentuk usaha yang dipilih tidak tersedia.',
            'dokumen_nib.required' => 'Dokumen NIB wajib diunggah.',
            'dokumen_nib.mimes' => 'Dokumen NIB harus berformat PDF, JPG, atau PNG.',
            'dokumen_nib.max' => 'Ukuran dokumen NIB maksimal 10 MB.',
        ];
    }
}