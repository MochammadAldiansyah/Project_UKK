@extends('dashboard.layouts.app')

@section('page_title', 'Detail Unit Kerja')

@php
    // Slicing only: the unit, its mentor, the work-hours, and the student table
    // are the design's placeholder data. Nothing on this page submits.
    $unit = [
        'nama' => 'Engineering',
        'deskripsi' => 'Pengembangan & Pengujian Aplikasi',
        'siswa' => 3,
        'pembimbing' => 'Pak Ilham',
        'hp' => '08222222222',
    ];

    $hariKerja = [
        ['nama' => 'Senin', 'aktif' => true],
        ['nama' => 'Selasa', 'aktif' => true],
        ['nama' => 'Rabu', 'aktif' => true],
        ['nama' => 'Kamis', 'aktif' => true],
        ['nama' => 'Jumat', 'aktif' => true],
        ['nama' => 'Sabtu', 'aktif' => false],
        ['nama' => 'Minggu', 'aktif' => false],
    ];

    // Jam pulang differs from the company default: this unit has its own hours.
    $jamKerjaUnit = [
        ['label' => 'Jam Masuk', 'nilai' => '07:00'],
        ['label' => 'Jam Pulang', 'nilai' => '16:00'],
        ['label' => 'Istirahat Mulai', 'nilai' => '12:00'],
        ['label' => 'Istirahat Selesai', 'nilai' => '13:00'],
    ];

    $siswa = [
        ['nama' => 'Nathan Grisella', 'posisi' => 'Software Development', 'periode' => '20/11/2026 - 22/5/2027', 'status' => 'Belum Mulai'],
        ['nama' => 'Jekli', 'posisi' => 'Backend Developer', 'periode' => 'SMK Antartika 1 Sidoarjo', 'status' => 'Aktif'],
        ['nama' => 'Zackly', 'posisi' => 'Backend Developer', 'periode' => 'SMK Antartika 1 Sidoarjo', 'status' => 'Aktif'],
    ];

    // Column widths come from the design (67/243/185/251/172/226 = 1144 of 1150).
    $kolom = [67, 243, 185, 251, 172, 226];
@endphp

