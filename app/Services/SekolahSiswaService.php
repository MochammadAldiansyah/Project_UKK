<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Kelas;
use App\Models\SiswaProfile;
use App\Models\User;
use App\Support\EmailSiswa;
use App\Support\SekolahIdentitas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Class SekolahSiswaService
 *
 * Mengurus siswa yang berada di satu kelas: menambah, mengubah, menghapus, dan
 * menyiapkan isi popup detailnya.
 *
 * Siswa terhubung ke kelas lewat `siswa_profiles.kelas` yang berisi **nama**
 * kelas, mengikuti cara aplikasi ini menandai kelas siswa sejak awal (lihat
 * relasi `Kelas::siswaProfiles()`). Service ini tidak mengubah struktur itu,
 * hanya memastikan setiap perubahan menulis nama kelas yang benar.
 *
 * Seluruh operasi yang menyentuh lebih dari satu tabel dijalankan dalam
 * transaksi, supaya akun dan profilnya tidak pernah tertinggal setengah jadi.
 */
class SekolahSiswaService
{
    /**
     * Menambah siswa baru ke kelas beserta akun loginnya.
     *
     * Akun memakai email yang dibuat sistem dari nama (`EmailSiswa`) dan kata
     * sandi awal milik kelas — itulah sandi yang ditampilkan pada popup Detail
     * Kelas untuk diteruskan sekolah kepada siswanya. Akun langsung ditandai
     * terverifikasi karena dibuat oleh sekolah, bukan didaftarkan sendiri.
     *
     * @param  array<string, mixed>  $data
     */
    public function tambah(Kelas $kelas, array $data): User
    {
        return DB::transaction(function () use ($kelas, $data): User {
            $siswa = User::query()->create([
                'name' => $data['nama'],
                'email' => $this->emailTersedia((string) $data['nama']),
                'password' => $this->sandiAwal($kelas),
            ]);

            $siswa->markEmailAsVerified();
            $siswa->assignRole('siswa');

            SiswaProfile::query()->create([
                'user_id' => $siswa->id,
                'nisn' => $data['nisn'] ?? null,
                'kelas' => $kelas->nama,
                'sekolah' => SekolahIdentitas::nama(),
            ]);

            return $siswa;
        });
    }

    /**
     * Mengubah nama dan NISN siswa.
     *
     * Email akun sengaja tidak diubah: alamat itu sudah dipakai siswa untuk
     * login, dan mengubahnya setiap kali nama diedit akan membuat siswa
     * kehilangan akses. Profil dibuatkan bila belum ada, supaya siswa lama yang
     * belum punya baris profil tetap bisa tersimpan.
     *
     * @param  array<string, mixed>  $data
     */
    public function ubah(User $siswa, Kelas $kelas, array $data): User
    {
        return DB::transaction(function () use ($siswa, $kelas, $data): User {
            $siswa->update(['name' => $data['nama']]);

            $profil = $siswa->siswaProfile ?? new SiswaProfile(['user_id' => $siswa->id]);

            // Hanya kolom yang memang diisi sekolah yang ditimpa; sekolah tetap
            // memakai nilai lama bila profilnya sudah punya.
            $profil->fill([
                'nisn' => $data['nisn'] ?? null,
                'kelas' => $kelas->nama,
                'sekolah' => $profil->sekolah ?: SekolahIdentitas::nama(),
            ])->save();

            return $siswa->refresh();
        });
    }

    /**
     * Menghapus akun siswa beserta seluruh data turunannya.
     *
     * Tabel-tabel terkait (profil, absensi, jurnal, pengajuan, penempatan PKL)
     * memakai `cascadeOnDelete` pada `user_id`, jadi menghapus akunnya sudah
     * membersihkan semuanya dalam satu perintah — tanpa data yatim dan tanpa
     * menghapus baris yang bukan miliknya.
     *
     * Penghapusan bersifat permanen karena project ini tidak memakai
     * `SoftDeletes` di model mana pun; menambahkannya hanya untuk satu tabel
     * akan membuat data siswa berperilaku berbeda dari data lain. Sebelum
     * tombolnya ditekan, UI sudah menampilkan peringatan bahwa data tidak dapat
     * dikembalikan.
     */
    public function hapus(User $siswa): void
    {
        DB::transaction(fn () => $siswa->delete());
    }

