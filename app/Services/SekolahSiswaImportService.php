<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Kelas;
use App\Models\SiswaProfile;
use App\Models\User;
use App\Support\EmailSiswa;
use App\Support\SekolahIdentitas;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Class SekolahSiswaImportService
 *
 * Membaca, memvalidasi, lalu menyimpan data siswa dari berkas yang diunggah
 * sekolah pada halaman Detail Kelas.
 *
 * Alurnya: `baca()` memindai berkas dan mengembalikan daftar baris beserta
 * statusnya; `simpan()` membuat akun untuk baris yang valid. Tidak ada tabel
 * tambahan — semua data masuk ke `users` dan `siswa_profiles` yang sudah ada.
 *
 * Pencocokan kelas dibuat **toleran** terhadap variasi penulisan: "12", "XII",
 * "Tingkat XII", "kelas 12", atau "12 RPL" semuanya dikenali terhadap kelas
 * yang dibuka. Kolom kelas yang tidak diisi berarti mengikuti kelas yang dibuka.
 * Kolom jurusan di berkas tidak dijadikan penentu — siswa selalu disimpan pada
 * kelas yang dibuka, dan jurusan melekat pada kelas itu.
 */
class SekolahSiswaImportService
{
    /**
     * Ekstensi berkas yang diterima.
     *
     * @var list<string>
     */
    public const EKSTENSI = ['csv', 'xlsx'];

    /**
     * Ukuran maksimal berkas dalam kilobita.
     */
    public const MAX_KILOBITA = 5120;

    /**
     * Angka Romawi tingkat yang mungkin tertulis di berkas.
     *
     * @var array<string, int>
     */
    private const ROMAWI = ['x' => 10, 'xi' => 11, 'xii' => 12];

    /**
     * Kata yang bukan bagian nama jurusan/kelas saat menyusun singkatan.
     *
     * @var list<string>
     */
    private const KATA_UMUM = [
        'kelas', 'tingkat', 'jurusan', 'kompetensi', 'keahlian', 'program',
        'dan', 'di', 'yang', 'dari', 'untuk', 'atau', 'serta',
    ];

    /**
     * Kolom yang dikenali pada baris judul berkas.
     *
     * @var array<string, string>
     */
    private const KOLOM = [
        'nama' => 'nama',
        'nama siswa' => 'nama',
        'nama lengkap' => 'nama',
        'nisn' => 'nisn',
        'kelas' => 'kelas',
    ];

    /**
     * Memindai berkas dan mengembalikan hasil validasi tiap baris.
     *
     * Tidak ada data yang ditulis ke database di sini. Setiap baris membawa
     * status `valid` atau `tidak_valid` beserta alasannya, agar sekolah dapat
     * memperbaiki berkasnya lalu mengunggah ulang.
     *
     * @return list<array{nomor: int, nama: string, nisn: string, status: string, alasan: string|null}>
     */
    public function baca(UploadedFile $berkas, Kelas $kelas): array
    {
        $baris = $this->parse($berkas);

        // Baris pertama adalah judul kolom.
        $judul = array_shift($baris) ?? [];
        $petaKolom = $this->petakanKolom($judul);

        $hasil = [];
        $namaDipakai = [];
        $nomor = 1;

        foreach ($baris as $isi) {
            if ($this->barisKosong($isi)) {
                continue;
            }

            $nama = $this->nilaiKolom($isi, $petaKolom, 'nama');
            $nisn = $this->nilaiKolom($isi, $petaKolom, 'nisn');
            $kelasFile = $this->nilaiKolom($isi, $petaKolom, 'kelas');

            $alasan = $this->periksaBaris($nama, $nisn, $kelasFile, $kelas, $namaDipakai);

            if ($alasan === null) {
                $namaDipakai[] = mb_strtolower($nama);
            }

            $hasil[] = [
                'nomor' => $nomor++,
                'nama' => $nama,
                'nisn' => $nisn,
                'status' => $alasan === null ? 'valid' : 'tidak_valid',
                'alasan' => $alasan,
            ];
        }

        return $hasil;
    }

