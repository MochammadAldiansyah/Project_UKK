# Profil Perusahaan & Verifikasi NIB

Dokumen ini menjelaskan halaman **Profil Perusahaan**, alur verifikasi NIB,
dan antrean pengecekan di sisi admin.

## 1. Alur singkat

```
Perusahaan klik kartu profil di header (bukan menu sidebar)
  └─ Langkah 1: Lengkapi Profil Perusahaan
       ├─ Kartu Identitas            (logo, nama, bidang industri, deskripsi, tahun, ukuran)
       ├─ Kartu Kontak Dan Alamat    (alamat, titik peta, kota, provinsi, kode pos, telepon, email, situs)
       └─ Kartu Penanggung Jawab PKL (nama, jabatan, nomor HP, email)
            └─ "Simpan & Lanjut"  →  kelengkapan 0% → 80%

  └─ Langkah 2: Verifikasi Perusahaan
       └─ Nomor NIB (13 digit) + Bentuk Usaha + Unggah Dokumen NIB
            └─ "Ajukan Verifikasi"  →  status Menunggu Pengecekan

Admin: sidebar "Verifikasi Perusahaan"
  ├─ "Verifikasi"  →  status Terverifikasi, kelengkapan 100%
  └─ "Tolak"       →  status Ditolak + alasan penolakan
                        └─ perusahaan melihat alasan itu dan menekan "Ajukan Ulang"
                             (modal) → status kembali Menunggu Pengecekan
```

## 2. Tiga tampilan halaman

| Keadaan | Syarat | Tampilan |
| --- | --- | --- |
| **Lengkapi** | status `belum`, langkah 1 | Tiga kartu profil berupa form dalam satu `<form>`; tombol **Batal** / **Simpan & Lanjut** |
| **Lengkapi** | status `belum`, langkah 2 | Kartu Verifikasi berupa form; tombol **Ajukan Verifikasi** |
| **Ringkas** | status `menunggu` / `terverifikasi` / `ditolak` | Semua kartu jadi data siap baca; badge status; tombol pensil per kartu |
| **Ubah satu kartu** | `?bagian=identitas\|kontak\|pj` | Hanya kartu itu yang menjadi form; kartu lain tetap ringkas |

Ringkasan ini dirender di server (bukan buka-tutup lewat JavaScript), sehingga
CSRF, unggahan logo, dan nilai lama tetap ditangani Laravel. Tautan pensil pada
tampilan ringkas mengarah ke `?bagian=<kunci>`; halaman kembali ke keadaan
ringkas setelah disimpan.

## 3. Akses halaman

Halaman **tidak** memiliki menu di sidebar perusahaan. Aksesnya lewat kartu
profil di header (dropdown "Profil Saya"), yang diarahkan oleh
`User::profileRoute()` ke `perusahaan.profil` untuk akun role perusahaan.

Subjudul kartu profil di header (`User::profileSubtitle()`) menampilkan
**"HRD • <nama perusahaan>"**. Nama itu dibaca dari relasi `perusahaan`, jadi
begitu Profil Perusahaan disimpan, header langsung menampilkan nama baru tanpa
perubahan lain.

## 4. Kelengkapan profil

Dihitung `app/Support/CompanyProfileCompleteness.php` — satu-satunya sumber
angka, dipakai kartu kelengkapan **dan** centang biru pada judul tiap kartu.

| Bagian | Bobot | Terpenuhi bila |
| --- | --: | --- |
| Foto Profil | 20% | `perusahaans.logo` terisi |
| Identitas | 20% | nama, industri, deskripsi, didirikan, ukuran terisi |
| Kontak Dan Alamat | 20% | alamat, kota, provinsi, kode pos, telepon, email terisi |
| Penanggung Jawab PKL | 20% | nama, jabatan, HP, email terisi |
| Verifikasi Perusahaan | 20% | status `terverifikasi` |
| **Total** | **100%** | |

Situs website tidak ikut dihitung karena opsional.

## 5. Status verifikasi

`app/Enums/VerificationStatus.php` — `belum`, `menunggu`, `terverifikasi`,
`ditolak`. Enum ini menyimpan label badge, kelas warnanya, dan keterangan di
bawah judul kartu, sehingga tampilan status hanya punya satu sumber.

