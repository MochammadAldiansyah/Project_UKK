@extends('dashboard.layouts.app')

@section('page_title', 'Detail Perusahaan')

@php
    // Data dummy (slicing). Halaman detail perusahaan belum punya backend.
    $perusahaan = [
        'nama' => 'PT Arunika Digital Nusantara',
        'industri' => 'Teknologi Informasi',
        'logo' => 'arunika.png',
        'lowongan_tersedia' => 3,
        'lokasi' => 'Surabaya, Jawa Timur',
        'deskripsi' => 'Perusahaan pengembang aplikasi web untuk UMKM dan lembaga pendidikan di Jawa Timur.',
        'didirikan' => 'Tahun 2002',
        'ukuran' => '-',
        'situs' => 'Situs PT Arunika Digital Nusantara',
        'alamat' => 'Jl. Raya Jemursari 76, Surabaya',
    ];

    $statistik = [
        ['label' => 'Didirikan', 'nilai' => $perusahaan['didirikan']],
        ['label' => 'Ukuran Perusahaan', 'nilai' => $perusahaan['ukuran']],
        ['label' => 'Industri', 'nilai' => $perusahaan['industri']],
        ['label' => 'Situs Web', 'nilai' => $perusahaan['situs']],
    ];

    $lowongan = [
        [
            'posisi' => 'Software Development',
            'mode' => 'WFH',
            'lokasi' => 'Surabaya, Jawa Timur',
            'jurusan' => 'RPL',
            'periode' => '1–23 Des 2026',
        ],
        [
            'posisi' => 'Software Development',
            'mode' => 'WFH',
            'lokasi' => 'Surabaya, Jawa Timur',
            'jurusan' => 'RPL',
            'periode' => '1–23 Des 2026',
        ],
    ];
@endphp

