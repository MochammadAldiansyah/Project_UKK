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
 * Validasi pengajuan izin, sakit, atau dispensasi sekolah oleh siswa PKL,
 * termasuk rentang tanggal ketidakhadiran dan lampiran bukti pendukung.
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
     * Aturan validasi input pengajuan ketidakhadiran siswa.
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
                    AttendanceStatus::Izin->value,
                    AttendanceStatus::Sakit->value,
                    AttendanceStatus::Dispensasi->value,
                ]),
            ],
            'tanggal_mulai' => ['nullable', 'date', 'required_with:tanggal_selesai'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'tanggal' => ['nullable', 'date'],
            'keterangan' => ['required', 'string', 'min:10', 'max:500'],
            'lampiran' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx'],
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
            'status.required' => 'Jenis ketidakhadiran wajib dipilih.',
            'status.in' => 'Jenis ketidakhadiran hanya boleh Sakit, Izin, atau Dispensasi Sekolah.',
            'tanggal_mulai.required_with' => 'Tanggal mulai wajib diisi jika tanggal selesai dipilih.',
            'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
            'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'keterangan.required' => 'Alasan atau keterangan wajib diisi.',
            'keterangan.min' => 'Keterangan terlalu singkat, mohon jelaskan minimal 10 karakter.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
            'lampiran.file' => 'Lampiran harus berupa berkas yang valid.',
            'lampiran.max' => 'Ukuran file lampiran maksimal 10 MB.',
            'lampiran.mimes' => 'Format lampiran yang didukung: JPG, JPEG, PNG, WEBP, PDF, DOC, atau DOCX.',
        ];
    }
}
