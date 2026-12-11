@extends('dashboard.layouts.app')

@section('page_title', 'Unit Kerja & Shift')

@php
    // Slicing only: the stat cards and unit cards are placeholder rows until the
    // backend supplies them, mirroring how the other perusahaan pages are wired.
    $statistik = [
        [
            'bg' => 'bg-[#e9effd]',
            'tile' => 'bg-[#2563eb]',
            'icon' => 'stat-total.svg',
            'label' => 'Total Unit Kerja',
            'nilai' => 4,
            'unit' => 'Unit Terdaftar',
        ],
        [
            'bg' => 'bg-[#e6fcee]',
            'tile' => 'bg-[#00df52]',
            'icon' => 'stat-aktif.svg',
            'label' => 'Unit Aktif (Hari ini)',
            'nilai' => 55,
            'unit' => 'Unit',
        ],
    ];

    $unitKerja = [
        [
            'nama' => 'Engineering',
            'deskripsi' => 'Pengembangan & Pengujian Aplikasi',
            'siswa' => 3,
            'status' => 'Aktif',
        ],
        [
            'nama' => 'Desain',
            'deskripsi' => 'Desain antarmuka dan komunikasi visual',
            'siswa' => 3,
            'status' => 'Aktif',
        ],
    ];
@endphp

@section('content')
    {{-- Spacing is explicit per block: the design uses 32px between the header,
         stats and toolbar, but 24px between the toolbar and the unit grid. --}}
    <div id="unit-kerja" class="flex flex-col font-inter">

        @include('dashboard.perusahaan.partials.page-header', [
            'judul' => 'Unit Kerja & Shift',
            'breadcrumb' => ['Unit Kerja'],
        ])

        <!-- Ringkasan unit kerja -->
        <section class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2">
            @foreach ($statistik as $stat)
                <div
                    class="relative h-[125px] overflow-clip rounded-xl {{ $stat['bg'] }} shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                    <span
                        class="absolute left-6 top-4 flex size-[38px] items-center justify-center rounded-lg {{ $stat['tile'] }}">
                        <img src="{{ asset('assets/image/perusahaan/' . $stat['icon']) }}" alt="" class="size-[26px]"
                            width="26" height="26">
                    </span>
                    <p class="absolute left-[78px] top-[27px] text-base text-[#233b56]">{{ $stat['label'] }}</p>
                    <p class="absolute left-6 top-[70px] text-[32px] font-medium leading-none text-[#233b56]">
                        {{ $stat['nilai'] }}</p>
                    <p class="absolute left-[76.75px] top-[87px] text-[13px] text-[#667182]">{{ $stat['unit'] }}</p>
                </div>
            @endforeach
        </section>

        <!-- Filter unit + aksi tambah -->
        <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
            {{-- appearance-none: the plugin's own chevron background is replaced by the icon below. --}}
            <div class="relative w-auto min-w-[130px]">
                <select id="filter-unit"
                    class="py-2 w-full cursor-pointer appearance-none rounded-lg border border-[#8897ad] bg-white bg-none pl-4 pr-9 text-sm text-[#3d444e] focus:border-[#2563eb] focus:ring-0 focus:outline-none">
                    <option value="semua">Semua Unit</option>
                    @foreach ($unitKerja as $unit)
                        <option value="{{ $unit['nama'] }}">{{ $unit['nama'] }}</option>
                    @endforeach
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center">
                    <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt="" class="size-4" width="16"
                        height="16">
                </span>
            </div>

            <a href="#"
                class="inline-flex h-10 w-fit shrink-0 items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc]">
                <img src="{{ asset('assets/image/perusahaan/icon-plus.svg') }}" alt="" class="size-[22px]" width="22"
                    height="22">
                Tambah Unit Kerja
            </a>
        </div>

        <!-- Daftar unit kerja -->
        <section class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($unitKerja as $unit)
                <article
                    class="flex flex-col gap-3.5 overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <div class="flex flex-col gap-[3px]">
                        <div class="flex items-start gap-[3px]">
                            <h3 class="flex-1 text-[18px] font-bold leading-[23px] text-[#172640]">{{ $unit['nama'] }}
                            </h3>
                            <span
                                class="shrink-0 rounded-full bg-[#e9effd] px-[9px] py-[5px] text-[11px] font-semibold leading-[15px] text-[#1e4fbc]">{{ $unit['status'] }}</span>
                        </div>
                        <p class="text-[12px] leading-[17px] text-[#566984]">{{ $unit['deskripsi'] }}</p>
                    </div>

                    <hr class="border-t border-[#e9eef5]">

                    <p class="flex items-center gap-2 text-[13px] leading-[18px] text-[#465872]">
                        <img src="{{ asset('assets/image/perusahaan/icon-siswa.svg') }}" alt="" class="size-[18px] shrink-0"
                            width="18" height="18">
                        {{ $unit['siswa'] }} Siswa
                    </p>

                    <div class="flex items-center gap-3.5">
                        <a href="#"
                            class="flex-1 rounded-lg bg-[#2563eb] px-4 py-3 text-center text-sm font-medium leading-4 tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc]">
                            Lihat Detail
                        </a>
                        <button type="button"
                            class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ffae00] transition-colors hover:bg-[#e69d00]"
                            aria-label="Edit unit kerja {{ $unit['nama'] }}">
                            <img src="{{ asset('assets/image/perusahaan/icon-edit.svg') }}" alt="" class="size-6"
                                width="24" height="24">
                        </button>
                        <button type="button"
                            class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] transition-colors hover:bg-[#d10000]"
                            aria-label="Hapus unit kerja {{ $unit['nama'] }}">
                            <img src="{{ asset('assets/image/perusahaan/icon-hapus-putih.svg') }}" alt="" class="size-6"
                                width="24" height="24">
                        </button>
                    </div>
                </article>
            @endforeach
        </section>
    </div>
@endsection
