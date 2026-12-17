{{-- Sidebar role pembimbing: dua menu, sesuai desain. Ikon memakai kelas
     mask `.menu-icon-*` dari base.css + dashboard/pembimbing.css, pola yang
     sama dengan sidebar sekolah dan perusahaan. --}}

<a href="{{ route('pembimbing.dashboard') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm transition-all duration-150 {{ request()->routeIs('pembimbing.dashboard') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-dashboard" aria-hidden="true"></span>
    <span>Dashboard</span>
</a>

{{-- Kelola Kelas: pola bintang agar halaman turunannya ikut menyalakan menu ini. --}}
<a href="{{ route('pembimbing.kelas') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm transition-all duration-150 {{ request()->routeIs('pembimbing.kelas*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-kelas-pembimbing" aria-hidden="true"></span>
    <span>Kelola Kelas</span>
</a>