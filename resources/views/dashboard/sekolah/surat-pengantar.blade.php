@extends('dashboard.layouts.app')

@section('page_title', 'Surat Pengantar')

{{--
    Surat Pengantar: siswa yang sudah punya mitra PKL beserta perusahaannya.

    Surat pengantar ditujukan untuk siswa yang sudah ditempatkan, jadi tabelnya
    hanya memuat siswa dengan `perusahaan_id` terisi — bukan seluruh siswa.

    Props dari SekolahDashboardController:
    - $siswa : LengthAwarePaginator siswa siap surat
--}}
@php
    // ponytail: isi kartu Pengaturan Surat dan kop masih teks tetap (slicing).
    // Angkat ke kolom/konfigurasi sekolah begitu backend pengaturan surat ada.
    $penandatanganan = 'Tirta Mandira S.Si, Mpd';
    $formatNomor = 'Teknologi Informasi';
    $kop = [
        'yayasan' => 'YAYASAN PENDIDIKAN NUSANTARA',
        'sekolah' => 'SMK ANTARTIKA 1 SIDOARJO',
        'jenjang' => 'Sekolah Menengah Kejuruan',
        'alamat' => 'Jl. Raya Juanda No. 123, Sidoarjo 61253',
        'telepon' => '(031) 8967 530',
        'email' => 'info@smkantartika.sch.id',
    ];
