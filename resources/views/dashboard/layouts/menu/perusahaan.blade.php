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

{{-- Divisi --}}
<a href="{{ route('perusahaan.divisi') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-base transition-all duration-150 {{ request()->routeIs('perusahaan.divisi*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-perusahaan-divisi" aria-hidden="true"></span>
    <span>Divisi</span>
</a>

{{-- Lowongan PKL: pakai pola bertanda bintang supaya "Buat Lowongan" dan
     halaman detail lowongan tetap menyalakan menu ini. --}}
<a href="{{ route('perusahaan.lowongan') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-base transition-all duration-150 {{ request()->routeIs('perusahaan.lowongan*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-perusahaan-lowongan" aria-hidden="true"></span>
    <span>Lowongan PKL</span>
</a>

{{-- Pengajuan PKL --}}
<a href="{{ route('perusahaan.pengajuan') }}"
    class="flex items-center gap-3 rounded-xl px-4 py-2.5 text-base transition-all duration-150 {{ request()->routeIs('perusahaan.pengajuan*') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'font-medium text-[#3d444e] hover:bg-slate-50' }}">
    <span class="menu-icon menu-icon-perusahaan-pengajuan" aria-hidden="true"></span>
    <span>Pengajuan PKL</span>
</a>