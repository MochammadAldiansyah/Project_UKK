<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class HariLibur
 *
 * Merepresentasikan daftar tanggal merah nasional maupun hari libur khusus perusahaan
 * yang otomatis dikecualikan dari kewajiban absensi dan pencatatan Alpha.
 *
 * @property int $id
 * @property int|null $perusahaan_id
 * @property Carbon $tanggal
 * @property string $keterangan
 */
class HariLibur extends Model
{
    use HasFactory;

    /**
     * Nama tabel di database.
     *
     * @var string
     */
    protected $table = 'hari_liburs';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'perusahaan_id',
        'tanggal',
        'keterangan',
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
     * Perusahaan pemilik hari libur khusus (null jika berlaku secara nasional).
     *
     * @return BelongsTo<Perusahaan, $this>
     */
    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan_id');
    }

    /**
     * Scope query untuk mengambil hari libur nasional atau milik perusahaan tertentu.
     *
     * @param  Builder<HariLibur>  $query
     * @return Builder<HariLibur>
     */
    public function scopeForCompany(Builder $query, ?Perusahaan $company = null): Builder
    {
        return $query->where(function (Builder $scope) use ($company): void {
            $scope->whereNull('perusahaan_id');

            if ($company !== null) {
                $scope->orWhere('perusahaan_id', $company->id);
            }
        });
    }
}