    /**
     * Mengatur ulang kata sandi akun siswa menjadi kata sandi awal kelasnya.
     *
     * Nilainya sama dengan yang ditampilkan pada popup Detail Kelas, sehingga
     * sekolah bisa langsung meneruskannya tanpa membuka data lain.
     */
    public function resetSandi(User $siswa, Kelas $kelas): void
    {
        $siswa->update(['password' => $this->sandiAwal($kelas)]);
    }

    /**
     * Isi popup Detail Siswa.
     *
     * Sesuai desain popupnya, yang dikirim hanya identitas siswa (nama, sekolah,
     * kelas), fotonya, dan mitra PKL tempat ia ditempatkan. Nilainya dibaca apa
     * adanya dari `users`, `siswa_profiles`, dan `perusahaan` — sumber yang sama
     * dengan halaman Profil Siswa — sehingga yang dilihat sekolah selalu sama
     * dengan yang diisi siswanya. Kolom yang belum diisi dikirim null agar
     * tampilan menampilkan tanda kosong, bukan nilai palsu.
     *
     * @return array<string, mixed>
     */
    public function detail(User $siswa): array
    {
        $profil = $siswa->siswaProfile;

        return [
            'nama' => $siswa->name,
            'kelas' => $profil?->kelas,
            'sekolah' => $profil?->sekolah,
            'avatar' => $siswa->avatarUrl(),
            'mitra' => $this->mitra($siswa),
        ];
    }

    /**
     * Mitra PKL tempat siswa ditempatkan, atau null bila belum ada.
     *
     * @return array<string, mixed>|null
     */
    private function mitra(User $siswa): ?array
    {
        $perusahaan = $siswa->siswaProfile?->perusahaan;

        if ($perusahaan === null) {
            return null;
        }

        $penempatan = $siswa->activePlacement;

        return [
            'nama' => $perusahaan->nama,
            'logo' => $perusahaan->logoUrl(),
            'industri' => $perusahaan->industri,
            'alamat' => $perusahaan->alamat,
            'kota' => $perusahaan->kota,
            'provinsi' => $perusahaan->provinsi,
            'kode_pos' => $perusahaan->kode_pos,
            'telepon' => $perusahaan->telepon,
            'tanggal_mulai' => $penempatan?->tanggal_mulai?->format('d/m/Y'),
            'tanggal_selesai' => $penempatan?->tanggal_selesai?->format('d/m/Y'),
        ];
    }

    /**
     * Email yang akan dipakai untuk nama tersebut.
     *
     * Dipakai dua tempat sekaligus: saat menyimpan, dan saat form menampilkan
     * pratinjau. Keduanya memanggil method ini, jadi alamat pada form tidak
     * mungkin berbeda dengan yang tersimpan — termasuk tambahan angka bila nama
     * belakangnya sudah dipakai siswa lain.
     */
    public function emailTersedia(string $nama): string
    {
        $domain = SekolahIdentitas::domain();
        $urutan = 1;

        do {
            $email = EmailSiswa::pengguna($nama, $urutan) . '@' . $domain;
            $urutan++;
        } while (User::query()->where('email', $email)->exists() && $urutan <= 50);

        return $email;
    }

    /**
     * Kata sandi awal akun siswa: milik kelasnya.
     *
     * Bila kelas lama tidak punya sandi yang bisa dibaca (mis. masih berupa hash
     * sebelum kolomnya dienkripsi), dipakai sandi acak yang tetap aman — sekolah
     * cukup mengatur ulang lewat "Edit Detail Kelas".
     */
    private function sandiAwal(Kelas $kelas): string
    {
        return $kelas->sandiAwal() ?? Str::password(12);
    }
}