| Status | Badge | Keterangan |
| --- | --- | --- |
| Belum | kuning muda (`#fff7e6`) | "Lowongan baru tampil ke siswa setelah verifikasi…" |
| Menunggu | biru muda, sama dengan bubble Terkunci | "Data sedang dicek admin portal…" |
| Terverifikasi | hijau muda | "Perusahaan sudah terverifikasi…" + tanggal verifikasi |
| Ditolak | merah muda | Kotak **Alasan Penolakan** + tombol **Ajukan Ulang** |

Perubahan status hanya terjadi di `CompanyProfileService`:

- `submitVerification()` — selalu menyetel ulang ke **Menunggu** dan menghapus
  alasan penolakan lama, karena keputusan sebelumnya tidak lagi berlaku untuk
  data yang baru dikirim. Dokumen lama boleh dipakai ulang (isian berkas
  opsional bila sudah pernah diunggah).
- `decide()` — dipanggil admin; mengisi `verified_at` hanya saat disetujui.

Data identitas, kontak, dan penanggung jawab **tetap dapat diperbaiki** saat
status Menunggu atau Terverifikasi. Yang dikunci oleh status hanyalah pengajuan
NIB, bukan keseluruhan profil.

## 6. Penyimpanan

`PerusahaanProfilController` → `CompanyProfileService`.

Route memakai **POST**, bukan PUT, karena form memuat unggahan logo dan dokumen
NIB, dan PHP tidak mengurai `multipart/form-data` pada PUT.

Isian `bagian` menentukan kolom yang ditulis:

| `bagian` | Kolom yang ditulis |
| --- | --- |
| `profil` | ketiga kartu sekaligus (langkah 1) |
| `identitas` | logo, nama, industri, deskripsi, didirikan, ukuran |
| `kontak` | alamat, kota, provinsi, kode pos, telepon, email, situs, latitude, longitude |
| `pj` | nama, jabatan, HP, email penanggung jawab |

Berkas pengganti disimpan lebih dulu, berkas lama dihapus setelah transaksi
berhasil — sehingga kegagalan di tengah proses tidak meninggalkan perusahaan
tanpa logo atau tanpa dokumen.

## 7. Peta & pengisian otomatis wilayah

Peta memakai **Leaflet + OpenStreetMap** (CDN, tanpa kunci API):

- Penanda dapat **digeser**, dan klik pada peta juga memindahkannya; koordinatnya
  disalin ke isian `latitude`/`longitude`.
- Tombol **Atur titik perusahaan** mencari koordinat dari alamat yang diketik.
- Saat **Kota** diketik, provinsi dan kode pos terisi otomatis seperti alamat
  pengiriman toko online. Ketiganya tetap dapat diedit; nilai yang sudah diubah
  manual tidak ditimpa (dilacak lewat `data-isi-otomatis`).

Pencarian dikerjakan **dari browser** langsung ke Nominatim, bukan lewat server.
Alasannya praktis: PHP bawaan XAMPP sering tidak memiliki CA bundle sehingga
permintaan HTTPS dari server gagal dengan
`cURL error 60: SSL certificate ... unable to get local issuer certificate`,
sedangkan browser memakai penyimpanan sertifikat sistem. Karena dipanggil dari
browser, permintaan diberi jeda 700 ms (debounce) supaya tidak menembak API
setiap ketikan.

## 8. Form input angka

`public/assets/js/field-angka.js` menjaga dua penanda:

| Penanda | Karakter yang diizinkan | Dipakai pada |
| --- | --- | --- |
| `data-hanya-angka` | angka + `+ - ( ) spasi` | Nomor Telepon, Nomor HP penanggung jawab |
| `data-hanya-digit` | angka saja | Kode Pos, Nomor NIB |

Backend tetap penentu akhir: `regex:/^[0-9+\-() ]+$/` untuk nomor, `digits:5`
untuk kode pos, `digits:13` untuk NIB.

## 9. Bidang industri

Daftar berkelompok (6 grup, 35 bidang) disimpan sebagai konstanta di
`app/Support/CompanyProfileOptions.php` — bukan tabel, karena isinya tidak
pernah berubah per perusahaan. Konstanta yang sama dipakai aturan validasi
`Rule::in(...)`, jadi opsi di form dan opsi yang diterima backend tidak mungkin
berbeda.

Di form, Bidang Industri berupa **kolom pencarian berikon** (bukan dropdown
panah): mengetik menyaring daftar berkelompok yang muncul tepat di bawahnya,
dan memilih salah satu baris mengisi kolom itu sendiri. Nilai akhirnya disimpan
di isian tersembunyi `industri`.

