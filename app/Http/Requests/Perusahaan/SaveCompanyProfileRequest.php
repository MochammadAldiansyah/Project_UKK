<?php

declare(strict_types=1);

namespace App\Http\Requests\Perusahaan;

use App\Support\CompanyProfileOptions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class SaveCompanyProfileRequest
 *
 * Validasi pengisian Profil Perusahaan. Halaman dapat menyimpan ketiga kartu
 * sekaligus (pengisian pertama, tombol "Simpan & Lanjut") atau satu kartu saja
 * (tombol pensil pada tampilan ringkas).
 *
 * Karena itu aturan dibagi per bagian dan hanya bagian yang dikirim yang
 * divalidasi, lewat isian `bagian`. Dengan cara ini kartu yang tidak sedang
 * diedit tidak pernah ikut tervalidasi maupun tertimpa nilai kosong.
 */
class SaveCompanyProfileRequest extends FormRequest
{
    /** Nama isian per bagian kartu. */
    private const BAGIAN = [
        'identitas' => ['logo', 'nama', 'industri', 'deskripsi', 'didirikan', 'ukuran'],
        'kontak' => [
            'alamat', 'kota', 'provinsi', 'kode_pos', 'telepon', 'email',
            'situs', 'latitude', 'longitude',
        ],
        'pj' => ['pj_nama', 'pj_jabatan', 'pj_hp', 'pj_email'],
    ];

    /** Batas unggahan logo dalam kilobyte. */
    private const MAX_KILOBYTE = 10240;

    /**
     * Hanya akun role perusahaan yang boleh menyunting profil perusahaan.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('perusahaan');
    }

    /**
     * Merapikan nilai sebelum divalidasi: email huruf kecil, situs diberi skema,
     * dan teks di-trim agar spasi saja tidak dianggap terisi.
     */
    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['email', 'pj_email'] as $field) {
            if ($this->filled($field)) {
                $data[$field] = mb_strtolower(trim((string) $this->input($field)));
            }
        }

        // Isian kosong sengaja tidak dikembalikan sebagai string kosong:
        // middleware Laravel sudah mengubahnya menjadi null, dan menimpanya
        // dengan '' akan membuat aturan `nullable` (mis. situs website) gagal.
        foreach (['nama', 'deskripsi', 'alamat', 'kota', 'provinsi', 'pj_nama', 'pj_jabatan', 'situs'] as $field) {
            $nilai = $this->input($field);

            if (is_string($nilai)) {
                $data[$field] = trim($nilai);
            }
        }

        // Pengguna sering menulis "perusahaan.co.id" tanpa skema; aturan `url`
        // akan menolaknya, jadi skema ditambahkan otomatis.
        $situs = $data['situs'] ?? null;

        if (is_string($situs) && $situs !== '' && ! preg_match('#^https?://#i', $situs)) {
            $data['situs'] = 'https://' . $situs;
        }

        $this->merge($data);
    }

    /**
     * Aturan validasi untuk bagian yang sedang dikirim.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $semua = $this->semuaAturan();
        $bagian = $this->bagian();

        // "profil" berarti pengisian pertama: ketiga kartu diperiksa sekaligus.
        $field = $bagian === 'profil'
            ? array_merge(...array_values(self::BAGIAN))
            : (self::BAGIAN[$bagian] ?? []);

        return array_intersect_key($semua, array_flip($field));
    }

    /**
     * Bagian kartu yang sedang disimpan.
     */
    public function bagian(): string
    {
        $bagian = (string) $this->input('bagian', 'profil');

        return $bagian === 'profil' ? 'profil' : (isset(self::BAGIAN[$bagian]) ? $bagian : 'profil');
    }

    /**
     * Seluruh aturan per isian, dipakai `rules()` dan service.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    private function semuaAturan(): array
    {
        return [
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . self::MAX_KILOBYTE],

            'nama' => ['required', 'string', 'max:150'],
            'industri' => ['required', 'string', Rule::in(CompanyProfileOptions::industriDatar())],
            'deskripsi' => ['required', 'string', 'max:1000'],
            // Tahun apa pun diterima: yang mengisi adalah perusahaan sendiri, dan
            // perusahaan lama bisa saja berdiri jauh sebelum 1900. Yang dijaga
            // hanya bentuknya berupa 4 digit angka.
            'didirikan' => ['required', 'digits:4'],
            'ukuran' => ['required', 'string', Rule::in(CompanyProfileOptions::UKURAN)],

            'alamat' => ['required', 'string', 'max:500'],
            'kota' => ['required', 'string', 'max:100'],
            'provinsi' => ['required', 'string', 'max:100'],
            'kode_pos' => ['required', 'digits:5'],
            'telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-() ]+$/'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'situs' => ['nullable', 'string', 'url', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],

            'pj_nama' => ['required', 'string', 'max:150'],
            'pj_jabatan' => ['required', 'string', 'max:100'],
            'pj_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-() ]+$/'],
            'pj_email' => ['required', 'string', 'email', 'max:150'],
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
            'logo.image' => 'Logo harus berupa gambar.',
            'logo.mimes' => 'Logo harus berformat JPG, PNG, atau WEBP.',
            'logo.max' => 'Ukuran logo maksimal 10 MB.',

            'nama.required' => 'Nama perusahaan wajib diisi.',
            'industri.required' => 'Bidang industri wajib dipilih.',
            'industri.in' => 'Bidang industri yang dipilih tidak tersedia.',
            'deskripsi.required' => 'Deskripsi perusahaan wajib diisi.',
            'didirikan.required' => 'Tahun didirikan wajib diisi.',
            'didirikan.digits' => 'Tahun didirikan harus 4 digit angka.',
            'ukuran.required' => 'Ukuran perusahaan wajib dipilih.',
            'ukuran.in' => 'Ukuran perusahaan yang dipilih tidak tersedia.',

            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'kota.required' => 'Kota wajib diisi.',
            'provinsi.required' => 'Provinsi wajib diisi.',
            'kode_pos.required' => 'Kode pos wajib diisi.',
            'kode_pos.digits' => 'Kode pos harus 5 digit angka.',
            'telepon.required' => 'Nomor telepon wajib diisi.',
            'telepon.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'email.required' => 'Email perusahaan wajib diisi.',
            'email.email' => 'Format email perusahaan tidak valid.',
            'situs.url' => 'Link situs website tidak valid.',
            'latitude.numeric' => 'Titik lokasi tidak valid.',
            'longitude.numeric' => 'Titik lokasi tidak valid.',

            'pj_nama.required' => 'Nama penanggung jawab wajib diisi.',
            'pj_jabatan.required' => 'Jabatan penanggung jawab wajib diisi.',
            'pj_hp.required' => 'Nomor HP penanggung jawab wajib diisi.',
            'pj_hp.regex' => 'Nomor HP penanggung jawab hanya boleh berisi angka.',
            'pj_email.required' => 'Email penanggung jawab wajib diisi.',
            'pj_email.email' => 'Format email penanggung jawab tidak valid.',
        ];
    }

    /**
     * Nama atribut yang dipakai pada pesan galat bawaan.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'logo' => 'logo perusahaan',
            'pj_hp' => 'nomor HP penanggung jawab',
            'pj_email' => 'email penanggung jawab',
            'pj_nama' => 'nama penanggung jawab',
            'pj_jabatan' => 'jabatan penanggung jawab',
        ];
    }
}