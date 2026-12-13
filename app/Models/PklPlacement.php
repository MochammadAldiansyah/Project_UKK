<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class PklPlacement
 *
 * Merepresentasikan penempatan PKL seorang siswa yang lahir dari satu pengajuan
 * yang diterima. Penempatan menyimpan snapshot jadwal kerja (hasil salinan dari
 * unit kerja saat diterima) agar perubahan jadwal unit di kemudian hari tidak
 * mengubah jadwal siswa yang sudah berjalan.
 *
 * @property int $id
 * @property int|null $pengajuan_id
 * @property int $user_id
 * @property int $perusahaan_id
 * @property int|null $lowongan_id
 * @property int|null $work_unit_id
 * @property string|null $pembimbing_nama
 * @property string|null $pembimbing_hp
 * @property \Carbon\Carbon|null $tanggal_mulai
 * @property \Carbon\Carbon|null $tanggal_selesai
 * @property string $jam_masuk_mulai
 * @property string $jam_masuk_selesai
 * @property string $jam_pulang
 * @property string|null $istirahat_mulai
 * @property string|null $istirahat_selesai
 * @property array<int, string>|null $hari_kerja
 * @property string $status
 */
class PklPlacement extends Model
{
    use HasFactory;

    /**
     * Status penempatan yang menandakan siswa sedang menjalani PKL.
     */
    public const STATUS_ACTIVE = 'active';

    /**
     * Status penempatan ketika siswa telah menyelesaikan PKL.
     */
    public const STATUS_COMPLETED = 'completed';

    /**
     * Nama tabel di database.
     *
     * @var string
     */
    protected $table = 'pkl_placements';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'pengajuan_id',
        'user_id',
        'perusahaan_id',
        'lowongan_id',
        'work_unit_id',
        'pembimbing_nama',
        'pembimbing_hp',
        'tanggal_mulai',
        'tanggal_selesai',
        'jam_masuk_mulai',
        'jam_masuk_selesai',
        'jam_pulang',
        'istirahat_mulai',
        'istirahat_selesai',
        'hari_kerja',
        'status',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'hari_kerja' => 'array',
        ];
    }

    /**
     * Siswa yang menjalani PKL pada penempatan ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Perusahaan tempat siswa ditempatkan.
     *
     * @return BelongsTo<Perusahaan, $this>
     */
    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan_id');
    }

    /**
     * Lowongan asal penempatan ini.
     *
     * @return BelongsTo<Lowongan, $this>
     */
    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(Lowongan::class, 'lowongan_id');
    }

    /**
     * Unit kerja tempat siswa ditempatkan.
     *
     * @return BelongsTo<WorkUnit, $this>
     */
    public function workUnit(): BelongsTo
    {
        return $this->belongsTo(WorkUnit::class, 'work_unit_id');
    }

    /**
     * Pengajuan yang menghasilkan penempatan ini.
     *
     * @return BelongsTo<Pengajuan, $this>
     */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    /**
     * Riwayat absensi siswa selama penempatan ini.
     *
     * @return HasMany<Absensi, $this>
     */
    public function absensis(): HasMany
    {
        return $this->hasMany(Absensi::class, 'user_id', 'user_id');
    }

    /**
     * Riwayat jurnal siswa selama penempatan ini.
     *
     * @return HasMany<Jurnal, $this>
     */
    public function jurnals(): HasMany
    {
        return $this->hasMany(Jurnal::class, 'user_id', 'user_id');
    }

    /**
     * Ringkasan jadwal kerja hasil snapshot, dalam format HH:MM.
     *
     * @return array{
     *     jam_masuk_mulai: string,
     *     jam_masuk_selesai: string,
     *     jam_pulang: string,
     *     istirahat_mulai: string|null,
     *     istirahat_selesai: string|null,
     *     hari_kerja: list<string>
     * }
     */
    public function formattedSchedule(): array
    {
        return [
            'jam_masuk_mulai' => substr((string) $this->jam_masuk_mulai, 0, 5),
            'jam_masuk_selesai' => substr((string) $this->jam_masuk_selesai, 0, 5),
            'jam_pulang' => substr((string) $this->jam_pulang, 0, 5),
            'istirahat_mulai' => $this->istirahat_mulai !== null ? substr((string) $this->istirahat_mulai, 0, 5) : null,
            'istirahat_selesai' => $this->istirahat_selesai !== null ? substr((string) $this->istirahat_selesai, 0, 5) : null,
            'hari_kerja' => $this->hariKerja(),
        ];
    }

    /**
     * Daftar hari kerja dari snapshot; jatuh kembali ke Senin–Jumat bila kosong.
     *
     * @return list<string>
     */
    public function hariKerja(): array
    {
        return ! empty($this->hari_kerja)
            ? array_values($this->hari_kerja)
            : Perusahaan::HARI_KERJA_DEFAULT;
    }
}
