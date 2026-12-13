# Implementasi Unit Kerja, Jam Kerja, Lowongan, Pengajuan, dan Penempatan PKL

Dokumen ini merangkum hasil implementasi integrasi antar modul PKL pada proyek ini.
Fokus pekerjaan: **mengaktifkan fungsi sistem dengan data database nyata tanpa
mengubah desain UI/UX** yang sudah ada.

---

## 1. Hasil Audit Struktur Proyek

| Aspek | Kondisi |
|---|---|
| Framework | Laravel 13, PHP 8.4/8.5, Spatie Permission (role: admin, siswa, perusahaan, pembimbing, sekolah) |
| Autentikasi | Breeze + Google OAuth + OTP reset password |
| Frontend | Blade + Tailwind CDN v4 + Alpine; JS per-halaman di `public/assets/js` |
| Pola backend | Controller (request/response) → Service (business logic) → Model (relasi) |
| Testing | PHPUnit, `RefreshDatabase`, SQLite in-memory (`phpunit.xml`) |

### Kondisi sebelum pekerjaan

| Komponen diminta | Kondisi awal |
|---|---|
| Konfigurasi jam kerja perusahaan | Ada, **tanpa** kolom istirahat & hari kerja |
| Unit kerja | **Belum ada tabel, route, controller, atau service** |
| Pembimbing | Hanya kolom teks di `siswa_profiles` |
| Relasi lowongan → unit | **Belum ada** |
| Penempatan PKL | Menumpang di `siswa_profiles` (`perusahaan_id`, `lowongan_id`, `tanggal_mulai_pkl`) |
| Halaman Unit & Jam Kerja | `Route::view` dengan data slicing 100% **dummy**; modal tidak submit |
| Halaman detail unit | `Route::view` dengan data **dummy** |
| Absensi & Jurnal | Sudah terhubung `siswa_profiles` (bukan penempatan) |

> Catatan penting: halaman Absensi & Jurnal **sudah** berjalan sebelum pekerjaan ini
> (dengan gate `siswa_profiles.perusahaan_id`). Pekerjaan ini memindahkan sumber
> kebenaran penempatan ke tabel `pkl_placements` **tanpa mengubah tampilannya**.

---

## 2. Tabel Database yang Dibuat / Dimodifikasi

### Dibuat

**`work_units`** — unit kerja (divisi) milik perusahaan.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `perusahaan_id` | FK → `perusahaans` | cascadeOnDelete |
| `nama`, `deskripsi` | string / text | |
| `pembimbing_nama`, `pembimbing_hp` | string nullable | pembimbing industri unit |
| `jam_masuk_mulai`, `jam_masuk_selesai`, `jam_pulang` | time | jadwal unit |
| `istirahat_mulai`, `istirahat_selesai` | time nullable | |
| `hari_kerja` | json nullable | mis. `["Senin","Selasa"]` |
| `is_active` | boolean | nonaktif = tidak ditawarkan untuk lowongan baru |
| `timestamps` | | index: `(perusahaan_id, is_active)` |

**`pkl_placements`** — entitas penempatan PKL (hasil penerimaan pengajuan).

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint PK | |
| `pengajuan_id` | FK → `pengajuans`, **unique**, nullable | nullOnDelete; 1 pengajuan = 1 penempatan |
| `user_id` | FK → `users` | cascadeOnDelete |
| `perusahaan_id` | FK → `perusahaans` | cascadeOnDelete |
| `lowongan_id` | FK → `lowongans` nullable | nullOnDelete |
| `work_unit_id` | FK → `work_units` nullable | nullOnDelete (unit boleh dinonaktifkan) |
| `pembimbing_nama`, `pembimbing_hp` | string nullable | **snapshot** saat diterima |
| `tanggal_mulai`, `tanggal_selesai` | date nullable | periode PKL |
| `jam_masuk_mulai`, `jam_masuk_selesai`, `jam_pulang` | time | **snapshot** jadwal |
| `istirahat_mulai`, `istirahat_selesai` | time nullable | **snapshot** |
| `hari_kerja` | json nullable | **snapshot** |
| `status` | string(20) | `active` / `completed` |
| `timestamps` | | index: `(perusahaan_id,status)`, `(user_id,status)`, `(work_unit_id)` |

### Dimodifikasi