@section('content')
    <div class="flex flex-col gap-6 font-inter">

        <!-- Hero section -->
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-5 py-6 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] sm:px-8 sm:py-8">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="pt-2 text-2xl font-semibold leading-tight tracking-[-0.9px] text-[#3d444e] sm:text-4xl">
                    Detail Perusahaan</h1>
                <div class="flex flex-wrap items-center gap-2 text-sm text-[#434655]">
                    <span>Dashboard</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Daftar Perusahaan</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Detail Perusahaan</span>
                </div>
            </div>
            <div
                class="pointer-events-none absolute -top-24 -right-10 size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>
        </section>

        {{-- Kembali --}}
        <a href="{{ route('dashboard.siswa.perusahaan') }}"
            class="inline-flex w-fit cursor-pointer items-center gap-2 text-sm font-medium tracking-[0.12px] text-[#3d444e]">
            <img src="{{ asset('assets/image/lowongan/icon-arrow-left.svg') }}" alt="" class="size-[18px] shrink-0"
                width="18" height="18">
            Kembali Daftar Perusahaan
        </a>

        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:gap-6">

            {{-- Kolom kiri --}}
            <div class="flex flex-col gap-4 lg:flex-1 lg:min-w-0">

                {{-- Kartu perusahaan --}}
                <article
                    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[19px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <div class="flex items-start gap-[14px]">
                        <img src="{{ asset('assets/image/lowongan/' . $perusahaan['logo']) }}"
                            alt="Logo {{ $perusahaan['nama'] }}" class="size-[72px] shrink-0 object-contain" width="72"
                            height="72">
                        <div class="flex min-w-0 flex-1 flex-col gap-[3px]">
                            <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">{{ $perusahaan['nama'] }}</h2>
                            <p class="text-[13px] font-semibold leading-[18px] text-[#34445f]">{{ $perusahaan['industri'] }}
                            </p>
                            <span
                                class="mt-[2px] w-fit rounded-lg bg-[#e9effd] px-[9px] py-[4px] text-xs font-semibold leading-[17px] text-[#1e4fbc]">{{ $perusahaan['lowongan_tersedia'] }}
                                Lowongan Tersedia</span>
                        </div>
                    </div>

                    <div class="h-px w-full bg-[#e9eef5]"></div>

                    <div class="flex items-center gap-2">
                        <svg class="size-[17px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="#566984"
                            stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 21s7-4.35 7-10a7 7 0 10-14 0c0 5.65 7 10 7 10z" />
                            <circle cx="12" cy="11" r="2.6" />
                        </svg>
                        <span class="text-[13px] leading-[18px] text-[#465872]">{{ $perusahaan['lokasi'] }}</span>
                    </div>
                </article>

                {{-- Deskripsi perusahaan --}}
                <section
                    class="flex flex-col gap-[6px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[21px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <h2 class="text-[16px] font-bold leading-[23px] text-[#172640]">Deskripsi Perusahaan</h2>
                    <p class="text-sm leading-[22px] text-[#667182]">{{ $perusahaan['deskripsi'] }}</p>
                </section>

                {{-- Statistik perusahaan --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($statistik as $item)
                        <section
                            class="flex flex-col gap-[16px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[21px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                            <h2 class="text-[16px] font-bold leading-[23px] text-[#172640]">{{ $item['label'] }}</h2>
                            <div class="h-px w-full bg-[#e9eff7]"></div>

                            @if ($item['label'] === 'Situs Web')
                                {{-- ponytail: situs perusahaan belum ada; isi URL asli begitu tersedia --}}
                                <a href="#"
                                    class="text-[13px] leading-[18px] text-[#2563eb] underline underline-offset-2">
                                    {{ $item['nilai'] }}
                                </a>
                            @else
                                <p class="text-[13px] leading-[18px] text-[#667182]">{{ $item['nilai'] }}</p>
                            @endif
                        </section>
                    @endforeach
                </div>

                {{-- Daftar lowongan perusahaan --}}
                <div class="mt-2 flex flex-col gap-4">
                    <h2 class="text-[20px] font-bold leading-[28px] text-[#172640]">Lowongan di
                        {{ $perusahaan['nama'] }}</h2>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        @foreach ($lowongan as $item)
                            <article
                                class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[19px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                                <div class="flex items-start justify-between gap-[14px]">
                                    <div class="flex min-w-0 flex-1 flex-col gap-[3px]">
                                        <h3 class="text-[18px] font-bold leading-[23px] text-[#172640]">
                                            {{ $item['posisi'] }}
                                        </h3>
                                        <p class="text-[13px] font-semibold leading-[18px] text-[#172640]">
                                            {{ $perusahaan['nama'] }}</p>
                                        <p class="text-xs leading-[17px] text-[#34445f]">{{ $perusahaan['industri'] }}</p>
                                    </div>
                                    <span
                                        class="shrink-0 rounded-full bg-[#e9effd] px-[9px] py-[5px] text-[11px] font-semibold leading-[15px] text-[#1e4fbc]">{{ $item['mode'] }}</span>
                                </div>

                                <div class="h-px w-full bg-[#e9eef5]"></div>

                                <div class="flex flex-col gap-[7px]">
                                    <div class="flex items-center gap-2">
                                        <svg class="size-[17px] shrink-0" fill="none" viewBox="0 0 24 24"
                                            stroke="#566984" stroke-width="1.7">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 21s7-4.35 7-10a7 7 0 10-14 0c0 5.65 7 10 7 10z" />
                                            <circle cx="12" cy="11" r="2.6" />
                                        </svg>
                                        <span
                                            class="text-[13px] leading-[18px] text-[#465872]">{{ $item['lokasi'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <svg class="size-[17px] shrink-0" fill="none" viewBox="0 0 24 24"
                                            stroke="#566984" stroke-width="1.7">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M22 10L12 5 2 10l10 5 10-5z" />
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5" />
                                        </svg>
                                        <span
                                            class="text-[13px] leading-[18px] text-[#465872]">{{ $item['jurusan'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <svg class="size-[17px] shrink-0" fill="none" viewBox="0 0 24 24"
                                            stroke="#566984" stroke-width="1.7">
                                            <rect x="3" y="5" width="18" height="16" rx="2" />
                                            <path stroke-linecap="round" d="M8 3v4M16 3v4M3 10h18" />
                                        </svg>
                                        <span
                                            class="text-[13px] leading-[18px] text-[#465872]">{{ $item['periode'] }}</span>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                {{-- Paginasi --}}
                <section class="flex flex-wrap items-center justify-end gap-4">
                    <div class="flex items-center gap-1.5">
                        <button type="button" aria-label="Halaman sebelumnya"
                            class="flex size-9 items-center justify-center rounded-lg border border-[#e0e7f0] bg-white">
                            <img src="{{ asset('assets/image/lowongan/icon-prev.svg') }}" alt=""
                                class="h-[10px] w-[6px]" width="6" height="10">
                        </button>

                        <button type="button"
                            class="flex size-9 items-center justify-center rounded-lg border border-[#2563eb] bg-[#2563eb] text-[13px] font-semibold leading-[18px] text-white">1</button>

                        <button type="button"
                            class="flex size-9 items-center justify-center rounded-lg border border-[#e0e7f0] bg-white text-[13px] font-semibold leading-[18px] text-[#34445f]">2</button>

                        <button type="button" aria-label="Halaman berikutnya"
                            class="flex size-9 items-center justify-center rounded-lg border border-[#e0e7f0] bg-white">
                            <img src="{{ asset('assets/image/lowongan/icon-next.svg') }}" alt=""
                                class="h-[10px] w-[6px]" width="6" height="10">
                        </button>
                    </div>
                </section>
            </div>

            {{-- Kolom kanan --}}
            <aside
                class="flex flex-col gap-[10px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[19px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)] lg:w-[383px] lg:shrink-0">
                <h2 class="text-[16px] font-bold leading-[23px] text-[#172640]">Lokasi Perusahaan</h2>
                <img src="{{ asset('assets/image/lowongan/map-perusahaan.png') }}"
                    alt="Peta lokasi {{ $perusahaan['nama'] }}"
                    class="aspect-[345/165] w-full rounded-[10px] object-cover" width="345" height="165">
                <div class="flex items-start gap-[9px]">
                    <img src="{{ asset('assets/image/lowongan/icon-pin.svg') }}" alt=""
                        class="size-[18px] shrink-0" width="18" height="18">
                    <p class="flex-1 text-[13px] font-medium leading-5 text-[#465872]">{{ $perusahaan['alamat'] }}</p>
                </div>
                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($perusahaan['alamat']) }}"
                    target="_blank" rel="noopener"
                    class="inline-flex w-fit cursor-pointer items-center gap-1.5 text-[13px] font-semibold leading-[18px] text-[#2563EB]">
                    Lihat di peta
                    <img src="{{ asset('assets/image/lowongan/icon-external.svg') }}" alt="" class="size-[14px]"
                        width="14" height="14">
                </a>
            </aside>
        </div>
    </div>
@endsection
