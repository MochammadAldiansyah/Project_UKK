<?php

declare(strict_types=1);

namespace App\Http\Requests\Siswa;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class UpdateStudentProfileRequest
 *
 * Validasi penyimpanan halaman Profil Siswa: foto profil, nomor HP, alamat,
 * email, CV, dan tautan portofolio.
 *
 * Data akademik (NISN, kelas, sekolah, kompetensi, pembimbing) tidak divalidasi
 * karena memang tidak boleh diubah siswa — berasal dari sekolah.
 */
class UpdateStudentProfileRequest extends FormRequest
{
    /**
     * Memastikan hanya akun role siswa yang dapat mengubah profil siswa.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('siswa');
    }

    /**
     * Batas ukuran berkas dalam kilobita.
     */
    private const MAX_KILOBYTES = 10240;

    /**
     * Merapikan input sebelum divalidasi: email dihuruf-kecilkan dan nomor HP
     * dibuang spasinya di awal/akhir. Dengan begitu siswa tidak ditolak hanya
     * karena mengetik huruf besar pada email.
     */
    protected function prepareForValidation(): void
    {
        $rapi = [];

        if (is_string($this->input('email'))) {
            $rapi['email'] = mb_strtolower(trim((string) $this->input('email')));
        }

        foreach (['no_hp', 'portofolio'] as $field) {
            if (is_string($this->input($field))) {
                $rapi[$field] = trim((string) $this->input($field));
            }
        }

        // Tautan portofolio sering ditulis tanpa skema ("portofolio.com").
        // Ditambahkan https:// otomatis agar tidak ditolak aturan `url`.
        if (($rapi['portofolio'] ?? '') !== '' && ! preg_match('~^https?://~i', $rapi['portofolio'])) {
            $rapi['portofolio'] = 'https://' . $rapi['portofolio'];
        }

        if ($rapi !== []) {
            $this->merge($rapi);
        }
    }

    /**
     * Aturan validasi profil siswa.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_KILOBYTES],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                // Email unik di seluruh akun, kecuali akun siswa ini sendiri.
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-() ]+$/'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:'.self::MAX_KILOBYTES],
            'portofolio' => ['nullable', 'string', 'max:255', 'url'],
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
            'foto.image' => 'Foto profil harus berupa gambar.',
            'foto.mimes' => 'Foto profil harus berformat JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto profil maksimal 10 MB.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'no_hp.max' => 'Nomor HP maksimal 20 karakter.',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
            'cv.mimes' => 'Berkas CV harus berformat PDF, DOC, atau DOCX.',
            'cv.max' => 'Ukuran berkas CV maksimal 10 MB.',
            'portofolio.url' => 'Tautan portofolio harus berupa URL yang valid, misalnya https://contoh.com.',
            'portofolio.max' => 'Tautan portofolio maksimal 255 karakter.',
        ];
    }
}