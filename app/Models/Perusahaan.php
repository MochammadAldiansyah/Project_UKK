<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Perusahaan
 *
 * Merepresentasikan data mitra perusahaan tempat siswa melaksanakan PKL,
 * termasuk konfigurasi jam masuk dan jam pulang yang berlaku di perusahaan tersebut.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $nama
 * @property string|null $logo
 * @property string|null $industri
 * @property string|null $alamat
 * @property string|null $deskripsi
 * @property string|null $didirikan
 * @property string|null $ukuran
 * @property string|null $situs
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
     * Nama tabel di database.
     *
     * @var string
     */
    protected $table = 'perusahaans';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nama',
        'logo',
        'industri',
        'alamat',
        'deskripsi',
        'didirikan',
        'ukuran',
        'situs',
        'jam_masuk_mulai',
        'jam_masuk_selesai',
        'jam_pulang',
        'istirahat_mulai',
        'istirahat_selesai',
        'hari_kerja',
        'is_default',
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
            'is_default' => 'boolean',
        ];
    }

    /**
     * Akun user pengelola/HRD perusahaan.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Daftar profil siswa PKL yang ditempatkan di perusahaan ini.
     *
     * @return HasMany<SiswaProfile, $this>
     */
    public function siswaProfiles(): HasMany
    {
        return $this->hasMany(SiswaProfile::class, 'perusahaan_id');
    }

    /**
     * Daftar unit kerja milik perusahaan ini.
     *
     * @return HasMany<WorkUnit, $this>
     */
    public function workUnits(): HasMany
    {
        return $this->hasMany(WorkUnit::class, 'perusahaan_id');
    }

    /**
     * Daftar penempatan PKL siswa pada perusahaan ini.
     *
     * @return HasMany<PklPlacement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(PklPlacement::class, 'perusahaan_id');
    }

    /**
     * Seluruh catatan absensi siswa pada perusahaan ini.
     *
     * @return HasMany<Absensi, $this>
     */
    public function absensis(): HasMany
    {
        return $this->hasMany(Absensi::class, 'perusahaan_id');
    }

    /**
     * Daftar hari libur khusus yang ditetapkan oleh perusahaan ini.
     *
     * @return HasMany<HariLibur, $this>
     */
    public function hariLiburs(): HasMany
    {
        return $this->hasMany(HariLibur::class, 'perusahaan_id');
    }

    /**
     * Daftar lowongan PKL yang dibuka oleh perusahaan ini.
     *
     * @return HasMany<Lowongan, $this>
     */
    public function lowongans(): HasMany
    {
        return $this->hasMany(Lowongan::class, 'perusahaan_id');
    }

    /**
     * Daftar pengajuan lamaran PKL yang masuk ke perusahaan ini.
     *
     * @return HasMany<Pengajuan, $this>
     */
    public function pengajuans(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'perusahaan_id');
    }

    /**
     * Mengambil format jam masuk mulai dalam format HH:MM (contoh: "05:00").
     */
    public function jamMasukMulaiFormatted(): string
    {
        return substr((string) $this->jam_masuk_mulai, 0, 5);
    }

    /**
     * Mengambil format batas akhir jam masuk tepat waktu dalam format HH:MM (contoh: "07:00").
     */
    public function jamMasukSelesaiFormatted(): string
    {
        return substr((string) $this->jam_masuk_selesai, 0, 5);
    }

    /**
     * Mengambil format jam pulang dalam format HH:MM (contoh: "15:00").
     */
    public function jamPulangFormatted(): string
    {
        return substr((string) $this->jam_pulang, 0, 5);
    }

    /**
     * URL logo perusahaan. Mengembalikan null bila perusahaan belum mengunggah logo
     * sehingga tampilan dapat memakai fallback inisial yang sudah disediakan desain.
     */
    public function logoUrl(): ?string
    {
        return $this->logo !== null && trim($this->logo) !== ''
            ? asset('storage/' . ltrim($this->logo, '/'))
            : null;
    }

    /**
     * Mengambil format waktu istirahat dalam HH:MM, atau null bila belum diatur.
     */
    public function istirahatMulaiFormatted(): ?string
    {
        return $this->istirahat_mulai !== null ? substr((string) $this->istirahat_mulai, 0, 5) : null;
    }

    /**
     * Mengambil format waktu selesai istirahat dalam HH:MM, atau null bila belum diatur.
     */
    public function istirahatSelesaiFormatted(): ?string
    {
        return $this->istirahat_selesai !== null ? substr((string) $this->istirahat_selesai, 0, 5) : null;
    }

    /**
     * Daftar hari kerja perusahaan. Bila belum diatur, dipakai Senin–Jumat
     * sebagai bawaan agar jadwal tetap wajar.
     *
     * @return list<string>
     */
    public function hariKerja(): array
    {
        return ! empty($this->hari_kerja) ? array_values($this->hari_kerja) : self::HARI_KERJA_DEFAULT;
    }

    /**
     * Daftar hari kerja yang ditampilkan pada form, selalu tujuh hari penuh.
     *
     * @var list<string>
     */
    public const HARI_KERJA_DEFAULT = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

    /**
     * Seluruh nama hari yang dapat dipilih sebagai hari kerja.
     *
     * @var list<string>
     */
    public const HARI_KERJA_PILIHAN = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /**
     * Membentuk maksimal dua inisial huruf kapital dari nama perusahaan,
     * dipakai sebagai fallback logo pada seluruh tampilan.
     */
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
