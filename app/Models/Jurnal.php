<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

/**
 * Class Jurnal
 *
 * Merepresentasikan satu laporan jurnal harian PKL yang diisi oleh siswa
 * dan dipantau oleh perusahaan tempat siswa melaksanakan PKL.
 *
 * @property int $id
 * @property int $user_id
 * @property int $perusahaan_id
 * @property Carbon $tanggal
 * @property string $kegiatan
 * @property string $deskripsi
 * @property string|null $bukti_path
 * @property Carbon|null $created_at
 */
class Jurnal extends Model
{
    use HasFactory;

    /**
     * Daftar kegiatan jurnal yang sah.
     *
     * Daftar ini harus selaras dengan pilihan pada modal "Buat Laporan Harian PKL".
     *
     * @var list<string>
     */
    public const KEGIATAN_OPTIONS = [
        'Praktik Kerja',
        'Pengerjaan Proyek/Tugas',
        'Rapat/Koordinasi',
        'Pelatihan',
        'Pengenalan Lingkungan Kerja',
        'Evaluasi dan Monitoring',
    ];

    /**
     * Nama tabel di database.
     *
     * @var string
     */
    protected $table = 'jurnals';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'perusahaan_id',
        'tanggal',
        'kegiatan',
        'deskripsi',
        'bukti_path',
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
        ];
    }

    /**
     * Siswa pemilik laporan jurnal ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Perusahaan tempat laporan jurnal ini dipantau.
     *
     * @return BelongsTo<Perusahaan, $this>
     */
    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan_id');
    }

    /**
     * Mengembalikan tanggal terformat dalam bahasa Indonesia (contoh: "Rabu, 25 November 2026").
     */
    public function formattedTanggal(): string
    {
        return $this->tanggal
            ->copy()
            ->locale('id')
            ->translatedFormat('l, d F Y');
    }

    /**
     * Mengembalikan waktu pengisian (jam:menit) sesuai zona waktu aplikasi.
     */
    public function formattedWaktu(): string
    {
        $timestamp = $this->created_at ?? $this->tanggal;

        return $timestamp
            ->copy()
            ->timezone((string) config('app.timezone', 'Asia/Jakarta'))
            ->format('H:i');
    }

    /**
     * Mengembalikan URL publik lampiran bukti pendukung (atau null jika tidak ada).
     */
    public function buktiUrl(): ?string
    {
        if (empty($this->bukti_path)) {
            return null;
        }

        /** @var FilesystemAdapter $publicDisk */
        $publicDisk = Storage::disk('public');

        return $publicDisk->url($this->bukti_path);
    }
}
