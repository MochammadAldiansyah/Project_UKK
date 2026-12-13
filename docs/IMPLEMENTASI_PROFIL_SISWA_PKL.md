# Profil Siswa & Penahan Pengajuan PKL

Dokumen ini menjelaskan halaman Profil Siswa, aturan kelengkapan profil, dan
popup penahan pengajuan di halaman Detail Lowongan.

## 1. Alur singkat

```
Siswa buka Profil Siswa
  └─ isi foto, nomor HP, alamat, CV, portofolio  →  Simpan
       └─ kelengkapan naik: 20% → 30% → 60% → 100%
            └─ centang & bar ikut berubah di halaman profil dan dashboard

Siswa buka Detail Lowongan → tekan "Ajukan PKL"
  ├─ sudah punya mitra aktif   → popup "Kamu sudah memiliki Mitra Aktif"
  ├─ profil belum lengkap      → popup "Lengkapi Profilmu" + tombol ke Profil
  └─ profil lengkap            → formulir pengajuan terbuka
```

## 2. Kelengkapan profil

Dihitung oleh `app/Support/StudentProfileCompleteness.php` — satu-satunya
sumber angka. Dipakai halaman profil, kartu dashboard, dan modal Detail
Kandidat perusahaan, sehingga angkanya tidak mungkin berbeda.

| Bagian           | Bobot | Terpenuhi bila                          |
| ---------------- | ----: | --------------------------------------- |
| Data dari sekolah |  20% | NISN, kelas, dan sekolah terisi          |
| Foto Profil       |  10% | `users.avatar` terisi                    |
| Nomor HP          |  30% | `siswa_profiles.no_hp` terisi            |
| Dokumen           |  40% | `siswa_profiles.cv_path` terisi          |
| **Total**         |**100%**|  |

Bobot ini menghasilkan 20% untuk profil baru dan 30% setelah foto diunggah —
cocok dengan dua keadaan pada desain.

Catatan: alamat **tidak** menambah persentase (desain hanya menyebut empat
bagian), tetapi ikut menentukan centang biru pada judul kartu
"Kontak Dan Alamat" (`cardCompletion()`).

## 3. Penyimpanan profil

`SiswaProfilController` → `StudentProfileService::update()`.

Route memakai **POST**, bukan PUT. PHP tidak mengurai `multipart/form-data`
pada PUT, sehingga unggahan foto dan CV tidak akan pernah sampai ke server.

Hal yang ditangani service:

- Foto disimpan di `users.avatar` (dipakai juga oleh navbar).
- CV disimpan di `siswa_profiles.cv_path`.
- Berkas lama dihapus hanya setelah berkas baru tersimpan.
- Email dihuruf-kecilkan sebelum divalidasi, dan verifikasi email direset bila
  alamatnya berubah.
- Tautan portofolio tanpa skema otomatis diberi `https://`.

Sesudah simpan, halaman dialihkan kembali ke Profil Siswa dengan data dari
database — bukan form isian lama — sehingga centang dan bar langsung berubah.

### Nomor HP

Tiga lapis penjagaan supaya hanya bisa diisi angka:

1. Input: `type="tel"`, `inputmode="numeric"`, `pattern`, `data-hanya-angka`.
2. `public/assets/js/field-angka.js` membuang huruf saat mengetik, menempel,
   atau autofill.
3. Backend: `regex:/^[0-9+\-() ]+$/`.

Pemisah `+ - ( ) spasi` tetap diterima, mis. `+62 812-3456(78)`.

## 4. Popup penahan pengajuan

Satu partial dipakai dua keadaan: `dashboard/siswa/partials/ajukan-blocked-modal.blade.php`.
Tampilannya identik (ikon, ukuran, tipografi, warna tombol `#2563eb`); yang
berbeda hanya teks dan ada/tidaknya tombol aksi.

Pemicu di markup: `data-ajukan-blocked="<id modal>"`.
Penanganan: `public/assets/js/lowongan/ajukan-blocked-modal.js`.

### Penegakan backend

Popup saja tidak cukup. Aturan yang sama ditegakkan di:

- `SiswaLowonganController::pengajuan()` — form dialihkan ke halaman profil
  bila profil belum lengkap.
- `LowonganService::applyToVacancy()` — pengajuan ditolak (422) dengan pesan
  agar profil dilengkapi, sehingga endpoint tidak bisa dipanggil langsung.

## 5. Relasi ke perusahaan

`PerusahaanPengajuanController::formatCandidate()` memakai
`StudentProfileService::candidateData()`, sehingga modal Detail Kandidat
menampilkan foto, alamat, portofolio, dan CV yang benar-benar diunggah siswa,
beserta persentase kelengkapan profilnya.

## 6. Warna latar

Latar seluruh halaman dashboard memakai putih (`background: #fff`) melalui
`dashboard.layouts.app`. Halaman landing dan auth sudah putih.

## 7. Berkas terkait

| Berkas | Peran |
| --- | --- |
| `app/Support/StudentProfileCompleteness.php` | Perhitungan kelengkapan (satu sumber) |
| `app/Services/StudentProfileService.php` | Simpan profil & data kandidat |
| `app/Http/Controllers/SiswaProfilController.php` | Halaman profil siswa |
| `app/Http/Requests/Siswa/UpdateStudentProfileRequest.php` | Validasi profil |
| `resources/views/dashboard/siswa/profil.blade.php` | Tampilan halaman profil |
| `resources/views/dashboard/siswa/partials/ajukan-blocked-modal.blade.php` | Popup penahan |
| `public/assets/js/siswa/profil.js` | Pratinjau foto & CV, tombol Batal |
| `public/assets/js/field-angka.js` | Penjaga field angka |
| `public/assets/js/lowongan/ajukan-blocked-modal.js` | Buka/tutup popup |
| `tests/Feature/StudentProfileTest.php` | Test profil siswa |
| `tests/Feature/AjukanBlockedTest.php` | Test popup & penahan pengajuan |
| `tests/Concerns/CompletesStudentProfile.php` | Helper profil lengkap untuk test |