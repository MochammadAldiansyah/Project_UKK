<?php


use App\Http\Controllers\AdminVerifikasiPerusahaanController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PerusahaanAbsensiController;
use App\Http\Controllers\PerusahaanJurnalController;
use App\Http\Controllers\PerusahaanLowonganController;
use App\Http\Controllers\PerusahaanPengajuanController;
use App\Http\Controllers\PerusahaanProfilController;
use App\Http\Controllers\PerusahaanSiswaController;
use App\Http\Controllers\PerusahaanUnitKerjaController;
use App\Http\Controllers\PembimbingDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SekolahDashboardController;
use App\Http\Controllers\SiswaDashboardController;
use App\Http\Controllers\SiswaJurnalController;
use App\Http\Controllers\SiswaLowonganController;
use App\Http\Controllers\SiswaProfilController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing.landing');
});

Route::get('/landing', [LandingController::class, 'index'])->name('landing');

Route::get('/dashboard', function (Request $request) {
    $user = $request->user();
    if ($user->roles()->doesntExist()) {
        $user->assignRole('siswa');
    }

    return redirect($user->dashboardRoute());
})->middleware(['auth'])->name('dashboard');

Route::middleware(['auth', 'role:siswa'])->prefix('dashboard/siswa')->group(function () {
    Route::get('/', [SiswaDashboardController::class, 'index'])->name('dashboard.siswa');
    Route::get('/absensi', [SiswaDashboardController::class, 'absensi'])->name('dashboard.siswa.absensi');
    Route::post('/absensi', [SiswaDashboardController::class, 'storeAbsensi'])->name('dashboard.siswa.absensi.store');
    Route::post('/absensi/izin', [SiswaDashboardController::class, 'storeIzin'])->name('dashboard.siswa.absensi.izin');
    Route::get('/absensi/export', [SiswaDashboardController::class, 'exportAbsensi'])->name('dashboard.siswa.absensi.export');
    Route::get('/jurnal', [SiswaJurnalController::class, 'index'])->name('dashboard.siswa.jurnal');
    Route::post('/jurnal', [SiswaJurnalController::class, 'store'])->name('dashboard.siswa.jurnal.store');
    Route::get('/jurnal/export', [SiswaJurnalController::class, 'export'])->name('dashboard.siswa.jurnal.export');
    Route::get('/jurnal/{jurnal}', [SiswaJurnalController::class, 'show'])->name('dashboard.siswa.jurnal.show');
    Route::get('/mitra-pkl', [SiswaLowonganController::class, 'mitra'])->name('dashboard.siswa.mitra-pkl');
    Route::get('/profil', [SiswaProfilController::class, 'edit'])->name('dashboard.siswa.profil');
    // Sengaja POST, bukan PUT: PHP tidak mengurai multipart/form-data pada PUT
    // sehingga unggahan foto & CV tidak akan pernah sampai ke server.
    Route::post('/profil', [SiswaProfilController::class, 'update'])->name('dashboard.siswa.profil.update');
    Route::get('/cari-lowongan', [SiswaLowonganController::class, 'index'])->name('dashboard.siswa.lowongan');
    Route::get('/cari-lowongan/{lowongan}/pengajuan', [SiswaLowonganController::class, 'pengajuan'])->whereNumber('lowongan')->name('dashboard.siswa.lowongan.pengajuan');
    Route::get('/cari-lowongan/{lowongan}', [SiswaLowonganController::class, 'show'])->whereNumber('lowongan')->name('dashboard.siswa.lowongan.show');
    Route::post('/cari-lowongan/{lowongan}/ajukan', [SiswaLowonganController::class, 'storePengajuan'])->whereNumber('lowongan')->name('dashboard.siswa.lowongan.ajukan');
    Route::get('/daftar-perusahaan', [SiswaLowonganController::class, 'perusahaanIndex'])->name('dashboard.siswa.perusahaan');
    Route::get('/daftar-perusahaan/{perusahaan}', [SiswaLowonganController::class, 'perusahaanShow'])->whereNumber('perusahaan')->name('dashboard.siswa.perusahaan.show');
});

