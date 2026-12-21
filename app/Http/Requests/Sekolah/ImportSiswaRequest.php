<?php

declare(strict_types=1);

namespace App\Http\Requests\Sekolah;

use App\Services\SekolahSiswaImportService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class ImportSiswaRequest
 *
 * Validasi berkas yang diunggah pada tombol "Tambah Siswa (File Excel)" di
 * halaman Detail Kelas.
 *
 * Isi berkas tidak divalidasi di sini — itu tugas `SekolahSiswaImportService`
 * yang memeriksa tiap baris dan mengembalikan hasilnya untuk ditampilkan. Di
 * sini hanya berkasnya sendiri yang diperiksa: ada, formatnya didukung, dan
 * ukurannya wajar.
 */
class ImportSiswaRequest extends FormRequest
{
    /**
     * Hanya akun role sekolah yang boleh mengimpor siswa.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('sekolah');
    }

    /**
     * Aturan validasi berkas.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'berkas' => [
                'required',
                'file',
                // CSV tidak dapat diandalkan lewat `mimes`: MIME-nya sering
                // terbaca `text/plain` sehingga `guessExtension()` menghasilkan
                // `txt`, bukan `csv`. Ekstensinya yang diperiksa, lalu tipe
                // isinya dibatasi lewat daftar MIME yang benar-benar dipakai
                // kedua format ini.
                'extensions:' . implode(',', SekolahSiswaImportService::EKSTENSI),
                'mimetypes:' . implode(',', [
                    'text/csv',
                    'text/plain',
                    'application/csv',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'application/zip',
                ]),
                'max:' . SekolahSiswaImportService::MAX_KILOBITA,
            ],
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
            'berkas.required' => 'Pilih berkas data siswa yang akan diimpor.',
            'berkas.file' => 'Berkas tidak dapat dibaca.',
            'berkas.extensions' => 'Format berkas harus CSV atau XLSX.',
            'berkas.mimetypes' => 'Isi berkas tidak dikenali sebagai CSV atau XLSX.',
            'berkas.max' => 'Ukuran berkas maksimal 5 MB.',
        ];
    }
}