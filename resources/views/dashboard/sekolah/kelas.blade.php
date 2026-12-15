@extends('dashboard.layouts.app')

@section('page_title', 'Kelola Kelas')

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Kelola Kelas',
            'breadcrumb' => ['Kelola Kelas'],
        ])

        @if (session('berhasil'))
            <p role="status"
                class="rounded-lg border border-[#c7ecd4] bg-[#e6fcee] px-4 py-3 text-sm font-medium text-[#15803d]">
                {{ session('berhasil') }}
            </p>
        @endif

        @include('dashboard.sekolah.partials.kartu-ringkasan', ['ringkasan' => $ringkasan])

        <div class="flex flex-col gap-5">
            <form method="GET" action="{{ route('sekolah.kelas') }}" data-kelas-filter
                class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <label class="flex h-10 items-center gap-2 rounded-lg border border-[#8897ad] px-4 focus-within:border-[#2563eb] sm:w-[340px] sm:shrink-0">
                        <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                        <input type="search" name="cari" value="{{ $filter['cari'] }}" placeholder="Cari kelas..."
                            class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
                    </label>

                    <div class="relative w-fit shrink-0 sm:w-[190px]">
                        <select name="tingkat" id="kelas-filter-tingkat"
                            class="h-10 w-full bg-none cursor-pointer appearance-none rounded-lg border border-[#8897ad] bg-white pr-9 pl-4 text-sm text-[#3d444e] focus:border-[#2563eb] focus:outline-none">
                            <option value="">Semua Tingkat</option>
                            @foreach (\App\Models\Kelas::TINGKAT as $t)
                                <option value="{{ $t }}" {{ $filter['tingkat'] === $t ? 'selected' : '' }}>{{ $t }}</option>
                            @endforeach
                        </select>
                        <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                            class="pointer-events-none absolute right-3 size-4 inset-y-0 my-auto " width="16"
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

                    <button type="button" data-modal-open="kelas-create"
                        class="inline-flex h-10 w-fit shrink-0 cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                        <img src="{{ asset('assets/image/perusahaan/icon-plus.svg') }}" alt="" class="size-5"
                            width="22" height="22">
                        Tambah Kelas
                    </button>
                </div>
            </form>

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

    @include('dashboard.sekolah.partials.tambah-kelas-modal')
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/sekolah/kelas.js') }}"></script>
@endpush