    /**
     * Menyimpan seluruh baris yang valid ke database dalam satu transaksi.
     *
     * Baris yang tidak valid dilewati — bukan menggagalkan yang lain. Bila ada
     * kegagalan di tengah jalan, transaksi dibatalkan sehingga tidak ada siswa
     * yang tersimpan setengah jadi.
     *
     * Baris `valid` berasal dari `baca()`, jadi yang masih perlu diperiksa ulang
     * hanyalah NISN: antara pemindaian dan penyimpanan, nomor itu bisa saja
     * sudah didaftarkan lewat jalur lain.
     *
     * @param  list<array<string, mixed>>  $baris
     * @return int  jumlah siswa yang berhasil dibuat
     */
    public function simpan(array $baris, Kelas $kelas): int
    {
        $valid = array_values(array_filter($baris, fn (array $b): bool => ($b['status'] ?? '') === 'valid'));

        if ($valid === []) {
            return 0;
        }

        return DB::transaction(function () use ($valid, $kelas): int {
            $dibuat = 0;
            $emailDipakai = [];

            foreach ($valid as $data) {
                $nisn = (string) ($data['nisn'] ?? '');

                if ($nisn !== '' && SiswaProfile::query()->where('nisn', $nisn)->exists()) {
                    continue;
                }

                $email = $this->emailTersedia((string) $data['nama'], $emailDipakai);
                $emailDipakai[] = $email;

                $siswa = User::query()->create([
                    'name' => $data['nama'],
                    'email' => $email,
                    'password' => $kelas->sandiAwal() ?? Str::password(12),
                ]);

                $siswa->markEmailAsVerified();
                $siswa->assignRole('siswa');

                SiswaProfile::query()->create([
                    'user_id' => $siswa->id,
                    'nisn' => $nisn !== '' ? $nisn : null,
                    'kelas' => $kelas->nama,
                    'sekolah' => SekolahIdentitas::nama(),
                ]);

                $dibuat++;
            }

            return $dibuat;
        });
    }

    /**
     * Memeriksa satu baris. Mengembalikan alasan penolakan, atau null bila sah.
     *
     * @param  list<string>  $namaDipakai
     */
    private function periksaBaris(
        string $nama,
        string $nisn,
        string $kelasFile,
        Kelas $kelas,
        array $namaDipakai
    ): ?string {
        if ($nama === '') {
            return 'Nama siswa wajib diisi.';
        }

        if (in_array(mb_strtolower($nama), $namaDipakai, true)) {
            return 'Nama siswa ini ganda di dalam berkas.';
        }

        if ($nisn !== '' && ! ctype_digit($nisn)) {
            return 'NISN hanya boleh berisi angka.';
        }

        if ($nisn !== '' && SiswaProfile::query()->where('nisn', $nisn)->exists()) {
            return 'Siswa dengan NISN ini sudah terdaftar.';
        }

        // Kelas yang tertulis di berkas harus cocok dengan kelas yang dibuka.
        // Pencocokannya toleran terhadap variasi penulisan: "12", "XII",
        // "kelas 12", atau "XII RPL 1" semuanya dikenali. Kolom kosong berarti
        // mengikuti kelas yang dibuka.
        if ($kelasFile !== '' && ! $this->kelasCocok($kelasFile, $kelas)) {
            return "Kelas pada berkas ({$kelasFile}) tidak sesuai dengan kelas yang dibuka ({$kelas->nama}).";
        }

        // Jurusan tidak dijadikan penentu: siswa disimpan pada kelas yang
        // dibuka, dan jurusan melekat pada kelas itu. Variasi penulisan seperti
        // "rekayasa perangkat lunak 1" tetap diterima.
        return null;
    }

