<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Portal PKL SMK') }} - Temukan Tempat PKL Impianmu</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Urbanist:wght@600;700;800&family=Inter:wght@400;500;600&display=swap"
        rel="stylesheet" />

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/landing.css') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

<body>
    <div>
        @if (!request()->is('login') && !request()->is('register') && !request()->is('forgot-password') && !request()->is('reset-password*') && !request()->is('verify-otp') && !request()->is('new-password*'))
            @include('landing.layouts.navbar')
        @endif

        <main>
            @yield('content')
        </main>
    </div>
    @if (!request()->is('login') && !request()->is('register') && !request()->is('forgot-password') && !request()->is('reset-password*') && !request()->is('verify-otp') && !request()->is('new-password*'))
        @include('landing.layouts.footer')
    @endif

    <script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js"></script>

    <script src="{{ asset('assets/js/main.js') }}"></script>
    <script src="{{ asset('assets/js/auth.js') }}"></script>

    @stack('scripts')
</body>

</html>
