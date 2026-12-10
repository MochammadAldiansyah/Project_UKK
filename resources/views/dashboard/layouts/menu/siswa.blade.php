{{-- Dashboard --}}
<a href="{{ route('dashboard.siswa') }}"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm transition-all duration-150 {{ request()->routeIs('dashboard', 'dashboard.siswa') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'text-slate-900 font-medium hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-dashboard" aria-hidden="true"></span>
    <span>Dashboard</span>
</a>

{{-- Absensi --}}
<a href="{{ route('dashboard.siswa.absensi') }}"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm transition-all duration-150 {{ request()->routeIs('dashboard.siswa.absensi*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'text-slate-900 font-medium hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-absent" aria-hidden="true"></span>
    <span>Absensi</span>
</a>

{{-- Jurnal --}}
<a href="{{ route('dashboard.siswa.jurnal') }}"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm transition-all duration-150 {{ request()->routeIs('dashboard.siswa.jurnal*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'text-slate-900 font-medium hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-journal" aria-hidden="true"></span>
    <span>Jurnal</span>
</a>

{{-- Mitra PKL Saya --}}
<a href="{{ route('dashboard.siswa.mitra-pkl') }}"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm transition-all duration-150 {{ request()->routeIs('dashboard.siswa.mitra-pkl*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'text-slate-900 font-medium hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-mitra" aria-hidden="true"></span>
    <span>Mitra PKL Saya</span>
</a>

{{-- Cari Lowongan: pakai pola bertanda bintang supaya halaman turunannya
     (detail lowongan & form pengajuan) tetap menyalakan menu ini. --}}
<a href="{{ route('dashboard.siswa.lowongan') }}"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm transition-all duration-150 {{ request()->routeIs('dashboard.siswa.lowongan*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'text-slate-900 font-medium hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-search" aria-hidden="true"></span>
    <span>Cari Lowongan</span>
</a>

{{-- Daftar Perusahaan --}}
<a href="{{ route('dashboard.siswa.perusahaan') }}"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm transition-all duration-150 {{ request()->routeIs('dashboard.siswa.perusahaan*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'text-slate-900 font-medium hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-company" aria-hidden="true"></span>
    <span>Daftar Perusahaan</span>
</a>