    /**
     * Apakah teks kelas dari berkas cocok dengan kelas yang sedang dibuka.
     *
     * Cocok bila nama kelasnya sama persis (setelah dinormalkan), atau bila
     * berkas hanya menyebut tingkatnya ("12", "XII", "kelas 12") dan tingkatnya
     * sama, atau bila tingkat dan kode jurusan yang tertulis sama dengan yang
     * ada pada nama kelas ("XII RPL 1" vs "12 RPL").
     */
    private function kelasCocok(string $kelasFile, Kelas $kelas): bool
    {
        $file = $this->normalTeks($kelasFile);
        $nama = $this->normalTeks($kelas->nama);

        if ($file === '' || $file === $nama) {
            return true;
        }

        $tingkatFile = $this->tingkatDariTeks($file);
        $tingkatKelas = $this->tingkatDariTeks($kelas->tingkat.' '.$kelas->nama);

        // Bila keduanya menyebut tingkat dan berbeda, jelas bukan kelas yang sama.
        if ($tingkatFile !== null && $tingkatKelas !== null && $tingkatFile !== $tingkatKelas) {
            return false;
        }

        $kodeFile = $this->kodeDariTeks($file);
        $kodeKelas = $this->kodeDariTeks($nama);

        // Salah satu pihak tidak menyebut kode jurusan: cukup cocokkan tingkatnya.
        if ($kodeFile === [] || $kodeKelas === []) {
            return $tingkatFile !== null && $tingkatFile === $tingkatKelas;
        }

        $samaKode = array_intersect($kodeFile, $kodeKelas) !== [];

        return $samaKode && ($tingkatFile === null || $tingkatFile === $tingkatKelas);
    }

    /**
     * Menormalkan teks: huruf kecil, tanpa tanda baca, spasi tunggal.
     */
    private function normalTeks(string $teks): string
    {
        $teks = mb_strtolower($teks);
        $teks = preg_replace('/[^a-z0-9]+/', ' ', $teks) ?? '';
        $teks = preg_replace('/\s+/', ' ', $teks) ?? '';

        return trim($teks);
    }

    /**
     * Angka tingkat (10/11/12) dari teks, atau null bila tidak disebutkan.
     *
     * Mengenali angka Romawi ("X", "XI", "XII") maupun angka biasa ("10", "11",
     * "12"), termasuk yang menempel pada kata lain seperti "kelas12".
     */
    private function tingkatDariTeks(string $teks): ?int
    {
        $normal = $this->normalTeks($teks);

        foreach (explode(' ', $normal) as $kata) {
            if ($kata === '') {
                continue;
            }

            if (isset(self::ROMAWI[$kata])) {
                return self::ROMAWI[$kata];
            }

            if (in_array($kata, ['10', '11', '12'], true)) {
                return (int) $kata;
            }
        }

        // Bentuk menempel seperti "kelas12" atau "tingkatxii".
        if (preg_match('/\b(?:kelas|tingkat)(xii|xi|x|10|11|12)\b/', $normal, $m) === 1) {
            return self::ROMAWI[$m[1]] ?? (int) $m[1];
        }

        return null;
    }

    /**
     * Kata-kata kode (bukan angka, bukan angka Romawi, bukan kata umum) dari
     * sebuah teks kelas, mis. "XII RPL 1" -> ["rpl"].
     *
     * @return list<string>
     */
    private function kodeDariTeks(string $teks): array
    {
        $kode = [];

        foreach (explode(' ', $this->normalTeks($teks)) as $kata) {
            if ($kata === '' || ctype_digit($kata)) {
                continue;
            }

            if (isset(self::ROMAWI[$kata]) || in_array($kata, self::KATA_UMUM, true)) {
                continue;
            }

            $kode[] = $kata;
        }

        return array_values(array_unique($kode));
    }

    /**
     * Email yang akan dipakai untuk nama tersebut.
     *
     * Diperiksa terhadap database dan terhadap email yang sudah dipakai baris
     * lain di berkas yang sama, sehingga dua nama yang menghasilkan bagian
     * alamat sama tidak pernah bertabrakan.
     *
     * @param  list<string>  $emailDipakai
     */
    private function emailTersedia(string $nama, array $emailDipakai): string
    {
        return EmailSiswa::tersedia($nama, fn (string $email): bool => User::query()->where('email', $email)->exists()
            || in_array($email, $emailDipakai, true));
    }

