{{-- Dashboard --}}
<a href="{{ route('dashboard.siswa') }}"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm transition-all duration-150 {{ request()->routeIs('dashboard', 'dashboard.siswa') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'text-slate-600 font-medium hover:bg-slate-50 hover:text-slate-900' }}">
    <img src="{{ asset('assets/image/icon/dashboard.svg') }}" alt="dashboard">
    <span>Dashboard</span>
</a>

{{-- Absensi --}}
<a href="#"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-all duration-150">
    <img src="{{ asset('assets/image/icon/absent.svg') }}" alt="absensi">
    <span>Absensi</span>
</a>

{{-- Jurnal --}}
<a href="#"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-all duration-150">
    <img src="{{ asset('assets/image/icon/journal.svg') }}" alt="jurnal">
    <span>Jurnal</span>
</a>

{{-- Mitra PKL Saya --}}
<a href="#"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-all duration-150">
    <img src="{{ asset('assets/image/icon/mitra_pkl.svg') }}" alt="mitra pkl">
    <span>Mitra PKL Saya</span>
</a>

{{-- Cari Lowongan --}}
<a href="#"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-all duration-150">
    <img src="{{ asset('assets/image/icon/magnifying_glass_dashboard.svg') }}" alt="cari lowongan">
    <span>Cari Lowongan</span>
</a>

{{-- Daftar Perusahaan --}}
<a href="#"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-all duration-150">
    <img src="{{ asset('assets/image/icon/company_list.svg') }}" alt="daftar perusahaan">
    <span>Daftar Perusahaan</span>
</a>
