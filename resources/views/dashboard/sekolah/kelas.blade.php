@extends('dashboard.layouts.app')

@section('page_title', 'Kelola Kelas')

{{--
    Kelola Kelas: daftar kelas beserta jumlah siswa dan status mitranya.

    Memakai tabel yang sama dengan Ringkasan Kelas pada dashboard; tabelnya
    dijadikan komponen agar tidak ada markup yang ditulis dua kali.

    Props dari SekolahDashboardController:
    - $kelas : LengthAwarePaginator ringkasan per kelas
--}}
@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Kelola Kelas',
            'breadcrumb' => ['Kelola Kelas'],
        ])

        <section
            class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <h2 class="text-2xl font-medium text-[#233b56]">Daftar Kelas</h2>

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
@endsection