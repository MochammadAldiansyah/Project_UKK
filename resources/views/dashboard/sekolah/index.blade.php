@extends('dashboard.layouts.app')

@section('page_title', 'Dashboard')

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Dashboard',
            'breadcrumb' => ['Dashboard'],
        ])

        @include('dashboard.sekolah.partials.kartu-ringkasan', ['ringkasan' => $ringkasan])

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
