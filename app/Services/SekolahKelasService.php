<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Kelas;
use App\Models\SiswaProfile;
use App\Models\User;
use App\Support\EmailPembimbing;
use App\Support\SekolahIdentitas;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Class SekolahKelasService
 *
 * Data kelas versi role Sekolah: daftar kelas yang dikelola sekolah, jumlah
 * siswanya, dan pembuatan kelas baru beserta akun guru pembimbingnya.
 *
 * Isi tabel `kelas` adalah data induk yang diisi sekolah lewat tombol
 * "Tambah Kelas". Jumlah siswa dihitung dari `siswa_profiles` yang dicocokkan
 * lewat **nama kelas**, mengikuti cara aplikasi selama ini menandai kelas
 * siswa, sehingga siswa tidak perlu diubah strukturnya.
 */
class SekolahKelasService
{
    /** Jumlah kelas per halaman. */
    public const PER_PAGE = 10;

    /**
     * Daftar kelas yang dikelola sekolah, siap dirender tabel.
     *
     * Kunci `kelas` diisi nama kelas supaya bentuk barisnya sama dengan
     * Ringkasan Kelas pada dashboard — keduanya memakai satu partial tabel yang
     * sama. Kunci `id` disertakan untuk kebutuhan aksi per baris.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function daftar(
        int $perPage = self::PER_PAGE,
        ?string $tingkat = null,
        ?string $cari = null,
        string $pageName = 'kelas_page'
    ): LengthAwarePaginator {
        $paginator = Kelas::query()
            ->when(filled($tingkat), fn (Builder $q) => $q->where('tingkat', $tingkat))
            ->when(filled($cari), function (Builder $q) use ($cari): void {
                $q->where(fn (Builder $inner) => $inner
                    ->where('nama', 'like', '%' . $cari . '%')
                    ->orWhere('wali_nama', 'like', '%' . $cari . '%'));
            })
            ->withCount('siswaProfiles as jumlah_siswa')
            ->withCount([
                'siswaProfiles as sudah_mitra' => fn (Builder $q) => $q->whereNotNull('perusahaan_id'),
            ])
            ->orderBy('nama')
            ->paginate($perPage, pageName: $pageName)
            ->withQueryString();

        $mulai = ($paginator->currentPage() - 1) * $paginator->perPage();

        return $paginator->through(fn (Kelas $kelas, int $index): array => [
            'no' => $mulai + $index + 1,
            'id' => $kelas->id,
            'kelas' => $kelas->nama,
            'pembimbing' => $kelas->wali_nama,
            'jumlah_siswa' => (int) $kelas->jumlah_siswa,
            'sudah_mitra' => (int) $kelas->sudah_mitra,
            'belum_mitra' => (int) $kelas->jumlah_siswa - (int) $kelas->sudah_mitra,
        ]);
    }

    /**
     * Menyimpan kelas baru sekaligus membuat akun guru pembimbingnya.
     *
     * Dijalankan dalam satu transaksi: bila pembuatan akun gagal, kelasnya tidak
     * tertinggal setengah jadi.
     *
     * @param  array<string, mixed>  $data
     */
    public function simpan(array $data): Kelas
    {
        return DB::transaction(function () use ($data): Kelas {
            $guru = $this->buatAkunGuru((string) $data['wali_nama'], (string) $data['kata_sandi']);

            return Kelas::query()->create([
                'nama' => $data['nama'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'tingkat' => $data['tingkat'],
                // Dikirim apa adanya: cast `encrypted` pada model Kelas yang
                // mengenkripsinya, jadi sandinya masih bisa ditampilkan kembali.
                'kata_sandi' => $data['kata_sandi'],
                'wali_nama' => $data['wali_nama'],
                'wali_hp' => $data['wali_hp'] ?? null,
                'wali_email' => $guru->email,
                'wali_user_id' => $guru->id,
            ]);
        });
    }

    /**
     * Mengubah nama dan deskripsi kelas.
     *
     * Nama kelas adalah kunci yang menghubungkan siswa ke kelasnya
     * (`siswa_profiles.kelas`), jadi saat namanya berubah, seluruh siswa kelas
     * ini ikut dipindahkan dalam transaksi yang sama. Tanpa itu, siswanya akan
     * tertinggal pada nama lama dan jumlah siswa pada tabel jadi nol.
     *
     * @param  array<string, mixed>  $data
     */
    public function ubah(Kelas $kelas, array $data): Kelas
    {
        return DB::transaction(function () use ($kelas, $data): Kelas {
            $namaLama = $kelas->nama;
            $namaBaru = (string) $data['nama'];

            $kelas->update([
                'nama' => $namaBaru,
                'deskripsi' => $data['deskripsi'] ?? null,
            ]);

            if ($namaLama !== $namaBaru) {
                SiswaProfile::query()
                    ->where('kelas', $namaLama)
                    ->update(['kelas' => $namaBaru]);
            }

            return $kelas;
        });
    }

    /**
     * Memperbarui data wali kelas pada kelas ini.
     *
     * Dua hal yang sengaja tidak dilakukan:
     *
     * - Email akun pembimbing tidak diubah, karena alamat itu dipakai gurunya
     *   untuk login. Guru tetap memakai akun yang sama meski namanya dikoreksi.
     * - Akun guru tidak dibuatkan bila kelas ini belum punya (`wali_user_id`
     *   null, biasanya kelas hasil pemindahan data lama). Akun seperti itu hanya
     *   lahir lewat "Tambah Kelas", sehingga kata sandinya diketahui sekolah.
     *
     * Nama pada akun guru ikut diperbarui supaya tidak berbeda dengan yang
     * tampil di kartu pembimbing.
     *
     * @param  array<string, mixed>  $data
     */
    public function ubahPembimbing(Kelas $kelas, array $data): Kelas
    {
        return DB::transaction(function () use ($kelas, $data): Kelas {
            $kelas->update([
                'wali_nama' => $data['wali_nama'],
                'wali_hp' => $data['wali_hp'] ?? null,
            ]);

            $kelas->wali?->update(['name' => $data['wali_nama']]);

            return $kelas;
        });
    }

    /**
     * Email guru yang akan dipakai untuk nama tersebut.
     *
     * Dipakai dua tempat sekaligus: saat menyimpan, dan saat form menampilkan
     * pratinjau email. Karena keduanya memanggil method ini, alamat pada form
     * tidak mungkin berbeda dengan yang tersimpan — termasuk tambahan angka saat
     * nama panggilannya sudah dipakai kelas lain.
     *
     * String kosong dikembalikan bila namanya belum diisi, supaya form cukup
     * menampilkan contoh di placeholder.
     */
    public function emailTersedia(string $nama): string
    {
        if (trim($nama) === '') {
            return '';
        }

        // Domain diambil sekali, bukan tiap percobaan: `SekolahIdentitas::domain()`
        // membaca nama sekolah dari database.
        $domain = SekolahIdentitas::domain();
        $urutan = 1;

        do {
            $email = EmailPembimbing::pengguna($nama, $urutan) . '@' . $domain;
            $urutan++;
        } while ($this->emailSudahDipakai($email) && $urutan <= 50);

        return $email;
    }

    /**
     * Benar bila email sudah dipakai akun guru mana pun, termasuk akun di luar
     * tabel `kelas` (mis. akun pembimbing yang dibuat lewat jalur lain).
     */
    private function emailSudahDipakai(string $email): bool
    {
        return Kelas::query()->where('wali_email', $email)->exists()
            || User::query()->where('email', $email)->exists();
    }

    /**
     * Membuat akun guru pembimbing (role `pembimbing`) yang sudah terverifikasi
     * dan langsung bisa dipakai login dengan kata sandi dari form.
     *
     * Kata sandi dikirim apa adanya: model `User` sudah punya cast `hashed`,
     * sehingga hashing-nya tidak dikerjakan dua kali di sini.
     */
    private function buatAkunGuru(string $nama, string $kataSandi): User
    {
        $guru = User::query()->create([
            'name' => $nama,
            'email' => $this->emailTersedia($nama),
            'password' => $kataSandi,
        ]);

        $guru->markEmailAsVerified();
        $guru->assignRole('pembimbing');

        return $guru;
    }
}