@section('content')
    <div id="unit-kerja-detail" class="flex flex-col font-inter">

        @include('dashboard.perusahaan.partials.page-header', [
            'judul' => 'Detail Unit Kerja',
            'breadcrumb' => ['Unit & Jam Kerja', 'Detail Unit Kerja'],
        ])

        <a href="{{ route('perusahaan.unit-kerja') }}"
            class="mt-6 flex w-fit items-center gap-2 text-[13px] leading-none text-[#667182] transition-colors hover:text-[#2563eb]">
            <img src="{{ asset('assets/image/perusahaan/arrow-left.svg') }}" alt="" class="size-[18px]" width="18"
                height="18">
            Kembali ke Unit Kerja
        </a>

        <!-- Identitas unit + pembimbing -->
        <section
            class="mt-6 flex flex-col gap-3.5 overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
            <div class="flex items-start gap-3.5">
                <div class="flex flex-1 flex-col gap-[3px] overflow-clip">
                    <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">{{ $unit['nama'] }}</h2>
                    <p class="text-[12px] leading-[17px] text-[#566984]">{{ $unit['deskripsi'] }}</p>
                </div>
                <button type="button" data-modal-open="unit-kerja-edit" data-unit-nama="{{ $unit['nama'] }}"
                    data-unit-deskripsi="{{ $unit['deskripsi'] }}" data-unit-pembimbing="{{ $unit['pembimbing'] }}"
                    data-unit-hp="{{ $unit['hp'] }}"
                    class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ffae00] transition-colors hover:bg-[#e69d00]"
                    aria-label="Edit unit kerja {{ $unit['nama'] }}">
                    <img src="{{ asset('assets/image/perusahaan/icon-edit.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </button>
            </div>

            <hr class="border-t border-[#e9eef5]">

            <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                <div class="relative h-[125px] overflow-clip rounded-xl bg-[#e9effd] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                    <span
                        class="absolute top-4 left-6 flex size-[38px] items-center justify-center rounded-lg bg-[#2563eb]">
                        <img src="{{ asset('assets/image/perusahaan/icon-total-siswa.svg') }}" alt="" class="size-[26px]"
                            width="26" height="26">
                    </span>
                    <p class="absolute top-[27px] left-[78px] text-base text-[#233b56]">Total Siswa</p>
                    <p class="absolute top-[70px] left-6 text-[32px] leading-none font-medium text-[#233b56]">
                        {{ $unit['siswa'] }}</p>
                    <p class="absolute top-[87px] left-[76.75px] text-[13px] text-[#667182]">Siswa</p>
                </div>

                <div class="relative h-[125px] overflow-clip rounded-xl bg-[#ffe3fc] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                    <span
                        class="absolute top-4 left-6 flex size-[38px] items-center justify-center rounded-lg bg-[#eb25d7]">
                        <img src="{{ asset('assets/image/perusahaan/icon-pembimbing.svg') }}" alt="" class="size-6"
                            width="24" height="24">
                    </span>
                    <p class="absolute top-[27px] left-[78px] text-base text-[#233b56]">Pembimbing</p>
                    <div class="absolute top-[70px] left-6 flex items-center gap-2">
                        <p class="text-base leading-[19px] font-semibold text-[#233b56]">{{ $unit['pembimbing'] }}</p>
                        <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                        <p class="text-sm leading-[19px] text-[#6d798a]">{{ $unit['hp'] }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Jam kerja unit -->
        <section
            class="mt-6 flex flex-col gap-4 overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
            <div class="flex items-start gap-3.5">
                <div class="flex flex-1 flex-col gap-[3px] overflow-clip">
                    <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">Jam Kerja</h2>
                    <p class="text-[12px] leading-[17px] text-[#566984]">Berlaku untuk seluruh siswa dalam unit ini</p>
                </div>
                <button type="button" data-modal-open="jam-kerja-edit"
                    class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ffae00] transition-colors hover:bg-[#e69d00]"
                    aria-label="Ubah jam kerja unit {{ $unit['nama'] }}">
                    <img src="{{ asset('assets/image/perusahaan/icon-edit.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </button>
            </div>

            <hr class="border-t border-[#e9eef5]">

            {{-- Only one mode can apply, so this is a radio pair; the design shows
                 "Atur jam kerja khusus" selected. --}}
            <div class="grid grid-cols-1 gap-4 pb-4 md:grid-cols-2">
                <label class="flex items-center gap-2">
                    <input type="radio" name="mode-jam-kerja" class="jam-kerja-mode" checked>
                    <span class="text-base text-[#667182]">Atur jam kerja khusus</span>
                </label>
                <label class="flex items-center gap-2">
                    <input type="radio" name="mode-jam-kerja" class="jam-kerja-mode">
                    <span class="text-base text-[#667182]">Ikuti jam kerja perusahaan</span>
                </label>
            </div>

            @include('dashboard.perusahaan.partials.jam-kerja-fields', [
                'jamKerja' => $jamKerjaUnit,
                'hariKerja' => $hariKerja,
            ])
        </section>

        <!-- Aksi daftar siswa -->
        <div class="mt-6 flex flex-wrap items-center gap-4">
            <div class="relative w-full sm:w-[345px]">
                <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt=""
                    class="pointer-events-none absolute inset-y-0 left-4 my-auto size-4" width="16" height="16">
                <input type="search" placeholder="Cari nama siswa..."
                    class="h-8 w-full rounded-lg border border-[#8897ad] pr-4 pl-10 text-sm tracking-[0.12px] text-[#3d444e] placeholder:text-[#6d798a] focus:border-[#2563eb] focus:ring-0 focus:outline-none"
                    aria-label="Cari nama siswa">
            </div>

            {{-- appearance-none: the plugin's chevron is replaced by the icon below. --}}
            <div class="relative">
                <select
                    class="h-8 cursor-pointer appearance-none rounded-lg border border-[#8897ad] bg-white bg-none pr-9 pl-4 text-sm tracking-[0.12px] text-[#3d444e] focus:border-[#2563eb] focus:ring-0 focus:outline-none"
                    aria-label="Filter status">
                    <option>Semua Status</option>
                    <option>Belum Mulai</option>
                    <option>Aktif</option>
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-2 flex items-center">
                    <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt="" class="size-4" width="16"
                        height="16">
                </span>
            </div>

            <button type="button"
                class="ml-auto flex h-10 shrink-0 cursor-pointer items-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium tracking-[0.12px] text-[#e69d00] transition-colors hover:bg-[#fff2d8]">
                <img src="{{ asset('assets/image/perusahaan/export.svg') }}" alt="" class="size-6" width="24"
                    height="24">
                Ekspor Rekap
            </button>
        </div>

        <!-- Daftar siswa -->
        <section
            class="mt-6 flex flex-col gap-6 overflow-clip rounded-[10px] border border-[#edf0f5] bg-white p-[23px] shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)]">
            <h2 class="text-2xl font-medium text-[#233b56]">Daftar Siswa</h2>

            <div class="overflow-x-auto rounded-lg border border-[#dadfe6]">
                <table class="w-full min-w-[1150px] table-fixed border-collapse text-left">
                    <colgroup>
                        @foreach ($kolom as $lebar)
                            <col style="width: {{ $lebar }}px">
                        @endforeach
                    </colgroup>
                    <thead>
                        <tr class="border-b border-[#dadfe6] text-sm font-medium text-[#667182]">
                            <th scope="col" class="py-[9px] text-center font-medium">No</th>
                            <th scope="col" class="border-l border-[#dadfe6] px-2.5 py-[9px] font-medium">Nama</th>
                            <th scope="col" class="border-l border-[#dadfe6] px-2.5 py-[9px] font-medium">Posisi</th>
                            <th scope="col" class="border-l border-[#dadfe6] px-2.5 py-[9px] font-medium">Periode</th>
                            <th scope="col" class="border-l border-[#dadfe6] px-2.5 py-[9px] text-center font-medium">Status
                            </th>
                            <th scope="col" class="border-l border-[#dadfe6] px-2.5 py-[9px] text-center font-medium">Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($siswa as $murid)
                            <tr class="border-b border-[#dadfe6] last:border-b-0">
                                <td class="py-[18px] text-center text-sm text-[#667182]">{{ $loop->iteration }}</td>
                                <td class="border-l border-[#dadfe6] px-2.5 py-[18px] text-sm text-[#667182]">
                                    {{ $murid['nama'] }}</td>
                                <td class="border-l border-[#dadfe6] px-2.5 py-[18px] text-sm text-[#667182]">
                                    {{ $murid['posisi'] }}</td>
                                <td class="border-l border-[#dadfe6] px-2.5 py-[18px] text-sm text-[#667182]">
                                    {{ $murid['periode'] }}</td>
                                <td class="border-l border-[#dadfe6] px-2.5 py-2">
                                    <div class="flex justify-center">
                                        <span @class([
                                            'rounded-[4px] px-4 py-1.5 text-sm',
                                            'bg-[#fff7e6] text-[#cc8b00]' => $murid['status'] === 'Belum Mulai',
                                            'bg-[#e6fcee] text-[#004e1d]' => $murid['status'] === 'Aktif',
                                        ])>{{ $murid['status'] }}</span>
                                    </div>
                                </td>
                                <td class="border-l border-[#dadfe6] px-2.5 py-2">
                                    <div class="flex justify-center">
                                        <button type="button"
                                            class="flex h-9 w-[38px] cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] transition-colors hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail {{ $murid['nama'] }}">
                                            <img src="{{ asset('assets/image/perusahaan/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <p class="text-[13px] leading-[18px] text-[#566984]">1-3 dari 3 Data</p>
                <div class="flex items-center gap-1.5">
                    <button type="button"
                        class="flex size-9 cursor-pointer items-center justify-center rounded-lg border border-[#e0e7f0] bg-white transition-colors hover:bg-[#f4f7fb]"
                        aria-label="Halaman sebelumnya">
                        <img src="{{ asset('assets/image/perusahaan/icon-page-prev.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                    </button>
                    <button type="button"
                        class="flex size-9 cursor-pointer items-center justify-center rounded-lg bg-[#2563eb] text-[13px] font-semibold leading-[18px] text-white">1</button>
                    <button type="button"
                        class="flex size-9 cursor-pointer items-center justify-center rounded-lg border border-[#e0e7f0] bg-white text-[13px] font-semibold leading-[18px] text-[#34445f] transition-colors hover:bg-[#f4f7fb]">2</button>
                    <button type="button"
                        class="flex size-9 cursor-pointer items-center justify-center rounded-lg border border-[#e0e7f0] bg-white transition-colors hover:bg-[#f4f7fb]"
                        aria-label="Halaman berikutnya">
                        <img src="{{ asset('assets/image/perusahaan/icon-page-next.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                    </button>
                </div>
            </div>
        </section>
    </div>

    @include('dashboard.perusahaan.partials.unit-kerja-edit-modal')
    @include('dashboard.perusahaan.partials.jam-kerja-edit-modal')
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/perusahaan/unit-kerja.js') }}"></script>
@endpush
