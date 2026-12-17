@extends('dashboard.layouts.app')

@section('page_title', 'Dashboard')

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Dashboard',
            'breadcrumb' => ['Dashboard'],
        ])

        @include('dashboard.pembimbing.partials.kartu-ringkasan', [
            'ringkasan' => [
                'total_siswa' => 24,
                'sudah_mitra' => 15,
                'belum_mitra' => 9,
            ],
        ])
    </div>
@endsection