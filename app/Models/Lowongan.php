<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LowonganStatus;
use App\Enums\PengajuanStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Lowongan
 *
 * Merepresentasikan lowongan PKL yang dibuka oleh perusahaan beserta kuota,
 * divisi, dan jadwal jam masuk/pulang khusus lowongan tersebut.
 *
 * @property int $id
 * @property int $perusahaan_id
 * @property int|null $work_unit_id
 * @property string $posisi
 * @property string $divisi
 * @property string $mode_kerja
 * @property string|null $lokasi
 * @property string|null $deskripsi
 * @property array<int, string>|null $tugas
 * @property array<int, string>|null $kualifikasi
 * @property array<int, string>|null $kompetensi
 * @property array<int, array{pertanyaan: string, tipe: string, opsi?: list<string>}>|null $pertanyaan
 * @property int $kuota
 * @property array<int, string>|null $dokumen
 * @property array<int, string>|null $fasilitas
 * @property string $jam_masuk_mulai
 * @property string $jam_masuk_selesai
 * @property string $jam_pulang
 * @property Carbon|null $tanggal_mulai
 * @property Carbon|null $tanggal_selesai
 * @property bool $is_active
 * @property LowonganStatus $status
 */
class Lowongan extends Model
{
    use HasFactory;

    /**
     * Field lowongan yang dibekukan saat lowongan sudah memiliki pelamar atau
     * siswa ditempatkan. Pelamar menyusun lamaran berdasarkan isi field ini,
     * sehingga perubahannya ditolak selama lowongan terkunci.
     *
     * Deskripsi, kuota, tanggal pelaksanaan, dan jam kerja tidak termasuk di
     * sini karena masih dapat disesuaikan perusahaan.
     *
     * @var list<string>
     */
    public const LOCKED_FIELDS = [
        'work_unit_id',
        'posisi',
        'divisi',
        'mode_kerja',
        'lokasi',
        'tugas',
        'kualifikasi',
        'kompetensi',
        'dokumen',
        'fasilitas',
        'pertanyaan',
    ];

    /**
     * Nama field terkunci yang ramah dibaca, dipakai pada pesan kesalahan.
     *
     * @var array<string, string>
     */
    public const LOCKED_FIELD_LABELS = [
        'work_unit_id' => 'unit kerja',
        'posisi' => 'posisi PKL',
        'divisi' => 'departemen',
        'mode_kerja' => 'tempat kerja',
        'lokasi' => 'lokasi PKL',
        'tugas' => 'tugas dan tanggung jawab',
        'kualifikasi' => 'kualifikasi',
        'kompetensi' => 'kompetensi/jurusan',
        'dokumen' => 'dokumen persyaratan',
        'fasilitas' => 'fasilitas',
        'pertanyaan' => 'pertanyaan lowongan',
    ];

    /**
     * Nama tabel di database.
     *
     * @var string
     */
    protected $table = 'lowongans';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'perusahaan_id',
        'work_unit_id',
        'posisi',
        'divisi',
        'mode_kerja',
        'lokasi',
        'deskripsi',
        'tugas',
        'kualifikasi',
        'kompetensi',
        'pertanyaan',
        'kuota',
        'dokumen',
        'fasilitas',
        'jam_masuk_mulai',
        'jam_masuk_selesai',
        'jam_pulang',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_active',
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
            'kuota' => 'integer',
            'tugas' => 'array',
            'kualifikasi' => 'array',
            'kompetensi' => 'array',
            'pertanyaan' => 'array',
            'dokumen' => 'array',
            'fasilitas' => 'array',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_active' => 'boolean',
            'status' => LowonganStatus::class,
        ];
    }

    /**
     * Perusahaan pembuka lowongan ini.
     *
     * @return BelongsTo<Perusahaan, $this>
     */
    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan_id');
    }

    /**
     * Unit kerja yang dipilih saat membuka lowongan ini (bila ada).
     *
     * @return BelongsTo<WorkUnit, $this>
     */
    public function workUnit(): BelongsTo
    {
        return $this->belongsTo(WorkUnit::class, 'work_unit_id');
    }

    /**
     * Penempatan PKL yang berasal dari lowongan ini.
     *
     * @return HasMany<PklPlacement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(PklPlacement::class, 'lowongan_id');
    }

    /**
     * Seluruh pengajuan lamaran siswa pada lowongan ini.
     *
     * @return HasMany<Pengajuan, $this>
     */
    public function pengajuans(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'lowongan_id');
    }

    /**
     * Daftar profil siswa yang diterima dan menjalani PKL pada lowongan ini.
     *
     * @return HasMany<SiswaProfile, $this>
     */
    public function siswaProfiles(): HasMany
    {
        return $this->hasMany(SiswaProfile::class, 'lowongan_id');
    }

    /**
     * Menghitung sisa kuota yang masih tersedia pada lowongan ini.
     */
    public function remainingQuota(): int
    {
        $accepted = $this->pengajuans()
            ->where('status', PengajuanStatus::Diterima->value)
            ->count();

        return max(0, $this->kuota - $accepted);
    }

    /**
     * Menentukan apakah field inti lowongan sudah terkunci dari perubahan.
     *
     * Lowongan terkunci begitu ada pengajuan masuk atau siswa yang ditempatkan,
     * karena pelamar menyusun lamarannya berdasarkan isi lowongan tersebut.
     * Deskripsi dan kuota tetap dapat diubah meski lowongan terkunci.
     */
    public function isLocked(): bool
    {
        return $this->pengajuans()->exists() || $this->siswaProfiles()->exists();
    }

    /**
     * Mengembalikan ringkasan jadwal jam kerja terformat HH:MM.
     *
     * @return array{jam_masuk_mulai: string, jam_masuk_selesai: string, jam_pulang: string}
     */
    public function formattedSchedule(): array
    {
        return [
            'jam_masuk_mulai' => substr((string) $this->jam_masuk_mulai, 0, 5),
            'jam_masuk_selesai' => substr((string) $this->jam_masuk_selesai, 0, 5),
            'jam_pulang' => substr((string) $this->jam_pulang, 0, 5),
        ];
    }
}