Route::middleware(['auth', 'role:admin'])->prefix('dashboard/admin')->group(function () {
    Route::get('/', [AdminVerifikasiPerusahaanController::class, 'index'])->name('admin.dashboard');
    // Alias lama halaman antrean verifikasi; isinya sama dengan admin.dashboard.
    Route::get('/verifikasi-perusahaan', [AdminVerifikasiPerusahaanController::class, 'index'])->name('admin.verifikasi-perusahaan');
    Route::get('/verifikasi-perusahaan/export', [AdminVerifikasiPerusahaanController::class, 'export'])->name('admin.verifikasi-perusahaan.export');
    Route::get('/verifikasi-perusahaan/{perusahaan}/detail', [AdminVerifikasiPerusahaanController::class, 'detail'])->whereNumber('perusahaan')->name('admin.verifikasi-perusahaan.detail');
    Route::patch('/verifikasi-perusahaan/{perusahaan}', [AdminVerifikasiPerusahaanController::class, 'decide'])->whereNumber('perusahaan')->name('admin.verifikasi-perusahaan.putus');
});

Route::middleware(['auth', 'role:perusahaan'])->prefix('dashboard/perusahaan')->group(function () {
    Route::view('/', 'dashboard.perusahaan.index')->name('perusahaan.dashboard');
    Route::get('/profil', [PerusahaanProfilController::class, 'edit'])->name('perusahaan.profil');
    // Sengaja POST, bukan PUT: form memuat unggahan logo & dokumen NIB, dan PHP
    // tidak mengurai multipart/form-data pada PUT.
    Route::post('/profil', [PerusahaanProfilController::class, 'update'])->name('perusahaan.profil.update');
    Route::post('/profil/verifikasi', [PerusahaanProfilController::class, 'ajukanVerifikasi'])->name('perusahaan.profil.verifikasi');
    Route::get('/kelola-siswa', [PerusahaanSiswaController::class, 'index'])->name('perusahaan.kelola-siswa');
    Route::get('/absensi', [PerusahaanAbsensiController::class, 'index'])->name('perusahaan.absensi');
    Route::get('/absensi/export', [PerusahaanAbsensiController::class, 'export'])->name('perusahaan.absensi.export');
    Route::get('/absensi/izin/{student}', [PerusahaanAbsensiController::class, 'leaveDetail'])->name('perusahaan.absensi.izin.detail');
    Route::get('/jurnal', [PerusahaanJurnalController::class, 'index'])->name('perusahaan.jurnal');
    Route::get('/jurnal/export', [PerusahaanJurnalController::class, 'export'])->name('perusahaan.jurnal.export');
    Route::get('/jurnal/{jurnal}', [PerusahaanJurnalController::class, 'show'])->name('perusahaan.jurnal.show');
    Route::get('/unit-kerja', [PerusahaanUnitKerjaController::class, 'index'])->name('perusahaan.unit-kerja');
    Route::post('/unit-kerja', [PerusahaanUnitKerjaController::class, 'store'])->name('perusahaan.unit-kerja.store');
    Route::put('/unit-kerja/jam-kerja', [PerusahaanUnitKerjaController::class, 'updateJamKerja'])->name('perusahaan.unit-kerja.jam-kerja');
    Route::get('/unit-kerja/{workUnit}', [PerusahaanUnitKerjaController::class, 'show'])->whereNumber('workUnit')->name('perusahaan.unit-kerja.detail');
    Route::put('/unit-kerja/{workUnit}', [PerusahaanUnitKerjaController::class, 'update'])->whereNumber('workUnit')->name('perusahaan.unit-kerja.update');
    Route::delete('/unit-kerja/{workUnit}', [PerusahaanUnitKerjaController::class, 'destroy'])->whereNumber('workUnit')->name('perusahaan.unit-kerja.destroy');
    Route::get('/lowongan', [PerusahaanLowonganController::class, 'index'])->name('perusahaan.lowongan');
    Route::get('/lowongan/buat', [PerusahaanLowonganController::class, 'create'])->name('perusahaan.lowongan.buat');
    Route::get('/lowongan/{lowongan}/edit', [PerusahaanLowonganController::class, 'edit'])->whereNumber('lowongan')->name('perusahaan.lowongan.edit');
    Route::post('/lowongan', [PerusahaanLowonganController::class, 'store'])->name('perusahaan.lowongan.store');
    Route::get('/lowongan/{lowongan}', [PerusahaanLowonganController::class, 'show'])->whereNumber('lowongan')->name('perusahaan.lowongan.show');
    Route::put('/lowongan/{lowongan}', [PerusahaanLowonganController::class, 'update'])->whereNumber('lowongan')->name('perusahaan.lowongan.update');
    Route::delete('/lowongan/{lowongan}', [PerusahaanLowonganController::class, 'destroy'])->whereNumber('lowongan')->name('perusahaan.lowongan.destroy');
    // Nama route lama dipertahankan sebagai alias; implementasinya kini satu di unit-kerja.
    Route::put('/jam-kerja', [PerusahaanUnitKerjaController::class, 'updateJamKerja'])->name('perusahaan.jam-kerja.update');
    Route::post('/hari-libur', [PerusahaanLowonganController::class, 'storeHariLibur'])->name('perusahaan.hari-libur.store');
    Route::delete('/hari-libur/{hariLibur}', [PerusahaanLowonganController::class, 'destroyHariLibur'])->whereNumber('hariLibur')->name('perusahaan.hari-libur.destroy');
    Route::get('/pengajuan', [PerusahaanPengajuanController::class, 'index'])->name('perusahaan.pengajuan');
    Route::patch('/pengajuan/{pengajuan}', [PerusahaanPengajuanController::class, 'process'])->whereNumber('pengajuan')->name('perusahaan.pengajuan.process');
});

