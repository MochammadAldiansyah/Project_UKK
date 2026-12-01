<?php

declare(strict_types=1);

namespace App\Http\Requests\Attendance;

use App\Enums\AttendanceStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class StoreLeaveRequest
 *
 * Validasi pengajuan izin atau sakit oleh siswa PKL.
 */
class StoreLeaveRequest extends FormRequest
{
    /**
     * Menentukan apakah user berwenang melakukan permintaan ini.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('siswa');
    }

    /**
     * Aturan validasi input pengajuan izin/sakit.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([AttendanceStatus::Izin->value, AttendanceStatus::Sakit->value]),
            ],
            'keterangan' => ['required', 'string', 'min:3', 'max:500'],
            'tanggal' => ['nullable', 'date'],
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
            'status.required' => 'Jenis keterangan (Izin atau Sakit) wajib dipilih.',
            'status.in' => 'Jenis keterangan hanya boleh Izin atau Sakit.',
            'keterangan.required' => 'Alasan atau keterangan wajib diisi.',
            'keterangan.min' => 'Keterangan minimal berisi 3 karakter.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
            'tanggal.date' => 'Format tanggal tidak valid.',
        ];
    }
}
