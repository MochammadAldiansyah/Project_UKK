<a href="{{ route('admin.dashboard') }}"
    class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm transition-all duration-150 {{ request()->routeIs('admin.dashboard') ? 'bg-[#2563EB] text-white font-semibold shadow-sm shadow-[#4F11F0]/25' : 'text-slate-600 font-medium hover:bg-slate-50 hover:text-slate-900' }}">
    <span class="menu-icon menu-icon-dashboard" aria-hidden="true"></span>
    <span>Verifikasi Perusahaan</span>
</a>
