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
    - $kelas     : LengthAwarePaginator daftar kelas
--}}

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Dashboard',
            'breadcrumb' => ['Dashboard'],
        ])

        {{-- Empat kartu ringkasan --}}
        @include('dashboard.sekolah.partials.kartu-ringkasan', ['ringkasan' => $ringkasan])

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
