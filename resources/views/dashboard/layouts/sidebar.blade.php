{{-- Mobile Sidebar Overlay --}}
<div
    id="sidebar-overlay"
    class="fixed inset-0 z-40 hidden bg-slate-900/40 backdrop-blur-[1px] lg:hidden"
    aria-hidden="true">
</div>

{{-- Sidebar Navigation --}}
<aside
    id="dashboard-sidebar"
    class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full bg-white border-r border-slate-200/80 flex flex-col transition-transform duration-200 ease-in-out lg:translate-x-0">

    {{-- Brand Logo --}}
    <div class="h-20 px-6 flex items-center justify-between shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
            <img src="{{ asset('assets/image/logo/logo.svg') }}" alt="Logo Portal PKL" class="h-8 w-auto select-none">
        </a>

        {{-- Close Button (Mobile) --}}
        <button
            id="sidebar-close-btn"
            type="button"
            class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 lg:hidden"
            aria-label="Tutup menu">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Navigation Links --}}
    <nav class="flex-1 px-4 py-3 space-y-1.5 overflow-y-auto" aria-label="Menu Utama">
        @include($sidebarMenuView)
    </nav>
</aside>
