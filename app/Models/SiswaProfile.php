<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class SiswaProfile
 *
 * Menyimpan detail profil akademik siswa PKL (NISN, kelas, sekolah, divisi)
 * serta penempatan perusahaan PKL siswa tersebut.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $perusahaan_id
 * @property int|null $lowongan_id
 * @property string|null $nisn
 * @property string|null $kelas
 * @property string|null $sekolah
 * @property string|null $no_hp
 * @property string|null $alamat
 * @property string|null $cv_path
 * @property string|null $portofolio
 * @property string|null $pembimbing_sekolah
 * @property string|null $pembimbing_sekolah_hp
 * @property string|null $pembimbing_industri
 * @property string|null $pembimbing_industri_hp
 * @property string $divisi
 * @property string|null $jam_masuk_mulai
 * @property string|null $jam_masuk_selesai
 * @property string|null $jam_pulang
 * @property Carbon|null $tanggal_mulai_pkl
 */
class SiswaProfile extends Model
{
    use HasFactory;

    /**
     * Nama tabel di database.
     *
     * @var string
     */
    protected $table = 'siswa_profiles';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'perusahaan_id',
        'lowongan_id',
        'nisn',
        'kelas',
        'sekolah',
        'no_hp',
        'alamat',
        'cv_path',
        'portofolio',
        'pembimbing_sekolah',
        'pembimbing_sekolah_hp',
        'pembimbing_industri',
        'pembimbing_industri_hp',
        'divisi',
        'jam_masuk_mulai',
        'jam_masuk_selesai',
        'jam_pulang',
        'tanggal_mulai_pkl',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai_pkl' => 'date',
        ];
    }

    /**
     * Akun user siswa pemilik profil ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Perusahaan tempat siswa melaksanakan PKL.
     *
     * @return BelongsTo<Perusahaan, $this>
     */
    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan_id');
    }

    /**
     * Lowongan PKL tempat siswa diterima (jika ada).
     *
     * @return BelongsTo<Lowongan, $this>
     */
    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(Lowongan::class, 'lowongan_id');
    }

    /**
     * URL berkas CV yang diunggah siswa. Null bila belum ada, sehingga tampilan
     * menampilkan area unggah, bukan tombol "Lihat".
     */
    public function cvUrl(): ?string
    {
        return $this->cv_path !== null && trim((string) $this->cv_path) !== ''
            ? asset('storage/' . ltrim((string) $this->cv_path, '/'))
            : null;
    }

    /**
     * Nama berkas CV tanpa folder penyimpanan, dipakai sebagai label tautan.
     */
    public function cvFilename(): ?string
    {
        return $this->cv_path !== null && trim((string) $this->cv_path) !== ''
            ? basename((string) $this->cv_path)
            : null;
    }

    /**
     * Tautan portofolio yang diisi siswa. Null bila masih kosong.
     */
    public function portofolioUrl(): ?string
    {
        return $this->portofolio !== null && trim((string) $this->portofolio) !== ''
            ? $this->portofolio
            : null;
    }
}
