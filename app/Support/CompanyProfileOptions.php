<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Class CompanyProfileOptions
 *
 * Daftar pilihan statis pada halaman Profil Perusahaan: bidang industri
 * (berkelompok), ukuran perusahaan, dan bentuk usaha.
 *
 * Disimpan sebagai konstanta — bukan tabel database — karena isinya tidak
 * pernah berubah per perusahaan dan cukup dipakai sebagai sumber nilai untuk
 * dropdown serta validasi `in:`. Dengan satu sumber, opsi di form dan opsi yang
 * diterima backend tidak mungkin berbeda.
 */
final class CompanyProfileOptions
{
    /**
     * Bidang industri berkelompok. Urutan grup & label mengikuti desain.
     *
     * @var array<string, list<string>>
     */
    public const INDUSTRI = [
        'Teknologi dan Digital' => [
            'Teknologi Informasi',
            'Software dan Pengembangan Aplikasi',
            'Telekomunikasi',
        ],
        'Industri dan Teknik' => [
            'Manufaktur dan Produksi',
            'Otomotif dan Komponen Kendaraan',
            'Perkapalan dan Maritim',
            'Penerbangan dan Dirgantara',
            'Alat Berat dan Permesinan',
            'Konstruksi dan Infrastruktur',
            'Kelistrikan dan Elektronika Industri',
            'Kimia dan Petrokimia',
            'Minyak Gas dan Energi',
            'Pertambangan dan Mineral',
        ],
        'Transportasi dan Logistik' => [
            'Transportasi dan Angkutan',
            'Logistik dan Pergudangan',
            'Pelabuhan dan Kepelabuhanan',
        ],
        'Bisnis dan Jasa' => [
            'Perdagangan dan Distribusi',
            'Retail dan E-Commerce',
            'Keuangan dan Perbankan',
            'Konsultan dan Jasa Professional',
            'Administrasi dan Manajemen Bisnis',
        ],
        'Industri Kreatif dan Media' => [
            'Desain dan Industri Kreatif',
            'Media dan Penyiaran',
            'Periklanan dan Pemasaran',
        ],
        'Sektor Lainnya' => [
            'Pendidikan dan Pelatihan',
            'Kesehatan dan Farmasi',
            'Pariwisata dan Perhotelan',
            'Kuliner dan Makanan & Minuman',
            'Pertanian dan Perkebunan',
            'Perikanan dan Kelautan',
            'Kehutanan',
            'Properti dan Real Estate',
            'Pemerintahan dan Pelayanan Publik',
            'Lainnya',
        ],
    ];

    /**
     * Rentang jumlah karyawan.
     *
     * @var list<string>
     */
    public const UKURAN = [
        '1-10',
        '11-50',
        '51-200',
        '201-500',
        '501-1.000',
        '1.001-5.000',
        '5.001-10.000',
        '10.000+',
    ];

    /**
     * Bentuk badan usaha yang diakui pada dokumen NIB.
     *
     * @var list<string>
     */
    public const BENTUK_USAHA = [
        'Usaha Perseorangan (UD)',
        'Firma',
        'Persekutuan Komanditer (CV)',
        'Perseroan Terbatas (PT)',
        'Koperasi',
    ];

    /**
     * Seluruh bidang industri sebagai satu daftar datar. Dipakai aturan validasi
     * `in:` karena nilai tersimpan berupa nama industrinya, bukan nama grupnya.
     *
     * @return list<string>
     */
    public static function industriDatar(): array
    {
        return array_merge(...array_values(self::INDUSTRI));
    }
}