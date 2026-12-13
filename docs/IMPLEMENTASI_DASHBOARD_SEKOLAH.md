# Dashboard Role Sekolah

Dokumen ini menjelaskan halaman role **Sekolah**: dashboard, Kelola Kelas, dan
Surat Pengantar.

## 1. Halaman & route

| Route | Nama | Halaman |
| --- | --- | --- |
| `/dashboard/sekolah` | `sekolah.dashboard` | Dashboard: 4 kartu ringkasan + Ringkasan Kelas |
| `/dashboard/sekolah/kelas` | `sekolah.kelas` | Kelola Kelas |
| `/dashboard/sekolah/kelas/{kelas}` | `sekolah.kelas.detail` | Detail satu kelas |
| `/dashboard/sekolah/surat-pengantar` | `sekolah.surat-pengantar` | Surat Pengantar |

Semua route dibatasi middleware `auth` + `role:sekolah`.

## 2. Sumber data (tanpa tabel baru)

| Informasi | Sumber |
| --- | --- |
| Total Siswa | jumlah `users` ber-role `siswa` |
| Jumlah Kelas | `siswa_profiles.kelas` yang tidak kosong |
| Sudah Punya Mitra | `siswa_profiles.perusahaan_id` terisi |
| Belum Punya Mitra | total siswa − sudah punya mitra |
| Ringkasan Kelas | `GROUP BY siswa_profiles.kelas` |
| Wali Kelas | `siswa_profiles.pembimbing_sekolah` |
| Surat Pengantar | siswa dengan `perusahaan_id` terisi |

Siswa yang **belum punya baris profil** tetap dihitung pada Total Siswa dan
Belum Punya Mitra (LEFT JOIN), supaya angka kartu sesuai kenyataan. Siswa tanpa
kelas dikelompokkan pada baris "Belum Ada Kelas".

Catatan: project belum memiliki tabel `kelas` tersendiri, sehingga kelas
diturunkan dari kolom `siswa_profiles.kelas` dan wali kelas dari
`pembimbing_sekolah`. Bila kelak ada tabel kelas, cukup ubah
`SekolahDashboardService`; tampilan tidak perlu berubah.

## 3. Paginasi

Tabel Ringkasan Kelas memakai `LengthAwarePaginator` dengan nama parameter
`kelas_page` (agar tidak bertabrakan dengan tabel lain di halaman yang sama).
`dashboard/partials/pagination.blade.php` mendapat mode baru `urlForPage` yang
merender `<a href>` dari `$paginator->url()`, sehingga paginasi **berfungsi tanpa
JavaScript**. Mode lama (tombol + AJAX) tidak berubah.

## 4. Komponen yang dipakai ulang

| Komponen | Dipakai oleh |
| --- | --- |
| `dashboard.layouts.app` (header & sidebar) | seluruh role, tanpa duplikasi |
| `dashboard.partials.page-header` | judul + breadcrumb |
| `components/stat-card` | kartu ringkasan 125px |
| `dashboard.sekolah.partials.tabel-kelas` | Dashboard & Kelola Kelas |
| `dashboard.partials.pagination` | seluruh tabel |
| `assets/image/jurnal/icon-eye.svg` | tombol aksi (aset existing) |

Ikon kartu memakai kelas mask `.stat-icon-*` di `public/assets/css/style.css`
(pola `.menu-icon` yang sudah dipakai sidebar), sehingga ikon otomatis berwarna
putih di atas tile berwarna tanpa perlu berkas SVG baru per warna.

## 5. Berkas terkait

| Berkas | Peran |
| --- | --- |
| `app/Http/Controllers/SekolahDashboardController.php` | Controller halaman sekolah |
| `app/Services/SekolahDashboardService.php` | Perhitungan ringkasan & daftar |
| `resources/views/dashboard/sekolah/index.blade.php` | Dashboard |
| `resources/views/dashboard/sekolah/kelas.blade.php` | Kelola Kelas |
| `resources/views/dashboard/sekolah/kelas-detail.blade.php` | Detail kelas |
| `resources/views/dashboard/sekolah/surat-pengantar.blade.php` | Surat Pengantar |
| `resources/views/dashboard/sekolah/partials/tabel-kelas.blade.php` | Tabel Ringkasan Kelas |
| `resources/views/components/stat-card.blade.php` | Kartu ringkasan |
| `resources/views/dashboard/layouts/menu/sekolah.blade.php` | Sidebar 3 menu |
| `tests/Feature/SekolahDashboardTest.php` | Test dashboard sekolah |

## 6. Catatan verifikasi

Test suite **belum dapat dijalankan** pada sesi ini karena perintah `php`
ditolak sandbox. Jalankan:

```sh
php artisan test --filter=SekolahDashboardTest
```