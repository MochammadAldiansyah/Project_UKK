<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $nama
 * @property string|null $logo
 * @property string|null $industri
 * @property string|null $alamat
 * @property string|null $kota
 * @property string|null $provinsi
 * @property string|null $kode_pos
 * @property string|null $telepon
 * @property string|null $email
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string|null $deskripsi
 * @property string|null $didirikan
 * @property string|null $ukuran
 * @property string|null $situs
 * @property string|null $pj_nama
 * @property string|null $pj_jabatan
 * @property string|null $pj_hp
 * @property string|null $pj_email
 * @property string|null $nib
 * @property string|null $bentuk_usaha
 * @property string|null $dokumen_nib
 * @property VerificationStatus $status_verifikasi
 * @property \Illuminate\Support\Carbon|null $verified_at
 * @property string|null $catatan_verifikasi
 * @property string $jam_masuk_mulai
 * @property string $jam_masuk_selesai
 * @property string $jam_pulang
 * @property string|null $istirahat_mulai
 * @property string|null $istirahat_selesai
 * @property array<int, string>|null $hari_kerja
 * @property bool $is_default
 */
class Perusahaan extends Model
{
    use HasFactory;

    /**
     * @var string
     */
    protected $table = 'perusahaans';

    // String karena PHP tidak mengizinkan Enum::Case->value di properti.
    protected $attributes = [
        'status_verifikasi' => 'belum',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nama',
        'logo',
        'industri',
        'alamat',
        'kota',
        'provinsi',
        'kode_pos',
        'telepon',
        'email',
        'latitude',
        'longitude',
        'deskripsi',
        'didirikan',
        'ukuran',
        'situs',
        'pj_nama',
        'pj_jabatan',
        'pj_hp',
        'pj_email',
        'nib',
        'bentuk_usaha',
        'dokumen_nib',
        'status_verifikasi',
        'verified_at',
        'catatan_verifikasi',
        'jam_masuk_mulai',
        'jam_masuk_selesai',
        'jam_pulang',
        'istirahat_mulai',
        'istirahat_selesai',
        'hari_kerja',
        'is_default',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hari_kerja' => 'array',
            'is_default' => 'boolean',
            'status_verifikasi' => VerificationStatus::class,
            'verified_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<SiswaProfile, $this>
     */
    public function siswaProfiles(): HasMany
    {
        return $this->hasMany(SiswaProfile::class, 'perusahaan_id');
    }

    /**
     * @return HasMany<WorkUnit, $this>
     */
    public function workUnits(): HasMany
    {
        return $this->hasMany(WorkUnit::class, 'perusahaan_id');
    }

    /**
     * @return HasMany<PklPlacement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(PklPlacement::class, 'perusahaan_id');
    }

    /**
     * @return HasMany<Absensi, $this>
     */
    public function absensis(): HasMany
    {
        return $this->hasMany(Absensi::class, 'perusahaan_id');
    }

    /**
     * @return HasMany<HariLibur, $this>
     */
    public function hariLiburs(): HasMany
    {
        return $this->hasMany(HariLibur::class, 'perusahaan_id');
    }

    /**
     * @return HasMany<Lowongan, $this>
     */
    public function lowongans(): HasMany
    {
        return $this->hasMany(Lowongan::class, 'perusahaan_id');
    }

    /**
     * @return HasMany<Pengajuan, $this>
     */
    public function pengajuans(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'perusahaan_id');
    }

    public function jamMasukMulaiFormatted(): string
    {
        return substr((string) $this->jam_masuk_mulai, 0, 5);
    }

    public function jamMasukSelesaiFormatted(): string
    {
        return substr((string) $this->jam_masuk_selesai, 0, 5);
    }

    public function jamPulangFormatted(): string
    {
        return substr((string) $this->jam_pulang, 0, 5);
    }

    public function logoUrl(): ?string
    {
        return $this->logo !== null && trim($this->logo) !== ''
            ? asset('storage/' . ltrim($this->logo, '/'))
            : null;
    }

    // Baris lama bisa null di DB; tanpa fallback tampilan memanggil method pada null.
    public function statusVerifikasi(): VerificationStatus
    {
        return $this->status_verifikasi ?? VerificationStatus::Belum;
    }

    public function dokumenNibUrl(): ?string
    {
        return $this->dokumen_nib !== null && trim($this->dokumen_nib) !== ''
            ? asset('storage/' . ltrim($this->dokumen_nib, '/'))
            : null;
    }

    public function alamatLengkap(): string
    {
        return collect([$this->alamat, $this->kota, $this->provinsi])
            ->map(fn (?string $bagian): string => trim((string) $bagian))
            ->filter(fn (string $bagian): bool => $bagian !== '')
            ->implode(', ');
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    public function koordinat(): ?array
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        return [(float) $this->latitude, (float) $this->longitude];
    }

    public function istirahatMulaiFormatted(): ?string
    {
        return $this->istirahat_mulai !== null ? substr((string) $this->istirahat_mulai, 0, 5) : null;
    }

    public function istirahatSelesaiFormatted(): ?string
    {
        return $this->istirahat_selesai !== null ? substr((string) $this->istirahat_selesai, 0, 5) : null;
    }

    /**
     * @return list<string>
     */
    // Bawaan Senin–Jumat saat kolom kosong agar jadwal tetap wajar.
    public function hariKerja(): array
    {
        return ! empty($this->hari_kerja) ? array_values($this->hari_kerja) : self::HARI_KERJA_DEFAULT;
    }

    /**
     * @var list<string>
     */
    public const HARI_KERJA_DEFAULT = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

    /**
     * @var list<string>
     */
    public const HARI_KERJA_PILIHAN = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    public function inisial(): string
    {
        $initials = collect(explode(' ', (string) $this->nama))
            ->filter(fn (string $part): bool => $part !== '')
            ->reject(fn (string $part): bool => in_array(mb_strtoupper($part), ['PT', 'CV', 'UD'], true))
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'P';
    }
}
