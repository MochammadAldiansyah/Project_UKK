<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Portal PKL SMK') }} - @yield('page_title', 'Dashboard')</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Urbanist:wght@700;800&display=swap"
        rel="stylesheet" />

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <!-- External Custom CSS: dasar + gaya khusus role yang sedang login -->
    @php($roleCss = str_replace('dashboard.layouts.menu.', '', $sidebarMenuView))
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard/' . $roleCss . '.css') }}">

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>

<body class="bg-white font-['Plus_Jakarta_Sans'] text-slate-900 antialiased">
    <div class="min-h-screen flex">

        {{-- Sidebar --}}
        @include('dashboard.layouts.sidebar')

        {{-- Main Shell --}}
        <div class="flex-1 flex flex-col min-w-0 lg:pl-64">

            {{-- Navbar --}}
            @include('dashboard.layouts.navbar')

            {{-- Page Content --}}
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="{{ asset('assets/js/dashboard.js') }}"></script>
    <script src="{{ asset('assets/js/shared.js') }}"></script>
    <script src="{{ asset('assets/js/field-angka.js') }}"></script>
    <script src="{{ asset('assets/js/attachment-preview.js') }}"></script>
    <script src="{{ asset('assets/js/attendance/utils.js') }}"></script>
    <script src="{{ asset('assets/js/attendance/student-leave-modal.js') }}"></script>
    <script src="{{ asset('assets/js/attendance/student.js') }}"></script>
    <script src="{{ asset('assets/js/attendance/company.js') }}"></script>
    <script src="{{ asset('assets/js/attendance/company-izin-modal.js') }}"></script>
    <script src="{{ asset('assets/js/attendance.js') }}"></script>
    @stack('scripts')
</body>

</html>