- **`perusahaans`** — tambah `istirahat_mulai`, `istirahat_selesai` (time nullable), `hari_kerja` (json).
- **`lowongans`** — tambah `work_unit_id` (FK nullable → `work_units`, nullOnDelete).

### Migrasi backfill

Migrasi `pkl_placements` memindahkan data penempatan lama dari `siswa_profiles`
ke tabel baru (idempoten: hanya membuat baris untuk siswa yang belum punya
penempatan). Data lama **tidak dihapus**, hanya disalin, agar aman.

---

## 3. Relasi Antartabel

```
Perusahaan
 ├─ hasMany WorkUnit        (work_units.perusahaan_id)
 ├─ hasMany Lowongan
 └─ hasMany PklPlacement

WorkUnit
 ├─ belongsTo Perusahaan
 ├─ hasMany Lowongan        (lowongans.work_unit_id)
 └─ hasMany PklPlacement

Lowongan
 ├─ belongsTo Perusahaan, WorkUnit
 ├─ hasMany Pengajuan
 └─ hasMany PklPlacement

Pengajuan
 ├─ belongsTo User, Lowongan, Perusahaan
 └─ hasOne  PklPlacement    (pkl_placements.pengajuan_id)

PklPlacement
 ├─ belongsTo User, Perusahaan, Lowongan, WorkUnit, Pengajuan
 └─ absensis()/jurnals() → riwayat siswa (via user_id)

User
 ├─ activePlacement()  → PklPlacement status active (latestOfMany)
 └─ placements()       → seluruh penempatan (riwayat)
```

Aturan integritas yang diterapkan:
- **Unique** `pkl_placements.pengajuan_id` → mustahil duplikasi penempatan.
- **nullOnDelete** pada `work_unit_id`/`lowongan_id` → unit boleh dinonaktifkan
  tanpa menghapus riwayat absensi & jurnal siswa.
- **cascadeOnDelete** pada `user_id`/`perusahaan_id` → data turun saat entitas induk hilang.

---

## 4. Endpoint API yang Dibuat / Diperbarui

Semua di bawah middleware `auth` + `role:perusahaan`.

| Method | Route | Nama | Fungsi |
|---|---|---|---|
| GET | `/dashboard/perusahaan/unit-kerja` | `perusahaan.unit-kerja` | Daftar unit + jam kerja (HTML/JSON) |
| POST | `/dashboard/perusahaan/unit-kerja` | `perusahaan.unit-kerja.store` | Buat unit |
| GET | `/dashboard/perusahaan/unit-kerja/{id}` | `perusahaan.unit-kerja.detail` | Detail unit + siswa |
| PUT | `/dashboard/perusahaan/unit-kerja/{id}` | `perusahaan.unit-kerja.update` | Ubah unit |
| DELETE | `/dashboard/perusahaan/unit-kerja/{id}` | `perusahaan.unit-kerja.destroy` | Nonaktifkan unit |
| PUT | `/dashboard/perusahaan/unit-kerja/jam-kerja` | `perusahaan.unit-kerja.jam-kerja` | Simpan jam kerja standar |

Route yang **diubah dari `Route::view` menjadi controller**:
- `perusahaan.unit-kerja`, `perusahaan.unit-kerja.detail`
- `perusahaan.lowongan.buat` (kini memuat daftar unit)

Route `perusahaan.jam-kerja.update` (lama) dipertahankan sebagai alias ke
`PerusahaanUnitKerjaController@updateJamKerja` — implementasinya kini **satu**
(tidak ada duplikasi logic).

---

## 5. Business Logic yang Diimplementasikan

### `WorkUnitService`
- `updateCompanyWorkHours()` — simpan jam masuk/pulang/istirahat/hari kerja perusahaan (normalisasi hari ke urutan Senin–Minggu).
- `createUnit()` — unit baru **mewarisi** jam kerja & hari kerja perusahaan bila jadwal tidak diisi.
- `updateUnit()` — ubah unit/perubahan jadwal; **tidak** menyentuh snapshot penempatan.
- `deactivateUnit()` — menolak menonaktifkan unit yang **masih punya siswa aktif** (422).

### `PlacementService`
- `createForApplication()` — buat penempatan di dalam transaksi + `lockForUpdate`; idempoten (bila penempatan sudah ada, dikembalikan).
- `resolveSchedule()` — **snapshot** jadwal: unit lebih diutamakan daripada lowongan/perusahaan.
- `syncStudentProfile()` — selaraskan `siswa_profiles` (kompatibilitas halaman lama).

