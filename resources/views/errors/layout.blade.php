{{--
    Layout halaman error (400/401/403/404/408/500/502).
    Ukuran & warna diukur dari ekspor Figma node 1895:3180 (frame 1512x982):
    ilustrasi 3D -> kode Urbanist ExtraBold 128px, box 195x154 (#333) -> judul 35px PJS 600 (#3d444e)
    -> pesan 20px PJS 400 (#566984) -> tombol #2563eb.

    Data dari view turunan:
    - $kode   : kode HTTP ("404", "400", ...)
    - $judul  : judul error ("Page Not Found", ...)
    - $pesan  : deskripsi singkat
    - $aksi   : "beranda" | "login" | "refresh"
--}}
@php
    // Ukuran kotak ilustrasi = ukuran ink di Figma (CSS px, aset disimpan 2x).
    $ukuranIlustrasi = [
        '400' => [360, 230],
        '401' => [409, 257],
        '403' => [348, 251],
        '404' => [418, 251],
        '408' => [385, 273],
        '500' => [429, 261],
        '502' => [442, 259],
    ][$kode] ?? [418, 251];
    $tinggiTombol = $aksi === 'refresh' ? 'h-10' : 'h-[34px]';
    $ikon = match ($aksi) {
        'login' => ['assets/image/icon/arrow-right-white.svg', 'h-4 w-4', 'gap-[12px]'],
        'refresh' => [null, 'h-[22px] w-[22px]', 'gap-[11px]'],
        default => ['assets/image/icon/arrow-left-white.svg', 'h-4 w-4', 'gap-[12px]'],
    };
    // Pengguna yang sudah login dikembalikan ke dashboard sesuai rolenya
    // (lewat route `dashboard`), tamu ke halaman beranda. Request tanpa sesi
    // (mis. URL yang tidak cocok dengan route mana pun) tetap aman ke `/`.
    $berandaUrl = request()->hasSession() && auth()->check()
        ? route('dashboard')
        : url('/');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $kode }} - {{ $judul }} | {{ config('app.name', 'Portal PKL SMK') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Urbanist:wght@700;800&display=swap"
        rel="stylesheet" />

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}">

    {{-- Jangan sampai halaman error ikut gagal bila aset Vite belum dibangun. --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>

<body class="bg-white font-['Plus_Jakarta_Sans'] text-slate-900 antialiased">
    <main class="min-h-screen w-full flex flex-col items-center justify-center px-4 py-10 text-center">
        <img src="{{ asset('assets/image/error/' . $kode . '-3d.png') }}" alt=""
            width="{{ $ukuranIlustrasi[0] }}" height="{{ $ukuranIlustrasi[1] }}"
            class="block max-w-full select-none" loading="eager">

        {{-- Inline style: preflight app.css (Vite) mengalahkan utility CDN untuk h1/h2. --}}
        <h1 class="mt-[16px] -mb-[10px] flex h-[154px] w-[195px] items-center justify-center font-urbanist text-[#333333]"
            style="font-size:128px;line-height:154px;font-weight:800">
            {{ $kode }}
        </h1>

        <h2 class="-mt-[20px] -mb-[10px] text-[#3d444e]"
            style="font-size:35px;line-height:1.15;font-weight:600;letter-spacing:-0.02em">
            {{ $judul }}
        </h2>

        <p class="mt-[13px] max-w-[685px] text-[20px] leading-[1.4] font-normal text-[#566984]">
            {{ $pesan }}
        </p>

        <div class="mt-[30px]">
            @if ($aksi === 'refresh')
                <button type="button" onclick="window.location.reload()"
                    class="inline-flex {{ $tinggiTombol }} cursor-pointer items-center {{ $ikon[2] }} rounded-[8px] bg-[#2563eb] px-[13px] text-sm font-medium text-white transition-colors hover:bg-[#316ef3] active:bg-[#3809b5]">
                    <svg class="{{ $ikon[1] }}" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-3.1-6.8" />
                        <path d="M21 4v4.5h-4.5" />
                    </svg>
                    <span>Coba Lagi</span>
                </button>
            @else
                <a href="{{ $aksi === 'login' ? route('login') : $berandaUrl }}"
                    class="inline-flex {{ $tinggiTombol }} items-center {{ $ikon[2] }} rounded-[8px] bg-[#2563eb] px-[13px] text-sm font-medium text-white transition-colors hover:bg-[#316ef3] active:bg-[#3809b5]">
                    <img src="{{ asset($ikon[0]) }}" alt="" width="16" height="16" class="{{ $ikon[1] }}">
                    <span>{{ $aksi === 'login' ? 'Masuk Sekarang' : 'Kembali Ke Beranda' }}</span>
                </a>
            @endif
        </div>
    </main>
</body>

</html>
