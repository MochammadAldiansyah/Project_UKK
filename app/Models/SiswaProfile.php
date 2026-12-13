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
     * Persentase kelengkapan profil siswa, dihitung dari field yang wajib
     * terisi sebelum siswa dapat mengajukan PKL.
     *
     * Dipakai dashboard untuk menampilkan progress "Kelengkapan Profil" tanpa
     * memerlukan kolom tersimpan: nilainya selalu ikut data terkini.
     */
    public function completenessPercent(): int
    {
        $fields = ['nisn', 'kelas', 'sekolah', 'no_hp', 'pembimbing_sekolah'];
        $terisi = collect($fields)->filter(
            fn (string $field): bool => trim((string) $this->{$field}) !== ''
        )->count();

        return (int) round(($terisi / count($fields)) * 100);
    }

    /**
     * Menentukan apakah profil sudah lengkap untuk mengajukan PKL.
     */
    public function isComplete(): bool
    {
        return $this->completenessPercent() === 100;
    }
}
