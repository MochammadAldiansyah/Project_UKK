<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttendanceStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class Absensi
 *
 * Merepresentasikan satu catatan absensi harian milik seorang siswa PKL pada perusahaan tertentu.
 *
 * @property int $id
 * @property int $user_id
 * @property int $perusahaan_id
 * @property Carbon $tanggal
 * @property AttendanceStatus $status
 * @property string|null $jam_masuk
 * @property string|null $jam_pulang
 * @property bool $is_terlambat
 * @property string|null $keterangan
 * @property string|null $lampiran_path
 */
class Absensi extends Model
{
    use HasFactory;

    /**
     * Nama tabel di database.
     *
     * @var string
     */
    protected $table = 'absensis';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'perusahaan_id',
        'tanggal',
        'status',
        'jam_masuk',
        'jam_pulang',
        'is_terlambat',
        'keterangan',
        'lampiran_path',
    ];

    /**
     * Konversi tipe atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'status' => AttendanceStatus::class,
            'is_terlambat' => 'boolean',
        ];
    }

    /**
     * Siswa pemilik catatan absensi ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Perusahaan tempat absensi dicatat.
     *
     * @return BelongsTo<Perusahaan, $this>
     */
    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan_id');
    }

    /**
     * Mengembalikan tanggal terformat dalam bahasa Indonesia (contoh: "Selasa, 01 Desember 2026").
     */
    public function formattedTanggal(): string
    {
        return $this->tanggal
            ->copy()
            ->locale('id')
            ->translatedFormat('l, d F Y');
    }

    /**
     * Mengembalikan jam masuk dalam format HH:MM (atau null jika belum absen masuk).
     */
    public function formattedJamMasuk(): ?string
    {
        if (empty($this->jam_masuk)) {
            return null;
        }

        return substr((string) $this->jam_masuk, 0, 5);
    }

    /**
     * Mengembalikan jam pulang dalam format HH:MM (atau null jika belum absen pulang).
     */
    public function formattedJamPulang(): ?string
    {
        if (empty($this->jam_pulang)) {
            return null;
        }

        return substr((string) $this->jam_pulang, 0, 5);
    }
}
