@extends('dashboard.layouts.app')

@section('page_title', 'Lowongan PKL')

@php
    // Data dummy (slicing). Halaman Lowongan PKL perusahaan belum punya backend tampilan.
    $statistik = [
        ['label' => 'Total Lowongan', 'nilai' => 2, 'unit' => null, 'icon' => 'stat-total.svg', 'tile' => 'bg-[#2563eb]', 'bg' => 'bg-[#e9effd]'],
        ['label' => 'Draf Lowongan', 'nilai' => 1, 'unit' => 'Belum Diterbitkan', 'icon' => 'stat-draf.svg', 'tile' => 'bg-[#ffae00]', 'bg' => 'bg-[#fff3d9]'],
        ['label' => 'Pengajuan Masuk', 'nilai' => 6, 'unit' => 'Minggu ini', 'icon' => 'stat-pengajuan.svg', 'tile' => 'bg-[#00df52]', 'bg' => 'bg-[#e6fcee]'],
        ['label' => 'Menunggu Keputusan', 'nilai' => 4, 'unit' => 'Pengajuan', 'icon' => 'stat-belum.svg', 'tile' => 'bg-[#eb25d7]', 'bg' => 'bg-[#ffe3fc]'],
    ];

    $lowongan = [
        'dibuka' => [
            ['judul' => 'Software Development', 'perusahaan' => 'PT Arunika Digital Nusantara', 'divisi' => 'Teknologi Informasi', 'mode' => 'WFO', 'jurusan' => 'RPL', 'periode' => '1-23 Des 2026', 'kuota' => '1/3', 'pengajuan' => 3],
            ['judul' => 'Desainer Grafis', 'perusahaan' => 'PT Arunika Digital Nusantara', 'divisi' => 'Teknologi Informasi', 'mode' => 'WFO', 'jurusan' => 'DKV', 'periode' => '1-23 Des 2026', 'kuota' => '1/3', 'pengajuan' => 3],
        ],
        'draf' => [
            ['judul' => 'Desainer Grafis', 'perusahaan' => 'PT Arunika Digital Nusantara', 'divisi' => 'Teknologi Informasi', 'mode' => 'WFO', 'jurusan' => 'DKV', 'periode' => '1-23 Des 2026', 'kuota' => '1/3', 'pengajuan' => 0],
        ],
        'ditutup' => [
            ['judul' => 'Software Development', 'perusahaan' => 'PT Arunika Digital Nusantara', 'divisi' => 'Teknologi Informasi', 'mode' => 'WFO', 'jurusan' => 'RPL', 'periode' => '1-23 Des 2026', 'kuota' => '1/3', 'pengajuan' => 0],
        ],
    ];

    $tabs = [
        ['key' => 'dibuka', 'label' => 'Dibuka (2)'],
        ['key' => 'draf', 'label' => 'Draf (1)'],
        ['key' => 'ditutup', 'label' => 'Ditutup (1)'],
    ];
@endphp

