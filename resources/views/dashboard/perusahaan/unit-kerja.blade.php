@extends('dashboard.layouts.app')

@section('page_title', 'Unit & Jam Kerja')

@php
    // Seluruh data berasal dari database: jam kerja standar perusahaan dan daftar
    // unit kerja milik perusahaan yang sedang login.
    $totalUnit = $units->count();
    $unitAktif = $units->where('is_active', true)->count();

    $statistik = [
        [
            'bg' => 'bg-[#e9effd]',
            'tile' => 'bg-[#2563eb]',
            'icon' => 'stat-total.svg',
            'label' => 'Total Unit Kerja',
            'nilai' => $totalUnit,
            'unit' => 'Unit Terdaftar',
        ],
        [
            'bg' => 'bg-[#e6fcee]',
            'tile' => 'bg-[#00df52]',
            'icon' => 'stat-aktif.svg',
            'label' => 'Unit Aktif',
            'nilai' => $unitAktif,
            'unit' => 'Unit',
        ],
    ];

    $hariKerjaAktif = $company->hariKerja();

    $hariKerja = collect(\App\Models\Perusahaan::HARI_KERJA_PILIHAN)
        ->map(fn (string $nama): array => ['nama' => $nama, 'aktif' => in_array($nama, $hariKerjaAktif, true)])
        ->all();

    $jamKerja = [
        ['label' => 'Jam Masuk', 'nilai' => $company->jamMasukMulaiFormatted()],
        ['label' => 'Jam Pulang', 'nilai' => $company->jamPulangFormatted()],
        ['label' => 'Istirahat Mulai', 'nilai' => $company->istirahatMulaiFormatted() ?? '-'],
        ['label' => 'Istirahat Selesai', 'nilai' => $company->istirahatSelesaiFormatted() ?? '-'],
    ];
@endphp

