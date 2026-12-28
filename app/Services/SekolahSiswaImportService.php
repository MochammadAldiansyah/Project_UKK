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

class SekolahSiswaImportService
{
    /**
     * @var list<string>
     */
    public const EKSTENSI = ['csv', 'xlsx'];

    public const MAX_KILOBITA = 5120;

    /**
     * @var array<string, int>
     */
    private const ROMAWI = ['x' => 10, 'xi' => 11, 'xii' => 12];

    /**
     * @var list<string>
     */
    private const KATA_UMUM = [
        'kelas', 'tingkat', 'jurusan', 'kompetensi', 'keahlian', 'program',
        'dan', 'di', 'yang', 'dari', 'untuk', 'atau', 'serta',
    ];

    /**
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

        // Toleran variasi penulisan ("12", "XII", "kelas 12", "XII RPL 1"); kosong = ikut kelas dibuka.
        if ($kelasFile !== '' && ! $this->kelasCocok($kelasFile, $kelas)) {
            return "Kelas pada berkas ({$kelasFile}) tidak sesuai dengan kelas yang dibuka ({$kelas->nama}).";
        }

        // Jurusan ikut kelas yang dibuka, bukan penentu di berkas.
        return null;
    }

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

    private function normalTeks(string $teks): string
    {
        $teks = mb_strtolower($teks);
        $teks = preg_replace('/[^a-z0-9]+/', ' ', $teks) ?? '';
        $teks = preg_replace('/\s+/', ' ', $teks) ?? '';

        return trim($teks);
    }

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
     * @param  list<string>  $emailDipakai
     */
    private function emailTersedia(string $nama, array $emailDipakai): string
    {
        return EmailSiswa::tersedia($nama, fn (string $email): bool => User::query()->where('email', $email)->exists()
            || in_array($email, $emailDipakai, true));
    }

    /**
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