### `LowonganService`
- `createVacancy()` — menerima `work_unit_id`, memvalidasi kepemilikan unit, dan mewarisi jadwal unit.
- `updateVacancy()` — menolak perubahan field terkunci; **berhenti menyalin jadwal** ke siswa (snapshot dijaga).
- `processApplication()` — penerimaan memanggil `PlacementService` dalam transaksi yang **sama**.

### `AttendanceContextService`
- `resolveScheduleForStudent()` — utamakan snapshot penempatan, fallback profil/perusahaan.
- `holidayReason()` / `holidayReasonForStudent()` — hari libur mengikuti **hari kerja** (dari snapshot unit), bukan sekadar Sabtu/Minggu.
- `syncMissingAlpha()` — Alpha otomatis hanya pada hari kerja siswa.

---

## 6. Integrasi Unit Kerja → Lowongan

1. Dropdown **Departemen** pada form lowongan kini mengambil **unit kerja milik
   perusahaan** (ID unit sebagai value), bukan daftar statis.
2. Hanya unit `is_active = true` yang ditawarkan.
3. Backend memvalidasi kepemilikan unit (`resolveOwnedUnit`): unit milik
   perusahaan lain atau unit nonaktif → **422**.
4. Saat unit dipilih, lowongan **mewarisi jadwal unit**; `divisi` diisi nama unit.

---

## 7. Integrasi Pengajuan → Penempatan

```
Perusahaan menerima pengajuan
  → validasi status masih pending (lock)
  → validasi kuota (lock)
  → createForApplication()  ── dalam transaksi yang sama
  → syncStudentProfile()
  → batalkan pengajuan pending lain milik siswa
```

Kegagalan pada pembuatan penempatan **membatalkan** perubahan status pengajuan.

---

## 8. Integrasi Penempatan → Absensi & Jurnal

- Gate akses: `hasActivePlacement()` kini memeriksa `pkl_placements` (status active),
  dengan `siswa_profiles` sebagai cadangan data lama.
- Jadwal absensi: `resolveScheduleForStudent()` memakai **snapshot penempatan**.
- Hari kerja: `resolveWorkDaysForStudent()` dari snapshot unit.
- Validasi waktu tetap **di backend** (frontend tidak dipercaya).
- Respons untuk siswa tanpa penempatan tetap sama seperti sebelumnya sehingga
  empty state frontend tampil tanpa perubahan desain.

---

## 9. File yang Dibuat, Diubah, dan Dihapus

### Dibuat
- `database/migrations/2026_12_12_000001_create_work_units_table.php`
- `database/migrations/2026_12_12_000002_create_pkl_placements_table.php`
- `app/Models/WorkUnit.php`, `app/Models/PklPlacement.php`
- `app/Services/WorkUnitService.php`, `app/Services/PlacementService.php`
- `app/Http/Controllers/PerusahaanUnitKerjaController.php`
- `app/Http/Requests/Perusahaan/SaveWorkUnitRequest.php`
- `tests/Feature/UnitKerjaIntegrationTest.php`

### Diubah
- `app/Models/Perusahaan.php`, `Lowongan.php`, `Pengajuan.php`, `User.php`
- `app/Services/LowonganService.php`, `AttendanceService.php`
- `app/Services/Attendance/AttendanceContextService.php`, `StudentAttendanceService.php`
- `app/Http/Controllers/PerusahaanLowonganController.php`, `PerusahaanSiswaController.php`,
  `SiswaLowonganController.php`
- `app/Http/Requests/Perusahaan/SaveLowonganRequest.php`, `UpdateJamKerjaRequest.php`
- `resources/views/dashboard/perusahaan/unit-kerja.blade.php`,
  `unit-kerja-detail.blade.php`, `lowongan-buat.blade.php`
- Partial: `unit-kerja-create-modal`, `unit-kerja-edit-modal`,
  `jam-kerja-edit-modal`, `jam-kerja-fields`
- `public/assets/js/perusahaan/unit-kerja.js`, `public/assets/js/lowongan/create.js`
- `routes/web.php`, `database/seeders/DatabaseSeeder.php`

### Dihapus (setelah audit dependensi)
- Method `LowonganService::updateCompanyWorkHours()` — duplikat `WorkUnitService`.
- Method `PerusahaanLowonganController::updateJamKerja()` — duplikat; route dialihkan.

---

## 10. Dummy Data yang Dihapus