@section('content')
    {{-- Spacing is explicit per block: 32px from the header down to the toolbar,
         then 24px before the unit grid. --}}
    <div id="unit-kerja" class="flex flex-col font-inter"
        data-delete-url-template="{{ route('perusahaan.unit-kerja.destroy', ['workUnit' => '__ID__']) }}">

        @include('dashboard.perusahaan.partials.page-header', [
            'judul' => 'Unit & Jam Kerja',
            'breadcrumb' => ['Unit & Jam Kerja'],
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

        <!-- Jam kerja standar perusahaan -->
        <section
            class="mt-8 flex flex-col gap-4 overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
            <div class="flex items-start gap-3.5">
                <div class="flex flex-1 flex-col gap-[3px]">
                    <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">Jam Kerja Standar Perusahaan</h2>
                    <p class="text-[12px] leading-[17px] text-[#566984]">Dipakai oleh divisi yang memilih "Ikuti jam
                        kerja perusahaan" dan siswa yang belum punya divisi.</p>
                </div>
                <button type="button" data-modal-open="jam-kerja-edit"
                    data-jam-masuk-mulai="{{ $company->jamMasukMulaiFormatted() }}"
                    data-jam-masuk-selesai="{{ $company->jamMasukSelesaiFormatted() }}"
                    data-jam-pulang="{{ $company->jamPulangFormatted() }}"
                    data-jam-istirahat-mulai="{{ $company->istirahatMulaiFormatted() }}"
                    data-jam-istirahat-selesai="{{ $company->istirahatSelesaiFormatted() }}"
                    data-jam-hari-kerja="{{ implode(',', $hariKerjaAktif) }}"
                    class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ffae00] transition-colors hover:bg-[#e69d00]"
                    aria-label="Ubah jam kerja standar perusahaan">
                    <img src="{{ asset('assets/image/perusahaan/icon-edit.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </button>
            </div>

            <hr class="border-t border-[#e9eef5]">

            <div class="flex flex-col gap-4">
                <p class="text-base font-medium text-[#3d444e]">Hari Kerja</p>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-7">
                    @foreach ($hariKerja as $hari)
                        <span class="flex items-center gap-2">
                            {{-- Decorative: the read-only card mirrors the design, so the
                                 box is drawn rather than a real form control. --}}
                            <span @class([
                                'flex size-[27px] shrink-0 items-center justify-center rounded-[3px]',
                                'bg-[#306bff]' => $hari['aktif'],
                                'border border-[#ccd0e5]' => !$hari['aktif'],
                            ]) aria-hidden="true">
                                @if ($hari['aktif'])
                                    <img src="{{ asset('assets/image/perusahaan/icon-check-putih.svg') }}" alt=""
                                        class="size-[18px]" width="18" height="18">
                                @endif
                            </span>
                            <span class="text-base text-[#667182]">{{ $hari['nama'] }}</span>
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 gap-x-3.5 gap-y-4 md:grid-cols-2">
                @foreach ($jamKerja as $jam)
                    <div class="flex flex-col gap-4">
                        <p class="text-base font-medium text-[#3d444e]">{{ $jam['label'] }}</p>
                        <div class="relative">
                            <p class="flex h-10 items-center rounded-lg border border-[#8897ad] pl-2 text-sm tracking-[0.14px] text-[#667182]">
                                {{ $jam['nilai'] }}</p>
                            {{-- The icon sits inside a 40px box, so pin it to the box
                                 rather than to the wrapper: the wrapper also holds
                                 nothing else, but using inset-y-0 keeps it centred
                                 on the field no matter how the value's line-height
                                 changes. --}}
                            <img src="{{ asset('assets/image/perusahaan/icon-chevrons-up-down.svg') }}" alt=""
                                class="pointer-events-none absolute inset-y-0 right-[9px] my-auto size-5" width="20"
                                height="20">
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Filter unit + aksi tambah -->
        <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
            {{-- appearance-none: the plugin's own chevron background is replaced by the icon below. --}}
            <div class="relative w-auto min-w-[130px]">
                <select id="filter-unit"
                    class="w-full cursor-pointer appearance-none rounded-lg border border-[#8897ad] bg-white bg-none py-2 pl-4 pr-9 text-sm text-[#3d444e] focus:border-[#2563eb] focus:ring-0 focus:outline-none">
                    <option value="semua">Semua Unit</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->nama }}</option>
                    @endforeach
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-2 flex items-center">
                    <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt="" class="size-4" width="16"
                        height="16">
                </span>
            </div>

            <button type="button" data-modal-open="unit-kerja-create"
                class="inline-flex h-10 w-fit shrink-0 cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc]">
                <img src="{{ asset('assets/image/perusahaan/icon-plus.svg') }}" alt="" class="size-[22px]" width="22"
                    height="22">
                Tambah Unit Kerja
            </button>
        </div>

        <!-- Daftar unit kerja -->
        <section class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($units as $unit)
                <article data-unit-card data-unit-id="{{ $unit->id }}"
                    class="flex flex-col gap-3.5 overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <div class="flex flex-col gap-[3px]">
                        <h3 class="text-[18px] font-bold leading-[23px] text-[#172640]">{{ $unit->nama }}</h3>
                        <p class="text-[12px] leading-[17px] text-[#566984]">{{ $unit->deskripsi ?? '-' }}</p>
                    </div>

                    <hr class="border-t border-[#e9eef5]">

                    <p class="flex items-center gap-2 text-[13px] leading-[18px] text-[#465872]">
                        <img src="{{ asset('assets/image/perusahaan/icon-siswa.svg') }}" alt="" class="size-[18px] shrink-0"
                            width="18" height="18">
                        {{ $unit->activeStudentCount() }} Siswa
                    </p>

                    <div class="flex items-center gap-3.5">
                        <a href="{{ route('perusahaan.unit-kerja.detail', $unit) }}"
                            class="flex-1 rounded-lg bg-[#2563eb] px-4 py-3 text-center text-sm font-medium leading-4 tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc]">
                            Lihat Detail
                        </a>
                        <button type="button" data-modal-open="unit-kerja-edit" data-unit-id="{{ $unit->id }}"
                            data-unit-nama="{{ $unit->nama }}"
                            data-unit-deskripsi="{{ $unit->deskripsi }}"
                            data-unit-pembimbing="{{ $unit->pembimbing_nama }}"
                            data-unit-hp="{{ $unit->pembimbing_hp }}"
                            data-unit-jam-masuk="{{ $unit->jam_masuk_mulai }}"
                            data-unit-jam-masuk-selesai="{{ $unit->jam_masuk_selesai }}"
                            data-unit-jam-pulang="{{ $unit->jam_pulang }}"
                            data-unit-istirahat-mulai="{{ $unit->istirahat_mulai }}"
                            data-unit-istirahat-selesai="{{ $unit->istirahat_selesai }}"
                            data-unit-hari-kerja="{{ implode(',', $unit->hariKerja()) }}"
                            class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ffae00] transition-colors hover:bg-[#e69d00]"
                            aria-label="Edit unit kerja {{ $unit->nama }}">
                            <img src="{{ asset('assets/image/perusahaan/icon-edit.svg') }}" alt="" class="size-6"
                                width="24" height="24">
                        </button>
                        <button type="button" data-hapus-unit="{{ $unit->id }}"
                            class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] transition-colors hover:bg-[#d10000]"
                            aria-label="Nonaktifkan unit kerja {{ $unit->nama }}">
                            <img src="{{ asset('assets/image/perusahaan/icon-hapus-putih.svg') }}" alt="" class="size-6"
                                width="24" height="24">
                        </button>
                    </div>
                </article>
            @empty
                <p class="col-span-full rounded-[15px] border border-[#e0e7f0] bg-white px-6 py-10 text-center text-sm text-[#566984]">
                    Belum ada unit kerja. Tambahkan unit kerja pertama Anda.</p>
            @endforelse
        </section>
    </div>

    @include('dashboard.perusahaan.partials.unit-kerja-create-modal')
    @include('dashboard.perusahaan.partials.jam-kerja-edit-modal')
    @include('dashboard.perusahaan.partials.unit-kerja-edit-modal')
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/perusahaan/unit-kerja.js') }}"></script>
@endpush
