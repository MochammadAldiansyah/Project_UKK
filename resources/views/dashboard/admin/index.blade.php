@extends('dashboard.layouts.app')

@section('page_title', 'Verifikasi Perusahaan')

@php
    $judulTabel = match ($status) {
        \App\Enums\VerificationStatus::Terverifikasi->value => 'Daftar Perusahaan Terverifikasi',
        \App\Enums\VerificationStatus::Ditolak->value => 'Daftar Perusahaan Ditolak',
        default => 'Daftar Perusahaan Menunggu Verifikasi',
    };
@endphp

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Verifikasi Perusahaan',
            'breadcrumb' => ['Verifikasi Perusahaan'],
        ])

        @if (session('status'))
            <p role="status" class="rounded-[10px] border border-[#bbf7d0] bg-[#f0fdf4] px-4 py-3 text-sm text-[#15803d]">
                {{ session('status') }}
            </p>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-4 py-3 text-sm text-[#b91c1c]">
                <ul class="flex list-inside list-disc flex-col gap-1">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
            <x-stat-card label="Menunggu Verifikasi" :nilai="$jumlah['menunggu']" unit="Perusahaan"
                ikon="sekolah/total-siswa.svg" bg="bg-[#e9effd]" tile="bg-[#2563eb]" />

            <x-stat-card label="Perusahaan Terverifikasi" :nilai="$jumlah['terverifikasi']" unit="Perusahaan"
                ikon="perusahaan/stat-hadir.svg" bg="bg-[#e6fcee]" tile="bg-[#00df52]" />

            <x-stat-card label="Verifikasi Ditolak" :nilai="$jumlah['ditolak']" unit="Perusahaan"
                ikon="perusahaan/stat-alpha.svg" bg="bg-[#fde6e6]" tile="bg-[#ee0202]" />
        </section>

        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap gap-4" role="tablist" aria-label="Status verifikasi">
                @foreach ($tab as $item)
                    <a href="{{ route('admin.dashboard', ['status' => $item['nilai']]) }}" role="tab"
                        aria-selected="{{ $status === $item['nilai'] ? 'true' : 'false' }}"
                        class="tab-pill inline-flex h-10 cursor-pointer items-center rounded-lg px-4 text-sm font-medium leading-4 tracking-[0.12px] transition-colors">{{ $item['label'] }}
                        ({{ $item['jumlah'] }})</a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.dashboard') }}"
                class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <input type="hidden" name="status" value="{{ $status }}">

                <label
                    class="flex h-8 items-center gap-2 rounded-lg border border-[#8897ad] bg-white px-4 focus-within:border-[#2563eb] sm:w-[345px] sm:shrink-0">
                    <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4" width="16"
                        height="16">
                    <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama perusahaan..."
                        class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
                </label>

                <a href="{{ route('admin.verifikasi-perusahaan.export', array_filter(['status' => $status, 'cari' => $cari])) }}"
                    class="inline-flex h-10 w-fit shrink-0 cursor-pointer items-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-colors hover:bg-[#ffecc7]">
                    <img src="{{ asset('assets/image/perusahaan/export.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                    Ekspor Data
                </a>
            </form>

            <section
                class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
                <h2 class="text-2xl font-semibold text-[#233b56]">{{ $judulTabel }}</h2>

                <div class="mt-5 overflow-x-auto" data-tabel-gulir>
                    <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="bg-[#2563eb] text-white">
                                <th scope="col"
                                    class="w-[67px] border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    No</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    Perusahaan</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    Bentuk Usaha</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    NIB</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    Diajukan</th>
                                <th scope="col"
                                    class="w-[156px] border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($daftar as $company)
                                <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                    <td class="border border-[#dadfe6] px-4 py-[9px] text-center">{{ $company['no'] }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $company['nama'] }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $company['bentuk_usaha'] ?: '-' }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $company['nib'] ?: '-' }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $company['diajukan'] }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">
                                        <div class="flex justify-center">
                                            <button type="button" data-modal-open="admin-detail-perusahaan"
                                                data-admin-detail
                                                data-detail-url="{{ route('admin.verifikasi-perusahaan.detail', $company['id']) }}"
                                                data-terima-url="{{ route('admin.verifikasi-perusahaan.putus', $company['id']) }}"
                                                data-tolak-url="{{ route('admin.verifikasi-perusahaan.putus', $company['id']) }}"
                                                data-nama="{{ $company['nama'] }}"
                                                class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                                aria-label="Lihat detail {{ $company['nama'] }}">
                                                <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                    class="h-5 w-[22px]" width="22" height="20">
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6"
                                        class="border border-[#dadfe6] px-4 py-10 text-center text-[#6d798a]">
                                        Belum ada perusahaan pada status ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-5">
                    @include('dashboard.partials.pagination', [
                        'rootId' => 'admin-pagination',
                        'textId' => 'admin-pagination-text',
                        'prevId' => 'admin-prev-page',
                        'nextId' => 'admin-next-page',
                        'pagination' => [
                            'current_page' => $daftar->currentPage(),
                            'last_page' => $daftar->lastPage(),
                            'total' => $daftar->total(),
                            'from' => $daftar->firstItem() ?? 0,
                            'to' => $daftar->lastItem() ?? 0,
                        ],
                        'urlForPage' => fn (int $halaman): string => $daftar->url($halaman),
                    ])
                </div>
            </section>
        </div>
    </div>

    @include('dashboard.admin.partials.detail-perusahaan-modal')
    @include('dashboard.admin.partials.tolak-verifikasi-modal')
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/admin/dashboard.js') }}"></script>
@endpush
