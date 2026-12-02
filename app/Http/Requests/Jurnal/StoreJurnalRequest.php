<?php

declare(strict_types=1);

namespace App\Http\Requests\Jurnal;

use App\Models\Jurnal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class StoreJurnalRequest
 *
 * Validasi pengisian laporan jurnal harian PKL oleh siswa, termasuk kegiatan,
 * deskripsi, tanggal laporan, dan lampiran bukti pendukung.
 */
class StoreJurnalRequest extends FormRequest
{
    /**
     * Menentukan apakah user berwenang melakukan permintaan ini.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('siswa');
    }

    /**
     * Aturan validasi input laporan jurnal harian.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kegiatan' => ['required', 'string', Rule::in(Jurnal::KEGIATAN_OPTIONS)],
            'deskripsi' => ['required', 'string', 'min:10', 'max:500'],
            'tanggal' => ['nullable', 'date', 'before_or_equal:today'],
            'bukti' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf'],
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
            'kegiatan.required' => 'Kegiatan wajib dipilih.',
            'kegiatan.in' => 'Pilihan kegiatan tidak valid.',
            'deskripsi.required' => 'Deskripsi kegiatan wajib diisi.',
            'deskripsi.min' => 'Deskripsi terlalu singkat, mohon jelaskan minimal 10 karakter.',
            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',
            'tanggal.date' => 'Format tanggal laporan tidak valid.',
            'tanggal.before_or_equal' => 'Tanggal laporan tidak boleh melebihi hari ini.',
            'bukti.file' => 'Lampiran harus berupa berkas yang valid.',
            'bukti.max' => 'Ukuran file lampiran maksimal 10 MB.',
            'bukti.mimes' => 'Format lampiran yang didukung: JPG, JPEG, PNG, WEBP, atau PDF.',
        ];
    }
}
