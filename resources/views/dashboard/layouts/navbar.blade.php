{{-- Top Navbar --}}
<header
    class="sticky top-0 z-30 h-20 bg-white border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">

    {{-- Left: Mobile Menu Trigger --}}
    <div class="flex items-center gap-3 min-w-0">
        <button id="sidebar-open-btn" type="button" aria-expanded="false" aria-controls="dashboard-sidebar"
            class="p-2 -ml-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 lg:hidden focus:outline-none"
            aria-label="Buka menu">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
    </div>

    {{-- Right: User Profile --}}
    <div id="profile-menu-wrapper" class="relative shrink-0">
        <button id="profile-menu-btn" type="button" aria-expanded="false" aria-haspopup="true"
            class="flex items-center gap-3 rounded-xl p-1.5 hover:bg-slate-50 transition-colors focus:outline-none">
            <div class="hidden sm:block text-right">
                <p class="text-sm font-semibold text-slate-800 leading-tight">{{ $navUserName }}</p>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ auth()->user()?->hasRole('perusahaan') ? 'HRD • ' . ($navUser?->perusahaan?->nama ?? '-') : $navUserSubtitle }}
                </p>
            </div>

            @if (!empty($navUser?->avatar))
                <img src="{{ asset($navUser->avatar) }}" alt="{{ $navUserName }}"
                    class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
            @else
                <div
                    class="w-10 h-10 rounded-full bg-[#4F11F0]/10 text-[#4F11F0] border border-[#4F11F0]/20 flex items-center justify-center text-sm font-bold shrink-0">
                    {{ $navUserInitials }}
                </div>
            @endif
        </button>

        {{-- Profile Dropdown --}}
        <div id="profile-menu-dropdown"
            class="hidden absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-slate-200/80 py-1.5 z-50">
            <a href="{{ route('profile.edit') }}"
                class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-slate-900">
                Profil Saya
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                    Keluar
                </button>
            </form>
        </div>
    </div>
</header>
