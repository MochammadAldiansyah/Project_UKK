<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Class WilayahIndonesia
 *
 * Daftar provinsi dan saran kota untuk form Kontak Dan Alamat.
 *
 * Provinsi memakai daftar lengkap 38 provinsi sehingga dapat dipakai sebagai
 * pilihan dropdown. Kota hanya berupa **saran** untuk mempercepat pengisian:
 * isian kota tetap menerima teks bebas, karena daftar kota/kabupaten seluruh
 * Indonesia sangat panjang dan perusahaan di kota kecil harus tetap bisa
 * menyimpan profilnya.
 */
final class WilayahIndonesia
{
    /**
     * 38 provinsi Indonesia, urut abjad.
     *
     * @var list<string>
     */
    public const PROVINSI = [
        'Aceh',
        'Bali',
        'Banten',
        'Bengkulu',
        'DI Yogyakarta',
        'DKI Jakarta',
        'Gorontalo',
        'Jambi',
        'Jawa Barat',
        'Jawa Tengah',
        'Jawa Timur',
        'Kalimantan Barat',
        'Kalimantan Selatan',
        'Kalimantan Tengah',
        'Kalimantan Timur',
        'Kalimantan Utara',
        'Kepulauan Bangka Belitung',
        'Kepulauan Riau',
        'Lampung',
        'Maluku',
        'Maluku Utara',
        'Nusa Tenggara Barat',
        'Nusa Tenggara Timur',
        'Papua',
        'Papua Barat',
        'Papua Barat Daya',
        'Papua Pegunungan',
        'Papua Selatan',
        'Papua Tengah',
        'Riau',
        'Sulawesi Barat',
        'Sulawesi Selatan',
        'Sulawesi Tengah',
        'Sulawesi Tenggara',
        'Sulawesi Utara',
        'Sumatera Barat',
        'Sumatera Selatan',
        'Sumatera Utara',
    ];

    /**
     * Saran kota per provinsi. Bukan daftar resmi lengkap, hanya nama kota yang
     * paling sering dipakai agar pengisian lebih cepat.
     *
     * @var array<string, list<string>>
     */
    public const KOTA = [
        'Aceh' => ['Banda Aceh', 'Langsa', 'Lhokseumawe', 'Meulaboh', 'Sabang'],
        'Bali' => ['Denpasar', 'Singaraja', 'Tabanan', 'Ubud'],
        'Banten' => ['Cilegon', 'Serang', 'Tangerang', 'Tangerang Selatan'],
        'Bengkulu' => ['Bengkulu'],
        'DI Yogyakarta' => ['Bantul', 'Sleman', 'Wates', 'Yogyakarta'],
        'DKI Jakarta' => ['Jakarta Barat', 'Jakarta Pusat', 'Jakarta Selatan', 'Jakarta Timur', 'Jakarta Utara'],
        'Gorontalo' => ['Gorontalo'],
        'Jambi' => ['Jambi', 'Sungai Penuh'],
        'Jawa Barat' => ['Bandung', 'Banjar', 'Bekasi', 'Bogor', 'Cimahi', 'Cirebon', 'Depok', 'Sukabumi', 'Tasikmalaya'],
        'Jawa Tengah' => ['Magelang', 'Pekalongan', 'Salatiga', 'Semarang', 'Surakarta', 'Tegal'],
        'Jawa Timur' => ['Batu', 'Blitar', 'Gresik', 'Kediri', 'Madiun', 'Malang', 'Mojokerto', 'Pasuruan', 'Probolinggo', 'Sidoarjo', 'Surabaya'],
        'Kalimantan Barat' => ['Pontianak', 'Singkawang'],
        'Kalimantan Selatan' => ['Banjarbaru', 'Banjarmasin'],
        'Kalimantan Tengah' => ['Palangka Raya'],
        'Kalimantan Timur' => ['Balikpapan', 'Bontang', 'Samarinda'],
        'Kalimantan Utara' => ['Tarakan'],
        'Kepulauan Bangka Belitung' => ['Pangkalpinang'],
        'Kepulauan Riau' => ['Batam', 'Tanjungpinang'],
        'Lampung' => ['Bandar Lampung', 'Metro'],
        'Maluku' => ['Ambon', 'Tual'],
        'Maluku Utara' => ['Ternate', 'Tidore'],
        'Nusa Tenggara Barat' => ['Bima', 'Mataram'],
        'Nusa Tenggara Timur' => ['Kupang', 'Maumere'],
        'Papua' => ['Jayapura'],
        'Papua Barat' => ['Manokwari', 'Sorong'],
        'Papua Barat Daya' => ['Sorong'],
        'Papua Pegunungan' => ['Jayawijaya'],
        'Papua Selatan' => ['Merauke'],
        'Papua Tengah' => ['Nabire'],
        'Riau' => ['Dumai', 'Pekanbaru'],
        'Sulawesi Barat' => ['Mamuju'],
        'Sulawesi Selatan' => ['Makassar', 'Palopo', 'Parepare'],
        'Sulawesi Tengah' => ['Palu'],
        'Sulawesi Tenggara' => ['Baubau', 'Kendari'],
        'Sulawesi Utara' => ['Bitung', 'Kotamobagu', 'Manado', 'Tomohon'],
        'Sumatera Barat' => ['Bukittinggi', 'Padang', 'Padang Panjang', 'Pariaman', 'Payakumbuh', 'Solok'],
        'Sumatera Selatan' => ['Lubuklinggau', 'Pagar Alam', 'Palembang', 'Prabumulih'],
        'Sumatera Utara' => ['Binjai', 'Gunungsitoli', 'Medan', 'Padang Sidempuan', 'Pematangsiantar', 'Sibolga', 'Tebing Tinggi'],
    ];

    /**
     * Seluruh saran kota sebagai satu daftar datar, dipakai dropdown kota saat
     * provinsi belum dipilih.
     *
     * @return list<string>
     */
    public static function kotaDatar(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::KOTA))));
    }
}