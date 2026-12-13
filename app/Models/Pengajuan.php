<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PengajuanStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Class Pengajuan
 *
 * Merepresentasikan pengajuan PKL seorang siswa ke sebuah lowongan perusahaan.
 *
 * @property int $id
 * @property int $user_id
 * @property int $lowongan_id
 * @property int $perusahaan_id
 * @property PengajuanStatus $status
 * @property string|null $catatan_siswa
 * @property array<int, mixed>|null $jawaban
 * @property string|null $catatan_perusahaan
 * @property Carbon|null $diproses_pada
 */
class Pengajuan extends Model
{
    use HasFactory;

    /**
     * Nama tabel di database.
     *
     * @var string
     */
    protected $table = 'pengajuans';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'lowongan_id',
        'perusahaan_id',
        'status',
        'catatan_siswa',
        'jawaban',
        'catatan_perusahaan',
        'diproses_pada',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PengajuanStatus::class,
            'jawaban' => 'array',
            'diproses_pada' => 'datetime',
        ];
    }

    /**
     * Siswa yang mengajukan lamaran PKL.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Lowongan tujuan pengajuan PKL.
     *
     * @return BelongsTo<Lowongan, $this>
     */
    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(Lowongan::class, 'lowongan_id');
    }

    /**
     * Perusahaan pemilik lowongan tujuan.
     *
     * @return BelongsTo<Perusahaan, $this>
     */
    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan_id');
    }

    /**
     * Penempatan PKL yang dihasilkan bila pengajuan ini diterima.
     *
     * @return HasOne<PklPlacement, $this>
     */
    public function placement(): HasOne
    {
        return $this->hasOne(PklPlacement::class, 'pengajuan_id');
    }
}