    /**
     * Membaca isi berkas menjadi baris-baris sel.
     *
     * CSV dibaca dengan `fgetcsv`; XLSX dibaca lewat ZipArchive + SimpleXML
     * (keduanya bawaan PHP) karena proyek ini tidak memasang pustaka Excel.
     *
     * @return list<list<string>>
     */
    private function parse(UploadedFile $berkas): array
    {
        $ekstensi = strtolower($berkas->getClientOriginalExtension());

        return match ($ekstensi) {
            'csv' => $this->parseCsv($berkas->getRealPath()),
            'xlsx' => $this->parseXlsx($berkas->getRealPath()),
            default => [],
        };
    }

    /**
     * @return list<list<string>>
     */
    private function parseCsv(string $path): array
    {
        $hasil = [];
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return [];
        }

        while (($baris = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            // Buang BOM UTF-8 yang sering ditambahkan Excel pada baris pertama.
            if ($hasil === [] && isset($baris[0])) {
                $baris[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $baris[0]) ?? $baris[0];
            }

            $hasil[] = array_map(fn ($sel): string => trim((string) $sel), $baris);
        }

        fclose($handle);

        return $hasil;
    }

    /**
     * Membaca berkas XLSX: `xl/worksheets/sheet1.xml` + `xl/sharedStrings.xml`.
     *
     * Hanya nilai sel yang dibaca; format, rumus, dan lembar lain diabaikan
     * karena berkas import hanya berisi tabel datar.
     *
     * @return list<list<string>>
     */
    private function parseXlsx(string $path): array
    {
        $zip = new \ZipArchive;

        if ($zip->open($path) !== true) {
            return [];
        }

        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');

        if ($sharedXml !== false) {
            $xml = simplexml_load_string($sharedXml);

            if ($xml !== false) {
                foreach ($xml->si as $si) {
                    $teks = '';

                    foreach ($si->r as $r) {
                        $teks .= (string) $r->t;
                    }

                    if ($teks === '' && isset($si->t)) {
                        $teks = (string) $si->t;
                    }

                    $shared[] = $teks;
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $xml = simplexml_load_string($sheetXml);

        if ($xml === false) {
            return [];
        }

        $baris = [];

        foreach ($xml->sheetData->row as $row) {
            $sel = [];

            foreach ($row->c as $c) {
                $tipe = (string) $c['t'];
                $nilai = (string) $c->v;

                if ($tipe === 's') {
                    $nilai = $shared[(int) $nilai] ?? '';
                } elseif ($tipe === 'inlineStr') {
                    $nilai = (string) $c->is->t;
                }

                $sel[] = trim($nilai);
            }

            $baris[] = $sel;
        }

        return $baris;
    }

    /**
     * Memetakan indeks kolom ke nama field yang dikenali.
     *
     * @param  list<string>  $judul
     * @return array<string, int>
     */
    private function petakanKolom(array $judul): array
    {
        $peta = [];

        foreach ($judul as $indeks => $teks) {
            $kunci = mb_strtolower(trim($teks));

            if (isset(self::KOLOM[$kunci])) {
                $peta[self::KOLOM[$kunci]] = $indeks;
            }
        }

        return $peta;
    }

    /**
     * @param  list<string>  $isi
     * @param  array<string, int>  $peta
     */
    private function nilaiKolom(array $isi, array $peta, string $field): string
    {
        $indeks = $peta[$field] ?? null;

        return $indeks !== null ? trim((string) ($isi[$indeks] ?? '')) : '';
    }

    /**
     * @param  list<string>  $isi
     */
    private function barisKosong(array $isi): bool
    {
        foreach ($isi as $sel) {
            if (trim((string) $sel) !== '') {
                return false;
            }
        }

        return true;
    }
}