| Lokasi | Dummy yang dihapus |
|---|---|
| `unit-kerja.blade.php` | `$statistik` (4/55), `$hariKerja`, `$jamKerja`, `$unitKerja` (Engineering/Desain hardcoded) |
| `unit-kerja-detail.blade.php` | `$unit`, `$hariKerja`, `$jamKerjaUnit`, `$siswa` (Nathan/Jekli/Zackly) |
| `lowongan-buat.blade.php` | Daftar departemen statis (`Teknologi Informasi`, dll.) |
| `DatabaseSeeder` | Nilai jam kerja perusahaan kini termasuk istirahat & hari kerja |

---

## 11. Hasil Testing

Test baru `tests/Feature/UnitKerjaIntegrationTest.php` (13 skenario) mencakup:
CRUD unit + warisan jam kerja, jam kerja standar (istirahat & hari kerja),
isolasi lintas perusahaan, hitungan siswa unit **hanya dari penempatan aktif**,
validasi unit milik sendiri, jam lowongan dari unit, unit nonaktif ditolak,
penempatan tunggal + snapshot, snapshot tidak berubah saat jadwal unit diubah,
unit dengan siswa aktif tidak bisa dinonaktifkan, kuota lintas penempatan,
siswa tanpa penempatan ditolak, siswa dengan penempatan bisa absen,
render halaman unit dari DB, dan dropdown hanya memuat unit sendiri.

> **STATUS VERIFIKASI:** `php artisan migrate` dan pengujian otomatis **belum
> dijalankan** pada sesi ini karena perintah shell diblokir oleh sandbox
> environment (classifier perintah tidak tersedia). Jalankan sendiri:
>
> ```sh
> php artisan migrate
> php artisan test
> ```
>
> Semua perubahan ditulis dengan membaca kode; belum ada bukti eksekusi.
> Silakan laporkan bila ada test yang gagal agar diperbaiki.

---

## 12. Error yang Ditemukan dan Penyelesaian

| Temuan | Penyelesaian |
|---|---|
| Route edit/detail unit berupa `Route::view` (data dummy) | Diganti controller + query database |
| `updateVacancy` menyalin jadwal ke `siswa_profiles` | Dihapus; jadwal siswa dijaga sebagai snapshot |
| `holidayReason` meng-hardcode Sabtu/Minggu | Mengikuti hari kerja snapshot unit |
| `updateCompanyWorkHours` duplikat di dua service | Dihapus dari `LowonganService` |
| `kelola-siswa` & `mitra` membaca penempatan dari profil | Dialihkan membaca `pkl_placements` (fallback profil) |
| Import mati (`SiswaProfile`, `UpdateJamKerjaRequest`, `PengajuanStatus`) | Dihapus setelah audit dependensi |

---

## 13. Fitur yang Belum Selesai / Keterbatasan

1. **Halaman Unit & Jam Kerja — mode "Ikuti jam kerja perusahaan"** pada detail unit
   masih berupa radio dekoratif dari desain; belum menjadi pilihan tersimpan.
   Penamaan desain dipertahankan apa adanya sesuai aturan tidak mengubah UI.
2. **CRUD pembimbing sebagai entitas** belum dibuat. Prompt memintanya, tetapi repo
   menyimpan pembimbing sebagai kolom (nama+HP) di unit; tabel `pembimbing` terpisah
   belum ada dan pembuatan tabel baru tanpa kebutuhan jelas dihindari.
3. **Statistik "Unit Aktif (Hari ini)"** diubah menjadi "Unit Aktif" (jumlah unit
   `is_active`), karena data kunjungan harian per unit tidak tersedia.
4. **Verifikasi eksekusi** (migrate + test) belum dilakukan — lihat bagian 11.

---

## 14. Cara Menjalankan

```sh
php artisan migrate          # membuat work_units & pkl_placements + backfill
php artisan db:seed          # opsional: akun demo + jam kerja perusahaan
php artisan test             # menjalankan seluruh test
npm run build                # hanya bila ada perubahan aset Vite
```

Alur uji manual: login sebagai perusahaan → **Unit & Jam Kerja** → atur jam kerja
standar → tambah unit → buat lowongan (pilih unit) → login siswa → ajukan PKL →
kembali ke perusahaan → terima pengajuan → cek **Kelola Siswa PKL** & detail unit →
login siswa → Absensi/Jurnal aktif sesuai snapshot jadwal.