## 9a. Kota & Provinsi

- **Provinsi** berupa dropdown berisi 38 provinsi (`WilayahIndonesia::PROVINSI`).
- **Kota** berupa isian dengan saran (`datalist`) yang menyesuaikan provinsi
  terpilih. Nilainya tetap teks bebas, karena daftar kota/kabupaten seluruh
  Indonesia sangat panjang dan perusahaan di kota kecil harus tetap bisa
  menyimpan profil.
- Memilih titik pada peta atau menekan **Cari** pada alamat akan mengisi kota,
  provinsi, dan kode pos otomatis dari hasil pencarian. Nilai yang sudah diubah
  manual tidak ditimpa.

## 9b. Tahun Didirikan

Tahun apa pun diterima (divalidasi hanya `digits:4`). Tidak ada batas tahun
berjalan atau tahun minimum, karena yang mengisi adalah perusahaan sendiri dan
perusahaan lama bisa saja berdiri sebelum 1900.

## 10. Antrean admin

`AdminVerifikasiPerusahaanController` + `dashboard/admin/verifikasi-perusahaan.blade.php`.

Tanpa halaman ini status "Menunggu Pengecekan" tidak akan pernah selesai.
Halaman menampilkan antrean per status (tab), data yang dikirim perusahaan
(termasuk tautan dokumen NIB), dan dua tombol keputusan. Penolakan membuka modal
alasan yang wajib diisi — alasannya ditampilkan kembali ke perusahaan pada kotak
"Alasan Penolakan".

## 11. Berkas terkait

| Berkas | Peran |
| --- | --- |
| `app/Enums/VerificationStatus.php` | Status, label, warna badge |
| `app/Support/CompanyProfileOptions.php` | Daftar industri, ukuran, bentuk usaha |
| `app/Support/CompanyProfileStyles.php` | Kelas Tailwind form (satu sumber) |
| `app/Support/WilayahIndonesia.php` | Daftar provinsi & saran kota |
| `app/Support/CompanyProfileCompleteness.php` | Perhitungan kelengkapan (satu sumber) |
| `app/Services/CompanyProfileService.php` | Simpan profil, ajukan verifikasi, keputusan admin |
| `app/Http/Controllers/PerusahaanProfilController.php` | Halaman profil perusahaan |
| `app/Http/Controllers/AdminVerifikasiPerusahaanController.php` | Antrean verifikasi admin |
| `app/Http/Requests/Perusahaan/SaveCompanyProfileRequest.php` | Validasi kartu profil |
| `app/Http/Requests/Perusahaan/SubmitCompanyVerificationRequest.php` | Validasi pengajuan NIB |
| `app/Http/Requests/Admin/DecideCompanyVerificationRequest.php` | Validasi keputusan admin |
| `resources/views/dashboard/perusahaan/profil.blade.php` | Halaman profil perusahaan |
| `resources/views/dashboard/perusahaan/partials/profil-*.blade.php` | Kartu form, ringkasan, langkah, modal |
| `resources/views/components/profil-kartu.blade.php` | Kerangka kartu (judul, centang, pensil) |
| `resources/views/components/profil-nilai.blade.php` | Baris label–nilai pada tampilan ringkas |
| `resources/views/dashboard/admin/verifikasi-perusahaan.blade.php` | Antrean verifikasi admin |
| `public/assets/js/perusahaan/profil.js` | Pratinjau logo, dropdown industri, peta, modal |
| `public/assets/js/admin/verifikasi.js` | Modal alasan penolakan |
| `public/assets/js/field-angka.js` | Penjaga field angka (bersama profil siswa) |
| `tests/Feature/CompanyProfileTest.php` | Test profil perusahaan & verifikasi |

## 12. Belum ditegakkan

Frasa pada desain *"Lowongan baru tampil ke siswa setelah verifikasi"* **belum**
diterapkan sebagai aturan backend: lowongan milik perusahaan yang belum
terverifikasi masih dapat dilihat siswa. Penegakannya perlu menyentuh
`LowonganService::listActiveVacancies()`/`paginateActiveVacancies()` dan
memperbarui fixture pada `PengajuanFlowTest` serta `LowonganAndScheduleTest`
yang saat ini memakai perusahaan berstatus `belum`.
