@extends('dashboard.layouts.app')

@section('page_title', 'Dashboard')

{{--
    Dashboard role Sekolah.

    Struktur mengikuti desain: header halaman, empat kartu ringkasan, lalu
    container "Ringkasan Kelas" dengan tabel per kelas.

    Seluruh angka berasal dari SekolahDashboardService (tabel users &
    siswa_profiles yang sudah ada) — tidak ada data contoh di markup.

    Props dari SekolahDashboardController:
    - $ringkasan : total_siswa, jumlah_kelas, sudah_mitra, belum_mitra
    - $kelas     : LengthAwarePaginator ringkasan per kelas
--}}
@php
    // Warna kartu mengikuti spesifikasi desain.
    $kartu = [
        [
            'label' => 'Total Siswa',
            'nilai' => $ringkasan['total_siswa'],
            'unit' => 'Siswa',
            'ikon' => 'sekolah/total-siswa.svg',
            'bg' => 'bg-[#e9effd]',
            'tile' => 'bg-[#2563eb]',
        ],
        [
            'label' => 'Jumlah Kelas',
            'nilai' => $ringkasan['jumlah_kelas'],
            'unit' => 'Kelas',
            'ikon' => 'sekolah/jumlah-kelas.svg',
            'bg' => 'bg-[#ffe3fc]',
            'tile' => 'bg-[#eb25d7]',
        ],
        [
            'label' => 'Sudah Punya Mitra',
            'nilai' => $ringkasan['sudah_mitra'],
            'unit' => 'Siswa',
            'ikon' => 'perusahaan/stat-hadir.svg',
            'bg' => 'bg-[#e6fcee]',
            'tile' => 'bg-[#00df52]',
        ],
        [
            'label' => 'Belum Punya Mitra',
            'nilai' => $ringkasan['belum_mitra'],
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
            'judul' => 'Dashboard',
            'breadcrumb' => ['Dashboard'],
        ])

        {{-- Empat kartu ringkasan --}}
        <section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($kartu as $item)
                <x-stat-card :label="$item['label']" :nilai="$item['nilai']" :unit="$item['unit']"
                    :ikon="$item['ikon']" :bg="$item['bg']" :tile="$item['tile']" />
            @endforeach
        </section>

        {{-- Ringkasan Kelas --}}
        <section class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <h2 class="text-2xl font-medium text-[#233b56]">Ringkasan Kelas</h2>

            @include('dashboard.sekolah.partials.tabel-kelas', [
                'kelas' => $kelas,
                'paginationIds' => [
                    'rootId' => 'kelas-pagination',
                    'textId' => 'kelas-pagination-text',
                    'prevId' => 'kelas-prev-page',
                    'nextId' => 'kelas-next-page',
                ],
            ])
        </section>
    </div>
@endsection
