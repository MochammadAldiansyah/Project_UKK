{{-- Sidebar role Sekolah.
     Hanya tiga menu sesuai desain: Dashboard, Kelola Kelas, Surat Pengantar.
     Ikon memakai kelas mask `.menu-icon-*` di base.css + dashboard/sekolah.css — pola yang sama dengan
     sidebar role perusahaan — supaya warnanya mengikuti keadaan aktif. --}}

{{-- Dashboard --}}
<a href="{{ route('sekolah.dashboard') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm transition-all duration-150 {{ request()->routeIs('sekolah.dashboard') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-dashboard" aria-hidden="true"></span>
    <span>Dashboard</span>
</a>

{{-- Kelola Kelas: pola bertanda bintang agar halaman detail kelas tetap
     menyalakan menu ini. --}}
<a href="{{ route('sekolah.kelas') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm transition-all duration-150 {{ request()->routeIs('sekolah.kelas*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-kelas-sekolah" aria-hidden="true"></span>
    <span>Kelola Kelas</span>
</a>

{{-- Surat Pengantar --}}
<a href="{{ route('sekolah.surat-pengantar') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm transition-all duration-150 {{ request()->routeIs('sekolah.surat-pengantar*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-surat" aria-hidden="true"></span>
    <span>Surat Pengantar</span>
</a>