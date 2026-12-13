<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class WorkUnit
 *
 * Merepresentasikan unit kerja (divisi) milik sebuah perusahaan PKL beserta
 * jadwal kerja dan pembimbing industrinya. Unit kerja dipilih saat perusahaan
 * membuka lowongan, dan jadwalnya disalin menjadi snapshot pada penempatan siswa.
 *
 * @property int $id
 * @property int $perusahaan_id
 * @property string $nama
 * @property string|null $deskripsi
 * @property string|null $pembimbing_nama
 * @property string|null $pembimbing_hp
 * @property string $jam_masuk_mulai
 * @property string $jam_masuk_selesai
 * @property string $jam_pulang
 * @property string|null $istirahat_mulai
 * @property string|null $istirahat_selesai
 * @property array<int, string>|null $hari_kerja
 * @property bool $is_active
 */
class WorkUnit extends Model
{
    use HasFactory;

    /**
     * Nama tabel di database.
     *
     * @var string
     */
    protected $table = 'work_units';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'perusahaan_id',
        'nama',
        'deskripsi',
        'pembimbing_nama',
        'pembimbing_hp',
        'jam_masuk_mulai',
        'jam_masuk_selesai',
        'jam_pulang',
        'istirahat_mulai',
        'istirahat_selesai',
        'hari_kerja',
        'is_active',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hari_kerja' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Perusahaan pemilik unit kerja ini.
     *
     * @return BelongsTo<Perusahaan, $this>
     */
    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan_id');
    }

    /**
     * Lowongan PKL yang dibuka untuk unit kerja ini.
     *
     * @return HasMany<Lowongan, $this>
     */
    public function lowongans(): HasMany
    {
        return $this->hasMany(Lowongan::class, 'work_unit_id');
    }

    /**
     * Penempatan PKL yang memakai unit kerja ini.
     *
     * @return HasMany<PklPlacement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(PklPlacement::class, 'work_unit_id');
    }

    /**
     * Jumlah siswa yang sedang ditempatkan pada unit ini (penempatan aktif),
     * bukan jumlah seluruh pengajuan yang pernah masuk.
     */
    public function activeStudentCount(): int
    {
        return $this->placements()
            ->where('status', PklPlacement::STATUS_ACTIVE)
            ->distinct('user_id')
            ->count('user_id');
    }

    /**
     * Ringkasan jadwal kerja unit dalam format HH:MM, siap dipakai form & tampilan.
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
     * Daftar hari kerja unit; jatuh kembali ke Senin–Jumat bila belum diatur.
     *
     * @return list<string>
     */
    public function hariKerja(): array
    {
        return ! empty($this->hari_kerja)
            ? array_values($this->hari_kerja)
            : Perusahaan::HARI_KERJA_DEFAULT;
    }

    /**
     * Label rentang jam kerja untuk ditampilkan pada kartu/lowongan, mis. "07:00 - 15:00 WIB".
     */
    public function jamKerjaLabel(): string
    {
        return $this->formattedSchedule()['jam_masuk_selesai'] . ' - ' . $this->formattedSchedule()['jam_pulang'] . ' WIB';
    }
}