Route::middleware(['auth', 'role:pembimbing'])->prefix('dashboard/pembimbing')->group(function () {
    Route::get('/', [PembimbingDashboardController::class, 'index'])->name('pembimbing.dashboard');
    Route::get('/kelas', [PembimbingDashboardController::class, 'kelas'])->name('pembimbing.kelas');
    Route::get('/kelas/siswa/{siswa}', [PembimbingDashboardController::class, 'detailSiswa'])
        ->whereNumber('siswa')->name('pembimbing.kelas.siswa');
});

Route::middleware(['auth', 'role:sekolah'])->prefix('dashboard/sekolah')->group(function () {
    Route::get('/', [SekolahDashboardController::class, 'index'])->name('sekolah.dashboard');
    Route::get('/kelas', [SekolahDashboardController::class, 'kelasIndex'])->name('sekolah.kelas');
    Route::post('/kelas', [SekolahDashboardController::class, 'kelasStore'])->name('sekolah.kelas.store');
    Route::get('/email-pembimbing', [SekolahDashboardController::class, 'emailPembimbing'])->name('sekolah.email-pembimbing');
    Route::get('/email-siswa', [SekolahDashboardController::class, 'emailSiswa'])->name('sekolah.email-siswa');
    Route::get('/kelas/{kelas}', [SekolahDashboardController::class, 'kelas'])->whereNumber('kelas')->name('sekolah.kelas.detail');
    Route::put('/kelas/{kelas}', [SekolahDashboardController::class, 'kelasUpdate'])->whereNumber('kelas')->name('sekolah.kelas.update');
    Route::put('/kelas/{kelas}/pembimbing', [SekolahDashboardController::class, 'pembimbingUpdate'])->whereNumber('kelas')->name('sekolah.pembimbing.update');
    Route::post('/kelas/{kelas}/siswa', [SekolahDashboardController::class, 'siswaStore'])->whereNumber('kelas')->name('sekolah.siswa.store');
    Route::post('/kelas/{kelas}/siswa/import', [SekolahDashboardController::class, 'siswaImport'])->whereNumber('kelas')->name('sekolah.siswa.import');
    Route::put('/kelas/{kelas}/siswa/{siswa}', [SekolahDashboardController::class, 'siswaUpdate'])->whereNumber('kelas')->whereNumber('siswa')->name('sekolah.siswa.update');
    Route::delete('/kelas/{kelas}/siswa/{siswa}', [SekolahDashboardController::class, 'siswaDestroy'])->whereNumber('kelas')->whereNumber('siswa')->name('sekolah.siswa.destroy');
    Route::post('/kelas/{kelas}/siswa/{siswa}/reset-sandi', [SekolahDashboardController::class, 'siswaResetSandi'])->whereNumber('kelas')->whereNumber('siswa')->name('sekolah.siswa.reset-sandi');
    Route::get('/kelas/{kelas}/siswa/{siswa}', [SekolahDashboardController::class, 'siswaDetail'])->whereNumber('kelas')->whereNumber('siswa')->name('sekolah.siswa.detail');
    Route::get('/surat-pengantar', [SekolahDashboardController::class, 'suratPengantar'])->name('sekolah.surat-pengantar');
    Route::view('/surat-pengantar/preview', 'dashboard.sekolah.surat-preview')
        ->name('sekolah.surat-pengantar.preview');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});



require __DIR__.'/auth.php';


