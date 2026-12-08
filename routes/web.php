<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\PerusahaanAbsensiController;
use App\Http\Controllers\PerusahaanJurnalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SiswaDashboardController;
use App\Http\Controllers\SiswaJurnalController;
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
    Route::view('/mitra-pkl', 'dashboard.siswa.mitra-pkl')->name('dashboard.siswa.mitra-pkl');
    Route::view('/cari-lowongan', 'dashboard.siswa.lowongan')->name('dashboard.siswa.lowongan');
    Route::view('/cari-lowongan/detail', 'dashboard.siswa.lowongan-detail')->name('dashboard.siswa.lowongan.detail');
    Route::view('/cari-lowongan/pengajuan', 'dashboard.siswa.lowongan-pengajuan')->name('dashboard.siswa.lowongan.pengajuan');
    Route::view('/daftar-perusahaan', 'dashboard.siswa.perusahaan')->name('dashboard.siswa.perusahaan');
    Route::view('/daftar-perusahaan/detail', 'dashboard.siswa.perusahaan-detail')->name('dashboard.siswa.perusahaan.detail');
});

Route::middleware(['auth', 'role:admin'])->prefix('dashboard/admin')->group(function () {
    Route::view('/', 'dashboard.admin.index')->name('admin.dashboard');
});

Route::middleware(['auth', 'role:perusahaan'])->prefix('dashboard/perusahaan')->group(function () {
    Route::view('/', 'dashboard.perusahaan.index')->name('perusahaan.dashboard');
    Route::view('/kelola-siswa', 'dashboard.perusahaan.kelola-siswa')->name('perusahaan.kelola-siswa');
    Route::get('/absensi', [PerusahaanAbsensiController::class, 'index'])->name('perusahaan.absensi');
    Route::get('/absensi/export', [PerusahaanAbsensiController::class, 'export'])->name('perusahaan.absensi.export');
    Route::get('/absensi/izin/{student}', [PerusahaanAbsensiController::class, 'leaveDetail'])->name('perusahaan.absensi.izin.detail');
    Route::get('/jurnal', [PerusahaanJurnalController::class, 'index'])->name('perusahaan.jurnal');
    Route::get('/jurnal/export', [PerusahaanJurnalController::class, 'export'])->name('perusahaan.jurnal.export');
    Route::get('/jurnal/{jurnal}', [PerusahaanJurnalController::class, 'show'])->name('perusahaan.jurnal.show');
    Route::view('/divisi', 'dashboard.perusahaan.index')->name('perusahaan.divisi');
    Route::view('/lowongan', 'dashboard.perusahaan.index')->name('perusahaan.lowongan');
    Route::view('/pengajuan', 'dashboard.perusahaan.index')->name('perusahaan.pengajuan');
});

Route::middleware(['auth', 'role:pembimbing'])->prefix('dashboard/pembimbing')->group(function () {
    Route::view('/', 'dashboard.pembimbing.index')->name('pembimbing.dashboard');
});

Route::middleware(['auth', 'role:sekolah'])->prefix('dashboard/sekolah')->group(function () {
    Route::view('/', 'dashboard.sekolah.index')->name('sekolah.dashboard');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});



require __DIR__.'/auth.php';


