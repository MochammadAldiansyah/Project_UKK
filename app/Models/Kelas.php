<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Kelas
 *
 * Data satu kelas PKL: tingkat, deskripsi, kata sandi awal akun siswa, dan
 * wali kelas yang sekaligus menjadi akun role `pembimbing`.
 *
 * Kelas dihubungkan ke siswa lewat nama kelas pada `siswa_profiles.kelas`,
 * mengikuti cara aplikasi selama ini menandai kelas siswa. Relasi
 * `siswaProfiles()` memakai kunci itu supaya jumlah siswa per kelas tetap
 * terbaca tanpa mengubah struktur tabel siswa.
 */
class Kelas extends Model
{
    use HasFactory;

    /** Pilihan tingkat kelas, dipakai form dan validasi. */
    public const TINGKAT = ['Tingkat X', 'Tingkat XI', 'Tingkat XII'];

    /**
     * Nama tabel di database.
     *
     * @var string
     */
    protected $table = 'kelas';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'deskripsi',
        'tingkat',
        'kata_sandi',
        'wali_nama',
        'wali_hp',
        'wali_email',
        'wali_user_id',
    ];

    /**
     * Kata sandi awal tidak ikut terkirim pada respons JSON massal; halaman
     * detail menampilkannya lewat `sandiAwal()`.
     *
     * @var list<string>
     */
    protected $hidden = [
        'kata_sandi',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * Kata sandi awal disimpan terenkripsi, bukan di-hash: nilainya harus bisa
     * ditampilkan kembali kepada sekolah untuk diteruskan ke siswa, sedangkan
     * hash tidak bisa dibalikkan. Terenkripsi dengan APP_KEY, jadi isinya tetap
     * tidak terbaca dari basis data saja.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kata_sandi' => 'encrypted',
        ];
    }

    /**
     * Kata sandi awal kelas ini, untuk ditampilkan di modal detail.
     *
     * Nilai yang tidak bisa dibaca (mis. kelas lama yang sandinya masih tersimpan
     * sebagai hash sebelum kolom ini memakai enkripsi) menghasilkan null, bukan
     * error — halaman detailnya tetap terbuka dan hanya menampilkan "Belum
     * ditetapkan". Sandi seperti itu memang sudah tidak bisa dipulihkan, jadi
     * sekolah cukup menetapkan ulang lewat form.
     */
    public function sandiAwal(): ?string
    {
        try {
            $sandi = $this->kata_sandi;
        } catch (DecryptException) {
            return null;
        }

        return is_string($sandi) && $sandi !== '' ? $sandi : null;
    }

    /**
     * Akun pembimbing (wali kelas) yang terhubung ke kelas ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function wali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'wali_user_id');
    }

    /**
     * Profil siswa yang berada di kelas ini, dicocokkan lewat nama kelas.
     *
     * @return HasMany<SiswaProfile, $this>
     */
    public function siswaProfiles(): HasMany
    {
        return $this->hasMany(SiswaProfile::class, 'kelas', 'nama');
    }
}