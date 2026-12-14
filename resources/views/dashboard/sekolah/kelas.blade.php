@extends('dashboard.layouts.app')

@section('page_title', 'Kelola Kelas')

{{--
    Kelola Kelas: daftar kelas beserta jumlah siswa dan status mitranya.

    Memakai tabel yang sama dengan Ringkasan Kelas pada dashboard; tabelnya
    dijadikan komponen agar tidak ada markup yang ditulis dua kali.

    Props dari SekolahDashboardController:
    - $kelas : LengthAwarePaginator ringkasan per kelas
--}}
@php
    // ponytail: kartu ringkasan masih angka tetap (slicing saja). Sambungkan ke
    // SekolahDashboardService::ringkasan() begitu controller kelas mengirimnya
    // — saat ini kelasIndex() hanya mengirim $kelas.
    $kartu = [
        [
            'label' => 'Total Siswa',
            'nilai' => 90,
            'unit' => 'Siswa',
            'ikon' => 'sekolah/total-siswa.svg',
            'bg' => 'bg-[#e9effd]',
            'tile' => 'bg-[#2563eb]',
        ],
        [
            'label' => 'Jumlah Kelas',
            'nilai' => 16,
            'unit' => 'Kelas',
            'ikon' => 'sekolah/jumlah-kelas.svg',
            'bg' => 'bg-[#ffe3fc]',
            'tile' => 'bg-[#eb25d7]',
        ],
        [
            'label' => 'Sudah Punya Mitra',
            'nilai' => 80,
            'unit' => 'Siswa',
            'ikon' => 'perusahaan/stat-hadir.svg',
            'bg' => 'bg-[#e6fcee]',
            'tile' => 'bg-[#00df52]',
        ],
        [
            'label' => 'Belum Punya Mitra',
            'nilai' => 10,
            'unit' => 'Siswa',
            'ikon' => 'perusahaan/stat-alpha.svg',
            'bg' => 'bg-[#fde6e6]',
            'tile' => 'bg-[#ee0202]',
        ],
    ];
@endphp

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Kelola Kelas',
            'breadcrumb' => ['Kelola Kelas'],
        ])

        {{-- Empat kartu ringkasan --}}
        <section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($kartu as $item)
                <x-stat-card :label="$item['label']" :nilai="$item['nilai']" :unit="$item['unit']"
                    :ikon="$item['ikon']" :bg="$item['bg']" :tile="$item['tile']" />
            @endforeach
        </section>

        <div class="flex flex-col gap-5">

            {{-- Pencarian, filter tingkat, dan aksi --}}
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <label
                        class="flex h-10 items-center gap-2 rounded-lg border border-[#8897ad] px-4 focus-within:border-[#2563eb] sm:w-[340px] sm:shrink-0">
                        <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                        <input type="search" placeholder="Cari kelas..."
                            class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
                    </label>

                    <div class="relative w-fit shrink-0">
                        <select
                            class="h-10 cursor-pointer appearance-none rounded-lg border border-[#8897ad] bg-white pr-9 pl-4 text-sm text-[#3d444e] focus:border-[#2563eb] focus:outline-none">
                            <option>Tingkat XII</option>
                            <option>Tingkat XI</option>
                            <option>Tingkat X</option>
                        </select>
                        <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2" width="16"
                            height="16">
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <button type="button"
                        class="inline-flex h-10 w-fit shrink-0 cursor-pointer items-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-colors hover:bg-[#ffecc7]">
                        <img src="{{ asset('assets/image/perusahaan/export.svg') }}" alt="" class="size-6"
                            width="24" height="24">
                        Ekspor Rekap
                    </button>

                    <button type="button"
                        class="inline-flex h-10 w-fit shrink-0 cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                        <img src="{{ asset('assets/image/perusahaan/icon-plus.svg') }}" alt="" class="size-5"
                            width="22" height="22">
                        Tambah Kelas
                    </button>
                </div>
            </div>

            <section
                class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
                <h2 class="text-2xl font-medium text-[#233b56]">Ringkasan Kelas</h2>

                @include('dashboard.sekolah.partials.tabel-kelas', [
                    'kelas' => $kelas,
                    'paginationIds' => [
                        'rootId' => 'kelola-pagination',
                        'textId' => 'kelola-pagination-text',
                        'prevId' => 'kelola-prev-page',
                        'nextId' => 'kelola-next-page',
                    ],
                ])
            </section>
        </div>
    </div>
@endsection
