{{-- Dashboard --}}
<a href="{{ route('perusahaan.dashboard') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-base transition-all duration-150 {{ request()->routeIs('perusahaan.dashboard') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-perusahaan-dashboard" aria-hidden="true"></span>
    <span>Dashboard</span>
</a>

{{-- Kelola Siswa PKL --}}
<a href="{{ route('perusahaan.kelola-siswa') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-base transition-all duration-150 {{ request()->routeIs('perusahaan.kelola-siswa*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-perusahaan-siswa" aria-hidden="true"></span>
    <span>Kelola Siswa PKL</span>
</a>

{{-- Absensi Siswa PKL --}}
<a href="{{ route('perusahaan.absensi') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-base transition-all duration-150 {{ request()->routeIs('perusahaan.absensi*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-perusahaan-absensi" aria-hidden="true"></span>
    <span>Absensi Siswa PKL</span>
</a>

{{-- Jurnal Siswa PKL --}}
<a href="{{ route('perusahaan.jurnal') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-base transition-all duration-150 {{ request()->routeIs('perusahaan.jurnal*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-perusahaan-jurnal" aria-hidden="true"></span>
    <span>Jurnal Siswa PKL</span>
</a>

{{-- Unit & Jam Kerja --}}
<a href="{{ route('perusahaan.unit-kerja') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-base transition-all duration-150 {{ request()->routeIs('perusahaan.unit-kerja*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-perusahaan-divisi" aria-hidden="true"></span>
    <span>Unit &amp; Jam Kerja</span>
</a>

{{-- Lowongan PKL: halaman pengajuan tidak punya menu sendiri lagi, karena
     diakses lewat tombol "Lihat Pengajuan" pada kartu lowongan. Route pengajuan
     tetap menyalakan menu ini supaya posisi halaman jelas. --}}
<a href="{{ route('perusahaan.lowongan') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-base transition-all duration-150 {{ request()->routeIs('perusahaan.lowongan*', 'perusahaan.pengajuan*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-perusahaan-lowongan" aria-hidden="true"></span>
    <span>Lowongan PKL</span>
</a>

{{-- Profil Perusahaan sengaja tidak punya menu sidebar: halaman ini dibuka
     lewat kartu profil di header (lihat dashboard.layouts.navbar). --}}