@endphp

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Surat Pengantar',
            'breadcrumb' => ['Surat Pengantar'],
        ])

        {{-- Pengaturan surat & pratinjau kop --}}
        <section
            class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <h2 class="flex items-center gap-2 text-xl font-bold text-[#233b56]">
                    Pengaturan Surat
                    <img src="{{ asset('assets/image/lowongan/icon-circle-check-fill.svg') }}" alt=""
                        class="size-[19px]" width="19" height="19">
                </h2>

                <button type="button"
                    class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ffae00] transition-colors hover:bg-[#e69d00]">
                    <img src="{{ asset('assets/image/perusahaan/icon-edit.svg') }}" alt="Ubah pengaturan surat"
                        class="size-6" width="24" height="24">
                </button>
            </div>

            <hr class="mt-4 border-[#e6ebf2]">

            <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-[15px] font-semibold text-[#3d444e]">Penandatanganan</dt>
                    <dd class="mt-1 text-[15px] text-[#667182]">{{ $penandatanganan }}</dd>
                </div>
                <div>
                    <dt class="text-[15px] font-semibold text-[#3d444e]">Format Nomor</dt>
                    <dd class="mt-1 text-[15px] text-[#667182]">{{ $formatNomor }}</dd>
                </div>
            </dl>

            <p class="mt-5 text-[15px] font-semibold text-[#3d444e]">Preview Kop Surat</p>

            {{-- Kop surat --}}
            <div class="mt-3 flex flex-col gap-5 lg:flex-row lg:items-center">
                <img src="{{ asset('assets/image/sekolah/logo-antartika.png') }}" alt="Logo {{ $kop['sekolah'] }}"
                    class="h-[110px] w-[122px] shrink-0 object-contain" width="122" height="110">

                <div class="border-b-0 border-[#b5c3d3] lg:min-h-[110px] lg:border-l lg:pl-6">
                    <p class="text-[15px] font-bold tracking-[0.16em] text-[#2f4e72]">{{ $kop['yayasan'] }}</p>
                    <p class="mt-1 text-[26px] leading-tight font-extrabold text-[#082444] sm:text-[34px]">
                        {{ $kop['sekolah'] }}</p>
                    <p class="mt-1 text-[17px] font-semibold text-[#3d4e65]">{{ $kop['jenjang'] }}</p>

                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-[15px] font-semibold text-[#0b2545]">
                        <span class="flex items-center gap-2">
                            <img src="{{ asset('assets/image/lowongan/icon-pin.svg') }}" alt="" class="size-[18px]"
                                width="18" height="18">
                            {{ $kop['alamat'] }}
                        </span>
                        <span class="hidden h-5 w-px bg-[#9fb2c8] lg:block"></span>
                        <span class="flex items-center gap-2">
                            <img src="{{ asset('assets/image/sekolah/icon-phone.svg') }}" alt="" class="size-[18px]"
                                width="18" height="18">
                            {{ $kop['telepon'] }}
                        </span>
                        <span class="hidden h-5 w-px bg-[#9fb2c8] lg:block"></span>
                        <span class="flex items-center gap-2">
                            <img src="{{ asset('assets/image/sekolah/icon-mail.svg') }}" alt="" class="size-[18px]"
                                width="18" height="18">
                            {{ $kop['email'] }}
                        </span>
                    </div>
                </div>

                <p
                    class="shrink-0 self-start rounded-xl bg-[#e0e9f3] px-4 py-2 text-[15px] leading-6 font-bold text-[#1d4ed8] italic lg:self-center">
                    Berkompeten<br>Berkarakter, Berprestasi
                </p>
            </div>

            {{-- Garis ganda pemisah kop --}}
            <div class="mt-5 space-y-[3px]">
                <div class="h-[3px] bg-[#10406e]"></div>
                <div class="h-[2px] bg-[#10406e]"></div>
            </div>
        </section>

        {{-- Filter & unduh --}}
        <section
            class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-end">
                <div class="flex-1">
                    <label for="surat-cari-siswa" class="text-[15px] font-semibold text-[#3d444e]">Cari Siswa</label>
                    <div
                        class="mt-2 flex h-11 items-center gap-2 rounded-lg border border-[#8897ad] px-4 focus-within:border-[#2563eb]">
                        <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                        <input id="surat-cari-siswa" type="search" placeholder="Cari Nama Siswa atau Perusahaan..."
                            class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
                    </div>
                </div>

                <div class="shrink-0">
                    <label for="surat-tingkat" class="text-[15px] font-semibold text-[#3d444e]">Tingkat Kelas</label>
                    <div class="relative mt-2">
                        <select id="surat-tingkat"
                            class="h-11 w-full cursor-pointer appearance-none rounded-lg border border-[#8897ad] bg-white pr-9 pl-4 text-sm text-[#3d444e] focus:border-[#2563eb] focus:outline-none xl:w-[196px]">
                            <option>Tingkat XII</option>
                            <option>Tingkat XI</option>
                            <option>Tingkat X</option>
                        </select>
                        <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2" width="16"
                            height="16">
                    </div>
                </div>

                <div class="shrink-0">
                    <label for="surat-kelas" class="text-[15px] font-semibold text-[#3d444e]">Kelas</label>
                    <div class="relative mt-2">
                        <select id="surat-kelas"
                            class="h-11 w-full cursor-pointer appearance-none rounded-lg border border-[#8897ad] bg-white pr-9 pl-4 text-sm text-[#3d444e] focus:border-[#2563eb] focus:outline-none xl:w-[196px]">
                            <option>Semua Kelas</option>
                        </select>
                        <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2" width="16"
                            height="16">
                    </div>
                </div>

                <button type="button"
                    class="inline-flex h-11 w-fit shrink-0 cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#1d4ed8]">
                    <img src="{{ asset('assets/image/sekolah/icon-download.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                    Unduh (Pdf)
                </button>
            </div>
        </section>

        {{-- Tabel siswa: di desain tabel tidak dibungkus kartu, langsung di bawah filter --}}
        <div>
            <div class="overflow-x-auto">
                {{-- Lebar kolom mengikuti design (rasio 68/244/186/291/213/195 dari 1197px) --}}
                <table class="w-full min-w-[900px] table-fixed border-collapse text-left text-sm">
                    <thead>
                        <tr class="bg-[#2563eb] text-white">
                            <th scope="col" class="w-[5.7%] border border-[#2563eb] px-4 py-[5px]">
                                <span class="sr-only">Pilih</span>
                            </th>
                            @foreach (['Nama Siswa' => 'w-[20.4%]', 'Kelas' => 'w-[15.5%]', 'Tempat PKL' => 'w-[24.3%]', 'Periode' => 'w-[17.8%]', 'Aksi' => 'w-[16.3%]'] as $judul => $lebar)
                                <th scope="col"
                                    class="{{ $lebar }} border border-[#2563eb] px-4 py-[5px] text-center text-[14px] font-semibold">
                                    {{ $judul }}</th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($siswa as $baris)
                            <tr class="text-[#3d444e] transition-colors hover:bg-[#f8fafd]"
                                data-nama="{{ $baris['nama'] }}" data-perusahaan="{{ $baris['perusahaan'] }}">
                                <td class="border border-[#dadfe6] px-4 py-[8.5px] text-center">
                                    <input type="checkbox" aria-label="Pilih {{ $baris['nama'] }}"
                                        class="size-4 cursor-pointer rounded-[3px] border-[#8897ad] accent-[#2563eb]">
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[8.5px]">{{ $baris['nama'] }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[8.5px]">{{ $baris['kelas'] ?: '-' }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[8.5px]">{{ $baris['perusahaan'] }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[8.5px]">{{ $baris['periode'] }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[8.5px] text-center">
                                    <button type="button" aria-label="Aksi untuk {{ $baris['nama'] }}"
                                        class="inline-flex h-[35px] w-[38px] cursor-pointer items-center justify-center rounded-lg bg-[#2563eb] transition-colors hover:bg-[#1d4ed8]">
                                        <img src="{{ asset('assets/image/sekolah/icon-dots.svg') }}" alt=""
                                            class="size-6" width="24" height="24">
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    class="border border-[#dadfe6] px-4 py-10 text-center text-[#6d798a]">
                                    Belum ada siswa yang memiliki mitra PKL.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-5">
                @include('dashboard.partials.pagination', [
                    'rootId' => 'surat-pagination',
                    'textId' => 'surat-pagination-text',
                    'prevId' => 'surat-prev-page',
                    'nextId' => 'surat-next-page',
                    'pagination' => [
                        'current_page' => $siswa->currentPage(),
                        'last_page' => $siswa->lastPage(),
                        'total' => $siswa->total(),
                        'from' => $siswa->firstItem() ?? 0,
                        'to' => $siswa->lastItem() ?? 0,
                    ],
                    'urlForPage' => fn (int $halaman): string => $siswa->url($halaman),
                ])
            </div>
        </div>
    </div>
@endsection