@section('content')
    <div id="lowongan-perusahaan" class="flex flex-col font-inter">

        <!-- Hero section -->
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-6 py-8 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] sm:px-8">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="pt-2 text-2xl font-semibold leading-tight tracking-[-0.9px] text-[#3d444e] sm:text-4xl">
                    Lowongan PKL</h1>
                <div class="flex items-center gap-2 text-sm text-[#434655]">
                    <span>Dashboard</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Lowongan PKL</span>
                </div>
            </div>
            <div
                class="pointer-events-none absolute -top-24 -right-10 size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>
        </section>

        <!-- Ringkasan lowongan -->
        <section class="mt-[25px] grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($statistik as $stat)
                <div
                    class="relative h-[125px] overflow-clip rounded-xl {{ $stat['bg'] }} shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                    <span
                        class="absolute left-6 top-4 flex size-[38px] items-center justify-center rounded-lg {{ $stat['tile'] }}">
                        <img src="{{ asset('assets/image/perusahaan/' . $stat['icon']) }}" alt="" class="size-5"
                            width="20" height="20">
                    </span>
                    <p class="absolute left-[78px] top-[25px] text-base text-[#233b56]">{{ $stat['label'] }}</p>
                    <p class="absolute left-6 top-[72px] flex items-baseline gap-7 text-[#233b56]">
                        <span class="text-[32px] font-semibold leading-none">{{ $stat['nilai'] }}</span>
                        @if ($stat['unit'])
                            <span class="text-[13px] text-[#667182]">{{ $stat['unit'] }}</span>
                        @endif
                    </p>
                </div>
            @endforeach
        </section>

        <!-- Tab status + aksi buat lowongan -->
        <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-4" role="tablist" aria-label="Status lowongan">
                @foreach ($tabs as $index => $tab)
                    <button type="button" role="tab" data-tab="{{ $tab['key'] }}"
                        aria-selected="{{ $index === 0 ? 'true' : 'false' }}" aria-controls="panel-{{ $tab['key'] }}"
                        class="tab-pill h-10 cursor-pointer rounded-lg px-4 text-sm font-medium leading-4 tracking-[0.12px] transition-colors">{{ $tab['label'] }}</button>
                @endforeach
            </div>

            {{-- ponytail: tombol dummy, arahkan ke form buat lowongan begitu halaman form-nya ada --}}
            <button type="button"
                class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                <span aria-hidden="true" class="text-lg leading-none font-normal">+</span>
                Buat Lowongan
            </button>
        </div>

        <!-- Panel per status -->
        @foreach ($tabs as $index => $tab)
            <section id="panel-{{ $tab['key'] }}" data-panel="{{ $tab['key'] }}" role="tabpanel"
                @if ($index !== 0) hidden @endif class="mt-8 flex flex-col gap-4">
                @foreach ($lowongan[$tab['key']] as $item)
                    <article class="relative rounded-xl border border-[#e0e7f0] bg-white px-5 py-5">
                        <span
                            class="absolute right-5 top-5 rounded-full bg-[#e9effd] px-3 py-[3px] text-[13px] font-medium leading-[19px] text-[#1e4fbc]">{{ $item['mode'] }}</span>

                        <h3 class="text-xl font-semibold leading-[26px] text-[#172640]">{{ $item['judul'] }}</h3>
                        <p class="text-[13px] leading-5 text-[#34445f]">{{ $item['perusahaan'] }}</p>
                        <p class="text-[13px] leading-5 text-[#566984]">{{ $item['divisi'] }}</p>

                        <hr class="mt-3 border-t border-[#e9eef5]">

                        <div class="mt-3 grid grid-cols-1 gap-3 text-[13px] leading-5 text-[#52627b] sm:grid-cols-3">
                            <p class="flex items-center gap-2.5">
                                <img src="{{ asset('assets/image/perusahaan/icon-jurusan.svg') }}" alt=""
                                    class="size-4 shrink-0" width="16" height="16">
                                {{ $item['jurusan'] }}
                            </p>
                            <p class="flex items-center gap-2.5">
                                <img src="{{ asset('assets/image/perusahaan/calendar.svg') }}" alt=""
                                    class="h-[15px] w-[14px] shrink-0" width="14" height="15">
                                {{ $item['periode'] }}
                            </p>
                            <p class="flex items-center gap-2.5">
                                <img src="{{ asset('assets/image/perusahaan/icon-kuota.svg') }}" alt=""
                                    class="size-4 shrink-0" width="16" height="16">
                                {{ $item['kuota'] }} Kuota Terpenuhi
                            </p>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center gap-4">
                            <a href="{{ route('perusahaan.pengajuan') }}"
                                class="inline-flex h-10 items-center rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                                Lihat Pengajuan ({{ $item['pengajuan'] }})
                            </a>
                            <button type="button"
                                class="h-10 cursor-pointer rounded-lg bg-[#e9effd] px-4 text-sm font-medium text-[#2563eb] transition-colors hover:bg-[#dee8fc]">
                                Edit
                            </button>
                            <button type="button"
                                class="flex size-10 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] transition-colors hover:bg-[#d10000]"
                                aria-label="Hapus lowongan {{ $item['judul'] }}">
                                <img src="{{ asset('assets/image/perusahaan/hapus.svg') }}" alt="" class="size-5"
                                    width="20" height="20">
                            </button>
                        </div>
                    </article>
                @endforeach
            </section>
        @endforeach
    </div>
@endsection